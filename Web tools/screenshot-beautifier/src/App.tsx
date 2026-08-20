import { TooltipProvider } from "@/components/ui/tooltip"
import { Topbar } from "@/components/topbar/topbar"
import { Sidebar } from "@/components/sidebar/sidebar"
import { CanvasPreview } from "@/components/canvas/canvas-preview"
import { RightPanel } from "@/components/panels/right-panel"

function App() {
  return (
    <TooltipProvider delayDuration={200}>
      <div className="flex h-screen w-screen flex-col overflow-hidden bg-canvas text-ink">
        <Topbar />
        <div className="flex min-h-0 flex-1">
          <Sidebar />
          <main className="min-w-0 flex-1 bg-canvas">
            <CanvasPreview />
          </main>
          <RightPanel />
        </div>
      </div>
    </TooltipProvider>
  )
}

export default App