import { getColorSync } from "colorthief"
import type { BackgroundSettings, FrameSettings } from "@/lib/types"

export type MagicResult = {
  background: BackgroundSettings
  frame: Partial<FrameSettings>
  transform: { rotateX: number; rotateY: number; rotateZ: number }
  accentHex: string
  gradientFrom: string
  gradientTo: string
}

function rgbToHsl(r: number, g: number, b: number): [number, number, number] {
  r /= 255
  g /= 255
  b /= 255
  const max = Math.max(r, g, b)
  const min = Math.min(r, g, b)
  let h = 0
  let s = 0
  const l = (max + min) / 2
  if (max !== min) {
    const d = max - min
    s = l > 0.5 ? d / (2 - max - min) : d / (max + min)
    switch (max) {
      case r:
        h = (g - b) / d + (g < b ? 6 : 0)
        break
      case g:
        h = (b - r) / d + 2
        break
      default:
        h = (r - g) / d + 4
    }
    h /= 6
  }
  return [h * 360, s, l]
}

function hslToHex(h: number, s: number, l: number): string {
  s /= 100
  l /= 100
  const k = (n: number) => (n + h / 30) % 12
  const a = s * Math.min(l, 1 - l)
  const f = (n: number) => l - a * Math.max(-1, Math.min(k(n) - 3, Math.min(9 - k(n), 1)))
  const to = (n: number) =>
    Math.round(255 * f(n))
      .toString(16)
      .padStart(2, "0")
  return `#${to(0)}${to(8)}${to(4)}`
}

function imageToCanvas(img: HTMLImageElement): HTMLCanvasElement {
  const canvas = document.createElement("canvas")
  canvas.width = img.naturalWidth
  canvas.height = img.naturalHeight
  const ctx = canvas.getContext("2d", { willReadFrequently: true })
  ctx?.drawImage(img, 0, 0)
  return canvas
}

export async function dominantColor(src: string): Promise<[number, number, number]> {
  const img = new Image()
  img.src = src
  await img.decode()
  const color = getColorSync(imageToCanvas(img), { quality: 10 })
  if (!color) return [36, 84, 255]
  const hex = color.hex()
  return [
    parseInt(hex.slice(1, 3), 16),
    parseInt(hex.slice(3, 5), 16),
    parseInt(hex.slice(5, 7), 16),
  ]
}

/** Magic Beautify: dominant colour -> complementary gradient + sensible frame. */
export function magicFromColor(rgb: [number, number, number]): MagicResult {
  const [h, s, l] = rgbToHsl(...rgb)
  const comp = (h + 180) % 360

  const gradientFrom = hslToHex(h, Math.min(s * 1.15, 70), Math.max(Math.min(l + 4, 62), 30))
  const gradientTo = hslToHex(comp, Math.min(s * 1.1, 65), Math.max(Math.min(l - 6, 58), 26))

  const dark = l < 0.55

  return {
    background: {
      type: "gradient",
      value: "custom-magic",
      mesh: rgb,
      noise: true,
      noiseOpacity: 8,
    },
    frame: { id: dark ? "macos-dark" : "macos-light", padding: 48, radius: 12, shadow: 16 },
    transform: { rotateX: dark ? -8 : 0, rotateY: dark ? -6 : 0, rotateZ: 0 },
    accentHex: hslToHex(comp, Math.max(s, 55), dark ? 68 : 58),
    gradientFrom,
    gradientTo,
  }
}