import { useEffect, useMemo, useState } from 'react'
import { Tldraw, defaultShapeTools, defaultTools } from 'tldraw'
import { getAssetUrls } from '@tldraw/assets/selfHosted'
import 'tldraw/tldraw.css'
import { buildOverrides } from './actions.js'

const SAVE_DELAY_MS = 500

const TOOLS = [...defaultShapeTools, ...defaultTools]

function assetBaseUrl() {
  if (import.meta.env.DEV) {
    return new URL(import.meta.env.BASE_URL, window.location.href).href
  }
  return new URL('.', import.meta.url).href
}

function resolveColorScheme(theme) {
  if (theme === 'light' || theme === 'dark') return theme
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'
}

function restore(editor, storageKey) {
  try {
    const raw = localStorage.getItem(storageKey)
    if (!raw) return false
    const snapshot = JSON.parse(raw)
    if (!snapshot || typeof snapshot !== 'object' || !snapshot.store || !snapshot.schema) return false
    editor.store.loadSnapshot(snapshot)
    return true
  } catch (error) {
    console.warn('[tdt-whiteboard] could not restore the saved drawing', error)
    return false
  }
}

function attachAutosave(editor, storageKey) {
  let timer = null
  let warnedQuota = false

  const save = () => {
    try {
      localStorage.setItem(storageKey, JSON.stringify(editor.store.getSnapshot()))
    } catch (error) {
      console.warn('[tdt-whiteboard] could not save the drawing', error)
      if (!warnedQuota) {
        warnedQuota = true
        try {
          editor.toasts.addToast({
            title: 'Could not save',
            description: 'The drawing is too large for this browser. Export it to keep it.',
            severity: 'warning',
          })
        } catch {
          /* noop */
        }
      }
    }
  }

  const flush = () => {
    if (timer === null) return
    clearTimeout(timer)
    timer = null
    save()
  }

  const removeListener = editor.store.listen(
    () => {
      if (timer !== null) clearTimeout(timer)
      timer = setTimeout(save, SAVE_DELAY_MS)
    },
    { source: 'user', scope: 'document' }
  )

  window.addEventListener('pagehide', flush)
  const visibilityChanged = () => {
    if (document.visibilityState === 'hidden') flush()
  }
  document.addEventListener('visibilitychange', visibilityChanged)

  return () => {
    flush()
    removeListener()
    window.removeEventListener('pagehide', flush)
    document.removeEventListener('visibilitychange', visibilityChanged)
  }
}

export function Whiteboard({ storageKey, theme, name, licenseKey }) {
  const assetUrls = useMemo(() => getAssetUrls({ baseUrl: assetBaseUrl() }), [])
  const overrides = useMemo(() => buildOverrides(), [])
  const [colorScheme, setColorScheme] = useState(() => resolveColorScheme(theme))

  useEffect(() => {
    if (theme !== 'auto') return
    const sync = () => setColorScheme(resolveColorScheme('auto'))
    const observer = new MutationObserver(sync)
    observer.observe(document.documentElement, {
      attributes: true,
      attributeFilter: ['data-theme'],
    })
    return () => observer.disconnect()
  }, [theme])

  return (
    <Tldraw
      licenseKey={licenseKey || undefined}
      assetUrls={assetUrls}
      tools={TOOLS}
      autoFocus={false}
      defaultName={name}
      colorScheme={colorScheme}
      overrides={overrides}
      onMount={(editor) => {
        const restored = restore(editor, storageKey)
        if (!restored) editor.setCurrentTool('draw')
        return attachAutosave(editor, storageKey)
      }}
    />
  )
}