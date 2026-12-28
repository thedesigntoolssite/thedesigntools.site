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
import time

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
        # JSON body, NOT -f form fields: -f sends strings, and "false" for a
        # boolean field created the profile repo PRIVATE (audit 28 Dec 2026).
        payload = json.dumps({"name": OWNER, "description": "Profile of The Design Tools — 853 hand-reviewed design tools with honest drawbacks, at thedesigntools.site",
                              "homepage": SITE, "private": False, "has_issues": False, "has_wiki": False})
        gh("api", "-X", "POST", "/user/repos", "--input", "-", input_text=payload)
    content_b64 = base64.b64encode(profile_md.encode()).decode()
    if not exists:
        # Brand-new repo: initial commit straight to the default branch.
        payload = json.dumps({"message": "Profile README", "content": content_b64})
        gh("api", "-X", "PUT", f"/repos/{OWNER}/{OWNER}/contents/README.md", "--input", "-", input_text=payload)
    else:
        # main is branch-protected (audit 28 Dec 2026): branch -> PR -> merge.
        repo_path = f"/repos/{OWNER}/{OWNER}"
        main_sha = json.loads(gh("api", f"{repo_path}/git/ref/heads/main"))["object"]["sha"]
        branch = f"audit/profile-readme-{int(time.time())}"
        gh("api", "-X", "POST", f"{repo_path}/git/refs", "--input", "-",
           input_text=json.dumps({"ref": f"refs/heads/{branch}", "sha": main_sha}))
        body = {"message": "Profile README", "branch": branch, "content": content_b64}
        try:
            body["sha"] = json.loads(gh("api", f"{repo_path}/contents/README.md?ref={branch}"))["sha"]
        except RuntimeError:
            pass
        gh("api", "-X", "PUT", f"{repo_path}/contents/README.md", "--input", "-", input_text=json.dumps(body))
        pr = json.loads(gh("api", "-X", "POST", f"{repo_path}/pulls", "--input", "-",
                           input_text=json.dumps({"title": "Profile README (shopfront script)",
                                                    "head": branch, "base": "main",
                                                    "body": "Automated by scripts-wp/github_shopfront.py — main is PR-protected."})))
        gh("api", "-X", "PUT", f"{repo_path}/pulls/{pr['number']}/merge", "--input", "-",
           input_text=json.dumps({"merge_method": "merge"}))
    print(f"  profile README: {OWNER}/{OWNER}")

    for name, color, desc in MAIN_REPO_LABELS:
        gh("label", "create", name, "--repo", f"{OWNER}/thedesigntools.site",
           "--description", desc, "--color", color, "--force")
        print(f"  label: {name}")

    # Pins: GitHub's public API cannot pin repos (no addPinnedItem mutation) —
    # pin in the UI: Repositories tab -> hover a repo card -> pin icon.
    print(f"  pins are manual (UI only): {PIN_ORDER}")
    print("Done.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
