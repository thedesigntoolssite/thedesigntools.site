"""Replace the vague CSV pricing ("Premium", "Free-Premium") with real figures
and set the correct pricing model so the card badges are accurate.

Prices are indicative list prices and should be re-verified periodically —
see docs/BUILD_STATUS.md.
"""
import os, json, subprocess, tempfile

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
PW = os.environ["WP_APP_PASSWORD"]

# id: (price, pricing_model)
FIX = {
    # --- genuinely free ---
    269: ("Free", "free"),                    # Penpot
    259: ("Free", "free"),                    # Blender
    240: ("Free", "free"),                    # Axe DevTools
    239: ("Free", "free"),                    # Storybook
    232: ("Free", "free"),                    # GIMP
    231: ("Free", "free"),                    # Krita
    229: ("Free", "free"),                    # Google Fonts
    220: ("Free", "free"),                    # Color Hunt
    219: ("Free", "free"),                    # Khroma
    218: ("Free", "free"),                    # Adobe Color
    217: ("Free", "free"),                    # FreeCAD
    211: ("Free (needs Rhino)", "free"),      # Grasshopper
    198: ("Free", "free"),                    # Excalidraw
    195: ("Free", "free"),                    # Behance
    # --- free platform, pay per order ---
    213: ("Free quotes, pay per part", "quote"),   # Fictiv
    212: ("Free upload, pay per print", "quote"),  # Shapeways
    # --- freemium ---
    243: ("Free – $8/editor/mo", "freemium"),      # Zeplin
    241: ("Free – $60/yr", "freemium"),            # Stark
    235: ("Free – $5/editor/mo", "freemium"),      # FigJam
    221: ("Free – $3/mo", "freemium"),             # Coolors
    208: ("Free 15GB – $10/mo", "freemium"),       # Google Drive
    207: ("Free – $21/user/mo", "freemium"),       # GitHub
    206: ("Free – $25/user/mo", "freemium"),       # Frame.io
    205: ("Free – $16/user/mo", "freemium"),       # Calendly
    204: ("Free – $9/user/mo", "freemium"),        # Toggl
    201: ("Free", "free"),                         # Pinterest
    200: ("Free – $8/mo", "freemium"),             # Dribbble
    194: ("Free – $10/mo", "freemium"),            # ArtStation
    # --- paid ---
    246: ("$4 – $9.95/user/mo", "subscription"),   # InVision
    245: ("$32 – $171/mo", "subscription"),        # Hotjar
    244: ("Custom quote", "quote"),                # UserTesting
    242: ("$9 – $25/user/mo", "subscription"),     # Abstract
    238: ("$149 – $749/mo", "subscription"),       # Zeroheight
    237: ("$99 – $499/mo", "subscription"),        # Supernova
    236: ("$9 – $19/seat/mo", "subscription"),     # Monday.com
    234: ("$269/yr or $549 one-time", "subscription"),  # CorelDRAW
    230: ("$5 – $9/mo", "subscription"),           # Clip Studio Paint
    228: ("Included with Creative Cloud", "subscription"),  # Adobe Fonts
    225: ("$22.49/mo", "subscription"),            # InDesign
    223: ("$62 – $115/mo", "subscription"),        # Cinema 4D
    222: ("$27 – $118/mo", "subscription"),        # Toon Boom
    216: ("$47 – $80/mo", "subscription"),         # V-Ray
    215: ("$47 – $60/mo", "subscription"),         # Corona
    214: ("$22.99/mo", "subscription"),            # Substance Painter
    203: ("$14 – $32/mo", "subscription"),         # Skillshare
    202: ("$12 – $200 per course", "one-time"),    # Udemy
    199: ("Free – $20/user/mo", "freemium"),       # Mural
    197: ("Membership, quote only", "quote"),      # Material ConneXion
    192: ("$10 – $120/mo", "subscription"),        # Midjourney
}


def api(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", f"{USER}:{PW}"]
    fn = None
    if payload is not None:
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
            json.dump(payload, f); fn = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fn}"]
    r = subprocess.run(args, capture_output=True, text=True)
    if fn: os.unlink(fn)
    try: return json.loads(r.stdout)
    except json.JSONDecodeError: return {"_raw": r.stdout[:300]}


ok = 0
for pid, (price, model) in FIX.items():
    r = api("POST", f"tools/{pid}", {"meta": {"tool_price": price, "tool_pricing_model": model}})
    if r.get("id"):
        ok += 1
    else:
        print(f"  !! {pid}: {str(r)[:160]}")
print(f"Updated {ok}/{len(FIX)} tools")

# Backfill pricing model for anything still blank.
tools = []
for page in (1, 2):
    b = api("GET", f"tools?per_page=100&page={page}&context=edit")
    if isinstance(b, list):
        tools.extend(b)

def infer(price):
    p = (price or "").lower()
    if not p: return ""
    if p.startswith("free") and ("–" in p or "-" in p): return "freemium"
    if p.startswith("free"): return "free"
    if "one-time" in p or "per course" in p: return "one-time"
    if "quote" in p or "custom" in p: return "quote"
    if "/mo" in p or "/yr" in p or "month" in p or "creative cloud" in p: return "subscription"
    return "quote"

fixed = 0
for t in tools:
    m = t.get("meta", {})
    if not m.get("tool_pricing_model"):
        model = infer(m.get("tool_price", ""))
        if model:
            api("POST", f"tools/{t['id']}", {"meta": {"tool_pricing_model": model}})
            fixed += 1
print(f"Backfilled {fixed} missing pricing models")
