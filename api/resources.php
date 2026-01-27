<?php
/**
 * Resources API Endpoint
 * 
 * Returns the cached resources JSON model from CACHE_PATH.
 * Automatically triggers background scan if cache is missing or stale.
 * 
 * Response Format:
 * - On success: JSON tree structure with file/folder metadata
 * - On error: JSON with success=false and error message
 * 
 * Caching Strategy:
 * - Serves existing cache immediately (even if stale)
 * - Triggers non-blocking background scan when SCAN_INTERVAL exceeded
 * - Falls back to synchronous scan if no cache exists
 * 
 * @package ResourceBrowser
 * @endpoint GET /api/resources.php
 * @returns JSON File tree model with metadata
 */

// Disable display errors, enable logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Load configuration constants from .env
try {
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
} catch (Exception $e) {
    http_response_code(500);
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

/**
 * Get the cache file location from configuration
 * This can be in /tmp/ for permission-restricted environments
 */
$cacheFile = CACHE_PATH;

/**
 * Get scan interval from configuration
 * Default: 3600 seconds (1 hour)
 */
$scanInterval = SCAN_INTERVAL;

/**
 * Check if a new scan is needed
 * Reasons: cache file missing OR cache older than SCAN_INTERVAL
 */
$needsScan = false;
if (!file_exists($cacheFile)) {
    $needsScan = true;
} else {
    $lastModified = filemtime($cacheFile);
    $age = time() - $lastModified;
    if ($age > $scanInterval) {
        $needsScan = true;
    }
}

/**
 * Trigger background scan if needed
 * Non-blocking approach: launches scan.php as separate process
 * Platform-specific implementation for Windows vs Unix/Linux
 */
i**
 * Serve existing cache file immediately
 * Even if stale, serve it while background scan updates
 * This ensures fast response times for users
 */
if (file_exists($cacheFile)) {
    readfile($cacheFile);
    exit;
}

/**
 * Fallback: Build model synchronously if no cache exists
 * This happens on first run or if cache was manually deleted
 * Background scan was already triggered above, but we need immediate data
 */
try {
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'scanResources.php';
    
    $basePath = RESOURCES_PATH;
    $publicPath = PUBLIC_PATH;
    
    // Verify buildResourcesModel function is available
    if (!function_exists('buildResourcesModel')) {
        throw new Exception('buildResourcesModel function not found in scanResources.php');
    }
    
    // Build the file tree model
    $output = buildResourcesModel($basePath, $publicPath);
    
    // Handle null result (directory not found/readable)
    if ($output === null) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Resources directory not found or empty.'
        ]);
        exit;
    }
    
    /**
     * Attempt to write cache file
     * Use @ to suppress errors in read-only scenarios
     * writeResourcesCache handles directory creation
     */
    @writeResourcesCache($output, $cacheFile);
    
    // Return the freshly built model$output = buildResourcesModel($basePath, $publicPath);
    
    if ($output === null) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Resources directory not found or empty.'
        ]);
        exit;
    }
    
    // Attempt to write cache (ignore failures for read-only scenarios)
    @writeResourcesCache($output, $cacheFile);
    
    echo json_encode($output, JSON_UNESCAPED_SLASHES);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error building resources: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    exit;
} catch (Error $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Fatal error: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    exit;
}
