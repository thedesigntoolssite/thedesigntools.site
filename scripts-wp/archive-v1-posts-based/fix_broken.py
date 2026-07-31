import os
import json, subprocess, sys, tempfile, os

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
APP_PW = os.environ["WP_APP_PASSWORD"]  # export WP_APP_PASSWORD before running

def api_call(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", f"{USER}:{APP_PW}"]
    fname = None
    if payload is not None:
        with tempfile.NamedTemporaryFile(mode="w", suffix=".json", delete=False) as f:
            json.dump(payload, f)
            fname = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fname}"]
    result = subprocess.run(args, capture_output=True, text=True)
    if fname:
        os.unlink(fname)
    try:
        return json.loads(result.stdout)
    except json.JSONDecodeError:
        print(f"ERROR non-JSON: {result.stdout[:400]}", file=sys.stderr)
        return None

FIXES = {
    76: dict(name="Lumion", price="$2,400 – $4,600/yr", url="https://www.lumion.com",
        desc="Lumion is real-time 3D rendering software built for architects. It turns CAD and BIM models into photorealistic images, videos, and VR walkthroughs, with a large built-in library of vegetation, materials, people, and environments.",
        why="User-friendly real-time rendering for architects. If you want beautiful architectural visualizations without a steep learning curve, Lumion delivers faster than almost anything else."),
    93: dict(name="Adobe Firefly", price="Included with Creative Cloud", url="https://www.adobe.com/products/firefly",
        desc="Adobe Firefly is Adobe's generative AI integrated across Creative Cloud apps. Generate images, remove or expand objects, and create text effects from prompts — trained on licensed content, so output is commercially safe.",
        why="Firefly represents where design tools are heading. Generative AI built directly into Photoshop and Illustrator means you get AI assistance without leaving your existing workflow, and the licensing story is cleaner than most rivals."),
    91: dict(name="Behance", price="Free", url="https://www.behance.net",
        desc="Behance is Adobe's portfolio platform for creatives. Showcase your work, discover projects from designers worldwide, and get featured in curated galleries. Integrates directly with Creative Cloud.",
        why="The go-to portfolio platform for designers. The community is large, curation quality is high, and getting featured drives real visibility for freelancers and studios alike."),
    90: dict(name="Matmatch", price="Free – $99/mo", url="https://matmatch.com",
        desc="Matmatch is an online materials platform for product designers and engineers. Search materials by mechanical, thermal, and electrical properties, compare specifications side by side, and connect directly with suppliers.",
        why="Streamlines material selection for product designers. Comparing material properties and finding qualified suppliers in one place saves significant research time early in a project."),
    77: dict(name="Dropbox", price="Free – $16.58/mo", url="https://www.dropbox.com",
        desc="Dropbox is a cloud file storage and sync service with version history, file requests, and granular sharing controls. Widely used by design teams for handing off large asset files to clients and collaborators.",
        why="Reliable for storing and syncing large design files. If you regularly send heavy assets to clients, Dropbox's sharing and version history integrate cleanly into most creative workflows."),
    61: dict(name="Affinity Publisher", price="$79.99 one-time", url="https://affinity.serif.com/publisher",
        desc="Affinity Publisher is a desktop publishing application for multi-page layouts, long documents, and print production. Its StudioLink feature lets you switch into Affinity Photo and Designer without leaving the document.",
        why="The best InDesign alternative for freelancers and small studios. One-time cost, genuinely professional feature set, and StudioLink makes the Affinity suite feel like one integrated app."),
    59: dict(name="Glyphs", price="$299 – $899 one-time", url="https://glyphsapp.com",
        desc="Glyphs is a Mac-native font design application focused on elegant, efficient workflows. It supports variable fonts, complex scripts, kerning, and scripting via Python.",
        why="For Mac-based type designers, Glyphs offers the most refined font design workflow available. The interface prioritizes speed, and the type design community around it is active and generous."),
    58: dict(name="Fontlab", price="$399 – $799 one-time", url="https://www.fontlab.com",
        desc="Fontlab is professional font creation and editing software used to design, modify, and produce typefaces. It includes advanced glyph editing, variable font support, and comprehensive OpenType feature tooling.",
        why="For type designers creating retail or custom typefaces, Fontlab is the professional standard. If font design is your business rather than a side interest, this is the tool to master."),
    52: dict(name="Affinity Photo", price="$79.99 one-time", url="https://affinity.serif.com/photo",
        desc="Affinity Photo is a professional raster editor with non-destructive live filters, advanced retouching, HDR merging, focus stacking, and full PSD compatibility. Available on Mac, Windows, and iPad.",
        why="The best Photoshop alternative for photographers who want to avoid subscriptions. The one-time cost is hard to beat, and the feature set genuinely rivals Photoshop for most editing workflows."),
    45: dict(name="Axe DevTools", price="Free", url="https://www.deque.com/axe/devtools/",
        desc="Axe DevTools is a browser extension from Deque Systems for testing digital accessibility. It scans pages for WCAG 2.1 violations, produces detailed issue reports, and offers specific remediation guidance for each finding.",
        why="The industry standard for accessibility auditing — free, comprehensive, and trusted by accessibility professionals. Every designer and front-end developer should have it in their browser toolbar."),
}

for post_id, d in FIXES.items():
    content = f"""<!-- wp:paragraph -->
<p><strong>Price:</strong> {d['price']}</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>{d['desc']}</p>
<!-- /wp:paragraph -->

<!-- wp:heading {{"level":3}} -->
<h3>Why We Recommend It</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>{d['why']}</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{d['url']}" target="_blank" rel="noopener nofollow sponsored">Visit {d['name']} &rarr;</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
"""
    resp = api_call("POST", f"posts/{post_id}", {
        "content": content,
        "excerpt": d["why"][:160],
    })
    print(f"{d['name']}:", "OK" if resp and resp.get("id") else resp)
