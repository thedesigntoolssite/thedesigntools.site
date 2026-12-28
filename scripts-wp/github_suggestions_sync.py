#!/usr/bin/env python3
"""Bridge: GitHub tool suggestions -> the site's existing free suggestion queue.

Reads open issues labelled `tool-suggestion` in thedesigntoolssite/thedesigntools.site
(submitted via .github/ISSUE_TEMPLATE/submit-tool.yml) and forwards each new one to
the site's PUBLIC, unauthenticated suggestion endpoint:

    POST https://thedesigntools.site/wp-json/tdt-sugg/v1/submit
    {name, url, desc, email, category, submitter}   (email required)

No WordPress credentials are used anywhere — the endpoint is public by design.
It creates NO listing: the site AI-reviews within ~5 days and emails the decision;
approval sends the maker the paid ($1.99 Maker Verified) instant-listing link.

GitHub issues are public, so no private submitter email is collected there.
Forwarding therefore uses the site's public contact inbox (hello@thedesigntools.site)
as the decision address, with the GitHub issue URL + submitter handle inside `desc`,
so the decision lands in the owner inbox traceable back to the issue. The owner then
comments the outcome on the GitHub issue and moves it on the Projects board.

Usage:
    python3 scripts-wp/github_suggestions_sync.py             # dry-run: print payloads
    python3 scripts-wp/github_suggestions_sync.py --forward   # actually POST + label forwarded
Optional: --project-id PVT_... adds each forwarded issue to a GitHub Project board
(requires: gh auth refresh -h github.com -s project).

Successfully forwarded issues get the `forwarded` label, so re-runs never double-post.
"""
import argparse
import json
import re
import subprocess
import sys
import urllib.request

REPO = "thedesigntoolssite/thedesigntools.site"
ENDPOINT = "https://thedesigntools.site/wp-json/tdt-sugg/v1/submit"
CONTACT = "hello@thedesigntools.site"  # public site contact; decision email routing only

CATEGORY_SLUG = {
    "graphic design": "graphic-design",
    "digital product design": "digital-product-design",
    "ai & vibe coding": "ai-vibe-coding",
    "architecture": "architecture",
    "physical product design": "physical-product-design",
    "web builders & no-code": "web-builders-no-code",
    "design systems & ui kits": "design-systems-ui-kits",
    "learning & certification": "learning-certification",
    "cross-discipline & workflow": "cross-discipline-workflow",
}


def gh(*args):
    r = subprocess.run(["gh", *args], capture_output=True, text=True)
    if r.returncode != 0:
        raise RuntimeError(f"gh {' '.join(args)} failed: {r.stderr.strip()}")
    return r.stdout


def field(body, heading):
    m = re.search(rf"^###\s*{re.escape(heading)}\s*\n(.*?)(?=^###\s|\Z)", body, re.M | re.S)
    return m.group(1).strip() if m else ""


def payload(issue):
    body = issue["body"] or ""
    name = field(body, "Tool name")
    url = field(body, "Official website")
    cat_label = field(body, "Discipline").lower()
    desc = field(body, "What it does, and who it's for")
    drawback = field(body, "What's the catch?")
    pricing = field(body, "Pricing model (if you know it)")
    author = issue["author"]["login"]
    full_desc = (
        f"{desc}\n\nPricing model (per suggester): {pricing}.\n"
        f"Known drawback (per suggester): {drawback}\n"
        f"[GitHub suggestion by @{author}: {issue['url']}]"
    )[:2000]
    p = {"name": name[:120], "url": url[:300], "desc": full_desc,
         "email": CONTACT, "submitter": f"github:@{author}"}
    if cat_label in CATEGORY_SLUG:
        p["category"] = CATEGORY_SLUG[cat_label]
    return p


def post(p):
    req = urllib.request.Request(ENDPOINT, data=json.dumps(p).encode(),
                                 headers={"Content-Type": "application/json"}, method="POST")
    with urllib.request.urlopen(req, timeout=30) as r:
        return r.status, r.read().decode()[:300]


def add_to_project(project_id, issue_node_id):
    q = ("mutation($p: ID!, $c: ID!) { addProjectV2ItemById(input: { projectId: $p, contentId: $c }) "
         "{ item { id } } }")
    return gh("api", "graphql", "-f", f"query={q}", "-f", f"p={project_id}", "-f", f"c={issue_node_id}")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--forward", action="store_true", help="actually POST to the site endpoint")
    ap.add_argument("--project-id", default="", help="optional GitHub Project (PVT_...) node id")
    args = ap.parse_args()

    issues = json.loads(gh("issue", "list", "--repo", REPO, "--label", "tool-suggestion",
                           "--state", "open", "--json",
                           "number,title,url,body,author,labels"))
    new = [i for i in issues if "forwarded" not in {l["name"] for l in i["labels"]}]
    print(f"{len(issues)} open suggestion(s), {len(new)} not yet forwarded.")
    for issue in new:
        p = payload(issue)
        if not p["name"] or not p["url"] or len(p["desc"]) < 20:
            print(f"  #{issue['number']}: SKIPPED — issue form incomplete (name/url/desc).")
            continue
        print(f"  #{issue['number']} -> {json.dumps(p)[:240]}...")
        if not args.forward:
            continue
        status, resp = post(p)
        print(f"    POST {status}: {resp}")
        gh("issue", "edit", str(issue["number"]), "--repo", REPO, "--add-label", "forwarded")
        if args.project_id:
            try:
                add_to_project(args.project_id, issue["id"])
                print("    added to project board")
            except RuntimeError as e:
                print(f"    project add skipped: {e}")
    if not args.forward and new:
        print("\nDry run. Re-run with --forward to send these to the site suggestion queue.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
