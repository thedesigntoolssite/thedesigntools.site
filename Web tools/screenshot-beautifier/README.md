# Screenshot Beautifier — thedesigntools.site

Privacy-first, fully browser-based screenshot & image beautifier.

Upload a screenshot, wrap it in an aesthetic device frame, set a background,
tilt it in 3D, annotate it, and export — **nothing ever leaves the browser**.

Built on the MIT-licensed core concepts of
[Snapgroove](https://github.com/taqui-786/snapgroove) by **Taqui Imam
(@taqui-786)** and inspired by
[Screenshot Studio](https://github.com/KartikLabhshetwar/screenshot-studio).
Full attribution lives in the About modal in-app and in `LICENSE`.

## Features

- **Frames** — macOS light/dark, Windows 11, Arc Browser, Polaroid, Glassmorphism
- **Background engine** — curated gradients, solids, meshes, custom image upload, noise/grain overlay
- **3D transforms** — X/Y/Z rotation + vertical offset with a one-click isometric preset
- **Aspect ratios** — X/Twitter, Instagram, LinkedIn, Dribbble, 16:9, square, custom
- **Adjustments** — brightness, contrast, saturation, blur (applied to the screenshot only)
- **Annotations** — text blocks, arrows, and blur/redaction boxes for sensitive data
- **Magic Beautify** — dominant-colour extraction (ColorThief) → complementary gradient + frame
- **Watermark engine** — brand name or uploaded logo with opacity / size / position controls
- **Presets** — save a full style config to localStorage and re-apply it instantly
- **Export** — PNG / WebP / SVG / copy-to-clipboard, rendered at true output resolution

## Stack

React · Vite (static `dist/`, `base: './'`) · TypeScript · Tailwind CSS ·
Radix UI primitives · Zustand · html2canvas · ColorThief · Lucide

Design tokens follow the parent site's design system
(`scripts-wp/snippet_css_v2.php`): light-by-default, semantic colour, Inter +
Space Grotesk, 4px spacing grid, grain as a rasterised data-URI.

## Development

```bash
npm install
npm run dev      # local dev server
npm run build    # static output -> dist/
npm run lint     # oxlint
```

## WordPress embedding

See `WORDPRESS-INTEGRATION.md` — upload `dist/` via cPanel/FTP and embed with
an iframe (`allow="clipboard-write"`) or a shortcode/plugin wrapper.

## License

MIT. See `LICENSE`. The About modal carries the required attribution to
Snapgroove under the MIT license.