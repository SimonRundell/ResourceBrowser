<?php
/**
 * Configuration loader - reads .env file and provides path constants
 * Falls back to calculated paths if .env is not found (for backward compatibility)
 */

// Try to load .env file
$envFile = __DIR__ . DIRECTORY_SEPARATOR . '.env';
$config = [];

if (file_exists($envFile)) {
    // Load and parse .env file
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Parse KEY=VALUE pairs
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            // Remove quotes if present
            $value = trim($value, '"\'');
            $config[$key] = $value;
        }
    }
}

// Define configuration constants with fallback to calculated paths
if (!defined('RESOURCES_PATH')) {
    define('RESOURCES_PATH', $config['RESOURCES_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'resources'));
}

if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', $config['PUBLIC_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public'));
}

if (!defined('DOWNLOADS_PATH')) {
    define('DOWNLOADS_PATH', $config['DOWNLOADS_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'downloads'));
}

if (!defined('THUMBNAILS_PATH')) {
    define('THUMBNAILS_PATH', $config['THUMBNAILS_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'thumbnails'));
}

if (!defined('SCAN_INTERVAL')) {
    define('SCAN_INTERVAL', $config['SCAN_INTERVAL'] ?? 3600);
}

// Validate that paths exist (except for auto-created ones)
if (!is_dir(RESOURCES_PATH)) {
    error_log("Warning: RESOURCES_PATH does not exist: " . RESOURCES_PATH);
}

if (!is_dir(PUBLIC_PATH)) {
    error_log("Warning: PUBLIC_PATH does not exist: " . PUBLIC_PATH);
}

// Create downloads and thumbnails directories if they don't exist
if (!is_dir(DOWNLOADS_PATH)) {
    @mkdir(DOWNLOADS_PATH, 0755, true);
}

if (!is_dir(THUMBNAILS_PATH)) {
    @mkdir(THUMBNAILS_PATH, 0755, true);
}
