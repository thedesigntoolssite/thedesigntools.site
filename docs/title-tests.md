# Title / Meta / H1 Tests — Phase 1 (8 Oct 2026)

Constraints: title 50–60 chars, meta 140–160 chars, primary query leads, includes
"2026", matches intent. **Option A applied live** (column "Applied" tracks status).
Tool-CPT rows (Park UI, Sitepeel) are rendered by the `tdt_seo_title()` template —
per-page Rank Math is unsupported there, so the fix ships as the Phase 2 template
change; expected renderings are listed for verification after deploy.

URL rule: no slug was altered in Phase 1. If a slug ever changes, add a 301 in
`scripts-wp/snippet_redirects.php` (same deploy path as everything else).

## 1. Blender 5.2.1 (post 1444) — GSC "blender 5.2.1", 299 imp, pos 5.9, 5 clicks

Live defect: `<title>` ships truncated — "Blender 5.2.1: CUDA Driver Check and |
The Design Tools" (dangling "and"). Rank Math title was 62 chars, so the
`pre_get_document_title` safety net rebuilt it from the H1 and cut mid-phrase.

| | Title | Meta |
|---|---|---|
| Before | `Blender 5.2.1 Release Notes: What Changed and Who Should Upgrade` (62) | 140 chars, no year, focus kw `blender 5.2.1 release notes` |
| **A (apply)** | `Blender 5.2.1 CUDA Driver Check: Fix & Upgrade (2026)` (53) | `Blender 5.2.1 moves the CUDA driver minimum from 570 to 575. Check your driver version, see what changed, and decide whether you should upgrade now.` (148) + focus kw → `blender 5.2.1` |
| B (backup) | `Blender 5.2.1 Release Notes: CUDA Driver Minimum 575 (2026)` (59) | `Blender 5.2.1 is a narrow compatibility release for CUDA setups. What the note confirms, who should upgrade now, and who can wait.` |

H1 stays: `Blender 5.2.1: CUDA Driver Check and What to Fix`. Applied: ✅ verified live 8 Oct 2026

## 2. Webflow (post 11369) — GSC "webflow campaigns", 106 imp, pos 9.7

Note: the brief's slug `/webflow-campaigns-agencies-campaign-production/` does not
exist live; the ranking page is `/en/webflow-ai-pivot-agency-client-builds/`.
Google already associates it with "webflow campaigns", so the title is aligned to
the query. Manual check still required: body must support "campaign production"
claims (see `docs/data-to-verify.md`).

| | Title | Meta |
|---|---|---|
| Before | `Webflow AI Pivot for Agencies: What to Do Now` (47, no year, no query) | pivot-angled, 154 chars |
| **A (apply)** | `Webflow AI Pivot: Agency Campaign Production Guide 2026` (55) | `Webflow's AI pivot turns campaigns into agentic marketing. What agencies must change in client builds, pricing, and production workflows for 2026.` (146) + focus kw → `webflow campaigns` |
| B (backup) | `Webflow Campaigns for Agencies: AI Production Guide (2026)` (55) | `Running client campaigns on Webflow after the AI pivot: what changed, what to keep, and how to scope production work in 2026.` |

Applied: ✅ verified live 8 Oct 2026

## 3. No-signup hub (page 1215) — GSC "no sign ups", pos 7.4

Defects: Rank Math description **empty**; title count ("38") is static and unverified
against live `tool_no_signup` count. Frontend currently shows a snippet-generated
fallback desc — setting a manual desc takes precedence (non-`tools` page).

| | Title | Meta |
|---|---|---|
| Before | `38 No-Signup Design Tools You Can Use Right Now` (48) | EMPTY |
| **A (apply)** | `No-Signup Design Tools You Can Use Right Now (2026)` (51) | `Use these hand-reviewed design tools with no sign-ups and no login. Free in-house utilities plus curated picks, each with its honest drawbacks.` (143) |
| B (backup) | `No Sign-Ups, No Login: Design Tools That Just Work (2026)` (55) | `Skip the account wall. Hand-reviewed design tools that run in the browser with no sign-ups — free utilities and curated picks compared.` |

Follow-up (Phase 1B): replace the static count with a dynamic query + add visible
"Last Updated". ES counterpart `/es/sin-registro/` is a 404 — create as **draft**
translation for review (multilingual parity). Applied: ✅ verified live 8 Oct 2026

## 4. MCP Mechanical (post 1076) — 154 imp

| | Title | Meta |
|---|---|---|
| Before | `MCP for Mechanical Engineers: CAD Servers Reviewed` (48, no year) | 158 chars, no year |
| **A (apply)** | `MCP for Mechanical Engineers: Onshape and SolidWorks 2026` (57 — NOTE: must use `and`, not `&`. Rank Math escapes `&`→`&amp;` (+4 chars) before the `pre_get_document_title` length check, so the `&` version measured 61 chars and the safety net rebuilt the title from the H1, discarding the custom title. Same trap applies to any future title with `&`. Snippet follow-up: `html_entity_decode()` before `mb_strlen` in `snippet_seo.php`.) | `A practical 2026 review of MCP for mechanical engineers: CAD connectors, licences, platform limits, real use cases, and key engineering risks.` (142) |
| B (backup) | `Mechanical Engineers' MCP Guide: CAD Servers Compared 2026` (55) | keep current desc + ` in 2026` |

Applied: ✅ verified live 8 Oct 2026

## 5. MCP Design & Engineering hub (post 1068) — 81 imp

| | Title | Meta |
|---|---|---|
| Before | `MCP Servers for Design and Engineering: Honest Guide` (54, no year) | ~155 chars, no year |
| **A (apply)** | `MCP Servers for Designers and Engineers: CAD Guide 2026` (57 — `and` not `&`, same escaping trap as §4) | `Compare MCP servers for design and engineering in 2026, from official Figma and Onshape tools to risky community CAD plugins. Find the right starting point.` (156) |
| B (backup) | `MCP Servers for Design & Engineering Compared (2026)` (49 — short, use only if A truncates) | keep current desc |

Applied: ✅ verified live 8 Oct 2026

## 6. Pricing hub (page 9038) — high-intent pricing queries

Defect: title + desc say "**564** tools", live count is **629** (65 stale). Title also
runs past 60 chars, so Google truncates it.

| | Title | Meta |
|---|---|---|
| Before | `Design Tool Pricing 2026: What 564 Tools Cost in USD / GBP / CAD / AUD` (68) | `List prices for 564 design tools…` |
| **A (apply)** | `Design Tool Pricing 2026: What 629 Tools Really Cost` (52) | `List prices for 629 design tools side by side in USD with GBP / CAD / AUD guidance + VAT/GST notes. Free tiers marked, every price checked by hand.` (147) |
| B (backup) | `What 629 Design Tools Cost in 2026 (USD, GBP, CAD, AUD)` (52) | same as A |

Phase 2 follow-up: make the count dynamic (computed tag) so it can never rot again;
add anchor-linked per-tool pricing sections for `fontbase pricing` / `autodesk forma
price` / `procreate dreams price` style queries. Applied: ✅ verified live 8 Oct 2026

## 7. Tool template rows (Phase 2 — expected renderings, not Rank Math)

Pattern: `{Tool}: {Free/Paid/Freemium} {Category}, Pricing & Alternatives (2026)` —
description dynamically includes pricing model + target user + key drawback.

- Park UI A → `Park UI: Free UI Components, Pricing & Alternatives (2026)` (58)
- Sitepeel A → `Sitepeel: Free Heatmaps, Pricing & Alternatives (2026)` — price model
  to confirm from `tool_pricing_model` meta before deploy (see `data-to-verify.md`).
- US/UK spelling: color-utility titles/H1s carry both — e.g. `Color Palette Generator
  & Colour Contrast Checker` (hub/cross-links, URLs untouched).

## 8. ES parity (draft translations for reviewer)

- Pages with live ES versions (alternatives, utilities, home): mirror the EN change
  1:1 after reviewer sign-off.
- `/en/no-signup/` → ES draft `sin-registro` (does not exist; create as draft).
- Posts (Blender, Webflow, MCP) are EN-only — no ES target exists; no silent
  auto-translation. Log any new ES draft in `CHANGELOG-SEO.md`.
