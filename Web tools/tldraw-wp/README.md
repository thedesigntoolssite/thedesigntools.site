# TDT Whiteboard — tldraw for WordPress

A private, guest-proof whiteboard for WordPress built on the
[tldraw SDK](https://github.com/tldraw/tldraw) (v5.3.x). No accounts, no
sign-ups, no server-side storage: every visitor's drawing lives only in their
own browser.

## What you get

- **A WordPress plugin** (`wordpress/tdt-whiteboard/`) with built assets inside
  — zip the folder and upload, no build step on the server.
- **Private canvases per visitor** — auto-saved to their browser's
  localStorage; nothing ever reaches your server (zero endpoints, zero cookies,
  zero database writes).
- **Export anywhere** — Save as PNG, backup/restore as a file, and Clear, all
  in the editor's More menu.
- **Light by design** — the ~520 KB (gzip) SDK is only downloaded when the
  whiteboard scrolls into view (2 KB loader + IntersectionObserver). Pages
  without the shortcode are completely untouched.
- **Fully self-hosted assets** — fonts, icons, translations served from the
  plugin folder. Zero third-party requests, matching the site's design system.
- **Design-system themed** — all chrome colors come from the live site tokens
  (`--ink`, `--paper`, `--canvas`, `--accent`, `--line`, …), flipping with the
  site's `data-theme="dark"`. See `src/whiteboard.css`.

## Installation

1. Build (optional — `wordpress/tdt-whiteboard/` already ships built):
   ```sh
   npm install
   npm run wp:build
   ```
2. Upload `wordpress/tdt-whiteboard/` to `/wp-content/plugins/` and activate.
3. Add the shortcode to any page, post, or widget:
   ```
   [tdt_whiteboard]
   ```

Attributes: `height="600px"` (px/vh/rem/em/%), `theme="auto|light|dark"`,
`key="anything"` (storage key), `name="Whiteboard"`, `license="tldraw-…"`.

## License compliance (read this — the site is ad-supported)

The tldraw SDK is **source-available, not open source**. The license forbids
production use without a license key, and **production use on a site with
revenue (including ad revenue) requires a commercial license from tldraw**:

| Type | Production? | Watermark | Cost |
|---|---|---|---|
| Trial | Yes, 100 days, one per project | No | Free |
| Commercial | Yes | No | Annual, value-based |
| Hobby | No (non-commercial only) | Kept | Free |

- Get a key: https://tldraw.dev/pricing (the 100-day free trial covers launch).
- Set it per shortcode `[tdt_whiteboard license="tldraw-…"]` or globally in
  `wp-config.php`: `define( 'TDT_WHITEBOARD_LICENSE_KEY', 'tldraw-…' );`
- Keys are validated client-side and domain-bound, so they're safe in the page.
- **Do not disable or hide the "made with tldraw" attribution** — the license
  requires it (a commercial key removes it for you).
- Trial/hobby keys ping tldraw with license ID, SDK version and page URL, and
  nothing else. No user data, no canvas content.
- The plugin admin shows a one-a-day reminder until a key is configured.
- This repository's WordPress glue is MIT. The bundled SDK keeps its own
  license (`node_modules/tldraw/LICENSE.md`, repository root `LICENSE.md`).

## Design decisions

- **No multiplayer.** Real-time collaboration requires a sync server, which is
  a much bigger security surface with anonymous users. Each visitor gets a
  private canvas instead; drawings are exported as PNG or file backups.
- **No enabled embeds.** The embed/bookmark tooling is excluded from the
  toolbar (no YouTube/iframe embedding into the canvas).
- **localStorage only** for drawing state, with a quota guard and a user-facing
  notice if the browser refuses to save a very large canvas.
- **Validated, escaped, whitelist-only PHP output** — see the shortcode
  sanitizers in `tdt-whiteboard.php`.

## What ships where

```
src/                React app (entry, whiteboard component, actions, skin CSS, loader)
scripts/            copy-plugin.mjs — build → plugin assets (+ dev/preview media)
wordpress/tdt-whiteboard/
  tdt-whiteboard.php           plugin bootstrap + shortcode (all security lives here)
  readme.txt                   wp.org-style plugin readme
  assets/                      built bundle + self-hosted tldraw media (committed)
```

## Development

```sh
npm run dev      # standalone preview with the design tokens (http://localhost:5173)
npm run build    # vite build into dist/
npm run wp:build # build + copy bundle & media into the plugin folder
```

The standalone `index.html` preview defines the same tokens the live site does;
the plugin itself inherits the site's tokens and ships no fonts.

## Size report (tldraw 5.3.2, react 19, vite 8)

| Asset | Raw | gzip |
|---|---|---|
| `tdt-whiteboard-main.*.js` | 1.87 MB | ~520 KB |
| `tdt-whiteboard-main.*.css` (incl. 101 KB tldraw base CSS) | 85 KB | ~17 KB |
| `tdt-whiteboard-loader.js` | 2 KB | <1 KB |
| media (fonts, icons, translations) | ~3.6 MB | served on demand, cacheable |