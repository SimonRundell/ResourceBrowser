<?php
/**
 * Resource Browser API
 * Main endpoint to scan resources and return JSON
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request path to determine what endpoint to call
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$basePath = '/api';

if (strpos($requestUri, $basePath . '/scan') === 0) {
    // Trigger a scan
    include 'scanResources.php';
} elseif (strpos($requestUri, $basePath . '/resources') === 0) {
    // Get cached resources
    $cacheFile = __DIR__ . DIRECTORY_SEPARATOR . 'resources.json';
    
    if (file_exists($cacheFile)) {
        echo file_get_contents($cacheFile);
    } else {
        header('HTTP/1.1 404 Not Found');
        echo json_encode([
            'success' => false,
            'message' => 'Resource cache not found. Run /api/scan first.'
        ]);
    }
} else {
    // Default: return API info
    echo json_encode([
        'name' => 'Resource Browser API',
        'version' => '1.0.0',
        'endpoints' => [
            'GET /api/scan' => 'Scan resources and generate cache',
            'GET /api/resources' => 'Get cached resources JSON'
        ]
    ]);
}
?>

