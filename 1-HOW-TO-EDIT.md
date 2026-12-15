# 1 — How to Edit The Design Tools

**Last updated:** 14 September 2026
**Site:** https://thedesigntools.site
**Admin:** https://thedesigntools.site/wp-admin

> A shorter, plain-language version of this guide also lives in Notion as the
> [Site Manual](https://app.notion.com/p/3b7c84d8df1e8196b68ce6861ed410da).
> This file is the fuller reference and stays with the code.

This is the practical guide. It tells you where every piece of the site lives and
how to change it **without touching code**. Read section 0 first.

---

## 0. Start here: your dashboard

Log in and you land on **Dashboard** (top of the left menu). It has four parts:

1. **"What do you want to do?"** — type a few words (e.g. *sponsor price*,
   *broken link*, *edit homepage*). The list filters as you type; press Enter to
   focus the first match, then Enter again to open it. Press `/` anywhere on the page to jump to the box.
2. **To do** — plain sentences with one button each (advertisers waiting,
   submissions to review, broken links, empty blog queue…). "All clear" when
   nothing needs you.
3. **Edit your site** — every editable thing, grouped: Inbox, Pages & design,
   Tool directory, Blog & content, Ads & money, Automations, Numbers, Site
   settings. Rows marked in orange ("ask Claude") have no visual editor yet —
   that's honest, not broken.
4. **How the site is doing** — six numbers. Everything else (detailed cards,
   the AI connection) is folded under **More detail** and **AI connection**.

**The left menu is in simple mode.** It shows only what you edit: Dashboard,
Inbox, Ads & Money, Posts, Tool Directory, Prompts, Media, Pages, Elementor,
FAQ, Open-source Swaps, Newsletter Issues, Inspiration Gallery, Job Board.
Plugin screens (Snippets, Plugins, Settings, LiteSpeed, Rank Math…) are hidden,
not removed — click **Show every menu** in the black bar at the top to see
them, and **Simple menu** to hide them again.

| Looking for… | It now lives in |
|---|---|
| Submissions, advertiser inquiries, comments, subscribers | **Inbox** |
| Sponsors, sponsor price, homepage sponsored cards, affiliate links, partner offers, record a payment | **Ads & Money** |
| Blog autopilot, search ideas, files for AI assistants, visitors | **Dashboard** submenu |
| Sections on tool / discipline pages | **Tool Directory** and **Pages** |

Old bookmarks still work — every screen kept its address.

### Reviewing submissions (tools, prompts, images)

Open **Inbox → Submissions to review** and click one. On the right, the
**Decision** box:

- **Approve & create draft** — makes an unpublished draft and emails the
  submitter "accepted". You land straight on the draft: fill the **Ready to
  publish?** checklist (summary in your words, strengths, **drawbacks**, price,
  logo, discipline), then **Publish**. The submitter automatically gets a
  second email with the live link.
- **Deny** — pick a reason (already listed, not a fit, couldn't try it, quality)
  or none; it's added to the email for you.
- **Move to trash (spam)** — no email is sent.

Orange warnings on a submission mean: it may already be listed, it may be a
bot (spam check score was low — still read it, real people on VPNs get this
too), or there's no email so nobody can be told the result. Change the email
wording under **Inbox → Emails sent to submitters**.

---

## 1. The map: where everything lives

The site has four layers. Almost everything you'll ever want to change is in the
top two, and both are point-and-click.

| Layer | What it controls | How you edit it | Code needed? |
|---|---|---|---|
| **A. Content** | The tool listings, FAQ answers, open-source swaps, subscribers | WordPress admin forms | No |
| **B. Page layout** | What appears on each page and in what order | Elementor (drag & drop) | No |
| **C. Design system** | Colours, spacing, fonts, card styles | Code Snippets → "Design system v2", then "Home V4" and "Design language — site-wide reference pass" | Yes (CSS) |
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

### Where ads can appear

**Only on the tools we built and on blog posts.** That is enforced in code
(snippet 335), not by a setting you have to remember:

| Ads here | No ads here |
|---|---|
| The seven browser tools (§7c) | Home page |
| Blog posts | The 499 directory tool pages |
| | `/tools/`, `/all-tools/`, category and discipline pages |
| | The alternatives pages |
| | `/free-tools/`, `/deals/`, `/advertise/`, legal pages |

The AdSense script is only loaded on the pages in the left column. Everywhere
else it is never fetched, so **no ad can appear there — including an Auto ad.**
Auto ads is a single on/off switch in Google's dashboard with no per-page
control, so pointing at that dashboard would not have been a control at all.

A new tool page picks this up automatically as long as it carries a tool
shortcode (`[tdt_app …]`, or the tool's own plugin shortcode). If you ever build
a tool with a brand-new shortcode name, add it to the list at the top of
snippet 335 or it simply won't show ads.

### Turning ads on

The loader is on the site, but **nothing shows until you turn ads on in
Google's dashboard**:

1. Sign in at **adsense.google.com** and finish site approval if you haven't.
2. Turn on **Auto ads** (AdSense → Ads → By site). Google picks the spot
   *within* the allowed pages.
3. Or add **manual ad units**: create a unit in AdSense, copy the
   `<ins class="adsbygoogle">` code, and paste it into a tool page or post
   where a placement should sit.

`/ads.txt` is served automatically with your publisher ID. AdSense checks for
it and warns "earnings at risk" when it is missing, so leave it alone — it is
generated from the publisher ID in snippet 335, and editing that ID updates the
file too.

**Nothing loads until a visitor accepts the consent banner.** The banner says
analytics *and* clearly-labelled ads; declining shows no ads at all, and the
privacy policy explains AdSense and its cookies.

### What you might earn (TDT Dashboard → Revenue log)

The dashboard shows a **"possible ads / 30d"** figure next to the real revenue
numbers. Read it as a projection, never as income:

- **Measured here:** how many views the ad-carrying pages got, and how many of
  those visitors accepted the cookie banner. Only the consented ones can ever
  show an ad, so only those are counted into the projection.
- **Guessed by you:** the **RPM** — euros per 1,000 ad views — set on the
  Revenue log screen. It starts at a cautious €1.50, which is a placeholder and
  not a forecast.

Possible revenue = consented views ÷ 1,000 × RPM. Once AdSense has reported a
real RPM for the site (AdSense → Reports), put that number in the RPM box and
the projection stops being a guess built on a guess.

**What AdSense actually pays still gets recorded by hand**, in the same "Add a
payment" form as every other source (use *AdSense* as the source). The
projection is never added into the recorded total — a guess summed into a real
figure gives a number that is neither.

---

## 4f. Tool maintenance (dead links, moved and parked tools)

**WP Admin → Tools → Tool maintenance**, and the **Link health** card on the TDT
Dashboard.

Every tool on the site links out to somebody else's product, and those products
get bought, renamed, parked or shut down without telling you. A dead link is the
worst kind of problem here: the page keeps ranking, keeps getting visitors, and
sends every one of them to a 404. The same is true of your affiliate
destinations, which is money quietly leaking.

This checks them for you. Once a day it takes the links it has not looked at for
the longest, visits them, and records what it found. Over about five days it
covers the whole catalogue, then starts again.

**What the statuses mean:**

| Status | What it means | What to do |
|---|---|---|
| **Broken** | Failed twice in a row — no response, or a 404/500 | Fix the link, or **remove the tool** |
| **Parked** | The domain is now a for-sale or expired-domain page | The product is gone. Remove it, or point it at what replaced it |
| **Moved** | The link now lands on a *different* company's domain | Usually an acquisition or rename. Apply the fix, update the copy, or remove it |
| **Watch** | Failed once | Nothing. One failure is usually the network, not the tool |
| **Blocked** | The site refuses robots (403/429) | Nothing, unless you want it gone from the list — see below |

**Removing a tool.** A dead link is worse than no page, so a **Broken** or
**Parked** tool can be taken off the site right here:

- **Remove from site** moves the tool to the Trash. It disappears from the site
  at once and can be put back for 30 days from the **Removed** tab. Every
  removal is logged with its URL, status, who did it and why.
- **Delete for good** empties it from the Trash early. Even then nothing is
  really lost: a full snapshot (the post, every field, every category) is kept,
  and **Rebuild from snapshot** on the Removed tab recreates it with the same id.
- Tick rows and use **Bulk actions → Remove selected from the site (Trash)** to
  do a batch; the same dropdown can **Recheck**, **Ignore** or **Delete for good**
  a batch.

**It never changes the catalogue by itself** unless you switch that on. The only
automatic path is the opt-in below, it is off out of the box, and it only ever
trashes — never deletes for good.

**The data set itself** is maintained on the same screen. Under the dead links,
**Data-set problems** lists published tools with no link, tools still pointing at
a placeholder (`example.com/…`), and two tools sharing the same address — each
can be edited or removed from there.

**Buttons per row:**

- **Apply fix** (only on a *Moved* row) — switch the tool to the address it now
  lands on, in one click, undoable.
- **Recheck** — try that one link again right now. Use it after you fix a URL.
- **Edit** — open the tool to fix it.
- **Ignore** — stop checking and flagging this tool entirely. For the handful of
  sites that will always look broken to a robot.
- **Remove from site / Delete for good** — take a dead tool out of the catalogue.

**Settings at the bottom of the screen:**

- **Links per run** — 120 by default. The run still stops after 90 seconds no
  matter what.
- **Hosts that block bots** — one domain per line. Those come back as healthy
  instead of sitting in the Blocked list forever. Udemy and Skillshare are the
  kind of sites that belong here.
- **Remove dead tools** (off by default) — when ticked, a tool whose link has
  been dead for the grace period is moved to the Trash automatically. Only after
  two failed checks, and only for **Broken** or **Parked** tool links; a link
  that recovers resets the clock.
- **Grace period** — days from the first failed check before that happens
  (default 14). Start long and watch the Removed tab for a month before trusting
  it.

**Check now** on either screen runs a sweep immediately, about 45 seconds.

---

## 5. Editing page layouts (Elementor)

**Every page can be edited in Elementor.** Go to **Pages**, hover a page and
click **Edit visually** (the "How to edit" column says which pages are already
visual).

About 11 pages were built in Elementor from the start. The others were written
the older way. The first time you open one of those in Elementor it is
**converted automatically with all its content kept** — you never get a blank
canvas. What you'll see inside:

| Block in Elementor | What it is | How to edit |
|---|---|---|
| **Text Editor** | Normal text — one per section (each H2) | Click the words and type |
| **Site Feature** | A form, a free tool, the gallery, the job board… | Pick which one from the dropdown |
| **Designed Block** | Cards, heroes and embeds designed in code | Move / duplicate / delete freely; change wording carefully, or ask Claude |

Changed your mind? In **Pages**, hover the page → **Undo visual editing** puts
it back exactly as it was before the conversion (edits made in Elementor since
then are dropped).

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
/submit-tool/ Hero · "Before you send it" jump bar · Pass/fail rules · Submit Form · FAQ
/privacy-policy/ Hero · text
```

To change wording that isn't inside a widget, look for the plain **Text Editor**
blocks — those are normal rich-text areas.

**Correction (Dec 2026):** the jump bar and pass/fail blocks described below are **not present on the live page**; `update_submit_tool_page.py` builds only hero → form → FAQ, and snippet 541's JS/CSS loads sitewide with no targets. "What it is for" on paid pages is the maker's `tool_why` field verbatim. The Journey v2 changes live in snippets 329/568/414 and the new snippets in the table above; see `docs/journey/`.

**The submit page (rebuilt 25 Oct 2026).** Two of its blocks are plain Text
Editor HTML — the "Before you send it" jump bar and the pass/fail rules — so
the copy stays editable in Elementor. Don't rename the ids `#tdt-accepted` and
`#tdt-declined`: the jump buttons, the FAQ and shared links all scroll to them.
Styling plus the smooth-scroll and accordion behaviour live in snippet **541**
(`scripts-wp/snippet_submit_rules.php`); the FAQ rows (ids, `aria-controls`,
collapsed `inert`) are generated by `scripts-wp/update_submit_tool_page.py`,
which is what writes the page — re-run that script rather than hand-editing the
FAQ. **Email is a required field** on this form (markup, client check and
server check are all in snippet 329), and the paid Maker Verified path in
snippet 414 must leave `required` alone when its checkbox is unticked.

### 5b. Editing tool pages and discipline pages (Elementor sections)

Tool pages (/tools/...) and discipline pages (/discipline/...) are built by PHP,
so Elementor can't open them directly. You can still drop Elementor sections
into them without touching code:

**The easy way:** go to **Tool Directory → Sections on tool pages** (also under
**Pages**) and click **Create in Elementor** next to a spot. Elementor opens with
an empty section already connected. Design it and press **Publish** — it
appears on every matching page. Empty sections show nothing, so there's no rush.
Once a spot has a section, the button becomes **Edit in Elementor**.

The manual way still works:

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

**WP Admin → Pages → Header & footer** (also on the Dashboard under
"Pages & design"). One screen, four tabs, no code. Press **Save** once and
every page updates within a few minutes (the page cache is cleared for you).
Made a mistake? **Undo my last save** puts everything back.

| Tab | What you can change |
|---|---|
| **Header: logo, bar & search** | Logo words + which word is violet, where the logo links, the announcement bar (text + optional link, on/off), search icon/boxes on/off + search wording, dark-mode button on/off |
| **Top menu — computers** | Links and dropdowns in the top bar. Drag to reorder, drag into/out of a dropdown. "Pick a page" fills in the address for you |
| **Top menu — phones** | The slide-out menu on phones. A **separate list** — if you add a link on computers, add it here too, or phone visitors won't see it |
| **Footer** | Brand name, short description, link columns, bottom line, AI-assistant links, small print |

Two tips:

- In the footer **bottom line**, write `{year}` where the year goes
  (e.g. *© {year} The Design Tools · …*) and it updates itself every January.
- The logo, colours and page background themselves never need editing here —
  they follow the design system automatically, including dark mode.

Behind the scenes this is snippet 392 (`scripts-wp/snippet_site_links.php`).
The theme template parts still hold the old static HTML as a fallback, so if
that snippet is ever switched off the site simply shows the previous
header/footer — never a broken or empty one. You never need
**Appearance → Editor** for the header or footer.

---

## 7. The code layer (for reference)

All site logic lives in **WP Admin → Snippets** (Code Snippets plugin), not in
theme files. This means updating the theme never breaks the site.

| # | Snippet | What it does |
|---|---|---|
| 5 | Tool post type, taxonomies & fields | Defines the Tool CPT and all ACF fields |
| 7 | Tool rendering (cards, single, shortcodes) | **Inactive** (local copy `scripts-wp/snippet_ui.php`). Do not edit it expecting a live change — the active renderer is **329 "Tool rendering (discipline switcher)"**, local copy `scripts-wp/snippet_tool_rendering_329.php`. |
| 9 | Design system v2 | **All the CSS.** Colours, spacing, mobile nav |
| 10 | SEO: meta tags & structured data | Titles, descriptions, schema.org markup |
| 11 | Elementor widgets + Editable Sections | Registers the 19 widgets listed in §5, plus the Tools → Editable Sections screen from §5b |
| 12 | Search engine verification files | Google/Bing ownership files |
| 13 | Google Analytics 4 (consent-gated) | Analytics, only fires after cookie consent |
| 14 | Security hardening | Rate limiting, XML-RPC off, security headers |
| 15 | Editable content (FAQ + OSS alternatives) | Defines the FAQ and OSS Alternatives screens |
| 29 | Interactive tools | The five free browser tools (see §7c) |
| 30 | Legal: interactive tools privacy | The privacy section covering those tools |
| NEW-journey_core | Journey v2 — shared core (placeholder ID) | Kill switches (`tdt_journey_flags`), signed tokens, one timing constant, eligibility/reason list, `/form-token`, `/prefill`, `/fit-check`, `/order-status`, `/resume`. Load FIRST, before 568/329/414/392/537 and the TDT Admin plugin. All flags default OFF. |
| NEW-journey_preview | Journey v2 — preview (placeholder ID) | One server-side card renderer (`tdt_journey_card_html()`) + stateless, no-store `/preview`. Load after NEW-journey_core, before 329 and TDT Admin. |
| NEW-i18n | Journey v2 — i18n (placeholder ID) | `tdt_t()` with Polylang fallback, language storage, en/es email copy. Load after NEW-journey_core, before 568/329/414. |
| 568 | Tool suggestions — lead queue | The free `/suggest-tool/` form (name, URL, description, **email required**) + agent endpoint `POST /wp-json/tdt-sugg/v1/submit` (schema: `GET /wp-json/tdt-sugg/v1/spec`). Suggestions land in **Tool Suggestions** (own queue next to Submissions, with Pending/Approved/Rejected tabs; also embedded in the main TDT Dashboard — todo row, KPI tile, jump link and an inline decisions block with AI-check/Approve/Reject — and in the TDT Admin plugin's Suggestions screen). **Approve** emails the paid-listing link (`/submit-tool/`, $1.99) — it never publishes anything; **Reject** emails the curation reason. AI check (score only) is a per-item button; a WP-Cron run **every 5 days** decides whatever is still pending (next run on the queue bar). Settings under Tool Suggestions → Settings, incl. a **test-email dry-run routing** switch. Local file: `scripts-wp/snippet_tool_suggestions.php`; offline test: `scripts-wp/test_tool_suggestions.php`. |

Local copies of all of these live in `scripts-wp/`. **They are copies, not the
source of truth** — the live site is. If you edit a snippet in WP Admin, the local
file goes stale until someone re-syncs it.

### 7c. The seven free browser tools

These are the tools we host ourselves, listed under **Free Tools** in the main
menu and on `/free-tools/`:

| Page | Tool |
|---|---|
| `/color-palette-generator/` | Colour wheel & palette generator |
| `/color-contrast-checker/` | Colour contrast checker |
| `/css-gradient-generator/` | CSS gradient generator |
| `/cmf-spec-sheet-generator/` | CMF spec sheet generator (industrial design) |
| `/invoice-generator/` | Invoice generator |
| `/freelance-rate-calculator/` | Freelance rate calculator |
| `/og-image-maker/` | OG image maker (social cards) |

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

**3. The cache hides your changes, and two caches fight each other.**
LiteSpeed Cache serves stale pages. After any change, either use the "Purge All"
button in the LiteSpeed menu, or hit `POST /wp-json/tdt/v1/purge` (twice —
see `7-DESIGN-SYSTEM.md` §7).

Ownership split (P1 audit, enforced by the "Site guards" snippet, which shows
an admin notice if this drifts):
- **LiteSpeed Cache** owns page cache + minify. Its Image Optimisation +
  Lazy-load stay OFF.
- **WP-Optimize** owns Images + Database only. Its Page Cache, Minify and
  Lazy-load stay OFF.
- One system per job — doubles cause layout shift + slow LCP. Plugin updates
  can silently re-enable these, so after any plugin update, glance at the
  admin notices before assuming settings held.

Media rule: new uploads should be WebP (autopilot cards are WebP by default;
PNG/JPEG over 2 MB is rejected at upload with guidance). A weekly audit logs
the trailing-7-day PNG vs WebP counts and warns at 3+ PNGs.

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
| Add a nav link | Pages → Header & footer → Top menu (**both** computers + phones tabs) |
| Change a colour or spacing | Snippets → Design system v2 → the `--variables` |
| See who subscribed | Subscribers (14 so far) |
| Clear the cache | LiteSpeed Cache → Purge All |
| See or manage the scraped job listings | Job Board → All Jobs |
| Change how often jobs refresh (1–72h) | TDT Dashboard → Job board card → "Scrape every" |
| Force a jobs refresh right now | TDT Dashboard → ▶ Job Board |
| Pause or resume GA4 conversion events | TDT Dashboard → Conversion events card → Pause / Resume |
| Add a company to the jobs board | Needs code (ask an AI assistant) — it's a list in the Job Board snippet, not a screen |
