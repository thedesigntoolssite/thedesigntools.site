import html2canvas from "html2canvas"
import { downloadBlob } from "@/lib/utils"

/** Core export: rasterises the DOM node with html2canvas, batching fonts. */
export async function rasterizeNode(node: HTMLElement, scale = 2): Promise<HTMLCanvasElement> {
  await document.fonts.ready
  const prev = node.style.transform
  const prevOrigin = node.style.transformOrigin
  node.style.transform = "none"
  node.style.transformOrigin = "center center"
  try {
    return await html2canvas(node, {
      scale,
      backgroundColor: null,
      useCORS: true,
      allowTaint: true,
      logging: false,
    })
  } finally {
    node.style.transform = prev
    node.style.transformOrigin = prevOrigin
  }
}

export async function exportPNG(node: HTMLElement, scale = 2): Promise<void> {
  const canvas = await rasterizeNode(node, scale)
  const blob = await new Promise<Blob>((resolve, reject) =>
    canvas.toBlob((b) => (b ? resolve(b) : reject(new Error("toBlob failed"))), "image/png"),
  )
  downloadBlob(blob, `screenshot-${Date.now()}.png`)
}

export async function exportWebP(node: HTMLElement, scale = 2, quality = 0.92): Promise<void> {
  const canvas = await rasterizeNode(node, scale)
  const blob = await new Promise<Blob>((resolve, reject) =>
    canvas.toBlob(
      (b) => (b ? resolve(b) : reject(new Error("toBlob failed"))),
      "image/webp",
      quality,
    ),
  )
  downloadBlob(blob, `screenshot-${Date.now()}.webp`)
}

/** SVG export: serialise the node's outerHTML into a standalone SVG wrapper. */
export async function exportSVG(node: HTMLElement): Promise<void> {
  await document.fonts.ready
  const width = node.scrollWidth
  const height = node.scrollHeight
  const clone = node.cloneNode(true) as HTMLElement
  clone.style.transform = "none"
  clone.style.margin = "0"

  const computed = getComputedStyle(node)
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}"><foreignObject x="0" y="0" width="100%" height="100%"><div xmlns="http://www.w3.org/1999/xhtml" style="width:${width}px;height:${height}px;font-family:${computed.fontFamily};font-size:15px;letter-spacing:-0.006em;line-height:1.55;color:${computed.color};background:${computed.backgroundColor}">${clone.outerHTML}</div></foreignObject></svg>`
  const blob = new Blob([svg], { type: "image/svg+xml;charset=utf-8" })
  downloadBlob(blob, `screenshot-${Date.now()}.svg`)
}

/** Copy the rendered image to the clipboard (Chromium/WebKit). */
export async function copyToClipboard(node: HTMLElement, scale = 2): Promise<boolean> {
  if (!navigator.clipboard || !("write" in navigator.clipboard)) return false
  const canvas = await rasterizeNode(node, scale)
  const blob = await new Promise<Blob>((resolve, reject) =>
    canvas.toBlob((b) => (b ? resolve(b) : reject(new Error("toBlob failed"))), "image/png"),
  )
  try {
    await navigator.clipboard.write([new ClipboardItem({ "image/png": blob })])
    return true
  } catch {
    return false
  }
}