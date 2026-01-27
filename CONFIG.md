# Configuration Guide

## Overview

Resource Browser uses separate configuration files for frontend and backend, allowing flexible deployment across different environments. This guide covers all configuration options and common scenarios.

## Frontend Configuration

### File: `public/.config.json`

```json
{
  "appName": "Teaching Resources",
  "apiBaseUrl": "https://resources.simonrundell.com"
}
```

**Configuration Options:**

| Option | Type | Description | Example |
|--------|------|-------------|---------|
| `appName` | string | Application title shown in header | `"Teaching Resources"` |
| `apiBaseUrl` | string | Base URL for API calls | `"https://your-domain.com"` |

**Environment-Specific Values:**

- **Development**: `"apiBaseUrl": "http://localhost:5173"` (Vite dev server handles proxying)
- **Production**: `"apiBaseUrl": "https://your-domain.com"` (actual production URL)

### Creating Frontend Config

```bash
cp public/config.json.example public/.config.json
# Edit public/.config.json with your values
```

## Backend Configuration

### File: `api/.env`

The backend uses a `.env` file to configure all server paths and settings. This allows the same codebase to work across different server environments without code changes.

```env
# Required: Path Configuration
RESOURCES_PATH=/var/www/html/resources/resources
PUBLIC_PATH=/var/www/html/resources/
DOWNLOADS_PATH=/var/www/html/resources/downloads
THUMBNAILS_PATH=/var/www/html/resources/thumbnails

# Optional: Cache and Temporary Paths
CACHE_PATH=/tmp/resources.json
TEMP_DOWNLOADS_PATH=/tmp

# Optional: Scan Interval
SCAN_INTERVAL=3600
```

### Configuration Options

#### Required Paths

| Variable | Description | Example (Linux) | Example (Windows) |
|----------|-------------|-----------------|-------------------|
| `RESOURCES_PATH` | Absolute path to files directory | `/var/www/html/resources/resources` | `C:/laragon/www/ResourceBrowser/public/resources` |
| `PUBLIC_PATH` | Absolute path to public directory | `/var/www/html/resources/` | `C:/laragon/www/ResourceBrowser/public` |
| `DOWNLOADS_PATH` | Path for storing generated zip files | `/var/www/html/resources/downloads` | `C:/laragon/www/ResourceBrowser/public/downloads` |
| `THUMBNAILS_PATH` | Path for generated image thumbnails | `/var/www/html/resources/thumbnails` | `C:/laragon/www/ResourceBrowser/public/thumbnails` |

#### Optional Paths (Advanced Configuration)

| Variable | Description | When to Use | Default |
|----------|-------------|-------------|---------|
| `CACHE_PATH` | Location for resources.json cache file | When api directory isn't writable (Samba shares, permission-restricted environments) | `{project_root}/resources.json` |
| `TEMP_DOWNLOADS_PATH` | Temporary directory for zip creation | When downloads directory isn't writable, or you want automatic cleanup | Same as `DOWNLOADS_PATH` |

#### Other Settings

| Variable | Description | Default |
|----------|-------------|---------|
| `SCAN_INTERVAL` | Seconds between automatic resource scans | `3600` (1 hour) |

### Creating Backend Config

```bash
cd api
cp .env.example .env
# Edit .env with your environment-specific paths
```

### Fallback Behavior

If no `.env` file exists, the system attempts to calculate paths relative to the API directory:
- `RESOURCES_PATH`: `../public/resources`
- `PUBLIC_PATH`: `../public`
- `DOWNLOADS_PATH`: `../public/downloads`
- `THUMBNAILS_PATH`: `../public/thumbnails`

**⚠️ Warning**: Relative path calculation may fail in complex deployments. Always use explicit `.env` configuration in production.

## Environment-Specific Configurations

### Development on Windows (Laragon)

**Frontend** (`public/.config.json`):
```json
{
  "appName": "Resource Browser Dev",
  "apiBaseUrl": "http://localhost:5173"
}
```

**Backend** (`api/.env`):
```env
RESOURCES_PATH=C:/laragon/www/ResourceBrowser/public/resources
PUBLIC_PATH=C:/laragon/www/ResourceBrowser/public
DOWNLOADS_PATH=C:/laragon/www/ResourceBrowser/public/downloads
THUMBNAILS_PATH=C:/laragon/www/ResourceBrowser/public/thumbnails
SCAN_INTERVAL=3600
```

**Notes:**
- Use forward slashes `/` even on Windows
- Vite dev server runs on port 5173
- Apache runs on port 80
- Zip files are served directly from PHP (automatic)

### Development with Samba/Permission Issues

If your development server uses Samba shares with `nobody:nogroup` ownership:

**Backend** (`api/.env`):
```env
RESOURCES_PATH=/var/www/html/resources/resources
PUBLIC_PATH=/var/www/html/resources/
DOWNLOADS_PATH=/var/www/html/resources/downloads
THUMBNAILS_PATH=/var/www/html/resources/thumbnails

# Use /tmp for writable cache and downloads
CACHE_PATH=/tmp/resources.json
TEMP_DOWNLOADS_PATH=/tmp

SCAN_INTERVAL=3600
```

**Why this works:**
- `www-data` user can always write to `/tmp`
- Cache file is stored where PHP has permissions
- Zip files are created in `/tmp` and served directly by PHP
- No file permission conflicts

### Production on Linux

**Frontend** (`public/.config.json`):
```json
{
  "appName": "Teaching Resources",
  "apiBaseUrl": "https://resources.simonrundell.com"
}
```

**Backend** (`api/.env`):
```env
RESOURCES_PATH=/var/www/html/resources/resources
PUBLIC_PATH=/var/www/html/resources/
DOWNLOADS_PATH=/var/www/html/resources/downloads
THUMBNAILS_PATH=/var/www/html/resources/thumbnails
SCAN_INTERVAL=3600
```

**Setup Steps:**
```bash
# Set proper ownership
sudo chown -R www-data:www-data /var/www/html/resources

# Set proper permissions
sudo chmod 755 /var/www/html/resources
sudo chmod 775 /var/www/html/resources/downloads
sudo chmod 775 /var/www/html/resources/thumbnails
```

**Notes:**
- Zip files are served via Apache (download URL)
- Uses `.htaccess` rewrite rules
- Cache file written to project root

## How Path Configuration Works

The backend loads configuration through `api/config.php`:

1. **Checks for `.env` file** in `api/` directory
2. **Parses KEY=VALUE pairs**, stripping quotes
3. **Defines PHP constants** with values from `.env`
4. **Falls back to calculated paths** if `.env` missing
5. **Validates and creates** necessary directories

### Path Resolution Logic

```php
// From api/config.php
define('RESOURCES_PATH', $config['RESOURCES_PATH'] ?? (dirname(__DIR__) . '/public/resources'));
define('PUBLIC_PATH', $config['PUBLIC_PATH'] ?? (dirname(__DIR__) . '/public'));
define('DOWNLOADS_PATH', $config['DOWNLOADS_PATH'] ?? (dirname(__DIR__) . '/public/downloads'));
define('THUMBNAILS_PATH', $config['THUMBNAILS_PATH'] ?? (dirname(__DIR__) . '/public/thumbnails'));
define('CACHE_PATH', $config['CACHE_PATH'] ?? (dirname(__DIR__) . '/resources.json'));
define('TEMP_DOWNLOADS_PATH', $config['TEMP_DOWNLOADS_PATH'] ?? DOWNLOADS_PATH);
define('SCAN_INTERVAL', $config['SCAN_INTERVAL'] ?? 3600);
```

## Debugging Configuration

### Check Current Configuration

Visit `https://your-domain.com/api/debug.php` to see:
- PHP version and OS
- All configured paths
- Whether paths exist and are readable
- Available PHP extensions
- Environment file status

Example output:
```json
{
  "php_version": "8.4.11",
  "server_software": "Apache/2.4.64 (Ubuntu)",
  "php_extensions": {
    "gd": true,
    "exif": true,
    "json": true,
    "mbstring": true,
    "zip": true
  },
  "config": {
    "RESOURCES_PATH": "/var/www/html/resources/resources",
    "PUBLIC_PATH": "/var/www/html/resources/",
    "DOWNLOADS_PATH": "/var/www/html/resources/downloads",
    "THUMBNAILS_PATH": "/var/www/html/resources/thumbnails",
    "CACHE_PATH": "/tmp/resources.json",
    "TEMP_DOWNLOADS_PATH": "/tmp",
    "SCAN_INTERVAL": "3600"
  },
  "paths_exist": {
    "RESOURCES_PATH": true,
    "PUBLIC_PATH": true,
    "DOWNLOADS_PATH": true,
    "THUMBNAILS_PATH": true
  },
  "paths_readable": {
    "RESOURCES_PATH": true,
    "PUBLIC_PATH": true
  },
  "env_file_exists": true
}
```

### Common Issues

**Problem**: "Failed to write resources.json"
- **Solution**: Set `CACHE_PATH=/tmp/resources.json` in `.env`

**Problem**: Zip downloads return 404
- **Solution**: Set `TEMP_DOWNLOADS_PATH=/tmp` to serve directly from PHP
- **Alternative**: Fix Apache permissions on downloads directory

**Problem**: No thumbnails generated
- **Solution**: Install PHP GD extension: `sudo apt-get install php-gd`

**Problem**: Zip creation fails
- **Solution**: Install PHP ZIP extension: `sudo apt-get install php-zip`

## Best Practices

1. **Never commit `.env` or `.config.json` files** - Use `.example` files instead
2. **Use absolute paths** in `.env` - Avoid relative paths
3. **Test configuration** with `debug.php` after deployment
4. **Document custom paths** for your specific deployment
5. **Use `/tmp` paths** only for development/testing, not production (unless necessary)
6. **Set proper permissions** on Linux: `www-data:www-data` ownership
7. **Keep `SCAN_INTERVAL`** at 3600 (1 hour) or higher for production
