import type { CanvasSettings } from "@/lib/types"
import { aspectPresets } from "@/store/app.store"

/** Apply selected aspect preset to the canvas export resolution. */
export function applyAspect(canvas: CanvasSettings): [number, number] {
  if (canvas.aspect === "free") return [canvas.width, canvas.height]
  return aspectPresets[canvas.aspect]
}

/** Fit an image of srcW×srcH inside dstW×dstH preserving aspect ratio. */
export function containFit(
  srcW: number,
  srcH: number,
  dstW: number,
  dstH: number,
): { w: number; h: number } {
  const scale = Math.min(dstW / srcW, dstH / srcH)
  return { w: srcW * scale, h: srcH * scale }
}