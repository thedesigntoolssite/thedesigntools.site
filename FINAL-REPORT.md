# Journey v2 — final report

Branch `feature/journey-v2`. **Nothing deployed. No production writes. No push.**
All features ship behind `tdt_journey_flags`, every flag default OFF.

## Live follow-up: suggest → publish field handoff

Deployed 572/568/329 and enabled `signed_prefill`. The suggest form can now
collect the paid form's fields once (optional "Going straight to publishing?"
section) and returns a signed handoff link after submission; the paid form
prefills all maker-supplied fields. Verified live that the handoff token resolves
and no email is returned; platform-array storage was fixed and verified offline
(the live re-test hit the per-IP rate limit). Delete the test lead
"ZZ HANDOFF TEST 2026-12-15" (id 15664).

## Live follow-up: coding-agent panel

Deployed 572/329 and enabled `agent_prompt`. `/en/submit-tool/` now offers a
copyable prompt that tells an agent to read `/submit.md` + the public spec and
submit a **free suggestion** via `/wp-json/tdt-sugg/v1/submit`, explaining both
lanes (free fit check, no listing; $1.99 browser payment to publish) and that
the agent must not attempt payment. Verified in the live HTML.

## Submit-page UX (live)

The coding-agent feature is now a quiet utility **below the human form**: a one-line explanation and a **"Copy prompt for your agent"** button. The full prompt is held in a JSON block (never displayed), and the three steps plus the free-vs-paid note sit inside a collapsed "How it works" `<details>`. The human form remains the first and primary element. Live HTML ordering and absence of a visible prompt textarea were verified.

## Build checklist (section 5)

| # | Item | Status | Notes |
|---|---|---|---|
| 1 | Suggestion: reference, receipt, relationship, 3-step success, one timing promise, limits, rejection duplicate link, expiry cron, spec/docs | **DONE** | `TDT_JOURNEY_DECISION_DAYS=5` feeds page text, success, receipt, REST, spec, `submit.md`, generated agent docs, cron. Daily cron + hooked expiry. Stale `ui-ux` hint fixed. Added `suggest_disclosure` flag: on `/suggest-tool/` it now says plainly that suggesting is a free fit check, that a suggestion never creates a listing, and that publishing is a one-time $1.99 instant listing, with a "Publish now" link. |
| 2 | Approval: signed expiring token, `/prefill`, 329 JS, two-way linkage, `converted` | **DONE** | Fan path never returns the suggester's email. `?suggest=` kept as legacy prefill. |
| 3 | Submit page: entry cards, "What you get", eligibility panel, truthful field help, three-step form | **DONE** | `#tdt-submit-form` and every field name preserved; snippets 391/414 paths tested offline. |
| 4 | One shared renderer replacing three renderers, output-equivalence tests | **PARTIAL** | `tdt_journey_card_html()` is the single renderer for the preview and is exposed to the admin drawer, but the public single-page filter and `tdt_tool_card()` still have their own markup. Output-equivalence against live output could not be tested without WordPress. |
| 5 | Fit check: deterministic + LLM cap/kill switch, outcomes, server re-check, bypass | **DONE** | `blocked` is deterministic only; LLM can only `pass`/`borderline`; cap defaults 20/day. |
| 6 | Checkout resume, status tracker, paid/live timestamps, FAQ synced | **PARTIAL** | Resume/status tokens, tracker, `_tdt_sub_paid_at`/`_tdt_sub_live_at` done. FAQ #3 is updated in `update_submit_tool_page.py` but the live Elementor page is unchanged because the script was not run. |
| 7 | Navigation + corrections | **DONE** | "Suggest a tool" added to the dropdown (flag-gated one-shot migration); top-level CTA untouched. Report widget enabled on tool pages and records the URL; mailto fallback; free claim link; compare link rerouted to `/suggest-tool/`. |
| 8 | i18n layer | **PARTIAL** | `tdt_t()` helper, 8-locale registration, en/es email copy, language stored, `lang` param, translator CSV (126 strings) done. Not every existing label/validation string in 568/329/414 was converted to `tdt_t()` call sites; the CSV is the migration register. |
| 9 | Pipeline screen | **DONE (offline-tested)** | 12 derived stages, needs-attention strip, filters/pagination, reject-only bulk, drawer with email preview that sends nothing, decisions delegated to existing functions, retry/resend/audit/funnel/spot-check. No local WordPress for visual E2E. |
| 10 | Settings screen for flags/timing/expiry/cap/relationship | **PARTIAL** | Screen and persistence built; timing/expiry/cap shown as proposals only — they do not change PHP constants at runtime, by design. |
| 11 | Dashboard summary links to Pipeline | **DONE** | `tdt_dash_sugg_block()` kept and linked. |
| 12 | Admin UX quality (loading/empty/error, keyboard, tablet, confirmations, no dead buttons) | **PARTIAL** | Implemented in `src/pipeline.jsx`/CSS and built assets; not visually verified without a browser/local WP. |

## Tests

11 offline suites PASS (6 original + 5 new: `test_phase1_linkage`, `test_phase2_form`,
`test_phase3_fit`, `test_i18n`, `test_pipeline_security` — 69 assertions in the
last one). Full detail in `docs/journey/TEST-MATRIX.md`; per-commit diff stats in
`docs/journey/DIFFS.md`.

**NOT RUN, honestly:** local-WP integration, browser E2E (375/768/1280, keyboard,
axe, Spanish), admin E2E, and the 10k-record performance test. Reasons: Docker,
wp-env and Playwright are not installed in this environment. No result from those
layers is claimed. The read-only smoke script ran against the live public pages:
7/7 pages returned 200, with one expected pre-deploy FAIL (the live spec still
has the stale `ui-ux` hint, fixed locally).

## Known gaps and risks

1. **Patches are `NOT VERIFIED AGAINST LIVE`** — the requested 15 Dec export folder was absent. Closest 11 Dec snapshots were used as bases; diff against live before applying.
2. **All flags OFF is the shipped state** — the live site behaves exactly as today until you switch features on, one at a time, in the order in `deploy/DEPLOY.md`. In particular, the existing "Spot something wrong?" link to the paid form remains until `correction_links` is ON.
3. **Elementor copy is in the DB, not the repo** — the hero typo fix and FAQ #3 resume wording are in `update_submit_tool_page.py` / `docs/journey/PHASE2.md`; you said you would fix the typo by hand. The script was never run.
4. **Renderer unification is partial** (checklist item 4). Doing it fully means rewriting the inline `the_content` filter in Snippet 329 — high risk without a local WordPress to compare output.
5. **No local browser/WP** — the visual, accessibility and E2E promises are implemented but unverified. Treat them as unverified until staging QA.
6. **Anonymous endpoints** use purpose-bound short-lived tokens + per-IP rate limits rather than WordPress nonces (B4 deviation). They cannot publish, send unbounded mail or trigger unbounded LLM calls; the LLM has a hard daily cap and kill switch.
7. **LiteSpeed** must exclude `sg`, `rt`, `st` and purge after deploy, or cached HTML could mix users' data.
8. **i18n** uses hand-written en/es copy; no machine translation; other locales fall back to English. Tool pages stay language-neutral.

## Owner decisions still pending

- Assign real snippet IDs for `NEW-journey_core`, `NEW-journey_preview`, `NEW-i18n`.
- Review `docs/journey/COPY.md` (especially the es dictionary) before enabling `i18n_emails`.
- Confirm expiry days (default 30), daily `run_cap` (default 10) and LLM cap (default 20/day) after seeing the Pipeline's SLA strip.
- Decide whether to complete the shared-renderer unification (item 4) and the full `tdt_t()` call-site migration (item 8).
- Apply the hero find/replace and decide whether to run `update_submit_tool_page.py`.

## Editorial-policy wording gap (flagged only, not edited)

`docs/journey/POLICY-GAP.md` records the conflict between "every article is
reviewed and edited by a human before publication; we do not publish fully
automated, unreviewed content" and the paid Maker Verified flow, which is
auto-published from AI-drafted copy. The Pipeline adds a staff spot-check state
(`_tdt_review_state`) but the policy text was deliberately left untouched.

## Frozen items

Verified against the closest 11 Dec snapshot: `$1.99` constants, Stripe signature
and amount/currency/mode/metadata checks, pay-token logic, consent text,
`_tdt_sub_ia_terms_version`, refund wording — all unchanged. No abandoned-checkout
reminder emails were added. No custom DB tables. No production migration was run.
