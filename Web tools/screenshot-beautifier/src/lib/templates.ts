import type { Preset } from "@/lib/types"

const KEY = "screenshot-beautifier:presets"

export function loadPresets(): Preset[] {
  try {
    const raw = localStorage.getItem(KEY)
    if (!raw) return []
    const parsed = JSON.parse(raw) as Preset[]
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
}

export function savePreset(preset: Preset): Preset[] {
  const all = [preset, ...loadPresets()].slice(0, 12)
  localStorage.setItem(KEY, JSON.stringify(all))
  return all
}

export function deletePreset(id: string): Preset[] {
  const all = loadPresets().filter((p) => p.id !== id)
  localStorage.setItem(KEY, JSON.stringify(all))
  return all
}