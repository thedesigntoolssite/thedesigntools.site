# Journey v2 — Phase 4: internal TDT Admin Pipeline

Branch `feature/journey-v2`. Nothing deployed, no production writes, no commits made by this task.

Phase 4 adds one staff-only screen that follows a lead from suggestion to live
listing, with derived stages, a needs-attention strip, a list table, a row
drawer, a funnel, an audit trail and a settings tab. The whole feature sits
behind `tdt_journey_flag('pipeline')`, which defaults OFF. With the flag OFF
the screen shows an "off" card, the routes 404, and no cron is scheduled.

## Files changed

| File | Change |
|---|---|
| `wordpress-plugins/tdt-admin/tdt-admin.php` | Requires the new class, registers `tdt-pipeline` (slug, label, `manage_options`, classic URL), registers + schedules the daily 7-day abandonment sweep only while the flag is on. |
| `wordpress-plugins/tdt-admin/includes/class-tdta-pipeline.php` | **New.** Unified read layer, stage derivation, attention counts, funnel, drawer detail, audit log, and the action methods. Delegates all sends/decisions/publication to the existing engines. |
| `wordpress-plugins/tdt-admin/includes/class-tdta-rest.php` | Nine namespaced routes under `tdt-admin/v1` (see below), each with its own permission callback; per-action nonce checks on every mutation. |
| `wordpress-plugins/tdt-admin/includes/class-tdta-menu.php` | Localizes `TDTA.pipeline` (flag state + one nonce per action). |
| `wordpress-plugins/tdt-admin/src/pipeline.jsx` | **New.** Queue, filters, pagination, needs-attention strip, drawer, funnel widget, settings form. |
| `wordpress-plugins/tdt-admin/src/app.jsx` | Routes the `tdt-pipeline` screen to the new component. |
| `wordpress-plugins/tdt-admin/src/app.css` | Pipeline styles, keyboard focus, tablet/phone breakpoints. |
| `wordpress-plugins/tdt-admin/assets/app.js`, `assets/app.css` | Rebuilt from `src/` with `node build.mjs` (node_modules already present). |
| `scripts-wp/snippet_dashboard.php` | `tdt_dash_sugg_block()` kept; now also links to the Pipeline and states that it is a summary. |
| `scripts-wp/test_pipeline_security.php` | **New.** Offline security/contract suite. |
| `docs/journey/PHASE4.md` | This file. |
| `docs/journey/POLICY-GAP.md` | **New.** Flag for the editorial-policy wording gap; no policy text edited. |

## API surface

All routes are staff-only; none is public.

- `GET /pipeline` — list with server-side filters (`stage`, `source`, `relationship`, `language`, `from`, `to`, `s`, `attention`, `paged`, `per_page`) and bounded transients.
- `GET /pipeline/detail?id=` — drawer payload.
- `POST /pipeline/decide` — one suggestion/submission at a time; calls `tdt_sg_decide()` or `tdt_sub_process_decision()`.
- `POST /pipeline/bulk-reject` — **the only bulk action**, reason preset required.
- `POST /pipeline/retry` — calls `tdt_ia_generate_draft_run()` (the 414 instant-retry path).
- `POST /pipeline/resend` — receipt/decision mail via the existing composers/senders, per-staff rate limit.
- `POST /pipeline/spot-check` — `_tdt_review_state`: `unreviewed` → `spot_checked`.
- `GET /pipeline/funnel?days=7|30|90` — six steps, rejections by reason, two medians.
- `GET|POST /pipeline/settings` — flags + numeric settings; the POST also works while the flag is OFF so staff can enable it.

`GET /pipeline/detail` and `POST /pipeline/bulk-reject` are additional to the
named list in the brief: the drawer and the bulk reject button need an endpoint.
They use the same gates as their siblings.

## Security contract

- `edit_posts` for reads (plus an explicit non-customer check), `manage_options`
  for every decision/settings/resend/retry/spot-check action.
- A colliding customer role is refused even if it has `edit_posts`; anonymous
  is refused. `manage_options` wins if an account holds both.
- Every endpoint has an independent `permission_callback`; no `__return_true`.
- Every mutation requires `_wpnonce` bound to its action name
  (`tdta_pipeline_<action>`), checked before the action layer runs.
- Ownership/IDOR control: target IDs must be positive and of the expected CPT;
  conversions are followed only through the Phase 1 linkage meta; legacy rows
  are read-only; spot-check needs a payment-linked tool.
- Full emails and raw signed-token values are redacted from responses, the
  email preview, the audit log and the UI. Stripe session links use only the
  session ID, never a pay token.
- One per-user resend limit (5/hour) via `tdt_journey_rate_ok()`.

## Tests

Run from the repo root on 2026-12-15 (PHP CLI, offline):

| Suite | Result |
|---|---|
| `php scripts-wp/test_pipeline_security.php` | **PASS** (69 assertions) |
| `php scripts-wp/test_tool_suggestions.php` | PASS |
| `php scripts-wp/test_customer_admin_guard.php` | PASS |
| `php scripts-wp/test_submission_ai_review.php` | PASS |
| `php scripts-wp/test_mail_menu.php` | PASS |
| `php scripts-wp/test_security_hardening.php` | PASS |
| `php scripts-wp/test_mcp_account_contract.php` | PASS |
| `php scripts-wp/test_phase1_linkage.php` | PASS (extra regression check) |

The new suite covers: flag default, customer/anonymous denial, role collision,
author/editor/admin matrix, every route's callback, missing/wrong/correct
nonces, derived stages, legacy no-mutation, attention counts, funnel shape,
preview/audit redaction, delegation of decisions/retry, bulk-reject-only rule,
resend cap, spot-check lineage, settings nonce/capability, and the no-email
7-day abandonment sweep. Browser E2E and an integration run against a real WP
install were **NOT RUN** (no local WP/browser harness in this workspace).

## Known gaps / honest notes

- **Exact email preview:** the body is composed by `tdt_sg_compose_email()` with
  no send, byte-for-byte from the site's copy, except that full addresses and
  signed-token values are masked before the response leaves the server. There
  is no second email template in this phase.
- **Timing, expiry and run cap** are PHP constants in the shared core. The
  settings form stores proposed values in `tdta_pipeline_settings`; they do
  **not** change those constants at runtime. The UI says so. The LLM cap is
  likewise stored only as a proposal; the `fit_check_llm` flag is a real kill
  switch already honoured by the core.
- `no_denormalized_meta`: the funnel and every stage are derived from live
  post meta/post dates. No denormalized meta was added.
- `abandon_stale()` changes state only for v2-linked checkouts and sends no
  email, per the ground rules. Legacy submissions are never touched.
- Spot-check deliberately refuses legacy tools (no payment lineage); those
  stay in the classic editor.
- The card preview uses `function_exists('tdt_journey_card_html')`; if the
  shared renderer is not active the drawer says so instead of showing a dead
  panel.
- Audit is an option (`tdta_pipeline_audit`) capped at 300 entries; it is
  staff-only and redacted.
- No frozen region was edited: $1.99 constants, Stripe verification, pay
  token, consent text, terms version and refund wording are untouched.
- The editorial-policy wording gap is flagged in `docs/journey/POLICY-GAP.md`
  only; no policy text was changed.
