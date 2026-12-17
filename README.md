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
| [docs/GITHUB-SUBMISSIONS.md](docs/GITHUB-SUBMISSIONS.md) | The two free GitHub forms, what costs money, agent submission and dashboard wiring |
- **[7-DESIGN-SYSTEM.md](7-DESIGN-SYSTEM.md)** — typography, colour, spacing and the design language. Read before changing anything visual.

If you're only editing content, you just need file 1 — or the Site Manual in
Notion, which covers the same ground more briefly.

---

## Free submissions vs paid listings

**Publishing a listing costs $1.99 once** at [`/submit-tool/`](https://thedesigntools.site/submit-tool/) — that is the only paid path. **Suggesting and requesting are free**, and no GitHub issue ever publishes a listing or charges anyone. Details: [docs/GITHUB-SUBMISSIONS.md](docs/GITHUB-SUBMISSIONS.md).

| Entry point (all **free**) | For | Where it lands |
|---|---|---|
| [`/suggest-tool/`](https://thedesigntools.site/suggest-tool/) (snippet 568) — "this tool exists, please list it" | Real tools missing from the directory | Private `tdt_suggestion` lead queue + TDT Dashboard. Approval emails the paid-listing link; nothing is published. Each row can hand a missing tool over to the board. |
| [`/design-tools-requests/`](https://thedesigntools.site/design-tools-requests/) — "I wish this existed" | Tools that do not exist yet | Public `tdt_request` board: votes, comments and developer commitments. |
| [GitHub: tool request](https://github.com/thedesigntoolssite/thedesigntools.site/issues/new?template=tool-request.yml) (`board-request`) — modelled on remade.wiki | Missing tools, GitHub-first and public | Maintainer label → public REST API → board; the workflow comments with the link. |
| [GitHub: tool suggestion](https://github.com/thedesigntoolssite/thedesigntools.site/issues/new?template=tool-suggestion.yml) (`tool-suggestion`) | Existing tools, AI agents welcome | Maintainer label → agent REST API → free lead queue. |

There is also an **internal form** in wp-admin: **Design Requests → New request (internal)** (`manage_options` only), for seeding a request on a designer's behalf. All entry points — free and paid — are grouped in the TDT Dashboard finder and summarised on its home screen.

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
