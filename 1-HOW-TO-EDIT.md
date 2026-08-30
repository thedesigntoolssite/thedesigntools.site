# 1 — How to Edit The Design Tools

**Last updated:** 14 August 2026
**Site:** https://thedesigntools.site
**Admin:** https://thedesigntools.site/wp-admin

> A shorter, plain-language version of this guide also lives in Notion as the
> [Site Manual](https://app.notion.com/p/3b7c84d8df1e8196b68ce6861ed410da).
> This file is the fuller reference and stays with the code.

This is the practical guide. It tells you where every piece of the site lives and
how to change it **without touching code**. Read section 1 first — it's the map.

---

## 1. The map: where everything lives

The site has four layers. Almost everything you'll ever want to change is in the
top two, and both are point-and-click.

| Layer | What it controls | How you edit it | Code needed? |
|---|---|---|---|
| **A. Content** | The tool listings, FAQ answers, open-source swaps, subscribers | WordPress admin forms | No |
| **B. Page layout** | What appears on each page and in what order | Elementor (drag & drop) | No |
| **C. Design system** | Colours, spacing, fonts, card styles | Code Snippets → "Design system v2" | Yes (CSS) |
| **D. Logic** | How tools are queried, filtered, ranked, SEO output | Code Snippets → PHP | Yes (PHP) |

**The rule of thumb:** if you're changing *words, tools, or the order of things
on a page*, it's A or B and you can do it yourself. If you're changing *how
something looks everywhere* or *how it works*, it's C or D and needs a developer
or an AI assistant (see `4-AI-HANDOFF.md`).

---

## 2. Editing tools (the directory itself)

### 2a. One tool at a time

**WP Admin → Tools → All Tools** (499 published)

Click any tool. You get a normal edit screen with these fields under
**"Tool Details"**:

| Field | What it does |
|---|---|
| `tool_summary` | The one-paragraph description on the card and tool page |
| `tool_price` | Free text, e.g. "From $12/mo" — shown on the tool page |
| `tool_pricing_model` | Dropdown: Free / Freemium / Paid / Quote — drives the badge and the pricing filter |
| `tool_open_source` | Yes/No toggle — drives the open-source filter and `/open-source/` page |
| `tool_license` | e.g. "GPL-3.0" — only shown if open source is on |
| `tool_repo_url` | Link to GitHub/GitLab |
| `tool_url` | The plain link to the tool's website |
| `tool_affiliate_url` | The affiliate link. **If this is filled in, it is used instead of `tool_url`.** |
| `tool_discount_code` | A real discount code, if you have one |
| `tool_platforms` | e.g. "macOS, Windows, Web" |
| `tool_why` | Why it's worth using — the editorial opinion |
| `tool_strengths` | What it does well |
| `tool_drawbacks` | Where it falls short. **Do not leave blank — honesty is the whole product.** |

There are two more small groups on the same screen:

- **Show on Homepage** — three toggles (`show_featured`, `show_partner_pick`,
  `show_essential_ai`). Turning one on puts that tool into the matching section
  on the homepage. This is how you promote a tool without editing any page.
- **Discipline** (right-hand column) — which category pages the tool appears on.
  A tool can be in more than one.

### 2b. Many tools at once (the spreadsheet)

**WP Admin → Tools → Edit in spreadsheet** (WP Sheet Editor plugin)

This gives you an Excel-like grid of all your tools where you can edit cells
directly, filter, find-and-replace across the whole directory, and paste columns
in from a real spreadsheet. Use this for bulk work — e.g. fixing pricing across
50 tools, or adding affiliate links in a batch.

> **Note:** I could not log in to verify this screen visually (it needs an
> interactive password login, which I can't do). The plugin is installed and
> active. If the columns you want aren't showing, use the **Columns** button in
> its toolbar to switch them on.

### 2d. How the Google title and description are built

You don't manage SEO by hand — every tool page generates its own Google title,
description and structured data from the fields you already fill in.

**Google title** = `Tool name — price info | The Design Tools`
**Google description** = the `tool_summary` field

**The one thing worth knowing:** Google only displays about 60 characters of a
title and about 155 of a description. Write `tool_price` and `tool_summary` for
a **human reading the page** — a full sentence like *"Free Apprentice for
non-commercial; Indie and commercial licences paid"* is fine.

The site trims them automatically for search results, cutting at a whole word,
and never truncates the tool's name. So write for clarity, not for length.

*(Before 11 August 2026 this wasn't handled: 30 titles were being cut mid-word
in Google results, the worst at 99 characters. It's now enforced in code, so it
can't happen again.)*

### 2c. Adding a brand new tool

**Tools → Add New.** Fill in the title, then the Tool Details fields above, tick
at least one Discipline, and Publish. It will appear in the directory, in search,
and on its discipline page immediately. Nothing else is needed.

---

## 3. Editing the FAQ

**WP Admin → FAQ** (4 items)

Each question is its own entry. The **post title is the question**, and there are
two fields:

- **Answer** — the answer text
- **Display order** — lower numbers appear first. They're numbered 10, 20, 30, 40
  so you can slot a new question in at, say, 25 without renumbering everything.

Add, edit, delete, reorder freely. The About page updates automatically.

*(Until August 2026 these four questions were hardcoded in PHP. They are now real
database entries — this is what made them editable.)*

---

## 4. Editing the open-source alternatives table

**WP Admin → OSS Alternatives** (19 pairs)

This powers the swap table on `/open-source/` — the "instead of Photoshop, try
GIMP" comparison. Each row is one entry with:

- **Paid tool name** — free text, e.g. "Adobe Photoshop". Works even if that tool
  isn't in your directory.
- **Link to its directory listing** — optional dropdown. Only set this if the
  paid tool has its own page on your site.
- **Open-source option 1 / 2 / 3** — dropdowns that search your actual Tools.
  Option 1 is required; 2 and 3 are optional.
- **Honest note** — where the free option is genuinely weaker. **Keep this
  honest.** A swap table that oversells gets bounced by readers, which defeats
  the SEO purpose.
- **Display order** — same 10/20/30 convention.

Because options are **dropdowns linked to real tool entries** (not typed-in
text), renaming a tool never breaks this table.

---

## 4a. Turning on affiliate links (the money part)

**WP Admin → Tools → Affiliate Links**

Every one of your 498 tools already links out to its website. This screen turns
those links into earning links, without editing tools one at a time.

Most affiliate programmes give you a tracking parameter — something like
`?via=yourname` or `?ref=yourname`. You add **one line per programme**:

```
webflow.com | ?via=yourid
framer.com  | ?via=yourid
notion.so   | ?r=yourid
```

Save, and every tool whose website matches that domain starts using your
tracking link immediately. One line can cover a dozen tools.

**Things worth knowing:**

- **A tool's own Affiliate URL field always wins.** If you've pasted a specific
  link on a tool, a rule will never overwrite it. Rules only fill the gaps.
- **Subdomains are covered automatically.** A rule for `adobe.com` also applies
  to `firefly.adobe.com` and `fonts.adobe.com`.
- **The table underneath shows how many tools each rule matches.** If it says
  **0**, the domain is misspelled — that's the whole point of the column, since
  a typo otherwise fails silently.
- Some programmes give you a full link instead of a parameter. Paste the whole
  URL after the `|` and it will be used as-is.
- Links already carry `rel="sponsored nofollow"`, which is what Google requires
  for paid links. That's automatic — don't remove it.

**This does nothing until you join affiliate programmes.** That remains the one
task only you can do, and it is what gates all revenue.

---

## 4b. Selling a sponsored homepage card

**WP Admin → Tools → Sponsored Placements**

A sponsor pays for one card inside a homepage section ("Featured Design Tools"
or "Essential AI Tools"). This is the only paid placement that sits inside the
directory's own grids, and the rules below are enforced in code, not by
promise:

- **The card is always labelled "Sponsored"** — a violet badge on the card
  itself, and the link carries rel="sponsored nofollow" for Google.
- **It never moves or reorders the organic tools.** The sponsored card is
  inserted after the third card in the section, at a fixed position. Rankings
  don't change.
- **One sponsor per section, maximum.** No competing placements, ever.
- **A sponsor cannot buy a listing.** The tool must already be in the
  directory, and its honest drawbacks stay in place.

To set it up:

1. Open **Tools → Sponsored Placements**.
2. Next to the section you want to sponsor, pick the tool from the dropdown
   (grouped by discipline). The card links out to that tool's own website —
   with your affiliate tracking if the tool has an affiliate rule or URL.
3. Optionally tick **"Show a 'This slot is open' card"** — a dashed placeholder
   card invites enquiries when no sponsor is set.
4. Save. The homepage updates when its page cache refreshes (a few minutes).

That's the whole product. When a sponsor asks "can my card rank higher or be
bigger?" the answer is no — the fixed position and the label are the product,
and they're what make the placement worth anything. The full menu of
placements (discipline pages, articles, newsletter) is on the /advertise/ page.

---

## 4c. Adding a partner / referral offer

**WP Admin → Partner Offers → Add New**

These are the services *you* earn a referral commission from — hosting,
freelance marketplaces — as opposed to the reviewed tools in the directory.
They deliberately live in a separate place so they never mix into the editorial
listings.

- **Title** — the company name
- **One-line description** — what it is, in plain language
- **Referral / affiliate link** — paste your link exactly as the program gave it
- **Button text** — optional, defaults to "Get started"
- **Display order** — lower shows first

They appear on the homepage (under "Handpicked Partner Discounts") and on
`/deals/`. The **"Referral" badge and the legal disclosure line are added
automatically** — you never write those, and you shouldn't remove them. Logos are
fetched from the link's domain, same as tools.

---

## 4d. Writing a blog post

**WP Admin → Posts → Add New**

- Title, body, and a **Featured Image** — the image shows on the blog card and
  when the post is shared on social media.
- Set a **Category**. Use *Tool Comparisons* for head-to-heads.
- **Publish**, or set a future date to schedule it.

**The newsletter signup is added to every post automatically.** You don't insert
it, and you shouldn't — the wording lives in one place so changing it once
changes every post.

What makes these posts work, based on the ones already written:

- A short verdict near the top. People decide fast.
- A comparison table with real, current prices.
- An honest **"where it falls short"** section. This is the whole reason the site
  is worth reading.
- Linked sources, and a note saying which month you checked prices.

---

## 4e. Display ads (Google AdSense)

The AdSense loader is already on the site, but **it shows nothing until you turn
ads on** — that part happens in Google's dashboard, not here:

1. Sign in at **adsense.google.com** and finish the site approval if you
   haven't.
2. Turn on **Auto ads** (AdSense → Ads → By site). Google then picks where ads
   appear.
   - **Watch the directory grids.** Auto ads can inject in-feed/in-article ads
     into the tool cards. The site's promise is that paid placements are always
     labelled and never sit inside the editorial listings — if you see an ad
     inside a tools grid, disable the in-feed and in-article formats in Auto
     ads settings, or switch to manual ad units placed by you instead.
3. Or add **manual ad units**: create a unit in AdSense, copy the
   `<ins class="adsbygoogle">` code, and paste it into the page with
   Elementor (an HTML block) wherever a labelled placement should sit.

**Nothing loads until a visitor accepts the consent banner.** The banner now
says analytics *and* clearly-labelled ads; declining shows no ads at all, and
the privacy policy explains AdSense and its cookies.

---

## 5. Editing page layouts (Elementor)

Every page on the site is built in Elementor with **native custom widgets** —
there are no raw shortcodes to hand-edit anywhere. Open any page with
**Edit with Elementor** and drag things around.

Your custom widgets are in the Elementor sidebar under the category
**"The Design Tools"**:

| Widget | What it puts on the page |
|---|---|
| Page Hero | The big title block at the top of a page |
| Section Heading | A styled heading + optional intro line |
| Tool Grid | A grid of tools |
| Searchable Directory | The full browse UI with search + filters |
| Hand-Picked Tools | A curated row (reads the homepage toggles from §2a) |
| Discipline Picker | The "pick your discipline" grid |
| Tools For… | The persona grid (Freelancer, Agency, Student…) |
| Directory Stats | The "tools / disciplines" counter block (numbers update themselves) |
| Partner Discounts | The deals cards |
| Open-Source Alternatives | The swap table from §4 |
| Open-Source Stats | The 91-tools / licences / €0 block |
| FAQ Accordion | The FAQ from §3 |
| Tool Spotlight | **One tool's full detail card** — logo, price, facts, pros/cons, FAQ, Visit button. Pick the tool from a dropdown; everything else updates itself |
| Tool FAQ | The FAQ accordion for one specific tool (same questions as its tool page) |
| Related Tools | "X alternatives and related tools" card grid for one tool, pulled from its discipline |
| Submit-a-Tool Form | The submission form |
| Newsletter Signup | The email capture block |
| Curation Standard | The "how we pick tools" note |

**Current page composition:**

```
/            Hero · Stats · Curation note · Discipline Picker · 3× Hand-Picked · Deals · Newsletter
/tools/      Hero · Searchable Directory
/open-source/ Hero · OSS Stats · text · Alternatives table · Searchable Directory · text · Newsletter
/about/      Hero · text · FAQ Accordion
/deals/      Hero · Partner Discounts · text
/submit-tool/ Hero · Submit Form
/privacy-policy/ Hero · text
```

To change wording that isn't inside a widget, look for the plain **Text Editor**
blocks — those are normal rich-text areas.

### 5b. Editing tool pages and discipline pages (Elementor sections)

Tool pages (/tools/...) and discipline pages (/discipline/...) are built by PHP,
so Elementor can't open them directly. You can still drop Elementor sections
into them without touching code:

1. **Build the section once** in Elementor: **Templates -> Add New Template**
   (choose a Section or Container), design it like any page, and Publish.
2. **Assign it to a slot** at **WP Admin -> Tools -> Editable Sections**.
   Four slots exist:

   | Slot | Where the section appears |
   |---|---|
   | Above tool content | Top of every tool page |
   | Below tool content | Bottom of every tool page (after FAQ + related tools) |
   | Top of discipline pages | Above the grid on every discipline page |
   | Bottom of discipline pages | Below the grid on every discipline page |

3. **Save.** The section appears on every matching page. Leave a slot on
   "-- None --" to keep that spot empty.

One template can be reused in several slots. Each slot shows a list of your
existing Elementor templates - pick by name.

---

## 6. Editing the header and footer


The header and footer are **raw HTML**, not Elementor. Edit them at
**Appearance → Editor** (the Site Editor), where they appear as an HTML block.

Local reference copies: `scripts-wp/header_v2.html` and
`scripts-wp/footer_v2.html`.

This is the one common edit that isn't fully visual. If you just need to add or
remove a nav link, it's a single `<a href="/your-page/">Label</a>` line — copy an
existing one. **Remember there are two nav lists**: the desktop `<nav class="tdt-nav">`
and the mobile `<nav class="tdt-mobile-nav">`. Change both, or the link will only
appear on one.

---

## 7. The code layer (for reference)

All site logic lives in **WP Admin → Snippets** (Code Snippets plugin), not in
theme files. This means updating the theme never breaks the site.

| # | Snippet | What it does |
|---|---|---|
| 5 | Tool post type, taxonomies & fields | Defines the Tool CPT and all ACF fields |
| 7 | Tool rendering (cards, single, shortcodes) | How tools are displayed; the browse/filter endpoint |
| 9 | Design system v2 | **All the CSS.** Colours, spacing, mobile nav |
| 10 | SEO: meta tags & structured data | Titles, descriptions, schema.org markup |
| 11 | Elementor widgets + Editable Sections | Registers the 19 widgets listed in §5, plus the Tools → Editable Sections screen from §5b |
| 12 | Search engine verification files | Google/Bing ownership files |
| 13 | Google Analytics 4 (consent-gated) | Analytics, only fires after cookie consent |
| 14 | Security hardening | Rate limiting, XML-RPC off, security headers |
| 15 | Editable content (FAQ + OSS alternatives) | Defines the FAQ and OSS Alternatives screens |
| 29 | Interactive tools | The five free browser tools (see §7c) |
| 30 | Legal: interactive tools privacy | The privacy section covering those tools |

Local copies of all of these live in `scripts-wp/`. **They are copies, not the
source of truth** — the live site is. If you edit a snippet in WP Admin, the local
file goes stale until someone re-syncs it.

### 7c. The five free browser tools

These are the tools we host ourselves, listed under **Free Tools** in the main
menu and on `/free-tools/`:

| Page | Tool |
|---|---|
| `/color-palette-generator/` | Colour wheel & palette generator |
| `/color-contrast-checker/` | Colour contrast checker |
| `/css-gradient-generator/` | CSS gradient generator |
| `/cmf-spec-sheet-generator/` | CMF spec sheet generator (industrial design) |
| `/invoice-generator/` | Invoice generator |

**Do not edit snippet 29 by hand.** It is *generated*. The real sources are:

```
scripts-wp/webtools/
  <tool>.html                  ← the tool itself, treated as read-only
  <tool>_enhance.css           ← our design-system adaptation of it
  build.py                     ← scopes CSS, strips leaks, patches I/O
  emit_php.py                  ← writes snippet_apps.php
```

To change a tool: edit the `.html` or the `_enhance.css`, then

```bash
cd scripts-wp/webtools && python3 build.py && python3 emit_php.py
cp snippet_apps.php ../snippet_apps.php
```

and deploy snippet 29. Editing snippet 29 in WP Admin directly will be
overwritten the next time anyone runs the build.

**Why the `_enhance.css` files exist.** The first three tools were written
against this site's design tokens, so the build could simply delete their own
colour definitions. The CMF and invoice tools were not — they ship their own
(`--bg-sidebar`, `--primary`, and so on). The build strips those to stop them
overwriting the site's colours, which leaves their `var()` references pointing
at nothing. The `_enhance.css` file is what re-points them at our tokens.
Delete one and that tool renders unstyled — it does not degrade gracefully.

### Spacing and colours

Everything is driven by CSS variables at the top of snippet 9, so you change a
value once and it applies everywhere:

```css
--gutter    /* left/right page padding: 32px desktop → 20px tablet → 16px mobile */
--rhythm    /* vertical space between sections: 72px → 64px → 52px */
--max       /* max content width */
```

Never hardcode a pixel value for page padding — use `var(--gutter)` and
`var(--rhythm)`. Mixing the two is what caused the crooked-margins problem that
was fixed earlier.

### The card colours are generated, not stored

Every tool card has a coloured cover behind its logo, and every discipline tile
has a coloured square. **You don't pick these colours and there is no field for
them** — they're calculated automatically, so a tool added tomorrow gets its own
colour with no work from you.

- **Tool cards** take their colour from the tool's slug. The same tool always
  gets the same colour, and renaming its slug changes the colour.
- **Discipline tiles** divide the colour wheel evenly by how many disciplines
  exist (nine today = one every 40°), so no two are ever close together.

Both work by putting a number 0–359 (`--tint`) on the element and letting the
CSS build the pastel from it. If you ever want to shift the whole palette, change
the saturation/lightness numbers in the `.tdt-card__cover` and
`.tdt-disc-card__mono` rules — not the hues.

One caveat if you edit that CSS: the text sitting on those tiles must stay
readable at *every* hue, not just the one you happen to be looking at. The
current values were checked across all nine disciplines and the worst case is
5.68:1, comfortably past the 4.5:1 accessibility minimum. Lightening the
backgrounds or the text much further would break that.

### If a tool shows a letter instead of its logo

Logos aren't uploaded — they're fetched automatically from the tool's website
address, trying two different icon services before giving up and showing the
first letter of the name. So if you see a letter:

1. **Check the tool's Website URL field first.** A wrong or dead domain is the
   usual cause.
2. If the URL is right and it still shows a letter, that tool's site genuinely
   has no usable icon. **Upload a Featured Image on the tool** — that always
   wins over the automatic fetch.

Right now every tool on the main listing resolves to a real logo, so a letter
appearing is a signal worth checking rather than something to ignore.

---

## 7b. Dark mode

The site has a **theme toggle** in the header — the small sun/moon button next to
"Submit a Tool" (and a "Dark mode" row at the bottom of the mobile menu).

Three states, which is worth understanding:

- **No choice made** — the site follows whatever the visitor's computer is set
  to. Most people never touch the toggle, so this is what they get.
- **They click it** — their choice is remembered and overrides their computer.
- Nothing to configure per page. Every page, including all 498 tool pages, gets
  dark mode automatically.

### If you add or change colours

Colours are defined once as **tokens** at the top of the design-system snippet
and every component reads from them. Change a token, the whole site follows.

Two rules if you ever edit them:

1. **Every dark value has to be written twice** — once for people who clicked
   the toggle, once for people whose computer is set to dark but who never
   clicked. Miss the second and dark-mode visitors get a white site.
2. **Never use `--ink` as a background.** It is the *text* colour. It flips to
   near-white in dark mode, so anything using it as a background turns white
   with white text on top. Use `--solid` for dark pills and buttons,
   `--footer-bg` for the footer, `--paper` for cards.

That second one is not hypothetical — it is exactly what made the footer
disappear the first time dark mode went live.

### Contrast

Every text/background pair on the site has been measured against the WCAG AA
standard (4.5:1 minimum). Three colours were failing and were fixed:
small grey text, the deal badge, and the "free" badge.

If you change a colour and are unsure, the safe move is to ask for it to be
checked rather than eyeball it — pale grey on white is the usual trap and it
looks fine to people with good eyesight on a good screen.

---

## 8. Things that will bite you

**1. Scripts inside shortcodes get corrupted.**
WordPress's `wpautop()` inserts `<p>` and `<br>` tags into `<script>` blocks
returned by shortcodes, silently breaking the JavaScript. This has broken the
site three separate times. **The fix that works:** put JavaScript in a
`wp_footer` action, never inside the HTML a shortcode returns. Snippet 7's
`tools_browse` is the reference example.

**2. New custom fields don't appear in the REST API.**
If you add a new post type and its fields come back empty via the API, the post
type is missing `'custom-fields'` in its `supports` array, *and* each field needs
its own `register_post_meta()` call with `show_in_rest => true`. Both are
required. Missing either one fails silently.

**3. The cache hides your changes.**
LiteSpeed Cache serves stale pages. After any change, either use the "Purge All"
button in the LiteSpeed menu, or hit `POST /wp-json/tdt/v1/purge`.

**4. Two security plugins are active at once.**
Wordfence *and* All-In-One Security are both running. They work, but they overlap
and can double-block legitimate traffic. Worth consolidating to one eventually.

---

## 9. Quick reference — "I want to…"

| I want to… | Go to |
|---|---|
| Add a tool | Tools → Add New |
| Fix a typo in a tool description | Tools → find it → edit `tool_summary` |
| Change 50 tools at once | Tools → Edit in spreadsheet |
| Feature a tool on the homepage | That tool → tick "Show on Homepage" |
| Add an affiliate link | That tool → `tool_affiliate_url` |
| Sell a sponsored homepage card | Tools → Sponsored Placements |
| Change a FAQ answer | FAQ → click the question |
| Add an open-source swap | OSS Alternatives → Add New |
| Reorder homepage sections | Home page → Edit with Elementor → drag |
| Change page wording | That page → Edit with Elementor → Text Editor block |
| Add a nav link | Appearance → Editor → header HTML (**both** nav lists) |
| Change a colour or spacing | Snippets → Design system v2 → the `--variables` |
| See who subscribed | Subscribers (14 so far) |
| Clear the cache | LiteSpeed Cache → Purge All |
