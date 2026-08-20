import { useState } from "react"
import { useApp } from "@/store/app.store"
import { useMagic } from "@/lib/hooks"
import { exportPNG, exportSVG, exportWebP, copyToClipboard } from "@/lib/export-lazy"
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { AboutModal } from "@/components/modals/about-modal"
import { ImagePlus, Sparkles, Download, Info, Loader2, Check } from "lucide-react"

export function Topbar() {
  const image = useApp((s) => s.image)
  const exporting = useApp((s) => s.exporting)
  const setExporting = useApp((s) => s.setExporting)
  const setTool = useApp((s) => s.setTool)
  const { run, busy, error } = useMagic()
  const [aboutOpen, setAboutOpen] = useState(false)
  const [copied, setCopied] = useState(false)

  const withExporting = async (fn: () => Promise<void>) => {
    setExporting(true)
    try {
      await fn()
    } finally {
      setExporting(false)
    }
  }

  const getNode = () => document.querySelector<HTMLElement>("[data-export-node]")

  const doExport = (kind: "png" | "webp" | "svg") => {
    const node = getNode()
    if (!node) return
    void withExporting(async () => {
      if (kind === "png") await exportPNG(node)
      if (kind === "webp") await exportWebP(node)
      if (kind === "svg") await exportSVG(node)
    })
  }

  const doCopy = () => {
    const node = getNode()
    if (!node) return
    void withExporting(async () => {
      const ok = await copyToClipboard(node)
      setCopied(ok)
      setTimeout(() => setCopied(false), 2000)
    })
  }

  return (
    <header className="flex h-14 shrink-0 items-center justify-between border-b border-line bg-paper px-4">
      <div className="flex items-center gap-3">
        <div className="flex h-8 w-8 items-center justify-center rounded-sm on-accent">
          <ImagePlus className="h-4.5 w-4.5" />
        </div>
        <div className="leading-tight">
          <p className="font-display text-[15px] font-bold tracking-heading">Screenshot Beautifier</p>
          <p className="text-[11px] text-faint">thedesigntools.site · private, in-browser</p>
        </div>
      </div>

      {error && <p className="hidden text-xs text-destructive lg:block">{error}</p>}

      <div className="flex items-center gap-2">
        {!image && (
          <button
            type="button"
            onClick={() => setTool("upload")}
            className="hidden items-center gap-1.5 rounded-sm border border-control-line px-3 py-1.5 text-[13px] font-medium text-ink-2 hover:bg-wash md:flex"
          >
            <ImagePlus className="h-4 w-4" /> Upload
          </button>
        )}
        <button
          type="button"
          onClick={() => void run()}
          disabled={busy || !image}
          className="on-accent inline-flex h-9 items-center gap-1.5 rounded-sm px-3.5 text-[13px] font-medium disabled:opacity-40"
        >
          {busy ? <Loader2 className="h-4 w-4 animate-spin" /> : <Sparkles className="h-4 w-4" />}
          Magic Beautify
        </button>

        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <button
              type="button"
              disabled={!image || exporting}
              className="inline-flex h-9 items-center gap-1.5 rounded-sm border border-control-line px-3.5 text-[13px] font-medium text-ink-2 hover:bg-wash disabled:opacity-40"
            >
              {exporting ? <Loader2 className="h-4 w-4 animate-spin" /> : <Download className="h-4 w-4" />}
              Export
            </button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-44">
            <DropdownMenuLabel>Export as</DropdownMenuLabel>
            <DropdownMenuItem onSelect={() => doExport("png")}>PNG (.png)</DropdownMenuItem>
            <DropdownMenuItem onSelect={() => doExport("webp")}>WebP (.webp)</DropdownMenuItem>
            <DropdownMenuItem onSelect={() => doExport("svg")}>SVG (.svg)</DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem onSelect={doCopy}>
              {copied ? <Check className="text-free" /> : null}
              Copy to clipboard
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>

        <button
          type="button"
          onClick={() => setAboutOpen(true)}
          aria-label="About and credits"
          className="flex h-9 w-9 items-center justify-center rounded-sm text-ink-2 hover:bg-wash hover:text-ink"
        >
          <Info className="h-4.5 w-4.5" />
        </button>
      </div>

      <AboutModal open={aboutOpen} onOpenChange={setAboutOpen} />
    </header>
  )
}