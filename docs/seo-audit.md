# SEO Audit — Baseline (Phase 0, 8 Oct 2026)

Verified live via MCP (WebSensePro 2.9.3) + REST (auth-bridge, `tdt-editorial`) + curl.
GSC numbers below are the operator's (93 clicks / ~6k impressions, CTR ~1.5%).

## 0. Access mode

- **Mode: (A) Local repo + (B) SSH-less REST + (C) MCP — full write access. NOT read-only.**
- MCP endpoint `wsp-mcp/v1/mcp` v2.9.3 (session bug fixed since 2.6.8).
- REST: `/wp/v2/users/me` 200 (`tdt-editorial`, manage_options), `code-snippets/v1` 200,
  `tdt/v1/purge` 200. Scheduling, snippet deploys, template-part edits all unlocked.
- Rule: never edit `_elementor_data` in DB. PHP changes go via `scripts-wp/` +
  `deploy_snippet.py` (backup + health-check + rollback). SEO meta goes via Rank Math
  (`wsp_rankmath_update_seo`) or the `rank_math/frontend/*` filters in
  `scripts-wp/snippet_seo.php`. New content is created as **draft**.

## 1. Technical stack

| Layer | Live value |
|---|---|
| SEO plugin | **Rank Math SEO 1.0.279 only** (no Yoast/AIOSEO/SEOPress) |
| Multilingual | **Polylang 3.8.10** — **8 locales**, not 2: `en, es, de, fr, ja, pt, ta, zh` |
| Tool CPT | `tool`, `public`, `has_archive=false`, rewrite `/tools`, `show_in_rest=true`, `rest_base=tools` |
| Prompt CPT | `prompt`, `rest_base=prompts` |
| Taxonomies | `tool_category` (Disciplines → `/discipline`), `tool_persona` (→ `/for`), `tool_ecosystem` (→ `/ecosystem`), `tool_format` (→ `/format`), `prompt_category/discipline/tag` |
| Logic store | Code Snippets 3.10.2 (`scripts-wp/snippet_*.php` in repo); **do not deactivate `snippet_rest_auth_bridge.php`** |
| Cache | LiteSpeed Cache 7.9.1 + Cloudflare. Purge via `POST /wp-json/tdt/v1/purge` after every change, verify on plain URLs |
| Scale (REST `X-WP-Total`) | **629 tools / 122 prompts / 85 posts / 114 pages / 24 AI models / 88 trends** |

## 2. Canonical & hreflang

- `/` → 200 at `https://thedesigntools.site/en/home/` (localized canonical, correct).
- Canonicals present and correct on EN pages and language-neutral `/tools/*` URLs.
- **FAIL — zero `hreflang` tags sitewide** (checked `/en/tools/`, `/en/no-signup/`,
  `/tools/park-ui/`, `/en/blender-5-2-1-cuda-driver-check/`). Polylang is installed but
  emits no `hreflang`. Required: bidirectional `en_GB ↔ es_ES` at minimum (all 8 locales
  ideally). Fix in Phase 6 (small `wp_head` hreflang emitter or Polylang setting;
  snippet path, not DB).
- Tools are intentionally language-neutral (`/tools/<slug>/`, no `/en/` prefix) while
  posts/pages are localized (`/en/...`). hreflang therefore applies to posts/pages;
  tool parity across locales is out of scope by architecture.

## 3. Schema (view-source, 8 Oct 2026)

- Tool pages: `SoftwareApplication + Offer + Review + BreadcrumbList` (+`FAQPage` when price/drawbacks present). Good.
- Posts: `BlogPosting + BreadcrumbList`. First post-level `FAQPage` exists (Coursera post 12547).
- Archives: `ItemList` on `/en/tools/` — **but item URLs use non-localized `/tools/*`** (consistent with tool URL scheme, fine).
- Freshness: `datePublished/dateModified` present in JSON-LD. **Visible "Last Updated" dates on news/deals posts: missing** → Phase 1.

## 4. Count mismatches (all confirmed live)

| Surface | Says | Truth | Action |
|---|---|---|---|
| `/en/tools/` `<title>` | "Browse **600+**…" | 629 | round to stable value or compute; keep title stable, exact N in desc |
| `/en/tools/` meta | "Filter **629**…" | 629 | correct (computed live by `snippet_seo.php`) |
| `/en/no-signup/` title | "**38** No-Signup…" | verify live `tool_no_signup` count | make dynamic (Phase 1) |
| `/en/design-tool-pricing/` title+desc | "**564** Tools" | 629 | **stale by 65** → update to 629 / dynamic (Phase 1, done below) |
| Homepage pill/stats | check vs 629 | — | replace hardcoded with dynamic queries (Phase 1) |

## 5. Title/meta defects driving the CTR gap

1. **Blender post 1444 ships a truncated title**: `<title>Blender 5.2.1: CUDA Driver Check and | The Design Tools`
   — dangling "and". Cause: Rank Math title (62 chars) > 60 → `pre_get_document_title`
   (priority 20) rebuilds from H1 (46 chars, budget 42) → word-truncate leaves "and".
   At pos 5.9 this alone explains CTR 1.7%. Fix: Rank Math title ≤ 60 chars (Phase 1A).
2. **`/en/no-signup/` Rank Math description is EMPTY** (falls back to snippet-generated
   desc on the frontend). Focus keyword "no sign ups" matches the pos-7.4 GSC query but
   there is no hand-written snippet. Fix: write 140–160-char meta (Phase 1A).
3. **Brief URLs ≠ live URLs** (do not 301 blindly — verify first):
   - `/webflow-campaigns-agencies-campaign-production/` → **not found**; live equivalent is
     `/en/webflow-ai-pivot-agency-client-builds/` (11369).
   - `/prusa-back-to-school-deals-2026-buy-or-wait/` → **not found** anywhere (search + REST);
     never published or trashed. Needs new **draft** (Phase 5), not a redirect.
   - GSC queries "webflow campaigns" (pos 9.7) / "prusa back to school sale" (pos 7.5) therefore
     land on pages whose titles don't contain the query. Fix: retitle live equivalents toward
     the query OR publish the missing drafts — see `docs/title-tests.md`.
4. MCP posts (1076, 1068) rank (154/81 imp) with sound titles;Descriptions 150–160 chars, keep + add "2026".
5. Park UI (tool 618) / Sitepeel (tool 11341) are Tool CPT → titles come from the
   `tdt_seo_title()` template (`{Name} — {price} | The Design Tools`), not Rank Math.
   Per-tool CTR work = template change (Phase 2), not per-post Rank Math edits.

## 6. Multilingual parity (EN/ES)

- ES home exists (`/es/home-espanol/`); ES alternatives exist for figma/canva/photoshop/
  illustrator/sketch; ES utilities exist (favicon, palette, QR, image compressor).
- **Missing ES counterparts**: `/es/sin-registro/` → 404 (EN `/en/no-signup/` has no ES
  translation); no ES for `/open-source/`, `/design-tool-pricing/`, `/deals/`, posts.
  Posts are effectively EN-only. Parity work = translate the hub pages that exist in EN
  (draft-first) + mirror every Rank Math change below onto existing ES pages.
  New ES pages are created as **drafts for manual verification**.

## 7. Performance baselines (curl, cached edge, 8 Oct 2026)

| Template | HTTP | total | TTFB | size | scripts | CSS | ~DOM nodes |
|---|---|---|---|---|---|---|---|
| Home `/en/home/` | 200 | 0.13 s | 0.06 s | 287 KB | 50 | 13 | ~1040 |
| Tool `/tools/park-ui/` | 200 | 0.12 s | 0.06 s | 256 KB | 50 | 6 | ~680 |
| Archive `/en/prompts/` | 200 | 0.11 s | 0.05 s | 294 KB | 46 | 6 | ~890 |
| Blog `/en/blog/` | 200 | 0.51 s | 0.45 s | 266 KB | 47 | 6 | ~700 |

- TTFB ~0.06 s cached (matches the ~0.34 s historical uncached figure's direction).
- **AdSense/AdsByGoogle present on all 4 templates with only 2 `defer` attributes page-wide**
  → desktop render-blocking confirmed; defer AdSense/sponsor/modal scripts to interaction (Phase 6).
- Full Lighthouse Mobile+Desktop (Home/Tool/Prompts/Blog) still needs a human run with
  PageSpeed Insights; record in this file when done.

## 8. Sitemap / indexation surface

- `sitemap_index.xml` present: posts, pages, `tool-sitemap{1-4}`, `prompt-sitemap`,
  `tdt_job-sitemap{1-5}`, categories, `tool_category-*`. Tool coverage 629 across 4 shards.
- `?filter=` / `?discipline=` / `?category=` / `?pp=` parameter handling: check
  `snippet_index_hygiene.php` in Phase 4 (noindex,follow + clean canonicals).
- Duplicate in-house tool posts at `/screenshot-beautifier/` ("Make It Pretty" page 1219 +
  post) flagged 18 Sep 2026 — merge or unflag one (Phase 3).

## 9. Prioritized fix order (CTR-first)

1. Phase 1A Rank Math rewrites (Blender, no-signup, MCP×2, Webflow, pricing count) — this session.
2. hreflang emitter (Phase 6, small snippet).
3. Tool title template `{Tool}: {Free/Paid/Freemium} {Category}, Pricing & Alternatives (2026)` (Phase 2, snippet deploy).
4. Dynamic counters (no-signup, pricing, homepage) (Phase 1B/2).
5. Missing drafts: Prusa BTS 2026, Black Friday 2026, keyword-gap hubs (Phases 3/5, draft status).
