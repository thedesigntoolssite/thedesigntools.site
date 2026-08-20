import { useApp } from "@/store/app.store"
import { useDropzone } from "@/lib/upload"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Separator } from "@/components/ui/separator"
import { aspectPresets } from "@/store/app.store"

const ASPECT_LABELS: Record<string, string> = {
  "16:9": "16:9",
  "4:3": "4:3",
  "1:1": "Square",
  "9:16": "9:16",
  xpost: "X / Twitter",
  ig: "Instagram",
  linkedin: "LinkedIn",
  dribbble: "Dribbble",
}

export function UploadPanel() {
  const { over, setOver, load, busy, reset } = useDropzone()
  const image = useApp((s) => s.image)
  const canvas = useApp((s) => s.canvas)
  const setCanvas = useApp((s) => s.setCanvas)

  return (
    <div className="space-y-4">
      <div
        onDragOver={(e) => {
          e.preventDefault()
          setOver(true)
        }}
        onDragLeave={() => setOver(false)}
        onDrop={(e) => {
          e.preventDefault()
          setOver(false)
          const f = e.dataTransfer.files?.[0]
          if (f) load(f)
        }}
        className={`flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border border-dashed p-8 text-center transition-colors ${over ? "border-accent bg-wash" : "border-control-line"}`}
      >
        <UploadGlyph />
        <p className="text-sm font-medium text-ink-2">Drop a screenshot here</p>
        <p className="text-xs text-sub">or</p>
        <Label className="cursor-pointer">
          <span className="inline-flex h-8 items-center rounded-sm border border-control-line px-3 text-[13px] font-medium text-ink-2 hover:bg-wash">
            {busy ? "Reading…" : "Choose file"}
          </span>
          <Input
            type="file"
            accept="image/*"
            className="hidden"
            onChange={(e) => {
              const f = e.target.files?.[0]
              if (f) load(f)
              e.target.value = ""
            }}
          />
        </Label>
      </div>

      {image && (
        <div className="rounded-lg border border-line bg-wash p-3">
          <div className="flex items-center justify-between">
            <p className="max-w-[180px] truncate text-xs text-ink-2">{image.name}</p>
            <p className="text-xs text-sub">
              {image.width}×{image.height}
            </p>
          </div>
          <img src={image.src} alt="" className="mt-2 max-h-24 w-full rounded border border-line object-cover" />
        </div>
      )}

      <Separator />

      <div>
        <p className="mb-2 text-[11px] font-semi uppercase tracking-caps text-sub">Canvas size</p>
        <div className="flex flex-wrap gap-1.5">
          <Button
            variant={canvas.aspect === "free" ? "default" : "outline"}
            size="sm"
            onClick={() => setCanvas({ aspect: "free" })}
          >
            Free
          </Button>
          {Object.entries(ASPECT_LABELS).map(([key, label]) => (
            <Button
              key={key}
              variant={canvas.aspect === key ? "default" : "outline"}
              size="sm"
              onClick={() => setCanvas({ aspect: key as keyof typeof aspectPresets })}
            >
              {label}
            </Button>
          ))}
        </div>
      </div>

      {canvas.aspect === "free" && (
        <div className="grid grid-cols-2 gap-2">
          <div>
            <Label htmlFor="w">Width px</Label>
            <Input
              id="w"
              type="number"
              min={200}
              value={canvas.width}
              onChange={(e) => setCanvas({ width: Number(e.target.value) || 200 })}
            />
          </div>
          <div>
            <Label htmlFor="h">Height px</Label>
            <Input
              id="h"
              type="number"
              min={200}
              value={canvas.height}
              onChange={(e) => setCanvas({ height: Number(e.target.value) || 200 })}
            />
          </div>
        </div>
      )}

      {image && (
        <Button variant="ghost" size="sm" className="w-full text-destructive" onClick={reset}>
          Remove image & reset canvas
        </Button>
      )}
    </div>
  )
}

function UploadGlyph() {
  return (
    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" className="text-sub">
      <path d="M15 3h6v6" />
      <path d="M10 14 21 3" />
      <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
    </svg>
  )
}