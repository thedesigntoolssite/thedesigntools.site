import { createRoot } from 'react-dom/client'
import './whiteboard.css'
import { Whiteboard } from './Whiteboard.jsx'

const VERSIONED_STORAGE_PREFIX = 'tdt-whiteboard:v1:'

function mount(el) {
  if (el.dataset.tdtMounted) return
  el.dataset.tdtMounted = 'true'
  el.classList.add('tdt-wb--ready')

  createRoot(el).render(
    <Whiteboard
      storageKey={VERSIONED_STORAGE_PREFIX + (el.dataset.storageKey || 'whiteboard')}
      theme={el.dataset.wbTheme || 'auto'}
      name={el.dataset.wbName || 'Whiteboard'}
      licenseKey={el.dataset.wbLicense || ''}
    />
  )
}

function mountAll() {
  document.querySelectorAll('[data-tdt-whiteboard]').forEach(mount)
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', mountAll)
} else {
  mountAll()
}