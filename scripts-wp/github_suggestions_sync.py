#!/usr/bin/env python3
"""Bridge: GitHub tool suggestions -> the site's existing free suggestion queue.

Reads open issues labelled `tool-suggestion` in thedesigntoolssite/thedesigntools.site
(submitted via .github/ISSUE_TEMPLATE/submit-tool.yml) and forwards each new one to
the site's PUBLIC, unauthenticated suggestion endpoint:

    POST https://thedesigntools.site/wp-json/tdt-sugg/v1/submit
    {name, url, desc, email, category, submitter}   (email required)

No WordPress credentials are used anywhere — the endpoint is public by design.
It creates NO listing: the site reviews within ~5 days (owner can approve sooner
from the WP queue) and emails the decision to the address in the payload — exactly
like a site-form suggestion. Approval email carries the private $1.99 payment link;
that link is a signed token and must NEVER be pasted into a public GitHub comment.

Email routing (audit hardening 28 Dec 2026): the decision + private payment link go
straight to the submitter ONLY when the address is plausibly theirs — the maker
checkbox is ticked AND the email domain matches the tool's own domain. In every
other case (blank, personal-mailbox for a maker claim, domain mismatch) the decision
routes to the site's public contact inbox (hello@thedesigntools.site); the owner
comments the *outcome* (never the link) on the GitHub issue. This stops issue authors
aiming site decision mail (incl. approval tokens) at arbitrary victim addresses, and
stops token links being issued to impersonators of someone else's tool. Stage gates
are otherwise identical to the site: Submitted -> In review (forwarded) ->
Approved: pay $1.99 -> Listed, or Declined with the site's reason
(duplicate / offtopic / untestable / quality).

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
from urllib.error import HTTPError, URLError
from urllib.parse import urlparse

REPO = "thedesigntoolssite/thedesigntools.site"
ENDPOINT = "https://thedesigntools.site/wp-json/tdt-sugg/v1/submit"
CONTACT = "hello@thedesigntools.site"  # fallback decision address when issue has no email
EMAIL_RE = re.compile(r"^[^@\s]+@[^@\s]+\.[^@\s]+$")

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
    # Decision email routing (audit hardening): direct to submitter ONLY for a
    # maker whose email domain matches the tool's domain. Otherwise the site
    # inbox receives it and the owner relays the outcome on the issue —
    # never route approval tokens to unverified third-party addresses.
    # Affiliation must be the actually-ticked checkbox in its own form section,
    # not the phrase appearing anywhere (e.g. quoted inside the description).
    rel_section = field(body, "Your relationship to this tool")
    affiliated = bool(re.search(r"-\s*\[x\]\s*I am affiliated", rel_section, re.I))
    claimed = field(body, "Contact email (optional — public!)")
    host = (urlparse(url).hostname or "").lower()
    domain = claimed.rsplit("@", 1)[-1].lower() if claimed else ""

    def root(d):
        parts = d.split(".")
        return ".".join(parts[-2:]) if len(parts) >= 2 else d

    bare_suffixes = {"co.uk", "com.au", "co.nz", "com.br", "co.jp"}
    own_domain = bool(host and domain and EMAIL_RE.match(claimed or "")
                      and root(domain) == root(host)
                      and domain not in bare_suffixes and host not in bare_suffixes)
    email = claimed if (affiliated and own_domain) else CONTACT
    p = {"name": name[:120], "url": url[:300], "desc": full_desc,
         "email": email, "submitter": f"github:@{author}",
         "relationship": "maker" if affiliated else "iuse"}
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
                           "--state", "open", "--limit", "200", "--json",
                           "number,title,url,body,author,labels,createdAt,updatedAt"))
    new = [i for i in issues if "forwarded" not in {l["name"] for l in i["labels"]}]
    print(f"{len(issues)} open suggestion(s), {len(new)} not yet forwarded.")
    for issue in new:
        p = payload(issue)
        if not p["name"] or not p["url"] or len(p["desc"]) < 20:
            print(f"  #{issue['number']}: SKIPPED — issue form incomplete (name/url/desc).")
            continue
        print(f"  #{issue['number']} -> {json.dumps(p)[:240]}...")
        if not p["url"].lower().startswith("https://"):
            print(f"    WARNING: tool URL is not https:// ({p['url']}) — check it manually before trusting/forwarding.")
        if issue.get("createdAt") and issue.get("updatedAt") and issue["updatedAt"] != issue["createdAt"]:
            print(f"    WARNING: issue edited since creation (created {issue['createdAt']}, updated {issue['updatedAt']}) — re-check the fields above before forwarding.")
        if not args.forward:
            continue
        try:
            status, resp = post(p)
        except HTTPError as e:
            if e.code == 429:
                print("    POST 429 — site rate limit hit; stopping this run (unforwarded issues keep no label and will retry next run).")
                break
            print(f"    POST failed HTTP {e.code} — skipping this issue.")
            continue
        except URLError as e:
            print(f"    POST network error ({e.reason}) — skipping this issue.")
            continue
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
