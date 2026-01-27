# Resource Browser API

Backend PHP API for the Resource Browser application. Provides endpoints for scanning directories, caching file metadata, and creating zip archives for download.

## Architecture

The API uses a configuration-based approach with paths defined in `.env` file:
- **config.php**: Loads environment configuration and defines path constants
- **resources.php**: Serves cached file tree (triggers background scan if stale)
- **scan.php**: Manual scan trigger endpoint
- **scanResources.php**: Core scanning library with thumbnail generation
- **zip.php**: Bulk download endpoint with platform detection

## Configuration

All paths are configurable via the `.env` file. See [CONFIG.md](../CONFIG.md) for detailed configuration guide.

Key configuration constants:
- `RESOURCES_PATH`: Directory to scan for files
- `CACHE_PATH`: Location for resources.json cache
- `TEMP_DOWNLOADS_PATH`: Where to create zip files
- `SCAN_INTERVAL`: Seconds between automatic scans (default: 3600)

## PHP Scripts

### `config.php`
**Purpose**: Configuration loader for all API scripts

**Functionality**:
- Parses `.env` file in `KEY=VALUE` format
- Defines PHP constants with fallback defaults
- Validates path existence and logs warnings
- Required by all other API scripts

**Constants Defined**:
- `RESOURCES_PATH` - Absolute path to resources directory
- `PUBLIC_PATH` - Absolute path to public directory
- `DOWNLOADS_PATH` - Path for served zip files
- `THUMBNAILS_PATH` - Path for generated thumbnails
- `CACHE_PATH` - Location for resources.json cache
- `TEMP_DOWNLOADS_PATH` - Temporary location for zip creation
- `SCAN_INTERVAL` - Seconds between automatic scans

### `resources.php`
**Purpose**: Main endpoint for retrieving file tree

**Functionality**:
- Serves cached resources.json immediately (fast response)
- Checks cache age against SCAN_INTERVAL
- Triggers non-blocking background scan if cache is stale or missing
- Falls back to synchronous scan if no cache exists

**Caching Strategy**:
- Always serves existing cache first (even if stale)
- Background scan updates cache for next request
- Non-blocking design ensures fast response times

**Response Format**: JSON file tree with metadata (see resources.json structure below)

### `scan.php`
**Purpose**: Manual scan trigger endpoint

**Functionality**:
- Forces immediate scan of RESOURCES_PATH
- Rebuilds resources.json cache file
- Returns scan results with metadata
- Used by frontend "Rescan" button and background scan process

**Use Cases**:
- Manual refresh after adding/removing files
- Debugging cache issues
- Initial cache creation
- Background scan triggered by resources.php

**Response Example**:
```json
{
  "success": true,
  "message": "Resources scanned successfully",
  "output_file": "resources.json",
  "total_size": "2.45 MB",
  "scanned_at": "2026-01-23 19:50:00"
}
```

### `scanResources.php`
**Purpose**: Core scanning library with thumbnail generation

**Key Functions**:
- `buildResourcesModel($basePath, $publicPath)` - Main scanner entry point
- `scanDirectory($dirPath, $basePath, $publicPath, &$structure)` - Recursive directory walker
- `generateThumbnail($sourceFile, $thumbnailPath, $maxWidth, $maxHeight)` - Image thumbnail creation
- `getMediaPath($relativePath, $fileName, $fullPath, $publicPath)` - Maps files to thumbnails/icons
- `getImageDimensions($filePath)` - Extracts image width/height
- `getExifData($filePath)` - Reads camera metadata from photos
- `formatFileSize($bytes)` - Human-readable size formatting
- `calculateSize(&$node)` - Recursive size calculation
- `writeResourcesCache($output, $outputPath)` - Saves JSON to cache file

**Features**:
- Recursive directory scanning with full metadata extraction
- Automatic thumbnail generation for images (JPG, PNG, GIF, WebP)
- EXIF data extraction for photos (camera, settings, GPS)
- Icon mapping for non-image file types
- SVG files copied to thumbnails (scalable)
- Memory limit: 256MB, execution time: 300 seconds

**Dependencies**:
- **GD extension** (optional): For thumbnail generation
- **EXIF extension** (optional): For photo metadata

**Can Be Run**:
- Directly via web: Access `/api/scanResources.php`
- Via CLI: `php scanResources.php` (requires PHP CLI)
- Called from scan.php or resources.php

### `zip.php`
**Purpose**: Bulk download endpoint with platform detection

**Functionality**:
- Accepts POST request with array of file paths
- Creates ZIP archive with selected files
- Platform-aware serving strategy:
  - **Windows/Dev**: Serves file directly with readfile()
  - **Linux/Prod**: Returns JSON with download URL for Apache
- Security: Directory traversal protection
- Automatic cleanup of old zip files (> 1 hour)

**Platform Detection Logic**:
```php
$shouldServeDirectly = (TEMP_DOWNLOADS_PATH !== DOWNLOADS_PATH) || 
                       (stripos(PHP_OS, 'WIN') === 0);
```

**Request Format**:
```json
POST /api/zip.php
Content-Type: application/json

{
  "files": [
    "/Excel/example.xlsx",
    "/Word Documents/report.docx"
  ]
}
```

**Response (Linux)**:
```json
{
  "success": true,
  "download_url": "/downloads/resources_1234567890.zip",
  "filename": "resources_1234567890.zip",
  "size": 1048576
}
```

**Response (Windows)**: Direct file download with `application/zip` content-type

**Requirements**:
- PHP ZipArchive extension must be installed
- TEMP_DOWNLOADS_PATH must be writable

## API Endpoints

### GET /api/resources.php
**Purpose**: Retrieve cached file tree

**Method**: GET

**Response**: Returns cached resources.json with complete file tree

**Caching Behavior**:
- Serves existing cache immediately (even if stale)
- Triggers background scan if cache age > SCAN_INTERVAL
- Falls back to synchronous scan if no cache exists

**Response Structure**:
```json
{
  "metadata": {
    "scanned_at": "2026-01-23 19:50:00",
    "base_path": "/resources",
    "total_size": 2560000,
    "formatted_size": "2.45 MB"
  },
  "resources": {
    "name": "resources",
    "type": "directory",
    "path": "/",
    "children": [
      {
        "name": "example.jpg",
        "type": "file",
        "path": "/example.jpg",
        "size": 102400,
        "extension": "jpg",
        "media": "/thumbnails/example.jpg or /assets/image-icon.png",
        "dimensions": {
          "width": 1920,
          "height": 1080
        },
        "exif": {
          "camera_make": "Canon",
          "date_taken": "2023-06-15 10:30:00",
          "focal_length": "50mm"
        }
      }
    ]
  }
}
```

### GET /api/scan.php
**Purpose**: Force immediate resource scan

**Method**: GET

**Response**: Scan status with metadata

**Use Cases**:
- Manual refresh via "Rescan" button
- Background scan triggered by resources.php
- Debugging and testing

**Response Example**:
```json
{
  "success": true,
  "message": "Resources scanned successfully",
  "output_file": "resources.json",
  "total_size": "2.45 MB",
  "scanned_at": "2026-01-23 19:50:00"
}
```

**Error Response**:
```json
{
  "success": false,
  "message": "Resources directory not found: /path/to/resources"
}
```

### POST /api/zip.php
**Purpose**: Create and download zip archive of selected files

**Method**: POST

**Request Body**:
```json
{
  "files": [
    "/Excel/spreadsheet.xlsx",
    "/Word Documents/report.docx"
  ]
}
```

**Response (Windows/Dev)**: 
- Binary zip file download
- Content-Type: `application/zip`
- Content-Disposition: `attachment; filename="resources_1234567890.zip"`

**Response (Linux/Prod)**:
```json
{
  "success": true,
  "download_url": "/downloads/resources_1234567890.zip",
  "filename": "resources_1234567890.zip",
  "size": 1048576
}
```

**Error Response (400/500)**:
```json
{
  "success": false,
  "message": "No files specified"
}
```

**Features**:
- Platform-aware serving (Windows: direct, Linux: URL)
- Directory traversal protection
- Maximum size validation (handled in frontend)
- Automatic cleanup of old zips (> 1 hour)

## resources.json Structure

The cached file tree generated by scanResources.php:

```json
{
  "metadata": {
    "scanned_at": "2026-01-23 19:50:00",
    "base_path": "/resources",
    "total_size": 2560000,
    "formatted_size": "2.45 MB"
  },
  "resources": {
    "name": "resources",
    "type": "directory",
    "path": "/",
    "children": [
      {
        "name": "example.jpg",
        "type": "file",
        "path": "/example.jpg",
        "size": 524288,
        "extension": "jpg",
        "media": "/thumbnails/example.jpg",
        "dimensions": {
          "width": 1920,
          "height": 1080
        },
        "exif": {
          "camera_make": "Canon",
          "camera_model": "EOS 5D",
          "date_taken": "2023-06-15 10:30:00",
          "focal_length": "50mm",
          "f_number": "2.8",
          "iso": "400"
        }
      },
      {
        "name": "Subfolder",
        "type": "directory",
        "path": "/Subfolder",
        "children": [...]
      }
    ]
  }
}
```

## File Type Support

### Image Files
**Supported Formats**: JPG, JPEG, PNG, GIF, WebP, SVG, TIF, TIFF

**Metadata Extracted**:
- **dimensions**: Width and height in pixels (via getimagesize)
- **exif**: Camera metadata from JPEG/TIFF files (requires EXIF extension)
  - camera_make, camera_model
  - date_taken, date_original
  - focal_length, f_number, exposure_time, iso

**Thumbnail Generation**:
- Automatic thumbnail creation for JPG, PNG, GIF, WebP (requires GD extension)
- Saved as JPEG at 300x300px max (maintains aspect ratio)
- Transparency preserved for PNG/GIF
- SVG files copied to thumbnails unchanged (scalable)
- TIFF files use actual file (no thumbnail)

### Document Files
**Office Documents**: DOC, DOCX, XLS, XLSX, PPT, PPTX  
**PDF Documents**: PDF  
**Text Files**: TXT

**Icons**: Mapped to icon images in `/public/assets/`
- `word-icon.png` - Word documents
- `excel-icon.png` - Excel spreadsheets
- `powerpoint-icon.png` - PowerPoint presentations
- `pdf-icon.png` - PDF files
- `txt-icon.png` - Text files
- `file-icon.png` - Generic fallback

### Media Files
**Video**: MP4, MOV, AVI → `video-icon.png`  
**Audio**: MP3 → `audio-icon.png`  
**Archives**: ZIP → `zip-icon.png`

## Thumbnails

Thumbnails mirror the directory structure of RESOURCES_PATH:

**Examples**:
- File: `/resources/Photos/vacation.jpg`
- Thumbnail: `/thumbnails/Photos/vacation.jpg`

**Storage**:
- Stored in THUMBNAILS_PATH (configured in .env)
- Generated on-demand during scan
- JPEG format, 85% quality
- Maximum dimensions: 300x300px (maintains aspect ratio)

## Frontend Integration

### Fetching Resources
```javascript
// Load cached file tree on component mount
useEffect(() => {
  fetch('/api/resources.php')
    .then(res => res.json())
    .then(data => {
      setResources(data.resources)
      setMetadata(data.metadata)
    })
    .catch(err => console.error('Failed to load resources:', err))
}, [])
```

### Triggering Manual Scan
```javascript
async function rescan() {
  try {
    setLoading(true)
    const response = await fetch('/api/scan.php')
    const result = await response.json()
    
    if (result.success) {
      console.log(`Scanned ${result.total_size} in ${result.scanned_at}`)
      // Reload resources
      window.location.reload()
    } else {
      console.error('Scan failed:', result.message)
    }
  } catch (error) {
    console.error('Scan error:', error)
  } finally {
    setLoading(false)
  }
}
```

### Downloading Multiple Files as Zip
```javascript
async function downloadZip(selectedFiles) {
  try {
    setLoading(true)
    const paths = selectedFiles.map(f => f.path)
    
    const res = await fetch('/api/zip.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ files: paths })
    })
    
    const contentType = res.headers.get('content-type')
    
    // Windows/Dev: Direct file download
    if (contentType?.includes('application/zip')) {
      const blob = await res.blob()
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `resources_${Date.now()}.zip`
      document.body.appendChild(a)
      a.click()
      window.URL.revokeObjectURL(url)
      document.body.removeChild(a)
    } 
    // Linux/Prod: Download URL
    else if (contentType?.includes('application/json')) {
      const result = await res.json()
      if (result.success) {
        window.location.href = result.download_url
      } else {
        throw new Error(result.message)
      }
    }
  } catch (error) {
    console.error('Download error:', error)
  } finally {
    setLoading(false)
  }
}
```

## Requirements

### PHP Version
- **Minimum**: PHP 7.4
- **Recommended**: PHP 8.0+
- **Tested**: PHP 8.4.11

### Required PHP Extensions
- **Core**: Standard PHP installation (file functions, JSON)
- **ZipArchive**: Required for bulk downloads (php-zip package)

### Optional PHP Extensions
- **GD**: For thumbnail generation (highly recommended)
  - Install: `sudo apt install php-gd` (Linux) or enable in php.ini (Windows)
- **EXIF**: For photo metadata extraction (recommended)
  - Install: `sudo apt install php-exif` (Linux) or enable in php.ini (Windows)

### File System Permissions
- **Read**: RESOURCES_PATH directory and all subdirectories
- **Write**: 
  - CACHE_PATH location (for resources.json)
  - TEMP_DOWNLOADS_PATH (for zip creation)
  - THUMBNAILS_PATH (for thumbnail storage)

### Server Requirements
- Apache 2.4+ with mod_rewrite (for .htaccess support)
- OR any web server that can serve PHP files
- Sufficient memory: 256MB recommended for large directory scans
- Execution time: 300 seconds recommended for initial scans

## Configuration

All paths are configured via the `.env` file in the `/api/` directory.

See [CONFIG.md](../CONFIG.md) for detailed configuration guide with examples for:
- Development setup (Windows/Laragon)
- Production deployment (Linux/Apache)
- Permission-restricted environments (Samba shares, etc.)

## Cache Management

### Cache File
- **Location**: Defined by CACHE_PATH in .env (default: project_root/resources.json)
- **Format**: JSON with file tree and metadata
- **Update Strategy**: 
  - Automatic background scan when age > SCAN_INTERVAL
  - Manual scan via /api/scan.php endpoint
  - First request: Synchronous scan if no cache exists

### Forcing Cache Refresh
```bash
# Delete cache file
rm resources.json

# Or trigger manual scan
curl http://localhost/api/scan.php
```

### Cache Age
Controlled by SCAN_INTERVAL in .env:
```
SCAN_INTERVAL=3600  # 1 hour (default)
SCAN_INTERVAL=1800  # 30 minutes
SCAN_INTERVAL=86400 # 24 hours
```

## Debugging

### Enable Error Logging
Errors are logged to PHP error log. Check:
- **Linux**: `/var/log/apache2/error.log` or `/tmp/zip_errors.log` (zip.php specific)
- **Windows**: Check XAMPP/Laragon logs directory

### Debug Endpoint
Access `http://localhost/api/debug.php` to check:
- Configuration values (all paths)
- Directory existence and permissions
- PHP extensions status
- File counts and sizes

### Common Issues

**"ZipArchive not found"**:
```bash
# Install php-zip extension
sudo apt install php-zip
sudo systemctl restart apache2
```

**"Permission denied" writing cache**:
```bash
# Option 1: Change CACHE_PATH to /tmp/
echo "CACHE_PATH=/tmp/resources.json" >> api/.env

# Option 2: Fix permissions
sudo chown www-data:www-data resources.json
sudo chmod 644 resources.json
```

**"Thumbnails not generating"**:
```bash
# Install GD extension
sudo apt install php-gd
sudo systemctl restart apache2

# Verify in PHP
php -m | grep -i gd
```

## Performance Considerations

### Large Directories
- **Memory**: Increase if needed in scanResources.php (currently 256MB)
- **Execution Time**: Increase if needed in scanResources.php (currently 300s)
- **Scan Interval**: Increase SCAN_INTERVAL for very large directories

### Optimization Tips
- Use thumbnail generation (GD extension) to reduce preview loading times
- Set SCAN_INTERVAL appropriately based on how often files change
- Use TEMP_DOWNLOADS_PATH in /tmp/ for faster zip creation
- Enable mod_deflate in Apache for JSON compression

## Security

### Directory Traversal Protection
All file paths are sanitized in zip.php:
```php
$filePath = str_replace(['../', '..\\'], '', $filePath);
```

### CORS Configuration
All endpoints include CORS headers for cross-origin development:
```php
header('Access-Control-Allow-Origin: *');
```

**Production**: Consider restricting CORS to specific domains in production.

### File Access Control
- Resources are served from PUBLIC_PATH (web-accessible)
- Scanner respects file system permissions
- No authentication implemented (add as needed for your use case)

## License

This API is part of the Resource Browser project. See root README.md for license information.
