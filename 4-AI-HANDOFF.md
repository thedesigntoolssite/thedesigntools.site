# 4 — AI Handoff Context

**Paste this whole file to any AI assistant that will do maintenance work on this
site.** It's written to be self-contained.

---

## The project

**thedesigntools.site** — a curated directory of 499 design tools across 9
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
| Page builder | Elementor, with 19 custom native widgets |
| Fields | Advanced Custom Fields **FREE** — no PRO, no Repeaters, no Options Pages |
| Code | **Code Snippets plugin** — all custom PHP lives here, not in theme files |
| Cache | LiteSpeed |
| SEO | Rank Math |
| Email | Brevo (free tier) |
| Security | All-In-One Security (AIOS) only — Wordfence was removed Aug 2026 |
| Bulk editing | WP Sheet Editor |

**Never activate the Gutenberg plugin, "Ultimate Addons for Gutenberg"/Spectra,
or Kadence Blocks.** (Kadence was found active but unused on 14 Aug 2026 — 0
pages, 0 posts — and deactivated. It is the same class of plugin and slipped
past the rule because its name does not contain "Gutenberg".) They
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
| 329 | Tool rendering (discipline switcher) | **ACTIVE.** Cards, single-tool template, shortcodes, `/tdt/v1/browse` endpoint, discipline switcher, and the **Sponsored Placements** engine: `tdt_ad_slots()` / `tdt_ad_tool_for()` read option `tdt_ad_slots` (`show_featured` / `show_essential_ai` → `{tool_id, show_open}`); `curated_section` injects the sponsored card after the 3rd organic card. Admin screen: **Tools → Sponsored Placements** (`tdt_ads_screen`). Deploy via `deploy_snippet.py --snippet 329 scripts-wp/snippet_ui.php`. |
| 322 | Elementor widgets (SVG category tiles) | **ACTIVE.** 19 custom widgets + Editable Sections. Deploy via `deploy_snippet.py --snippet 322 scripts-wp/snippet_elementor.php`. |
| 333 | Design system v2 (SEO components) | **ACTIVE.** **All CSS**, mobile nav, discipline grid, SVG tiles. Deploy via `deploy_snippet.py --snippet 333 scripts-wp/snippet_css_v2.php`. |
| 10 | SEO | Meta tags, structured data |
| 7 / 9 / 11 | Tool rendering / Design system / Elementor widgets | **STALE, INACTIVE copies** — do not deploy here. The live set is 329 / 333 / 322; re-sync repo files from those ids before deploying. |
| 12 | Verification files | Search-engine ownership files |
| 13 | Google Analytics 4 | Consent-gated GA4 — storage key is now `tdt_consent` (shared with AdSense; renamed 30 Aug 2026 so returning visitors re-consent once with copy that covers ads); accept also grants `ad_storage` etc. Banner copy mentions clearly-labelled ads. |
| 335 | Google AdSense (consent-gated) | Loader (`adsbygoogle.js?client=ca-pub-5640810074240195`) injected into `<head>` only when `localStorage.tdt_consent === 'granted'`. No ad units yet: owner enables Auto ads or adds manual `<ins>` units in the AdSense dashboard. Repo copy: `scripts-wp/snippet_adsense.php`. |
| 14 | Security hardening | Rate limiting, XML-RPC, headers |
| 15 | Editable content | `tdt_faq` and `tdt_alt` post types |
| 22 | Backup status helper | Read-only view of what UpdraftPlus has written to disk |
| 23 | Anti-scraping & bot hardening | REST lockdown, browse rate limit, bad-bot blocking |
| 24 | Affiliate link automation | `tdt_outbound_url()`, domain rules, admin screen |

Local copies are in `scripts-wp/`. **They are copies, not the source of truth.**
The live site wins. Re-sync before assuming a local file is current.

---

## Content model

**`tool`** (499 posts) — the directory. ACF fields:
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

**`tdt_partner`** (2 posts) — referral/affiliate partners the owner personally
holds (Fiverr, Hostinger). `partner_tagline`, `partner_url`, `partner_cta`,
`partner_order`. Deliberately **separate from the `tool` CPT**: these are paid
relationships, not reviewed editorial listings, so they must never appear in the
directory, search or discipline browsing, and they get no drawbacks section.
Rendered by `[partner_offers]` / the "Partner Offers" Elementor widget, which
bakes in the `rel="sponsored nofollow noopener"` and the disclosure line.

**`tdt_subscriber`** (14 posts) — newsletter signups. Not REST-exposed; query it
in PHP if you need to read it.

---

## Things that will waste your time if you don't know them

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

### 8. Creating a post over REST 500s — create minimal, then update
`POST /wp-json/wp/v2/posts` with content, `featured_media` or categories in the
same request throws:

```
Uncaught TypeError: Hostinger\AiTheme\Builder\ImageManager::clean_external_image_data():
Argument #1 ($post_id) must be of type int, null given
```

It is a bug in the Hostinger theme's save hook, not in the payload. **Updates
are unaffected** — only inserts. Workaround: `POST` with `{title, status:"draft"}`
only, take the returned id, then `POST /posts/{id}` with everything else. Both
comparison articles were published this way.

### 9. The newsletter form can appear more than once per page
It renders after every blog post *and* in section blocks, so the markup carries
**no element IDs** and the submit handler binds with
`querySelectorAll('.tdt-newsletter__form')`, scoping its status message to the
closest `.tdt-newsletter` wrapper. The original `getElementById` version bound
only the first form; any second one fell through to a native submit and reloaded
the page. If you touch the shortcode markup or the footer script, they must ship
together — snippet 7 (markup) and snippet 9 (JS).

The post-level signup is injected by a `the_content` filter at priority 20
(after `wpautop`), scoped to `is_singular('post')`. The blog archive gets one via
a `render_block` filter on `core/query` scoped to `is_home()` — the posts page is
a theme block template, not an Elementor layout, so there is no canvas to drop a
widget onto.

### 10. The blog archive is styled core-block markup, on purpose
`/blog/` is WordPress's Posts page, so it renders `.wp-block-post-*` classes
rather than the `tdt-*` design system. Those classes are styled directly in
snippet 9 to match the directory cards. **Do not "fix" this by rebuilding
`/blog/` in Elementor** — posts currently appear there automatically, and an
Elementor rebuild would mean adding every new post by hand forever.

### 11. Title/description length is enforced in code, not in the data
`tool_price` and `tool_summary` are written for the **page body**, where a full
sentence reads fine. `tdt_seo_title()` and `tdt_seo_description()` in snippet 10
budget and trim them for search results via `tdt_truncate_at_word()`:

- **Title:** the price fragment gets `60 - len(name + prefix + suffix)`
  characters. The tool name is **never** truncated — matching the searcher's
  query is worth more than showing the full price string.
- **Description:** trimmed at 158 characters.

An audit on 11 Aug 2026 found 30 of 473 titles over 60 chars (worst 99) and 58
descriptions over 160, all being cut mid-word in search results. Do **not** fix
this class of problem by shortening the source fields — that degrades the page
for humans to satisfy a crawler. Trim at render time.

### 12. `/blog/` is `is_home()`, not `is_page()`
It was falling through `tdt_seo_title()` to the generic site-name branch and
shipping a title *identical to the homepage*. Both title and description now
have an explicit `is_home() && ! is_front_page()` branch. Any new
page-type-specific SEO logic needs that same guard or it will silently miss the
posts page.

### 13. `tool_open_source` is a REST **boolean**
Sending `"1"` is coerced and works; sending `""` for false throws
`rest_invalid_type: meta.tool_open_source is not of type boolean` and the whole
update 400s. Send real `true` / `false`. This silently broke 10 of 15 tool
imports before it was spotted — the create succeeded and only the content
update failed, leaving title-only drafts.

### 15. Core only emits canonicals on singular views
`rel_canonical()` runs on `is_singular()` only, so the posts page and all 46
taxonomy archives shipped with **no canonical at all** — indexable, in the
sitemap, nothing declaring the authoritative URL. Snippet 10 now emits one for
non-singular views, deliberately scoped with an early `is_singular()` return so
core keeps ownership of what it already handles and no page gets two.

Paged archives canonicalise to *themselves* (`/page/2/`), not to page 1 —
pointing them all at page 1 hides the deeper posts from indexing.

### 14. `curl` inside a piped `while read` loop eats the loop's stdin
A `jq -c '.[]' file | while read -r x; do ... curl ...; done` loop hangs after
the first iteration. Redirect curl's stdin (`curl ... </dev/null`) or use an
index loop. Cost two multi-minute timeouts before diagnosis. Bulk writes are
also slow enough (~2.3s each) that anything over ~20 items should run via
`run_in_background`.

---

### 16. The public REST API was the real scraping hole — keep it shut
`/wp-json/wp/v2/tools?per_page=100` returned every tool with all ACF fields —
summary, strengths, **drawbacks**, pricing, affiliate URLs — unauthenticated.
473 tools was five requests away in structured JSON, versus 473 page fetches to
scrape the same from HTML. Snippet 23 now requires authentication for anything
under `/wp/v2/`, with an explicit allowlist for the routes the front end needs
(`/tdt/v1/browse`, `/tdt/v1/subscribe`, `/tdt/v1/submit`, `/wp/v2/types`).

Google does not use the REST API to index a site, so this costs nothing in
search — verified: Googlebot still gets 200 on the homepage, `/tools/`,
`/all-tools/`, tool pages and both sitemaps. **Do not reopen `/wp/v2/` to
anonymous callers.** If a new front-end feature needs data, add a narrow
`/tdt/v1/` route to the allowlist rather than unlocking core.

### 17. Do not remove `/all-tools/` to deter scrapers
It has been proposed. It is the wrong lever: it is the only internal link path
to all 498 tool pages (`/tools/` server-renders 48 and loads the rest by AJAX,
with no `/page/N/` URLs), so removing it drops Google back to seeing 48 of 498.
Meanwhile a scraper just reads `wp-sitemap-posts-tool-1.xml` — 498 URLs in one
request — which has to stay public for indexing. Maximum SEO damage, near-zero
protection. The REST lockdown above is what actually closed the export path.

### 18. `/favicon.ico` cannot be fixed from PHP on this host
The web server answers `/favicon.ico` itself before WordPress loads — the
response carries a static `last-modified` from 2025 and an etag, and no
`template_redirect` hook fires. `/apple-touch-icon.png` is *not* intercepted, so
the same hook works there. Fixing the favicon needs a real file dropped in the
web root via Hostinger's file manager. Cosmetic only: the declared
`<link rel="icon">` tags work, so browsers show the correct icon.

### 19. Theme tokens must be defined in all three theme states
The site has light, dark and unstamped (follow-OS). A token defined only under
`:root[data-theme="dark"]` never applies to a visitor whose OS is dark but who
has made no explicit choice — they get the light palette on a dark expectation.
Every dark value therefore appears twice: once under `[data-theme="dark"]` and
once under `@media (prefers-color-scheme: dark){ :root:not([data-theme="light"]) }`.

Related trap that caused real breakage: **`--ink` was doing two jobs** — text
colour *and* the dark surface behind solid pills and the footer. Those coincide
in light mode and must diverge in dark, so the footer background flipped to
near-white while its text stayed white. Surface roles now have their own tokens
(`--solid`, `--footer-bg`, `--header-bg`, `--scrim`, `--hero-wash`). If you add
a component, take its background from a surface token, never from `--ink`.

### 20. All outbound tool links go through `tdt_outbound_url()`
Snippet 24 owns link resolution. Both the card (`tdt_tool_card`) and the single
tool template call it, so behaviour cannot drift between them. Precedence is:
hand-set `tool_affiliate_url` → domain rule from the `tdt_affiliate_rules`
option → plain `tool_url`. A hand-set link is never overwritten by a rule.

Rules match on registrable domain and walk up subdomains, so one `adobe.com`
rule covers `firefly.adobe.com`. Query parameters already on the tool's URL win
over the rule's, and a bare host is normalised to a trailing `/` before the
query is appended — `https://figma.com?ref=x` is legal but some affiliate
systems parse it badly.

Both call sites guard with `function_exists()` so the templates still render if
snippet 24 is ever deactivated.

### 21. Visual editability is a standing requirement, not a nice-to-have
The owner is non-technical and has stated repeatedly that routine content must
be changeable from wp-admin without touching code. Treat this as a constraint on
every new feature, the same way accessibility is.

Practically, when adding an Elementor widget: any **copy a human might want to
reword** gets a control, with the current wording as the `default` so existing
pages render identically until someone edits them. Data that must not drift from
reality — the live tool count, discipline count, anything computed — stays
computed and is *not* exposed, so the site can never claim more than it has.

Widgets that legitimately have no text controls are the ones rendering a CPT the
owner already edits elsewhere: FAQ Accordion (`tdt_faq`), Partner Offers
(`tdt_partner`), Open-Source Alternatives (`tdt_alt`), Discipline Picker
(taxonomy). Those are correct as-is — adding controls would create two places to
edit the same thing.

`/blog/` and `/all-tools/` are deliberately **not** Elementor pages. Both list
content automatically; rebuilding either visually would mean hand-adding every
new post and tool forever. Leave them.

### 22. Rank Math owns the sitemap — fixed 15 Aug 2026, and how
Rank Math has taken over sitemap duty: `wp-sitemap.xml` 301s to
`/sitemap_index.xml`, and `robots.txt` points there. Core's
`wp-sitemap-posts-tool-1.xml` used to cover the 473 tools; after the handover it
redirected, and Rank Math was not configured to include the `tool` post type, so
**that coverage was lost silently**. The index carried 22 URLs: no tool pages, no
discipline archives.

Now 551 URLs across post, page, `tool-sitemap1/2/3` (473, paginated at 200),
category, `tool_category` (46) and `tool_persona` (10).

The settings live in the `rank-math-options-sitemap` option, keyed
`pt_{post_type}_sitemap` and `tax_{taxonomy}_sitemap` with values `on`/`off`.
`pt_tool_sitemap` was **absent entirely** rather than set to `off` — Rank Math
had never been saved since the CPT was registered. Setting the three keys is
equivalent to ticking the boxes in Rank Math → Sitemap Settings, so the setting
is still visible and editable there.

Two traps if this ever needs redoing:

- **The options cache lies.** After `update_option` succeeded, a fresh request
  still read the old value, because the option is autoloaded and served from the
  object cache. `update_option` then returns `false` on the second attempt
  because the value is already correct — which reads like a failure and is not.
  Check the database directly before concluding a write failed.
- **The index is cached separately from the sitemaps.** The per-type sitemaps
  started returning 200 immediately, but `sitemap_index.xml` kept listing only
  the old three until `\RankMath\Sitemap\Cache::invalidate_storage()` ran.

This was done with a temporary snippet (id 26) that has since been deleted.
The WebSensePro MCP cannot do it — it exposes per-post SEO fields, not settings.

The `wp_sitemaps_add_provider` filter in `snippet_seo.php` targets core's
sitemap and is dead code now, though harmless.

### 23. Rank Math and `snippet_seo.php` both emit meta — Rank Math wins
Both are active. Rank Math outputs first, so **its values are the ones Google
reads**, and every one of its fields was empty until 15 Aug 2026, meaning the
site served `"Page Title - Site Name"` plus the generic tagline on all nine
Elementor pages. Those fields are now filled in (title, description, focus
keyword) and are editable in wp-admin, which is the right place for them.

The duplication itself only affects the nine **pages** — Rank Math does not
output on the `tool` CPT or on posts, so those emit a single clean set. The
`snippet_seo.php` change that routes the computed values through Rank Math's own
filters instead of emitting a second set is written and committed but **not yet
deployed**, because the Code Snippets REST API needs a WordPress application
password and the MCP bearer token returns 401 there.

### 24. Publishing without an application password
`scripts-wp/publish.py` drives the WebSensePro MCP endpoint over plain HTTP
JSON-RPC and can create posts, pages, categories and Rank Math SEO fields
without the app password. Two things to know:

- The handshake is `initialize` → `notifications/initialized`, then calls carry
  the `Mcp-Session-Id` header. Sessions expire aggressively; `tool()` re-handshakes
  once and retries automatically.
- Notifications legitimately return HTTP 202 with an empty body. Treat an empty
  response as success for `notifications/*` only.
- It **cannot** touch Code Snippets, plugin settings, or Rank Math's sitemap
  configuration. Anything in `scripts-wp/*.php` still needs `WP_APP_PASSWORD`.

### 25. The `/alternatives/` cluster and why it exists
Tool pages average **242 words** and compete directly with the vendor's own
site; nobody searching "figma" will find this directory above figma.com. That is
most of the site's page count producing very little organic traffic.

The `/X-alternatives/` pages target the query pattern where a curated directory
genuinely can win, because the searcher wants exactly a comparison list. Built
15 Aug 2026: `/alternatives/` hub plus Figma, Photoshop, Illustrator, SolidWorks
and AutoCAD, 567–765 words each.

`scripts-wp/alternatives.py` regenerates them. Its `link()` helper resolves tool
names against live directory data and **raises on a miss**, which is deliberate —
it makes it impossible to publish a recommendation for a tool the directory does
not actually list. Extend the `PAGES` list to add more; keep writing the real
drawback for every entry, since that is the whole reason these pages are worth
reading.

### 26. LiteSpeed caches pages for 7 days — a deploy is invisible until purged
`x-litespeed-cache-control: public,max-age=604800`. Updating a snippet changes
the source immediately but **changes nothing a visitor sees** until the page
cache is purged.

This fails in a specific and embarrassing way. Verifying with a cache-busting
query string (`?v=123`) bypasses LiteSpeed and shows the new output working
perfectly, while every real visitor on the plain URL still gets the old page.
That is exactly how the Inter / Space Grotesk rollout was reported as live on
16 August 2026 while the site still served DM Sans and two Google Fonts
requests to everyone.

**Always do the final verification on plain URLs, with no query string.**

`POST /wp-json/tdt/v1/purge` (auth required, `edit_posts`) clears Elementor's
generated CSS, fires `litespeed_purge_all` and flushes the object cache. Call it
**twice, a few seconds apart** — one call does not reliably reach every cached
page. `/about/` and `/all-tools/` both survived the first purge and needed a
second.

`scripts-wp/deploy_snippet.py` now does all of this automatically: back up the
live snippet, push, health-check, purge twice, then re-check against non-busted
URLs, and restore the backup if anything stops returning 200. To deploy a
single snippet: `python3 scripts-wp/deploy_snippet.py --snippet <id> <path> [label]`
(default behaviour without args is unchanged).

### 27. Never route HTML through a shortcode attribute
The Curation Standard widget built a shortcode *string* and ran `esc_attr()` on
the text before passing it in. That turned `<strong>` into `&lt;strong&gt;`
before the shortcode's own `wp_kses()` ever saw it, so the front page displayed
the literal tags to every visitor.

Shortcode attributes cannot carry HTML safely in any case — the quotes alone
terminate the attribute. When editable copy needs markup, **render it directly
in the widget** and apply `wp_kses()` there. `snippet_elementor.php`'s
`TDT_Widget_Quality_Note::render()` is the reference implementation.

The other editable widgets (`tool_stats` labels, `submit_tool_form` intro) carry
plain text only, so `esc_attr()` into a shortcode string is correct for them.

### 28. AIOS copy protection was breaking text selection site-wide
All-In-One Security's Copy Protection setting injects `:root{user-select:none}`
plus an `oncontextmenu` handler, which made every word on the site
unselectable — nobody could copy a tool name, a price or a quote.

It also protects nothing: `curl` never parses CSS, so it inconveniences readers
exclusively. Disabled 16 August 2026 by setting `aiowps_copy_protection` to `''`
in the `aio_wp_security_configs` option. It is a checkbox under
**WP Security → Miscellaneous → Copy Protection** — do not re-enable it.

This is the same trap as gotcha 17 (removing `/all-tools/` to deter scrapers):
measures that inconvenience humans and not scrapers.

### 29. The five interactive tools are built, not hand-edited
`/color-palette-generator/`, `/color-contrast-checker/`, `/css-gradient-generator/`,
`/cmf-spec-sheet-generator/` and `/invoice-generator/` are WordPress pages carrying
`[tdt_app slug="…"]`. The markup, CSS and JS live in **snippet 29**, which is
*generated* — do not hand-edit it.

Source of truth is `scripts-wp/webtools/`: the original standalone HTML files
plus `build.py` (transforms) and `emit_php.py` (emits the snippet). Change the
HTML, re-run both, redeploy. Hand-edits to snippet 29 are lost on the next
build.

**Two classes of tool, and it matters.** The first three were authored against
this site's tokens, so `build.py` can simply delete their `:root` block and let
them inherit. The CMF and invoice tools were not — they ship their own
vocabulary (`--bg-sidebar`, `--text-white`, `--primary`, and an `--accent` that
would have overwritten the site's). `scope_css()` strips custom properties out
of `:root`, which stops the leak but leaves every `var()` unresolved. The
`<tool>_enhance.css` files are what restate them against site tokens. Deleting
one does not degrade that tool gracefully — it renders it unstyled.

Two bugs from that remap worth not repeating:

- **`--accent: var(--accent)` is a self-reference**, which CSS treats as a
  cycle: the property becomes guaranteed-invalid *inside that scope*, so every
  `background:var(--accent)` silently fell back to transparent and the primary
  buttons rendered as bare text. A token that already inherits never needs
  restating.
- **`--accent` is not a fixed colour** — it flips to a lighter blue in dark
  mode, so `color:#fff` on an accent background drops to ~2.6:1 there. Use
  `--accent-ink`. See `7-DESIGN-SYSTEM.md`.

What the build does, and why each step exists:

- **Strips their `:root` / `[data-theme]` token blocks.** The tools were authored
  against this site's tokens, so they inherit `--font-sans`, `--fs-*`, `--accent`
  and the rest from snippet 9 — which is why they follow the site's light/dark
  automatically. Left in, they would have redefined the *site's* tokens globally,
  and their light palette hangs off `[data-theme="light"]` while this site's light
  default is an unstamped document.
- **Scopes every selector under `.tdt-app`.** Only `html` and `body` were
  element-level; both become the wrapper.
- **Strips their `@font-face`.** All three pointed at fonts.gstatic.com, which
  would undo the self-hosting in snippet 27.
- **Removes the palette generator's own theme toggle.** It wrote `localStorage`
  key `theme` while the site uses `tdt-theme`, so two controls fought.
- **Removes each tool's internal `<h1>`.** The page already has one; leaving them
  shipped three `h1` elements per page.
- **Appends `EXTRA_TOKENS`** — the six tokens the site does not define
  (`--sidebar-w`, `--accent2`, `--green`, `--red`, `--angle`, `--anim-speed`) plus
  a **fixed** height on `.tdt-app`. Fixed, not min-height, so the space is
  reserved before the JS runs and CLS stays near zero.

Two traps already hit here, both worth remembering:

1. **JS goes in `wp_footer`, never in shortcode output.** Same as gotcha 1.
2. **CSS is emitted only for the tool a page actually embeds**, matched on
   `slug="…"` exactly. A bare substring match also caught ordinary links — the
   palette page links to `/color-contrast-checker/` in its FAQ — so every page
   shipped all three tools' CSS.

**The CMF sheet is editable in place** (added 18 Aug 2026). Its table cells are
`<input>`s bound by `data-id` / `data-field`. Two things keep that working:

- Edits are handled by **delegation on the static `#specSheet` container**, and
  an edit deliberately does **not** re-render the table — re-rendering on every
  keystroke destroys the input the user is typing into and drops focus. It
  re-renders `#entriesList` instead, which is a separate subtree. Reorder and
  delete are discrete clicks, so those do re-render.
- Cell values go through **`escAttr()`, not `escHtml()`**. `escHtml()` doesn't
  escape double quotes, which is fine for element content but breaks out of a
  `value="…"` attribute the moment someone types a quote in a part name.

**The tool CSS is four layers, and the order is load-bearing.** `build.py`
concatenates them in this order, which is the only order that works:

1. the tool's own CSS, scoped under `.tdt-app`
2. `EXTRA_TOKENS` — tokens the site does not define
3. `shared_tool_layout.css` — one container width, one rail width, one shell
4. `<tool>_enhance.css` — that tool's own overrides
5. `shared_tool_responsive.css` — the tablet/phone floors

Layer 5 exists because of a real failure: the enhance files set things like
`.form-group input{ min-height:40px; font-size:13px }` with no media query.
A breakpoint rule of equal specificity sitting in layer 3 loses on source
order, so the phone sizing silently did nothing — measured 20 fields under
44px and a 13px font on a 390px viewport while the rules were right there in
the stylesheet. Anything that must hold on small screens goes in layer 5.

Corollary worth remembering: when moving rules between these files, move the
whole block. Splitting the tablet section once left the border fixes in the
new file and the actual `grid-template-columns` collapse behind in the old
one, so the tools stopped stacking at all until it was measured.

**Editing an Elementor page's copy means editing `_elementor_data`, not
`post_content`.** The three original tool pages are Elementor pages. Updating
`post_content` over REST succeeds, returns 200, and changes nothing a visitor
sees — Elementor filters `the_content` at priority 9 and replaces it wholesale
with what it renders from its own data. The rewritten copy had to go into the
text-editor widget via `wsp_elementor_update_element`.

Keep `post_content` updated anyway: the FAQPage schema emitter parses
`post_content` directly, so letting the two drift means the structured data
describes copy that is no longer on the page. The CMF and invoice pages are
ordinary WP pages and have neither problem.

**Excel export writes SpreadsheetML, not CSV or XLSX.** Excel 2003 XML is plain
text (no ZIP), so it needs no library and no network call — which is the whole
constraint on these tools. A renamed CSV or HTML table would trip Excel's
"file format doesn't match extension" warning; this does not.

### 30. There is now a Terms of Service, and the privacy policy is split
`/terms/` did not exist before 16 Aug 2026 and is an ordinary editable page.

The privacy policy is **not** editable as a page: page 3 holds WordPress
boilerplate, and the policy that actually renders is generated by **Complianz**
from its own settings, in its admin UI. Do not try to edit it in code — it is
regenerated by the plugin.

The interactive-tools privacy section is therefore appended by **snippet 30**
via a `the_content` filter scoped to `privacy-policy`, and is guarded against
double-insertion. It states only what is verifiable in the page source: no
uploads, no accounts, no server-side storage, localStorage stays local, and
analytics record interaction counts but never entered values.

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

*Accurate as of 9 August 2026.*

**Built and working:** 498 tools, search and filtering, SEO, structured data,
consent-gated analytics, security hardening, newsletter (now on every blog post
automatically), submission form, `/open-source/` landing page, two live referral
partners, full visual editability.

**Content:** 1 post published, 4 scheduled through 31 August — the anti-polish
piece plus three comparison articles (Penpot/Figma, GIMP/Photoshop,
FreeCAD/SolidWorks), each with an in-house banner and a "Tool Comparisons"
category.

**Not started:** monetisation. Zero affiliate programs joined, zero affiliate
links populated, zero real discount codes, 14 subscribers, €0 revenue.

**Newly true:** the site began appearing in Google around 9 August 2026 (a
`site:` search returned nothing on 5 August). Indexing has started; meaningful
search traffic is still 4–8 months out for a domain this young.

**The bottleneck is not the product — it is traffic and affiliate setup.** If
asked "what should I work on?", the answer is almost always: affiliate program
signups, or more comparison articles. Adding more tools is not the constraint,
and neither is redesigning anything.

### Where the planning docs live

The **roadmap, task list and business plan now live in Notion**, not in this
repo — the owner works from a phone as often as a laptop, and one authoritative
copy beats two that drift:

- Project HQ — https://app.notion.com/p/3b7c84d8df1e81de85d6c6910a1d99dc

`2-BUSINESS-PLAN.md` and `3-TODO-KANBAN.md` in this repo are pointers to it.
This file and `1-HOW-TO-EDIT.md` remain the canonical **technical** docs, because
they belong next to the code.
