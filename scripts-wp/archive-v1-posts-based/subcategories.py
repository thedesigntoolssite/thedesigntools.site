import csv, json, subprocess, sys, tempfile, os
from collections import defaultdict

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
APP_PW = os.environ["WP_APP_PASSWORD"]  # export WP_APP_PASSWORD before running
CSV_PATH = "/Users/diegobaez/Documents/thedesigntools.site/content/tools-master.csv"

PARENT_ID = {
    "Digital Product Design": 2,
    "Graphic Design & Visual Communication": 3,
    "Physical Product Design & Engineering": 4,
    "Architecture & Spatial Design": 5,
    "Cross-Discipline & Workflow": 6,
}

def api_call(method, path, payload=None):
    args = ["curl", "-s", "-X", method, f"{API}/{path}", "-u", f"{USER}:{APP_PW}"]
    fname = None
    if payload is not None:
        with tempfile.NamedTemporaryFile(mode="w", suffix=".json", delete=False) as f:
            json.dump(payload, f)
            fname = f.name
        args += ["-H", "Content-Type: application/json", "-d", f"@{fname}"]
    result = subprocess.run(args, capture_output=True, text=True)
    if fname:
        os.unlink(fname)
    try:
        return json.loads(result.stdout)
    except json.JSONDecodeError:
        print(f"ERROR non-JSON: {result.stdout[:400]}", file=sys.stderr)
        return None

# 1. Gather distinct subcategories per parent from CSV
subs_by_parent = defaultdict(set)
rows = []
with open(CSV_PATH, newline="", encoding="utf-8") as f:
    for row in csv.DictReader(f):
        rows.append(row)
        cat = row["Category"].strip()
        sub = row["Sub-Category"].strip()
        if cat in PARENT_ID and sub:
            subs_by_parent[cat].add(sub)

# 2. Create subcategory terms
subcat_id = {}  # (parent_cat_name, subcat_name) -> term id
for cat_name, subs in subs_by_parent.items():
    parent_id = PARENT_ID[cat_name]
    for sub in subs:
        resp = api_call("POST", "categories", {"name": sub, "parent": parent_id})
        if resp and resp.get("id"):
            subcat_id[(cat_name, sub)] = resp["id"]
            print(f"Created subcategory: {sub} (under {cat_name}) -> {resp['id']}")
        else:
            print(f"FAILED subcategory: {sub} -> {resp}")

with open("/private/tmp/claude-501/-Users-diegobaez-Documents-thedesigntools-site/5dd94e18-aa02-44a5-bd6a-e06fbac8d096/scratchpad/wp/subcat_ids.json", "w") as f:
    json.dump({f"{k[0]}|||{k[1]}": v for k, v in subcat_id.items()}, f, indent=2)

# 3. Build tool-name -> post-id map
name_to_id = {}
page = 1
while True:
    resp = api_call("GET", f"posts?per_page=100&page={page}&status=publish")
    if not resp or not isinstance(resp, list) or len(resp) == 0:
        break
    for p in resp:
        title = p["title"]["rendered"].strip()
        name_to_id[title.lower()] = p["id"]
    if len(resp) < 100:
        break
    page += 1

print(f"\nFound {len(name_to_id)} published posts")

# 4. Reassign categories: [parent_id, subcat_id]
updated = 0
missing = []
for row in rows:
    name = row["Tool Name"].strip()
    cat_name = row["Category"].strip()
    sub_name = row["Sub-Category"].strip()
    if cat_name not in PARENT_ID or not sub_name:
        continue
    key = (cat_name, sub_name)
    if key not in subcat_id:
        continue
    post_id = name_to_id.get(name.lower())
    if not post_id:
        missing.append(name)
        continue
    parent_id = PARENT_ID[cat_name]
    sub_id = subcat_id[key]
    resp = api_call("POST", f"posts/{post_id}", {"categories": [parent_id, sub_id]})
    if resp and resp.get("id"):
        updated += 1
    else:
        print(f"FAILED update: {name} -> {resp}")

print(f"\nUpdated {updated} posts with subcategories")
if missing:
    print(f"Missing posts (not found by name): {missing}")
