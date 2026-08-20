import { useApp } from "@/store/app.store"
import { cn } from "@/lib/utils"
import { GRADIENTS, MESHES, SOLID_COLORS } from "@/lib/defaults"
import { Slider } from "@/components/ui/slider"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import { Separator } from "@/components/ui/separator"
import { Input } from "@/components/ui/input"
import { uploadFile } from "@/lib/files"

const TYPES = [
  { id: "gradient", label: "Gradient" },
  { id: "solid", label: "Solid" },
  { id: "mesh", label: "Mesh" },
  { id: "image", label: "Custom image" },
] as const

export function BackgroundsPanel() {
  const background = useApp((s) => s.background)
  const setBackground = useApp((s) => s.setBackground)
  const magic = useApp((s) => s.magic)
  const isMagic = background.value === "custom-magic"

  return (
    <div className="space-y-5">
      <div className="grid grid-cols-4 gap-1.5">
        {TYPES.map((t) => (
          <button
            key={t.id}
            type="button"
            onClick={() => setBackground({ type: t.id })}
            className={cn(
              "rounded-sm border px-2 py-1.5 text-[11px] font-medium transition-colors",
              background.type === t.id
                ? "border-accent bg-wash text-ink"
                : "border-control-line text-ink-2 hover:bg-wash",
            )}
          >
            {t.label}
          </button>
        ))}
      </div>

      {background.type === "gradient" && (
        <div className="grid grid-cols-2 gap-2">
          {isMagic && (
            <div className="col-span-2 rounded-lg border border-accent/40 bg-wash p-3">
              <p className="text-xs text-ink-2">
                Magic palette — derived from your screenshot&apos;s dominant colour.
              </p>
              {magic && (
                <div className="mt-2 flex gap-1.5">
                  <span className="h-6 w-10 rounded border border-line" style={{ background: magic.from }} />
                  <span className="h-6 w-10 rounded border border-line" style={{ background: magic.to }} />
                </div>
              )}
            </div>
          )}
          {GRADIENTS.map((g) => (
            <button
              key={g.id}
              type="button"
              onClick={() => setBackground({ value: g.id })}
              className={cn(
                "flex items-center gap-2 rounded-sm border p-1.5 text-left transition-colors",
                !isMagic && background.value === g.id
                  ? "border-accent bg-wash"
                  : "border-transparent hover:bg-wash",
              )}
            >
              <span
                className="h-8 w-8 shrink-0 rounded"
                style={{ background: `linear-gradient(135deg, ${g.from}, ${g.to})` }}
              />
              <span className="truncate text-[12px] font-medium text-ink-2">{g.name}</span>
            </button>
          ))}
        </div>
      )}

      {background.type === "solid" && (
        <div className="grid grid-cols-6 gap-2">
          {SOLID_COLORS.map((c) => (
            <button
              key={c}
              type="button"
              title={c}
              onClick={() => setBackground({ value: c })}
              className={cn(
                "h-9 w-9 rounded border transition-transform hover:scale-105",
                background.value === c ? "border-accent ring-2 ring-accent/30" : "border-line",
              )}
              style={{ background: c }}
            />
          ))}
          <div className="col-span-6 flex items-center gap-2">
            <Input
              type="color"
              className="h-9 w-12 p-1"
              value={/^#[0-9A-Fa-f]{6}$/.test(background.value) ? background.value : "#2454FF"}
              onChange={(e) => setBackground({ value: e.target.value })}
            />
            <Input
              value={background.value.startsWith("#") ? background.value : ""}
              placeholder="#RRGGBB"
              pattern="^#[0-9A-Fa-f]{6}$"
              onChange={(e) => setBackground({ value: e.target.value })}
            />
          </div>
        </div>
      )}

      {background.type === "mesh" && (
        <div className="grid grid-cols-2 gap-2">
          {MESHES.map((m) => (
            <button
              key={m.id}
              type="button"
              onClick={() => setBackground({ value: m.id })}
              className={cn(
                "flex h-11 w-full items-end rounded border p-1.5 text-left transition-colors",
                background.value === m.id ? "border-accent ring-2 ring-accent/30" : "border-line",
              )}
              style={{
                background: `radial-gradient(120% 120% at 20% 10%, ${m.from} 0%, transparent 60%), radial-gradient(100% 100% at 85% 20%, ${m.accent}33 0%, transparent 55%), radial-gradient(120% 120% at 50% 100%, ${m.to} 0%, transparent 70%)`,
              }}
            >
              <span className="rounded bg-black/30 px-1.5 py-0.5 text-[10px] font-medium text-white">
                {m.name}
              </span>
            </button>
          ))}
        </div>
      )}

      {background.type === "image" && (
        <div className="space-y-3">
          <Label className="cursor-pointer">
            <span className="inline-flex h-8 items-center gap-2 rounded-sm border border-control-line px-3 text-[13px] font-medium text-ink-2 hover:bg-wash">
              Upload a background image
            </span>
            <Input
              type="file"
              accept="image/*"
              className="hidden"
              onChange={async (e) => {
                const f = e.target.files?.[0]
                if (!f) return
                const { src } = await uploadFile(f)
                setBackground({ value: src })
                e.target.value = ""
              }}
            />
          </Label>
          {background.value.startsWith("data:") && (
            <img
              src={background.value}
              alt=""
              className="h-24 w-full rounded border border-line object-cover"
            />
          )}
        </div>
      )}

      <Separator />

      <div className="flex items-center justify-between">
        <Label htmlFor="noise">Noise / grain overlay</Label>
        <Switch
          id="noise"
          checked={background.noise}
          onCheckedChange={(v) => setBackground({ noise: v })}
        />
      </div>
      {background.noise && (
        <div>
          <div className="mb-2 flex justify-between">
            <Label>Grain amount</Label>
            <span className="text-xs text-sub">{background.noiseOpacity}%</span>
          </div>
          <Slider
            min={0}
            max={40}
            step={1}
            value={[background.noiseOpacity]}
            onValueChange={([v]) => setBackground({ noiseOpacity: v })}
          />
        </div>
      )}
    </div>
  )
}