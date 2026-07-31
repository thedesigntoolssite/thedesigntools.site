import os, json, subprocess, tempfile

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "hello@thedesigntools.site")
PW = os.environ["WP_APP_PASSWORD"]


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
    except json.JSONDecodeError: return {"_raw": r.stdout[:400]}


def html(s): return "<!-- wp:html -->\n" + s + "\n<!-- /wp:html -->\n"
def sc(s): return "<!-- wp:shortcode -->\n" + s + "\n<!-- /wp:shortcode -->\n"
def group(inner, cls="tdt-section"):
    return f'<!-- wp:group {{"className":"{cls}"}} -->\n<div class="wp-block-group {cls}">\n{inner}</div>\n<!-- /wp:group -->\n'


def section_head(title, subtitle_shortcode_key, see_all=None):
    note = f'<p class="tdt-section-note">' if False else ''
    out = f'<div class="tdt-section-head"><div><h2>{title}</h2>'
    out += sc(f'[curated_note key="{subtitle_shortcode_key}"]') if subtitle_shortcode_key else ''
    out += '</div>'
    if see_all:
        out += f'<a class="tdt-see-all" href="{see_all}">See all &rarr;</a>'
    out += '</div>'
    return out


# ---------------------------------------------------------------- homepage
home = html(
    '<div class="tdt-hero">'
    '<h1>Every tool.<br>Every discipline.<br>One place.</h1>'
    '<p class="tdt-hero__lede">A hand-curated directory of design tools for product designers, '
    'graphic designers, industrial designers, architects, and creative directors.</p>'
    '</div>'
)

# Discipline picker: wayfinding right after the hero
home += group(
    html('<div class="tdt-section-head"><div><h2>Find your discipline</h2>'
         '<p class="tdt-section-note">125+ tools, organized so you never have to scroll past what you don\'t need.</p></div></div>')
    + sc('[discipline_grid]'),
    cls="tdt-section"
)

# Stats: trust
home += sc('[tool_stats]')

# Essential AI Tools: timely hook, high search intent, leads with what's current
home += group(
    section_head('Essential AI Tools', 'essential_ai', '/discipline/ai-vibe-coding/')
    + sc('[curated_section meta_key="show_essential_ai" title="Essential AI Tools" limit="6" min_filled="0"]'),
)

# Featured Design Tools: editorial trust, no monetary angle
home += group(
    section_head('Featured Design Tools', 'featured_tools', '/tools/')
    + sc('[curated_section meta_key="show_featured" title="Featured Design Tools" limit="6" min_filled="0"]'),
)

# Top Partner Picks: revenue section, now that trust is established. Honest
# empty state (min_filled=3) until there's an actual paying partner.
home += group(
    section_head('Top Partner Picks *', 'top_partner_picks')
    + sc('[curated_section meta_key="show_partner_pick" title="Top Partner Picks" sponsored="yes" limit="6" min_filled="3"]'),
)

# Handpicked Partner Discounts: deal-seekers, share-worthy. Honest empty
# state until real discount codes exist.
home += group(
    section_head('Handpicked Partner Discounts *', 'handpicked_discounts')
    + sc('[deals_section min_filled="3" limit="6"]'),
)

# Newsletter capture before they leave
home += sc('[newsletter_form]')

r = api("POST", "pages/34", {"content": home})
print("Homepage:", r.get("id") or r.get("_raw", r))
print("Link:", r.get("link"))
