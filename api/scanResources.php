<?php
/**
 * Resource Scanner Library
 * 
 * Scans the RESOURCES_PATH directory tree and builds a comprehensive JSON model
 * with file metadata including:
 * - File size, type, and modification date
 * - Image dimensions and EXIF data (if available)
 * - Thumbnails for images (auto-generated if GD extension available)
 * - Icons for non-image file types
 * 
 * Key Functions:
 * - buildResourcesModel(): Main scanner entry point
 * - generateThumbnail(): Creates thumbnail images
 * - getMediaPath(): Maps files to thumbnails or icons
 * - getImageDimensions(): Extracts image width/height
 * - getExifData(): Reads camera/photo metadata
 * - writeResourcesCache(): Saves JSON to cache file
 * 
 * Dependencies:
 * - GD extension (optional): For thumbnail generation
 * - EXIF extension (optional): For photo metadata extraction
 * 
 * @package ResourceBrowser
 * @author Simon Rundell
 * @version 1.0.0
 */

// Increase resource limits for large directory scans
@ini_set('memory_limit', '256M');
@ini_set('max_execution_time', '300');

// Load configuration constants from .env
require_once __DIR__ . DIRECTORY_SEPARATOR . 'config.php';

// Get configured paths
$basePath = RESOURCES_PATH;
$outputPath = CACHE_PATH;
$publicPath = PUBLIC_PATH;

// Initialize the file tree storage
$fileTree = [];

/**
 * Generate a thumbnail image for supported image types
 * 
 * Creates a proportionally scaled JPEG thumbnail and saves it to the
 * thumbnails directory. Preserves transparency for PNG and GIF.
 * 
 * Supported formats: JPG, PNG, GIF, WebP
 * 
 * @param string $sourceFile Absolute path to source image file
 * @param string $thumbnailPath Absolute path for output thumbnail
 * @param int $maxWidth Maximum width in pixels (default: 300)
 * @param int $maxHeight Maximum height in pixels (default: 300)
 * @return bool True on success, false on failure or if GD not available
 */
function generateThumbnail($sourceFile, $thumbnailPath, $maxWidth = 300, $maxHeight = 300) {
    // Check if GD extension is available
    if (!extension_loaded('gd')) {
        return false;
    }
    
    $ext = strtolower(pathinfo($sourceFile, PATHINFO_EXTENSION));
    
    // Only generate thumbnails for supported image types
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        return false;
    }
    
    // Get image info
    $imageInfo = @getimagesize($sourceFile);
    if ($imageInfo === false) {
        return false;
    }
    
    list($width, $height) = $imageInfo;
    
    // Calculate thumbnail dimensions maintaining aspect ratio
    $ratio = min($maxWidth / $width, $maxHeight / $height);
    $thumbWidth = (int)($width * $ratio);
    $thumbHeight = (int)($height * $ratio);
    
    // Create source image resource
    switch ($ext) {
        case 'jpg':
        case 'jpeg':
            $source = @imagecreatefromjpeg($sourceFile);
            break;
        case 'png':
            $source = @imagecreatefrompng($sourceFile);
            break;
        case 'gif':
            $source = @imagecreatefromgif($sourceFile);
            break;
        case 'webp':
            $source = @imagecreatefromwebp($sourceFile);
            break;
        default:
            return false;
    }
    
    if ($source === false) {
        return false;
    }
    
    // Create thumbnail resource
    $thumb = imagecreatetruecolor($thumbWidth, $thumbHeight);
    
    // Preserve transparency for PNG and GIF
    if ($ext === 'png' || $ext === 'gif') {
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, $thumbWidth, $thumbHeight, $transparent);
    }
    
    // Resize image
    imagecopyresampled($thumb, $source, 0, 0, 0, 0, $thumbWidth, $thumbHeight, $width, $height);
    
    // Ensure directory exists
    $thumbDir = dirname($thumbnailPath);
    if (!file_exists($thumbDir)) {
        mkdir($thumbDir, 0755, true);
    }
    
    // Save as JPEG
    $result = imagejpeg($thumb, $thumbnailPath, 85);
    
    // Free memory
    imagedestroy($source);
    imagedestroy($thumb);
    
    return $result;
}

/**
 * Get the appropriate media path (thumbnail or icon) for a file
 * 
 * Logic:
 * 1. Check if thumbnail already exists
 * 2. Try to generate thumbnail for image files
 * 3. Copy SVG files to thumbnails directory (scalable)
 * 4. Return null for TIFF (use actual file)
 * 5. Map other file types to icon images
 * 
 * @param string $relativePath Relative directory path from resources root
 * @param string $fileName Name of the file
 * @param string $fullPath Absolute path to the file
 * @param string $publicPath Absolute path to public directory
 * @return string|null Relative URL path to thumbnail/icon, or null to use actual file
 */
function getMediaPath($relativePath, $fileName, $fullPath, $publicPath) {
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    
    // Normalize relative path (remove leading/trailing slashes and dots)
    $relativePath = trim($relativePath, '/\\.');
    if (empty($relativePath)) {
        $relativePath = '';
    } else {
        $relativePath = '/' . $relativePath;
    }
    
    // Check if thumbnail exists, if not try to generate it for images
    $thumbRelativePath = $relativePath . '/' . pathinfo($fileName, PATHINFO_FILENAME) . '.jpg';
    $thumbRelativePath = ltrim($thumbRelativePath, '/');
    $thumbPath = $publicPath . DIRECTORY_SEPARATOR . 'thumbnails' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRelativePath);
    
    if (file_exists($thumbPath)) {
        return '/thumbnails/' . $thumbRelativePath;
    }
    
    // Try to generate thumbnail for image files
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (in_array($ext, $imageExtensions)) {
        if (generateThumbnail($fullPath, $thumbPath)) {
            return '/thumbnails/' . $thumbRelativePath;
        }
        // If thumbnail generation failed, return null to use actual image
        return null;
    }
    
    // For SVG, copy the file to thumbnails as-is (SVG is scalable)
    if ($ext === 'svg') {
        $svgThumbPath = $publicPath . DIRECTORY_SEPARATOR . 'thumbnails' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath . '/' . $fileName);
        if (!file_exists($svgThumbPath)) {
            // Ensure directory exists
            $svgThumbDir = dirname($svgThumbPath);
            if (!file_exists($svgThumbDir)) {
                mkdir($svgThumbDir, 0755, true);
            }
            // Copy SVG file
            @copy($fullPath, $svgThumbPath);
        }
        return '/thumbnails/' . $relativePath . '/' . $fileName;
    }
    
    // For TIFF and other images, use actual file
    if (in_array($ext, ['tif', 'tiff'])) {
        return null;
    }
    
    // Map file types to icons for non-image files
    $iconMap = [
        'pdf' => 'pdf-icon.png',
        'doc' => 'word-icon.png',
        'docx' => 'word-icon.png',
        'xls' => 'excel-icon.png',
        'xlsx' => 'excel-icon.png',
        'ppt' => 'powerpoint-icon.png',
        'pptx' => 'powerpoint-icon.png',
        'txt' => 'txt-icon. from an image file
 * 
 * Uses getimagesize() to read width and height without loading the full image.
 * Works with: JPEG, PNG, GIF, WebP, BMP, TIFF, and other formats supported by GD.
 * 
 * @param string $filePath Absolute path to image file
 * @return array|null Array with 'width' and 'height' keys, or null on failurepng',
        'zip' => 'zip-icon.png',
        'mp4' => 'video-icon.png',
        'mp3' => 'audio-icon.png',
        'mov' => 'video-icon.png',
        'avi' => 'video-icon.png',
    ];
    
    $icon = $iconMap[$ext] ?? 'folder-icon.png';
    return '/assets/' . $icon;
}

/**
 * Extract image dimensions
 */
function getImageDimensions($filePath) {
    $info = @getimagesize($filePath);
    if ($info !== false) {
        return [
            'width' => $info[0],
            'height' => $info[1]
        ];metadata from an image file
 * 
 * Reads camera information, GPS data, capture settings, etc. from JPEG files.
 * Requires the EXIF PHP extension to be installed.
 * 
 * Common EXIF fields extracted:
 * - Camera Make/Model
 * - Date/Time Original
 * - ISO Speed
 * - Exposure Time
 * - F-Number (Aperture)
 * - GPS coordinates
 * 
 * @param string $filePath Absolute path to image file
 * @return array|null Associative array of EXIF data, or null if unavailabl
    }
    return null;
}

/**
 * Extract EXIF data from image
 */
function getExifData($filePath) {
    // Check if EXIF extension is available
    if (!extension_loaded('exif') || !function_exists('exif_read_data')) {
        return null;
    }
    
    $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
    
    // Only JPEG and TIFF support EXIF
    if (!in_array($ext, ['jpg', 'jpeg', 'tif', 'tiff'])) {
        return null;
    }
    
    if (!function_exists('exif_read_data')) {
        return null;
    }
    
    $exif = @exif_read_data($filePath);
    if ($exif === false) {
        return null;
    }
    
    // Extract key EXIF data
    $exifData = [];
    
    // Camera info
    if (isset($exif['Make'])) $exifData['camera_make'] = $exif['Make'];
    if (isset($exif['Model'])) $exifData['camera_model'] = $exif['Model'];
    
    // Date taken
    if (isset($exif['DateTime'])) $exifData['date_taken'] = $exif['DateTime'];
    if (isset($exif['DateTimeOriginal'])) $exifData['date_original'] = $exif['DateTimeOriginal'];
    
    // Lens and exposure
    if (isset($exif['FocalLength'])) $exifData['focal_length'] = $exif['FocalLength'];
    if (isset($exif['FNumber'])) $exifData['f_number'] = $exif['FNumber'];
    if (isset($exif['ExposureTime'])) $exifData['exposure_time'] = $exif['ExposureTime'];
    if (isset($exif['ISOSpeedRatings'])) $exifData['iso'] = $exif['ISOSpeedRatings'];
    
    return !empty($exifData) ? $exifData : null;
}

/**
 * Recursively scan a directory and build file tree structure
 * 
 * Walks through all subdirectories and files, creating a hierarchical structure
 * with metadata for each entry. Generates thumbnails for images on-the-fly.
 * 
 * @param string $dirPath Absolute path to directory being scanned
 * @param string $basePath Absolute path to resources root (for calculating relative paths)
 * @param string $publicPath Absolute path to public directory (for thumbnail storage)
 * @param array|null &$structure Reference to structure array (used in recursion)
 * @return array Directory tree structure with 'name', 'type', 'path', 'children' keys
 */
function scanDirectory($dirPath, $basePath, $publicPath, &$structure = null) {
    if ($structure === null) {
        $structure = [
            'name' => basename($dirPath),
            'type' => 'directory',
            'path' => '/',
            'children' => []
        ];
    }
    
    $items = @scandir($dirPath);
    if ($items === false) {
        return $structure;
    }
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $itemPath = $dirPath . DIRECTORY_SEPARATOR . $item;
        $relativePath = str_replace($basePath, '', $itemPath);
        $relativePath = ltrim($relativePath, DIRECTORY_SEPARATOR);
        $relativePath = str_replace('\\', '/', $relativePath);
        
        if (is_dir($itemPath)) {
            // Directory
            $subDir = [
                'name' => $item,
                'type' => 'directory',
                'path' => '/' . $relativePath,
                'children' => []
            ];
            
            // Recursively scan subdirectory
            scanDirectory($itemPath, $basePath, $publicPath, $subDir);
            
            $structure['children'][] = $subDir;
        } else {
            // File
            $size = filesize($itemPath);
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            
            $fileNode = [
                'name' => $item,
                'type' => 'file',
                'path' => '/' . $relativePath,
                'size' => $size,
                'extension' => $ext,
                'media' => getMediaPath(dirname($relativePath), $item, $itemPath, $publicPath)
            ];
            
            // Add image-specific metadata
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'tif', 'tiff'])) {
                $dimensions = getImageDimensions($itemPath);
                if ($dimensions) {
                    $fileNode['dimensions'] = $dimensions;
                }
                
                $exif = getExifData($itemPath);
                if ($exif) {
                    $fileNode['exif'] = $exif;
                }
            }
            
            $structure['children'][] = $fileNode;
        }
    }
    
    return $structure;
}

/**
 * Format file size in human-readable format
 * 
 * Converts bytes to KB, MB, GB with appropriate units.
 * Example: 1536 bytes → "1.5 KB"
 * 
 * @param int $bytes File size in bytes
 * @return string Formatted size with unit (e.g., "2.5 MB")
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 of files in directory tree
 * 
 * Recursively sums file sizes for all files in a directory structure.
 * Modifies the node structure by reference.
 * 
 * @param array &$node Node from file tree structure (by reference)
 * @return int Total size in bytes
    
    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Calculate total size recursively
 */
function calculateSize(&$node) {
    if ($node['type'] === 'file') {
        return $node['size'];
    } else {
        $total = 0;
        if (isset($node['children'])) {
            foreach ($node['children'] as &$child) {
                $total += calculateSize($child);
         complete resources model with metadata
 * 
 * Main entry point for scanning. Creates a complete JSON model including:
 * - Hierarchical file tree
 * - Metadata (scan time, total size, base path)
 * - Thumbnails and icons for all files
 * 
 * @param string $basePath Absolute path to resources directory
 * @param string $publicPath Absolute path to public directory
 * @return array|null Complete model array, or null if directory doesn't exist
        }
        return $total;
    }
}
/**
 * Build resources model as array
 */
function buildResourcesModel($basePath, $publicPath) {
    if (!is_dir($basePath)) {
        return null;
    }
    $treeresources model to cache file
 * 
 * Serializes the model to pretty-printed JSON and writes to CACHE_PATH.
 * Creates parent directory if needed. Suppresses errors for read-only scenarios.
 * 
 * @param array $output Complete resources model from buildResourcesModel()
 * @param string $outputPath Absolute path to cache file location
 * @return bool True on successful write, false on failurrectory($basePath, $basePath, $publicPath);
    $output = [
        'metadata' => [
            'scanned_at' => date('Y-m-d H:i:s'),
            'base_path' => '/resources',
            'total_size' => 0
        ],
        'resources' => $tree
    ];
    $output['metadata']['total_size'] = calculateSize($tree);
    $output['metadata']['formatted_size'] = formatFileSize($output['metadata']['total_size']);
    return $output;
}

/**
 * Write cache file
 */
function writeResourcesCache($output, $outputPath) {
    $jsonContent = json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    $writeResult = @file_put_contents($outputPath, $jsonContent);
    return $writeResult !== false;
}

// If accessed directly, perform scan and return status
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    header('Content-Type: application/json');
    if (!is_dir($basePath)) {
        header('HTTP/1.1 404 Not Found');
        echo json_encode([
            'success' => false,
            'message' => 'Resources directory not found: ' . $basePath
        ]);
        exit;
    }
    $output = buildResourcesModel($basePath, $publicPath);
    if ($output && writeResourcesCache($output, $outputPath)) {
        echo json_encode([
            'success' => true,
            'message' => 'Resources scanned successfully',
            'output_file' => 'resources.json',
            'total_size' => $output['metadata']['formatted_size'],
            'scanned_at' => $output['metadata']['scanned_at']
        ]);
    } else {
        header('HTTP/1.1 500 Internal Server Error');
        echo json_encode([
            'success' => false,
            'message' => 'Failed to write output file: ' . $outputPath,
            'error' => error_get_last()
        ]);
    }
}
?>
