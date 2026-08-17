# 7 — Design System & Design Language

**Last updated:** 16 August 2026
**Lives in:** `scripts-wp/snippet_css_v2.php` (snippet 9) and
`scripts-wp/snippet_fonts.php` (snippet 27)

This is the reference for how the site should look and why. Everything here is
a real token in the live CSS — if something below disagrees with the site, the
site is right and this file is stale.

---

## 1. The design language, in one paragraph

**Editorial, not promotional.** The site's entire value is that it tells you
what is wrong with a tool as well as what is right. The design has to carry that
same tone: calm, dense with information, no persuasion architecture. That means
generous whitespace, a restrained palette where colour always *means* something,
and type that gets out of the way. Nothing pulses, nothing gradients, nothing
asks for attention it has not earned.

The practical test for any new element: **would this look at home in a
well-made reference book?** If it would look at home in a SaaS landing page
instead, it is wrong for this site.

---

## 2. Typography

Two families, split by **size**, not by semantics.

| Token | Value | Used for |
|---|---|---|
| `--font-sans` | Inter | Everything a person reads: body, UI, card titles, labels |
| `--font-display` | Space Grotesk | Display type: h1–h6, hero, section heads, statistics |
| `--font-mono` | `ui-monospace, SF Mono, Menlo` | Code, never downloaded |

**Why this split.** Space Grotesk has real character — wide apertures,
distinctive numerals — which reads well large and gets fussy small. Inter is the
opposite: engineered for UI at small sizes. So card titles stay Inter even
though they are semantically headings, because at 15px legibility beats
personality. That is a deliberate rule, not an oversight.

Both are **self-hosted variable fonts**, latin subset, one file per family
covering every weight: 69 KB combined. They replaced 195 KB of static DM Sans
TTF plus two render-blocking Google Fonts requests. The site now makes **zero
third-party font requests**, which is a performance win and removes a GDPR
consent question. Both are SIL Open Font Licence.

### Type scale

A ~1.25 modular scale, rounded to whole pixels. The site previously had 16
distinct hardcoded sizes, several half a pixel apart and visually identical.

| Token | Size | Role |
|---|---|---|
| `--fs-2xs` | 11px | Tags, chips, uppercase micro-labels |
| `--fs-xs` | 12px | Dense meta |
| `--fs-sm` | 13px | Secondary text, form labels |
| `--fs-base` | 15px | Card body, default UI text |
| `--fs-md` | 16px | Prose, lede |
| `--fs-lg` | 19px | Card and block headings, h3 |
| `--fs-xl` | 22px | Section headings, h2 |
| `--fs-2xl` | 28px | Statistics, major headings |
| `--fs-3xl` | 32px | Page titles, h1 |
| `--fs-display` | `clamp(36px, 6vw, 58px)` | Hero only |

### Weights

`--fw-normal:400` · `--fw-medium:500` · `--fw-semi:600` · `--fw-bold:700`

**Never use 650 or 750.** Both appeared throughout the old CSS. Space Grotesk
stops at 700, so those values could not render and the browser clamped them
silently — asking for a weight that does not exist.

### Tracking and leading

| Token | Value | Role |
|---|---|---|
| `--ls-display` | −0.035em | Hero, h1 |
| `--ls-heading` | −0.022em | h2–h4, card titles |
| `--ls-body` | −0.006em | Body text |
| `--ls-caps` | +0.06em | Uppercase labels |
| `--lh-display` | 1.08 | Hero |
| `--lh-heading` | 1.25 | Headings |
| `--lh-body` | 1.55 | UI text |
| `--lh-prose` | 1.65 | Article body |

Large type needs negative tracking or it looks loose; uppercase micro-labels
need positive or they close up. Body text is capped at **68ch** measure in
articles.

---

## 3. Colour

Colour is **semantic**. A colour is never chosen because it looks nice — each
one means something, and reusing one for a second meaning is a bug.

### Surfaces and text

| Token | Light | Role |
|---|---|---|
| `--ink` | `#171717` | Primary text |
| `--ink-2` | `#3F3F42` | Secondary text |
| `--sub` | `#71717A` | Tertiary / captions |
| `--faint` | `#6B7280` | Meta, dates |
| `--paper` | `#FFFFFF` | Card and panel surface |
| `--canvas` | `#F7F7F7` | Page background |
| `--wash` | `#FAFAFB` | Inset/placeholder surface |
| `--line` / `--line-2` | `#E6E6E6` / `#EFEFEF` | Borders between content |
| `--control-line` | `#8A8A94` | Border of an *interactive* control |

**`--line` vs `--control-line` — do not mix these up.** `--line` is a hairline
for separating content; at 1.25:1 it is decorative and deliberately quiet.
WCAG 1.4.11 requires the visual boundary of a control to reach **3:1**, so any
border that tells the user "this is clickable" — filter chips, the mobile menu
button, unfilled buttons, inputs — must use `--control-line`, which is tuned to
clear 3:1 in both themes (light `#8A8A94` = 3.42:1 on `--paper`; dark `#6B7488`
= 3.72:1). Using `--line` on a control is the specific bug that made the filter
chips almost invisible in dark mode.

### Meaning colours

| Token | Meaning |
|---|---|
| `--accent` `#2454FF` | Interactive: links, focus, primary action |
| `--accent-ink` | Text/icon colour for anything painted `background:var(--accent)` |
| `--free` `#076B43` | This tool is free |
| `--deal` `#9A4708` | There is a discount |
| `--oss` `#0F766E` | Open source |
| `--sponsored` `#7C3AED` | Paid placement — **must always be visually distinct** |

**`--accent` is not a fixed colour — it flips to a lighter blue in dark mode**
(`#2454FF` → `#7D9BFF`) so it still reads against a dark surface. That means
`color:#fff` on an accent-filled background is a light-mode assumption: at
the dark-mode value it measures roughly 2.6:1, which fails WCAG AA (4.5:1).
Any button or badge with `background:var(--accent)` must take its text from
`--accent-ink` (`#FFFFFF` light, `#0B0D12` dark), never a literal colour.
This is the same class of bug as `--line` vs `--control-line` above — a
token that changes per theme, paired with a literal that doesn't.
| `--solid` / `--solid-ink` | High-contrast pill (Submit a Tool, active chips) |

### The rules that are not negotiable

1. **Contrast is measured, never eyeballed.** Every text/surface pair must
   clear WCAG AA (4.5:1 for body, 3:1 for large). Several tokens have already
   been corrected after measurement — `--faint` was 2.56:1, `--free` 3.93:1,
   `--deal` 4.48:1.
2. **Surface roles get their own tokens.** `--ink` once served as both text
   colour *and* dark surface. Those coincide in light mode and must diverge in
   dark; when they did not, the footer flipped to near-white with white text.
   If a colour is a background, it needs a background token.
3. **Every token is defined in both themes.** A token defined only in `:root`
   silently keeps its light value in dark mode.

### Theme behaviour

**Light is the default**, deliberately. The site no longer follows
`prefers-color-scheme`. Dark is opt-in via the toggle, which stamps
`data-theme="dark"` and persists it; a boot script in `wp_head` re-stamps it
before first paint so there is no white flash.

---

## 4. Space, radius, motion

**Spacing** sits on a 4px grid: `--s-1` 4px through `--s-8` 64px. Page-level
rhythm uses the responsive `--gutter` and `--rhythm`.

**Radius:** `--r-sm` 8px (chips, inputs) · `--r` 12px · `--r-lg` 16px (cards) ·
`--r-xl` 22px (header, large panels).

**Motion** is functional only. `--ease-spring: cubic-bezier(.16,1,.3,1)` for
anything that should feel physical. Transitions stay at 150–200ms. Nothing
animates on load, nothing loops, nothing moves that the user did not cause.

---

## 5. Performance constraints that shape the design

These are design constraints, not just engineering ones — they rule out
techniques that would otherwise be reasonable.

- **`backdrop-filter` on chrome only.** About six elements: header, modals,
  overlays. Never on the 473-card grid — it forces per-card compositing and
  destroys scroll performance.
- **Grain is a rasterised data-URI, tiled.** Generated once from SVG
  `feTurbulence`, never a live filter.
- **Fonts are preloaded** with `crossorigin` (required even same-origin).
- **No third-party requests on first paint.**

---

## 6. Applying this to new work

1. **Use a token.** If you are typing a hex code or a pixel font-size, stop —
   either a token exists or one should.
2. **New colour? State its meaning first.** If it does not have a distinct
   meaning, use an existing one.
3. **Measure contrast before shipping.**
4. **Define new tokens in both themes.**
5. **Editorial honesty applies visually too.** Sponsored placements must be
   visibly distinguishable from editorial ones. This is not a style preference;
   it is the thing the directory's credibility rests on.

---

## 7. Deploying visual changes

LiteSpeed caches pages for **7 days**. A CSS change is invisible to visitors
until the cache is purged, and verifying with a cache-busting query string will
show it working while everyone else still sees the old design.

`POST /wp-json/tdt/v1/purge` (authenticated), **twice**, then verify on plain
URLs with no query string. `scripts-wp/deploy_snippet.py` handles this.

---

## 8. Known debt

Honest list of what is not yet consistent:

- **Roughly 180 hardcoded font-size and weight values remain** across
  `snippet_css_v2.php`. The token system is in place and the most visible
  surfaces are migrated; the long tail is not. Migrate opportunistically when
  touching a component, not in one risky sweep.
- **The theme's `global-styles-inline-css` still sets `h1–h6` to ProstoOne.**
  It is overridden by `body h1…h6` (specificity 0,0,2 beats 0,0,1) rather than
  removed, so any new unclassed heading in a context that outranks that will
  regress. Check computed styles when adding heading markup.
- **The theme bundles 22 font families** as `@font-face` declarations. Unused
  faces are not downloaded by browsers, so the cost is CSS clutter rather than
  bandwidth. Low priority.
- **Elementor's global typography** is pointed at Inter/Space Grotesk via
  `--e-global-typography-*`, but Elementor widgets can still carry per-widget
  font overrides set in the editor. Those win. If a widget looks wrong, check
  its own typography panel before editing CSS.
