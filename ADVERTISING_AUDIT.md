# Advertising Funnel Audit

**Site:** thedesigntools.site<br>
**Date:** 31 October 2026<br>
**Scope:** public advertising funnel, from discovery to post-purchase, with emphasis on `/advertise/`, `/advertise/book/`, the sitewide sponsor rail, the inquiry form, and the advertiser follow-up path.<br>
**Method:** live HTTP responses, rendered HTML, live REST inventory, and the deployed WordPress snippets retained in `scripts-wp/`. Code findings cite local snippet copies because they are the closest readable source to the live snippets; live behaviour is cited separately where it differs.

Every claim is labelled **VERIFIED** (observed in code or a live response) or **INFERRED** (a conclusion from the evidence that needs a business or traffic test). No traffic, conversion, subscriber, or revenue figure in this report is invented. Where the owner has not supplied analytics, the report says so.

---

## 1. Executive summary

The funnel can take a payment. It cannot yet prove that a sponsorship worked, and at the current inventory level it actively hides the evidence that anyone has bought one.

### Top three findings

1. **The live slot inventory is presented as empty even though one slot is sold.** `/en/advertise/` says “1 of 6 slots taken · 5 open”, but the board grid is rendered with `hidden`, the claim panel omits availability, and the rail’s open card says “Founding rate” rather than “5 open”. The cause was `tdt_slots_show_counts()` returning true only at two or more sponsors (`scripts-wp/snippet_sponsor_slots.php:371` in the audited pre-fix copy), which also hid the board (`:927`). **VERIFIED.** This is the highest-impact conversion and trust defect: a buyer cannot see the only social proof the site has.
2. **The offer is coherent live, but the source and machine-readable files are drifting.** The live page sells a five-part launch package for `$199` against `$235 separately`, with no newsletter placement. The local checkout source adds a sixth newsletter component at `$19`, which would make the launch bundle `$254` and contradict the live “all five” copy (`scripts-wp/snippet_advertise_checkout.php:63,82-84,111-114`). The live `/sponsor.md` also still says “Design jobs (870 open)” while the homepage shows “View all 1212+ jobs” (`scripts-wp/snippet_agent_files.php:378`; live `/sponsor.md`; live `/en/home/`). **VERIFIED.** Deploying the local checkout unchanged would create a visible price/offer contradiction.
3. **There is no advertiser-facing proof of performance.** Sponsor clicks are first-party aggregates and the report endpoint is admin-only (`scripts-wp/live_snippets/0342_Referral_click_tracking___revenue_log.php:264-266`). There are no per-sponsor impressions, no advertiser dashboard, and GA4 events are consent-gated (`scripts-wp/snippet_conversion_events.php:200-210`). **VERIFIED.** The site promises reach but gives a renewing buyer no report to justify the next `$79`.

### Verdict

| Question | Answer |
|---|---|
| Can a buyer discover the offer? | Yes, but the main sitewide sponsor surface is weak on mobile and the board is hidden. |
| Can a buyer understand the price? | Yes on the live five-product offer. The local checkout branch would break that. |
| Can a buyer pay without a call? | Yes. Stripe Checkout works and prices are inline. |
| Can a buyer trust the scarcity claim? | Currently no: the only sold slot is hidden, and the sponsor’s name is blank. |
| Can the owner prove the placement worked? | Not with an advertiser-facing report. |
| Is the offer promise consistent with fulfilment? | Not fully: “first 3 sponsors get their first 4 weeks free” is an inquiry-only promise, while self-serve checkout always charges `$79`. |

The checkout is the strongest part of the funnel. The weak points are inventory presentation, offer drift, the free-slot promise, and proof of value.

---

## 2. Funnel map (a–g)

### a. Acquisition and discovery

**What happens now**

- The homepage carries a text CTA “Advertise from $29” pointing at `/en/advertise/` (live `/en/home/`). **VERIFIED.**
- The header’s primary CTA is “Submit Tool”, not “Advertise”; advertising is in the footer and mobile company links (`scripts-wp/snippet_site_links.php:246,522,561`). **VERIFIED.**
- The sitewide rail/strip is the most repeated advertising surface. On screens below 1400px the rails disappear and only the horizontal strip remains (`scripts-wp/snippet_sponsor_slots.php` CSS around `:649` and the 1400px breakpoint). **VERIFIED.**

**Assessment**

The acquisition path exists, but the repeated surface is not a clear advertising CTA. On mobile the only always-present prompt is a small pill reading “Advertise here”, while the desktop rail has a stronger card. **INFERRED:** this likely under-serves the highest-intent mobile visitor, but no mobile traffic split was supplied.

### b. Landing page `/advertise/`

**What happens now**

- Title: “Advertise to Designers – From $29, Live Same Day”. Meta description: “placements from $29, launch bundle $199”. **VERIFIED** in live HTML.
- Hero: “Choose a placement →” and “I have a question”. **VERIFIED.**
- Placements: “Six ways to reach our readers”, “all five, launched together”, “$235 separately”, and “Founding sponsors: our first 3 sponsors get their first 4 weeks free … Ask for a founding slot”. **VERIFIED** in the live Elementor page (page `1409`, widget `14583042`).
- Facts row: tools, disciplines, slots, 24h reply. **VERIFIED.**
- The page copy lives in Elementor, not in the snippets. Changes to it are content changes, not code changes.

**Assessment**

The page is specific and credible. The “From $29” claim is true because discipline and deals placements are `$29`; the flagship sitewide slot is `$79`. The launch maths is correct for five products: `79 + 59 + 29 + 29 + 39 = 235`. The copy is currently coherent. The risk is the local checkout source, which adds newsletter and changes the bundle.

### c. Placement evaluation

**What happens now**

- The catalog has launch, sitewide slot, homepage, blog, discipline, deals, and newsletter in the local source (`scripts-wp/snippet_advertise_checkout.php:76-118`). **VERIFIED.**
- The live advertise page says there are six ways, with a five-part launch. **VERIFIED.**
- The live inventory REST response reports `total=6`, `taken=1`, `left=5`, price `$79 per 4 weeks`, claim URL `https://thedesigntools.site/advertise/#sponsor-slot`. **VERIFIED.**
- The live sponsor object has `name=""` and tagline “Yurundo Flyer Maker”, so the card renders an empty `<span class="tdt-slot__name"></span>` (`scripts-wp/snippet_sponsor_slots.php:432`). **VERIFIED.**
- The live board has six tiles but the grid is `hidden` because only one sponsor is sold. **VERIFIED.**
- The panel says “Claim a slot” and links to `#sponsor-slot`; it does not show availability because `tdt_slots_show_counts()` is false. **VERIFIED.**

**Assessment**

The evaluation surface has three problems at once: the strongest proof is hidden, the sponsor’s name is blank, and the rail’s open card reads “Founding rate” rather than a concrete count. A buyer who looks closely sees a broken sponsor card and a board that says five slots are open while showing no slots.

### d. CTA and path selection

**What happens now**

- `/advertise/` has two primary paths: “Choose a placement” (scroll to placements) and “I have a question” (inquiry). **VERIFIED.**
- The placement cards route to `/advertise/book/?product=…`; the slot card and board also route to checkout (`scripts-wp/snippet_sponsor_slots.php:897,918-930`). **VERIFIED.**
- The live page also offers a founding/free inquiry path, separate from checkout. **VERIFIED.**

**Assessment**

There are multiple CTA labels: “Choose a placement”, “Claim a slot”, “Buy now”, “Advertise here”, “Ask for a founding slot”, and “Send an inquiry”. The paths are understandable, but the labels do not consistently describe the same action. The free-slot path is the most serious inconsistency because it sits beside a checkout that always charges.

### e. Booking and checkout `/advertise/book/`

**What happens now**

- The page is public and sells all products. The live page returns `200`. **VERIFIED.**
- Checkout creates a Stripe Checkout session with inline prices, `tax_behavior=inclusive`, one-time payment, and no auto-renewal (`scripts-wp/snippet_advertise_checkout.php:537-566`). **VERIFIED.**
- Limited products (slot, homepage, launch) hold inventory for 35 minutes and lock bookings (`:404-425`, `:595-608`). **VERIFIED.**
- The buyer must tick the refund/terms box (`:821`), and the checkout route rejects a missing agreement (`:594`). **VERIFIED.**
- There is no sign-in gate on checkout; the buyer supplies an email and receives a sign-in link after payment (`:582-612`, `:720-729`). **VERIFIED.**
- Fulfilment is via the Stripe webhook and creates advertiser campaigns; a launch creates each included placement (`scripts-wp/snippet_advertise_checkout.php:668-705`). **VERIFIED.**
- The no-JS fallback is only: “Booking needs JavaScript. Send an inquiry instead.” (`:805`). **VERIFIED.**

**Assessment**

This is a working self-serve checkout. The biggest defect is not the payment flow: it is that the page is indexable despite a `noindex` filter (`scripts-wp/snippet_advertise_checkout.php:735-737`; live HTML has `<meta name="robots" content="index, follow…">`). The filter uses `is_page( 'advertise/book' )`, which does not match the live nested page. **VERIFIED.** An indexable, JavaScript-dependent booking page with almost no static content is a thin-content and user-experience problem.

### f. Inquiry fallback

**What happens now**

- The advertise form posts to `admin-ajax.php`, uses a nonce and a honeypot, and is rate-limited to 10 submissions per hour (`scripts-wp/snippet_tool_rendering_329.php:4737-4788`, `:4942-4948`). **VERIFIED.**
- It stores the inquiry before sending email, so a mail failure does not lose the lead (`:4988-4994`). **VERIFIED.**
- reCAPTCHA covers newsletter, tool, prompt, and trend submissions but not the advertise inquiry (`scripts-wp/snippet_recaptcha.php:129-165`). **VERIFIED.**
- The fallback form options come from the same catalog as checkout; in the local source that includes newsletter (`scripts-wp/snippet_tool_rendering_329.php:4770-4780`). **VERIFIED.**

**Assessment**

The form is a credible fallback. The absence of reCAPTCHA is a deliberate trade-off: honeypot, nonce, and rate limit remain, and manual review is the backstop. **INFERRED:** spam risk is moderate, not urgent. The form inherits any catalog drift from checkout, so fixing the catalog is more important than adding another captcha.

### g. Post-purchase, renewal, and proof

**What happens now**

- Stripe webhook fulfilment, receipts, campaign drafts, dashboard launch, and day-5 auto-launch are implemented (`scripts-wp/snippet_advertise_checkout.php:668-729`). **VERIFIED.**
- Sponsor clicks are logged as daily aggregates with no IP or cookie (`scripts-wp/live_snippets/0342_Referral_click_tracking___revenue_log.php:24-36`). **VERIFIED.**
- The sponsor click report is admin-only; there is no advertiser-facing report (`:264-266`). **VERIFIED.**
- There are no per-sponsor impressions. GA4 outbound events exist but are consent-gated (`scripts-wp/snippet_conversion_events.php:200-210`). **VERIFIED.**
- The site promises “cards go live the same day” and “24h reply”. Those are operational claims; the code supports draft creation and launch, but the live fulfilment time was not tested with a real purchase. **INFERRED.**

**Assessment**

A buyer can pay and launch, but cannot see impressions, clicks, or a simple end-of-run summary. That makes renewal a trust decision rather than a measured one.

---

## 3. Sales-readiness scorecard

| Area | Status | Evidence | Why it matters |
|---|---|---|---|
| Offer clarity | **Partial** | Six live ways, five-part launch, `$199` vs `$235`; local source adds newsletter and a sixth launch part (`snippet_advertise_checkout.php:82-84,111-114`). | A deployed code drift would make the page and checkout disagree. |
| Price consistency | **Partial** | Live `$29`–`$199`; slot `$79`; launch maths correct live. `/sponsor.md` still quotes newsletter `$19–150` (`ai/sponsor.md:36`) though live page does not offer it. | Machine-readable files are part of the sales surface for AI assistants. |
| Count consistency | **Fail** | Homepage hero/footer `726+`; submit block `642 tools`; `/sponsor.md` jobs `870`; homepage jobs `1212+` (`snippet_agent_files.php:378`; live pages). | Contradictory numbers undermine every other claim. |
| Inventory visibility | **Fail** | Live `taken=1`, `left=5`; board grid `hidden`; panel omits availability (`snippet_sponsor_slots.php:371,510,927`). | The only proof of demand is suppressed. |
| Sponsor card quality | **Fail** | Live sponsor name is empty; tagline only (`snippet_sponsor_slots.php:432`; live `/en/advertise/`). | A blank card looks broken and reduces trust. |
| CTA consistency | **Partial** | “Choose a placement”, “Claim a slot”, “Buy now”, “Advertise here”, “Ask for a founding slot”. | Buyers must infer whether the actions differ. |
| Checkout | **Pass** | Live booking page works; Stripe inline pricing; holds; refund checkbox; webhook fulfilment (`snippet_advertise_checkout.php:537-608,668-705`). | This is the strongest part of the funnel. |
| No-JS fallback | **Partial** | Only a JavaScript warning and inquiry link (`snippet_advertise_checkout.php:805`). | Indexable page with no product content for crawlers or no-JS users. |
| SEO/indexing | **Fail** | Booking page is `index, follow` live despite `wp_robots` filter (`snippet_advertise_checkout.php:735-737`). | Thin, transactional page may be indexed and rank poorly. |
| Mobile advertising surface | **Partial** | Rails hidden below 1400px; strip remains but says only “Advertise here” (`snippet_sponsor_slots.php` CSS at `:649`). | Most mobile users never see the inventory board or the full offer. |
| Trust and disclosure | **Pass** | Every card is labelled Sponsored, `rel="nofollow sponsored noopener"`, and copy says rankings cannot be bought (`snippet_sponsor_slots.php:431`; live page). | This is a genuine differentiator. |
| Founding/free promise | **Fail** | Live page: first 3 sponsors get 4 weeks free. Checkout always charges `$79` (`snippet_advertise_checkout.php:553-555`). | A buyer who reads both cannot tell which is true. |
| Inquiry spam control | **Partial** | Nonce, honeypot, 10/hour; no reCAPTCHA (`snippet_tool_rendering_329.php:4942-4948`; `snippet_recaptcha.php:129-165`). | Acceptable for a reviewed queue; not a blocker. |
| Advertiser reporting | **Fail** | Admin-only click log; no impressions; no advertiser report (`0342…php:264-266`). | Renewal has no evidence base. |
| Post-purchase handoff | **Pass** | Webhook creates campaigns, receipts, dashboard, day-5 auto-launch (`snippet_advertise_checkout.php:668-729`). | The operational path exists. |

---

## 4. Hypotheses ranked by impact

These are ordered by expected effect on paid conversion and renewal. “Impact” is qualitative because the owner did not supply traffic or conversion data.

### H1 — Showing the first sale will lift slot conversion more than any copy change

**Claim:** A visible “1 of 6 taken · 5 open” board, a named sponsor, and an availability line in the claim panel will outperform the current hidden board and “Founding rate” card. **INFERRED.**

**Evidence:** Live inventory is `taken=1, left=5`; the board is `hidden`; the panel omits availability; the sponsor name is blank (`snippet_sponsor_slots.php:371,510,927`; live `/en/advertise/`). **VERIFIED.**

**Test:** Fix the state and compare slot-page checkout starts and bookings before/after over a fixed period. Minimum useful data: checkout starts, completed bookings, and slot-page views. None were supplied.

**Effort:** Low. **Priority:** Highest.

### H2 — Price and count drift is eroding trust at the point of decision

**Claim:** Contradictory numbers make buyers question whether the offer is maintained. The visible contradictions are homepage `642` vs `726+`, `/sponsor.md` jobs `870` vs homepage `1212+`, and the local checkout’s newsletter addition. **INFERRED.**

**Evidence:** Live homepage and submit block; live `/sponsor.md`; `scripts-wp/snippet_agent_files.php:378`; `scripts-wp/snippet_advertise_checkout.php:82-84,111-114`. **VERIFIED.**

**Test:** Fix the counts, then measure inquiry quality and checkout completion. A/B testing copy is not necessary; consistency is a baseline.

**Effort:** Low for code; content changes need owner review. **Priority:** High.

### H3 — The “first 3 sponsors free” promise conflicts with self-serve checkout

**Claim:** A buyer who reads “first 3 sponsors get their first 4 weeks free” and then sees “Pay $79 securely with Stripe” will either abandon or ask for a discount, creating manual work and distrust. **INFERRED.**

**Evidence:** Live `/advertise/` founding paragraph; checkout always charges the catalog price (`snippet_advertise_checkout.php:553-555`); no founding/free logic exists in the checkout path. **VERIFIED.**

**Test:** Either remove the free promise or implement a founding code/manual path. Compare inquiry-to-booking conversion and refund/dispute rate.

**Effort:** Low to remove; medium to implement. **Priority:** High.

### H4 — Renewal is limited by the absence of advertiser proof

**Claim:** Advertisers renew when they can see clicks, impressions, or a simple end-of-run summary. The current admin-only click log cannot support that conversation. **INFERRED.**

**Evidence:** `0342…php:264-266` admin-only; no per-sponsor impressions; GA4 consent-gated (`snippet_conversion_events.php:200-210`). **VERIFIED.**

**Test:** Add a per-sponsor end-of-run email with first-party clicks and, if available, UTM-attributed sessions from the sponsor’s own analytics. Measure renewal rate before/after. This requires owner data and a reporting decision.

**Effort:** Medium. **Priority:** High for repeat revenue.

### H5 — Cold-load anchors and mobile surfaces lose high-intent visitors

**Claim:** Direct loads of `/advertise/#sponsor-slot` and `/advertise/#inquiry` can land well above the target because late layout shift breaks native fragment scrolling; `#sponsor-slot` also lacks a scroll margin. **VERIFIED** in live browser checks (cold load landed around `scrollY≈273` while the target was near `3033`); **INFERRED** as a conversion loss.

**Evidence:** `#inquiry,#placements` have scroll margins but `#sponsor-slot` does not (`scripts-wp/snippet_advertise_funnel_utm.php:49`); the live page’s late-loading layout shifts the target. **VERIFIED.**

**Test:** Add a load-time fragment re-scroll or a server-rendered anchor target, then measure CTA click-through to checkout. On mobile, the board is hidden entirely.

**Effort:** Low to medium. **Priority:** Medium.

### H6 — Agent-facing files are stale and can send AI buyers to the wrong offer

**Claim:** `/sponsor.md` and `/llms.txt` shape how AI assistants describe the offer. Stale counts and a newsletter price that is not live create wrong answers. **INFERRED.**

**Evidence:** `ai/sponsor.md:12,36` says 624 tools and newsletter `$19–150`; `ai/llms.txt:3` says 624; live `/sponsor.md` says 870 jobs; homepage says `1212+`. `scripts-wp/snippet_agent_files.php:378` uses the snapshot jobs count. **VERIFIED.**

**Test:** Refresh agent files, then sample AI-assistant answers or query logs if available. No query logs were supplied.

**Effort:** Low for code/counts; content review for newsletter. **Priority:** Medium.

### H7 — The indexable booking page is thin and JavaScript-dependent

**Claim:** `/advertise/book/` should not be indexed in its current state; it has no static product content beyond a no-JS warning. **VERIFIED** live robots meta and HTML; **INFERRED** SEO/index-quality risk.

**Evidence:** `wp_robots` filter at `snippet_advertise_checkout.php:735-737` does not match the live nested page; live HTML is `index, follow`; no-JS fallback at `:805`. **VERIFIED.**

**Test:** Fix the filter and verify the live robots meta; optionally add server-rendered product summaries for no-JS users. Measure indexed-page impressions in Search Console.

**Effort:** Low for noindex; medium for static fallback. **Priority:** Medium-low.

---

## 5. Quick wins: applied and deliberately not applied

### Applied on `audit/advertising-fixes`

The implementation is intentionally limited to presentation and consistency. It does not touch authentication, sessions, password or secret storage, payment amounts, Stripe logic, database schema, or the Elementor page copy.

Only this report is committed on the branch. The snippet and contract-test edits are in the working tree, uncommitted, because `scripts-wp/snippet_sponsor_slots.php` already contained unrelated uncommitted changes that should not be swept into the audit commit.

1. **Visible inventory after the first sale.** `tdt_slots_show_counts()` now shows counts from the first taken slot, so the live `1 of 6` state produces a visible board, bar, and count.
2. **Board is no longer hidden at one sponsor.** The six tiles render whenever the board is shown, including sold and available slots.
3. **Fallback when every slot is taken.** The rail card, strip, claim panel, card view, and board switch to a waitlist message and a waitlist link rather than offering checkout for a sold-out product.
4. **One slot CTA label.** “Claim a slot” is used on the card, board, and panel; the strip uses the same action with the live count. “Buy now” is removed from the slot card.
5. **Availability in the claim panel.** The panel shows the number of open slots once counts are visible, and an explicit all-taken state when none remain.
6. **Consistent jobs count in agent files.** `/sponsor.md` uses the live job count rather than the monthly snapshot.
7. **Anchor margin for the slot board.** `#sponsor-slot` gets the same sticky-header scroll margin as `#inquiry` and `#placements`.

**Verification:** `python3 scripts-wp/test_advertising_funnel_contract.py -v` passes 6/6; the existing `python3 scripts-wp/test_advertiser_inquiries_contract.py -v` passes 3/3. PHP syntax checks pass for the edited snippet files (the snippets omit `<?php`, so the check prepends it; `snippet_advertise_checkout.php` already includes the tag). No live deployment was performed.

### Deliberately not applied

- **No price changes.** The live `$29`, `$39`, `$59`, `$79`, and `$199` amounts are untouched. The local checkout’s newsletter `$19` is not promoted or removed without owner confirmation.
- **No change to the “first 3 sponsors free” promise.** That is an owner pricing/policy decision, not a code cleanup.
- **No live Elementor edits.** The `642 tools` submit block, the “all five” launch copy, and the homepage CTA are content in Elementor, not in this branch.
- **No auth, session, payment, webhook, or database changes.**
- **No advertiser reporting build.** It needs a reporting model and owner agreement on what to disclose.
- **No noindex change in this pass.** The live booking-page bug is documented; changing indexing is an SEO decision and should be verified after deployment.

---

## 6. Open questions, limitations, and recommended next steps

### Three unanswered questions for the owner

1. **What is the intended sitewide slot price?** The live site and checkout use `$79 per 4 weeks`. The local source and page copy also use “founding rate”, but there is no founding-price mechanism. Should `$79` stand, or should founding sponsors get a different price or a free first month?
2. **Should the newsletter spotlight be sold?** The live page does not offer it. The local checkout source adds a `$19` newsletter placement and a sixth launch component. If it should be live, the page, bundle price, and `$235` maths all need an owner-approved update; if not, the local catalog should be trimmed before deployment.
3. **What traffic, subscriber, and sponsor-enquiry data exists?** To test H1, H4, and H6, I need page views for `/advertise/` and `/advertise/book/`, checkout starts and completions, sponsor inquiries, newsletter subscribers, and any sponsor feedback. None were supplied, so this audit deliberately makes no conversion or revenue claims.

### What I could not verify

- No real Stripe transaction was completed. Checkout behaviour is verified from code and live page rendering, not from a live charge.
- No advertiser dashboard or end-of-run report exists to inspect.
- No traffic, conversion, subscriber, or revenue analytics were provided.
- No screen-reader or keyboard traversal of the sponsor panel was performed.
- The live site is WordPress 7.1.4 with Elementor 4.3.5; the local checkout source may not match the deployed snippet exactly. The newsletter discrepancy is the clearest example.
- The working tree contains extensive pre-existing user changes, including the current `tdt_slots_show_counts()` behaviour. This branch does not overwrite or commit those unrelated changes.

### Recommended order after this pass

1. Fix the live sponsor card’s empty name and verify the board at one, five, and six sold slots.
2. Decide H2 and H3: either publish the newsletter and update every price/count, or remove it from the local catalog; either honour the founding-free promise or remove it.
3. Fix the booking-page `noindex` filter and verify the live robots meta.
4. Add a per-sponsor end-of-run summary using first-party clicks and, if the owner agrees, a simple impressions counter.
5. Refresh `/sponsor.md` and `/llms.txt` after the offer is settled.
6. Add a load-time fragment re-scroll for cold `#sponsor-slot` and `#inquiry` loads.

---

## Appendix: evidence index

### Live URLs checked

- `https://thedesigntools.site/en/home/`
- `https://thedesigntools.site/en/advertise/`
- `https://thedesigntools.site/en/advertise/book/?product=slot`
- `https://thedesigntools.site/sponsor.md`
- Live sponsor inventory REST response from the audit session (`total=6`, `taken=1`, `left=5`, `$79 per 4 weeks`)

### Primary code references

Line numbers for `scripts-wp/snippet_sponsor_slots.php` refer to the audited pre-fix copy. The quick wins in section 5 add lines, so the current file is shifted by roughly 1–22 lines; use the symbol names in section 5 to locate the changed code.

- `scripts-wp/snippet_sponsor_slots.php:371` — count visibility gate
- `scripts-wp/snippet_sponsor_slots.php:432` — sponsor card name rendering
- `scripts-wp/snippet_sponsor_slots.php:449-453` — open card
- `scripts-wp/snippet_sponsor_slots.php:507-514` — claim panel
- `scripts-wp/snippet_sponsor_slots.php:548-552` — strip
- `scripts-wp/snippet_sponsor_slots.php:897-930` — card and board
- `scripts-wp/snippet_sponsor_slots.php:927` — board hidden at one sponsor
- `scripts-wp/snippet_advertise_checkout.php:63,82-84,111-114` — newsletter and launch bundle drift
- `scripts-wp/snippet_advertise_checkout.php:537-566` — Stripe session and inline price
- `scripts-wp/snippet_advertise_checkout.php:735-737` — `noindex` filter
- `scripts-wp/snippet_advertise_checkout.php:805` — no-JS fallback
- `scripts-wp/snippet_advertise_funnel_utm.php:49` — anchor scroll margins
- `scripts-wp/snippet_tool_rendering_329.php:4737-4788,4942-4948` — inquiry form and spam controls
- `scripts-wp/snippet_recaptcha.php:129-165` — reCAPTCHA coverage
- `scripts-wp/snippet_agent_files.php:378` — stale snapshot jobs count
- `scripts-wp/live_snippets/0342_Referral_click_tracking___revenue_log.php:264-266` — admin-only sponsor click report
- `scripts-wp/snippet_conversion_events.php:200-210` — consent-gated GA4 events
- `ai/sponsor.md:12,36` — stale tool count and newsletter price
- `ai/llms.txt:3` — stale tool count

---

*This report is read-only evidence plus the limited quick-win implementation described in section 5. No live production content, payment amount, authentication path, or database schema was changed.*
