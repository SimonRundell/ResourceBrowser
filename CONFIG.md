# Configuration Setup

## Environment-based Configuration

This API now uses environment-based configuration for better portability between development and production environments (Windows/Linux).

### Setup Instructions

1. **Copy the example configuration file:**
   ```bash
   cp api/.env.example api/.env
   ```

2. **Edit `api/.env` with your actual paths:**

   For **Linux production** environments:
   ```env
   RESOURCES_PATH=/var/www/html/ResourceBrowser/public/resources
   PUBLIC_PATH=/var/www/html/ResourceBrowser/public
   DOWNLOADS_PATH=/var/www/html/ResourceBrowser/public/downloads
   THUMBNAILS_PATH=/var/www/html/ResourceBrowser/public/thumbnails
   SCAN_INTERVAL=3600
   ```

   For **Windows development** environments:
   ```env
   RESOURCES_PATH=C:/Users/simon/OneDrive - Exeter College/Development/ResourceBrowser/public/resources
   PUBLIC_PATH=C:/Users/simon/OneDrive - Exeter College/Development/ResourceBrowser/public
   DOWNLOADS_PATH=C:/Users/simon/OneDrive - Exeter College/Development/ResourceBrowser/public/downloads
   THUMBNAILS_PATH=C:/Users/simon/OneDrive - Exeter College/Development/ResourceBrowser/public/thumbnails
   SCAN_INTERVAL=3600
   ```

3. **Ensure `api/.env` is in your `.gitignore`** (already included)

### Configuration Values

- **RESOURCES_PATH**: Absolute path to the directory containing your resources/files
- **PUBLIC_PATH**: Absolute path to the public directory
- **DOWNLOADS_PATH**: Absolute path where ZIP files will be created
- **THUMBNAILS_PATH**: Absolute path where thumbnails will be stored
- **SCAN_INTERVAL**: How often (in seconds) to rescan the resources directory

### Fallback Behavior

If no `.env` file is found, the API will fall back to calculating paths relative to the API directory:
- `../public/resources`
- `../public`
- `../public/downloads`
- `../public/thumbnails`

This ensures backward compatibility but explicit configuration is recommended for production.

### Benefits of .env Configuration

✅ Eliminates path calculation issues between Windows/Linux
✅ Easy to configure per environment
✅ No code changes needed when deploying
✅ Clear documentation of required paths
✅ Falls back gracefully if .env is missing
