# Journey v2 — deploy kit

**Nothing here has been deployed.** All patches in `deploy/patches/` are marked
`NOT VERIFIED AGAINST LIVE`: the requested `scripts-wp/live_snippets_export_20261215/`
folder was absent, so bases are the closest local snapshots (11 Dec 2026)
or full-file additions. Diff each patch against the live snippet in wp-admin
before applying.

## Snippet IDs and load order

| Placeholder | Local file | Real ID (to assign) | Load priority / hook |
|---|---|---|---|
| NEW-journey_core | `scripts-wp/snippet_journey_core.php` | pending | load FIRST, before 568/329/414/537/392; registers `rest_api_init` and `init` hooks only |
| NEW-journey_preview | `scripts-wp/snippet_journey_preview.php` | pending | after core, before 329 and TDT Admin plugin |
| NEW-i18n | `scripts-wp/snippet_i18n.php` | pending | after core, before 568/329/414; `init` priority 10 for string registration |

Modified existing snippets: **568** (suggestions), **329** (tool rendering — the
active "discipline switcher" snippet, NOT inactive Snippet 7 / `snippet_ui.php`),
**414** (instant approval), **392** (header/footer links), **537** (bug reports),
**395** (tool compare). Dependencies that are read but not modified:
**340** (mail/Turnstile/deny reasons/`tdt_sub_send`), **339** (LLM), **438** (free
claim/reply), **537** (Report widget), **391** (form helpers), **541** (submit rules).

## Ordered steps (each step has its own rollback)

1. **Back up** the live snippets 329, 392, 395, 414, 537, 568 and the Elementor
   data of page 815 (`/submit-tool/`). Rollback = restore the backup verbatim.
2. Activate **NEW-journey_core** inactive first. Health-check `/en/suggest-tool/`,
   `/en/submit-tool/`, `/tools/`, home. With all flags off, output must be
   unchanged. Rollback = deactivate.
3. Activate **NEW-journey_preview**. Same health check. Rollback = deactivate.
4. Activate **NEW-i18n**. Same health check. Rollback = deactivate.
5. Deploy **568** (patch `568.patch`), then health check. Rollback = previous snippet.
6. Deploy **329** (`329.patch`). Health check all six page types. Rollback = previous.
7. Deploy **414** (`414.patch`). **Do not deploy if the diff touches**
   `TDT_IA_LISTING_CENTS`, Stripe signature/amount/currency/mode/metadata checks,
   the pay-token logic, consent text, `_tdt_sub_ia_terms_version` or refund wording.
8. Deploy **392** (`392.patch`), **395** (`395.patch`), **537** (`537.patch`).
9. Apply the manual Elementor hero find/replace in `docs/journey/PHASE2.md`.
   Optionally run `python3 scripts-wp/update_submit_tool_page.py` **after** its
   backup; it needs `WP_APP_PASSWORD` and writes page 815.
10. Deploy the TDT Admin plugin (Phase 4) with the `pipeline` flag still OFF.
11. Purge LiteSpeed once (`Purge All` or `POST /wp-json/tdt/v1/purge` twice).

## LiteSpeed cache exclusions

Add these query parameters to the cache-exclusion list (never serve cached
user-specific content): `sg`, `rt`, `st`. The REST endpoints `/prefill`,
`/preview`, `/fit-check`, `/order-status`, `/resume`, `/form-token` all send
`Cache-Control: no-store`; verify after purge.

## Flag-by-flag rollout order

One toggle at a time in `tdt_journey_flags` (staff settings screen in TDT Admin):

1. `suggest_disclosure` — copy only; makes the free-suggestion / paid-listing distinction and the $1.99 instant-listing option explicit on `/suggest-tool/`. Verify the live page intro was updated by hand too (`docs/journey/SUGGEST-COPY.md`).
2. `receipt_email` — verify mail log and per-email limit first.
3. `relationship_flow` — verify maker/agent/fan email variants.
4. `correction_links` — verify no link reaches `/submit-tool/?suggest=`.
5. `signed_prefill` — verify `/wp-json/tdt-sub/v1/prefill?sg=...` and expiry.
6. `three_step_form` — verify steps, keyboard and mobile.
7. `preview` — verify XSS escaping and "Preview, not live yet" label.
8. `fit_check` — then `fit_check_llm` only if the daily cap is understood.
9. `status_tracker` — verify webhook-driven state, not client-driven.
10. `pipeline` — staff only; verify customer role is denied.
11. `i18n_emails` — only after en/es copy is reviewed in `docs/journey/COPY.md`.

After each toggle: run `python3 deploy/post_deploy_smoke.py --base https://thedesigntools.site`
(read-only GETs), check the mail log and the Pipeline "needs attention" strip.

## Rollback

Deactivate new snippets / restore previous snippet revisions / switch the flag
back OFF. No data migration was run; existing records are untouched. The
Phase 4 spot-check state (`_tdt_review_state`) is written only by explicit
staff action.
