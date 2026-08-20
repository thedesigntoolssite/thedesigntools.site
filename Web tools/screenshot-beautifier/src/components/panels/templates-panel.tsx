import { useState } from "react"
import { useApp } from "@/store/app.store"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Separator } from "@/components/ui/separator"
import { deletePreset, loadPresets, savePreset } from "@/lib/templates"
import type { Preset } from "@/lib/types"

export function TemplatesPanel() {
  const frame = useApp((s) => s.frame)
  const background = useApp((s) => s.background)
  const transform = useApp((s) => s.transform)
  const filters = useApp((s) => s.filters)
  const watermark = useApp((s) => s.watermark)
  const applyPreset = useApp((s) => s.applyPreset)
  const [presets, setPresets] = useState<Preset[]>(loadPresets)
  const [name, setName] = useState("")

  const save = () => {
    const preset: Preset = {
      id: Math.random().toString(36).slice(2, 10),
      name: name.trim() || `Style ${presets.length + 1}`,
      createdAt: Date.now(),
      frame,
      background,
      transform,
      filters,
      watermarks: watermark,
    }
    setPresets(savePreset(preset))
    setName("")
  }

  return (
    <div className="space-y-4">
      <div className="flex gap-2">
        <Input
          placeholder="Preset name…"
          value={name}
          onChange={(e) => setName(e.target.value)}
          onKeyDown={(e) => e.key === "Enter" && save()}
        />
        <Button size="sm" onClick={save} disabled={presets.length >= 12}>
          Save
        </Button>
      </div>
      <p className="text-xs text-sub">Presets are stored only in this browser.</p>

      <Separator />

      {presets.length === 0 ? (
        <p className="text-sm text-faint">No saved presets yet.</p>
      ) : (
        <div className="space-y-2">
          {presets.map((p) => (
            <div key={p.id} className="flex items-center gap-2 rounded-lg border border-line bg-wash p-2">
              <div
                className="h-9 w-14 shrink-0 rounded border border-line"
                style={
                  p.background.type === "solid"
                    ? { background: p.background.value }
                    : { background: `linear-gradient(135deg, #6366F1, #2DD4BF)` }
                }
              />
              <div className="min-w-0 flex-1">
                <p className="truncate text-[13px] font-medium text-ink">{p.name}</p>
                <p className="text-[11px] text-faint">
                  {new Date(p.createdAt).toLocaleDateString(undefined, {
                    month: "short",
                    day: "numeric",
                  })}
                </p>
              </div>
              <Button size="sm" variant="outline" onClick={() => applyPreset(p)}>
                Apply
              </Button>
              <Button
                size="sm"
                variant="ghost"
                className="text-destructive"
                onClick={() => setPresets(deletePreset(p.id))}
              >
                Delete
              </Button>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}