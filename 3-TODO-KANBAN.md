# 3 — To-Do / Kanban

**Last updated:** 4 August 2026

How to use this: move items between the sections as you work. Keep **In Progress**
to three items or fewer — that's the whole point of a kanban board. Tick the
checkboxes as you go.

---

## 🔥 Do this first

The three things that matter most right now. Everything else can wait.

- [ ] **Join affiliate programs** (Framer, Webflow, Notion, Canva, Skillshare,
      Domestika). Nothing on this site earns money until this is done. Apply even
      if traffic is low — many auto-approve.
- [ ] **Write 3 comparison articles**: *Penpot vs Figma*, *GIMP vs Photoshop*,
      *FreeCAD vs SolidWorks*. Each links back to `/open-source/`. This is the
      content pattern that actually ranks.
- [ ] **Activate the new admin account** `tdt-editorial` / hello@thedesigntools.site
      and confirm login works, so the old account tied to your personal email can
      be retired.

---

## 📋 Backlog

### Money
- [ ] Populate `tool_affiliate_url` on the 50 most-visited tools (use the
      spreadsheet editor — Tools → Edit in spreadsheet)
- [ ] Negotiate 3–5 real discount codes (currently **0 of 457** tools have one —
      the `/deals/` page is honest placeholders right now)
- [ ] Draft a one-page sponsor rate card for later (don't pitch until ~5k
      monthly sessions)
- [ ] Decide affiliate disclosure wording and place it on tool pages

### Content
- [ ] Publish 8–12 comparison articles total (3 are in "Do this first")
- [ ] Write "Best tools for [discipline]" supporting posts for the 9 main
      disciplines
- [ ] Quarterly audit: check for dead links and changed pricing across all 457
      tools
- [ ] Fill in `tool_drawbacks` anywhere it's thin — this is the differentiator

### Growth
- [ ] Get the first 10 backlinks (designer communities, relevant subreddits,
      Hacker News for the open-source angle)
- [ ] Grow newsletter from **14 → 250** subscribers
- [ ] Submit the site to directory aggregators and design-resource lists
- [ ] Set up a simple monthly newsletter send in Brevo

### Housekeeping
- [ ] **Never activate the Gutenberg plugin or "Ultimate Addons for Gutenberg."**
      Doing so took the entire live site down (every page, 500 error) on
      4 August 2026 — the Hostinger AI theme is incompatible with the Gutenberg
      plugin's newer theme.json handling. Both have been deactivated. The site
      doesn't need either one; all pages are built in Elementor, not Gutenberg
      blocks.
- [ ] **Before ever pushing this repo to GitHub**, note that your personal email
      still appears in old git *commits* (it's been removed from all current
      files). It's harmless while the repo stays local — there's no remote — but
      publishing it would expose the address. Rewriting history fixes it; ask
      before doing so, since it rewrites every commit.
- [ ] Confirm Hostinger automatic backups are switched on
- [ ] Get a Swedish private mailbox address for the Privacy Policy controller
      section (currently incomplete)
- [ ] Have a lawyer review the Privacy Policy before serious traffic arrives

---

## 🚧 In Progress

*(Move items here as you start them. Keep it to three or fewer.)*

- [ ] —

---

## ✅ Done

### August 2026
- [x] Made the FAQ editable from WP Admin (no longer hardcoded in PHP)
- [x] Made the open-source alternatives table editable from WP Admin, with
      dropdown links to real tools instead of typed slugs
- [x] Verified every page is built from native Elementor widgets — no raw
      shortcodes left to hand-edit
- [x] Wrote these four documentation files
- [x] Installed All-In-One Security (AIOS); removed Wordfence entirely — AIOS
      had real configured protections (login lockdown, audit log), Wordfence's
      WAF looked uninitialized. One security plugin now, not two.
- [x] Merged the duplicate "File Management & Version Control" discipline —
      it existed as two separate terms under two different parent disciplines.
      Moved Abstract into the same one GitHub/Dropbox/Google Drive already used
      (under Cross-Discipline & Workflow) and deleted the empty duplicate.
- [x] Cleaned up leftover diagnostic snippets from this session's work
- [x] **Email authentication confirmed live** (checked in public DNS, 5 Aug 2026):
      SPF, DKIM (Brevo's `brevo1`/`brevo2`), DMARC and the Brevo domain
      verification record are all published and resolving. Newsletter sending is
      properly authenticated — nothing further to do here.
- [x] **SEO indexing confirmed healthy**: sitemap lists all 457 tools, 8 pages
      and 46 discipline/persona archives; no page is accidentally set to
      noindex; robots.txt is not blocking crawlers.
- [x] **UI polish pass** (toools.design as reference): tool cards rebuilt to
      lead with a large colour cover instead of a corner favicon; floating pill
      navbar; per-discipline colour coding; pastel pill badges. Colours are
      generated automatically — see "The card colours are generated" in
      `1-HOW-TO-EDIT.md`.
- [x] **Fixed missing Adobe logos** — the icon service was returning "success"
      with an empty image for adobe.com, so all 12 Adobe tools were showing a
      letter instead of a logo. Added a second icon service as backup; the main
      listing now shows 48/48 real logos.
- [x] **Fixed duplicate `<h1>` on 4 pages** — the Hostinger theme was printing
      its own page title above each Elementor hero, so `/tools/`, `/about/`,
      `/open-source/` and `/deals/` each had two competing `<h1>`s. Bad for
      ranking and a visible duplicate heading. Now suppressed on Elementor
      pages only; blog posts and tool pages keep theirs.
- [x] **Recovered from a full site outage**: the Gutenberg plugin and "Ultimate
      Addons for Gutenberg" got activated and crashed every front-end page
      (theme/plugin incompatibility, unrelated to any of the above changes).
      Deactivated both; site confirmed healthy again within the same session.

### Earlier
- [x] Built the Tool post type with 13 editable fields
- [x] Published 457 tools across 9 disciplines and 38 sub-categories
- [x] Built search and filtering (discipline, pricing, open source, free text)
- [x] Built 15 native Elementor widgets so pages are drag-and-drop editable
- [x] Built the `/open-source/` landing page with 19 swap pairs
- [x] SEO: meta tags, structured data, Rank Math
- [x] GDPR-compliant consent-gated Google Analytics 4
- [x] Security hardening: rate limiting, XML-RPC disabled, user enumeration
      blocked, security headers
- [x] Newsletter capture wired to Brevo (free tier)
- [x] Submit-a-tool form
- [x] Removed personal email and name from all public-facing pages
- [x] Fixed the crooked padding/margins (CSS variables throughout)
- [x] Consolidated the incorrect Affinity Designer / Affinity Photo entries
- [x] Mobile navigation
- [x] Deals page and discount-code infrastructure

---

## 🗓 Suggested weekly rhythm

Small and consistent beats occasional sprints. Roughly 3 hours a week:

| When | What | Time |
|---|---|---|
| Monday | Write or edit one article | ~2h |
| Wednesday | Add 3–5 new tools, or fix stale entries | ~30m |
| Friday | One growth action: an affiliate application, a backlink, a community post | ~30m |
| Month end | Check analytics, update the numbers in `2-BUSINESS-PLAN.md` | ~30m |

---

## 📊 Numbers to update monthly

Keep this table current — it's the fastest way to see whether the strategy is
working.

| Metric | Aug 2026 | Target (6 mo) |
|---|---|---|
| Tools published | 457 | 550 |
| Monthly sessions | ~0 | 2,000 |
| Newsletter subscribers | 14 | 250 |
| Affiliate programs joined | 0 | 8 |
| Tools with affiliate links | 0 | 50 |
| Real discount codes | 0 | 5 |
| Backlinks | ~0 | 20 |
| Monthly revenue | €0 | €150 |
