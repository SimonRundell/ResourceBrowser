<?php
// Returns the cached resources JSON; triggers a scan if missing or stale

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$cacheFile = __DIR__ . DIRECTORY_SEPARATOR . 'resources.json';

// Scan interval in seconds:
// 21600 = 6 hours 
// 3600 = 1 hour (current)
// 43200 = 12 hours
// 86400 = 24 hours

$scanInterval = 3600; // 1 hour in seconds (configurable)

// Check if scan is needed (file missing or stale)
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

// If scan is needed, trigger it in the background
if ($needsScan) {
    // Use exec to run scan in background (non-blocking)
    $phpBinary = PHP_BINARY;
    $scanScript = __DIR__ . DIRECTORY_SEPARATOR . 'scan.php';
    
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // Windows: run in background using start
        pclose(popen("start /B \"\" \"$phpBinary\" \"$scanScript\" > NUL 2>&1", "r"));
    } else {
        // Unix/Linux: run in background
        exec("\"$phpBinary\" \"$scanScript\" > /dev/null 2>&1 &");
    }
}

// Serve cached file if it exists (even if stale - background scan will update it)
if (file_exists($cacheFile)) {
    readfile($cacheFile);
    exit;
}

// If no cache exists yet and background scan just started, build live model synchronously
require_once __DIR__ . DIRECTORY_SEPARATOR . 'scanResources.php';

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
