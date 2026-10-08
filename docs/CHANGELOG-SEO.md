# SEO Changelog (8 Oct 2026 →)

Concise per-phase log. Full baselines: `docs/seo-audit.md`. Title variants:
`docs/title-tests.md`. Unverified facts: `docs/data-to-verify.md`.

## Phase 0 — Discovery & baseline (8 Oct 2026, live-verified)

- Access: full write (MCP 2.9.3 + REST `tdt-editorial` + local repo). Not read-only.
- Stack: Rank Math 1.0.279 (only SEO plugin); Polylang 3.8.10 with **8 locales**
  (`en es de fr ja pt ta zh`) — brief assumed EN/ES only.
- Scale (REST): 629 tools / 122 prompts / 85 posts / 114 pages / 24 AI models / 88 trends.
- Canonicals OK (root → `/en/home/`). **hreflang: zero tags sitewide** → fix queued (Phase 6 snippet).
- Schema OK: SoftwareApplication+Offer+Review+BreadcrumbList (tools), BlogPosting (posts).
- Counts: `/design-tool-pricing/` said 564 (truth 629) — fixed Phase 1A. `/en/tools/`
  title "600+" vs desc 629 — queued (Phase 1B/2, keep title stable).
- Brief-URL mismatches (no blind 301s): `/webflow-campaigns-…/` and
  `/prusa-back-to-school-…/` do not exist live; ranking equivalents documented in
  `seo-audit.md` §5. Prusa BTS 2026 needs a new **draft** (Phase 5).
- Phase-3 ask "create Architectural Visualization / BIM hubs" is partially DONE already:
  `/en/architectural-visualization-software/` (9034) and
  `/en/bim-model-checking-software/` (9035) are published with 2026 query-led titles.
  Do not duplicate — enhance instead.
- Perf baseline (cached edge): TTFB ~0.06 s; pages 250–290 KB; 46–50 scripts;
  AdSense on all templates with ~2 defers → defer-to-interaction queued (Phase 6).
- Multilingual gap: `/es/sin-registro/` 404 (no ES no-signup); posts EN-only.

## Phase 1A — Title/meta overhaul, Option A applied + verified live (8 Oct 2026)

No slugs changed → no redirects needed. All via Rank Math (no DB JSON edits).
Cache purged (`tdt/v1/purge`) after each batch; verified on plain URLs.

| Page | Before → After (title) | Desc | Status |
|---|---|---|---|
| 1444 Blender CUDA | truncated "…Check and \| …" (62) → `Blender 5.2.1 CUDA Driver Check: Fix & Upgrade (2026)` (53), kw→`blender 5.2.1` | 148 chars | ✅ live |
| 11369 Webflow | no query/year (47) → `Webflow AI Pivot: Agency Campaign Production Guide 2026` (55), kw→`webflow campaigns` | 146 | ✅ live |
| 1215 no-signup | static "38" (48) + EMPTY desc → `(2026)` (51) + 143-char desc | 143 | ✅ live |
| 1076 MCP mech | no year (48) → `…Onshape and SolidWorks 2026` (57). NOTE: `&` version measured 61 chars post-escape and was silently rebuilt from H1 — always use `and` in titles | 142 | ✅ live (2nd attempt) |
| 1068 MCP hub | → `MCP Servers for Designers and Engineers: CAD Guide 2026` (57, `and` not `&`) | 156 | ✅ live |
| 9038 pricing | stale "564" + 68 chars → `Design Tool Pricing 2026: What 629 Tools Really Cost` (52) + 629 in desc | 147 | ✅ live |

Follow-ups: (1) snippet fix — `html_entity_decode()` before `mb_strlen` in
`snippet_seo.php::pre_get_document_title` so `&` titles stop self-destructing;
(2) dynamic counters (no-signup, pricing, homepage pill); (3) ES draft `sin-registro`;
(4) tool title template `{Tool}: {Free/Paid/Freemium} {Category}, Pricing & Alternatives (2026)` (Phase 2).

## GSC tracking roadmap (operator runs in GSC — needs human: URL Inspection)

- Week 0 (now): Request indexing for the 6 URLs above (none requested yet per 8-SEO-STRATEGY §2.6).
- Week 2 target: Blender CTR 1.7%→3%+ (pos ~6); "no sign ups" CTR lift from new snippet;
  pricing page stops truncating. Compare pre/post in Performance → Pages.
- Week 6 target: overall CTR 1.5%→2.5%+; mobile holds ≥8%; average position 20–40 → 15–30
  on retitled pages. Desktop CTR (0.7% @ pos ~40) moves only with ranks — needs the
  Phase 3 hubs + internal links, not titles alone.
- Manual: submit `sitemap_index.xml` if not done; Bing Webmaster Tools import; keep
  publishing cadence (queue ends 20 Dec 2026 — replenish late Nov).

## Next: Phase 1B/2 queue (not started)

- `tdt_seo_title()` tool-branch rewrite to the `{Tool}: {model} {Category}, Pricing & Alternatives (2026)` pattern + drawback-aware descriptions. Deploy path:
  edit `scripts-wp/snippet_seo.php` (first confirm repo copy matches live snippet 10),
  verify brackets, `deploy_snippet.py --snippet 10`, probe Park UI/Sitepeel/FontBase.
- hreflang emitter (EN↔ES min, 8-locale ideal) via `wp_head`, Polylang-aware.
- Dynamic counters + visible "Last Updated" on news/deals + `dateModified` check.
- Phase 3: keyword-gap drafts (Arch Viz/BIM exist — build the missing 5: no-code
  builders, whiteboards, product-design directory, Morpholio Trace alts, open-source
  retitles) — all as **drafts**. Duplicate consolidation (`screenshot-beautifier`).
- Phase 4: prompts audit from live 122 (no `docs/prompts-audit.csv` in repo — generate
  from REST first), excerpts on `/prompts/`, noindex paginations.
- Phase 5: Prusa BTS 2026 draft + Black Friday 2026 draft hub + release-watch cron spec.
- Phase 7: llms.txt refresh (agent-files refresh cadence), REST tools endpoint check,
  maker badges + `docs/outreach/targets.csv`.
