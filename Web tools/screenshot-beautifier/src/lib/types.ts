export type FrameId =
  | "macos-light"
  | "macos-dark"
  | "windows"
  | "arc"
  | "polaroid"
  | "glass"
  | "none"

export type Side = "top" | "bottom" | "left" | "right"

export type FrameSettings = {
  id: FrameId
  padding: number
  radius: number
  shadow: number
  showTraffic: boolean
}

export type BgType = "gradient" | "solid" | "mesh" | "image"

export type BackgroundSettings = {
  type: BgType
  /** gradient id or solid hex or custom image url */
  value: string
  /** [r,g,b] mesh accent */
  mesh: [number, number, number]
  noise: boolean
  noiseOpacity: number
}

export type GradientDef = {
  id: string
  name: string
  from: string
  to: string
}

export type MeshDef = {
  id: string
  name: string
  from: string
  to: string
  accent: string
}

export type TransformSettings = {
  rotateX: number
  rotateY: number
  rotateZ: number
  translateY: number
}

export type FilterSettings = {
  brightness: number
  contrast: number
  saturation: number
  blur: number
}

export type CropBox = { x: number; y: number; w: number; h: number } | null

export type TextBlock = {
  id: string
  text: string
  x: number
  y: number
  size: number
  color: string
  weight: number
  align: "left" | "center" | "right"
}

export type ArrowMark = {
  id: string
  x1: number
  y1: number
  x2: number
  y2: number
  color: string
  width: number
}

export type BlurBox = {
  id: string
  x: number
  y: number
  w: number
  h: number
  intensity: number
}

export type WatermarkSettings = {
  enabled: boolean
  mode: "text" | "image"
  text: string
  image: string | null
  opacity: number
  position: Side
  scale: number
}

export type AspectRatio = "free" | "16:9" | "4:3" | "1:1" | "9:16" | "xpost" | "ig" | "linkedin" | "dribbble"

export type CanvasSettings = {
  aspect: AspectRatio
  width: number
  height: number
  /** fit the screenshot inside the frame with this ratio; 1 = original aspect */
  fit: "contain" | "fill"
}

export type ToolId =
  | "upload"
  | "templates"
  | "frames"
  | "backgrounds"
  | "transform"
  | "adjustments"
  | "annotations"
  | "watermark"

export type Preset = {
  id: string
  name: string
  createdAt: number
  frame: FrameSettings
  background: BackgroundSettings
  transform: TransformSettings
  filters: FilterSettings
  watermarks: WatermarkSettings
}

export type UploadedImage = {
  src: string
  name: string
  width: number
  height: number
} | null