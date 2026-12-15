# Phase 2 — entry cards, disclosure, three-step form, preview

## Files changed
- `scripts-wp/snippet_tool_rendering_329.php` (live Snippet 329) — entry cards, "What you get" + D7 eligibility panels, truthful "why" help, three flag-gated steps keeping `#tdt-submit-form` and every field name, stateless preview panel, free correction/claim links (from Phase 1).
- `scripts-wp/snippet_tool_suggestions.php` (Snippet 568) — entry cards on the suggest form.
- `scripts-wp/snippet_journey_preview.php` (NEW-journey_preview) — one shared server-side card renderer + no-store stateless `/wp-json/tdt-sub/v1/preview`.
- `scripts-wp/snippet_site_links.php` (Snippet 392) — flag-gated one-shot migration adding "Suggest a tool" to the "Get listed" dropdown on desktop and mobile; top-level "Submit Tool" CTA untouched.
- `scripts-wp/update_submit_tool_page.py` — copy synced to live + corrected hero (NOT RUN).
- `scripts-wp/test_phase2_form.php` — new offline suite.

## Tests
- `php scripts-wp/test_phase2_form.php` → ALL PASS (18 assertions).
- Six existing suites + `test_phase1_linkage.php` → ALL PASS after the phase.
- PHP lint with prepended `<?php` on every touched snippet → clean.

## Hero typo — manual Elementor find/replace (you said you will do this by hand)

Find:
```
Publish your design tool for $1.99 USD total. This small, one-time fee helps filter out spam low effort tools and mantain our site.
```
Replace:
```
Publish your design tool for $1.99 USD total. This small, one-time fee helps filter out spam, low-effort tools and maintain our site.
```

## Writer-script output vs live text — every difference

The script now reproduces the live hero text **with the typo corrected**, and the form intro and four FAQs verbatim. Differences that remain by design:

| # | Live page | Script output | Why |
|---|---|---|---|
| 1 | "mantain" | "maintain" | Intentional typo fix; you apply it by hand |
| 2 | "spam low effort tools" | "spam, low-effort tools" | Same intentional copy fix |
| 3 | Jump bar / accepted-declined blocks missing | Script also omits them | Confirmed in Phase 0: they do not exist live; snippet 541 has no targets. Not added without your go |
| 4 | Entry cards / "What you get" / eligibility / 3-step / preview | Rendered by snippets 329/568, not the page | Keeps all new UI behind flags and out of Elementor DB |

## Run command (NOT RUN — for your deploy only)

```bash
# after backup: scripts-wp/backups/submit_tool_815_elementor_before_<date>.json
python3 scripts-wp/update_submit_tool_page.py
```
It needs `WP_APP_PASSWORD`; it writes to page 815. I did not run it.

## Known gaps / deviations
- The shared renderer is used by the preview and is available to the admin drawer; the public single-page filter still uses its own inline markup. Full one-renderer replacement is flagged in FINAL-REPORT as partial.
- Anonymous preview uses a signed short-lived token + per-IP rate limit, not a WP nonce (B4: nonces are unreliable without a WP cookie). Documented as a deliberate deviation.
- `form-token` is issued by `tdt_journey_core.php`; the preview JS fetches it on entering step 3, never embedded in cached HTML.
- LiteSpeed exclusions required for `?sg=`, `?rt=`, `?st=` (deploy notes).
