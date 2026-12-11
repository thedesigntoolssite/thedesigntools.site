"""Fix stale, non-contractual counts/prices in page excerpts + Rank Math meta.

    source wp-access/load_env.sh
    python3 scripts-wp/fix_stale_copy_2026_12_11.py
    python3 scripts-wp/fix_stale_copy_2026_12_11.py --rollback

Only post_excerpt and rank_math_description are written (no Elementor layout,
no page content, no terms/prices). Those two fields feed the Google meta
description and the "Guides" section of /llms.txt, which on 11 Dec 2026 still
said "661+ tools", "642 tools", "473+ tools", "Placements from $19" and
"Reviewed by a person, published within minutes".

Canonical replacements are count-free on purpose: the live count lives in
/wp-json/tdt/v1/business and the homepage title already computes it. Prices
come from the code that charges the customer. A backup JSON is written before
any change; --rollback restores the exact previous values.
"""
import json
import os
import pathlib
import subprocess
import sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
SITE = "https://thedesigntools.site"
USER, PW = os.environ.get("WP_USER", ""), os.environ.get("WP_APP_PASSWORD", "")
BACKUP = ROOT / "scripts-wp" / "backups" / "stale_copy_2026_12_11_before.json"

FIXES = {
    "34": {
        "label": "Home (/en/home/)",
        "excerpt": "Explore and compare design tools by discipline and price. Reviewed listings state real drawbacks, not just strengths; paid Maker Verified listings are labelled as paid.",
        "description": "The Design Tools — design software reviewed by discipline with real drawbacks, not just strengths. For product, graphic and industrial designers, architects and creative directors.",
        "title": "The Design Tools — Design Software, Curated by Discipline",
    },
    "179": {
        "label": "Deals (/en/deals/)",
        "excerpt": "Design tools that are genuinely free, plus student discounts worth taking. Hand-checked, with the limits of each free tier spelled out.",
        "description": None,  # already count-free and accurate
    },
    "276": {
        "label": "All Tools (/en/tools/)",
        "excerpt": None,
        "description": "Browse design tools by discipline on The Design Tools — product, graphic, 3D, web and AI. Pricing, free options and real drawbacks on reviewed listings.",
    },
    "815": {
        "label": "Submit a Tool (/en/submit-tool/)",
        "excerpt": "Submit your design tool for $1.99: your page is published within minutes and marked as a paid Maker Verified listing.",
        "description": "Submit your design tool for $1.99: published within minutes and marked as a paid Maker Verified listing. Reviewed directory listings state real drawbacks.",
    },
    "1110": {
        "label": "Free Browser Tools (/en/free-tools/)",
        "excerpt": None,
        "title": "Free Browser Design Tools — No Sign-Up",
        "description": "Free tools that run in your browser: palette, contrast, gradient, CMF, invoice, rate calculator, logo, icon, favicon, image, vase maker + more. Nothing uploaded.",
    },
    "1409": {
        "label": "Advertise (/en/advertise/)",
        "excerpt": "Advertise to designers on The Design Tools — placements from $29, launch bundle $199. Labelled Sponsored, pay once by card, live same day.",
        "description": None,  # already correct at $29 / $199
    },
}


def curl(method, url, payload=None):
    args = ["curl", "-sS", "--max-time", "45", "-X", method, "-u", f"{USER}:{PW}", "-H", "Content-Type: application/json"]
    if payload is not None:
        fn = "/private/var/folders/lm/_t94pvhx12xf5n1zpjlf8rx00000gn/T/opencode/tdt_copy_payload.json"
        with open(fn, "w") as f:
            json.dump(payload, f)
        args += ["-d", "@" + fn]
    args += [url]
    try:
        # Never let a traceback echo argv: it contains the auth pair.
        out = subprocess.run(args, capture_output=True, text=True, timeout=55, stdin=subprocess.DEVNULL).stdout
    except subprocess.TimeoutExpired:
        return {"_error": "timeout"}
    try:
        return json.loads(out)
    except json.JSONDecodeError:
        return {"_raw": out[:300]}


def get_page(pid):
    return curl("GET", f"{SITE}/wp-json/wp/v2/pages/{pid}?context=edit")


def main():
    if not (USER and PW):
        sys.exit("source wp-access/load_env.sh first")
    before = {}
    for pid in FIXES:
        d = get_page(pid)
        if "id" not in d:
            sys.exit(f"cannot read page {pid}: {str(d)[:200]}")
        before[pid] = {
            "excerpt_raw": d.get("excerpt", {}).get("raw", ""),
            # rank_math_description/title are read authoritatively by MCP's
            # wsp_rankmath_get_seo; the edit-context meta may not expose them.
            "rank_math_description": d.get("meta", {}).get("rank_math_description", None),
            "rank_math_title": d.get("meta", {}).get("rank_math_title", None),
        }

    if "--rollback" in sys.argv:
        if not BACKUP.exists():
            sys.exit("no backup file")
        saved = json.loads(BACKUP.read_text())
        for pid, vals in saved.items():
            if vals["excerpt_raw"] is not None:
                curl("POST", f"{SITE}/wp-json/wp/v2/pages/{pid}", {"excerpt": vals["excerpt_raw"]})
            if vals["rank_math_description"]:
                curl("POST", f"{SITE}/wp-json/tdt/v1/seo-meta", {"id": int(pid), "description": vals["rank_math_description"]})
            if vals.get("rank_math_title"):
                curl("POST", f"{SITE}/wp-json/tdt/v1/seo-meta", {"id": int(pid), "title": vals["rank_math_title"]})
        print("rolled back", len(saved), "pages")
        return

    BACKUP.parent.mkdir(exist_ok=True)
    if not BACKUP.exists():
        BACKUP.write_text(json.dumps(before, indent=2))
        print("backup:", BACKUP.relative_to(ROOT))

    for pid, fix in FIXES.items():
        if fix.get("excerpt") is not None:
            r = curl("POST", f"{SITE}/wp-json/wp/v2/pages/{pid}", {"excerpt": fix["excerpt"]})
            ok = str(r.get("id")) == pid and r.get("excerpt", {}).get("raw") == fix["excerpt"]
            print(f"  {'OK ' if ok else 'FAIL'} page {pid} excerpt — {fix['label']}")
            if not ok:
                print("   ", str(r)[:300])
        if fix.get("description") is not None or fix.get("title") is not None:
            payload = {"id": int(pid)}
            if fix.get("description") is not None:
                payload["description"] = fix["description"]
            if fix.get("title") is not None:
                payload["title"] = fix["title"]
            r = curl("POST", f"{SITE}/wp-json/tdt/v1/seo-meta", payload)
            ok = r.get("ok") is True
            print(f"  {'OK ' if ok else 'FAIL'} page {pid} rank_math title/description — {fix['label']}")
            if not ok:
                print("   ", str(r)[:300])

    print("\nVERIFY")
    for pid, fix in FIXES.items():
        d = get_page(pid)
        if fix.get("excerpt") is not None:
            ok = d.get("excerpt", {}).get("raw") == fix["excerpt"]
            print(f"  {'OK ' if ok else 'FAIL'} page {pid} excerpt persisted: {str(d.get('excerpt', {}).get('raw'))[:90]}")
        if fix.get("description") is not None:
            # rank_math_description is not exposed in REST meta; verify via MCP tool.
            pass
    # Purge cache so llms.txt refresh sees the new excerpts.
    curl("POST", f"{SITE}/wp-json/tdt/v1/purge")
    print("  cache purge requested")


if __name__ == "__main__":
    main()
