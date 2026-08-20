import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog"
import { Separator } from "@/components/ui/separator"

const MIT_LICENSE = `MIT License

Copyright (c) 2025 Taqui Imam (@taqui-786)

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.`

export function AboutModal({ open, onOpenChange }: { open: boolean; onOpenChange: (o: boolean) => void }) {
  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-2xl">
        <DialogHeader>
          <DialogTitle>About &amp; Open Source Credits</DialogTitle>
          <DialogDescription>
            Screenshot Beautifier — thedesigntools.site
          </DialogDescription>
        </DialogHeader>

        <div className="space-y-4 text-sm leading-body">
          <p className="text-ink-2">
            This tool is built upon the MIT Licensed core concepts of{" "}
            <a
              href="https://github.com/taqui-786/snapgroove"
              target="_blank"
              rel="noreferrer"
              className="font-medium text-accent underline underline-offset-2"
            >
              Snapgroove
            </a>{" "}
            by <span className="font-medium text-ink">Taqui Imam (@taqui-786)</span> and
            inspired by{" "}
            <a
              href="https://github.com/KartikLabhshetwar/screenshot-studio"
              target="_blank"
              rel="noreferrer"
              className="font-medium text-accent underline underline-offset-2"
            >
              Screenshot Studio
            </a>
            .
          </p>

          <Separator />

          <div>
            <p className="mb-1 text-[11px] font-semi uppercase tracking-caps text-sub">Privacy</p>
            <p className="text-ink-2">
              Everything runs locally in your browser. Images are never uploaded, stored or sent
              to any server — they never leave this page.
            </p>
          </div>

          <div>
            <p className="mb-1 text-[11px] font-semi uppercase tracking-caps text-sub">Tech</p>
            <p className="text-ink-2">
              React · Vite · Tailwind CSS · Radix UI · Zustand · html2canvas · ColorThief ·
              Lucide — all open source.
            </p>
          </div>

          <div>
            <p className="mb-1 text-[11px] font-semi uppercase tracking-caps text-sub">MIT License</p>
            <pre className="max-h-56 overflow-auto rounded-lg border border-line bg-wash p-4 font-mono text-[11px] leading-relaxed text-ink-2">
              {MIT_LICENSE}
            </pre>
          </div>
        </div>
      </DialogContent>
    </Dialog>
  )
}