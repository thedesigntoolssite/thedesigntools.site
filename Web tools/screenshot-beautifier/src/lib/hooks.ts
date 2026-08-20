import { useEffect, useState } from "react"
import type { RefObject } from "react"
import { useApp } from "@/store/app.store"

export function useMagic() {
  const image = useApp((s) => s.image)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const run = async () => {
    if (!image) {
      setError("Upload a screenshot first.")
      return
    }
    setBusy(true)
    setError(null)
    try {
      const { dominantColor, magicFromColor } = await import("@/lib/color")
      const rgb = await dominantColor(image.src)
      const magic = magicFromColor(rgb)
      useApp.setState((s) => ({
        background: { ...s.background, ...magic.background },
        frame: { ...s.frame, ...magic.frame },
        transform: { ...s.transform, ...magic.transform },
        magic: { from: magic.gradientFrom, to: magic.gradientTo },
      }))
    } catch {
      setError("Could not read the image colours.")
    } finally {
      setBusy(false)
    }
  }

  return { run, busy, error }
}

export function useElementSize(ref: RefObject<HTMLElement | null>) {
  const [size, setSize] = useState({ width: 0, height: 0 })

  useEffect(() => {
    const el = ref.current
    if (!el) return
    const ro = new ResizeObserver((entries) => {
      const { width, height } = entries[0].contentRect
      setSize({ width, height })
    })
    ro.observe(el)
    return () => ro.disconnect()
  }, [ref])

  return size
}