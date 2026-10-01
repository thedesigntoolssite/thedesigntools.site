# AI Models hub — build plan (`/ai-models/`)

Phase 0 audit + architecture. Written 1 Oct 2026. Updated as phases land.

---

## 1. What the repo actually is (audit findings)

| Question | Answer |
|---|---|
| Framework | **WordPress block theme.** No Next/React app, no build step for the site. All behaviour lives in **Code Snippets** (PHP) pushed to production over REST. |
| Rendering | Server-rendered PHP (shortcodes, `wp_head`, `the_content` filters). **Good for SEO out of the box** — no client-only rendering problem. |
| Routing | WordPress permalinks. Pages are real WP pages; CPTs use rewrite rules. |
| DB / ORM | `wp_posts` + `wp_postmeta` + `wp_options`. No ORM. Custom tables only where a snippet has created them. |
| Main API | WP REST API `/wp-json/wp/v2` + custom `tdt/v1/*` namespaces. Auth = Application Password (in `~/.zshrc`, verified working). |
| Cron | WP-Cron (`wp_schedule_event`), triggered by traffic. Existing precedent: snippet 31 refreshes pricing hourly. |
| Design tokens | `--ink --paper --canvas --line --accent --cta --solid --r --s-* --fs-* --font-sans/display/mono`, dark mode via `:root[data-theme="dark"]`. Owner: snippet **333** (Design system v2) in 3 CSS layers (`design-system-v2`, `ui-polish`, `coherence-patch`). |
| Nav | Snippet **392** "Header & footer links": menu JSON stored in option `tdt_site_links`, rendered into marker regions of the header template part via `render_block`. Desktop `group`/`link`/`button` items; mobile drawer with accordions. |
| Submit Tool flow | `[submit_tool_form]` (snippet 333/ui) → `wp_ajax(_nopriv)_tdt_submit_tool` → honeypot + `tdt_rate_limit_ok()` (snippet 14) + reCAPTCHA v3 **soft** flag (snippet 348) + optional Turnstile → stores a `tdt_submission` post (snippet 340) with `kind = tool|prompt|trend_image` → admin moderation queue with decision buttons → approval emails. |
| Admin/moderation | `tdt_submission` CPT queue (snippet 340), decision path `tdt_sub_process_decision()` is already generic. |
| Sitemap / robots | **Rank Math** (`/sitemap_index.xml`) + index-hygiene filters (snippet 367); IndexNow pings (snippets 12/403/339 — three coexisting keys, only use 12's); robots.txt filter in snippet 12 already allows AI crawlers. |
| llms.txt | Snippet **383** serves `/llms.txt`, `/llms-full.txt` and 7 other `.md` files monthly. `ai-models` is already in its page map. |
| Analytics | GA4 `G-DYG6RGNPFD`, consent-gated (13). Custom events via **`window.tdtTrack(name, params)`** (snippet 368), no-ops without consent. |
| Compare | Snippet **395** already runs `/compare/?a=&b=` for **tools**: picker + REST search + server-rendered `.tdt-tc` table. Shell reusable, data layer tool-specific. |
| Existing `/ai-models/` | WP **page ID 1319**, classic/block content holding `[ai_models]`, `[ai_models_open]`, `[ai_nav]`. Renderer = snippet **31** (45 KB): CPT `tdt_ai_model` (non-public), ACF fields, live LiteLLM pricing, HF open-weight list, hourly cron. |
| Deploy | `python3 scripts-wp/deploy_snippet.py --snippet <id> <file>` (backup → push → 8 health probes → LiteSpeed purge ×2 → rollback on failure). New snippets: `deploy_new_snippet.py --name … --file …`. |
| Local vs live drift | Diffed 1 Oct 2026: snippets **31, 392, 333, 395 are byte-identical** to live. **340 differs** (live is newer) — sync before editing. |

**Live data today:** 24 curated models + auto-discovered rows, 5 categories (`llm image video speech music`), pricing from LiteLLM (hourly), open models from Hugging Face. No providers, no plans, no capabilities, no cost-per-task, no detail pages, no compare, no submit-model form.

---

## 2. SEO blockers and how they are solved

| Risk | Status | Solution |
|---|---|---|
| Client-only rendering | **Not an issue** — everything is PHP shortcodes server-rendered. | Keep it that way: filters are a progressive enhancement over a fully rendered list. |
| Model detail pages need `/ai-models/{provider}/{model}/` under an existing page `/ai-models/` | Blocked by default permalinks | CPT registered with `rewrite => false`; **custom rewrite rules added at `top`** with reserved-prefix exclusions (`best|compare|submit|changelog|methodology|text|image|speech|music|video|provider…`). |
| Filter query-strings create infinite duplicates | High | Arbitrary `?filter` URLs output `noindex,follow` + canonical to the hub. Only curated landings (modality, best-of, compare pairs) are indexable. |
| Thin/duplicate content on generated pages | Medium | Every modality/best-of page gets unique intro copy, FAQ, top picks written by hand — no auto-generated doorway pages. |
| sitemap must include the CPT and sub-pages | Medium | CPT `show_in_sitemap`, Rank Math entry filter (snippet 367) must not drop them; custom `lastmod`. |
| Compare tables must be crawlable | Medium | `/ai-models/compare/{a}-vs-{b}/` server-renders a real `<table>`. The `?models=` picker is `noindex`. |
| LiteSpeed 7-day cache hides deploys | Known | Purge twice via `POST /wp-json/tdt/v1/purge` after every deploy (deploy script does it). |

---

## 3. Architecture decisions (and why)

1. **No new framework.** Everything ships as PHP snippets + vanilla JS + CSS on the existing stack. Justification: the site is 100% WP, SEO needs server HTML, and adding a Node app would fork auth, caching, deploy and design system for zero ranking benefit.
2. **Snippet layout** (blast-radius control, each deployable/rollback-able on its own):
   - **Snippet 31** (existing, extended): data model, cost engine, hub/listing/compare/detail rendering, pipeline, model submit form, JSON-LD. All functions `tdt_aim_*` / `tdt_aimc_*`.
   - **Snippet 392** (edited): v8 migration adds the top-level **AI Models** nav item + `badge` field support (desktop group + mobile).
   - **Snippet 333** (edited): badge CSS + hub/compare CSS layers.
   - **Snippet 340** (synced, then edited): `kind = model` in the submission queue.
   - **Snippet 383** (synced, then edited): llms.txt gains the AI-models link block.
3. **Storage: extend the existing CPT, don't invent a parallel schema.** 40–200 models does not need a fully normalised star schema in MySQL; it needs queryable meta. Mapping the requested "tables" onto WP:
   - `providers` → new **taxonomy `tdt_model_provider`** (non-hierarchical) + term meta (website, pricing page, docs, logo, country, affiliate). Gives free URL slugs for `/ai-models/{provider}/{model}/`.
   - `models` → `tdt_ai_model` post (now `public`, `rewrite => false`).
   - `capabilities` → post meta `aim_caps` (JSON keyed by modality).
   - `pricing_plans` → post meta `aim_plans` (JSON array of plan objects).
   - `task_cost_estimates` → **computed + transient-cached**, never hand-stored (stale cache is worse than no cache).
   - `quality_signals` → post meta `aim_quality` (JSON array, every entry has `source_url` + `verified_at`; editorial ratings live in a separate `kind: editorial` entry so benchmarks are never mixed with opinion).
   - `price_history`, `update_runs` → **two real custom tables** (append-only, need `ORDER BY`/`WHERE` and are the only genuinely relational data): `{$wpdb->prefix}tdt_model_price_history`, `{$wpdb->prefix}tdt_model_update_runs`. `dbDelta` on `init`.
   - `sources` → post meta `aim_sources` (JSON array) + raw snapshots written to `uploads/tdt-ai-models/snapshots/{run}.json`.
   - `submissions` → existing `tdt_submission` CPT, new `kind = model`.
4. **Filters are client-side over a server-rendered list.** With ≤200 models the full list is a few hundred KB of HTML — render it once, filter in JS with URL params reflected via `history.replaceState`, and `noindex` param variants. Shareable links still work (JS re-applies state on load); crawlers get the complete catalogue.
5. **Cost-per-task is the differentiator and lives in PHP** (single source of truth), with a thin JS mirror only for the interactive calculator's live recompute — actually: the calculator posts to a tiny public REST endpoint `tdt/v1/aim/cost` so **PHP stays the only implementation**. Unit tests run with local `php` CLI (PHP 8.5 available), no framework: `php scripts-wp/tests/test_cost_engine.php`.
6. **Compare**: pattern copied from snippet 395 (query-string picker + server-rendered table) but model-specific, with pre-generated `x-vs-y` URLs as the indexable surface.

### URL map

| URL | Implementation | Indexable |
|---|---|---|
| `/ai-models/` | existing page 1319, new content | yes |
| `/ai-models/{text,image,speech,music,video}/` | child page of 1319 + `[ai_models modality="…"]` | yes |
| `/ai-models/best/{use-case}/` | child page of `/ai-models/best/` + `[ai_models use_case="…"]` | yes |
| `/ai-models/{provider}/{model}/` | CPT single, custom rewrite (top, with exclusions) | yes |
| `/ai-models/compare/{a}-vs-{b}/` | custom rewrite → `[ai_model_compare]` server table | yes |
| `/ai-models/compare/?models=a,b,c` | child page + picker, `noindex,follow` | no |
| `/ai-models/submit/` | child page + `[ai_model_submit_form]` | yes |
| `/ai-models/changelog/` | child page + `[ai_model_changelog]` | yes |
| `/ai-models/methodology/` | child page, hand-written trust page | yes |
| `?modality=image&price=free&…` on hub | JS state, `noindex,follow`, canonical → hub | no |
| `/sitemap-ai-models.xml` | Rank Math CPT provider + entry filters | — |

---

## 4. Data schema (final)

**`tdt_ai_model` post meta** (extends existing `aim_*`):

```
aim_key        string   LiteLLM id (existing)
aim_category   string   llm|image|video|speech|music (existing — key never renamed; llm maps to URL slug "text")
aim_maker      string   display provider (existing)
aim_note       string   honest one-liner (existing)
aim_url        string   official URL (existing)
aim_price      string   manual price fallback (existing)
aim_open       bool     open weights (existing)
aim_slug_provider  string  provider slug (mirrors taxonomy, used by rewrite)
aim_modalities array    [text,image,speech,music,video] (a model may span several)
aim_status      string  active|beta|deprecated
aim_release     string  YYYY-MM-DD or ''
aim_license     string  license id
aim_commercial  bool|null  commercial use allowed (null = unknown → "Not disclosed")
aim_api         bool    API available
aim_web         bool    web app available
aim_free_tier   bool    freemium
aim_trial       bool
aim_watermark   bool|null  watermark on free tier
aim_privacy_trains bool|null  trains on your data
aim_privacy_optout bool|null  opt-out available
aim_enterprise  array   [sso,soc2,ip_indemnification]
aim_integrations array  [figma,adobe,canva,premiere,api,zapier,...]
aim_use_cases   array   slugs from the use-case vocabulary
aim_strengths   array   [str]
aim_limitations array   [str]
aim_specs       array   per-modality capability JSON (context, resolution, fps, voices…)
aim_plans       array   [{type,currency,price,period,unit,quota,overage,free_limits,watermark,commercial,source_url,verified_at,confidence}]
aim_quality     array   [{kind:benchmark|editorial,name,score,max,source_url,verified_at}]
aim_sources     array   [{url,type,fetched_at}]
aim_verified_at int     unix ts of last human/machine verification
aim_affiliate   bool    outbound link is affiliate
```

**Taxonomy `tdt_model_provider`** term meta: `website`, `pricing_page`, `docs_url`, `logo_id`, `country`.

**Tables**

```sql
tdt_model_price_history (id, model_id, snapshot JSON, changed_keys JSON, source, created_at)
tdt_model_update_runs   (id, source, mode[dry|live], started, ended, rows_changed, errors JSON, status)
```

**Task presets** (`tdt_aim_task_presets()` — editable constants, assumptions printed in the UI):

| Key | Preset | Assumption shown |
|---|---|---|
| `article_1000` | 1,000-word article | 200 in + 1,400 out tokens |
| `chat_100` | 100 chatbot messages | 100 × (500 in + 250 out) |
| `image_1` | 1 image @ 1024×1024 | per-image rate or image-token rate |
| `image_100` | 100 images | ×100 |
| `voiceover_1m` | 1 min voiceover | 750 characters |
| `transcribe_1h` | 1 h transcription | 3,600 s |
| `music_3m` | 3-minute track | 180 s or 1 track |
| `video_10s_1080p` | 10 s 1080p clip | 10 s |

Every estimate prints: unit → arithmetic → result, plus "estimates only — check the provider".

---

## 5. Components to build

**Shortcodes (all server-rendered):**
`[ai_models]` (hub/listing, attrs: modality, use_case, compare=1, view=cards|table), `[ai_model_card]`, `[ai_model_compare]`, `[ai_model_detail]` (attached via `the_content` on the CPT), `[ai_model_changelog]`, `[ai_model_submit_form]`, `[ai_model_cost_calculator]`, `[ai_model_methodology]`, `[ai_nav]` (existing switcher, kept).

**JS (one bundle, in-snippet):** filter engine + chips + URL sync, search (typo tolerance via normalized substring + synonym map), view toggle, sticky compare bar (max 4), calculator, mobile bottom-sheet.

**JSON-LD:** `BreadcrumbList` (site already has `tdt_get_breadcrumbs()`), `ItemList` (hub + modality), `SoftwareApplication` + `offers` (detail), `FAQPage` (where a real FAQ exists).

**Nav:** top-level "AI Models" link with `badge:"New"` (60-day expiry computed at render), mega dropdown children: Text / Image / Speech / Music / Video, **Compare models** (accent link), Best AI for… (top 4 use cases), Pricing changes, Submit an AI model. Mobile: accordion group, active state on any `/ai-models/*` URL.

---

## 6. Risks

1. **Rewrite conflicts** on `/ai-models/…` (page vs CPT vs child pages) — mitigated by `rewrite=>false` + `top`-priority rules + reserved-prefix exclusions + an integration check hitting every URL pattern after deploy.
2. **Snippet 340/383 drift** — must re-sync from live before editing (live wins).
3. **Price accuracy**: LiteLLM covers API rates only; seat-priced products (Midjourney, Runway, Suno) need manual plans with `source_url` + `verified_at`. Anything unverified renders **"Not disclosed"**.
4. **WP-Cron unreliability** — same as snippet 31: print the real "last checked" timestamp, add a REST "Refresh now", never promise an interval.
5. **HTML weight of the full list** — cap initial render to the curated set (~60), paginated with real `<a>` links beyond that.
6. **LLM-generated copy must be hand-reviewed** — same editorial standard as tool listings (state weaknesses out loud).

## 7. Assumptions (no questions asked, per instructions)

- Launch with **60 models** across 5 modalities; enough for a non-empty hub.
- Currency: USD base, client-side display toggle using a daily rate cached in an option (fallback: fixed rate + "indicative").
- No user accounts required for compare/save — favourites are `localStorage` first (membership auth snippet is undeployed).
- Affiliate links: only where the site already has an affiliate relationship; otherwise `rel="noopener nofollow"`. Full `nofollow sponsored` + disclosure only on true affiliates.
- "New" badge auto-expires 60 days after the nav migration date.
- No CAPTCHA redesign: reuse the site's existing reCAPTCHA soft-fail + Turnstile option pattern.
- Existing `[ai_models]` behaviour (auto-discovered "not reviewed yet" rows) is preserved but moved below the curated results.

---

## 8. Task checklist + estimates

| Phase | Scope | Est. | Status |
|---|---|---|---|
| 0 | Audit + this plan | 2h | ✅ done |
| 1 | URL map, child pages, nav item + badge, breadcrumbs, cross-links | 4h | pending |
| 2 | Data model: meta schema, provider taxonomy, 2 tables, admin fields, seed 60 models | 6h | pending |
| 3 | Listing + filters + search + cards/table + compare tool | 8h | pending |
| 4 | Cost-per-task engine + calculator + tests | 5h | pending |
| 5 | Model detail pages + price history + FAQ + JSON-LD | 5h | pending |
| 6 | Submit-a-model form + queue kind + moderation + CTAs | 4h | pending |
| 7 | 14-day pipeline, adapters, diff/review queue, changelog, IndexNow | 6h | pending |
| 8 | SEO: titles/meta, sitemap, llms.txt, robots, internal links, methodology | 4h | pending |
| 9 | Design/UX polish: modality colours, a11y, motion, empty/loading states | 4h | pending |
| 10 | Analytics events, tests, Lighthouse, launch checklist | 3h | pending |

**Total ≈ 51h.** Phases 1–2 are foundational; 3–5 are the product; 6–8 are growth surfaces; 9–10 are quality gates.

### Definition of done (per phase)
Each phase ends with: what shipped, files/snippets changed, how to test, open risks, next step, and a commit.
