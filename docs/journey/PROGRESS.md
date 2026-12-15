# Journey v2 — progress

Branch: `feature/journey-v2`. Nothing on this branch is deployed. No production writes.

Last updated: 2026-12-15.

## Ordered task list

- [x] Create branch `feature/journey-v2` (created from pre-existing dirty `audit/advertising-fixes`; only Journey-v2 files will be committed)
- [x] Baseline: six existing suites run and recorded in `docs/journey/BASELINE.txt` — all PASS
- [x] Check `scripts-wp/live_snippets_export_20261215/` — **absent**. Per continuation Part 1, continue and produce `deploy/patches/<snippet>.patch` marked `NOT VERIFIED AGAINST LIVE`
- [x] Docs skeleton (COPY.md, DECISIONS.md, BLOCKERS.md, TEST-MATRIX.md)
- [x] B2/B5 read-only verifications: Report widget records same-site page URL; claim flow works signed-out via one-time link/code and shows sign-in when claimed; three maker destinations reported
- [x] Phase 1: linkage, receipt, timing, relationship, signed prefill, corrections, compare reroute, daily cron, tests (committed)
- [x] Phase 2: entry cards, disclosure/eligibility, 3-step form, shared renderer + preview, nav, page-copy script diff, tests
- [x] Phase 3: fit check, checkout resume, status tracker, paid/live timestamps, tests
- [x] Phase 4: TDT Admin Pipeline, settings screen, dashboard summary, funnel, audit log, tests (committed)
- [x] Phase 5: i18n helper, call-site migration, language capture, translator CSV, tests (committed)
- [x] Test program: 11 offline suites PASS; integration/E2E/admin-E2E/performance NOT RUN (no Docker/wp-env/Playwright) — see TEST-MATRIX.md
- [x] Deploy kit (`deploy/DEPLOY.md`, patches, read-only smoke script) and FINAL-REPORT.md
- [x] Suggest-page clarity pass: `suggest_disclosure` flag, 3-step "How this works", explicit $1.99 / approval ≠ listing, instant-listing CTA, manual page-intro find/replace in `SUGGEST-COPY.md`

## Known issues

- Working tree contained unrelated pre-existing modifications/untracked files at branch creation. Do not stage them.
- Live export folder absent → all patches are `NOT VERIFIED AGAINST LIVE`.
- `snippet_ui.php` is inactive Snippet 7; do not edit. Snippet 329 mirror is `scripts-wp/snippet_tool_rendering_329.php`.

## Next

Phase 1 implementation after setting up docs and running the read-only verifications.
