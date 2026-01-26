<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors in output
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/zip_errors.log');

// Load configuration
require_once __DIR__ . '/config.php';

// Start output buffering to catch any errors
ob_start();

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$files = $input['files'] ?? [];

if (empty($files)) {
    ob_end_clean();
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No files specified']);
    exit;
}

$resourcesDir = RESOURCES_PATH;
$downloadsDir = DOWNLOADS_PATH;
$zipFilename = 'resources_' . time() . '.zip';
$zipFullPath = $downloadsDir . '/' . $zipFilename;

// Log for debugging
error_log("Zip request - Files count: " . count($files));
error_log("Downloads dir: " . $downloadsDir);
error_log("Zip path: " . $zipFullPath);

// Create downloads directory if it doesn't exist
if (!is_dir($downloadsDir)) {
    if (!mkdir($downloadsDir, 0755, true)) {
        throw new Exception('Could not create downloads directory: ' . $downloadsDir);
    }
    error_log("Created downloads directory");
}

// Clean up old zip files (older than 1 hour)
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

try {
    $zip = new ZipArchive();
    if ($zip->open($zipFullPath, ZipArchive::CREATE) !== TRUE) {
        throw new Exception('Could not create zip file');
    }

    $addedCount = 0;
    foreach ($files as $filePath) {
        // Security: prevent directory traversal
        $filePath = str_replace(['../', '..\\'], '', $filePath);
        $fullPath = $resourcesDir . $filePath;
        
        error_log("Checking file: " . $fullPath . " (exists: " . (file_exists($fullPath) ? 'yes' : 'no') . ")");
        
        if (!file_exists($fullPath) || !is_file($fullPath)) {
            error_log("Skipping - file not found or not a file: " . $fullPath);
            continue;
        }
        
        // Add file content directly to zip (not just reference)
        $zipEntryPath = ltrim($filePath, '/');
        $fileContent = file_get_contents($fullPath);
        if ($fileContent !== false) {
            $zip->addFromString($zipEntryPath, $fileContent);
            $addedCount++;
            error_log("Added to zip: " . $zipEntryPath);
        }
    }

    $zip->close();
    
    if ($addedCount === 0) {
        if (file_exists($zipFullPath)) {
            unlink($zipFullPath);
        }
        throw new Exception('No valid files were added to zip');
    }

    if (!file_exists($zipFullPath)) {
        throw new Exception('Zip file was not created');
    }
    
    $zipSize = filesize($zipFullPath);
    if ($zipSize === 0) {
        unlink($zipFullPath);
        throw new Exception('Zip file is empty');
    }

    // Return JSON with download URL instead of streaming the file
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
    ob_end_clean();
    error_log("Zip error: " . $e->getMessage());
    header('Access-Control-Allow-Origin: *');
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    if (isset($zipFullPath) && file_exists($zipFullPath)) {
        unlink($zipFullPath);
    }
}