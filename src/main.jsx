import { createRoot } from 'react-dom/client'

import App from './App.jsx'

// Load config from public folder
fetch('/config.json')
  .then(res => res.json())
  .then(config => {
    window.__CONFIG__ = config
    createRoot(document.getElementById('root')).render(
      <App />
    )
  })
  .catch(err => {
    console.error('Failed to load config:', err)
    window.__CONFIG__ = {}
    createRoot(document.getElementById('root')).render(
      <App />
    )
  })
