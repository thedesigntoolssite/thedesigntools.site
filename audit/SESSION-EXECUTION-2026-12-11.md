# Execution report — 11 Dec 2026 (UTC)

Autonomous audit + in-place improvements to **The Design Tools**. No rebuild: URLs,
visual identity, database, revenue code and account security were preserved.

## 1. Assessment — what is verified vs assumed

**Verified live (REST read-back, not assumed):**

| Surface | Fact | Source |
|---|---|---|
| Directory | 834 tools, 9 disciplines, 140 open-source, 122 prompts, 167 posts | `GET /wp-json/tdt/v1/business` |
| Jobs | 1248 open jobs | same |
| Sponsorship | 6 slots, 6 available | same |
| Publication price | **$1.99 one-time** | snippet 414 constants, read not duplicated |
| Placements | launch $199 / slot $79 / homepage $59 / blog $39 / discipline $29 / deals $29 | snippet 418 + 378 + 488 catalog |
| Paid checkout | `id="tdt-ia-js"` interceptor present on `/submit-tool/` | live HTTP probe |
| AI gateway | snippet 339, `tdt_ca_llm_usage`; **$0 MTD / 291 calls**, custom `hy4-flash` (unpriced) | business endpoint |
| Cron | BC-DRIFT registered, `next = 2026-12-12T11:14:17+00:00` | business + drift endpoints |
| Stripe | 13 prices, diagnostic returns **no secret** | `/tdt/v1/business/stripe` |

**Not verified / unavailable:**

- Google Search Console and conversion data: Site Kit holds no usable access token
  ("missing the read permission"). No SEO/conversion claim is made from this data.
- No real hands-on testing was done by AI for any editorial review. Copies were
  corrected only where they described **our own** prices/counts/rules, never by
  asserting first-hand product experience.
- No git remote exists; "deployment" means in-place WordPress snippet/content changes.

## 2. Changes made (all in place, with code-level rollback)

1. **New canonical config snippet 567 — "TDT Business Config"**
   - Public read-only `GET /wp-json/tdt/v1/business` (prices, counts, rules, AI spend).
   - Admin-only `/business/drift`, `/business/drift/run`, `/business/settings`,
     `/business/stripe` — every mutating action gated by `manage_options`.
   - Drift is **report-only**: it never edits pages, prices, orders or customer data.
   - Source: `scripts-wp/snippet_business_config.php`
   - Rollback: `scripts-wp/backups/snippet_567_before_20261211-121922.php`

2. **Snippet 383 (agent files) synced** — 16 exact replacements + header note. Removed
   "free hand-reviewed", "skips the review queue", "$5", "two ways in", "No paid subs",
   "Reviewed listings are free"; added paid $1.99 automatic publication wording and a
   pointer to `/wp-json/tdt/v1/business`. Also fixed a URL-vs-path inconsistency in the
   agent submission spec.
   - Source: `scripts-wp/snippet_agent_files.php`, `scripts-wp/update_agent_files_rules.py`
   - Rollback: `scripts-wp/backups/snippet_383_before_20261211-120441.php`

3. **Stale SEO/copy fixed** via `scripts-wp/fix_stale_copy_2026_12_11.py`:
   - excerpts: pages 34 (home), 179 (deals), 815 (submit), 1409 (advertise)
   - Rank Math title + description: pages 34, 276 (all tools), 815, 1110 (free tools)
   - Home title no longer says "600+ tools"; free-tools no longer says "15" (19 live).
   - Rollback: `scripts-wp/backups/stale_copy_2026_12_11_before.json` (`--rollback`)

4. **Duplicate `llms.txt` generator disabled.** Hostinger's plugin had
   `enable_llms_txt = true` and was overriding the curated snippet-383 file with an
   auto-generated one ("Every tool. Every discipline…"). Set to `false`; the curated
   file (5,316 bytes, 834 tools, correct paid rules) is now served. Reversible via
   `/wp-json/hostinger-tools-plugin/v1/update-settings`.

5. **Local `ai/*.md` snapshots refreshed** from the live endpoint outputs so the repo
   no longer contradicts production (llms.txt, llms-full.txt, sponsor.md, submit.md,
   about.md, product-review.md, index.md).

6. **Tooling hardened:** `scripts-wp/deploy_snippet_in_place.py` now normalizes a
   leading `<?php` (the Code Snippets REST API strips it, which had caused a verify
   mismatch and automatic restore on the first 567 deploy) and never echoes auth on a
   timeout. `scripts-wp/test_business_config_contract.py` follows redirects.

## 3. Tests — 34/34 passing

`source wp-access/load_env.sh && python3 scripts-wp/test_business_config_contract.py`

- `php -l` on both snippet sources; no hardcoded keys; admin-only capability checks.
- Canonical price read from 414 rather than redefined; 6 placements from the catalog.
- Live counts present; AI spend reported without credentials.
- Anonymous public business view = 200; anonymous drift report = 401.
- Security invariant respected: no login, session, redirect, admin-menu or `wp-admin`
  changes were made; the new admin routes require `manage_options` server-side and
  the public route is read-only (`.cursor/rules/customer-account-security.mdc`).
- Manual drift: 10/10 targets checked in < 5 s, **0 transport errors**.
- Agent files: `/llms.txt`, `/llms-full.txt`, `/submit.md`, `/sponsor.md`, `/about.md`,
  `/product-review.md`, `/index.md` all consistent; submit states paid publication;
  sponsor lists canonical prices; llms.txt points at the canonical config.
- `/submit-tool/` interceptor active; `/advertise/` shows $29 and $199.
- Every deploy ran a BEFORE survey, wrote the code, verified all text endpoints and
  the paid-checkout interceptor AFTER, and purged cache only on success.

**Remaining drift findings (2, both on `/advertise/`):** see §5.

**Cron note:** WP-Cron fired BC-DRIFT at 11:14:17 UTC (the recurring `next` advanced to
12-12), but that execution was suppressed by the 5-minute duplicate guard because a
manual test had run 151 s earlier. Skips are now logged in the drift `recent` array so
scheduled execution is auditable on the 12-12 run. No scheduled *report* was produced
today — only manual ones. Do not describe BC-DRIFT as "operational with a completed
daily report" until the 12-12 run is read back.

## 4. Deployment status

- WordPress snippets 383 and 567: **deployed live, verified, healthy**.
- SEO/meta and excerpt changes: **persisted**, cache purged.
- Hostinger `enable_llms_txt`: **disabled** (curated file now authoritative).
- Rollback artifacts and exact commands are listed in §2 and printed by each deploy.
- No git push: the repository has **no remote**.

## 5. Requires founder approval — not changed autonomously

1. `/advertise/` promises **"our first 3 sponsors get their first 4 weeks free"** but
   the self-serve checkout always charges. This is a commercial commitment: either
   honour it in checkout or remove the promise. No code or copy was changed.
2. `/advertise/` says **"Skip the review queue"**, and `/launch-week/` promises a
   **"permanent review page"**, while the terms explicitly make no promise of
   permanent hosting and publication is automatic after payment. Needs a decision.

Other founder-only work still open: Google Search Console/Site Kit token repair,
affiliate enrolment administration, and any editorial review before publishing new
reviews (AI must not claim hands-on testing).

## 6. Costs and budget

- New expenses: **none**. No paid API, no new subscription, no contracted spend.
- AI budget: provisional **€10/month**; measured **€0** of that over 291 calls
  (custom model unpriced, indicative only — not booked accounting).
- Founder time this session: **0 h** (autonomous). Expected ongoing: **1–3 h/week**,
  mostly the approvals above and editorial review.

## 7. Next tasks

1. Read `GET /wp-json/tdt/v1/business/drift` after **12 Dec 11:14 UTC** and confirm a
   `trigger: cron` entry with a fresh report (and no transport errors).
2. Founder decisions on the two `/advertise/` / `/launch-week/` promises in §5.
3. Repair Site Kit/GSC access before resuming conversion or search-console SEO work.
4. Merge the 2 in-house tool posts that point at `/screenshot-beautifier/` (found by
   the agent-files refresh report); review the 19 tool / 23 post count deltas.
5. Commit only the files in §2 locally; the working tree contains substantial
   pre-existing uncommitted and untracked work that was left untouched.
