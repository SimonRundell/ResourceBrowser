<?php
/**
 * Resource Scanner - Scans /public/resources and builds a JSON model
 * Extracts file metadata including size, type, dimensions, EXIF data
 * Generates reference to thumbnails and icons
 */

// Get the base path
$basePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'resources';
$outputPath = __DIR__ . DIRECTORY_SEPARATOR . 'resources.json';
$publicPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';

// Initialize the file tree
$fileTree = [];

/**
 * Generate a thumbnail for an image file
 */
function generateThumbnail($sourceFile, $thumbnailPath, $maxWidth = 300, $maxHeight = 300) {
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
 * Get the appropriate icon or thumbnail for a file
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
        'txt' => 'txt-icon.png',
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
        ];
    }
    return null;
}

/**
 * Extract EXIF data from image
 */
function getExifData($filePath) {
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
 * Recursively scan directory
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
 * Format file size for display
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    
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
            }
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
    $tree = scanDirectory($basePath, $basePath, $publicPath);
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
