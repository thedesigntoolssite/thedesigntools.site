# Phase 3 — fit check, checkout resume, status tracker

## Files changed
- `scripts-wp/snippet_journey_core.php` — fit-check function + `/fit-check`, `/order-status`, `/resume` endpoints; resume/status token helpers; LLM cost cap (option `tdt_journey_llm_cap`, default 20/day) and kill switch (`fit_check_llm`).
- `scripts-wp/snippet_instant_approval.php` (Snippet 414) — authoritative deterministic re-check in `tdt_ia_handle_submit()` with approved-suggestion bypass; status token on `success_url`, resume token on `cancel_url` (Stripe amount/currency/mode/metadata and pay-token logic untouched); `_tdt_sub_paid_at` / `_tdt_sub_live_at`; status tracker replacing the `?paid=1` banner when the flag is on.
- `scripts-wp/snippet_tool_rendering_329.php` — fit check on "Next" from step 1 (pass / borderline / blocked with reason); resume JS for `?rt=`.
- `scripts-wp/update_submit_tool_page.py` — FAQ "What if I leave checkout?" now describes resume (not run).
- `scripts-wp/test_phase3_fit.php` — new offline suite.

## Tests
`php scripts-wp/test_phase3_fit.php` → ALL PASS (15 assertions). Lint clean. Six existing suites + phase 1/2 suites remain green.

## Notes
- Webhook remains the only source of truth for "paid"; the polling client never marks anything paid.
- Polling: 2/4/8/16/30s… capped at ~10 minutes, then "we'll email you the link".
- Live state actions: view live page, `/manage-listing/`, "Get a badge for your site" (link to the existing block on the live page, no duplicated code), one Launch Week link.
- `borderline` can come from the LLM or deterministic soft fit; `blocked` is deterministic only. The LLM is capped and cannot publish or block.
- LiteSpeed exclusions needed for `?sg=`, `?rt=`, `?st=` (deploy notes).
