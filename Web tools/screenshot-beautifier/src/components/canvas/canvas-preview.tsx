import { useRef } from "react"
import type { CSSProperties } from "react"
import { useApp } from "@/store/app.store"
import { applyAspect } from "@/lib/canvas"
import { useElementSize } from "@/lib/hooks"
import { GRADIENTS, MESHES } from "@/lib/defaults"
import { Frame, FrameChrome } from "@/components/frames/frames"

function bgStyle(
  bg: { type: string; value: string; mesh: [number, number, number] },
  magic: { from: string; to: string } | null,
): CSSProperties {
  switch (bg.type) {
    case "solid":
      return { background: bg.value }
    case "mesh": {
      const mesh = MESHES.find((m) => m.id === bg.value) ?? MESHES[0]
      const [r, g, b] = bg.mesh
      return {
        background: `radial-gradient(120% 120% at 20% 10%, ${mesh.from} 0%, transparent 60%), radial-gradient(100% 100% at 85% 20%, rgba(${r},${g},${b},0.35) 0%, transparent 55%), radial-gradient(120% 120% at 50% 100%, ${mesh.to} 0%, transparent 70%), #0F1218`,
      }
    }
    case "image":
      return {
        backgroundImage: `url(${bg.value})`,
        backgroundSize: "cover",
        backgroundPosition: "center",
      }
    case "gradient": {
      if (bg.value === "custom-magic" && magic)
        return {
          background: `linear-gradient(135deg, ${magic.from} 0%, ${magic.to} 100%)`,
        }
      const g = GRADIENTS.find((x) => x.id === bg.value) ?? GRADIENTS[0]
      return { background: `linear-gradient(135deg, ${g.from} 0%, ${g.to} 100%)` }
    }
    default:
      return { background: "#F7F7F7" }
  }
}

export function CanvasPreview() {
  const containerRef = useRef<HTMLDivElement>(null)
  const { width, height } = useElementSize(containerRef)
  const image = useApp((s) => s.image)
  const frame = useApp((s) => s.frame)
  const background = useApp((s) => s.background)
  const transform = useApp((s) => s.transform)
  const filters = useApp((s) => s.filters)
  const canvas = useApp((s) => s.canvas)
  const exporting = useApp((s) => s.exporting)
  const magic = useApp((s) => s.magic)

  const [exportW, exportH] = applyAspect(canvas)
  const availW = width - 48
  const availH = height - 48
  const scale = Math.min(availW / exportW, availH / exportH)

  const filtersCss = `brightness(${filters.brightness}%) contrast(${filters.contrast}%) saturate(${filters.saturation}%)${filters.blur > 0 ? ` blur(${filters.blur}px)` : ""}`

  return (
    <div ref={containerRef} className="relative flex h-full w-full items-center justify-center overflow-hidden">
      <div
        data-export-node
        style={{
          width: exportW,
          height: exportH,
          alignItems: "center",
          justifyContent: "center",
          display: "flex",
          transform: exporting
            ? "none"
            : `scale(${scale}) rotateX(${transform.rotateX}deg) rotateY(${transform.rotateY}deg) rotateZ(${transform.rotateZ}deg) translateY(${transform.translateY}px)`,
          transformStyle: "preserve-3d",
          transformOrigin: "center center",
          flexShrink: 0,
          position: "relative",
        }}
      >
        <ExportSurface
          width={exportW}
          height={exportH}
          background={background}
          frame={frame}
          filtersCss={filtersCss}
          imageSrc={image?.src ?? null}
          magic={magic}
        />
      </div>
    </div>
  )
}

type SurfaceProps = {
  width: number
  height: number
  background: ReturnType<typeof useApp.getState>["background"]
  frame: ReturnType<typeof useApp.getState>["frame"]
  filtersCss: string
  imageSrc: string | null
  magic: { from: string; to: string } | null
}

export function ExportSurface({ width, height, background, frame, filtersCss, imageSrc, magic }: SurfaceProps) {
  const texts = useApp((s) => s.texts)
  const arrows = useApp((s) => s.arrows)
  const blurBoxes = useApp((s) => s.blurBoxes)
  const watermark = useApp((s) => s.watermark)

  const showImage = imageSrc !== null

  return (
    <div
      style={{
        width,
        height,
        ...bgStyle(background, magic),
        position: "relative",
        overflow: "hidden",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
      }}
    >
      <div style={{ width: "100%", height: "100%", display: "flex", alignItems: "center", justifyContent: "center" }}>
        <Frame id={frame.id} padding={frame.padding} radius={frame.radius} shadow={frame.shadow}>
          <FrameChrome id={frame.id} showTraffic={frame.showTraffic} />
          <div style={{ display: "flex", alignItems: "center", justifyContent: "center", overflow: "hidden", borderRadius: Math.max(0, frame.radius - 2) }}>
            {showImage ? (
              <img
                src={imageSrc}
                style={{ maxWidth: "100%", maxHeight: "100%", objectFit: "contain", filter: filtersCss, display: "block", borderRadius: Math.max(0, frame.radius - 2) }}
                alt=""
              />
            ) : (
              <EmptyState />
            )}
          </div>
        </Frame>
      </div>

      <Annotations width={width} height={height} texts={texts} arrows={arrows} blurBoxes={blurBoxes} />

      {background.noise && (
        <div className="grain pointer-events-none absolute inset-0" style={{ opacity: background.noiseOpacity / 100 }} />
      )}

      {watermark.enabled && <Watermark />}
    </div>
  )
}

function EmptyState() {
  return (
    <div
      className="flex flex-col items-center justify-center gap-2 text-sub"
      style={{ width: "60%", aspectRatio: "16/9" }}
    >
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
        <path d="M15 3h6v6" />
        <path d="M10 14 21 3" />
        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
      </svg>
      <p className="text-sm">Upload a screenshot to begin</p>
    </div>
  )
}

type AnnoProps = {
  width: number
  height: number
  texts: ReturnType<typeof useApp.getState>["texts"]
  arrows: ReturnType<typeof useApp.getState>["arrows"]
  blurBoxes: ReturnType<typeof useApp.getState>["blurBoxes"]
}

function Annotations({ width, height, texts, arrows, blurBoxes }: AnnoProps) {
  return (
    <div className="pointer-events-none absolute inset-0 z-10" style={{ width, height }}>
      {texts.map((t) => (
        <div
          key={t.id}
          style={{
            position: "absolute",
            left: t.x,
            top: t.y,
            color: t.color,
            fontSize: t.size,
            fontWeight: t.weight,
            textAlign: t.align,
            whiteSpace: "pre-wrap",
            maxWidth: width * 0.8,
            textShadow: "0 1px 3px rgba(0,0,0,0.35)",
          }}
        >
          {t.text}
        </div>
      ))}

      {arrows.map((a) => (
        <svg
          key={a.id}
          width={width}
          height={height}
          viewBox={`0 0 ${width} ${height}`}
          style={{ position: "absolute", inset: 0, overflow: "visible" }}
        >
          <defs>
            <marker id={`ah-${a.id}`} markerWidth="10" markerHeight="8" refX="8" refY="4" orient="auto">
              <polygon points="0 0, 10 4, 0 8" fill={a.color} />
            </marker>
          </defs>
          <line
            x1={a.x1 * width}
            y1={a.y1 * height}
            x2={a.x2 * width}
            y2={a.y2 * height}
            stroke={a.color}
            strokeWidth={a.width}
            strokeLinecap="round"
            markerEnd={`url(#ah-${a.id})`}
          />
        </svg>
      ))}

      {blurBoxes.map((b) => (
        <div
          key={b.id}
          style={{
            position: "absolute",
            left: b.x * width,
            top: b.y * height,
            width: b.w * width,
            height: b.h * height,
            filter: `blur(${b.intensity}px)`,
            transform: "scale(1.2)",
            transformOrigin: "center",
            background: "rgba(23,23,23,0.9)",
            borderRadius: 4,
          }}
        />
      ))}
    </div>
  )
}

function Watermark() {
  const w = useApp((s) => s.watermark)
  const base: CSSProperties = { overflow: "visible" }
  const pos: Record<string, CSSProperties> = {
    top: { ...base, top: 18, left: "50%" },
    bottom: { ...base, bottom: 18, left: "50%" },
    left: { ...base, top: "50%", left: 18 },
    right: { ...base, top: "50%", right: 18 },
  }
  return (
    <div
      className="pointer-events-none absolute z-20"
      style={{
        ...pos[w.position],
        opacity: w.opacity / 100,
        transform:
          w.position === "top" || w.position === "bottom" ? "translateX(-50%)" : "translateY(-50%)",
      }}
    >
      {w.mode === "text" ? (
        <span
          style={{
            fontSize: 14 * w.scale,
            fontWeight: 600,
            color: "#FFFFFF",
            fontFamily: "Inter, sans-serif",
            textShadow: "0 1px 2px rgba(0,0,0,0.45)",
            whiteSpace: "nowrap",
          }}
        >
          {w.text}
        </span>
      ) : (
        w.image && <img src={w.image} alt="" style={{ width: 26 * w.scale, display: "block" }} />
      )}
    </div>
  )
}