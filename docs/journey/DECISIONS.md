# Journey v2 — decisions and judgment calls

Safest default used where the spec did not decide; amend freely.

| # | Decision | Reason |
|---|---|---|
| 1 | Branch created from the dirty working tree; commit only Journey-v2 files | Preserve unrelated pre-existing user work |
| 2 | Live export folder absent → continue, emit patches labelled `NOT VERIFIED AGAINST LIVE` | Explicit override in continuation Part 1 |
| 3 | All new behaviour behind `tdt_journey_flags`, every flag default OFF | Section 3 requirement; flags OFF must equal today |
| 4 | Snippet 329 editable mirror = `scripts-wp/snippet_tool_rendering_329.php`; `snippet_ui.php` untouched | Settled decision B1 |
| 5 | `/manage-listing/` is the single Manage-listing destination; `/maker/` stays claim/reply | Settled decision B5 |
| 6 | No tokens in cached HTML; public `form-token` endpoint issues short-lived purpose-bound tokens | Settled decision B4 |
| 7 | Frozen items untouched: $1.99 constants, Stripe signature/amount/currency/mode/metadata checks, pay token, consent text, terms version, refund wording | Ground rules |
| 8 | No abandoned-checkout reminder emails; note only | Ground rules |
| 9 | No custom DB tables; post meta and existing CPTs only | Ground rules |
| 10 | Placeholder snippet IDs `NEW-journey_core`, `NEW-journey_preview`, `NEW-i18n` | Settled decision B6 |
| 11 | Timing constant `TDT_JOURNEY_DECISION_DAYS = 5`; cron daily, `run_cap` default 10 | Settled decision B3 |
