const PNG_EXT = 'png'

function stamp() {
  const d = new Date()
  const p = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}-${p(d.getHours())}${p(d.getMinutes())}`
}

function download(blob, filename) {
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = filename
  document.body.appendChild(a)
  a.click()
  a.remove()
  setTimeout(() => URL.revokeObjectURL(url), 10_000)
}

function notify(editor, title, description, severity = 'info') {
  try {
    editor.toasts.addToast({ title, description, severity })
  } catch {
    console.warn('[tdt-whiteboard]', title)
  }
}

function isSnapshotLike(value) {
  const schema = value && value.schema
  return (
    value &&
    typeof value === 'object' &&
    value.store &&
    typeof value.store === 'object' &&
    schema &&
    typeof schema === 'object' &&
    Number.isInteger(schema.schemaVersion)
  )
}

export function parseImport(text) {
  const value = JSON.parse(text)
  if (!value || typeof value !== 'object') throw new Error('Not a whiteboard file')

  if (isSnapshotLike(value)) return value

  if (Array.isArray(value.records) && isSnapshotLike({ store: {}, schema: value.schema })) {
    const store = {}
    for (const record of value.records) store[record.id] = record
    return { store, schema: value.schema }
  }

  throw new Error('Unrecognized whiteboard file format')
}

export function buildOverrides() {
  return {
    actions(editor) {
      return {
        'tdt.export-png': {
          id: 'tdt.export-png',
          label: 'Save as PNG',
          icon: 'download',
          onSelect: async () => {
            const ids = editor.getCurrentPageShapeIds()
            if (ids.size === 0) {
              notify(editor, 'Nothing to save', 'Add something to the canvas first.', 'info')
              return
            }
            try {
              const { blob } = await editor.toImage(ids, {
                format: PNG_EXT,
                pixelRatio: 2,
                background: true,
              })
              download(blob, `whiteboard-${stamp()}.${PNG_EXT}`)
            } catch (error) {
              console.error('[tdt-whiteboard] export failed', error)
              notify(editor, 'Export failed', 'Could not create the image.', 'error')
            }
          },
        },
        'tdt.export-json': {
          id: 'tdt.export-json',
          label: 'Save as file (backup)',
          icon: 'download',
          onSelect: () => {
            const snapshot = editor.store.getSnapshot()
            const blob = new Blob([JSON.stringify(snapshot)], { type: 'application/json' })
            download(blob, `whiteboard-${stamp()}.tldr.json`)
          },
        },
        'tdt.import-json': {
          id: 'tdt.import-json',
          label: 'Load from file',
          icon: 'download',
          onSelect: () => {
            const input = document.createElement('input')
            input.type = 'file'
            input.accept = '.json,.tldr,application/json,.txt'
            input.addEventListener('change', () => {
              const file = input.files && input.files[0]
              if (!file) return
              const reader = new FileReader()
              reader.onload = () => {
                try {
                  const snapshot = parseImport(String(reader.result))
                  editor.store.loadSnapshot(snapshot)
                  notify(editor, 'Loaded', file.name, 'success')
                } catch (error) {
                  console.error('[tdt-whiteboard] import failed', error)
                  notify(editor, 'Could not load file', 'The file is not a valid whiteboard file.', 'error')
                }
              }
              reader.readAsText(file)
            })
            input.click()
          },
        },
        'tdt.clear-all': {
          id: 'tdt.clear-all',
          label: 'Clear canvas',
          icon: 'trash',
          onSelect: () => {
            const ids = editor.getCurrentPageShapeIds()
            if (ids.size === 0) return
            if (!window.confirm('Clear the canvas? This cannot be undone.')) return
            editor.deleteShapes(ids)
            notify(editor, 'Canvas cleared')
          },
        },
      }
    },
  }
}