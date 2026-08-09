# thedesigntools.site

A curated directory of design tools. Every tool is reviewed by hand and lists its
real drawbacks, not just its strengths.

**Live site:** https://thedesigntools.site
**Admin:** https://thedesigntools.site/wp-admin
**Contact:** hello@thedesigntools.site

**457 tools · 9 disciplines · 91 open source · ~€50/year to run**

---

## Start here

| File | What it's for |
|---|---|
| **[1-HOW-TO-EDIT.md](1-HOW-TO-EDIT.md)** | How to change anything on the site, mostly without touching code |
| **[2-BUSINESS-PLAN.md](2-BUSINESS-PLAN.md)** | Business model, traffic and revenue projections, roadmap |
| **[3-TODO-KANBAN.md](3-TODO-KANBAN.md)** | What to work on next |
| **[4-AI-HANDOFF.md](4-AI-HANDOFF.md)** | Paste this to any AI assistant doing maintenance |

If you're only editing content, you just need file 1.

---

## What's in this repository

This repo holds **documentation and reference copies** — not the running site.
The site itself is WordPress, hosted at Hostinger.

```
1-4*.md          The four guides above
scripts-wp/      Local copies of the live Code Snippets
                 (reference only — the live site is the source of truth)
content/         Source data used during the original build
docs/archive-*/  Superseded documentation from an earlier version
```

Editing a file in `scripts-wp/` does **not** change the live site. Deployment
goes through the Code Snippets REST API — see `4-AI-HANDOFF.md`.
