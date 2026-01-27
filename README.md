# Resource Browser

A modern web application for browsing and previewing files stored on a server. Built with React + Vite frontend and PHP backend, featuring automatic thumbnail generation, bulk zip downloads, and an intuitive file explorer interface.

## Features

- **File Browsing**: Navigate through directories with a collapsible tree structure that persists state
- **Multi-File Selection**: Checkbox selection for multiple files with visual feedback
- **Bulk Download**: Download multiple selected files as a single zip archive (500MB limit)
- **Smart Download Handling**: Automatically serves zip files directly in restricted environments, or via download URL in production
- **Automatic Thumbnails**: Generates optimized thumbnails for images (JPG, PNG, GIF, WebP) on first scan
- **SVG Support**: Copies SVG files to thumbnails for scalable vector graphics preview
- **File Previews**: 
  - Image previews with EXIF data (camera info, dimensions, etc.)
  - PDF inline viewing
  - Microsoft Office documents (Word, Excel, PowerPoint) via Office Online Viewer
  - Text file preview (first 500 characters)
  - File type icons for documents
  - Sticky preview panel that stays visible while scrolling
- **Loading Modals**: Visual feedback during resource loading and zip preparation
- **File Metadata**: Displays file size, dimensions, and relevant EXIF information
- **Lazy Scanning**: Automatic background scan when cache is stale or missing
- **Configurable Paths**: Flexible path configuration via `.env` file for different server environments
- **About Modal**: Built-in modal for app information and usage instructions
- **Creative Commons Licensing**: License notice displayed with resources
- **Responsive Design**: Clean, modern UI that works across devices
- **Download Support**: Direct download links for all files

## Tech Stack

### Frontend
- **React 18** - UI framework with hooks
- **Vite 7** - Build tool and dev server
- **CSS3** - Custom styling with animations

### Backend
- **PHP 8.4** - Server-side processing
- **Apache 2.4** - Web server with mod_rewrite
- **GD Library** (optional) - Image thumbnail generation
- **ZipArchive** - Bulk file downloads

## Project Structure

```
ResourceBrowser/
├── api/                    # PHP backend
│   ├── config.php          # Configuration loader (.env parser)
│   ├── resources.php       # API endpoint for file tree
│   ├── scan.php           # API endpoint to trigger scan
│   ├── scanResources.php  # File scanning and thumbnail generation
│   ├── zip.php            # API endpoint for bulk zip downloads
│   ├── debug.php          # Debugging endpoint for server diagnostics
│   ├── .env               # Environment configuration (not in git)
│   ├── .env.example       # Example configuration
│   └── .htaccess          # Apache routing for API
├── public/                # Static assets
│   ├── assets/            # File type icons
│   ├── resources/         # Your files to browse (not in git)
│   ├── downloads/         # Generated zip files (not in git)
│   ├── thumbnails/        # Generated thumbnails (not in git)
│   ├── .config.json       # Frontend configuration (not in git)
│   └── config.json.example # Example frontend config
├── src/                   # React source code
│   ├── App.jsx            # Main application component
│   ├── App.css            # Application styles
│   ├── cmFloatAd.jsx     # Advertisement component
│   └── main.jsx           # Entry point
├── dist/                  # Production build output
├── .htaccess              # Root Apache routing
├── vite.config.js         # Vite configuration
├── README.md              # This file
└── CONFIG.md              # Detailed configuration guide
```

## Installation

### Prerequisites
- Node.js (v16 or higher)
- Apache web server with mod_rewrite enabled
- PHP 8.0+ with the following extensions:
  - `json` (required)
  - `mbstring` (required)
  - `zip` (required for bulk downloads)
  - `gd` (optional, for thumbnail generation)
  - `exif` (optional, for image metadata)
- Git

### Setup Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/SimonRundell/ResourceBrowser.git
   cd ResourceBrowser
   ```

2. **Install dependencies**
   ```bash
   npm install
   ```

3. **Configure backend**
   ```bash
   cp api/.env.example api/.env
   ```
   Edit `api/.env` and set the paths for your environment (see Configuration section)

4. **Configure frontend**
   ```bash
   cp public/config.json.example public/.config.json
   ```
   Edit `public/.config.json`:
   ```json
   {
     "appName": "Teaching Resources",
     "apiBaseUrl": "http://localhost:5173"
   }
   ```

5. **Add your files**
   Place the files you want to browse in `public/resources/`

6. **Start development server**
   ```bash
   npm run dev
   ```
   The application will be available at `http://localhost:5173`

7. **Initial scan**
   Click the "Rescan" button to scan your files and generate thumbnails

## Configuration

See [CONFIG.md](CONFIG.md) for detailed configuration documentation.

### Quick Configuration Reference

**Frontend** (`public/.config.json`):
- `appName`: Application title displayed in header
- `apiBaseUrl`: Base URL for API calls

**Backend** (`api/.env`):
- `RESOURCES_PATH`: Absolute path to files directory
- `PUBLIC_PATH`: Absolute path to public directory
- `DOWNLOADS_PATH`: Path where zip downloads are stored
- `THUMBNAILS_PATH`: Path for generated thumbnails
- `CACHE_PATH`: Path for resources.json cache file (optional, for permission-restricted environments)
- `TEMP_DOWNLOADS_PATH`: Temporary directory for zip creation (optional, defaults to DOWNLOADS_PATH)
- `SCAN_INTERVAL`: Seconds between automatic scans (default: 3600)

### Environment-Specific Configuration

**Development on Windows/Laragon:**
- Frontend runs on Vite dev server (port 5173)
- Backend runs on Apache (port 80)
- Vite proxies `/api/*` calls to Apache
- Zip files served directly from PHP

**Production on Linux:**
- Frontend and backend served from same Apache instance
- Uses `.htaccess` rewrites for clean URLs
- Zip files served via download URL or direct based on configuration

## API Endpoints

- `GET /api/resources.php` - Returns JSON tree of all files and directories
- `GET /api/scan.php` - Triggers a rescan of the file system and regenerates thumbnails
- `POST /api/zip.php` - Creates and downloads a zip archive of selected files (requires JSON body with `files` array)
- `GET /api/debug.php` - Diagnostic endpoint showing PHP configuration and paths
- `GET /resources/{path}` - Direct file access
- `GET /thumbnails/{path}` - Thumbnail access
- `GET /downloads/{filename}` - Zip file download

## Development

### Run dev server
```bash
npm run dev
```

### Build for production
```bash
npm run build
```

### Preview production build
```bash
npm run preview
```

### Debugging

1. Check PHP configuration: `https://yourserver.com/api/debug.php`
2. Check error logs:
   - PHP errors: `/tmp/zip_errors.log` (or configured log location)
   - Apache errors: System error log
3. Browser console: Check Network tab for API responses

## Deployment

1. Build the frontend:
   ```bash
   npm run build
   ```

2. Deploy the `dist/` folder contents and `api/` folder to your web server

3. Configure Apache DocumentRoot to the deployment directory

4. Create and configure `api/.env` with production paths

5. Create and configure `.config.json` with production `apiBaseUrl`

6. Ensure proper permissions:
   ```bash
   # On Linux
   sudo chown -R www-data:www-data /path/to/deployed/files
   sudo chmod 755 /path/to/public/downloads
   sudo chmod 755 /path/to/public/thumbnails
   ```

7. Test the deployment and run initial scan

## Troubleshooting

### Permission Issues
If you encounter write permission errors, you can:
1. Use `CACHE_PATH=/tmp/resources.json` in `.env`
2. Use `TEMP_DOWNLOADS_PATH=/tmp` in `.env`
3. Adjust file ownership/permissions appropriately

### Missing PHP Extensions
Install required extensions:
```bash
# Ubuntu/Debian
sudo apt-get install php-zip php-gd php-mbstring php-exif
sudo systemctl restart apache2
```

### Tree Collapses When Selecting Files
This has been fixed - the tree state is now maintained in parent component state using `useCallback` hooks.

### Zip Downloads Return 404
Ensure `.htaccess` rewrite rules are working, or use `TEMP_DOWNLOADS_PATH` to serve directly from PHP.

## License

MIT License - See LICENSE file for details

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes with proper documentation
4. Test in both dev and production environments
5. Submit a pull request

## File Support

### Images (with thumbnails)
- JPG/JPEG
- PNG
- GIF
- WebP

### Images (served as-is)
- SVG (copied to thumbnails)
- TIFF

### Documents (with icons)
- PDF (inline preview)
- Word (.doc, .docx) - preview via Microsoft Office Online Viewer
- Excel (.xls, .xlsx) - preview via Microsoft Office Online Viewer
- PowerPoint (.ppt, .pptx) - preview via Microsoft Office Online Viewer
- Text files (.txt) - inline preview with first 500 characters

## Thumbnail Generation

Thumbnails are automatically generated during scan:
- Maximum size: 300x300px
- Format: JPEG (quality 85)
- Maintains aspect ratio
- Preserves transparency for PNG/GIF
- Stored in `public/thumbnails/` with same directory structure

## Lazy Scanning

The application implements lazy scanning to keep resource data fresh:
- Scan automatically triggers every 6 hours when accessing `/resources`
- Background execution doesn't block the API response
- Cache file (`api/resources.json`) served immediately
- Manual rescan available via "Rescan" button

## Multi-File Selection & Bulk Download

Users can select multiple files and download them as a zip archive:
- Checkbox selection for individual files
- Selection count and total size displayed in toolbar
- Preview updates to show last selected file
- Maximum zip size: 500MB (configurable in code)
- Automatic validation before zip creation
- Temporary zip files created server-side and auto-deleted after download
- Security: Directory traversal protection in PHP endpoint

## CORS Configuration

The application uses CORS headers in `.htaccess` to enable:
- Text file preview from Apache to Vite dev server
- Cross-origin resource fetching
- Microsoft Office Online Viewer access
- POST requests for zip downloads

## License

MIT

## Author

Simon Rundell (simonrundell@exe-coll.ac.uk)
