import { useEffect, useState } from "react"
import { fileToDataURL } from "@/lib/utils"
import { useApp } from "@/store/app.store"

/** Loads an image file into the store as a data URL (fully local). */
export function useUpload() {
  const setImage = useApp((s) => s.setImage)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState<string | null>(null)

  const load = async (file: File) => {
    if (!file.type.startsWith("image/")) {
      setError("Please choose an image file.")
      return
    }
    setBusy(true)
    setError(null)
    try {
      const src = await fileToDataURL(file)
      const img = new Image()
      img.src = src
      await img.decode()
      setImage({ src, name: file.name, width: img.naturalWidth, height: img.naturalHeight })
    } catch {
      setError("Could not read that image.")
    } finally {
      setBusy(false)
    }
  }

  return { load, busy, error }
}

export function useDropzone() {
  const [over, setOver] = useState(false)
  const { load, busy, error } = useUpload()
  const reset = useApp((s) => s.reset)

  useEffect(() => {
    const prevent = (e: DragEvent) => e.preventDefault()
    window.addEventListener("dragover", prevent)
    window.addEventListener("drop", prevent)
    return () => {
      window.removeEventListener("dragover", prevent)
      window.removeEventListener("drop", prevent)
    }
  }, [])

  return {
    over,
    setOver,
    load,
    busy,
    error,
    reset,
  }
}