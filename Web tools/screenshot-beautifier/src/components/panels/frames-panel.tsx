import { useApp } from "@/store/app.store"
import { cn } from "@/lib/utils"
import { FRAME_LABELS } from "@/lib/defaults"
import { Slider } from "@/components/ui/slider"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import { Separator } from "@/components/ui/separator"

const FRAMES = ["macos-light", "macos-dark", "windows", "arc", "polaroid", "glass", "none"] as const

export function FramesPanel() {
  const frame = useApp((s) => s.frame)
  const setFrame = useApp((s) => s.setFrame)

  return (
    <div className="space-y-5">
      <div className="grid grid-cols-2 gap-1.5">
        {FRAMES.map((id) => (
          <button
            key={id}
            type="button"
            onClick={() => setFrame({ id })}
            className={cn(
              "rounded-sm border px-3 py-2 text-left text-[13px] font-medium transition-colors",
              frame.id === id
                ? "border-accent bg-wash text-ink"
                : "border-control-line text-ink-2 hover:bg-wash",
            )}
          >
            {FRAME_LABELS[id]}
          </button>
        ))}
      </div>

      <Separator />

      {frame.id !== "none" && (
        <>
          <div>
            <div className="mb-2 flex justify-between">
              <Label>Padding</Label>
              <span className="text-xs text-sub">{frame.padding}px</span>
            </div>
            <Slider
              min={0}
              max={160}
              step={1}
              value={[frame.padding]}
              onValueChange={([v]) => setFrame({ padding: v })}
            />
          </div>
          <div>
            <div className="mb-2 flex justify-between">
              <Label>Corner radius</Label>
              <span className="text-xs text-sub">{frame.radius}px</span>
            </div>
            <Slider
              min={0}
              max={36}
              step={1}
              value={[frame.radius]}
              onValueChange={([v]) => setFrame({ radius: v })}
            />
          </div>
          <div>
            <div className="mb-2 flex justify-between">
              <Label>Shadow intensity</Label>
              <span className="text-xs text-sub">{frame.shadow}</span>
            </div>
            <Slider
              min={0}
              max={48}
              step={1}
              value={[frame.shadow]}
              onValueChange={([v]) => setFrame({ shadow: v })}
            />
          </div>
          {frame.id !== "glass" && (
            <div className="flex items-center justify-between">
              <Label htmlFor="traffic">Window controls</Label>
              <Switch
                id="traffic"
                checked={frame.showTraffic}
                onCheckedChange={(v) => setFrame({ showTraffic: v })}
              />
            </div>
          )}
        </>
      )}
    </div>
  )
}