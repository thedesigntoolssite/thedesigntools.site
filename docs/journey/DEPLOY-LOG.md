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
- Page backup and rollback: restore `old_content` from the backup JSON via
  `POST /wp-json/wp/v2/pages/15641`; restore Snippet 568 from the pre-deploy
  mirror `scripts-wp/live_snippets/0568_*`; deactivate snippet 572.
