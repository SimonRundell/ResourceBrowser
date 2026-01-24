# Resource Browser

A modern web application for browsing and previewing files stored on a server. Built with React + Vite frontend and PHP backend, featuring automatic thumbnail generation and an intuitive file explorer interface.

## Features

- **File Browsing**: Navigate through directories with a collapsible tree structure
- **Automatic Thumbnails**: Generates optimized thumbnails for images (JPG, PNG, GIF, WebP) on first scan
- **SVG Support**: Copies SVG files to thumbnails for scalable vector graphics preview
- **File Previews**: 
  - Image previews with EXIF data (camera info, dimensions, etc.)
  - PDF inline viewing
  - File type icons for documents (Word, Excel, PowerPoint, etc.)
- **File Metadata**: Displays file size, dimensions, and relevant EXIF information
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
- Word (.doc, .docx)
- Excel (.xls, .xlsx)
- PowerPoint (.ppt, .pptx)
- Text files (.txt)

## Thumbnail Generation

Thumbnails are automatically generated during scan:
- Maximum size: 300x300px
- Format: JPEG (quality 85)
- Maintains aspect ratio
- Preserves transparency for PNG/GIF
- Stored in `public/thumbnails/` with same directory structure

## License

MIT

## Author

Simon Rundell
