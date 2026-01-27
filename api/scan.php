<?php
/**
 * Manual Scan Trigger Endpoint
 * 
 * Forces an immediate scan of the RESOURCES_PATH and updates the cache.
 * Returns status JSON with scan results.
 * 
 * Use Cases:
 * - Manual refresh after adding/removing files
 * - Debugging cache issues
 * - Testing file scanning functionality
 * 
 * Can be called from:
 * - Frontend "Rescan" button (App.jsx)
 * - Background scan triggered by resources.php
 * - Manual browser access for debugging
 * 
 * @package ResourceBrowser
 * @endpoint GET /api/scan.php
 * @returns JSON Status object with success, message, and scan metadata
 */

// Increase limits for large directory scans
@ini_set('memory_limit', '256M');
@ini_set('max_execution_time', '300');
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Load configuration constants from .env
try {
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Configuration error: ' . $e->getMessage()
    ]);
    exit;
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Load the scanner functions
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'scanResources.php';
    
    // Get configured paths
    $basePath = RESOURCES_PATH;
    $publicPath = PUBLIC_PATH;
    $cacheFile = CACHE_PATH;
    
    /**
     * Validate that resources directory exists
     * Return 404 if not found to aid debugging
     */
    if (!is_dir($basePath)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Resources directory not found: ' . $basePath
        ]);
        exit;
    }
    
    /**
     * Verify scanner function availability
     * Provides clear error if scanResources.php is missing/corrupt
     */
    if (!function_exists('buildResourcesModel')) {
        throw new Exception('buildResourcesModel function not found in scanResources.php');
    }
    
    /**
     * Build the complete file tree model
     * This recursively scans all files and generates metadata
     */
    $output = buildResourcesModel($basePath, $publicPath);
    
    // Handle null result from scanner
    if ($output === null) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to build resources model (returned null)'
        ]);
        exit;
    }
    
    /**
     * Verify cache writing function availability
     */
    if (!function_exists('writeResourcesCache')) {
        throw new Exception('writeResourcesCache function not found in scanResources.php');
    }
    
    /**
     * Write the cache file to disk
     * This makes the scan results available to resources.php
     */
    if (writeResourcesCache($output, $cacheFile)) {
        echo json_encode([
            'success' => true,
            'message' => 'Resources scanned successfully',
            'output_file' => 'resources.json',
            'total_size' => $output['metadata']['formatted_size'] ?? 'unknown',
            'scanned_at' => $output['metadata']['scanned_at'] ?? date('Y-m-d H:i:s')
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to write output file: ' . $cacheFile,
            'writable' => is_writable(dirname($cacheFile)),
            'dir_exists' => is_dir(dirname($cacheFile))
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error during scan: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
} catch (Error $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Fatal error during scan: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
}
