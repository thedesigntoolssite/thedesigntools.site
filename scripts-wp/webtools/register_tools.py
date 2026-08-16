"""Register the three interactive tools in the directory, and build the hub page.

They are listed as ordinary directory entries so they surface in browse,
filtering and discipline archives like everything else — but the editorial rule
still applies: each one carries real drawbacks, including our own.
"""
import os, json, subprocess, tempfile, time

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

GRAPHIC_DESIGN = 50
PERSONAS = [84, 87, 83, 88]   # graphic-designer, product-designer, creative-director, student

TOOLS = [
    {
        'title': 'Colour Palette Generator',
        'slug': 'colour-palette-generator',
        'page': '/color-palette-generator/',
        'summary': 'Browser-based palette generator with seven harmony rules, WCAG contrast '
                   'checks and colour-blindness simulation. Built and hosted by us.',
        'why': 'Most palette generators stop at "here are five colours". This one shows the '
               'contrast ratios between them and simulates how the palette reads to viewers '
               'with colour vision deficiency, which is the part that decides whether the '
               'palette is actually usable.',
        'strengths': 'Free with no account. Runs entirely in your browser, so nothing is '
                     'uploaded. Seven harmony rules, lockable swatches, shareable URLs, and '
                     'export to CSS, SCSS, JSON and Tailwind config.',
        'drawbacks': 'It is a generator, not a brand system: it has no memory of your brand '
                     'and will not stop you picking a palette that is wrong for your product. '
                     'Harmony rules are geometric, so the results are balanced rather than '
                     'tasteful. Needs JavaScript, and saved history lives only in the browser '
                     'you saved it in.',
    },
    {
        'title': 'Colour Contrast Checker',
        'slug': 'colour-contrast-checker',
        'page': '/color-contrast-checker/',
        'summary': 'WCAG AA and AAA contrast checker with live ratios, pass/fail badges for '
                   'normal and large text, and suggested fixes. Built and hosted by us.',
        'why': 'Contrast is the one accessibility check that is genuinely objective, and the '
               'one most often done by eye. This gives the number, against the surface the '
               'colour is actually painted on.',
        'strengths': 'Free with no account, runs entirely in your browser. Covers AA and AAA '
                     'for both normal and large text, and suggests a corrected colour when a '
                     'pair fails.',
        'drawbacks': 'Contrast is only one of the WCAG success criteria — passing here does '
                     'not make an interface accessible. It also cannot know which surface a '
                     'colour will sit on in practice, and checking against white when the real '
                     'background is a tinted card is the most common way a checked palette '
                     'still ships inaccessible.',
    },
    {
        'title': 'CSS Gradient Generator',
        'slug': 'css-gradient-generator-tool',
        'page': '/css-gradient-generator/',
        'summary': 'Visual builder for linear, radial and conic CSS gradients with multiple '
                   'stops and copy-ready output. Built and hosted by us.',
        'why': 'Writing gradient syntax by hand is guesswork, particularly for conic gradients '
               'and multi-stop transitions. Seeing the result while you adjust the stops is '
               'faster than reloading a page to check.',
        'strengths': 'Free with no account, runs entirely in your browser. Linear, radial and '
                     'conic in one place, unlimited stops, live preview and copy-ready CSS.',
        'drawbacks': 'It generates the gradient you ask for, including muddy ones — sRGB '
                     'interpolation between complementary colours passes through grey, and the '
                     'tool will not warn you. Conic gradients are unsupported in older '
                     'browsers, so you still need a fallback.',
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
        # Gotcha 8: creating with everything at once 500s on this theme.
        # Create minimal, then update.
        res = call("POST", "/tools", {"title": t['title'], "status": "draft", "slug": t['slug']})
        tid = res.get("id")
        if not tid:
            print(f"FAIL create {t['slug']}: {json.dumps(res)[:180]}")
            continue

        upd = call("POST", f"/tools/{tid}", {
            "status": "publish",
            "tool_category": [GRAPHIC_DESIGN],
            "tool_persona": PERSONAS,
            "meta": {
                "tool_summary": t['summary'],
                "tool_why": t['why'],
                "tool_strengths": t['strengths'],
                "tool_drawbacks": t['drawbacks'],
                "tool_price": "Free",
                "tool_pricing_model": "free",
                "tool_url": "https://thedesigntools.site" + t['page'],
                "tool_open_source": False,
                "tool_platforms": "Browser",
            },
        })
        ok = upd.get("id") == tid
        print(f"{'OK ' if ok else 'WARN'} {t['slug']:30s} id={tid} -> {t['page']}")
        made.append({'id': tid, **t})
        time.sleep(0.4)

    json.dump(made, open('tools_registered.json', 'w'), indent=1)
