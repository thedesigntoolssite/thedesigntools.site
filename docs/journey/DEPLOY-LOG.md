# Journey v2 — deploy log (15 Dec 2026)

Executed with explicit user authorization, overriding the earlier no-deploy rule.

| Step | Action | Result |
|---|---|---|
| 0 | Mirrored live snippets via `scripts-wp/fetch_snippets.py`; diffed live Snippet 568 against local copy | 21 hunks, all our intended changes; no unrelated drift |
| 1 | Created **Snippet 572 "Journey v2 — shared core"** (`snippet_journey_core.php`, scope global) via `deploy_new_snippet.py` | Active; home/tools/suggest/submit all 200; auto-purge ran |
| 2 | Updated **Snippet 568** via `deploy_snippet.py --id 568 --scope global` | Active; all six probe pages 200 with `<main>`; stylesheet present; no byte deltas |
| 3 | One-time setter **Snippet 573** set `tdt_journey_flags.suggest_disclosure = 1` | Verified on page; snippet deactivated and self-guarded by `tdt_journey_flag_set_v1` |
| 4 | Updated page 15641 `/en/suggest-tool/` intro via REST | Backup: `deploy/backups/suggest-tool-page-15641-before-journey.json`; new intro live |
| 5 | Purged LiteSpeed twice via `POST /wp-json/tdt/v1/purge` | `{"ok":true}` twice |

## Verified live (read-only GET)

`/en/suggest-tool/` now contains: "How this works", "A suggestion never creates
a listing", "one-time $1.99", "Suggesting is free; publishing is not", "Ready
now? Publish your tool for $1.99 (instant listing)", and the new page intro
"Suggesting is free and is only a fit check…".

## Notes / remaining

- Snippet 573 (one-time setter) is **deactivated** but could not be trashed via
  REST; it is inert because of its guard option. Delete it in wp-admin if desired.
- Only the core and suggest snippets were deployed. Preview, fit-check, status
  tracker, Pipeline and i18n snippets/plugins are NOT deployed; their flags stay OFF.
## Follow-up deploy (same day) — field handoff

- Updated **572** core, **568** suggestions and **329** tool rendering; all health checks green.
- Enabled `signed_prefill` with one-time setter snippet **574** (deactivated after use; cannot be trashed via REST).
- Live proof: a test submission returned a `handoff_url`; `/wp-json/tdt-sub/v1/prefill?sg=…` returned name, URL, pricing, "why" and starting price, and **no email**. One test lead remains in the queue: **"ZZ HANDOFF TEST 2026-12-15" (id 15664)** — delete it.
- A platform-array storage bug found during that test was fixed in 568/572 and verified offline; a second live end-to-end submission was blocked by the 5/hour per-IP suggestion rate limit, so the platform fix is deployed but not live-E2E verified.

## Follow-up deploy — coding-agent panel

- Updated **572** core and **329** tool rendering; health checks green.
- Enabled `agent_prompt` with one-time setter snippet **575** (deactivated, self-guarded).
- Live verification: `/en/submit-tool/` now shows "Use a coding agent", the copyable prompt, both lanes (free suggestion / $1.99 paid listing), and the "do not attempt a payment" line. Smoke: SMOKE PASS.

## Follow-up deploy — compact agent utility

- Updated **572** core and **329** submit form; health checks green, cache purged.
- Agent panel is now **below the human form**, shows only a short line and a **"Copy prompt for your agent"** button; the full prompt lives in a JSON script block and the "How it works" steps are inside a collapsed `<details>`.
- Live verified: form appears before the agent utility; no visible prompt textarea; smoke SMOKE PASS.

- Page backup and rollback: restore `old_content` from the backup JSON via
  `POST /wp-json/wp/v2/pages/15641`; restore Snippet 568 from the pre-deploy
  mirror `scripts-wp/live_snippets/0568_*`; deactivate snippet 572.
