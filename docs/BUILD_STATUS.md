# Build Status — thedesigntools.site

**Last updated:** 2026-07-31
**Live URL:** https://thedesigntools.site
**Stack:** WordPress (Hostinger AI block theme) + a dedicated `Tool` post type + Code Snippets + ACF — built and maintained via the WordPress REST API

---

## Read this first: the architecture changed

The first version of this site stored every tool as a regular Post, with the price/description/pros-cons baked as literal text into the Gutenberg HTML. That was fast to build but painful to maintain by hand — no real fields, easy to corrupt, hard to bulk-edit.

**It has since been rebuilt properly.** Tools now live in a dedicated `Tool` post type with real, structured fields (price, URL, strengths, drawbacks, etc.), editable through normal WordPress admin screens — no HTML wrangling required. See "How to edit content" below.

---

## What's live now

| Item | Count |
|---|---|
| Published tools | 115 |
| Disciplines (top-level) | 9 |
| Subcategories | 37 |
| Persona tags | 10 |
| Pages | Home, All Tools (`/tools/`), About, Deals |

### Disciplines
Digital Product Design · Graphic Design · Physical Product Design · Architecture · Cross-Discipline & Workflow · **AI & Vibe Coding** · **Web Builders & No-Code** · **Design Systems & UI Kits** · **Learning & Certification**

The last four were added specifically for affiliate yield — AI coding tools, bootcamps/certifications, no-code site builders, and premium UI kits all run the most generous affiliate programs in this space (per your note: $50–300+ per certification conversion, 20–30% recurring on web-builder subscriptions, high-ticket one-time kit purchases).

---

## The data model

**Post type:** `tool` (REST base `/wp-json/wp/v2/tools`)
**Taxonomies:** `tool_category` (hierarchical — disciplines + subcategories), `tool_persona` (flat — who it's for)

**Fields on every tool** (real ACF fields, editable in the normal post editor sidebar under "Tool Details"):

| Field | Purpose |
|---|---|
| Short summary | 1–2 sentences, shown on cards |
| Price | Free-text display price, e.g. `$22.49/mo` |
| Pricing model | `free` / `freemium` / `subscription` / `one-time` / `quote` — drives the colored badge |
| Official website | Where "Visit" points by default |
| Affiliate / tracking URL | If set, overrides the official URL on the button |
| Discount code | Shows as an orange badge on the tool page when set |
| Platforms | Free text, e.g. `Web, Mac, Windows` |
| Why we recommend it | Paragraph |
| Strengths / Drawbacks | One per line → rendered as bulleted lists |

No content needs to be HTML. Everything above is a plain form field.

---

## How to edit content (day to day)

You now have three ways in, from fastest to most granular:

1. **Bulk spreadsheet editing** — *WP Sheet Editor* is installed and active. In `wp-admin`, look for **Sheet Editor → Tools** in the left sidebar. It shows every tool as a spreadsheet row (title, price, URL, etc.) — edit dozens of tools at once like Excel, no clicking into each post.
2. **Single-tool editing** — `wp-admin → Tools → All Tools → [pick one]`. The **Tool Details** panel (ACF, below the title) has plain form fields for everything. No blocks, no HTML.
3. **Admin list view** — `wp-admin → Tools` shows a sortable table (via Admin Columns) so you can scan price/discipline across the whole catalog at a glance.

**Adding a brand-new tool:** `Tools → Add New Tool`, fill in the title + Tool Details fields, assign a Discipline and at least one Persona, publish. It appears on the homepage's matching discipline section and the `/tools/` browse page automatically — no template or homepage edit needed.

**Adding a new discipline:** `Tools → Disciplines → Add New`. To have it appear on the homepage, add one more section block to the Home page (ask for this if you'd rather not touch it directly).

---

## Design system

Minimalist, Bauhaus/Material-influenced — heavy whitespace, DM Sans type, one accent per pricing tier, real favicon-based logos on every card. Structurally inspired by toools.design (category browsing, weekly-update framing) and gooddesign.tools (card proportions, tag chips, rounded logo tile) — visually its own thing.

**Colour**
| Token | Value | Use |
|---|---|---|
| `--ink` | `#171717` | Primary text, header CTA, footer bg |
| `--paper` | `#FFFFFF` | Cards |
| `--canvas` | `#F7F7F7` | Page background |
| `--accent` | `#2454FF` | Links, hover states |
| `--free` / `--free-bg` | green | "Free" price badge |
| `--deal` / `--deal-bg` | amber | "Deal" badge, discount banner |

**Card** — 44px rounded logo tile (auto-fetched via favicon service, or your featured image if you set one), price-model badge, title, 2-line description, price + arrow footer. Hover: lift + shadow.

**Everything is one snippet away.** All CSS lives in a single Code Snippet ("Design system (CSS + filters)") — edit it and the whole site restyles instantly, no theme files, no rebuild step.

---

## Where the code actually lives

Nothing here is in theme files — it's all stored in the WordPress database as **Code Snippets** (survives theme/plugin updates, editable from `wp-admin → Snippets`) and **block templates** (editable from the Site Editor).

| Piece | Where | Snippet/Template name |
|---|---|---|
| `Tool` post type, taxonomies, ACF fields | Code Snippet | "Tool post type, taxonomies & fields" |
| Card markup, single-tool layout, shortcodes | Code Snippet | "Tool rendering (cards, single, shortcodes)" |
| All CSS + browse-page filter JS | Code Snippet | "Design system (CSS + filters)" |
| Header (logo, nav) | Template part | `header` |
| Footer (4-column links) | Template part | `footer` |
| Single tool page | Block template | `single-tool` |
| Discipline / persona archive | Block template | `taxonomy-tool_category`, `taxonomy-tool_persona` |
| Homepage | Page | "Home" (id 34), built from `[tool_stats]` + `[tools_grid discipline="…"]` shortcodes |
| Full browsable directory | Page | "All Tools" at `/tools/`, uses `[tools_browse]` (live search + filter chips, no page reload) |

**Available shortcodes**, if you want to build a new page yourself in the block editor:
- `[tool_stats]` — the "N tools / N disciplines / Weekly" row
- `[tools_grid discipline="ai-vibe-coding" limit="8"]` — a card grid for one discipline
- `[tools_browse]` — the full searchable/filterable directory

A copy of everything above (with credentials stripped) is mirrored in [`scripts-wp/`](../scripts-wp/) in this repo for reference and disaster recovery.

---

## Plugins installed (all active)

| Plugin | Why |
|---|---|
| Advanced Custom Fields | Powers the Tool Details fields |
| Code Snippets | Holds all custom PHP (post type, rendering, CSS) — safer than editing theme files |
| Custom Post Type UI | Backup/alternate way to inspect the `tool` post type registration |
| WP Sheet Editor | Bulk spreadsheet editing of tools |
| Admin Columns | Sortable admin list view with custom fields as columns |
| Rank Math SEO | On-page SEO, sitemaps |
| Pretty Links | For cloaking affiliate URLs once tracking links are live (e.g. `/go/figma`) |
| Complianz | Cookie/GDPR consent banner |
| LiteSpeed Cache | Page caching (see caveat below) |

---

## Known gaps

1. **No real affiliate tracking links yet.** The "Affiliate / tracking URL" field exists and the button already prefers it over the official URL — it's just empty for now. Fill it in per-tool (or bulk via Sheet Editor) as programs get approved. Pretty Links is installed and ready for cloaking once you have real URLs.
2. **Newsletter band is presentational only.** Needs a Mailchimp/ConvertKit form wired into the dark CTA band on the homepage.
3. **No tool logos beyond auto-fetched favicons.** They look decent but a real uploaded logo (via the post's Featured Image) will always win — the code already prefers it when set.
4. **`/deals/` has no live discount codes yet**, just free-tier pointers and the partnership-priority list you asked to add.
5. **LiteSpeed cache serves stale HTML after content edits.** Purge cache in `wp-admin → LiteSpeed Cache → Toolbox → Purge All` after bulk edits, or it'll catch up within its normal TTL on its own.
6. **Complianz needs its setup wizard run once** (`wp-admin → Complianz`) to actually show a cookie banner — installing it via API doesn't complete the interactive config.

---

## Business plan — where this sits

Phase 0 (Setup) and Phase 1 (Content Seeding) are complete and now cover **9 disciplines / 115 tools**, including the four categories added specifically for affiliate economics.

**Immediate revenue path:**
1. Apply to affiliate programs for the highest-yield categories first — IxDF/Coursera/Designlab (education), Webflow/Framer (recurring revenue share), Cursor/Claude/v0 referral programs (AI), Untitled UI/Tailwind UI (one-time high-ticket kits).
2. As approvals land, fill in "Affiliate / tracking URL" per tool via Sheet Editor, and set up Pretty Links cloaked URLs (`/go/tool-name`) for cleaner sharing.
3. Publish the first editorial comparison post (see `CONTENT_CALENDAR.md`).
4. Wire the newsletter form.

**Next build priorities:**
1. Real affiliate links + Pretty Links cloaking
2. Newsletter integration
3. Uploaded logos for the highest-traffic tools
4. Live discount codes on `/deals/`
