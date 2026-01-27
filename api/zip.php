<?php
/**
 * Zip Download API Endpoint
 * 
 * Creates a ZIP archive from selected files and serves it for download.
 * Handles platform-specific differences between Windows and Linux.
 * 
 * Platform Detection:
 * - Windows (dev): Serves file directly with readfile() and Content-Disposition header
 * - Linux (prod): Creates zip and returns JSON with download_url for Apache to serve
 * 
 * Configuration:
 * - Uses TEMP_DOWNLOADS_PATH for zip creation
 * - If TEMP_DOWNLOADS_PATH != DOWNLOADS_PATH, serves directly (permission workaround)
 * - Cleans up old zip files (> 1 hour old) automatically
 * 
 * Requirements:
 * - PHP ZipArchive extension must be installed
 * - TEMP_DOWNLOADS_PATH must be writable
 * 
 * Request Format:
 * POST /api/zip.php
 * Content-Type: application/json
 * Body: {"files": ["/path/to/file1.txt", "/path/to/file2.jpg"]}
 * 
 * Response Format (Linux):
 * {"success": true, "download_url": "/downloads/resources_1234567890.zip"}
 * 
 * Response Format (Windows):
 * Direct file download with application/zip content-type
 * 
 * @package ResourceBrowser
 * @endpoint POST /api/zip.php
 * @author Simon Rundell
 * @version 1.0.0
 */

// Enable comprehensive error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', '/tmp/zip_errors.log');

// Load configuration constants from .env
try {
    require_once __DIR__ . '/config.php';
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Config error: ' . $e->getMessage()]);
    exit;
}

// Start output buffering to catch any errors before sending headers
ob_start();

/**
 * Handle CORS preflight OPTIONS request
 * Required for browser CORS checks before POST
 */
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    exit(0);
}

/**
 * Verify POST method
 * This endpoint only accepts POST requests with JSON body
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

/**
 * Parse JSON request body and extract files array
 */
$input = json_decode(file_get_contents('php://input'), true);
$files = $input['files'] ?? [];

/**
 * Validate that files were provided
 */
if (empty($files)) {
    ob_end_clean();
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No files specified']);
    exit;
}

/**
 * Set up paths for zip creation
 * - resourcesDir: Where source files are located
 * - downloadsDir: Where zip file will be created (TEMP_DOWNLOADS_PATH)
 * - zipFilename: Unique filename with timestamp
 */
$resourcesDir = RESOURCES_PATH;
$downloadsDir = TEMP_DOWNLOADS_PATH;
$zipFilename = 'resources_' . time() . '.zip';
$zipFullPath = $downloadsDir . '/' . $zipFilename;

/**
 * Debug logging for troubleshooting
 * Logs paths, permissions, and configuration to /tmp/zip_errors.log
 */
error_log("=== ZIP DEBUG ===");
error_log("TEMP_DOWNLOADS_PATH: " . TEMP_DOWNLOADS_PATH);
error_log("DOWNLOADS_PATH: " . DOWNLOADS_PATH);
error_log("Zip will be created at: " . $zipFullPath);
error_log("Downloads dir exists: " . (is_dir($downloadsDir) ? 'yes' : 'no'));
error_log("Downloads dir writable: " . (is_writable($downloadsDir) ? 'yes' : 'no'));
error_log("Zip request - Files count: " . count($files));
error_log("Downloads dir: " . $downloadsDir);
error_log("Zip path: " . $zipFullPath);

/**
 * Create downloads directory if it doesn't exist
 * Required for first-time use or if TEMP_DOWNLOADS_PATH is /tmp/
 */
if (!is_dir($downloadsDir)) {
    if (!mkdir($downloadsDir, 0755, true)) {
        throw new Exception('Could not create downloads directory: ' . $downloadsDir);
    }
    error_log("Created downloads directory");
}

/**
 * Clean up old zip files to prevent disk space issues
 * Deletes any zip files older than 1 hour
 */
$cleanupTime = time() - 3600; // 1 hour ago
$existingFiles = glob($downloadsDir . '/resources_*.zip');
if ($existingFiles) {
    foreach ($existingFiles as $file) {
        if (is_file($file) && filemtime($file) < $cleanupTime) {
            unlink($file);
            error_log("Cleaned up old zip file: " . basename($file));
        }
    }
}

/**
 * Create ZIP archive with selected files
 * Uses ZipArchive extension (must be installed)
 */
try {
    // Initialize ZipArchive
    $zip = new ZipArchive();
    if ($zip->open($zipFullPath, ZipArchive::CREATE) !== TRUE) {
        throw new Exception('Could not create zip file at: ' . $zipFullPath);
    }

    /**
     * Add each requested file to the zip
     * Security: sanitizes paths to prevent directory traversal attacks
     */
    $addedCount = 0;
    foreach ($files as $filePath) {
        // Security: prevent directory traversal (../ or ..\)
        $filePath = str_replace(['../', '..\\'], '', $filePath);
        $fullPath = $resourcesDir . $filePath;
        
        error_log("Checking file: " . $fullPath . " (exists: " . (file_exists($fullPath) ? 'yes' : 'no') . ")");
        
        // Skip if file doesn't exist or isn't a file
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            error_log("Skipping - file not found or not a file: " . $fullPath);
            continue;
        }
        
        /**
         * Add file content to zip archive
         * Uses addFromString instead of addFile for better reliability
         * Preserves directory structure within zip
         */
        $zipEntryPath = ltrim($filePath, '/');
        $fileContent = file_get_contents($fullPath);
        if ($fileContent !== false) {
            $zip->addFromString($zipEntryPath, $fileContent);
            $addedCount++;
            error_log("Added to zip: " . $zipEntryPath);
        }
    }

    // Close the zip file to finalize
    $zip->close();
    
    /**
     * Verify that at least one file was added
     * Delete empty zip and return error if nothing was added
     */
    if ($addedCount === 0) {
        if (file_exists($zipFullPath)) {
            unlink($zipFullPath);
        }
        throw new Exception('No valid files were added to zip');
    }

    /**
     * Validate zip file was created successfully
     */
    if (!file_exists($zipFullPath)) {
        throw new Exception('Zip file was not created at: ' . $zipFullPath);
    }
    
    /**
     * Verify zip file is not empty
     */
    $zipSize = filesize($zipFullPath);
    if ($zipSize === 0) {
        unlink($zipFullPath);
        throw new Exception('Zip file is empty');
    }

    /**
     * Platform Detection: Choose download method
     * 
     * Two strategies based on environment:
     * 
     * 1. Direct Serving (Windows/Laragon OR TEMP_DOWNLOADS_PATH != DOWNLOADS_PATH):
     *    - Serve file immediately with readfile()
     *    - Set Content-Disposition header for download
     *    - Clean up file immediately after serving
     *    - Use case: Dev environment, or permission-restricted prod
     * 
     * 2. URL Serving (Linux production with same paths):
     *    - Return JSON with download_url
     *    - Let Apache serve the file via .htaccess rewrite
     *    - File cleaned up by next request (1 hour expiry)
     *    - Use case: Standard Linux production deployment
     */
    $shouldServeDirectly = (TEMP_DOWNLOADS_PATH !== DOWNLOADS_PATH) || 
                           (stripos(PHP_OS, 'WIN') === 0); // Windows platform check
    
    error_log("Should serve directly: " . ($shouldServeDirectly ? 'yes' : 'no'));
    error_log("PHP_OS: " . PHP_OS);
    
    if ($shouldServeDirectly) {
        /**
         * Strategy 1: Direct file serving
         * Streams file to browser with appropriate headers
         */
        ob_end_clean(); // Clear any buffered output
        header('Access-Control-Allow-Origin: *');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
        header('Content-Length: ' . $zipSize);
        readfile($zipFullPath);
        
        // Clean up immediately after serving
        unlink($zipFullPath);
        exit();
    }
    
    /**
     * Strategy 2: URL-based serving
     * Returns JSON with download URL for Apache to serve
     * Frontend will trigger download by navigating to the URL
     */
    ob_end_clean();
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'download_url' => '/downloads/' . $zipFilename,
        'filename' => $zipFilename,
        'size' => $zipSize
    ]);
    
    exit();

} catch (Exception $e) {
    /**
     * Error handling
     * Cleans up partial zip files and returns error JSON
     * All errors logged to /tmp/zip_errors.log
     */
    ob_end_clean();
    error_log("Zip error: " . $e->getMessage());
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    
    // Clean up failed zip file if it exists
    if (isset($zipFullPath) && file_exists($zipFullPath)) {
        unlink($zipFullPath);
    }
}