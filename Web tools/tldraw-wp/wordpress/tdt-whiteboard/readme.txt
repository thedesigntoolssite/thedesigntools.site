=== TDT Whiteboard ===
Contributors: tdt
Tags: whiteboard, drawing, canvas, paint, no login
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: MIT
License URI: https://opensource.org/licenses/MIT

A private, guest-proof whiteboard for your site. No accounts, no sign-ups, no
server-side storage — every visitor's drawing stays in their own browser.

== Description ==

TDT Whiteboard embeds the tldraw SDK as a full drawing app inside any page,
post, or block.

= How it works =

- Each visitor gets their own canvas, auto-saved to their own browser
  (localStorage). Nothing ever touches your server — no users table, no
  uploads, no database writes.
- Drawings can be exported as PNG images or backed up/restored as files.
- The app is lazy-loaded: the ~570 KB (gzip) SDK bundle is only requested when
  the whiteboard scrolls into view, so page load and first paint are untouched.
- All assets (fonts, icons, translations) are self-hosted. Zero third-party
  requests.

= Usage =

Add the block? No — a shortcode in any page, post, block editor, or widget:

    [tdt_whiteboard]

Inside a block editor paragraph you can also use the Shortcode block.

Optional attributes:

    [tdt_whiteboard height="600px" theme="auto" key="my-board" name="Whiteboard" license="tldraw-..."]

- height - any of auto, 320px..1200px, vh, rem, em, %. Default 600px.
- theme - auto (follows the site), light, or dark. Default auto.
- key - a unique storage key. Drawings are saved per visitor per key.
- name - the document name shown in the canvas.
- license - your tldraw license key (see License below).

Multiple whiteboards on one page get unique storage keys automatically.

= License (important) =

The tldraw SDK uses a source-available license. It runs in development without
a key, but **production use requires a license key from tldraw**:

- Trial: free, 100 days, no watermark, one per project. Good for evaluating.
- Commercial: required for production use on any site with revenue (including
  ads). No watermark. Annual.
- Hobby: non-commercial only; keeps the "made with tldraw" watermark.

Get a key at https://tldraw.dev/pricing. Set it per shortcode:

    [tdt_whiteboard license="tldraw-xxxx"]

or globally in wp-config.php:

    define( 'TDT_WHITEBOARD_LICENSE_KEY', 'tldraw-xxxx' );

Keys are validated client-side and domain-bound, so they are safe to keep in
the page. Do not remove or hide the tldraw attribution — the license requires
it (commercial keys remove the watermark for you).

This plugin (the WordPress glue) is MIT. The tldraw SDK inside it is governed
by its own license, linked above.

= Security =

- Zero endpoints: no REST routes, no AJAX, no options, no cookies.
- Drawings never leave the visitor's browser.
- All shortcode attributes are whitelist-validated and escaped.
- External embeds (YouTube links etc.) are disabled in the toolbar.

== Installation ==

1. Upload the plugin folder to /wp-content/plugins/ and activate it.
2. Add [tdt_whiteboard] to any page, post, or widget.
3. Get your tldraw license key from https://tldraw.dev/pricing and set it via
   the shortcode attribute or the TDT_WHITEBOARD_LICENSE_KEY constant.

== Frequently Asked Questions ==

= Can visitors collaborate in real time? =

No. This is a deliberate privacy/security choice: no accounts, no rooms, no
shared state, no server. Real-time collaboration would require hosting a sync
server and is a different product.

= Where are drawings stored? =

In the visitor's browser (localStorage), keyed by the whiteboard's storage
key. They can export PNG or a backup file at any time.

= What is loaded on pages without the shortcode? =

Nothing. The plugin only enqueues a 2 KB loader that waits for the whiteboard
to scroll into view.

== Changelog ==

= 1.0.0 =
* Initial release.