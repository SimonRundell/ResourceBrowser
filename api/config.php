<?php
/**
 * Configuration Loader
 * 
 * Loads environment configuration from .env file and defines path constants.
 * Provides fallback to calculated relative paths if .env is not found.
 * 
 * This file should be included at the start of all API scripts:
 * require_once __DIR__ . '/config.php';
 * 
 * Configuration Keys:
 * - RESOURCES_PATH: Absolute path to the resources directory
 * - PUBLIC_PATH: Absolute path to the public directory
 * - DOWNLOADS_PATH: Path for zip downloads
 * - THUMBNAILS_PATH: Path for generated thumbnails
 * - CACHE_PATH: Path for resources.json cache file
 * - TEMP_DOWNLOADS_PATH: Temporary location for zip creation (defaults to DOWNLOADS_PATH)
 * - SCAN_INTERVAL: Seconds between automatic resource scans (default: 3600)
 * 
 * @package ResourceBrowser
 * @author Simon Rundell
 * @version 1.0.0
 */

// Try to load .env file from the same directory as this script
$envFile = __DIR__ . DIRECTORY_SEPARATOR . '.env';
$config = [];

if (file_exists($envFile)) {
    // Load and parse .env file
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    /**
     * Parse each line of the .env file
     * Format: KEY=VALUE
     * Lines starting with # are treated as comments
     */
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
            // Remove surrounding quotes if present
            $value = trim($value, '"\'');
            $config[$key] = $value;
        }
    }
}

/**
 * Define RESOURCES_PATH constant
 * Absolute path to the directory containing files to browse
 * Fallback: {project_root}/public/resources
 */
if (!defined('RESOURCES_PATH')) {
    define('RESOURCES_PATH', $config['RESOURCES_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'resources'));
}

/**
 * Define PUBLIC_PATH constant
 * Absolute path to the public directory
 * Fallback: {project_root}/public
 */
if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', $config['PUBLIC_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public'));
}

/**
 * Define DOWNLOADS_PATH constant
 * Path where zip archives are created for download
 * Fallback: {project_root}/public/downloads
 */
if (!defined('DOWNLOADS_PATH')) {
    define('DOWNLOADS_PATH', $config['DOWNLOADS_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'downloads'));
}

/**
 * Define THUMBNAILS_PATH constant
 * Path where image thumbnails are generated and stored
 * Fallback: {project_root}/public/thumbnails
 */
if (!defined('THUMBNAILS_PATH')) {
    define('THUMBNAILS_PATH', $config['THUMBNAILS_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'thumbnails'));
}

/**
 * Define SCAN_INTERVAL constant
 * Number of seconds between automatic resource scans
 * Fallback: 3600 (1 hour)
 */
if (!defined('SCAN_INTERVAL')) {
    define('SCAN_INTERVAL', $config['SCAN_INTERVAL'] ?? 3600);
}

/**
 * Define CACHE_PATH constant
 * Location for resources.json cache file
 * Use /tmp/ path for permission-restricted environments
 * Fallback: {project_root}/resources.json
 */
if (!defined('CACHE_PATH')) {
    define('CACHE_PATH', $config['CACHE_PATH'] ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'resources.json'));
}

/**
 * Define TEMP_DOWNLOADS_PATH constant
 * Temporary directory for zip file creation before serving
 * Useful in permission-restricted environments or when wanting direct file serving
 * Fallback: Same as DOWNLOADS_PATH
 */
if (!defined('TEMP_DOWNLOADS_PATH')) {
    define('TEMP_DOWNLOADS_PATH', $config['TEMP_DOWNLOADS_PATH'] ?? DOWNLOADS_PATH);
}

/**
 * Validate that required paths exist
 * Logs warnings but doesn't fail to allow graceful degradation
 */
if (!is_dir(RESOURCES_PATH)) {
    error_log("Warning: RESOURCES_PATH does not exist: " . RESOURCES_PATH);
}

if (!is_dir(PUBLIC_PATH)) {
    error_log("Warning: PUBLIC_PATH does not exist: " . PUBLIC_PATH);
}

/**
 * Auto-create directories that may not exist yet
 * Downloads and thumbnails directories are created as needed
 */
if (!is_dir(DOWNLOADS_PATH)) {
    @mkdir(DOWNLOADS_PATH, 0755, true);
}

if (!is_dir(THUMBNAILS_PATH)) {
    @mkdir(THUMBNAILS_PATH, 0755, true);
}
