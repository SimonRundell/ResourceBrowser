<?php
// Triggers a scan and returns status JSON

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'scanResources.php';

$basePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'resources';
$publicPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
$cacheFile = __DIR__ . DIRECTORY_SEPARATOR . 'resources.json';

if (!is_dir($basePath)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Resources directory not found.'
    ]);
    exit;
}

$output = buildResourcesModel($basePath, $publicPath);
if ($output && writeResourcesCache($output, $cacheFile)) {
    echo json_encode([
        'success' => true,
        'message' => 'Resources scanned successfully',
        'output_file' => 'resources.json',
        'total_size' => $output['metadata']['formatted_size'],
        'scanned_at' => $output['metadata']['scanned_at']
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to write output file.'
    ]);
}
