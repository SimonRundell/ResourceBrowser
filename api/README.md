# Resource Browser API

This API scans the `/public/resources` directory and generates a JSON model of all files with metadata.

## PHP Scripts

### `scanResources.php`
The core scanning script. Can be:
- **Run directly via web**: Call `/api/scan` endpoint
- **Run via CLI**: `php scanResources.php` (requires PHP CLI installed)
- **Called from index.php**: Executed when `/api/scan` is accessed

Generates `resources.json` with full file tree and metadata.

### `index.php`
RESTful API endpoint handler. Routes requests to appropriate handlers.

## API Endpoints

### GET /api/scan
Scans the resources directory and generates/updates the `resources.json` cache file.

**Response:**
```json
{
  "success": true,
  "message": "Resources scanned successfully",
  "output_file": "resources.json",
  "total_size": "2.45 MB",
  "scanned_at": "2026-01-23 19:50:00"
}
```

### GET /api/resources
Returns the cached resources JSON (from last scan).

**Response Structure:**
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

## File Metadata Collected

### All Files
- **name**: Filename
- **type**: "file" or "directory"
- **path**: Relative path from /resources
- **size**: File size in bytes
- **extension**: File extension (lowercase)
- **media**: Path to thumbnail or icon image

### Images (jpg, jpeg, png, gif, webp, svg, tif, tiff)
- **dimensions**: `{width, height}` in pixels
- **exif**: Extracted EXIF metadata (if available)
  - camera_make, camera_model
  - date_taken, date_original
  - focal_length, f_number, exposure_time, iso

## File Type Icons

Icons are referenced from `/public/assets/`. The script looks for files like:
- `pdf-icon.png`
- `doc-icon.png`
- `xls-icon.png`
- `ppt-icon.png`
- `image-icon.png`
- `file-icon.png` (generic fallback)

## Thumbnails

Thumbnails are stored in `/public/thumbnails/` mirroring the directory structure of `/public/resources/`.

For example:
- File: `/public/resources/Excel/spreadsheet.xlsx`
- Thumbnail: `/public/thumbnails/Excel/spreadsheet.jpg`

## Usage in React Frontend

```javascript
// Fetch resources on component mount
useEffect(() => {
  fetch('/api/resources')
    .then(res => res.json())
    .then(data => setResources(data.resources))
    .catch(err => console.error('Failed to load resources:', err));
}, []);

// Trigger a rescan
async function rescanResources() {
  const response = await fetch('/api/scan');
  const result = await response.json();
  if (result.success) {
    // Refresh the resources
    window.location.reload();
  }
}
```

## Requirements

- PHP 5.4+ (for basic functionality)
- PHP 5.2+ (for EXIF support, optional)
- Write permissions in `/api/` directory
- Read permissions in `/public/resources/` directory

## Cache

The `resources.json` file is the cached output. Delete or modify it to force a rescan.
