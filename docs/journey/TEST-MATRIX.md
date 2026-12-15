# Journey v2 — test matrix

Legend: PASS / FAIL / NOT RUN (with reason). Baseline recorded in `BASELINE.txt`.

## Environment
- Node 22 / npm 10 available. **Docker: missing. wp-env: missing. Playwright: missing.**
- Therefore the local-WP integration, browser E2E, admin E2E and 10k-record performance layers are NOT RUN. Best offline substitutes were built and run (columns "Unit/offline" and "Regression" below). No result from those layers is implied.
- Read-only smoke: `python3 deploy/post_deploy_smoke.py --base https://thedesigntools.site` works (GET only). Pre-deploy baseline: 7/7 pages 200, one expected FAIL — the live `/wp-json/tdt-sugg/v1/spec` still has the stale `ui-ux` hint, fixed locally but not deployed. (Python CA issue in this sandbox worked around with an unverified SSL context in the read-only smoke script only.)

| Layer | Case | Result | Notes |
|---|---|---|---|
| Regression | six existing PHP suites (baseline) | PASS | `BASELINE.txt` |
| Regression | six existing PHP suites after every phase | PASS | re-run after each phase |
| Unit/offline | Phase 1: tokens, receipt, limits, relationship, prefill privacy, linkage, cron, spec | PASS | `php scripts-wp/test_phase1_linkage.php` |
| Unit/offline | Phase 2: eligibility array, renderer escaping, SSRF, preview endpoint, flag-off inertness, source contracts | PASS | `php scripts-wp/test_phase2_form.php` |
| Unit/offline | Phase 3: fit outcomes, LLM cap, endpoint token, status mapping, resume, server re-check | PASS | `php scripts-wp/test_phase3_fit.php` |
| Unit/offline | Phase 5: fallback, Polylang, locale storage, en/es email copy, flag OFF | PASS | `php scripts-wp/test_i18n.php` |
| Unit/offline | Phase 4: Pipeline security (roles, nonce, stages, legacy no-mutation, funnel, redaction, audit, delegation, bulk, resend cap) | PASS | `php scripts-wp/test_pipeline_security.php` — 69 assertions, see PHASE4.md |
| Integration | local WP REST/AJAX/cron/mail/webhook | NOT RUN | Docker/wp-env unavailable; offline PHP substitutes above |
| E2E browser | public journey, 375/768/1280, keyboard, axe, Spanish | NOT RUN | Playwright and Docker unavailable |
| Admin E2E | Pipeline filters/drawer/email preview/audit/funnel | NOT RUN | no local WP |
| Security | role matrix, XSS, SSRF, IDOR, abuse, log grep | PARTIAL | offline token/XSS/SSRF/abuse assertions passed; full browser/role matrix NOT RUN (no local WP) |
| Performance | 10k records, bounded queries | NOT RUN | no local WP; code uses bounded WP_Query + transients |
| Regression | frozen regions unchanged | PASS for edited regions | $1.99 constants, Stripe verification, pay token, consent text, terms version, refund wording untouched; see FINAL-REPORT diff check |
| Smoke | live public GETs | PASS (baseline, one expected stale-spec FAIL) | read-only, not deployed yet |
