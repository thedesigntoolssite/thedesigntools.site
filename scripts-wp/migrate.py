"""Migrate tools from the generic `post` type into the dedicated `tool` CPT.

Parses the structured data back out of the Gutenberg HTML each post currently
holds, writes it into real meta fields, and recreates the taxonomy terms under
tool_category / tool_persona.
"""
import os, json, re, subprocess, sys, tempfile, html

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
APP_PW = os.environ["WP_APP_PASSWORD"]
SCRATCH = os.path.dirname(os.path.abspath(__file__))


def api(method, path, payload=None, base=API):
    args = ["curl", "-s", "-X", method, f"{base}/{path}", "-u", f"{USER}:{APP_PW}"]
    fname = None
    if payload is not None:
        with tempfile.NamedTemporaryFile("w", suffix=".json", delete=False) as f:
            json.dump(payload, f)
            fname = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fname}"]
    r = subprocess.run(args, capture_output=True, text=True)
    if fname:
        os.unlink(fname)
    try:
        return json.loads(r.stdout)
    except json.JSONDecodeError:
        print(f"  !! non-JSON from {path}: {r.stdout[:300]}", file=sys.stderr)
        return None


def strip(s):
    return html.unescape(re.sub(r"<[^>]+>", "", s or "")).strip()


# ---------------------------------------------------------------- fetch source
print("Fetching existing posts + terms...")
old_posts = []
page = 1
while True:
    batch = api("GET", f"posts?per_page=100&page={page}&status=publish&context=edit")
    if not isinstance(batch, list) or not batch:
        break
    old_posts.extend(batch)
    if len(batch) < 100:
        break
    page += 1

old_cats = {}
for page in (1, 2):
    b = api("GET", f"categories?per_page=100&page={page}")
    if isinstance(b, list):
        for c in b:
            old_cats[c["id"]] = c
old_tags = {}
b = api("GET", "tags?per_page=100")
if isinstance(b, list):
    for t in b:
        old_tags[t["id"]] = t

print(f"  {len(old_posts)} posts, {len(old_cats)} categories, {len(old_tags)} tags")

# ------------------------------------------------- rebuild taxonomy in new tax
# Parents first so children can reference them.
cat_map = {}  # old category id -> new tool_category id
old_parents = [c for c in old_cats.values() if c["parent"] == 0 and c["slug"] != "uncategorized"]
old_children = [c for c in old_cats.values() if c["parent"] != 0]

print("Creating disciplines...")
for c in old_parents:
    r = api("POST", "tool_category", {
        "name": html.unescape(c["name"]),
        "slug": c["slug"],
        "description": c.get("description", ""),
    })
    if r and r.get("id"):
        cat_map[c["id"]] = r["id"]
    elif r and r.get("data", {}).get("term_id"):
        cat_map[c["id"]] = r["data"]["term_id"]
    else:
        print(f"  !! parent {c['name']}: {r}")

for c in old_children:
    parent_new = cat_map.get(c["parent"])
    r = api("POST", "tool_category", {
        "name": html.unescape(c["name"]),
        "slug": c["slug"],
        "parent": parent_new or 0,
    })
    if r and r.get("id"):
        cat_map[c["id"]] = r["id"]
    elif r and r.get("data", {}).get("term_id"):
        cat_map[c["id"]] = r["data"]["term_id"]
    else:
        print(f"  !! child {c['name']}: {r}")

print(f"  mapped {len(cat_map)} disciplines")

print("Creating personas...")
tag_map = {}
for t in old_tags.values():
    r = api("POST", "tool_persona", {"name": html.unescape(t["name"]), "slug": t["slug"]})
    if r and r.get("id"):
        tag_map[t["id"]] = r["id"]
    elif r and r.get("data", {}).get("term_id"):
        tag_map[t["id"]] = r["data"]["term_id"]
print(f"  mapped {len(tag_map)} personas")

# ----------------------------------------------------------- parse + recreate
def parse(content):
    """Pull the structured bits back out of the generated Gutenberg markup."""
    out = {"price": "", "url": "", "why": "", "summary": "",
           "strengths": [], "drawbacks": [], "discount": ""}

    m = re.search(r"<strong>Price:</strong>\s*([^<]+)</p>", content)
    if m:
        out["price"] = strip(m.group(1))

    m = re.search(r"<strong>Discount:</strong>\s*([^<]+)</p>", content)
    if m:
        out["discount"] = strip(m.group(1))

    m = re.search(r'wp-block-button__link[^"]*"\s+href="([^"]+)"', content)
    if m:
        out["url"] = m.group(1)

    m = re.search(r"<h3>Why We Recommend It</h3>.*?<!-- wp:paragraph -->\s*<p>(.*?)</p>",
                  content, re.S)
    if m:
        out["why"] = strip(m.group(1))

    # First standalone paragraph that isn't Price/Discount = the description.
    for para in re.findall(r"<!-- wp:paragraph -->\s*<p>(.*?)</p>", content, re.S):
        txt = strip(para)
        if txt and not txt.startswith(("Price:", "Discount:")) and txt != out["why"]:
            out["summary"] = txt
            break

    def bullets(heading):
        m = re.search(rf"<h3>{heading}</h3>.*?<ul>(.*?)</ul>", content, re.S)
        if not m:
            return []
        return [strip(li) for li in re.findall(r"<li>(.*?)</li>", m.group(1), re.S)]

    out["strengths"] = bullets("Strengths")
    out["drawbacks"] = bullets("Drawbacks")
    return out


def pricing_model(price):
    p = (price or "").lower()
    if p.startswith("free") and "–" not in p and "-" not in p:
        return "free"
    if "one-time" in p:
        return "one-time"
    if "free" in p:
        return "freemium"
    if "/mo" in p or "/yr" in p or "/year" in p or "month" in p:
        return "subscription"
    if p:
        return "quote"
    return ""


print(f"Migrating {len(old_posts)} tools...")
created, failed = [], []
for p in old_posts:
    title = p["title"]["raw"]
    data = parse(p["content"]["raw"])
    new_cats = [cat_map[c] for c in p.get("categories", []) if c in cat_map]
    new_tags = [tag_map[t] for t in p.get("tags", []) if t in tag_map]
    summary = data["summary"] or data["why"]

    payload = {
        "title": title,
        "slug": p["slug"],
        "status": "publish",
        "excerpt": (data["why"] or summary)[:200],
        "content": "",
        "tool_category": new_cats,
        "tool_persona": new_tags,
        "meta": {
            "tool_price": data["price"],
            "tool_url": data["url"],
            "tool_why": data["why"],
            "tool_summary": summary,
            "tool_strengths": "\n".join(data["strengths"]),
            "tool_drawbacks": "\n".join(data["drawbacks"]),
            "tool_discount_code": data["discount"],
            "tool_pricing_model": pricing_model(data["price"]),
            "tool_affiliate_url": "",
            "tool_platforms": "",
        },
    }
    r = api("POST", "tools", payload)
    if r and r.get("id"):
        created.append({"old": p["id"], "new": r["id"], "title": title})
    else:
        failed.append({"title": title, "err": r})
        print(f"  !! {title}: {str(r)[:200]}")

print(f"\nCreated {len(created)} tools, {len(failed)} failed")
with open(os.path.join(SCRATCH, "migration_map.json"), "w") as f:
    json.dump({"created": created, "failed": failed}, f, indent=2)
