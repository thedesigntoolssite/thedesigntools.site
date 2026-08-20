async function getExportOps() {
  return import("./export")
}

export async function exportPNG(node: HTMLElement, scale = 2): Promise<void> {
  const { exportPNG: fn } = await getExportOps()
  return fn(node, scale)
}

export async function exportWebP(node: HTMLElement, scale = 2, quality = 0.92): Promise<void> {
  const { exportWebP: fn } = await getExportOps()
  return fn(node, scale, quality)
}

export async function exportSVG(node: HTMLElement): Promise<void> {
  const { exportSVG: fn } = await getExportOps()
  return fn(node)
}

export async function copyToClipboard(node: HTMLElement, scale = 2): Promise<boolean> {
  const { copyToClipboard: fn } = await getExportOps()
  return fn(node, scale)
}