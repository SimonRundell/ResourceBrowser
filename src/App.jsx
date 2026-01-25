import { useEffect, useMemo, useState } from 'react'
import CMFloatAd from './cmFloatAd'

import './App.css'

function App() {
  const [tree, setTree] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)
  const [selected, setSelected] = useState(null)
  const [showAbout, setShowAbout] = useState(false)
  const [selectedFiles, setSelectedFiles] = useState([])

  const [baseUrl, setBaseUrl] = useState('http://localhost')
  const [appName, setAppName] = useState('Resource Browser')  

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

  useEffect(() => {
    let ignore = false
    async function fetchResources() {
      try {
        setLoading(true)
        setError(null)
        const res = await fetch(`${baseUrl}/resources`)
        if (!res.ok) throw new Error(`Failed to fetch: ${res.status}`)
        const data = await res.json()
        if (!ignore) setTree(data.resources)
      } catch (e) {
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

  async function rescan() {
    try {
      setLoading(true)
      setError(null)
      const res = await fetch(`${baseUrl}/api/scan`)
      const result = await res.json()
      if (!result.success) throw new Error(result.message || 'Scan failed')
      // Refetch resources
      const r = await fetch(`${baseUrl}/api/resources`)
      if (!r.ok) throw new Error(`Failed to fetch: ${r.status}`)
      const data = await r.json()
      setTree(data.resources)
    } catch (e) {
      setError(e.message)
    } finally {
      setLoading(false)
    }
  }

  function formatBytes(bytes) {
    if (bytes === 0 || bytes == null) return '0 B'
    const k = 1024
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB']
    const i = Math.floor(Math.log(bytes) / Math.log(k))
    return `${(bytes / Math.pow(k, i)).toFixed(2)} ${sizes[i]}`
  }

  async function downloadZip() {
    const MAX_SIZE = 500 * 1024 * 1024 // 500MB limit
    const totalSize = selectedFiles.reduce((sum, file) => sum + (file.size || 0), 0)
    
    if (totalSize > MAX_SIZE) {
      alert(`Total size (${formatBytes(totalSize)}) exceeds maximum limit of ${formatBytes(MAX_SIZE)}. Please select fewer files.`)
      return
    }
    
    if (selectedFiles.length === 0) {
      alert('No files selected')
      return
    }
    
    try {
      setLoading(true)
      const paths = selectedFiles.map(f => f.path)
      const res = await fetch('/api/zip', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ files: paths })
      })
      
      if (!res.ok) throw new Error('Failed to create zip')
      
      const blob = await res.blob()
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `resources_${Date.now()}.zip`
      document.body.appendChild(a)
      a.click()
      window.URL.revokeObjectURL(url)
      document.body.removeChild(a)
    } catch (e) {
      setError(e.message)
    } finally {
      setLoading(false)
    }
  }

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
    
    function handleCheckboxChange(e) {
      e.stopPropagation()
      if (isSelected) {
        setSelectedFiles(prev => prev.filter(f => f.path !== node.path))
      } else {
        setSelectedFiles(prev => [...prev, node])
        setSelected(node) // Show in preview
      }
    }
    
    return (
      <div className="file-item" onClick={() => setSelected(node)}>
        <input 
          type="checkbox" 
          className="file-checkbox"
          checked={isSelected}
          onChange={handleCheckboxChange}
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

  function TreeNode({ node, depth = 0 }) {
    const [open, setOpen] = useState(true)
    if (!node) return null
    if (node.type === 'directory') {
      return (
        <div className="tree-node" style={{ marginLeft: depth * 12 }}>
          <div className="dir-header" onClick={() => setOpen(v => !v)}>
            <span className="caret">{open ? '▾' : '▸'}</span>
            <span className="dir-name">{node.name}</span>
          </div>
          {open && (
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

  function PreviewPane({ node }) {
    const [textContent, setTextContent] = useState('')
    const [loadingText, setLoadingText] = useState(false)
    
    if (!node || node.type !== 'file') {
      return (
        <div className="preview-empty">Select a file to preview</div>
      )
    }
    // Serve actual files directly from Apache, not through Vite proxy
    const fileUrl = `http://localhost/resources${node.path}`
    const ext = node.extension
    const isImage = ['jpg','jpeg','png','gif','webp','svg','tif','tiff'].includes(ext)
    const isPdf = ext === 'pdf'
    const isOfficeDoc = ['doc','docx','xls','xlsx','ppt','pptx'].includes(ext)
    const isTextFile = ext === 'txt'
    
    // Use thumbnail for preview if available, otherwise use actual file
    let previewImageUrl = fileUrl
    if (isImage && node.media?.startsWith('/thumbnails/')) {
      previewImageUrl = `${baseUrl}${node.media}`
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

      {loading && <div className="status">Loading resources…</div>}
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
