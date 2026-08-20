"""Register 20 curated tools sourced from nosignups.net as directory entries.

Scoped to design-relevant, well-established, genuinely no-signup open-source
tools not already in the directory (checked via HTTP probe against
/tools/{slug}/ before this list was finalized — see conversation). All are
open source, so tool_open_source/tool_license/tool_repo_url are set, mirroring
the /open-source/ page's existing pattern. All get tool_no_signup=True and
tool_in_house=False (third-party, not built by us).

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 register_nosignups_batch.py
"""
import os, json, subprocess, tempfile, time

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

GRAPHIC_DESIGN = 50
PHYSICAL_PRODUCT_DESIGN = 51
CROSS_DISCIPLINE_WORKFLOW = 48

FREELANCER, GRAPHIC_DESIGNER, INDUSTRIAL_DESIGNER = 83, 84, 85
MAKER, PRODUCT_DESIGNER, STUDENT = 86, 87, 88

TOOLS = [
    {
        'title': 'OpenCut', 'slug': 'opencut',
        'url': 'https://opencut.app/', 'repo': 'https://github.com/OpenCut-app/OpenCut',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER, STUDENT],
        'summary': 'Open-source, browser-based video editor built as a CapCut alternative — timeline editing, no watermarks, no account required.',
        'why': "Most free video editors either watermark exports or push you toward a paid tier once you need more than a trim. OpenCut is a genuine open-source alternative with a full timeline, not a stripped-down teaser for a subscription.",
        'strengths': 'Free and open source under MIT. Multi-track timeline editing, runs in the browser, self-hostable if you want your own instance, active community development.',
        'drawbacks': "Younger project than established editors like CapCut or DaVinci Resolve, so some effects and codecs you'd expect from mature software aren't there yet. Heavier browser tab than a simple trim tool — large projects benefit from a capable machine.",
    },
    {
        'title': 'drawDB', 'slug': 'drawdb',
        'url': 'https://www.drawdb.app/', 'repo': 'https://github.com/drawdb-io/drawdb',
        'license': 'AGPL-3.0', 'category': [CROSS_DISCIPLINE_WORKFLOW], 'personas': [PRODUCT_DESIGNER, FREELANCER, GRAPHIC_DESIGNER],
        'summary': 'Free, browser-based entity-relationship diagram editor with one-click SQL generation — design a schema visually and export working SQL.',
        'why': 'Product and UX designers increasingly need to reason about data models, not just screens. drawDB turns an ERD into a real, exportable schema without opening a database client.',
        'strengths': 'Free and open source under AGPL-3.0. Visual ERD editor, generates SQL for multiple database engines, import existing schemas, no account needed.',
        'drawbacks': "Built for schema design, not data modeling theory — it won't catch normalization mistakes for you. AGPL-3.0 licensing means self-hosted derivatives have copyleft obligations, worth reading before building on top of it.",
    },
    {
        'title': 'Graphite', 'slug': 'graphite',
        'url': 'https://editor.graphite.rs/', 'repo': 'https://github.com/GraphiteEditor/Graphite',
        'license': 'Apache-2.0', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER, STUDENT],
        'summary': 'A node-based 2D design application for vector graphics, digital art and real-time motion graphics — a genuinely ambitious open-source alternative to Illustrator/After Effects territory.',
        'why': 'Node-based, non-destructive editing is standard in 3D and VFX tools but rare in accessible vector design software. Graphite brings that workflow to 2D graphic design, free and open source.',
        'strengths': 'Free and open source under Apache-2.0. Node graph editor for non-destructive workflows, vector and raster tools in one canvas, active and well-funded development.',
        'drawbacks': 'Still pre-1.0 and evolving quickly — expect occasional rough edges and features that move between releases. The node-based workflow has a steeper learning curve than a typical layers-and-tools vector editor.',
    },
    {
        'title': 'Markmap', 'slug': 'markmap',
        'url': 'https://markmap.js.org/', 'repo': 'https://github.com/markmap/markmap',
        'license': 'MIT', 'category': [CROSS_DISCIPLINE_WORKFLOW], 'personas': [PRODUCT_DESIGNER, FREELANCER, GRAPHIC_DESIGNER, STUDENT],
        'summary': 'Turns a markdown outline into an interactive, zoomable mind map — free, browser-based, with a live editor.',
        'why': 'Mind maps are usually either a paid app or a static export. Markmap keeps the source as plain markdown, so the map stays editable as text and versionable like any other document.',
        'strengths': 'Free and open source under MIT. Live preview while you type, exportable as a standalone interactive HTML file, works from plain markdown you can keep in version control.',
        'drawbacks': 'Layout is automatic, not something you can manually rearrange node-by-node — for precise spatial control, a dedicated mind-mapping app will serve better. Best suited to hierarchical outlines, not free-form diagrams.',
    },
    {
        'title': 'Piskel', 'slug': 'piskel',
        'url': 'https://www.piskelapp.com/', 'repo': 'https://github.com/piskelapp/piskel',
        'license': 'Apache-2.0', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, MAKER, STUDENT],
        'summary': 'Free, browser-based pixel art editor for sprites and animations, with onion-skinning and GIF export.',
        'why': 'Pixel art has specific needs — hard pixel grids, palette-locked color, frame-by-frame animation preview — that general raster editors handle awkwardly. Piskel is built around exactly that workflow.',
        'strengths': 'Free and open source under Apache-2.0. Frame-by-frame animation with onion skinning, exports to GIF, PNG spritesheet and ZIP, works offline as a PWA.',
        'drawbacks': 'No layers within a single frame — compositing has to happen frame-by-frame, which gets tedious on complex sprites. Interface feels dated next to newer pixel art tools.',
    },
    {
        'title': 'Pixelorama', 'slug': 'pixelorama',
        'url': 'https://orama-interactive.github.io/Pixelorama/', 'repo': 'https://github.com/Orama-Interactive/Pixelorama',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, MAKER, STUDENT],
        'summary': 'Open-source pixel art and animation editor built on the Godot engine, with layers, tile mode and a web version alongside desktop builds.',
        'why': 'Where Piskel keeps things minimal, Pixelorama goes further — real layers, tilemap tools and animation curves — while staying free and installation-optional via its web build.',
        'strengths': 'Free and open source under MIT. True layer support, tile/pattern editing mode, desktop builds for Windows/macOS/Linux plus a browser version, active community.',
        'drawbacks': 'The web version is less actively maintained than the desktop builds and can lag behind on features. Godot-engine UI conventions feel unfamiliar if you have only used dedicated art software.',
        'platforms': 'Browser, Windows, macOS, Linux',
    },
    {
        'title': 'Dashboard Icons', 'slug': 'dashboard-icons',
        'url': 'https://dashboardicons.com/', 'repo': 'https://github.com/homarr-labs/dashboard-icons',
        'license': 'Apache-2.0', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER],
        'summary': 'A curated, searchable collection of 1,800+ icons for services, apps and tools, purpose-built for dashboards and directory sites.',
        'why': "Finding a consistent, recognizable icon for 'Docker' or 'Plex' usually means digging through a brand's press kit. This is a single, searchable set built specifically for that use case.",
        'strengths': 'Free and open source under Apache-2.0. Both PNG and SVG formats, light and dark variants for many icons, simple CDN/direct-link usage.',
        'drawbacks': "Scoped to app/service logos, not a general-purpose icon library — it won't cover generic UI icons like arrows or checkmarks. Coverage depends on community contributions, so newer or niche services may be missing.",
    },
    {
        'title': 'JSPaint', 'slug': 'jspaint',
        'url': 'https://jspaint.app/', 'repo': 'https://github.com/1j01/jspaint',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER, STUDENT],
        'summary': 'A faithful, browser-based revival of classic MS Paint with modern extras — free, no account, no install.',
        'why': "Sometimes you just need to crop a screenshot or doodle something quick, and a full raster editor is overkill. JSPaint is the fastest path from 'open a tab' to 'done', with the muscle memory of an interface most people already know.",
        'strengths': 'Free and open source under MIT. Familiar MS Paint interface, works offline, supports features the original never had (transparency, more file formats).',
        'drawbacks': 'Deliberately basic — no real layers system, no advanced selection tools, nothing close to a Photoshop replacement. Better as a quick utility than a serious editing tool.',
    },
    {
        'title': 'SVG-Edit', 'slug': 'svg-edit',
        'url': 'https://svgedit.netlify.app/index.html', 'repo': 'https://github.com/SVG-Edit/svgedit',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER],
        'summary': 'A full-featured, free SVG editor that runs entirely in the browser — draw, edit paths, and export clean SVG markup.',
        'why': "Illustrator and Figma both export SVG, but editing an SVG's actual markup afterward usually means hand-editing code. SVG-Edit gives that a proper visual editor, free and with no account.",
        'strengths': 'Free and open source under MIT. Full path editing, layers, and direct access to the underlying SVG code when you need it, works entirely offline once loaded.',
        'drawbacks': "Interface is functional rather than polished — it won't feel as smooth as a commercial vector app. Best for editing and cleaning up existing SVGs rather than illustrating from scratch.",
    },
    {
        'title': 'Mermaid Live', 'slug': 'mermaid-live',
        'url': 'https://mermaid.live/', 'repo': 'https://github.com/mermaid-js/mermaid-live-editor',
        'license': 'MIT', 'category': [CROSS_DISCIPLINE_WORKFLOW], 'personas': [PRODUCT_DESIGNER, GRAPHIC_DESIGNER, FREELANCER],
        'summary': 'Live editor for Mermaid diagrams — write flowcharts, sequence diagrams and more as text, see them render instantly, export as SVG or PNG.',
        'why': 'Diagrams that live as text are easier to review, diff and keep in sync with documentation than a dragged-and-dropped canvas. Mermaid Live is the fastest way to write and preview one without setting up a local toolchain.',
        'strengths': 'Free and open source under MIT. Instant live preview, supports a wide range of diagram types (flowcharts, ER diagrams, Gantt charts and more), one-click export and shareable links.',
        'drawbacks': "Layout is algorithmic, not manually adjustable — you describe relationships, not exact positions, so pixel-precise diagrams aren't the point. Syntax has a learning curve for the more advanced diagram types.",
    },
    {
        'title': 'SVGOMG', 'slug': 'svgomg',
        'url': 'https://jakearchibald.github.io/svgomg/', 'repo': 'https://github.com/jakearchibald/svgomg',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER],
        'summary': 'A visual, browser-based interface for SVGO — drop in an SVG, tune the optimization settings, and see the file-size savings and visual diff live.',
        'why': "SVGO is the standard tool for shrinking SVG file size, but it's a command-line tool by default. SVGOMG puts a real interface on it, so you can see exactly what each optimization pass changes before you export.",
        'strengths': 'Free and open source under MIT. Live before/after preview, granular control over which optimizations run, made by the same author as SVGO itself.',
        'drawbacks': "One file at a time — there's no batch processing for optimizing a whole folder of SVGs. Aggressive optimization settings can occasionally distort complex paths, so the preview is worth actually checking.",
    },
    {
        'title': 'Blockbench', 'slug': 'blockbench',
        'url': 'https://web.blockbench.net/', 'repo': 'https://github.com/JannisX11/blockbench',
        'license': 'GPL-3.0', 'category': [PHYSICAL_PRODUCT_DESIGN], 'personas': [PRODUCT_DESIGNER, INDUSTRIAL_DESIGNER, MAKER],
        'summary': 'A free, browser-and-desktop low-poly 3D model editor and animator, originally built for game assets like Minecraft mods.',
        'why': 'Full 3D suites like Blender are overkill for simple low-poly game assets, and their learning curve shows it. Blockbench is scoped specifically to blocky, low-poly modeling and animation, which makes it dramatically faster to pick up.',
        'strengths': 'Free and open source under GPL-3.0. Purpose-built for low-poly/voxel modeling, built-in animation and rigging, texture painting, exports to common game engine formats.',
        'drawbacks': 'Not a general-purpose 3D tool — organic, high-poly or photorealistic modeling is outside its scope entirely. The web version has fewer features than the desktop app.',
    },
    {
        'title': 'Kroki', 'slug': 'kroki',
        'url': 'https://kroki.io/#try', 'repo': 'https://github.com/yuzutech/kroki',
        'license': 'MIT', 'category': [CROSS_DISCIPLINE_WORKFLOW], 'personas': [PRODUCT_DESIGNER, GRAPHIC_DESIGNER, FREELANCER],
        'summary': 'A unified rendering service for over 20 diagram syntaxes — Mermaid, PlantUML, Graphviz and more — from one API and browser playground.',
        'why': 'Teams that use several diagram-as-code tools end up juggling separate renderers for each syntax. Kroki puts them all behind one interface, so the syntax is the only thing that changes.',
        'strengths': 'Free and open source under MIT. Supports 20+ diagram types through one interface, self-hostable, browser playground for quick one-off diagrams with no setup.',
        'drawbacks': "The browser playground is meant for trying syntax, not a full diagram-authoring UI — serious use benefits from self-hosting the API. Each diagram syntax still has its own learning curve; Kroki doesn't simplify the syntax itself.",
    },
    {
        'title': 'CircuitJS1', 'slug': 'circuitjs1',
        'url': 'https://www.falstad.com/circuit/', 'repo': 'https://github.com/pfalstad/circuitjs1',
        'license': 'GPL-2.0', 'category': [PHYSICAL_PRODUCT_DESIGN], 'personas': [INDUSTRIAL_DESIGNER, MAKER, PRODUCT_DESIGNER],
        'summary': 'A browser-based electronic circuit simulator with live, animated schematics — build a circuit and watch current, voltage and component behavior in real time.',
        'why': 'Testing a circuit idea usually means either building it physically or learning a full CAD/simulation suite. CircuitJS1 lets you sketch a schematic and see it behave immediately, which is exactly the feedback loop early-stage hardware design needs.',
        'strengths': 'Free and open source under GPL-2.0. Real-time animated simulation of current and voltage, large library of example circuits, no install required.',
        'drawbacks': 'Interface and visuals are dated — this has been a stable project for a long time and it looks it. Simulation accuracy is good for teaching and prototyping logic, not a substitute for SPICE-level analysis on production designs.',
    },
    {
        'title': 'Icon Maker', 'slug': 'icon-maker',
        'url': 'https://ray.so/icon', 'repo': 'https://github.com/raycast/ray-so',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER],
        'summary': 'A free browser tool for generating clean app icons from shapes and glyphs, with customizable gradients — from the team behind Raycast.',
        'why': 'Designing an app icon from scratch means wrestling with corner radii, gradients and platform-specific export sizes. This tool handles the fiddly parts and exports something usable immediately.',
        'strengths': 'Free, no account required. Clean gradient and shape presets, quick iteration, straightforward PNG export.',
        'drawbacks': "Limited to a specific 'gradient + glyph' icon style — it won't help with fully custom or illustrative icon design. No layers or advanced editing once you're past the preset system.",
    },
    {
        'title': 'Vecto3d', 'slug': 'vecto3d',
        'url': 'https://vecto3d.app/', 'repo': 'https://github.com/lakshaybhushan/vecto3d',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, PRODUCT_DESIGNER],
        'summary': 'A simple browser tool that extrudes a flat SVG into a 3D model — drop in a logo or icon, get a 3D version out.',
        'why': 'Turning a 2D logo into a 3D render usually means importing it into a full 3D application and setting up extrusion manually. Vecto3d does the specific, common case — flat vector to simple 3D object — in one step.',
        'strengths': 'Free, no account required. Fast SVG-to-3D extrusion, adjustable depth and materials, exports usable 3D file formats.',
        'drawbacks': "Purpose-built for simple extrusion, not general 3D modeling — complex geometry or sculpting isn't what it's for. Results depend heavily on how clean the source SVG's paths are.",
    },
    {
        'title': 'KiCanvas', 'slug': 'kicanvas',
        'url': 'https://kicanvas.org/', 'repo': 'https://github.com/theacodes/kicanvas',
        'license': 'MIT', 'category': [PHYSICAL_PRODUCT_DESIGN], 'personas': [INDUSTRIAL_DESIGNER, MAKER, PRODUCT_DESIGNER],
        'summary': 'An interactive, browser-based viewer for KiCad schematics and PCB board files — drop in a project and pan, zoom and inspect it with no software install.',
        'why': "Sharing a KiCad design with someone who doesn't have KiCad installed usually means exporting static PDFs that lose all interactivity. KiCanvas keeps the schematic and board interactive in a browser tab.",
        'strengths': 'Free and open source under MIT. Interactive pan/zoom on real schematics and PCB layouts, no account or install, easy to embed for sharing a design.',
        'drawbacks': "Viewer only — it doesn't edit KiCad files, so it's for reviewing and sharing a design, not designing one. Limited to KiCad's file formats; doesn't read other ECAD tools' native files.",
    },
    {
        'title': 'Screenshot Studio', 'slug': 'screenshot-studio',
        'url': 'https://www.screenshot-studio.com/', 'repo': 'https://github.com/KartikLabhshetwar/screenshot-studio',
        'license': 'Apache-2.0', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, FREELANCER],
        'summary': 'A free, browser-based screenshot editor — backgrounds, device frames, 3D effects and video export, with no signup and no watermark.',
        'why': 'Turning a plain screenshot into something presentable for a portfolio or App Store listing usually means opening Figma or a paid mockup tool for one image. This does the specific job directly, free.',
        'strengths': 'Free, no account, no watermark. Device frame mockups, background and shadow presets, exports to video as well as static images.',
        'drawbacks': "A small, focused tool rather than a general design app — don't expect the layering or typography control of Figma or Photoshop. Device frame selection is limited to what's built in.",
    },
    {
        'title': 'Klecks', 'slug': 'klecks',
        'url': 'https://kleki.com/', 'repo': 'https://github.com/bitbof/klecks',
        'license': 'MIT', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, STUDENT],
        'summary': 'A modern, feature-rich digital painting app that runs in the browser — brushes, layers and filters with no account or install.',
        'why': 'Most free browser painting tools are thin wrappers around a canvas element. Klecks has genuine brush dynamics and a real layer system, closer to what a desktop painting app offers, without leaving the browser.',
        'strengths': 'Free and open source under MIT. Pressure-sensitive brush engine, proper layers with blend modes, works offline once loaded, no account required.',
        'drawbacks': 'Smaller brush and filter library than a dedicated app like Krita or Procreate. Large, high-resolution canvases can get sluggish since everything runs client-side.',
    },
    {
        'title': 'Glyphr Studio', 'slug': 'glyphr-studio',
        'url': 'https://www.glyphrstudio.com/', 'repo': 'https://github.com/glyphr-studio/Glyphr-Studio-2',
        'license': 'GPL-3.0', 'category': [GRAPHIC_DESIGN], 'personas': [GRAPHIC_DESIGNER, STUDENT],
        'summary': 'A free, browser-based font editor built for hobbyists and typeface design beginners — draw glyphs and export a working font file.',
        'why': 'Font editing software is one of the least accessible corners of design tooling — the established options are expensive, complex, or both. Glyphr Studio is a genuinely approachable starting point for anyone curious about typeface design.',
        'strengths': 'Free, no account required. Visual glyph editor, exports real font files (OTF/TTF), built with beginners specifically in mind rather than professional type foundries.',
        'drawbacks': 'Not built for production type foundry work — advanced hinting, kerning tables and OpenType feature authoring are out of scope. Smaller project with less active development than the major commercial font tools.',
    },
]


def call(method, path, payload=None, timeout="60"):
    args = ["curl", "-s", "-X", method, API + path, "-u", f"{U}:{P}", "--max-time", timeout]
    fn = None
    if payload is not None:
        fd, fn = tempfile.mkstemp(suffix=".json")
        with os.fdopen(fd, "w") as f:
            json.dump(payload, f)
        args += ["-H", "Content-Type: application/json", "--data-binary", "@" + fn]
    r = subprocess.run(args, capture_output=True, text=True, stdin=subprocess.DEVNULL)
    if fn:
        os.unlink(fn)
    try:
        return json.loads(r.stdout)
    except json.JSONDecodeError:
        return {"_raw": r.stdout[:250]}


if __name__ == "__main__":
    made = []
    for t in TOOLS:
        existing = call("GET", f"/tools?slug={t['slug']}&status=publish,draft,private")
        if isinstance(existing, list) and existing:
            print(f"SKIP {t['slug']:20s} already exists id={existing[0]['id']}")
            continue

        res = call("POST", "/tools", {"title": t['title'], "status": "draft", "slug": t['slug']})
        tid = res.get("id")
        if not tid:
            print(f"FAIL create {t['slug']}: {json.dumps(res)[:180]}")
            continue

        upd = call("POST", f"/tools/{tid}", {
            "status": "publish",
            "tool_category": t['category'],
            "tool_persona": t['personas'],
            "meta": {
                "tool_summary": t['summary'],
                "tool_why": t['why'],
                "tool_strengths": t['strengths'],
                "tool_drawbacks": t['drawbacks'],
                "tool_price": "Free",
                "tool_pricing_model": "free",
                "tool_url": t['url'],
                "tool_open_source": True,
                "tool_license": t['license'],
                "tool_repo_url": t['repo'],
                "tool_platforms": t.get('platforms', 'Browser'),
                "tool_no_signup": True,
                "tool_in_house": False,
            },
        })
        ok = upd.get("id") == tid
        print(f"{'OK ' if ok else 'WARN'} {t['slug']:20s} id={tid} -> {t['url']}")
        made.append({'id': tid, **t})
        time.sleep(0.4)

    json.dump(made, open('nosignups_batch_registered.json', 'w'), indent=1)
    print(f"\n{len(made)} tools created.")
