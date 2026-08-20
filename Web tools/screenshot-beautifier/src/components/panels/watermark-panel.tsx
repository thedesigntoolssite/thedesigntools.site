import { useApp } from "@/store/app.store"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Slider } from "@/components/ui/slider"
import { Switch } from "@/components/ui/switch"
import { uploadFile } from "@/lib/files"

const POSITIONS = ["top", "bottom", "left", "right"] as const

export function WatermarkPanel() {
  const w = useApp((s) => s.watermark)
  const setWatermark = useApp((s) => s.setWatermark)

  return (
    <div className="space-y-5">
      <div className="flex items-center justify-between">
        <Label htmlFor="wm-enable">Watermark</Label>
        <Switch id="wm-enable" checked={w.enabled} onCheckedChange={(v) => setWatermark({ enabled: v })} />
      </div>

      {w.enabled && (
        <>
          <div className="grid grid-cols-2 gap-1.5">
            <button
              type="button"
              onClick={() => setWatermark({ mode: "text" })}
              className={`rounded-sm border px-3 py-1.5 text-[12px] font-medium transition-colors ${w.mode === "text" ? "border-accent bg-wash text-ink" : "border-control-line text-ink-2 hover:bg-wash"}`}
            >
              Brand name
            </button>
            <button
              type="button"
              onClick={() => setWatermark({ mode: "image" })}
              className={`rounded-sm border px-3 py-1.5 text-[12px] font-medium transition-colors ${w.mode === "image" ? "border-accent bg-wash text-ink" : "border-control-line text-ink-2 hover:bg-wash"}`}
            >
              Logo
            </button>
          </div>

          {w.mode === "text" ? (
            <div>
              <Label htmlFor="wm-text">Text</Label>
              <Input
                id="wm-text"
                value={w.text}
                onChange={(e) => setWatermark({ text: e.target.value })}
              />
            </div>
          ) : (
            <Label className="cursor-pointer">
              <span className="inline-flex h-8 items-center gap-2 rounded-sm border border-control-line px-3 text-[13px] font-medium text-ink-2 hover:bg-wash">
                {w.image ? "Replace logo" : "Upload logo"}
              </span>
              <Input
                type="file"
                accept="image/*"
                className="hidden"
                onChange={async (e) => {
                  const f = e.target.files?.[0]
                  if (!f) return
                  const { src } = await uploadFile(f)
                  setWatermark({ image: src })
                  e.target.value = ""
                }}
              />
            </Label>
          )}

          <div className="grid grid-cols-2 gap-1.5">
            {POSITIONS.map((p) => (
              <button
                key={p}
                type="button"
                onClick={() => setWatermark({ position: p })}
                className={`rounded-sm border px-3 py-1.5 text-[12px] font-medium capitalize transition-colors ${w.position === p ? "border-accent bg-wash text-ink" : "border-control-line text-ink-2 hover:bg-wash"}`}
              >
                {p}
              </button>
            ))}
          </div>

          <div>
            <div className="mb-2 flex justify-between">
              <Label>Opacity</Label>
              <span className="text-xs text-sub">{w.opacity}%</span>
            </div>
            <Slider
              min={5}
              max={100}
              value={[w.opacity]}
              onValueChange={([v]) => setWatermark({ opacity: v })}
            />
          </div>
          <div>
            <div className="mb-2 flex justify-between">
              <Label>Size</Label>
              <span className="text-xs text-sub">{Math.round(w.scale * 100)}%</span>
            </div>
            <Slider
              min={0.5}
              max={2.5}
              step={0.1}
              value={[w.scale]}
              onValueChange={([v]) => setWatermark({ scale: v })}
            />
          </div>
        </>
      )}
    </div>
  )
}