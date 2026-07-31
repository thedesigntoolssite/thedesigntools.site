import json
import subprocess
import sys
import tempfile
import os

API = "https://thedesigntools.site/wp-json/wp/v2"
USER = os.environ.get("WP_USER", "")  # export WP_USER (your wp-admin login email)
APP_PW = os.environ["WP_APP_PASSWORD"]  # export WP_APP_PASSWORD before running

CAT = {
    "Digital Product Design": 2,
    "Graphic Design": 3,
    "Physical Product Design": 4,
    "Architecture": 5,
    "Cross-Discipline & Workflow": 6,
}

def discipline_section(name, cat_id, blurb):
    return f"""<!-- wp:group {{"align":"wide","style":{{"spacing":{{"padding":{{"top":"40px","bottom":"20px"}}}}}}}} -->
<div class="wp-block-group alignwide" style="padding-top:40px;padding-bottom:20px">
<!-- wp:heading -->
<h2>{name}</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>{blurb}</p>
<!-- /wp:paragraph -->

<!-- wp:latest-posts {{"categories":[{{"id":{cat_id},"label":"{name}"}}],"postsToShow":6,"displayPostDate":false,"postLayout":"grid","columns":3}} /-->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {{"className":"is-style-outline"}} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/category/{name.lower().replace(' ', '-').replace('&','').replace('--','-')}/">See all {name} tools &rarr;</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
"""

hero = """<!-- wp:cover {"overlayColor":"black","dimRatio":40,"minHeight":320,"align":"full","style":{"spacing":{"padding":{"top":"80px","bottom":"80px"}}}} -->
<div class="wp-block-cover alignfull" style="padding-top:80px;padding-bottom:80px;min-height:320px">
<span aria-hidden="true" class="wp-block-cover__background has-black-background-color has-background-dim-40 has-background-dim"></span>
<div class="wp-block-cover__inner-container">
<!-- wp:heading {"textAlign":"center","level":1,"style":{"typography":{"fontSize":"48px"}}} -->
<h1 class="has-text-align-center" style="font-size:48px">Every tool. Every discipline. One place.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"20px"}}} -->
<p class="has-text-align-center" style="font-size:20px">The definitive, weekly-updated directory of tools for Product Designers, Graphic Designers, Industrial Designers, Architects, and Creative Directors.</p>
<!-- /wp:paragraph -->
</div>
</div>
<!-- /wp:cover -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">We curate the best software, exclusive discount codes, and honest reviews so you don't have to hunt for them &mdash; updated every week across five design disciplines.</p>
<!-- /wp:paragraph -->

<!-- wp:separator -->
<hr class="wp-block-separator has-alpha-channel-opacity"/>
<!-- /wp:separator -->
"""

blurbs = {
    "Digital Product Design": "UX/UI, wireframing, prototyping, and design systems for product teams.",
    "Graphic Design": "Vector, raster, typography, motion, and visual communication tools.",
    "Physical Product Design": "3D CAD, rendering, prototyping, materials, and manufacturing.",
    "Architecture": "BIM, parametric design, rendering, and spatial design software.",
    "Cross-Discipline & Workflow": "Project management, collaboration, and productivity for every creative.",
}

content = hero
for name, cat_id in CAT.items():
    content += discipline_section(name, cat_id, blurbs[name])

content += """<!-- wp:separator -->
<hr class="wp-block-separator has-alpha-channel-opacity"/>
<!-- /wp:separator -->

<!-- wp:group {"align":"wide","style":{"spacing":{"padding":{"top":"40px","bottom":"60px"}}},"backgroundColor":"black","textColor":"white"} -->
<div class="wp-block-group alignwide has-white-color has-black-background-color has-text-color has-background" style="padding-top:40px;padding-bottom:60px">
<!-- wp:heading {"textAlign":"center"} -->
<h2 class="has-text-align-center">Never miss a new tool or discount code</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center"} -->
<p class="has-text-align-center">Subscribe for weekly roundups, deep-dive comparisons, and exclusive discounts across every design discipline.</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
"""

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
            print(f"ERROR: non-JSON response: {result.stdout[:800]}", file=sys.stderr)
            return None
    finally:
        os.unlink(fname)

payload = {
    "title": "Home",
    "content": content,
    "status": "publish",
    "slug": "home",
}

resp = api_post("pages", payload)
if resp and resp.get("id"):
    print(f"Homepage created: id={resp['id']} link={resp['link']}")
    with open("/private/tmp/claude-501/-Users-diegobaez-Documents-thedesigntools-site/5dd94e18-aa02-44a5-bd6a-e06fbac8d096/scratchpad/wp/homepage_id.txt", "w") as f:
        f.write(str(resp["id"]))
else:
    print(f"FAILED: {resp}")
