"""Build the /X-alternatives/ cluster plus its /alternatives/ hub.

Why this shape: "figma alternatives" is a query where a curated directory can
genuinely outrank the vendor, unlike "figma" itself. The tool pages average 242
words and compete with figma.com; these pages compete with listicles, which is
a fight this directory can win because it has 473 hand-reviewed entries and an
editorial rule that every listing states its drawbacks.

Every tool referenced below is verified present in the live directory, with its
real URL and pricing model pulled from the browse endpoint. Nothing is invented.
"""
import sys, json

sys.argv = ['publish.py', 'none']
exec(open('publish.py').read().split("action = sys.argv[1]")[0])

T = {x['name'].lower(): x for x in json.load(open('tools.json'))}


def link(name):
    """Internal link to a tool page, by display name. Fails loudly if absent."""
    x = T[name.lower()]
    return f'<a href="{x["url"].replace("https://thedesigntools.site", "")}">{x["name"]}</a>'


def price(name):
    m = T[name.lower()]['model'].lower()
    return {
        'free': 'Free', 'freemium': 'Free tier + paid',
        'subscription': 'Subscription', 'one-time': 'One-time purchase',
        'quote': 'Quote only', 'paid': 'Paid',
    }.get(m, m.title())


# Each entry: (display name, one-line role, the honest drawback)
PAGES = [
    {
        "slug": "figma-alternatives",
        "title": "Figma Alternatives",
        "h1": "Figma Alternatives That Are Actually Worth Switching To",
        "seo_title": "7 Figma Alternatives Worth Switching To",
        "kw": "figma alternatives",
        "desc": "Real Figma alternatives with their drawbacks stated: Penpot, Sketch, "
                "Framer and more. Free and paid, hand-reviewed, no filler.",
        "intro": [
            "People look for a Figma alternative for three reasons, and they lead to "
            "different answers. Some want to stop paying per editor. Some want their "
            "files on their own infrastructure. Some just want a tool that does not "
            "need a browser tab and a login to open a file.",
            "Below are the options that genuinely replace some part of what Figma does, "
            "each with the part it does badly. If a tool is not a real substitute for "
            "your particular reason, it is better to know that now than three weeks in.",
        ],
        "alts": [
            ("Penpot", "The closest thing to a like-for-like open source replacement. Web-based, "
                       "SVG-native, and you can self-host it, which is the whole point for teams "
                       "with data-residency rules.",
                       "The plugin ecosystem is a fraction of Figma's, and very large files feel "
                       "heavier. If your workflow depends on a specific Figma plugin, check it "
                       "exists here before you commit."),
            ("Sketch", "The original UI design tool, still excellent, and its one-off licence model "
                       "is friendlier than per-editor subscription for small stable teams.",
                       "macOS only. Not 'macOS first' — macOS only. If anyone on your team is on "
                       "Windows or Linux this is a non-starter, and no amount of process fixes it."),
            ("Framer", "Design and publish in one place. If your design work ends as a live "
                       "marketing site, this removes an entire handoff step.",
                       "It is closer to a site builder than a pure design tool. For app UI work, "
                       "component libraries and dense product design, it is the wrong shape, and "
                       "costs climb as you add pages and traffic."),
            ("Adobe XD", "Still installed in a lot of studios, and still opens legacy .xd files "
                         "you may need to read.",
                         "Adobe stopped active development. Choosing it for new work in 2026 means "
                         "adopting a tool with no roadmap. Use it to open old files, not to start "
                         "new ones."),
            ("Origami Studio", "Free, and much stronger than Figma at real interaction and motion "
                               "prototyping with actual logic rather than linked frames.",
                               "It is a prototyping tool, not a design tool. You will still need "
                               "something else to do the static design work, so it adds a tool "
                               "rather than replacing one."),
            ("Protopie", "High-fidelity prototyping with sensors, variables and conditional logic — "
                         "the things click-through prototypes cannot express.",
                         "Same caveat as Origami: it complements a design tool rather than "
                         "replacing one, and the paid tiers are not cheap."),
        ],
        "verdict": [
            ("Want to stop paying per editor", "Penpot", "free and open source, self-hostable"),
            ("All-Mac team, dislike subscriptions", "Sketch", "one-off licence, mature and stable"),
            ("Design work ends as a website", "Framer", "design and publish without handoff"),
            ("Need real interaction logic", "Protopie", "conditional logic and device sensors"),
        ],
        "faqs": [
            ("Is there a free Figma alternative?",
             "Penpot is free and open source with no editor limit, and you can self-host it. "
             "Figma's own free tier also still exists, but it caps the number of editable files, "
             "which is what usually pushes teams to look elsewhere."),
            ("Can Penpot open Figma files?",
             "Penpot can import Figma files, but complex files with heavy plugin use, advanced "
             "auto-layout or custom components rarely come across perfectly. Treat any import as "
             "a starting point that needs checking, not a one-click migration."),
            ("Is Sketch still worth using in 2026?",
             "For an all-Mac team that prefers a one-off licence to a per-editor subscription, yes. "
             "It remains a mature, fast, focused tool. The moment one person needs Windows, it stops "
             "being an option."),
        ],
    },
    {
        "slug": "photoshop-alternatives",
        "title": "Photoshop Alternatives",
        "h1": "Photoshop Alternatives, With the Catches Spelled Out",
        "seo_title": "6 Photoshop Alternatives, Free and Paid",
        "kw": "photoshop alternatives",
        "desc": "Free and one-time-purchase Photoshop alternatives, each with its real "
                "limitation listed. GIMP, Affinity, Photopea, Krita and more.",
        "intro": [
            "Most people searching for a Photoshop alternative are not trying to find something "
            "identical. They are trying to stop paying a monthly fee for a tool they use "
            "occasionally, or they need one specific thing Photoshop does and nothing else.",
            "That distinction matters, because the honest answer depends on which of the two you "
            "are. A retoucher and someone making social graphics need completely different tools.",
        ],
        "alts": [
            ("Affinity", "The strongest like-for-like replacement, and a one-time purchase rather "
                         "than a subscription. Professional retouching, RAW handling and print "
                         "output are all genuinely there.",
                         "The plugin and tutorial ecosystem is far smaller, so niche workflows "
                         "sometimes have no equivalent. It also has no real cloud collaboration."),
            ("GIMP", "Free, open source, and far more capable than its reputation suggests. For "
                     "compositing, masking and general raster work it does the job.",
                     "The interface follows its own logic rather than Photoshop's, so the first "
                     "week is genuinely frustrating if you have muscle memory. Historically weaker "
                     "on CMYK and high-bit-depth print work."),
            ("Photopea", "Runs in a browser, opens PSD files with layers intact, and needs no "
                         "installation. For opening a file someone sent you, it is unbeatable.",
                         "The free version is ad-supported, it is largely one developer's project, "
                         "and browser memory limits bite on very large documents. Fine as a utility, "
                         "risky as the centre of a professional workflow."),
            ("Krita", "Excellent for digital painting and illustration, with brush engines that beat "
                      "Photoshop's for that specific job. Free and open source.",
                      "It is a painting application, not a photo editor. Retouching, colour "
                      "correction and print prep are not what it is built for."),
            ("Canva", "For social graphics, presentations and quick marketing assets, it is faster "
                      "than Photoshop and always was.",
                      "It is not a pixel editor. No serious retouching, no fine masking, and your "
                      "work lives inside their platform."),
            ("DaVinci Resolve", "Worth knowing if your raster work is really frame grabs and colour "
                                "work — its colour tooling is best in class and the free tier is real.",
                                "It is a video application. Listing it as a Photoshop replacement only "
                                "makes sense for colour-critical still work pulled from footage."),
        ],
        "verdict": [
            ("Want a true replacement, hate subscriptions", "Affinity", "one-time purchase, professional depth"),
            ("Zero budget", "GIMP", "free and genuinely capable once learned"),
            ("Just need to open a PSD", "Photopea", "browser-based, no install"),
            ("Illustration and painting", "Krita", "better brushes than Photoshop for this job"),
        ],
        "faqs": [
            ("What is the best free Photoshop alternative?",
             "GIMP for general raster editing, Krita if the work is painting and illustration, and "
             "Photopea if you mainly need to open and lightly edit PSD files without installing "
             "anything."),
            ("Can these open PSD files?",
             "Photopea handles PSD with layers best. GIMP and Affinity both open PSDs, but layer "
             "effects, smart objects and adjustment layers do not always survive intact. Always keep "
             "the original."),
            ("Is Affinity a one-time purchase?",
             "Affinity has historically been sold as a one-off licence rather than a subscription, "
             "which is its main draw over Creative Cloud. Check the current terms on their site "
             "before buying, as ownership of the product has changed hands."),
        ],
    },
    {
        "slug": "solidworks-alternatives",
        "title": "SolidWorks Alternatives",
        "h1": "SolidWorks Alternatives for Mechanical and Product Design",
        "seo_title": "SolidWorks Alternatives for Engineers",
        "kw": "solidworks alternatives",
        "desc": "Parametric CAD alternatives to SolidWorks, with licensing traps stated "
                "up front. FreeCAD, Onshape, Fusion 360 and Rhino compared honestly.",
        "intro": [
            "SolidWorks alternatives are a harder question than design-tool alternatives, because "
            "switching parametric CAD means your feature history, your assemblies and often your "
            "supplier's expectations all move with you.",
            "The section that matters most here is not features — it is licensing. Two of the most "
            "recommended free options have restrictions that make them unusable for commercial work, "
            "and almost nobody mentions them up front. We do, below.",
        ],
        "alts": [
            ("Onshape", "Full cloud parametric CAD with genuine assembly handling and version "
                        "control that works like software version control. Nothing to install.",
                        "The free plan makes every document public. Not private-with-a-link — public "
                        "and searchable by anyone. For hobby work that is fine; for anything with a "
                        "client, an NDA or a patent, the free tier is disqualifying."),
            ("Fusion 360", "The most common commercial step down from SolidWorks, with CAD, CAM and "
                           "simulation in one package at a much lower price.",
                           "The free personal licence restricts you to a limited number of active "
                           "documents and removes features like generative design and most CAM "
                           "post-processors. It is also strictly non-commercial, which people "
                           "routinely discover too late."),
            ("FreeCAD", "Genuinely free, open source, fully parametric, and it runs offline on your "
                        "own machine with no licence server and no cloud.",
                        "The learning curve is steep and the interface is less forgiving. It has a "
                        "long-standing topological naming issue where edits early in a model can "
                        "break later features. Improving, but budget real learning time."),
            ("Rhinoceros 3D", "Unmatched for complex freeform surfacing, and a one-time purchase "
                              "rather than a subscription. With Grasshopper it does parametric work "
                              "that history-based CAD cannot.",
                              "It is a surface modeller, not a history-based parametric CAD package. "
                              "For tolerance-driven mechanical parts and large assemblies it is the "
                              "wrong tool, however good the surfaces look."),
            ("Solid Edge", "A direct Siemens competitor to SolidWorks with a genuinely free community "
                           "edition for makers and hobbyists.",
                           "The community edition is non-commercial, and the paid tiers put you back "
                           "in the same price bracket you were trying to leave."),
            ("Shapr3D", "Fast direct modelling, excellent on iPad with a pencil, and pleasant for "
                        "early concept work.",
                        "Direct modelling rather than full history-based parametric. Good for "
                        "concepting, limited for engineering documentation and complex assemblies."),
        ],
        "verdict": [
            ("Hobby or learning, no confidentiality", "Onshape", "full cloud CAD, free if public is acceptable"),
            ("Need offline, private and free", "FreeCAD", "no licence restrictions of any kind"),
            ("Commercial work on a smaller budget", "Fusion 360", "paid tier, much cheaper than SolidWorks"),
            ("Freeform surfacing", "Rhinoceros 3D", "one-time purchase, best-in-class surfaces"),
        ],
        "faqs": [
            ("Is there a genuinely free SolidWorks alternative for commercial work?",
             "FreeCAD. It is open source with no commercial restriction at all. Onshape's free plan "
             "makes documents public and Fusion 360's free personal licence forbids commercial use, "
             "so neither qualifies despite being widely recommended."),
            ("Can these open SolidWorks files?",
             "Most import neutral formats such as STEP and IGES reliably. Native .sldprt and .sldasm "
             "support is inconsistent, and feature history almost never survives a conversion. Plan "
             "to keep SolidWorks access for legacy files or to re-model critical parts."),
            ("Is FreeCAD good enough for professional work?",
             "For many parts and small assemblies, yes, and the price and licence freedom are hard to "
             "argue with. For large assemblies, tight drawing standards and supplier round-tripping, "
             "it still asks more of you than the commercial packages do."),
        ],
    },
    {
        "slug": "autocad-alternatives",
        "title": "AutoCAD Alternatives",
        "h1": "AutoCAD Alternatives for Drafting and Design",
        "seo_title": "AutoCAD Alternatives, Free and Paid",
        "kw": "autocad alternatives",
        "desc": "AutoCAD alternatives for 2D drafting and 3D work, with the DWG "
                "compatibility caveats stated. LibreCAD, FreeCAD, Rhino and more.",
        "intro": [
            "The honest first question is whether you need 2D drafting or 3D modelling, because "
            "AutoCAD is used for both and the alternatives split cleanly along that line.",
            "The second question is DWG. If you exchange drawings with people who use AutoCAD, "
            "compatibility matters more than features, and this is where most alternatives quietly "
            "fall down.",
        ],
        "alts": [
            ("LibreCAD", "Free, open source, lightweight, and focused purely on 2D drafting. If you "
                         "are drawing plans and details, it does that and nothing else.",
                         "2D only, and the interface shows its age. DWG support goes through "
                         "conversion, so round-tripping complex drawings with an AutoCAD user is not "
                         "reliable."),
            ("FreeCAD", "Free and open source with a proper drafting workbench alongside full 3D "
                        "parametric modelling, so it covers both halves of what AutoCAD does.",
                        "The drafting workbench is less mature than its 3D modelling, and the "
                        "learning curve is steep if you arrive with AutoCAD muscle memory."),
            ("Onshape", "Browser-based parametric modelling with real version control, and nothing "
                        "to install or licence-manage.",
                        "Documents on the free plan are public. It is also 3D-first, so if your work "
                        "is genuinely 2D drafting it is an awkward fit."),
            ("Rhinoceros 3D", "A one-time purchase that handles both precise 2D drawing and complex "
                              "3D surfacing, widely used in architecture alongside AutoCAD.",
                              "Not parametric in the history-based sense, and the upfront cost is "
                              "significant even though it works out cheaper than a subscription "
                              "within a couple of years."),
            ("Blender", "Free, and increasingly used for architectural visualisation where the "
                        "output is an image rather than a drawing.",
                        "Mesh modelling, not CAD. It has no concept of engineering tolerances or "
                        "dimensioned drawings, so it complements AutoCAD rather than replacing it."),
        ],
        "verdict": [
            ("Pure 2D drafting, zero budget", "LibreCAD", "focused, light, genuinely free"),
            ("2D and 3D, free, offline", "FreeCAD", "covers both, at the cost of a learning curve"),
            ("Architecture and surfacing", "Rhinoceros 3D", "one-time purchase, industry-accepted"),
            ("Visualisation and rendering", "Blender", "free, excellent output, not a drafting tool"),
        ],
        "faqs": [
            ("Can any free AutoCAD alternative open DWG files?",
             "Several read DWG through conversion libraries, but fidelity varies and complex drawings "
             "with custom objects, dynamic blocks or xrefs often lose information. If you must "
             "exchange DWG with AutoCAD users regularly, test with your real drawings before "
             "switching."),
            ("Is there a free version of AutoCAD?",
             "Autodesk offers free educational licences for students and educators, which are strictly "
             "non-commercial. There is no free commercial tier."),
            ("What is the best AutoCAD alternative for 3D?",
             "FreeCAD if it must be free and offline, Onshape if cloud collaboration matters and your "
             "work can be public or you can pay, and Rhinoceros 3D if the work involves complex "
             "curved surfaces."),
        ],
    },
    {
        "slug": "illustrator-alternatives",
        "title": "Illustrator Alternatives",
        "h1": "Adobe Illustrator Alternatives for Vector Work",
        "seo_title": "Illustrator Alternatives for Vector Design",
        "kw": "illustrator alternatives",
        "desc": "Vector design alternatives to Adobe Illustrator, with print and CMYK "
                "caveats stated. Inkscape, Affinity, Figma and more, hand-reviewed.",
        "intro": [
            "Vector work splits into two jobs that people treat as one: artwork you will print, and "
            "artwork that will live on a screen. Illustrator does both. Most alternatives do one "
            "well and the other poorly.",
            "Get that distinction right and the choice below is straightforward.",
        ],
        "alts": [
            ("Affinity", "The closest full replacement, sold as a one-time purchase, with proper "
                         "CMYK, spot colours and print output — the things screen-first tools skip.",
                         "Smaller ecosystem of plugins, scripts and tutorials, so unusual production "
                         "workflows sometimes have no direct equivalent."),
            ("Inkscape", "Free, open source, SVG-native, and genuinely powerful for illustration, "
                         "icon work and anything destined for the web.",
                         "Performance degrades on very complex artwork, the interface feels dated, "
                         "and print colour management is weaker than Illustrator's. Fine for screen "
                         "work, riskier for commercial print."),
            ("Figma", "Excellent vector editing for UI and icon work, with collaboration Illustrator "
                      "has never matched.",
                      "It is a screen-design tool. No CMYK, no spot colours, no print output. Using "
                      "it for anything going to a printer will end badly."),
            ("Vectornator (Linearity Curve)", "Fast, modern, free tier, and strong on iPad — a good "
                                              "fit for illustration on the move.",
                                              "Apple platforms only, and the free tier pushes hard "
                                              "toward the paid one. Print production features are "
                                              "limited."),
            ("Canva", "Fine for simple vector shapes inside marketing layouts, and far quicker for "
                      "non-designers.",
                      "Not a real vector editor. No path-level precision, and your artwork stays "
                      "inside their platform."),
        ],
        "verdict": [
            ("Print work, no subscription", "Affinity", "real CMYK and one-time purchase"),
            ("Zero budget, screen output", "Inkscape", "free, SVG-native, capable"),
            ("Icons and UI vectors", "Figma", "best-in-class collaboration, screen only"),
            ("Illustration on iPad", "Vectornator (Linearity Curve)", "fast, modern, Apple-only"),
        ],
        "faqs": [
            ("What is the best free Illustrator alternative?",
             "Inkscape, comfortably, provided the output is for screen. It is a mature SVG-native "
             "editor. For commercial print work its colour management is the weak point."),
            ("Can I open .ai files in these?",
             "Inkscape and Affinity can open many .ai files, since the format is PDF-based, but "
             "editability varies and effects, gradients and text can shift. Keep the original and "
             "check the output before sending anything to print."),
            ("Is Figma a good Illustrator replacement?",
             "For icons, UI vectors and anything screen-based, yes. For print, no — it has no CMYK "
             "or spot colour support at all, which rules out most commercial print jobs."),
        ],
    },
]


def render(p):
    h = [f'<h1>{p["h1"]}</h1>']
    for para in p["intro"]:
        h.append(f"<p>{para}</p>")

    h.append("<h2>The alternatives, and where each one falls short</h2>")
    for name, role, flaw in p["alts"]:
        h.append(f"<h3>{link(name)} — {price(name)}</h3>")
        h.append(f"<p>{role}</p>")
        h.append(f"<p><strong>Where it falls short:</strong> {flaw}</p>")

    h.append("<h2>At a glance</h2>")
    h.append('<div style="overflow-x:auto"><table><thead><tr>'
             "<th>Tool</th><th>Pricing</th><th>The catch</th>"
             "</tr></thead><tbody>")
    for name, _role, flaw in p["alts"]:
        short = flaw.split(".")[0] + "."
        h.append(f"<tr><td>{link(name)}</td><td>{price(name)}</td><td>{short}</td></tr>")
    h.append("</tbody></table></div>")

    h.append("<h2>Which one should you pick?</h2><ul>")
    for need, tool, why in p["verdict"]:
        h.append(f"<li><strong>{need}:</strong> {link(tool)} — {why}.</li>")
    h.append("</ul>")

    h.append("<h2>Frequently asked questions</h2>")
    for q, a in p["faqs"]:
        h.append(f"<h3>{q}</h3><p>{a}</p>")

    h.append(
        '<p>Every tool here is listed in the <a href="/tools/">full directory</a>, '
        'each with its own page and drawbacks. See also the other '
        '<a href="/alternatives/">alternatives guides</a> and the '
        '<a href="/open-source/">open source swaps</a>.</p>'
    )
    return "\n".join(h)


if __name__ == "__main__":
    handshake()
    made = []
    for p in PAGES:
        body = render(p)
        res = tool("wsp_create_page", {
            "title": p["title"], "content": body,
            "status": "publish", "slug": p["slug"],
        })
        pid = res.get("id")
        print(f"{'OK ' if pid else 'FAIL'} /{p['slug']}/  id={pid}  {len(body)} bytes")
        if not pid:
            print("   ", json.dumps(res)[:200]); continue
        seo = tool("wsp_rankmath_update_seo", {
            "id": pid, "seo_title": p["seo_title"],
            "meta_description": p["desc"], "focus_keyword": p["kw"],
        })
        print(f"     seo={'ok' if '_error' not in seo else seo}")
        made.append((p, pid))
    json.dump([{"slug": p["slug"], "title": p["title"], "id": i} for p, i in made],
              open("alt_pages.json", "w"), indent=1)
