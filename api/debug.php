<?php
/**
 * Debug endpoint - Shows configuration and environment info
 * Remove this file in production after debugging
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$debug = [
    'php_version' => phpversion(),
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
    'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'unknown',
    'script_path' => __DIR__,
    'parent_path' => dirname(__DIR__),
    'php_extensions' => [
        'gd' => extension_loaded('gd'),
        'exif' => extension_loaded('exif'),
        'json' => extension_loaded('json'),
        'mbstring' => extension_loaded('mbstring'),
    ],
];

// Try to load config
try {
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
    
    $debug['config'] = [
        'RESOURCES_PATH' => RESOURCES_PATH,
        'PUBLIC_PATH' => PUBLIC_PATH,
        'DOWNLOADS_PATH' => DOWNLOADS_PATH,
        'THUMBNAILS_PATH' => THUMBNAILS_PATH,
        'SCAN_INTERVAL' => SCAN_INTERVAL,
    ];
    
    $debug['paths_exist'] = [
        'RESOURCES_PATH' => is_dir(RESOURCES_PATH),
        'PUBLIC_PATH' => is_dir(PUBLIC_PATH),
        'DOWNLOADS_PATH' => is_dir(DOWNLOADS_PATH),
        'THUMBNAILS_PATH' => is_dir(THUMBNAILS_PATH),
    ];
    
    $debug['paths_readable'] = [
        'RESOURCES_PATH' => is_readable(RESOURCES_PATH),
        'PUBLIC_PATH' => is_readable(PUBLIC_PATH),
    ];
    
    $debug['env_file_exists'] = file_exists(__DIR__ . DIRECTORY_SEPARATOR . '.env');
    
} catch (Exception $e) {
    $debug['config_error'] = $e->getMessage();
    $debug['config_trace'] = $e->getTraceAsString();
}

echo json_encode($debug, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
