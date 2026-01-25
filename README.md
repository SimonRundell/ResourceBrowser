# Resource Browser

A modern web application for browsing and previewing files stored on a server. Built with React + Vite frontend and PHP backend, featuring automatic thumbnail generation and an intuitive file explorer interface.

## Features

- **File Browsing**: Navigate through directories with a collapsible tree structure
- **Multi-File Selection**: Checkbox selection for multiple files with visual feedback
- **Bulk Download**: Download multiple selected files as a single zip archive (500MB limit)
- **Automatic Thumbnails**: Generates optimized thumbnails for images (JPG, PNG, GIF, WebP) on first scan
- **SVG Support**: Copies SVG files to thumbnails for scalable vector graphics preview
- **File Previews**: 
  - Image previews with EXIF data (camera info, dimensions, etc.)
  - PDF inline viewing
  - Microsoft Office documents (Word, Excel, PowerPoint) via Office Online Viewer
  - Text file preview (first 500 characters)
  - File type icons for documents
  - Sticky preview panel that stays visible while scrolling
- **File Metadata**: Displays file size, dimensions, and relevant EXIF information
- **Lazy Scanning**: Automatic background scan every 6 hours when accessing resources
- **About Modal**: Built-in modal for app information and usage instructions
- **Creative Commons Licensing**: License notice displayed with resources
- **Responsive Design**: Clean, modern UI that works across devices
- **Download Support**: Direct download links for all files

## Tech Stack

### Frontend
- **React** - UI framework
- **Vite** - Build tool and dev server
- **CSS** - Custom styling

### Backend
- **PHP** - Server-side processing
- **Apache** - Web server with mod_rewrite
- **GD Library** - Image thumbnail generation

## Project Structure

```
ResourceBrowser/
├── api/                    # PHP backend
│   ├── resources.php       # API endpoint for file tree
│   ├── scan.php           # API endpoint to trigger scan
│   ├── scanResources.php  # File scanning and thumbnail generation
│   ├── zip.php            # API endpoint for bulk zip downloads
│   └── .htaccess          # Apache routing for API
├── public/                # Static assets
│   ├── assets/            # File type icons
│   ├── resources/         # Your files to browse (not in git)
│   ├── thumbnails/        # Generated thumbnails (not in git)
│   └── config.json        # Configuration file (not in git)
├── src/                   # React source code
│   ├── App.jsx            # Main application component
│   ├── App.css            # Application styles
│   └── main.jsx           # Entry point
├── .htaccess              # Root Apache routing
└── vite.config.js         # Vite configuration
```

## Installation

### Prerequisites
- Node.js (v16 or higher)
- Apache web server with mod_rewrite enabled
- PHP 7.4+ with GD extension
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

3. **Configure Apache**
   - Set Apache DocumentRoot to the project root directory
   - Ensure mod_rewrite is enabled
   - Ensure PHP is configured to serve .php files

4. **Create configuration file**
   ```bash
   cp public/config.json.example public/config.json
   ```
   Edit `public/config.json` and set the `apiBaseUrl` to your development server URL (default: `http://localhost:5173`)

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

### `public/config.json`
```json
{
  "apiBaseUrl": "http://localhost:5173"
}
```

- **apiBaseUrl**: The base URL for API calls (use Vite dev server URL during development)

### Development vs Production

**Development** (Vite dev server):
- Frontend: `http://localhost:5173` (Vite)
- Backend: `http://localhost` (Apache/PHP)
- Vite proxies API calls to Apache server

**Production**:
- Deploy both frontend and backend to the same Apache server
- Update `apiBaseUrl` in config.json to match production URL
- Build frontend with `npm run build`

## API Endpoints

- `GET /resources` - Returns JSON tree of all files and directories
- `GET /scan` - Triggers a rescan of the file system and regenerates thumbnails
- `POST /zip` - Creates and downloads a zip archive of selected files (requires JSON body with `files` array)
- `GET /resources/{path}` - Direct file download/access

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

Simon Rundell
