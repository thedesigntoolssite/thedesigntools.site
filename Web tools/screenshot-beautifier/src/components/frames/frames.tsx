import { Minus, Search, Square, X } from "lucide-react"
import type { CSSProperties, ReactNode } from "react"

type FrameProps = {
  id: string
  padding: number
  radius: number
  shadow: number
  children: ReactNode
}

function shellStyle(id: string, padding: number, radius: number, shadow: number): CSSProperties {
  const s = shadow * 2
  switch (id) {
    case "macos-light":
      return {
        background: "#FFFFFF",
        padding: padding + 12,
        borderRadius: radius + 4,
        boxShadow: `0 ${shadow}px ${Math.max(s, 24)}px rgba(23,23,23,0.14)`,
        border: "1px solid #E6E6E6",
      }
    case "macos-dark":
      return {
        background: "#1C1C1E",
        padding: padding + 12,
        borderRadius: radius + 4,
        boxShadow: `0 ${shadow}px ${Math.max(s, 24)}px rgba(0,0,0,0.45)`,
        border: "1px solid #3A3A3C",
      }
    case "windows":
      return {
        background: "#F3F3F3",
        padding: padding + 10,
        borderRadius: radius + 2,
        boxShadow: `0 ${shadow}px ${Math.max(s, 24)}px rgba(23,23,23,0.16)`,
        border: "1px solid #D9D9D9",
      }
    case "arc":
      return {
        background: "#FFFFFF",
        padding: padding + 10,
        borderRadius: radius + 2,
        boxShadow: `0 ${shadow}px ${Math.max(s, 24)}px rgba(23,23,23,0.14)`,
        border: "1px solid #E8E8E8",
      }
    case "polaroid":
      return {
        background: "#FFFFFF",
        padding: padding + 14,
        borderRadius: radius,
        boxShadow: `0 ${shadow}px ${s}px rgba(23,23,23,0.18)`,
        border: "1px solid #EFEFEF",
      }
    case "glass":
      return {
        background: "rgba(255,255,255,0.16)",
        padding: padding + 16,
        borderRadius: radius + 8,
        backdropFilter: "blur(20px) saturate(1.4)",
        WebkitBackdropFilter: "blur(20px) saturate(1.4)",
        boxShadow: "0 8px 32px rgba(0,0,0,0.18), inset 0 1px 0 rgba(255,255,255,0.35)",
        border: "1px solid rgba(255,255,255,0.45)",
      }
    default:
      return { padding, borderRadius: radius }
  }
}

export function Frame({ id, padding, radius, shadow, children }: FrameProps) {
  return <div style={shellStyle(id, padding, radius, shadow)}>{children}</div>
}

type ChromeProps = { id: string; showTraffic: boolean }

export function FrameChrome({ id, showTraffic }: ChromeProps) {
  if (id === "none" || id === "glass") return null

  if (id === "polaroid") {
    return (
      <div className="mb-3 flex justify-end pr-1 text-[12px] font-semi tracking-caps text-deal">
        {'"'}a moment worth keeping{'"'}
      </div>
    )
  }

  if (id === "arc") {
    return (
      <div className="mb-3 rounded-t-xl bg-[#F2F2F4] p-2.5">
        <div className="flex items-center gap-2">
          {showTraffic && (
            <div className="flex items-center gap-1.5">
              <span className="h-3 w-3 rounded-full bg-[#FF5F57]" />
              <span className="h-3 w-3 rounded-full bg-[#FEBC2E]" />
              <span className="h-3 w-3 rounded-full bg-[#28C840]" />
            </div>
          )}
          <div className="ml-1 flex flex-1 items-center gap-2 rounded-md bg-white px-3 py-1.5 text-[11px] text-sub shadow-sm">
            <Search className="h-3 w-3" />
            <span className="flex-1 truncate">arc.net / screenshot</span>
            <span className="flex items-center gap-1 text-ink-2">
              <Minus className="h-3 w-3" />
              <Square className="h-3 w-3" />
              <X className="h-3 w-3" />
            </span>
          </div>
          <span className="rounded-md border border-accent bg-accent px-2 py-0.5 text-[10px] font-medium text-accent-ink">
            Split view
          </span>
        </div>
      </div>
    )
  }

  if (id === "windows") {
    return (
      <div className="mb-2.5 flex items-center justify-between rounded-t-sm bg-[#FBFAF8] px-3.5 py-2">
        <div className="flex items-center gap-2 text-[11px] font-medium text-ink-2">
          <span className="flex h-3.5 w-3.5 items-center justify-center rounded-[3px] bg-[#0067C0] text-[8px] text-white">
            <Square className="h-2 w-2" />
          </span>
          Screenshot — File Explorer
        </div>
        {showTraffic && (
          <div className="flex items-center gap-1 text-ink-2">
            <Minus className="h-3.5 w-3.5" />
            <Square className="h-3 w-3" />
            <X className="h-3.5 w-3.5" />
          </div>
        )}
      </div>
    )
  }

  const dark = id === "macos-dark"
  return (
    <div
      className={cnChrome(dark)}
      style={
        dark
          ? { background: "#2C2C2E", color: "#D1D1D6" }
          : { background: "#F5F5F7", color: "#3F3F42" }
      }
    >
      {showTraffic && (
        <>
          <span className="h-3 w-3 rounded-full bg-[#FF5F57]" />
          <span className="h-3 w-3 rounded-full bg-[#FEBC2E]" />
          <span className="h-3 w-3 rounded-full bg-[#28C840]" />
        </>
      )}
      <span className="ml-3 text-[11px] font-medium opacity-70">screenshot</span>
    </div>
  )
}

function cnChrome(dark: boolean): string {
  return `mb-2.5 flex items-center rounded-t-md px-3.5 py-2.5 ${dark ? "bg-[#2C2C2E] text-[#D1D1D6]" : "bg-[#F5F5F7] text-[#3F3F42]"}`
}