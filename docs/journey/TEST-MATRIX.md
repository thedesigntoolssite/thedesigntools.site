# Journey v2 — test matrix

Legend: PASS / FAIL / NOT RUN (with reason). Baseline recorded in `BASELINE.txt`.

| Layer | Case | Result | Notes |
|---|---|---|---|
| Regression | six existing PHP suites (baseline) | PASS | 2026-12-15, see BASELINE.txt |
| Unit/offline | token sign/verify/tamper/expiry/wrong purpose | NOT RUN | Phase 1 pending |
| Unit/offline | receipt content, per-email/IP limits, relationship branching | NOT RUN | Phase 1 pending |
| Unit/offline | renderer equivalence, derived stage, state machine | NOT RUN | Phases 2/4 pending |
| Integration | local WP REST/AJAX/cron/mail/webhook | NOT RUN | environment check pending |
| E2E browser | public journey, viewports, keyboard, axe | NOT RUN | environment check pending |
| Admin E2E | Pipeline filters/drawer/email preview/audit/funnel | NOT RUN | environment check pending |
| Security | roles, nonce, XSS, SSRF, IDOR, abuse, log grep | NOT RUN | environment check pending |
| Performance | 10k seeded records, bounded queries | NOT RUN | environment check pending |
| Regression | legacy fixtures, frozen regions diff | NOT RUN | final phase pending |
