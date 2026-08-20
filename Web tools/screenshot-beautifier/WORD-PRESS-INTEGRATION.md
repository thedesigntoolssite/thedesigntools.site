# Screenshot Beautifier — WordPress Integration Guide

Everything is bundled into a **single static folder** (`dist/`) with relative
paths (`base: "./"`). No Node.js, no backend, nothing to compile on the server.

---

## Option A — upload `dist/` and embed with an iframe (recommended, simplest)

1. **Build locally**

   ```bash
   npm install
   npm run build
   ```

   This produces `dist/` containing `index.html`, `assets/`, `favicon.svg`.

2. **Upload via cPanel / FTP**

   - Open cPanel → *File Manager* → `public_html`.
   - Create a folder, e.g. `public_html/tools/screenshot-beautifier/`.
   - Upload the **entire contents of `dist/`** into it (file upload shows a
     "select all" checkbox — make sure `assets/` gets uploaded too, and that
     `index.html` ends up directly inside the folder, not nested one level
     deeper).

3. **Verify in a browser**

   Open `https://thedesigntools.site/tools/screenshot-beautifier/` and confirm
   the tool loads. If you see only a blank page, the `assets/` folder was
   uploaded in the wrong place — check with the File Manager that
   `tools/screenshot-beautifier/assets/*.js` exists.

4. **Embed in a WordPress page**

   Add a **Custom HTML block** (or Elementor HTML widget) with:

   ```html
   <iframe
     src="/tools/screenshot-beautifier/"
     title="Screenshot Beautifier"
     width="100%"
     height="760"
     style="border:0; border-radius:16px; box-shadow: 0 8px 32px rgba(23,23,23,.08);"
     loading="lazy"
     allow="clipboard-write"
   ></iframe>
   ```

   - `allow="clipboard-write"` is required for the **Copy to clipboard** export.
   - Set the height to a comfortable value (the tool targets ~1000px desktop,
     which is fine inside a scrollable iframe).

---

## Option B — WordPress shortcode

Paste this into the theme's `functions.php` (child theme preferred — the
parent theme gets overwritten on updates):

```php
function tdt_screenshot_beautifier_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'height' => '760',
        ),
        $atts
    );

    wp_enqueue_script( 'tdt-sb', get_template_directory_uri() . '/tools/screenshot-beautifier/', array(), null, true );

    return sprintf(
        '<iframe src="%s" title="Screenshot Beautifier" width="100%%" height="%d" style="border:0;" loading="lazy" allow="clipboard-write"></iframe>',
        esc_url( home_url( '/tools/screenshot-beautifier/' ) ),
        intval( $atts['height'] )
    );
}
add_shortcode( 'screenshot_beautifier', 'tdt_screenshot_beautifier_shortcode' );
```

Then in any page use `[screenshot_beautifier]` or
`[screenshot_beautifier height="900"]`.

---

## Option C — full plugin (pack and distribute as a ZIP)

1. Create `screenshot-beautifier-wp/` containing:
   - `screenshot-beautifier-wp.php` (the plugin file below)
   - `dist/` → copy your build output into `dist/`
2. ZIP it and install through *Plugins → Add New → Upload Plugin*.

```php
<?php
/**
 * Plugin Name: Screenshot Beautifier
 * Description: Embeds the privacy-first screenshot beautifier.
 * Version: 1.0.0
 */

function tdt_sb_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'height' => '760' ), $atts );
    $src  = plugin_dir_url( __FILE__ ) . 'dist/';
    return sprintf(
        '<iframe src="%s" title="Screenshot Beautifier" width="100%%" height="%d" style="border:0;" loading="lazy" allow="clipboard-write"></iframe>',
        esc_url( $src ),
        intval( $atts['height'] )
    );
}
add_shortcode( 'screenshot_beautifier', 'tdt_sb_shortcode' );
```

---

## Maintenance

| Task | Command |
|---|---|
| Develop | `npm run dev` |
| Production build | `npm run build` |
| Lint | `npm run lint` (oxlint) |
| Re-upload after a change | re-upload `dist/` contents (Option A) |

**Performance note:** the JS payloads are split into `vendor` / `export`
(html2canvas) / `color` (colorthief) chunks and lazy behavior is minimal.
`html2canvas` is only loaded for exports — the app shell stays light.

---

## Privacy guarantee

The tool performs **zero network requests** at runtime. Your design system's
fonts are the only third-party bytes (Google Fonts). If you want to remove
even that, self-host Inter + Space Grotesk and update `index.html`.