import { useApp } from "@/store/app.store"
import { TOOL_LABELS } from "@/lib/defaults"
import { UploadPanel } from "@/components/panels/upload-panel"
import { TemplatesPanel } from "@/components/panels/templates-panel"
import { FramesPanel } from "@/components/panels/frames-panel"
import { BackgroundsPanel } from "@/components/panels/backgrounds-panel"
import { TransformPanel } from "@/components/panels/transform-panel"
import { AdjustmentsPanel } from "@/components/panels/adjustments-panel"
import { AnnotationsPanel } from "@/components/panels/annotations-panel"
import { WatermarkPanel } from "@/components/panels/watermark-panel"

const DESCRIPTIONS: Record<string, string> = {
  upload: "Upload a screenshot and choose the output canvas size.",
  templates: "Save and re-apply complete style configurations.",
  frames: "Wrap the screenshot in an aesthetic device frame.",
  backgrounds: "Gradients, solid colours, mesh or a custom image.",
  transform: "Tilt and slide the composition in 3D space.",
  adjustments: "Brightness, contrast, saturation and blur.",
  annotations: "Text, arrows and redaction boxes.",
  watermark: "Overlay your brand name or logo.",
}

export function RightPanel() {
  const tool = useApp((s) => s.tool)

  return (
    <aside className="flex w-72 shrink-0 flex-col border-l border-line bg-paper">
      <div className="border-b border-line px-4 py-3">
        <h2 className="font-display text-md font-semi tracking-heading">{TOOL_LABELS[tool]}</h2>
        <p className="mt-0.5 text-xs text-sub">{DESCRIPTIONS[tool]}</p>
      </div>
      <div className="flex-1 overflow-y-auto p-4">
        {tool === "upload" && <UploadPanel />}
        {tool === "templates" && <TemplatesPanel />}
        {tool === "frames" && <FramesPanel />}
        {tool === "backgrounds" && <BackgroundsPanel />}
        {tool === "transform" && <TransformPanel />}
        {tool === "adjustments" && <AdjustmentsPanel />}
        {tool === "annotations" && <AnnotationsPanel />}
        {tool === "watermark" && <WatermarkPanel />}
      </div>
    </aside>
  )
}