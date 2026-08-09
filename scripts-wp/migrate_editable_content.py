"""One-time migration: move hardcoded FAQ + open-source alternatives arrays
into real tdt_faq / tdt_alt posts, so they become editable from wp-admin.

Run once. Safe to re-run — it checks for existing titles before creating
duplicates.
"""
import os, json, subprocess, tempfile

AUTH = os.environ["TDT_AUTH"]
SITE = "https://thedesigntools.site"
API = f"{SITE}/wp-json/wp/v2"

with open("tool_slug_map.json") as f:
    SLUG_MAP = json.load(f)


def req(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", AUTH]
    fn = None
    if payload is not None:
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
            json.dump(payload, f); fn = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fn}"]
    r = subprocess.run(args, capture_output=True, text=True)
    if fn: os.unlink(fn)
    try:
        return json.loads(r.stdout)
    except json.JSONDecodeError:
        return {"_raw": r.stdout[:300]}


def existing_titles(post_type):
    titles = set()
    for pg in range(1, 5):
        r = req("GET", f"{post_type}?per_page=100&page={pg}&context=edit&status=publish")
        if not isinstance(r, list) or not r:
            break
        titles.update(p["title"]["raw"] for p in r)
    return titles


# ------------------------------------------------------------------- FAQ
FAQS = [
    ("Are all the tools listed here free?",
     "No — tools carry different pricing models: Free, Freemium, Paid or Quote-only. "
     "Every card shows the pricing model as a badge before you click through, "
     "and each tool page states the actual price where the vendor publishes one."),
    ("How are tools selected?",
     "Every tool is reviewed individually and written up with real strengths and "
     "real drawbacks — no tool is added just to inflate the count. Nobody can pay "
     "to be listed; sponsored placements exist but are labelled \"Sponsored\" and kept "
     "visually separate from the editorial directory."),
    ("Can I submit my own tool?",
     "Yes — use the submission form below. Tell us what it does and why it belongs "
     "here. Submissions are reviewed by hand, so getting to the point in the "
     "\"why it deserves a listing\" field genuinely helps."),
    ("How often is the directory updated?",
     "New tools are added on an ongoing basis, and existing entries are "
     "periodically re-checked for dead links, pricing changes and outdated claims."),
]

existing_faq = existing_titles("tdt_faq")
faq_ok = 0
for i, (q, a) in enumerate(FAQS):
    if q in existing_faq:
        print(f"  skip (exists): {q}")
        continue
    r = req("POST", "tdt_faq", {
        "title": q, "status": "publish",
        "meta": {"faq_answer": a, "faq_order": (i + 1) * 10},
    })
    if r.get("id"):
        faq_ok += 1
    else:
        print("  !! FAQ failed:", q, r)
print(f"FAQ migrated: {faq_ok}/{len(FAQS)}\n")


# ------------------------------------------------------- OSS alternatives
# (paid_name, paid_slug_or_empty, [alt_slugs], note)
PAIRS = [
    ("Adobe Photoshop", "adobe-photoshop", ["gimp", "krita"],
     "GIMP covers general photo editing; Krita is stronger for digital painting. Neither matches Photoshop's generative fill or ecosystem."),
    ("Adobe Illustrator", "adobe-illustrator", ["inkscape"],
     "Inkscape handles most vector work well. Its weak point is CMYK print output, where Illustrator is still ahead."),
    ("Adobe InDesign", "adobe-indesign", ["scribus"],
     "Scribus does real press-ready output with CMYK and spot colour. The interface is dated, and there is no .indd import."),
    ("Figma", "figma", ["penpot"],
     "Penpot is the only credible open-source UI design tool, and it is self-hostable. Plugin ecosystem and real-time performance still trail Figma."),
    ("Sketch", "sketch", ["penpot"],
     "Penpot runs in the browser on any OS, which removes Sketch's macOS-only constraint entirely."),
    ("Adobe Lightroom", "", ["darktable", "rawtherapee"],
     "Darktable is the closer workflow match with cataloguing; RawTherapee renders slightly better but has no asset management."),
    ("Adobe After Effects", "adobe-after-effects", ["natron", "blender"],
     "Natron is node-based compositing rather than layer-based. Blender covers motion graphics and 3D. Neither is a drop-in replacement."),
    ("Adobe Premiere Pro", "", ["kdenlive", "shotcut"],
     "Kdenlive is the more capable NLE; Shotcut is easier to learn. Colour grading is basic in both."),
    ("Cinema 4D", "cinema-4d", ["blender"],
     "Blender is genuinely competitive here — used in commercial production, not just as a budget option."),
    ("SolidWorks", "solidworks", ["freecad"],
     "FreeCAD is parametric and capable, but its workflow is less polished and the topological naming problem still bites on complex models."),
    ("AutoCAD", "autocad", ["librecad"],
     "LibreCAD is 2D only and reads DXF, not DWG. Fine for drafting; not a full AutoCAD substitute."),
    ("Miro / FigJam", "miro", ["excalidraw", "draw-io-diagrams-net"],
     "Excalidraw for quick sketching, draw.io for structured diagrams. Both weaker on live multiplayer than Miro."),
    ("Glyphs / FontLab", "glyphs", ["fontforge"],
     "FontForge exports genuine production OpenType files. The interface is the hard part, not the capability."),
    ("Google Analytics", "", ["plausible", "umami", "matomo"],
     "All three are cookieless or self-hostable, which usually removes the consent-banner requirement in the EU."),
    ("Calendly", "calendly", ["cal-com"],
     "Feature parity is close. Self-hosting is the real differentiator if scheduling data matters to you."),
    ("Firebase", "firebase", ["supabase", "appwrite"],
     "Both are self-hostable, so you avoid the lock-in that makes leaving Firebase painful."),
    ("Toon Boom Harmony", "toon-boom", ["opentoonz", "synfig-studio"],
     "OpenToonz has genuine studio pedigree at Ghibli. Both are harder to learn than their price suggests."),
    ("Contentful / Storyblok", "contentful", ["strapi", "payload-cms", "ghost"],
     "Strapi and Payload for structured content APIs; Ghost if publishing is the actual use case."),
    ("Loom", "loom", ["obs-studio"],
     "OBS records at higher quality with no time limits, but has no hosting or sharing layer — that part is on you."),
]

existing_alt = existing_titles("tdt_alt")
alt_ok = alt_fail = 0
for i, (paid_name, paid_slug, alt_slugs, note) in enumerate(PAIRS):
    label = f"{paid_name} → {', '.join(alt_slugs)}"
    if label in existing_alt:
        print(f"  skip (exists): {label}")
        continue

    meta = {
        "alt_paid_name": paid_name,
        "alt_note": note,
        "alt_order": (i + 1) * 10,
    }
    if paid_slug and paid_slug in SLUG_MAP:
        meta["alt_paid_tool"] = SLUG_MAP[paid_slug]

    missing = []
    for j, slug in enumerate(alt_slugs[:3]):
        key = f"alt_option_{j+1}"
        if slug in SLUG_MAP:
            meta[key] = SLUG_MAP[slug]
        else:
            missing.append(slug)
    if missing:
        print(f"  !! missing tool posts for {label}: {missing}")

    r = req("POST", "tdt_alt", {"title": label, "status": "publish", "meta": meta})
    if r.get("id"):
        alt_ok += 1
    else:
        alt_fail += 1
        print("  !! alt pair failed:", label, r)

print(f"\nOSS alternatives migrated: {alt_ok}/{len(PAIRS)} ({alt_fail} failed)")
