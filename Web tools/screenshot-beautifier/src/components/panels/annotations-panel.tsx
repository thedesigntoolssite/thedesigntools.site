import { useApp } from "@/store/app.store"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Slider } from "@/components/ui/slider"
import { Separator } from "@/components/ui/separator"
import { Textarea } from "@/components/ui/textarea"
import { Type, ArrowUpRight, Square } from "lucide-react"

export function AnnotationsPanel() {
  const texts = useApp((s) => s.texts)
  const arrows = useApp((s) => s.arrows)
  const blurBoxes = useApp((s) => s.blurBoxes)
  const addText = useApp((s) => s.addText)
  const addArrow = useApp((s) => s.addArrow)
  const addBlurBox = useApp((s) => s.addBlurBox)

  return (
    <div className="space-y-5">
      <div className="grid grid-cols-3 gap-1.5">
        <Button size="sm" variant="outline" onClick={addText}>
          <Type /> Text
        </Button>
        <Button size="sm" variant="outline" onClick={addArrow}>
          <ArrowUpRight /> Arrow
        </Button>
        <Button size="sm" variant="outline" onClick={addBlurBox}>
          <Square /> Blur
        </Button>
      </div>

      {texts.length > 0 && (
        <>
          <Separator />
          <p className="text-[11px] font-semi uppercase tracking-caps text-sub">Text</p>
          <div className="space-y-4">
            {texts.map((t, i) => (
              <div key={t.id} className="space-y-2 rounded-lg border border-line bg-wash p-3">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-medium text-ink-2">Text {i + 1}</span>
                  <Button size="sm" variant="ghost" className="h-6 px-2 text-destructive" onClick={() => useApp.getState().removeText(t.id)}>
                    Remove
                  </Button>
                </div>
                <Textarea
                  value={t.text}
                  onChange={(e) => useApp.getState().updateText(t.id, { text: e.target.value })}
                  rows={2}
                />
                <div className="flex items-center gap-2">
                  <Label className="min-w-16 text-xs">Size</Label>
                  <Slider
                    min={12}
                    max={96}
                    value={[t.size]}
                    onValueChange={([v]) => useApp.getState().updateText(t.id, { size: v })}
                  />
                </div>
                <div className="flex items-center gap-2">
                  <Label className="min-w-16 text-xs">Colour</Label>
                  <Input
                    type="color"
                    className="h-8 w-12 p-1"
                    value={t.color}
                    onChange={(e) => useApp.getState().updateText(t.id, { color: e.target.value })}
                  />
                  <Button size="sm" variant="ghost" className="h-7 text-xs" onClick={() => useApp.getState().updateText(t.id, { color: t.color === "#FFFFFF" ? "#171717" : "#FFFFFF" })}>
                    Toggle dark/light
                  </Button>
                </div>
              </div>
            ))}
          </div>
        </>
      )}

      {arrows.length > 0 && (
        <>
          <Separator />
          <p className="text-[11px] font-semi uppercase tracking-caps text-sub">Arrows</p>
          <div className="space-y-4">
            {arrows.map((a, i) => (
              <div key={a.id} className="space-y-2 rounded-lg border border-line bg-wash p-3">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-medium text-ink-2">Arrow {i + 1}</span>
                  <Button size="sm" variant="ghost" className="h-6 px-2 text-destructive" onClick={() => useApp.getState().removeArrow(a.id)}>
                    Remove
                  </Button>
                </div>
                <div className="grid grid-cols-4 gap-1 text-center">
                  <SliderPct label="SX" value={a.x1} onChange={(v) => useApp.getState().updateArrow(a.id, { x1: v })} />
                  <SliderPct label="SY" value={a.y1} onChange={(v) => useApp.getState().updateArrow(a.id, { y1: v })} />
                  <SliderPct label="EX" value={a.x2} onChange={(v) => useApp.getState().updateArrow(a.id, { x2: v })} />
                  <SliderPct label="EY" value={a.y2} onChange={(v) => useApp.getState().updateArrow(a.id, { y2: v })} />
                </div>
                <div className="flex items-center gap-2">
                  <Label className="min-w-16 text-xs">Colour</Label>
                  <Input
                    type="color"
                    className="h-8 w-12 p-1"
                    value={a.color}
                    onChange={(e) => useApp.getState().updateArrow(a.id, { color: e.target.value })}
                  />
                </div>
              </div>
            ))}
          </div>
        </>
      )}

      {blurBoxes.length > 0 && (
        <>
          <Separator />
          <p className="text-[11px] font-semi uppercase tracking-caps text-sub">Blur boxes</p>
          <div className="space-y-4">
            {blurBoxes.map((b, i) => (
              <div key={b.id} className="space-y-2 rounded-lg border border-line bg-wash p-3">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-medium text-ink-2">Redaction {i + 1}</span>
                  <Button size="sm" variant="ghost" className="h-6 px-2 text-destructive" onClick={() => useApp.getState().removeBlurBox(b.id)}>
                    Remove
                  </Button>
                </div>
                <div className="grid grid-cols-2 gap-1 text-center">
                  <SliderPct label="X" value={b.x} onChange={(v) => useApp.getState().updateBlurBox(b.id, { x: v })} />
                  <SliderPct label="Y" value={b.y} onChange={(v) => useApp.getState().updateBlurBox(b.id, { y: v })} />
                  <SliderPct label="W" value={b.w} onChange={(v) => useApp.getState().updateBlurBox(b.id, { w: v })} />
                  <SliderPct label="H" value={b.h} onChange={(v) => useApp.getState().updateBlurBox(b.id, { h: v })} />
                </div>
                <div className="flex items-center gap-2">
                  <Label className="min-w-16 text-xs">Intensity</Label>
                  <Slider
                    min={2}
                    max={20}
                    value={[b.intensity]}
                    onValueChange={([v]) => useApp.getState().updateBlurBox(b.id, { intensity: v })}
                  />
                </div>
              </div>
            ))}
          </div>
          <p className="text-xs text-sub">Tip: blur boxes redact sensitive data before you export.</p>
        </>
      )}
    </div>
  )
}

function SliderPct({
  label,
  value,
  onChange,
}: {
  label: string
  value: number
  onChange: (v: number) => void
}) {
  return (
    <div>
      <span className="text-[10px] uppercase text-faint">{label}</span>
      <Slider
        min={0}
        max={1}
        step={0.01}
        value={[value]}
        className="mt-1"
        onValueChange={([v]) => onChange(v)}
      />
    </div>
  )
}