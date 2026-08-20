import { useApp } from "@/store/app.store"
import { Slider } from "@/components/ui/slider"
import { Label } from "@/components/ui/label"

export function AdjustmentsPanel() {
  const filters = useApp((s) => s.filters)
  const setFilters = useApp((s) => s.setFilters)

  return (
    <div className="space-y-5">
      <SliderRow
        label="Brightness"
        value={filters.brightness}
        min={40}
        max={160}
        suffix="%"
        onChange={(v) => setFilters({ brightness: v })}
      />
      <SliderRow
        label="Contrast"
        value={filters.contrast}
        min={40}
        max={160}
        suffix="%"
        onChange={(v) => setFilters({ contrast: v })}
      />
      <SliderRow
        label="Saturation"
        value={filters.saturation}
        min={0}
        max={200}
        suffix="%"
        onChange={(v) => setFilters({ saturation: v })}
      />
      <SliderRow
        label="Blur"
        value={filters.blur}
        min={0}
        max={10}
        suffix="px"
        onChange={(v) => setFilters({ blur: v })}
      />
      <p className="text-xs text-sub">Adjustments are applied to the screenshot only, not the frame.</p>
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