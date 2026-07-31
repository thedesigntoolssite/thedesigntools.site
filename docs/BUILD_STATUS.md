# Build Status — thedesigntools.site

**Last updated:** 2026-07-31
**Live URL:** https://thedesigntools.site
**Stack:** WordPress + Hostinger AI theme (block theme) + Gutenberg — built entirely via the WordPress REST API

---

## What Is Live Now

### Content
| Item | Count |
|------|-------|
| Published tool posts | 82 |
| Top-level discipline categories | 5 |
| Subcategories | 27 |
| Persona tags | 10 |
| Pages (Home, About, Deals) | 3 |

### Structure

**Top-level categories (with IDs)**
- Digital Product Design (2)
- Graphic Design (3)
- Physical Product Design (4)
- Architecture (5)
- Cross-Discipline & Workflow (6)

**Subcategories** — 27 total, e.g. Wireframing & Prototyping, Typography & Font Tools, 3D CAD & Modeling, BIM, Parametric & Generative Design, Project Management. Each tool post is assigned to both its parent discipline and its subcategory, so `/category/<subcategory>/` archives work out of the box.

**Persona tags** — Product Designer, Graphic Designer, Industrial Designer, Architect, Creative Director, Maker, Student, Freelancer, Agency, Enterprise.

### Pages
- `/` — Home (static front page)
- `/about/` — mission, audience, curation policy, affiliate disclosure
- `/deals/` — free tools and generous free tiers; partner-discount pitch

---

## Design System

Deliberately minimalist — Bauhaus/Material influence, heavy whitespace, one accent colour per discipline, no decoration for its own sake. Inspired structurally by toools.design (category-first browsing, card grids, weekly-update framing) but visually its own thing.

**Colour**
| Token | Value | Use |
|-------|-------|-----|
| `--ink` | `#14151A` | Text, header CTA, footer background |
| `--paper` | `#FFFFFF` | Page background, cards |
| `--muted` | `#F5F3EE` | Hero background |
| `--border` | `#E6E3DA` | Card and section borders |
| `--accent` | `#2454FF` | Primary accent / Digital Product Design |
| `--accent-red` | `#E8402C` | Graphic Design |
| `--accent-yellow` | `#C6870C` | Physical Product Design |
| `--accent-green` | `#2F6B4F` | Architecture |
| `--accent-slate` | `#5B5F66` | Cross-Discipline |

Each discipline carries its own colour through the section eyebrow dot and the small square badge on every card — the only colour on an otherwise monochrome page, so scanning by discipline is instant.

**Type** — DM Sans (already bundled with the theme). Headings 800 weight with tight negative tracking; body at 13–15px in `--sub` grey.

**Components**
- `.tdt-card` — 16px radius, 1px border, lifts 3px with a soft shadow on hover
- `.tdt-grid` — `auto-fill, minmax(250px, 1fr)`, responsive with no breakpoint maintenance
- `.tdt-section-head` — eyebrow + title + blurb on the left, "See all →" on the right
- `.tdt-hero` — centred, with a 3-stat row (120+ tools / 5 disciplines / Weekly)
- `.tdt-cta-band` — full-bleed dark newsletter band

### Where the code lives
All CSS is injected once through a `wp:html` block at the top of the **header template part**, so it loads site-wide on every page — the header, footer, homepage, tool detail pages, and category archives all share the same system.

| Piece | Location |
|-------|----------|
| Design-system CSS | `template-parts/hostinger-ai-theme//header` |
| Nav (logo + 5 disciplines + About + Deals CTA) | same header part |
| Footer (4 columns + legal bar) | `template-parts/hostinger-ai-theme//footer` |
| Homepage sections | page ID 34 |

### Homepage is self-maintaining
Each discipline section is a Gutenberg **Query Loop** filtered by category, sorted alphabetically, capped at 8. New tool posts appear on the homepage automatically — no homepage edit needed when adding tools.

---

## Known Gaps

1. **No tool logos.** Cards are text-only. Adding a featured image per tool is the single highest-impact visual upgrade remaining.
2. **Newsletter CTA is not wired.** The dark band is presentational; it needs a real Mailchimp/ConvertKit form.
3. **No real affiliate links yet.** Tool buttons point at official sites with `rel="nofollow sponsored"` already in place, so swapping in tracking URLs later is a find-and-replace.
4. **Category archive pages use the theme default layout**, not the card grid. Building a custom `category.html` template would make archives match the homepage.
5. **`/deals/` has no actual codes yet** — it currently lists free and freemium tools, which is honest and still useful, but the monetisation engine is not running.
6. **No search or multi-facet filtering.** Browsing is category-driven only. FacetWP (or a free alternative) would add price/platform/persona filtering.
7. **LiteSpeed cache serves stale HTML** after API writes. Purge the cache after content changes, or append a query string to preview.

---

## Business Plan — Where This Sits

Phase 0 (Setup) and Phase 1 (Content Seeding) from `PROJECT_OVERVIEW.md` are **complete**. 82 of the planned 120 tools are live; the remaining ~38 are lower-priority long-tail entries.

**Immediate revenue path (Phase 2):**
1. Apply to affiliate programs for the highest-traffic tools already listed — Adobe, Figma, Autodesk, Framer, Webflow, Canva, Notion. Swap tracking URLs into the existing buttons.
2. Publish the first editorial comparison post (see `CONTENT_CALENDAR.md`, Week 2 format) — comparison keywords convert best.
3. Wire the newsletter form and start the weekly list.
4. Once traffic is measurable, open sponsored placement conversations using the homepage discipline sections as inventory.

**Next build priorities, in order of impact:**
1. Tool logos on cards
2. Newsletter integration
3. Real affiliate links
4. Custom category archive template
5. Search / faceted filtering
