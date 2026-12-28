#!/usr/bin/env python3
"""GitHub shopfront for @thedesigntoolssite — profile, repo metadata, topics, pins, profile README.

Run once the gh CLI is logged in AS thedesigntoolssite (not fuzzman22):
    gh auth login   # choose thedesigntoolssite
    python3 scripts-wp/github_shopfront.py            # apply
    python3 scripts-wp/github_shopfront.py --dry-run  # print the plan only

Safety: uses only the local `gh` login. Contains no credentials. Aborts if the
active login is not thedesigntoolssite. Idempotent: safe to re-run.
Profile README source: github/profile-README.md (versioned in this repo).
"""
import base64
import json
import subprocess
import sys

OWNER = "thedesigntoolssite"
SITE = "https://thedesigntools.site"
BIO = ("853 hand-reviewed design tools with honest drawbacks — plus 19 free "
       "browser tools we built. One person, EU-based.")
assert len(BIO) <= 160, len(BIO)

REPOS = {
    "thedesigntools.site": {
        "description": ("The Design Tools — 853 hand-reviewed design tools with honest "
                        "drawbacks, alternatives guides and 19 free in-house browser tools. "
                        "Docs + tool-suggestion issue tracker for thedesigntools.site"),
        "homepage": SITE,
        "topics": ["design-tools", "design-tool-directory", "figma-alternatives",
                   "photoshop-alternatives", "free-design-tools", "ui-design",
                   "graphic-design", "design-systems"],
    },
    "design-resources-for-developers": {
        "description": ("Curated list of design and UI resources for developers. "
                        "Fork kept by The Design Tools — hand-checked version at thedesigntools.site"),
        "homepage": SITE,
        "topics": ["design-resources", "awesome-list", "ui-design", "developer-resources",
                   "design-tools", "css", "frontend"],
    },
    "awesome-product-design": {
        "description": ("Bookmarks and resources for product designers. Fork kept by "
                        "The Design Tools (thedesigntools.site) — reviewed directory there."),
        "homepage": SITE,
        "topics": ["product-design", "awesome-list", "ux-design", "design-tools", "ui-design"],
    },
    "awesome-design-resources": {
        "description": ("Curated design resources to elevate design skills as a developer. "
                        "Fork kept by The Design Tools (thedesigntools.site)."),
        "homepage": SITE,
        "topics": ["design-resources", "awesome-list", "design-tools", "developer-resources", "ui-design"],
    },
    "Awesome-Design-Resources-List": {
        "description": ("Awesome list of design tools, resources, articles and inspiration. "
                        "Fork kept by The Design Tools (thedesigntools.site)."),
        "homepage": SITE,
        "topics": ["design-resources", "awesome-list", "design-tools", "inspiration", "ui-design"],
    },
}
PIN_ORDER = ["thedesigntools.site", "design-resources-for-developers", "awesome-product-design"]

# Suggestion pipeline labels on the main repo (site workflow stages:
# submit -> in review -> approved/pay $1.99 -> listed, or declined).
MAIN_REPO_LABELS = [
    ("tool-suggestion", "2454FF", "Free tool suggestion via GitHub form — enters the site review queue, creates no listing"),
    ("forwarded", "71717A", "Forwarded to the site suggestion queue (tdt-sugg) — in curation review"),
    ("approved-pay", "076B43", "Approved on the site — maker invited to pay the one-time $1.99 Maker Verified listing"),
    ("listed", "171717", "Paid and published on thedesigntools.site as a Maker Verified listing"),
    ("declined", "B42318", "Declined in curation review — outcome + reason commented on the issue"),
]


def gh(*args, input_text=None):
    r = subprocess.run(["gh", *args], capture_output=True, text=True, input=input_text)
    if r.returncode != 0:
        raise RuntimeError(f"gh {' '.join(args)} failed: {r.stderr.strip()}")
    return r.stdout


def api(method, path, **fields):
    args = ["api", "-X", method, path]
    for k, v in fields.items():
        args += ["-f", f"{k}={v}"]
    return gh(*args)


def main():
    dry = "--dry-run" in sys.argv
    login = json.loads(gh("api", "user"))["login"]
    print(f"Active gh login: {login}")
    if login != OWNER:
        print(f"ABORT: log in as @{OWNER} first (gh auth login), or add it with `gh auth switch`.")
        return 2

    profile_md = open("github/profile-README.md", encoding="utf-8").read()

    plan = [
        f"PATCH /user  name='The Design Tools' location='European Union' bio={BIO!r} blog={SITE}",
    ] + [f"PATCH /repos/{OWNER}/{r}  description+homepage; PUT topics={m['topics']}" for r, m in REPOS.items()] + [
        f"Ensure public repo {OWNER}/{OWNER} exists; PUT contents README.md ({len(profile_md)} bytes)",
        f"Pin: {PIN_ORDER}",
        f"Labels on {OWNER}/thedesigntools.site: {[l for l, _, _ in MAIN_REPO_LABELS]}",
    ]
    print("\n".join(plan))
    if dry:
        print("\nDry run — nothing changed.")
        return 0

    api("PATCH", "/user", name="The Design Tools", location="European Union", bio=BIO, blog=SITE)
    for repo, meta in REPOS.items():
        api("PATCH", f"/repos/{OWNER}/{repo}", description=meta["description"], homepage=meta["homepage"])
        payload = json.dumps({"names": meta["topics"]})
        gh("api", "-X", "PUT", f"/repos/{OWNER}/{repo}/topics", "--input", "-", input_text=payload)
        print(f"  metadata+topics: {repo}")

    # Profile README special repo: <owner>/<owner>
    try:
        gh("api", f"/repos/{OWNER}/{OWNER}")
        exists = True
    except RuntimeError:
        exists = False
    if not exists:
        api("POST", "/user/repos", name=OWNER, description="Profile of The Design Tools — 853 hand-reviewed design tools with honest drawbacks, at thedesigntools.site",
            homepage=SITE, private="false", has_issues="false", has_wiki="false")
    fields = {"message": "Profile README", "content": base64.b64encode(profile_md.encode()).decode()}
    if exists:
        try:
            cur = json.loads(gh("api", f"/repos/{OWNER}/{OWNER}/contents/README.md"))
            fields["sha"] = cur["sha"]
        except RuntimeError:
            pass
    api("PUT", f"/repos/{OWNER}/{OWNER}/contents/README.md", **fields)
    print(f"  profile README: {OWNER}/{OWNER}")

    for name, color, desc in MAIN_REPO_LABELS:
        gh("label", "create", name, "--repo", f"{OWNER}/thedesigntools.site",
           "--description", desc, "--color", color, "--force")
        print(f"  label: {name}")

    # Pins (best-effort: GraphQL pin budget is 6)
    user_node = json.loads(gh("api", "user"))["node_id"]
    for repo in PIN_ORDER:
        try:
            node = json.loads(gh("api", f"/repos/{OWNER}/{repo}"))["node_id"]
            q = ("mutation($id: ID!) { addPinnedItem(input: { pinnedItemId: $id }) "
                 "{ pinnedItem { ... on Repository { nameWithOwner } } } }")
            print("  pinned:", gh("api", "graphql", "-f", f"query={q}", "-f", f"id={node}").strip()[:120])
        except RuntimeError as e:
            print(f"  pin skipped for {repo}: {e}")
    print("Done.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
