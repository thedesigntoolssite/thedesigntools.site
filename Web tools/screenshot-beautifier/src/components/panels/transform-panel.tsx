import { useApp } from "@/store/app.store"
import { Slider } from "@/components/ui/slider"
import { Label } from "@/components/ui/label"
import { Separator } from "@/components/ui/separator"

export function TransformPanel() {
  const transform = useApp((s) => s.transform)
  const setTransform = useApp((s) => s.setTransform)

  return (
    <div className="space-y-5">
      <SliderRow
        label="Rotate X"
        value={transform.rotateX}
        min={-45}
        max={45}
        suffix="°"
        onChange={(v) => setTransform({ rotateX: v })}
      />
      <SliderRow
        label="Rotate Y"
        value={transform.rotateY}
        min={-45}
        max={45}
        suffix="°"
        onChange={(v) => setTransform({ rotateY: v })}
      />
      <SliderRow
        label="Rotate Z"
        value={transform.rotateZ}
        min={-30}
        max={30}
        suffix="°"
        onChange={(v) => setTransform({ rotateZ: v })}
      />
      <SliderRow
        label="Vertical offset"
        value={transform.translateY}
        min={-100}
        max={100}
        suffix="px"
        onChange={(v) => setTransform({ translateY: v })}
      />
      <Separator />
      <div className="flex gap-2">
        <button
          type="button"
          className="flex-1 rounded-sm border border-control-line px-3 py-1.5 text-[12px] font-medium text-ink-2 hover:bg-wash"
          onClick={() => setTransform({ rotateX: 0, rotateY: 0, rotateZ: 0, translateY: 0 })}
        >
          Reset transform
        </button>
        <button
          type="button"
          className="flex-1 rounded-sm border border-accent px-3 py-1.5 text-[12px] font-medium text-accent hover:bg-wash"
          onClick={() => setTransform({ rotateX: -12, rotateY: -18, rotateZ: -4, translateY: 0 })}
        >
          Isometric look
        </button>
      </div>
    </div>
  )
}

type RowProps = {
  label: string
  value: number
  min: number
  max: number
  suffix: string
  onChange: (v: number) => void
}

function SliderRow({ label, value, min, max, suffix, onChange }: RowProps) {
  return (
    <div>
      <div className="mb-2 flex justify-between">
        <Label>{label}</Label>
        <span className="text-xs text-sub">
          {value}
          {suffix}
        </span>
      </div>
      <Slider min={min} max={max} step={1} value={[value]} onValueChange={([v]) => onChange(v)} />
    </div>
  )
}