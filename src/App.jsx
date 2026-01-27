import { useEffect, useMemo, useState, useCallback, memo } from 'react'
import CMFloatAd from './cmFloatAd'

import './App.css'

/**
 * Main Application Component
 * 
 * Resource Browser is a file management application that allows users to:
 * - Browse files in a tree structure with persistent expand/collapse state
 * - Preview images, PDFs, Office documents, and text files
 * - Select multiple files for bulk download as zip
 * - View file metadata including EXIF data for images
 * 
 * @component
 * @returns {JSX.Element} The main application interface
 */
function App() {
  // File tree and navigation state
  /** @type {[Object|null, Function]} Resource tree structure from backend */
  const [tree, setTree] = useState(null)
  
  /** @type {[boolean, Function]} Loading state for API calls */
  const [loading, setLoading] = useState(true)
  
  /** @type {[string|null, Function]} Error message to display */
  const [error, setError] = useState(null)
  
  /** @type {[Object|null, Function]} Currently selected file for preview */
  const [selected, setSelected] = useState(null)
  
  // Modal visibility state
  /** @type {[boolean, Function]} About modal visibility */
  const [showAbout, setShowAbout] = useState(false)
  
  /** @type {[boolean, Function]} No files selected modal visibility */
  const [showNoFilesModal, setShowNoFilesModal] = useState(false)
  
  /** @type {[boolean, Function]} Preparing zip download modal visibility */
  const [showPreparingModal, setShowPreparingModal] = useState(false)
  
  // File selection state
  /** @type {[Array, Function]} Array of selected files for bulk download */
  const [selectedFiles, setSelectedFiles] = useState([])
  
  /** @type {[Object, Function]} Map of directory paths to boolean (expanded state) */
  const [expandedDirs, setExpandedDirs] = useState({})

  // Configuration state
  /** @type {[string, Function]} Base URL for API calls */
  const [baseUrl, setBaseUrl] = useState('http://localhost')
  
  /** @type {[string, Function]} Application name for display */
  const [appName, setAppName] = useState('Resource Browser')  

  /**
   * Load configuration from .config.json on component mount
   * Sets the API base URL and application name
   */
  useEffect(() => {
    async function loadConfig() {
      try {
        const res = await fetch('/.config.json')
        if (res.ok) {
          const config = await res.json()
          setBaseUrl(config.apiBaseUrl || 'http://localhost')
          setAppName(config.appName || 'Resource Browser')
        }
      } catch (e) {
        console.error('Failed to load config:', e)
      }
    }
    loadConfig()
  }, [])

  /**
   * Fetch resources from backend API
   * Runs when baseUrl changes or on initial load
   * Uses ignore flag to prevent state updates after unmount
   */
  useEffect(() => {
    let ignore = false
    async function fetchResources() {
      try {
        setLoading(true)
        setError(null)
        const res = await fetch('/api/resources.php')
        if (!res.ok) throw new Error(`Failed to fetch: ${res.status}`)
        const data = await res.json()
        console.log('Received JSON from backend:', data)
        console.log('Resources tree:', data.resources)
        if (!ignore) setTree(data.resources)
      } catch (e) {
        console.error('Error fetching resources:', e)
        if (!ignore) setError(e.message)
      } finally {
        if (!ignore) setLoading(false)
      }
    }
    fetchResources()
    return () => {
      ignore = true
    }
  }, [baseUrl])

  /**
   * Trigger a manual rescan of the resources directory
   * Calls the scan.php API endpoint then refetches the resource tree
   * 
   * @async
   * @function rescan
   * @returns {Promise<void>}
   */
  async function rescan() {
    try {
      setLoading(true)
      setError(null)
      const res = await fetch(`${baseUrl}/api/scan.php`)
      const result = await res.json()
      if (!result.success) throw new Error(result.message || 'Scan failed')
      // Refetch resources
      const r = await fetch(`${baseUrl}/api/resources.php`)
      if (!r.ok) throw new Error(`Failed to fetch: ${r.status}`)
      const data = await r.json()
      setTree(data.resources)
    } catch (e) {
      setError(e.message)
    } finally {
      setLoading(false)
    }
  }

  /**
   * Format bytes into human-readable file size
   * 
   * @function formatBytes
   * @param {number} bytes - File size in bytes
   * @returns {string} Formatted size string (e.g., "1.23 MB")
   */
  function formatBytes(bytes) {
    if (bytes === 0 || bytes == null) return '0 B'
    const k = 1024
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return `${(bytes / Math.pow(k, i)).toFixed(2)} ${sizes[i]}`
  }

  /**
   * Download selected files as a zip archive
   * 
   * Validates file selection and size limit, then calls the zip.php API.
   * Handles both direct file serving (dev) and download URL (production) responses.
   * Shows a preparing modal during zip creation.
   * 
   * @async
   * @function downloadZip
   * @returns {Promise<void>}
   */
  async function downloadZip() {
    const MAX_SIZE = 500 * 1024 * 1024 // 500MB limit
    const totalSize = selectedFiles.reduce((sum, file) => sum + (file.size || 0), 0)
    
    if (totalSize > MAX_SIZE) {
      alert(`Total size (${formatBytes(totalSize)}) exceeds maximum limit of ${formatBytes(MAX_SIZE)}. Please select fewer files.`)
      return
    }
    
    if (selectedFiles.length === 0) {
      setShowNoFilesModal(true)
      return
    }
    
    try {
      setLoading(true)
      setShowPreparingModal(true)
      const paths = selectedFiles.map(f => f.path)
      const res = await fetch('/api/zip.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ files: paths })
      })
      
      const contentType = res.headers.get('content-type')
      
      // If response is a zip file (served directly), download it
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
      } else if (contentType?.includes('application/json')) {
        // If response is JSON (with download URL), redirect to it
        const result = await res.json()
        
        if (!result.success) {
          throw new Error(result.message || 'Failed to create zip')
        }
        
        // Download the zip file directly from Apache
        window.location.href = `${baseUrl}${result.download_url}`
      } else {
        // Unknown response type - probably an error
        const text = await res.text()
        console.error('Server error response:', text)
        throw new Error('Server error: ' + text.substring(0, 200))
      }
      
      // Clear selection after successful download
      setSelectedFiles([])
      setShowPreparingModal(false)
      
    } catch (e) {
      console.error('Download error:', e)
      setError(e.message)
      setShowPreparingModal(false)
    } finally {
      setLoading(false)
    }
  }

  /**
   * Handle checkbox toggle for file selection
   * 
   * Adds or removes file from selectedFiles array.
   * Also shows the file in preview when selected.
   * Uses useCallback to prevent unnecessary re-renders.
   * 
   * @function handleCheckboxChange
   * @param {Object} node - File node object from tree structure
   * @param {boolean} isSelected - Whether file is currently selected
   * @returns {void}
   */
  const handleCheckboxChange = useCallback((node, isSelected) => {
    if (isSelected) {
      setSelectedFiles(prev => prev.filter(f => f.path !== node.path))
    } else {
      setSelectedFiles(prev => [...prev, node])
      setSelected(node) // Show in preview
    }
  }, [])

  /**
   * Handle file click in tree view
   * 
   * Shows the clicked file in the preview pane.
   * Does not affect selection state - only changes preview.
   * Uses useCallback to prevent tree collapse on re-render.
   * 
   * @function handleFileClick
   * @param {Object} node - File node object from tree structure
   * @returns {void}
   */
  const handleFileClick = useCallback((node) => {
    setSelected(node)
  }, [])

  /**
   * Toggle directory expand/collapse state
   * 
   * Manages expandedDirs state to show/hide directory contents.
   * Uses useCallback to prevent tree collapse bug on re-render.
   * 
   * @function toggleDirectory
   * @param {string} path - Directory path to toggle
   * @returns {void}
   */
  const toggleDirectory = useCallback((path) => {
    setExpandedDirs(prev => ({
      ...prev,
      [path]: !prev[path]
    }))
  }, [])

  /**
   * FileItem Component
   * 
   * Renders a single file in the tree view with:
   * - Checkbox for selection
   * - Thumbnail or icon
   * - Filename
   * - File size
   * - Download link
   * - Click handler for preview
   * 
   * @component
   * @param {Object} props - Component props
   * @param {Object} props.node - File node object with path, name, size, extension, media
   * @returns {JSX.Element} File row with checkbox and metadata
   */
  function FileItem({ node }) {
    const downloadHref = `${baseUrl}/resources${node.path}`
    const isImage = ['jpg','jpeg','png','gif','webp','svg','tif','tiff'].includes(node.extension)
    const [imgOk, setImgOk] = useState(true)
    const isSelected = selectedFiles.some(f => f.path === node.path)
    
    // Determine the correct source for the preview image:
    // - Icons (/assets/*) come from Vite dev server (localhost:5173)
    // - Thumbnails (/thumbnails/*) served by Vite
    // - Actual images use Apache directly
    let previewSrc
    if (!node.media && isImage) {
      // Actual image files from Apache directly
      previewSrc = `${baseUrl}/resources${node.path}`
    } else if (node.media?.startsWith('/assets/')) {
      // Icons served by Vite
      previewSrc = `${baseUrl}${node.media}`
    } else if (node.media?.startsWith('/thumbnails/')) {
      // Thumbnails served by Vite
      previewSrc = `${baseUrl}${node.media}`
    } else if (node.media) {
      // Fallback
      previewSrc = `${baseUrl}${node.media}`
    }
    
    function handleCheckboxClick(e) {
      e.stopPropagation()
      handleCheckboxChange(node, isSelected)
    }
    
    return (
      <div className="file-item" onClick={() => handleFileClick(node)}>
        <input 
          type="checkbox" 
          className="file-checkbox"
          checked={isSelected}
          onChange={handleCheckboxClick}
          onClick={(e) => e.stopPropagation()}
        />
        <div className="file-thumb">
          {previewSrc ? (
            <img src={previewSrc} alt={node.name} onError={() => setImgOk(false)} style={{ display: imgOk ? 'block' : 'none' }} />
          ) : null}
          {!imgOk && (
            <div className="file-icon-badge">{node.extension?.toUpperCase() || 'FILE'}</div>
          )}
        </div>
        <div className="file-meta">
          <div className="file-name">{node.name}</div>
          <div className="file-details">
            <span>{formatBytes(node.size)}</span>
            {node.dimensions && (
              <span>{node.dimensions.width}×{node.dimensions.height}px</span>
            )}
          </div>
          {node.exif && (
            <div className="file-exif">
              {node.exif.camera_make && <span>{node.exif.camera_make}</span>}
              {node.exif.camera_model && <span>{node.exif.camera_model}</span>}
              {node.exif.date_taken && <span>{node.exif.date_taken}</span>}
            </div>
          )}
        </div>
      </div>
    )
  }

  /**
   * TreeNode Component
   * 
   * Recursively renders directory tree structure with expand/collapse functionality.
   * Handles both directories (with children) and files.
   * 
   * Features:
   * - Expandable directories with caret indicator (▸/▾)
   * - Indentation based on depth
   * - Preserves expand state across re-renders using expandedDirs
   * - Delegates to FileItem for file rendering
   * 
   * @component
   * @param {Object} props - Component props
   * @param {Object} props.node - Tree node (directory or file)
   * @param {number} [props.depth=0] - Nesting depth for indentation
   * @returns {JSX.Element|null} Directory tree node or file item
   */
  function TreeNode({ node, depth = 0 }) {
    const isOpen = expandedDirs[node.path] || false
    
    if (!node) return null
    if (node.type === 'directory') {
      return (
        <div className="tree-node" style={{ marginLeft: depth * 12 }}>
          <div className="dir-header" onClick={() => toggleDirectory(node.path)}>
            <span className="caret">{isOpen ? '▾' : '▸'}</span>
            <span className="dir-name">{node.name}</span>
          </div>
          {isOpen && (
            <div className="dir-children">
              {(node.children || []).map((child, idx) => (
                child.type === 'directory' ? (
                  <TreeNode key={child.path || idx} node={child} depth={depth + 1} />
                ) : (
                  <FileItem key={child.path || idx} node={child} />
                )
              ))}
            </div>
          )}
        </div>
      )
    }
    return <FileItem node={node} />
  }

  /**
   * PreviewPane Component
   * 
   * Shows detailed preview of selected file with type-specific rendering:
   * - Images: Shows image with dimensions
   * - PDFs: Embedded PDF viewer
   * - Office docs: Microsoft Office Online Viewer embed
   * - Text files: First 500 characters of content
   * - Other files: Download link
   * 
   * Features:
   * - Uses thumbnails for image previews when available
   * - Fetches text file content on demand
   * - Shows EXIF data for photos
   * - Download button for all files
   * 
   * @component
   * @param {Object} props - Component props
   * @param {Object} props.node - File node to preview
   * @returns {JSX.Element} Preview panel with file details and preview
   */
  function PreviewPane({ node }) {
    const [textContent, setTextContent] = useState('')
    const [loadingText, setLoadingText] = useState(false)
    
    if (!node || node.type !== 'file') {
      return (
        <div className="preview-empty">Select a file to preview</div>
      )
    }
    // Serve actual files - use relative path in dev (proxy), absolute in production
    const fileUrl = baseUrl && !baseUrl.includes('localhost:5173') 
      ? `${baseUrl}/resources${node.path}`
      : `/resources${node.path}`
    const ext = node.extension
    const isImage = ['jpg','jpeg','png','gif','webp','svg','tif','tiff'].includes(ext)
    const isPdf = ext === 'pdf'
    const isOfficeDoc = ['doc','docx','xls','xlsx','ppt','pptx'].includes(ext)
    const isTextFile = ext === 'txt'
    
    // Use thumbnail for preview if available, otherwise use actual file
    let previewImageUrl = fileUrl
    if (isImage && node.media?.startsWith('/thumbnails/')) {
      previewImageUrl = baseUrl && !baseUrl.includes('localhost:5173')
        ? `${baseUrl}${node.media}`
        : node.media
    }
    
    // Microsoft Office Online Viewer URL
    const officeViewerUrl = isOfficeDoc 
      ? `https://view.officeapps.live.com/op/embed.aspx?src=${encodeURIComponent(fileUrl)}`
      : null
    
    // Fetch text file content for preview
    useEffect(() => {
      if (isTextFile) {
        setLoadingText(true)
        fetch(fileUrl)
          .then(res => res.text())
          .then(text => {
            setTextContent(text.substring(0, 500)) // Show first 500 chars
            setLoadingText(false)
          })
          .catch(() => {
            setTextContent('Error loading text file')
            setLoadingText(false)
          })
      }
    }, [isTextFile, fileUrl])

    return (
      <div className="preview-pane">
        <div className="preview-header">
          <div className="file-name">{node.name}</div>
          <div className="file-details">
            <span>{formatBytes(node.size)}</span>
            {node.dimensions && (
              <span>{node.dimensions.width}×{node.dimensions.height}px</span>
            )}
          </div>
        </div>
        <div className="preview-body">
          {isImage && (
            <img className="preview-image" src={previewImageUrl} alt={node.name} />
          )}
          {isPdf && (
            <iframe className="preview-frame" src={fileUrl} title={node.name} />
          )}
          {isOfficeDoc && officeViewerUrl && (
            <iframe className="preview-frame" src={officeViewerUrl} title={node.name} />
          )}
          {isTextFile && (
            <div className="text-preview">
              {loadingText ? (
                <div>Loading preview...</div>
              ) : (
                <pre className="text-content">{textContent}{textContent.length >= 500 && '...'}</pre>
              )}
            </div>
          )}
          {!isImage && !isPdf && !isOfficeDoc && !isTextFile && (
            <div className="preview-fallback">
              No preview available for .{ext}. Use Download this file.
            </div>
          )}
        </div>
        <div className="preview-actions">
          <a className="btn" href={fileUrl} download>Download this file</a>
          {!isPdf && !isImage && node.media && (
            <img className="preview-icon" src={`${baseUrl}${node.media}`} alt={ext} />
          )}
          <div className="license-notice">
            <small>📄 Teaching resources available under Creative Commons NC-BY-SA</small>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="app">
      <div className="toolbar">
        <h1>{appName}</h1>
        <div className="spacer" />
        <button className="btn" onClick={rescan} disabled={loading}>Rescan</button>
        <button className="btn" onClick={() => setShowAbout(true)}>About</button>
        {selectedFiles.length > 0 && (
          <>
            <span className="selection-info">
              {selectedFiles.length} file{selectedFiles.length !== 1 ? 's' : ''} selected 
              ({formatBytes(selectedFiles.reduce((sum, f) => sum + (f.size || 0), 0))})
            </span>
            <button className="btn" onClick={downloadZip} disabled={loading}>Download Zip</button>
            <button className="btn" onClick={() => setSelectedFiles([])} disabled={loading}>Clear</button>
          </>
        )}
      </div>

      {error && <div className="status error">{error}</div>}
      {!loading && tree && (
        <div className="content">
          <div className="tree">
            <TreeNode node={tree} />
          </div>
          <div className="preview">
            <PreviewPane node={selected} />
          </div>
        </div>
      )}
      <div><CMFloatAd bgColor="#242424"/></div>
      
      {loading && !tree && (
        <div className="modal-overlay">
          <div className="modal-content">
            <h2>Loading Resources</h2>
            <div className="modal-body">
              <div className="spinner"></div>
              <p>Scanning and loading teaching resources...</p>
              <p className="smaller">This may take a moment on first load.</p>
            </div>
          </div>
        </div>
      )}
      
      {showPreparingModal && (
        <div className="modal-overlay">
          <div className="modal-content">
            <h2>Preparing Download</h2>
            <div className="modal-body">
              <div className="spinner"></div>
              <p>Your files are being prepared and will download automatically...</p>
              <p className="smaller">Please wait, this may take a moment for large files.</p>
            </div>
          </div>
        </div>
      )}
      
      {showNoFilesModal && (
        <div className="modal-overlay" onClick={() => setShowNoFilesModal(false)}>
          <div className="modal-content" onClick={(e) => e.stopPropagation()}>
            <button className="modal-close" onClick={() => setShowNoFilesModal(false)}>×</button>
            <h2>No Files Selected</h2>
            <div className="modal-body">
              <p>Please select at least one file to download.</p>
              <p>Use the checkboxes next to files to add them to your selection.</p>
            </div>
          </div>
        </div>
      )}
      
      {showAbout && (
        <div className="modal-overlay" onClick={() => setShowAbout(false)}>
          <div className="modal-content" onClick={(e) => e.stopPropagation()}>
            <button className="modal-close" onClick={() => setShowAbout(false)}>×</button>
            <h2>About</h2>
            <div className="modal-body">
              <p>This application gives you access to a variety of teaching resources which 
                have been created by staff at Exeter College.</p>
                <p><img src="/assets/Cc-by-nc-sa_icon.svg" alt="Creative Commons NC-BY-SA" /></p>
              <p className="smaller">All materials are provided under the Creative Commons <a href="https://creativecommons.org/licenses/by-nc-sa/4.0/" target="_blank" rel="noopener noreferrer">NC-BY-SA license</a>.
              This means that you may use these materials for non-commercial purposes, as long as you give appropriate credit, provide a link to the license, and indicate if changes were made.</p>
              <h3>Accessing the resources</h3>
              <ul>
                <li>We have grouped resources by subject and topic for easier navigation</li>
                <li>You can preview most types of files directly in the browser</li>
                <li>You can select multiple files to download as a zip archive</li>
                <li>Maximum size of download is 500Mb in one zip</li>
              </ul>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

export default App
