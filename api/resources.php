<?php
// Returns the cached resources JSON; triggers a scan if missing

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$cacheFile = __DIR__ . DIRECTORY_SEPARATOR . 'resources.json';

// Try to serve cache; if missing, build live and also write cache
if (file_exists($cacheFile)) {
    readfile($cacheFile);
    exit;
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'scanResources.php';

// Build live model
$basePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'resources';
$publicPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
$output = buildResourcesModel($basePath, $publicPath);

if ($output === null) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Resources directory not found.'
    ]);
    exit;
}

// Attempt to write cache (ignore failures for read-only scenarios)
@writeResourcesCache($output, $cacheFile);

echo json_encode($output, JSON_UNESCAPED_SLASHES);
