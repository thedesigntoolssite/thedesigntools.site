import csv, json, subprocess, sys, tempfile, os, re

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
APP_PW = os.environ["WP_APP_PASSWORD"]  # export WP_APP_PASSWORD before running
CSV_PATH = "/Users/diegobaez/Documents/thedesigntools.site/content/tools-master.csv"

CAT_MAP = {
    "digital product design": ("Digital Product Design", 2, "cat-digital"),
    "graphic design": ("Graphic Design", 3, "cat-graphic"),
    "physical product design": ("Physical Product Design", 4, "cat-physical"),
    "architecture": ("Architecture", 5, "cat-architecture"),
    "cross-discipline": ("Cross-Discipline & Workflow", 6, "cat-cross"),
}

TAG = {
    "Product Designer": 7, "Graphic Designer": 8, "Industrial Designer": 9,
    "Architect": 10, "Creative Director": 11, "Maker": 12, "Student": 13,
    "Freelancer": 14, "Agency": 15, "Enterprise": 16,
}

ALREADY_DONE = {
    "figma","framer","adobe xd","webflow","penpot","maze","adobe illustrator",
    "affinity designer","procreate","canva","adobe photoshop","adobe after effects",
    "fusion 360","solidworks","blender","keyshot","xometry","autodesk revit",
    "graphisoft archicad","rhinoceros 3d","enscape","sketchup","notion","miro",
    "slack","loom","asana",
}

def cat_lookup(csv_cat):
    key = csv_cat.strip().lower()
    for prefix, val in CAT_MAP.items():
        if key.startswith(prefix):
            return val
    return None

def api_call(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", f"{USER}:{APP_PW}"]
    fname = None
    if payload is not None:
        with tempfile.NamedTemporaryFile(mode="w", suffix=".json", delete=False) as f:
            json.dump(payload, f)
            fname = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fname}"]
    try:
        result = subprocess.run(args, capture_output=True, text=True)
        try:
            return json.loads(result.stdout)
        except json.JSONDecodeError:
            print(f"ERROR non-JSON: {result.stdout[:500]}", file=sys.stderr)
            return None
    finally:
        if fname:
            os.unlink(fname)

def gutenberg_content(row, cat_class):
    price = row["Price Range"].strip()
    url = row["Website URL"].strip()
    why = row["Why We Recommend"].strip()
    desc = row["Description"].strip()
    name = row["Tool Name"].strip()
    affiliate = row.get("Affiliate Program", "").strip().lower() == "yes"
    aff_note = "<!-- wp:paragraph --><p><em>Affiliate discounts may be available through our partner link.</em></p><!-- /wp:paragraph -->\n" if affiliate else ""
    return f"""<!-- wp:paragraph -->
<p><strong>Price:</strong> {price}</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>{desc}</p>
<!-- /wp:paragraph -->

<!-- wp:heading {{"level":3}} -->
<h3>Why We Recommend It</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>{why}</p>
<!-- /wp:paragraph -->

{aff_note}
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="{url}" target="_blank" rel="noopener nofollow sponsored">Visit {name} &rarr;</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
"""

created = []
skipped = []
failed = []

with open(CSV_PATH, newline="", encoding="utf-8") as f:
    reader = csv.DictReader(f)
    for row in reader:
        name = row["Tool Name"].strip()
        if not name:
            continue
        key = name.lower()
        if key in ALREADY_DONE:
            skipped.append(name)
            continue
        cat_info = cat_lookup(row["Category"])
        if not cat_info:
            print(f"NO CATEGORY MATCH for {name}: {row['Category']}", file=sys.stderr)
            failed.append(name)
            continue
        cat_name, cat_id, cat_class = cat_info
        personas = [p.strip() for p in row["Personas"].split(",") if p.strip()]
        tag_ids = [TAG[p] for p in personas if p in TAG]

        payload = {
            "title": name,
            "content": gutenberg_content(row, cat_class),
            "excerpt": row["Why We Recommend"][:150],
            "status": "publish",
            "categories": [cat_id],
            "tags": tag_ids,
        }
        resp = api_call("POST", "posts", payload)
        if resp and resp.get("id"):
            print(f"Created: {name} -> {resp['id']}")
            created.append(name)
            ALREADY_DONE.add(key)
        else:
            print(f"FAILED: {name} -> {resp}")
            failed.append(name)

print(f"\n=== SUMMARY ===")
print(f"Created: {len(created)}")
print(f"Skipped (already done): {len(skipped)}")
print(f"Failed: {len(failed)}")
if failed:
    print("Failed list:", failed)
