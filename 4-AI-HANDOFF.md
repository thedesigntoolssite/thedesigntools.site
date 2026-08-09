# 4 — AI Handoff Context

**Paste this whole file to any AI assistant that will do maintenance work on this
site.** It's written to be self-contained.

---

## The project

**thedesigntools.site** — a curated directory of 457 design tools across 9
disciplines. Monetised by affiliate links and sponsorship, driven by organic
search only. Run by one non-technical owner.

**The editorial rule that defines the product:** every tool lists its real
drawbacks, not just strengths. Never remove or soften this to inflate tool count.

---

## Stack

| Layer | What |
|---|---|
| Host | Hostinger, WordPress |
| Theme | Hostinger AI theme (barely used — all logic is in snippets) |
| Page builder | Elementor, with 15 custom native widgets |
| Fields | Advanced Custom Fields **FREE** — no PRO, no Repeaters, no Options Pages |
| Code | **Code Snippets plugin** — all custom PHP lives here, not in theme files |
| Cache | LiteSpeed |
| SEO | Rank Math |
| Email | Brevo (free tier) |
| Security | All-In-One Security (AIOS) only — Wordfence was removed Aug 2026 |
| Bulk editing | WP Sheet Editor |

**Never activate the Gutenberg plugin or "Ultimate Addons for Gutenberg."** They
crashed the entire site (every front-end page, 500 error) on 4 August 2026 — a
type mismatch between the Hostinger AI theme's `WebsiteBuilder` class and
Gutenberg's newer `theme.json` handling. The site doesn't need either: everything
is built in Elementor, not Gutenberg blocks. If someone activates them again,
deactivate both immediately via `POST /wp-json/wp/v2/plugins/{slug}` with
`{"status":"inactive"}` — that's the fix, don't debug the theme code.

---

## How to make changes

All custom code lives in the **Code Snippets** plugin and is deployed via its
REST API. There is no theme file to edit, no FTP, no build step.

```
POST https://thedesigntools.site/wp-json/code-snippets/v1/snippets/{id}
Body: {"code": "<php without opening tag>", "active": true}
Auth: WordPress application password (Basic auth)
```

Then purge the cache, or changes won't show:

```
POST https://thedesigntools.site/wp-json/tdt/v1/purge
```

### The snippets

| # | Name | Contains |
|---|---|---|
| 5 | Tool post type, taxonomies & fields | Tool CPT + ACF field definitions |
| 7 | Tool rendering | Cards, single-tool template, shortcodes, `/tdt/v1/browse` endpoint |
| 9 | Design system v2 | **All CSS**, mobile nav, discipline grid |
| 10 | SEO | Meta tags, structured data |
| 11 | Elementor widgets | The 15 custom widgets |
| 12 | Verification files | Search-engine ownership files |
| 13 | Google Analytics 4 | Consent-gated GA4 |
| 14 | Security hardening | Rate limiting, XML-RPC, headers |
| 15 | Editable content | `tdt_faq` and `tdt_alt` post types |

Local copies are in `scripts-wp/`. **They are copies, not the source of truth.**
The live site wins. Re-sync before assuming a local file is current.

---

## Content model

**`tool`** (457 posts) — the directory. ACF fields:
`tool_summary`, `tool_price`, `tool_pricing_model` (Free/Freemium/Paid/Quote),
`tool_open_source` (bool), `tool_license`, `tool_repo_url`, `tool_url`,
`tool_affiliate_url` *(takes priority over `tool_url` when set)*,
`tool_discount_code`, `tool_platforms`, `tool_why`, `tool_strengths`,
`tool_drawbacks`.
Plus homepage-placement toggles: `show_featured`, `show_partner_pick`,
`show_essential_ai`.
Taxonomies: `tool_category` (disciplines, front-end URL is `/discipline/{slug}/`)
and `tool_persona`.

**`tdt_faq`** (4 posts) — post title is the question; `faq_answer`, `faq_order`.

**`tdt_alt`** (19 posts) — open-source swap pairs. `alt_paid_name`,
`alt_paid_tool`, `alt_option_1/2/3` (all four are ACF `post_object` fields
pointing at real `tool` posts), `alt_note`, `alt_order`.

**`tdt_subscriber`** (14 posts) — newsletter signups.

---

## Five things that will waste your time if you don't know them

### 1. Never put `<script>` inside shortcode output
WordPress's `wpautop()` injects `<p>` and `<br>` tags into script blocks that
flow through `the_content`, silently breaking the JavaScript. **This has broken
this site three separate times.** Always register JS via a `wp_footer` action
instead. Snippet 7's `tools_browse` is the correct reference pattern.

There's a helper, `tdt_no_autop()`, for shortcodes that return HTML only — it
collapses whitespace outside `<script>` tags. Use it for markup-only shortcodes,
but it is not a substitute for moving scripts to `wp_footer`.

### 2. Custom fields need two things to appear in the REST API
Both are required, and missing either fails **silently** with no error:
- the post type needs `'custom-fields'` in its `supports` array
- each meta key needs `register_post_meta()` with `show_in_rest => true`

### 2b. Card and discipline colours are computed, not stored
There is no colour field anywhere. PHP emits an integer hue as an inline
`style="--tint:N"`, and the CSS builds the pastel with
`hsl(var(--tint) …)` in `.tdt-card__cover` / `.tdt-disc-card__mono`.

Two *different* strategies, deliberately — don't unify them:
- **Tool cards** (`tdt_tool_hue()`): `crc32(slug) % 360`. Across 450+ tools a
  hash distributes fine, and keying on the slug keeps a tool's colour stable
  across pagination. A random hue would make cards appear to change colour
  while browsing, which reads as a bug.
- **Discipline tiles**: hue by *rank* — `index * (360 / count)`, ordered by
  `term_id`. Hashing was tried and rejected here: with only nine items it put
  five in the greens. Golden-angle stepping was also tried and still produced
  35°/51° and 343°/358° pairs. Even division is the only approach that
  guarantees separation at this small a count.

If you change the saturation/lightness, re-check contrast **across all hues**,
not just the one on screen. The current worst case is 5.68:1 (hue 80, the olive
band); the text colour `hsl(var(--tint) 55% 27%)` is what keeps every hue past
4.5:1. White-on-gradient failed this at the lighter hues, which is why the tiles
use dark ink on pastel rather than the reverse.

### 2c. Tool logos come from a two-service fallback chain
No logo files are stored. `tdt_logo_url()` builds a DuckDuckGo icon URL from the
tool's domain; `tdt_logo_url_alt()` builds a Google one. The card's `img`
`onerror` tries DuckDuckGo → Google → letter monogram.

Both services are needed. DuckDuckGo wins on most modern domains where Google
301s to a generic globe, but it fails **silently** on others — `adobe.com` and
`color.adobe.com` return `200 OK` with a **zero-byte body**, which decodes as a
broken image, not a 404. That silently put all twelve Adobe tools on the letter
monogram. Google covers exactly those. With both, `/tools/` renders 48/48 real
logos.

Don't "simplify" this to one service, and don't try to resolve the chain
server-side — that would mean an HTTP request per tool per render.
A featured image on the Tool post always wins over both.

### 3. ACF is the FREE version
No Repeater fields. No Options Pages. Don't design a solution around them. The
established pattern here is: when you need repeating content, create a small CPT
with an order field, exactly like `tdt_faq` and `tdt_alt`. The owner has
explicitly rejected paying €149/yr for ACF PRO.

### 4. Always verify writes — don't trust a 200
A REST POST returning `200` with an `id` does **not** mean the meta saved. It's
happened here. `GET` the object back with `context=edit` and check the actual
field values before reporting success.

### 5. LiteSpeed caches aggressively
It caches some authenticated REST GET responses even when the response sends
`Cache-Control: no-store` — the response header showed `x-litespeed-cache: hit`
regardless. If a change "didn't work" via the API, don't trust a re-GET: add
`-H "Cache-Control: no-cache"` and a `?_=<timestamp>` cachebuster to the request
before concluding something failed, and purge (`POST /wp-json/tdt/v1/purge`)
after any write.

### 6. Code Snippets' own REST DELETE is unreliable
`DELETE /wp-json/code-snippets/v1/snippets/{id}` sometimes 500s, and sometimes
returns `204` without actually deleting the row (confirmed both, same plugin
version, same session). Don't trust either response — verify with a
cache-busted GET afterward. If it's still there, delete straight from the
database instead: the table is `wp_snippets`, e.g.
`$wpdb->query("DELETE FROM {$wpdb->prefix}snippets WHERE id = {$id}")`, run once
through a temporary snippet's own REST route, then delete that temporary
snippet's row the same way (it can delete its own row — the DELETE happens after
the current request's PHP has already loaded).

### 7. When a page 500s, WordPress's own error handler hides the real cause
The visitor sees a generic "WordPress › Error" page, and by default nothing gets
logged to the file `WP_CONTENT_DIR . '/debug.log'` (WP_DEBUG_LOG is off) or to
the visible Hostinger error log — a fatal on 4 Aug 2026 left literally nothing
in either. To get the real `Uncaught TypeError`/message/file/line, register a
`shutdown` action at **global** scope (so it runs on every request type) that
checks `error_get_last()` for `E_ERROR`/`E_PARSE`/etc. and writes it to a
WordPress option, then read that option back over REST:

```php
add_action( 'shutdown', function () {
	$e = error_get_last();
	if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR ), true ) ) {
		update_option( 'tdt_last_fatal', $e, false );
	}
}, 0 );
```
Then load the broken page once and `GET` the option via a REST route. This is
what found the Gutenberg/theme incompatibility in about two minutes flat —
reading through theme code blind would have taken far longer.

---

## Hard constraints — do not violate

1. **Never expose the owner's personal email or name** anywhere public. The only
   public contact address is `hello@thedesigntools.site`. This has been stated
   repeatedly and a privacy sweep was already done.
2. **Never add a paid service or subscription.** Total running cost is ~€50/year
   and that is a deliberate strategic choice. Always find the free path. ACF PRO
   was rejected on these grounds.
3. **No paid advertising.** Organic acquisition only.
4. **Prefer visual editing over code.** The owner is non-technical and finds PHP
   editing genuinely difficult. If a routine content change requires editing code,
   that's a bug in the design — move it into a CPT or an Elementor widget instead.
   This is why `tdt_faq` and `tdt_alt` exist.
5. **Don't dilute the editorial standard.** Real drawbacks on every tool. Nobody
   pays to be listed; sponsored placements are labelled and visually separate.
6. **Never activate the Gutenberg plugin or "Ultimate Addons for Gutenberg."**
   See §6/Stack above — it crashed the whole site once already.

---

## Working style the owner has confirmed

- Explain in plain language, not jargon. Assume no PHP knowledge.
- Verify things actually work rather than assuming — check the rendered page, not
  just that the code deployed.
- Flag stale or incorrect tool data proactively (an Affinity Designer/Photo entry
  was wrong and needed consolidating).
- Don't ask permission for reversible local work; do ask before anything that
  affects the live site in a hard-to-undo way.

---

## Current state and what matters next

**Built and working:** 457 tools, search and filtering, SEO, structured data,
consent-gated analytics, security hardening, newsletter, submission form,
`/open-source/` landing page, full visual editability.

**Not started:** monetisation. Zero affiliate programs joined, zero affiliate
links populated, zero real discount codes, ~zero traffic, 14 subscribers, €0
revenue.

**The bottleneck is not the product — it is traffic and affiliate setup.** If
asked "what should I work on?", the answer is almost always: affiliate program
signups, or comparison articles (*X vs Y*) that link back to `/open-source/`.
Adding more tools is not the constraint.

See `3-TODO-KANBAN.md` for the live task list and `2-BUSINESS-PLAN.md` for
strategy and projections.
