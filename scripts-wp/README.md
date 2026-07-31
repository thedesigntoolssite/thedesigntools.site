# scripts-wp/

Scripts used to build and maintain thedesigntools.site via the WordPress REST API. All require `WP_APP_PASSWORD` set in the environment (an Application Password from `wp-admin → Users → Profile → Application Passwords`) — never hardcoded.

```bash
export WP_APP_PASSWORD="xxxx xxxx xxxx xxxx xxxx xxxx"
python3 scripts-wp/some_script.py
```

## Current architecture (v2 — the live one)

- **`snippet_cpt.php`** — registers the `tool` post type, `tool_category` / `tool_persona` taxonomies, and the ACF "Tool Details" field group. Deployed as a Code Snippet named "Tool post type, taxonomies & fields" in `wp-admin → Snippets`.
- **`snippet_ui.php`** — card markup, single-tool page layout, and the `[tools_grid]` / `[tools_browse]` / `[tool_stats]` / `[tools_archive]` / `[tools_subnav]` shortcodes. Deployed as "Tool rendering (cards, single, shortcodes)".
- **`snippet_css.php`** — the entire design system (colors, type, card/grid/single-page styling) plus the vanilla-JS search/filter behind `[tools_browse]`. Deployed as "Design system (CSS + filters)".
- **`push_snippet.py`** — uploads a snippet inactive, activates it, checks the site still returns HTTP 200, and rolls back automatically if not. Use this for any future snippet changes rather than editing directly in wp-admin blind.
- **`migrate.py`** — one-time migration that moved tools from generic `post`s (v1) into the `tool` CPT with real structured fields. Kept for reference; do not re-run against the live site.
- **`subcategories.py`** (now in `archive-v1-posts-based/`, redacted) — original subcategory creation; superseded by the taxonomy setup inside `snippet_cpt.php` + the reassignment logic in `migrate.py`.
- **`add_revenue_cats.py`** — added the four affiliate-focused disciplines (AI & Vibe Coding, Web Builders & No-Code, Design Systems & UI Kits, Learning & Certification) and their initial tools.
- **`fix_prices.py`** — one-time cleanup of vague "Premium"/"Free-Premium" pricing text into real figures + correct pricing-model badges.
- **`rebuild_pages.py`** — rebuilds the Home page (discipline sections via `[tools_grid]`) and the `/tools/` browse page (`[tools_browse]`). Re-run this after adding/renaming a discipline.

**The source of truth for what's actually deployed is the live site's Snippets and Templates**, not these files — if you edit CSS/PHP live in `wp-admin → Snippets`, come back and update the matching file here so they don't drift.

## `archive-v1-posts-based/`

The original build: 82 tools stored as regular WordPress Posts with data baked into Gutenberg HTML comments, parsed back out by regex in `migrate.py`. This was hard to maintain by hand (no real fields, easy to corrupt via stray CSV commas — see the `fix_broken.py` repair script) and has been fully superseded. Kept only for history; none of it should be re-run against the live site.

## Typical maintenance tasks

**Add one tool by hand:** just use `wp-admin → Tools → Add New Tool` — no script needed, see `docs/BUILD_STATUS.md`.

**Bulk import many tools from a CSV:** write a small script following the pattern in `add_revenue_cats.py` — POST to `/wp-json/wp/v2/tools` with `tool_category`, `tool_persona`, and a `meta` object for the ACF fields (`tool_price`, `tool_pricing_model`, `tool_url`, `tool_summary`, `tool_why`, `tool_strengths`, `tool_drawbacks`, `tool_discount_code`, `tool_affiliate_url`, `tool_platforms`).

**Change the design:** edit `snippet_css.php` here, then deploy with `push_snippet.py` (it health-checks and rolls back on failure) — or just edit live in `wp-admin → Snippets → Design system (CSS + filters)` and copy the result back into this file afterward.

**Add a new discipline:** create the term via `POST /wp-json/wp/v2/tool_category`, then re-run (an updated version of) `rebuild_pages.py` to add its homepage section.
