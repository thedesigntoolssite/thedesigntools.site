"""Register the CMF Spec Sheet Generator and Invoice Generator as directory
entries. These are the 4th and 5th in-house tools — Colour Palette Generator,
Colour Contrast Checker and CSS Gradient Generator were registered earlier by
register_tools.py and already carry tool_no_signup / tool_in_house.

Run with:
    export WP_USER='tdt-editorial'
    export WP_APP_PASSWORD='<the tdt-editorial application password>'
    python3 register_no_signup_tools.py
"""
import os, json, subprocess, tempfile, time

U, P = os.environ["WP_USER"], os.environ["WP_APP_PASSWORD"]
API = "https://thedesigntools.site/wp-json/wp/v2"

PHYSICAL_PRODUCT_DESIGN = 51
CROSS_DISCIPLINE_WORKFLOW = 48

INDUSTRIAL_DESIGNER, PRODUCT_DESIGNER, MAKER, FREELANCER = 85, 87, 86, 83
GRAPHIC_DESIGNER, STUDENT = 84, 88

TOOLS = [
    {
        'title': 'CMF Spec Sheet Generator',
        'slug': 'cmf-spec-sheet-generator',
        'page': '/cmf-spec-sheet-generator/',
        'category': [PHYSICAL_PRODUCT_DESIGN],
        'personas': [INDUSTRIAL_DESIGNER, PRODUCT_DESIGNER, MAKER, FREELANCER],
        'summary': 'Browser-based CMF (colour, material, finish) spec sheet builder with '
                   'Pantone-aware colour input, material autocomplete, editable swatches and '
                   'Excel export. Built and hosted by us.',
        'why': 'CMF specs usually end up in scattered spreadsheets and screenshots that drift '
               'out of sync with the actual samples. This keeps colour, material and finish '
               'on the same row and exports a table a factory or vendor can use directly.',
        'strengths': 'Free with no account, runs entirely in your browser. Pantone-aware colour '
                     'input, material autocomplete with matching base colours, editable cells '
                     'and swatches after generation, row reordering, and one-click Excel '
                     '(CSV/XLSX) export.',
        'drawbacks': 'A formatting tool, not a materials database — the material list is not '
                     'exhaustive and Pantone matching is visual, not calibrated against a '
                     'physical fan deck. No cloud save: the sheet lives in your browser until '
                     'exported, and there is no versioning if a spec changes after a vendor '
                     'already has a copy.',
    },
    {
        'title': 'Invoice Generator',
        'slug': 'invoice-generator',
        'page': '/invoice-generator/',
        'category': [CROSS_DISCIPLINE_WORKFLOW],
        'personas': [FREELANCER, GRAPHIC_DESIGNER, PRODUCT_DESIGNER, STUDENT],
        'summary': 'Browser-based freelance design invoice builder — line items, tax, '
                   'discounts, running totals, and print-ready output. Built and hosted by us.',
        'why': 'Most free invoice generators are templates you have to fight with, or SaaS '
               'tools that want an account for a job you do a handful of times a year. This is '
               'a plain page that outputs a clean invoice and gets out of the way.',
        'strengths': 'Free with no account, runs entirely in your browser. Line items with '
                     'per-item tax and discounts, running totals computed live, print-ready '
                     'formatting, and nothing uploaded or stored server-side.',
        'drawbacks': 'No client database or invoice-numbering history — every invoice starts '
                     'blank, so tracking what has already been billed is on you. PDF export '
                     'depends on the browser\'s print dialog rather than a dedicated exporter, '
                     'and there is no recurring or scheduled invoicing.',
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
        # Same "create minimal, then update" two-step as register_tools.py —
        # creating with everything at once 500s on this theme.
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
                "tool_url": "https://thedesigntools.site" + t['page'],
                "tool_open_source": False,
                "tool_platforms": "Browser",
                "tool_no_signup": True,
                "tool_in_house": True,
            },
        })
        ok = upd.get("id") == tid
        print(f"{'OK ' if ok else 'WARN'} {t['slug']:30s} id={tid} -> {t['page']}")
        made.append({'id': tid, **t})
        time.sleep(0.4)

    json.dump(made, open('no_signup_tools_registered.json', 'w'), indent=1)
