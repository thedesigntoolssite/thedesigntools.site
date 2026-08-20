import { create } from "zustand"
import type {
  ArrowMark,
  AspectRatio,
  BackgroundSettings,
  BlurBox,
  CanvasSettings,
  CropBox,
  FilterSettings,
  FrameSettings,
  Preset,
  TextBlock,
  ToolId,
  TransformSettings,
  UploadedImage,
  WatermarkSettings,
} from "@/lib/types"
import { DEFAULT_BACKGROUND, DEFAULT_FRAME } from "@/lib/defaults"

export type MagicPalette = { from: string; to: string } | null

type AppState = {
  image: UploadedImage
  tool: ToolId
  frame: FrameSettings
  background: BackgroundSettings
  transform: TransformSettings
  filters: FilterSettings
  canvas: CanvasSettings
  texts: TextBlock[]
  arrows: ArrowMark[]
  blurBoxes: BlurBox[]
  watermark: WatermarkSettings
  cropBox: CropBox
  exporting: boolean
  magic: MagicPalette

  setImage: (img: UploadedImage) => void
  setTool: (t: ToolId) => void
  setFrame: (f: Partial<FrameSettings>) => void
  setBackground: (b: Partial<BackgroundSettings>) => void
  setTransform: (t: Partial<TransformSettings>) => void
  setFilters: (f: Partial<FilterSettings>) => void
  setCanvas: (c: Partial<CanvasSettings>) => void
  setCropBox: (c: CropBox) => void
  addText: () => void
  updateText: (id: string, patch: Partial<TextBlock>) => void
  removeText: (id: string) => void
  addArrow: () => void
  updateArrow: (id: string, patch: Partial<ArrowMark>) => void
  removeArrow: (id: string) => void
  addBlurBox: () => void
  updateBlurBox: (id: string, patch: Partial<BlurBox>) => void
  removeBlurBox: (id: string) => void
  setWatermark: (w: Partial<WatermarkSettings>) => void
  applyPreset: (p: Preset) => void
  setExporting: (v: boolean) => void
  setMagic: (m: MagicPalette) => void
  reset: () => void
}

const uid = () => Math.random().toString(36).slice(2, 10)

export const useApp = create<AppState>()((set) => ({
  image: null,
  tool: "upload",
  frame: DEFAULT_FRAME,
  background: DEFAULT_BACKGROUND,
  transform: { rotateX: 0, rotateY: 0, rotateZ: 0, translateY: 0 },
  filters: { brightness: 100, contrast: 100, saturation: 100, blur: 0 },
  canvas: { aspect: "free", width: 1280, height: 1024, fit: "contain" },
  texts: [],
  arrows: [],
  blurBoxes: [],
  watermark: {
    enabled: false,
    mode: "text",
    text: "thedesigntools.site",
    image: null,
    opacity: 60,
    position: "bottom",
    scale: 1,
  },
  cropBox: null,
  exporting: false,
  magic: null,

  setImage: (img) => set({ image: img, cropBox: null }),
  setTool: (t) => set({ tool: t }),
  setFrame: (f) => set((s) => ({ frame: { ...s.frame, ...f } })),
  setBackground: (b) => set((s) => ({ background: { ...s.background, ...b } })),
  setTransform: (t) => set((s) => ({ transform: { ...s.transform, ...t } })),
  setFilters: (f) => set((s) => ({ filters: { ...s.filters, ...f } })),
  setCanvas: (c) => set((s) => ({ canvas: { ...s.canvas, ...c } })),
  setCropBox: (c) => set({ cropBox: c }),
  setMagic: (m) => set({ magic: m }),
  addText: () =>
    set((s) => ({
      texts: [
        ...s.texts,
        {
          id: uid(),
          text: "Your caption here",
          x: 40,
          y: 40,
          size: 28,
          color: "#FFFFFF",
          weight: 700,
          align: "left",
        },
      ],
    })),
  updateText: (id, patch) =>
    set((s) => ({
      texts: s.texts.map((t) => (t.id === id ? { ...t, ...patch } : t)),
    })),
  removeText: (id) => set((s) => ({ texts: s.texts.filter((t) => t.id !== id) })),
  addArrow: () =>
    set((s) => ({
      arrows: [
        ...s.arrows,
        {
          id: uid(),
          x1: 0.3,
          y1: 0.4,
          x2: 0.5,
          y2: 0.4,
          color: "#2454FF",
          width: 4,
        },
      ],
    })),
  updateArrow: (id, patch) =>
    set((s) => ({
      arrows: s.arrows.map((a) => (a.id === id ? { ...a, ...patch } : a)),
    })),
  removeArrow: (id) => set((s) => ({ arrows: s.arrows.filter((a) => a.id !== id) })),
  addBlurBox: () =>
    set((s) => ({
      blurBoxes: [
        ...s.blurBoxes,
        { id: uid(), x: 0.35, y: 0.35, w: 0.3, h: 0.15, intensity: 8 },
      ],
    })),
  updateBlurBox: (id, patch) =>
    set((s) => ({
      blurBoxes: s.blurBoxes.map((b) => (b.id === id ? { ...b, ...patch } : b)),
    })),
  removeBlurBox: (id) =>
    set((s) => ({ blurBoxes: s.blurBoxes.filter((b) => b.id !== id) })),
  setWatermark: (w) => set((s) => ({ watermark: { ...s.watermark, ...w } })),
  applyPreset: (p) =>
    set((s) => ({
      frame: p.frame,
      background: p.background,
      transform: p.transform,
      filters: p.filters,
      watermark: { ...s.watermark, ...p.watermarks },
    })),
  setExporting: (v) => set({ exporting: v }),
  reset: () =>
    set({
      image: null,
      tool: "upload",
      frame: DEFAULT_FRAME,
      background: DEFAULT_BACKGROUND,
      transform: { rotateX: 0, rotateY: 0, rotateZ: 0, translateY: 0 },
      filters: { brightness: 100, contrast: 100, saturation: 100, blur: 0 },
      canvas: { aspect: "free", width: 1280, height: 1024, fit: "contain" },
      texts: [],
      arrows: [],
      blurBoxes: [],
      watermark: {
        enabled: false,
        mode: "text",
        text: "thedesigntools.site",
        image: null,
        opacity: 60,
        position: "bottom",
        scale: 1,
      },
      cropBox: null,
      exporting: false,
      magic: null,
    }),
}))

export const aspectPresets: Record<Exclude<AspectRatio, "free">, [number, number]> = {
  "16:9": [1280, 720],
  "4:3": [1024, 768],
  "1:1": [1080, 1080],
  "9:16": [720, 1280],
  xpost: [1200, 675],
  ig: [1080, 1350],
  linkedin: [1200, 627],
  dribbble: [800, 600],
}