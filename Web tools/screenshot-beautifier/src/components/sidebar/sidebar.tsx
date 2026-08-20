import { useApp } from "@/store/app.store"
import { cn } from "@/lib/utils"
import {
  Image,
  LayoutTemplate,
  Monitor,
  PaintBucket,
  Rotate3d,
  SlidersHorizontal,
  PenTool,
  Droplets,
} from "lucide-react"
import { Tooltip, TooltipContent, TooltipTrigger } from "@/components/ui/tooltip"
import type { ToolId } from "@/lib/types"

const TOOLS: { id: ToolId; label: string; icon: typeof Image }[] = [
  { id: "upload", label: "Upload", icon: Image },
  { id: "templates", label: "Presets", icon: LayoutTemplate },
  { id: "frames", label: "Frames", icon: Monitor },
  { id: "backgrounds", label: "Background", icon: PaintBucket },
  { id: "transform", label: "3D Transform", icon: Rotate3d },
  { id: "adjustments", label: "Adjustments", icon: SlidersHorizontal },
  { id: "annotations", label: "Annotations", icon: PenTool },
  { id: "watermark", label: "Watermark", icon: Droplets },
]

export function Sidebar() {
  const tool = useApp((s) => s.tool)
  const setTool = useApp((s) => s.setTool)

  return (
    <nav className="flex w-14 shrink-0 flex-col items-center gap-1 border-r border-line bg-wash py-3">
      {TOOLS.map(({ id, label, icon: Icon }) => (
        <Tooltip key={id}>
          <TooltipTrigger asChild>
            <button
              type="button"
              onClick={() => setTool(id)}
              aria-label={label}
              className={cn(
                "flex h-10 w-10 items-center justify-center rounded-sm transition-colors",
                tool === id
                  ? "on-accent"
                  : "text-ink-2 hover:bg-paper hover:text-ink",
              )}
            >
              <Icon className="h-4.5 w-4.5" />
            </button>
          </TooltipTrigger>
          <TooltipContent side="right">{label}</TooltipContent>
        </Tooltip>
      ))}
    </nav>
  )
}