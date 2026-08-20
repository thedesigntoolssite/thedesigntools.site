import type { BackgroundSettings, FrameSettings, GradientDef, MeshDef } from "@/lib/types"

export const DEFAULT_FRAME: FrameSettings = {
  id: "macos-light",
  padding: 48,
  radius: 12,
  shadow: 16,
  showTraffic: true,
}

export const DEFAULT_BACKGROUND: BackgroundSettings = {
  type: "gradient",
  value: "aurora",
  mesh: [36, 84, 255],
  noise: true,
  noiseOpacity: 8,
}

export const GRADIENTS: GradientDef[] = [
  { id: "aurora", name: "Aurora", from: "#6366F1", to: "#2DD4BF" },
  { id: "sunset", name: "Sunset", from: "#F59E0B", to: "#EF4444" },
  { id: "ocean", name: "Ocean", from: "#0EA5E9", to: "#2454FF" },
  { id: "grape", name: "Grape", from: "#8B5CF6", to: "#EC4899" },
  { id: "ember", name: "Ember", from: "#F97316", to: "#E11D48" },
  { id: "forest", name: "Forest", from: "#10B981", to: "#0F766E" },
  { id: "midnight", name: "Midnight", from: "#1E293B", to: "#0F172A" },
  { id: "mono", name: "Monochrome", from: "#E5E7EB", to: "#9CA3AF" },
  { id: "peach", name: "Peach", from: "#FDE68A", to: "#FB923C" },
  { id: "ice", name: "Ice", from: "#E0F2FE", to: "#A5B4FC" },
]

export const MESHES: MeshDef[] = [
  { id: "mesh-north", name: "North", from: "#1A1A2E", to: "#16213E", accent: "#E94560" },
  { id: "mesh-coral", name: "Coral", from: "#2C1B3D", to: "#3D1B2C", accent: "#FF6B6B" },
  { id: "mesh-aurora", name: "Aurora", from: "#0F2027", to: "#203A43", accent: "#2C5364" },
  { id: "mesh-violet", name: "Violet", from: "#41295A", to: "#2F0743", accent: "#FFB199" },
  { id: "mesh-ocean", name: "Ocean", from: "#0B132B", to: "#1C2541", accent: "#3A506B" },
]

export const SOLID_COLORS = [
  "#FFFFFF",
  "#F7F7F7",
  "#E6E6E6",
  "#171717",
  "#3F3F42",
  "#2454FF",
  "#076B43",
  "#9A4708",
  "#0F766E",
  "#7C3AED",
  "#0EA5E9",
  "#EC4899",
]

export const FRAME_LABELS: Record<string, string> = {
  "macos-light": "macOS · Light",
  "macos-dark": "macOS · Dark",
  windows: "Windows 11",
  arc: "Arc Browser",
  polaroid: "Polaroid",
  glass: "Glassmorphism",
  none: "No frame",
}

export const TOOL_LABELS: Record<string, string> = {
  upload: "Upload",
  templates: "Presets",
  frames: "Frames",
  backgrounds: "Background",
  transform: "3D Transform",
  adjustments: "Adjustments",
  annotations: "Annotations",
  watermark: "Watermark",
}