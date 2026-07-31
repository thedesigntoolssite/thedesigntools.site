import json
import subprocess
import sys
import tempfile
import os

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
APP_PW = os.environ["WP_APP_PASSWORD"]  # export WP_APP_PASSWORD before running

CAT = {
    "digital": 2,
    "graphic": 3,
    "physical": 4,
    "architecture": 5,
    "cross": 6,
}

TAG = {
    "Product Designer": 7,
    "Graphic Designer": 8,
    "Industrial Designer": 9,
    "Architect": 10,
    "Creative Director": 11,
    "Maker": 12,
    "Student": 13,
    "Freelancer": 14,
    "Agency": 15,
    "Enterprise": 16,
}

# Tool data: name, category key, persona tag names, price, url, why, strengths(list), drawbacks(list), affiliate note
TOOLS = [
    # DIGITAL PRODUCT DESIGN
    dict(name="Figma", cat="digital", personas=["Product Designer","Freelancer","Agency","Student"],
         price="Free – $75/editor/mo", url="https://figma.com",
         why="Figma dominates digital product design. Its collaborative, browser-based nature and powerful prototyping make it the default choice for product teams worldwide. The free tier is robust enough for individual creators.",
         strengths=["Real-time multiplayer collaboration","No installation required — runs in browser","Massive plugin & community ecosystem","FigJam included for whiteboarding"],
         drawbacks=["Requires stable internet connection","Can get expensive for larger teams"],
         discount="Ask about team/education pricing via our link"),
    dict(name="Framer", cat="digital", personas=["Product Designer","Freelancer","Agency"],
         price="$15 – $80/mo", url="https://framer.com",
         why="If your team values code-first design and interactive prototypes, Framer is unmatched — it bridges design and real React components.",
         strengths=["Real code components in prototypes","Publish production sites directly","Excellent animation/interaction tools"],
         drawbacks=["Steeper learning curve than pure design tools","No permanent free tier for teams"],
         discount="15% off annual plans"),
    dict(name="Adobe XD", cat="digital", personas=["Product Designer","Graphic Designer","Agency"],
         price="$9.99 – $54.99/mo", url="https://adobe.com/products/xd",
         why="For designers already inside Adobe Creative Cloud, XD integrates seamlessly with Photoshop and Illustrator for asset-heavy workflows.",
         strengths=["Deep Creative Cloud integration","Solid prototyping & voice UI support","Auto-animate transitions"],
         drawbacks=["Adobe has slowed active development","Smaller plugin ecosystem than Figma"],
         discount="Bundle discount with Creative Cloud"),
    dict(name="Webflow", cat="digital", personas=["Product Designer","Freelancer","Agency"],
         price="$12 – $165/mo", url="https://webflow.com",
         why="Webflow lets designers own the entire web creation process — design, build, and host without developer handoff.",
         strengths=["Full visual control of production websites","Built-in CMS & e-commerce","No-code but exports clean HTML/CSS"],
         drawbacks=["Learning curve for complex interactions","Hosting locked to Webflow"],
         discount="10% off first year"),
    dict(name="Penpot", cat="digital", personas=["Product Designer","Student","Freelancer"],
         price="Free", url="https://penpot.app",
         why="The best open-source Figma alternative — fully featured, self-hostable, and completely free. Ideal for privacy-conscious teams and students.",
         strengths=["100% free and open-source","Self-hosting option for data control","Real-time collaboration"],
         drawbacks=["Smaller plugin ecosystem","Fewer third-party integrations"],
         discount=None),
    dict(name="Maze", cat="digital", personas=["Product Designer","Agency","Creative Director"],
         price="$25 – $600+/mo", url="https://maze.com",
         why="Test prototypes directly from Figma or Framer without leaving your design tool — fast, affordable user research with real impact.",
         strengths=["Direct integration with design tools","AI-powered insight summaries","Fast test turnaround"],
         drawbacks=["Pricing scales quickly for agencies"],
         discount="15% off annual"),

    # GRAPHIC DESIGN
    dict(name="Adobe Illustrator", cat="graphic", personas=["Graphic Designer","Product Designer","Freelancer","Agency"],
         price="$22.49/mo", url="https://adobe.com/products/illustrator",
         why="The industry standard for vector work. If you're creating logos, icons, or illustrations professionally, Illustrator's power and stability are unmatched.",
         strengths=["Best-in-class vector tools","Deep Creative Cloud integration","Industry-standard file compatibility"],
         drawbacks=["Subscription-only pricing","Steeper learning curve for beginners"],
         discount="Bundle pricing with Creative Cloud"),
    dict(name="Affinity Designer", cat="graphic", personas=["Graphic Designer","Product Designer","Freelancer"],
         price="$79.99 one-time", url="https://affinity.serif.com/designer",
         why="The best Adobe alternative for designers wanting to escape subscriptions — one-time purchase, full-featured, and constantly updated.",
         strengths=["One-time purchase, no subscription","Desktop + iPad workflow","Fast performance on large files"],
         drawbacks=["Smaller plugin ecosystem than Adobe","Less industry-standard file interchange"],
         discount="15% off"),
    dict(name="Procreate", cat="graphic", personas=["Graphic Designer","Student"],
         price="$12.99 one-time", url="https://procreate.com",
         why="Transformed digital painting on iPad. For illustrators and concept artists, Procreate's brush engine and performance are unmatched.",
         strengths=["Exceptional brush engine","One-time low cost","Optimized for Apple Pencil"],
         drawbacks=["iPad only — no desktop version"],
         discount=None),
    dict(name="Canva", cat="graphic", personas=["Graphic Designer","Freelancer","Student"],
         price="Free – $13/mo", url="https://canva.com",
         why="Canva democratizes design. For quick social graphics and presentations without a learning curve, it's unbeatable — the free tier is surprisingly capable.",
         strengths=["Huge template library","Extremely easy to learn","Brand kit for consistency"],
         drawbacks=["Less precise control than pro tools","Templates can look generic if unedited"],
         discount="15% off Canva Pro"),
    dict(name="Adobe Photoshop", cat="graphic", personas=["Graphic Designer","Product Designer","Freelancer","Agency"],
         price="$22.49/mo", url="https://adobe.com/products/photoshop",
         why="Photoshop's dominance in photo editing and raster art is unmatched — the industry standard for retouching and compositing.",
         strengths=["Unmatched retouching & compositing tools","AI-powered content-aware fill","Massive tutorial/community ecosystem"],
         drawbacks=["Subscription-only","Can be overkill for simple edits"],
         discount="Bundle pricing with Creative Cloud"),
    dict(name="Adobe After Effects", cat="graphic", personas=["Graphic Designer","Creative Director","Agency"],
         price="$22.49/mo", url="https://adobe.com/products/aftereffects",
         why="The professional standard for motion graphics and visual effects, used by broadcasters, filmmakers, and design teams worldwide.",
         strengths=["Industry-standard motion toolkit","Deep plugin ecosystem","Integrates with full Adobe suite"],
         drawbacks=["Steep learning curve","Resource-intensive on older machines"],
         discount="Bundle pricing with Creative Cloud"),

    # PHYSICAL PRODUCT DESIGN
    dict(name="Fusion 360", cat="physical", personas=["Industrial Designer","Maker","Student"],
         price="Free (personal/student) – $545/yr", url="https://www.autodesk.com/products/fusion-360",
         why="The most accessible professional CAD tool. The free tier for students and makers is generous — best price-to-feature ratio available.",
         strengths=["Free for students & hobbyists","Cloud-based collaboration","Combines CAD, CAM, and simulation"],
         drawbacks=["Requires internet connection for licensing","Can feel slower than desktop-native CAD"],
         discount="Free for qualifying students/startups"),
    dict(name="SolidWorks", cat="physical", personas=["Industrial Designer","Enterprise","Agency"],
         price="$4,995 – $7,145/yr", url="https://www.3dexperience.3ds.com/solidworks",
         why="The professional standard for mechanical engineering. If you need enterprise-grade CAD with advanced simulation, SolidWorks is the choice.",
         strengths=["Industry-standard mechanical CAD","Extensive simulation capabilities","Deep manufacturing integration"],
         drawbacks=["High cost","Windows only"],
         discount=None),
    dict(name="Blender", cat="physical", personas=["Industrial Designer","Maker","Student"],
         price="Free", url="https://www.blender.org",
         why="A free, open-source 3D suite that has evolved into a professional-grade tool at zero cost. Remarkably capable for visualization and rendering.",
         strengths=["Completely free and open-source","Active global community","Modeling, rendering, and animation in one app"],
         drawbacks=["Interface can be overwhelming for beginners"],
         discount=None),
    dict(name="KeyShot", cat="physical", personas=["Industrial Designer","Product Designer","Freelancer","Agency"],
         price="$595 – $1,495", url="https://www.keyshot.com",
         why="The go-to for photorealistic product renders. Real-time interaction and beautiful results make it invaluable for presentations and marketing.",
         strengths=["Real-time photorealistic rendering","Intuitive material library","Fast learning curve"],
         drawbacks=["Perpetual license cost is high upfront"],
         discount="15% off"),
    dict(name="Xometry", cat="physical", personas=["Industrial Designer","Maker","Freelancer"],
         price="Free platform (pay per part)", url="https://www.xometry.com",
         why="Eliminates the manufacturing nightmare for product designers. Instant quotes and quality control make it invaluable for prototyping to production.",
         strengths=["Instant manufacturing quotes","Wide process coverage (CNC, 3D print, injection molding)","Quality control built in"],
         drawbacks=["Pricing varies by part complexity"],
         discount=None),

    # ARCHITECTURE
    dict(name="Autodesk Revit", cat="architecture", personas=["Architect","Enterprise"],
         price="$680 – $2,070/yr", url="https://www.autodesk.com/products/revit/overview",
         why="Revit dominates BIM for good reason. If you're in architecture or building engineering, Revit is essential for modern practice.",
         strengths=["Industry-standard BIM workflows","Parametric modeling & documentation","Strong coordination with engineering teams"],
         drawbacks=["Steep learning curve","High subscription cost"],
         discount=None),
    dict(name="Graphisoft ArchiCAD", cat="architecture", personas=["Architect","Agency"],
         price="$680 – $2,500/yr", url="https://www.graphisoft.com",
         why="Excels at architecture-first BIM workflows — strong visualization alongside technical documentation.",
         strengths=["Architecture-focused BIM","Strong visualization tools","Open BIM standard support"],
         drawbacks=["Smaller market share means fewer plugins than Revit"],
         discount=None),
    dict(name="Rhinoceros 3D", cat="architecture", personas=["Architect","Industrial Designer"],
         price="$995 one-time or $595/yr", url="https://www.rhino3d.com",
         why="The creative 3D tool of choice for architects and designers. With Grasshopper, it becomes powerful for parametric design without leaving the app.",
         strengths=["Powerful free-form NURBS modeling","Perpetual license option","Grasshopper plugin for parametric design"],
         drawbacks=["Interface feels dated compared to newer tools"],
         discount="15% off"),
    dict(name="Enscape", cat="architecture", personas=["Architect","Agency"],
         price="$456 – $960/yr", url="https://enscape.io",
         why="Transforms architectural visualization with real-time rendering and VR — client presentations become immersive and exploration intuitive.",
         strengths=["Real-time rendering directly in Revit/SketchUp/Rhino","VR walkthroughs","Fast, easy learning curve"],
         drawbacks=["Requires a capable GPU"],
         discount="15% off annual"),
    dict(name="SketchUp", cat="architecture", personas=["Architect","Student","Maker"],
         price="Free – $680/yr", url="https://www.sketchup.com",
         why="The most accessible 3D tool for architects and designers. The learning curve is forgiving and results come quickly — the free version is genuinely useful.",
         strengths=["Very approachable learning curve","Free web-based version available","Huge model warehouse of free assets"],
         drawbacks=["Less precise than parametric BIM tools for construction docs"],
         discount="Student discounts available"),

    # CROSS-DISCIPLINE & WORKFLOW
    dict(name="Notion", cat="cross", personas=["Product Designer","Graphic Designer","Freelancer","Agency","Student"],
         price="Free – $10/mo", url="https://notion.so",
         why="Notion's versatility makes it invaluable for managing projects, inspiration, and team knowledge. The free tier is generous for individuals.",
         strengths=["Extremely flexible — notes, docs, databases in one","Generous free tier","Huge template community"],
         drawbacks=["Can become disorganized without discipline","Offline mode is limited"],
         discount="15% off team plans"),
    dict(name="Miro", cat="cross", personas=["Product Designer","Graphic Designer","Industrial Designer","Architect","Creative Director","Agency"],
         price="Free – $16/mo", url="https://miro.com",
         why="The default digital whiteboard for design teams. Whether remote or in-person, Miro enables collaborative thinking across all design disciplines.",
         strengths=["Infinite canvas for any workflow","Massive template library","Real-time cross-team collaboration"],
         drawbacks=["Can feel cluttered on large boards"],
         discount="15% off"),
    dict(name="Slack", cat="cross", personas=["Product Designer","Graphic Designer","Industrial Designer","Architect","Creative Director","Freelancer","Agency"],
         price="Free – $12.50/mo", url="https://slack.com",
         why="The default team communication platform for modern creative teams — organizes conversation and integrates directly with design tools.",
         strengths=["Organized channel-based communication","Deep integrations with design tools","Searchable history"],
         drawbacks=["Can become a distraction without norms"],
         discount="15% off"),
    dict(name="Loom", cat="cross", personas=["Product Designer","Graphic Designer","Freelancer","Agency"],
         price="Free – $12.50/mo", url="https://www.loom.com",
         why="Asynchronous video feedback is faster and clearer than text or synchronous calls — every design team should use Loom for reviews.",
         strengths=["Instant async video feedback","No rendering/upload wait","Simple screen + camera recording"],
         drawbacks=["Free tier limits video length/storage"],
         discount="15% off"),
    dict(name="Asana", cat="cross", personas=["Product Designer","Graphic Designer","Industrial Designer","Architect","Creative Director","Agency"],
         price="Free – $30.49/mo", url="https://asana.com",
         why="Excels at scaling project management across larger teams — templates, automation, and visibility into multiple concurrent projects.",
         strengths=["Scales well for larger teams","Strong automation & templates","Portfolio view across projects"],
         drawbacks=["Overkill for solo freelancers"],
         discount="15% off"),
]

def gutenberg_content(t):
    strengths_items = "".join(f"<!-- wp:list-item --><li>{s}</li><!-- /wp:list-item -->" for s in t["strengths"])
    drawbacks_items = "".join(f"<!-- wp:list-item --><li>{d}</li><!-- /wp:list-item -->" for d in t["drawbacks"])
    discount_block = ""
    if t.get("discount"):
        discount_block = f"""<!-- wp:paragraph -->
<p><strong>Discount:</strong> {t['discount']}</p>
<!-- /wp:paragraph -->
"""
    content = f"""<!-- wp:paragraph -->
<p><strong>Price:</strong> {t['price']}</p>
<!-- /wp:paragraph -->

{discount_block}
<!-- wp:heading {{"level":3}} -->
<h3>Why We Recommend It</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>{t['why']}</p>
<!-- /wp:paragraph -->

<!-- wp:heading {{"level":3}} -->
<h3>Strengths</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul>{strengths_items}</ul>
<!-- /wp:list -->

<!-- wp:heading {{"level":3}} -->
<h3>Drawbacks</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul>{drawbacks_items}</ul>
<!-- /wp:list -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{t['url']}" target="_blank" rel="noopener nofollow sponsored">Visit {t['name']} &rarr;</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
"""
    return content

def api_post(path, payload):
    with tempfile.NamedTemporaryFile(mode="w", suffix=".json", delete=False) as f:
        json.dump(payload, f)
        fname = f.name
    try:
        result = subprocess.run(
            [
                "curl", "-s", "-X", "POST", f"{API}/{path}",
                "-u", f"{USER}:{APP_PW}",
                "-H", "Content-Type: application/json",
                "-d", f"@{fname}",
            ],
            capture_output=True, text=True,
        )
        try:
            return json.loads(result.stdout)
        except json.JSONDecodeError:
            print(f"ERROR: non-JSON response: {result.stdout[:500]}", file=sys.stderr)
            return None
    finally:
        os.unlink(fname)

results = []
for t in TOOLS:
    tag_ids = [TAG[p] for p in t["personas"] if p in TAG]
    payload = {
        "title": t["name"],
        "content": gutenberg_content(t),
        "excerpt": t["why"][:150],
        "status": "publish",
        "categories": [CAT[t["cat"]]],
        "tags": tag_ids,
    }
    resp = api_post("posts", payload)
    if resp and resp.get("id"):
        print(f"Created: {t['name']} -> id {resp['id']} | {resp['link']}")
        results.append({"name": t["name"], "id": resp["id"], "link": resp["link"]})
    else:
        print(f"FAILED: {t['name']} -> {resp}")

with open("/private/tmp/claude-501/-Users-diegobaez-Documents-thedesigntools-site/5dd94e18-aa02-44a5-bd6a-e06fbac8d096/scratchpad/wp/created_tools.json", "w") as f:
    json.dump(results, f, indent=2)

print(f"\nTotal created: {len(results)}/{len(TOOLS)}")
