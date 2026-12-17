# thedesigntools.site

A curated directory of design tools. Every tool is reviewed by hand and lists its
real drawbacks, not just its strengths.

**Live site:** https://thedesigntools.site
**Admin:** https://thedesigntools.site/wp-admin
**Contact:** hello@thedesigntools.site

**499 tools · 9 disciplines · 117 open source · 6 built in-house · ~€50/year to run**

---

## Start here

**Day-to-day planning lives in Notion:**
**[The Design Tools — Project HQ](https://app.notion.com/p/3b7c84d8df1e81de85d6c6910a1d99dc)**
— roadmap, task board, business plan, and a plain-language site manual.

**Technical docs live in this repo, next to the code:**

| File | What it's for |
|---|---|
| **[1-HOW-TO-EDIT.md](1-HOW-TO-EDIT.md)** | How to change anything on the site, mostly without touching code |
| **[4-AI-HANDOFF.md](4-AI-HANDOFF.md)** | Paste this to any AI assistant doing maintenance — includes known bugs and traps |
| [2-BUSINESS-PLAN.md](2-BUSINESS-PLAN.md) | Pointer to Notion + the permanent short version |
| [3-TODO-KANBAN.md](3-TODO-KANBAN.md) | Pointer to the Notion task board |
| [5-INSPIRATIONS.md](5-INSPIRATIONS.md) | Reference sites for design/UX, with what to take from each |
| [6-CONTENT-CALENDAR.md](6-CONTENT-CALENDAR.md) | The next 12 articles, one per week through November |
| [docs/DESIGN-TOOLS-REQUESTS.md](docs/DESIGN-TOOLS-REQUESTS.md) | Architecture, schema, API, security and tests for the Design Tools Requests opportunity board |
- **[7-DESIGN-SYSTEM.md](7-DESIGN-SYSTEM.md)** — typography, colour, spacing and the design language. Read before changing anything visual.

If you're only editing content, you just need file 1 — or the Site Manual in
Notion, which covers the same ground more briefly.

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
