# GitHub shopfront + tool suggestions — how it fits together

Built 28 Dec 2026. Public GitHub presence for `@thedesigntoolssite`, feeding the
site's existing automations. **No site keys live on GitHub, in Actions, or in any file
in this repo.** Everything below runs from the owner's machine with the owner's
existing logins.

## Data flow

```
Visitor on GitHub
  └─ "Suggest a design tool" issue form (.github/ISSUE_TEMPLATE/submit-tool.yml)
       · public issue; email field OPTIONAL with a stark public warning
       · auto-labelled `tool-suggestion` by the form itself
  └─ Owner/agent runs (locally, on demand):
       python3 scripts-wp/github_suggestions_sync.py --forward
       · reads open labelled issues via `gh`
       · POSTs each new one to the site's existing PUBLIC suggestion endpoint
         POST https://thedesigntools.site/wp-json/tdt-sugg/v1/submit
         {name, url, desc, email, category, submitter, relationship}
       · email = submitter's own address ONLY if they ticked the maker box AND
         the email domain matches the tool's domain (audit hardening 28 Dec:
         stops tokens/decision mail being aimed at arbitrary victim addresses
         or impersonators); in every other case the site's public contact inbox
         receives it and the owner relays the OUTCOME (never the link) on the
         issue. GitHub issue URL + handle ride inside `desc` either way.
       · labels the issue `forwarded` so re-runs never double-post
  └─ Site automation (already live, unchanged): curation review ~5 days
       (owner can approve sooner from the WP suggestion queue; fit + score
       gate, same as site suggestions) →
       · APPROVED → decision email carries the private $1.99 Maker Verified
         payment link (signed token). Payment -> Stripe -> page publishes in
         minutes, labelled Maker Verified. Owner labels issue `approved-pay`,
         then `listed` once the page is live.
       · DECLINED → decision email + GitHub comment with the site's specific
         reason (duplicate / offtopic / untestable / quality). Owner labels
         issue `declined` and closes it.
       A suggestion alone never creates a listing at any stage.
```

GitHub Project board **"Tool suggestions"** is live and public:
https://github.com/users/thedesigntoolssite/projects/1 (node `PVT_kwHOFFweXs4Bxb4E`,
linked to the main repo). Its Status field mirrors the site stages exactly:
Submitted → In review → Approved: pay $1.99 → Listed / Declined.
Pass the node id when forwarding so issues land on the board:
`github_suggestions_sync.py --forward --project-id PVT_kwHOFFweXs4Bxb4E`.
(Board creation itself needed the `project` OAuth scope — added 28 Dec 2026
via `gh auth refresh -s user,project`.)
There is no GitHub Actions workflow and none is needed: Actions would add a
third-party runner and a place for mistakes, for zero benefit over a local script.

## Security properties

- **No credentials on GitHub.** No Actions secrets, no tokens in YAML, no webhook to
  WordPress. The sync script is the only thing that talks to both sides, and it runs
  locally. It contains no secrets itself — review it in `scripts-wp/`.
- **The suggestion endpoint is public by design.** It is the same unauthenticated
  queue the site's own suggest form uses; it only accepts a suggestion, publishes
  nothing, and cannot touch listings, accounts or admin. (This changes nothing about
  customer/vendor account security — no login, session or `wp-admin` surface is
  involved; see `.cursor/rules/customer-account-security.mdc`.)
- **The approval/payment link is never posted on GitHub.** The site's approval email
  carries a signed token link (`/submit-tool/?sg=…`) that also waives the fit-check
  on the paid form — a capability link. It goes only to a domain-verified maker
  address (see flow above) or the site inbox. GitHub comments state outcomes
  only. The optional email field stays opt-in with its public warning.
- **No PII beyond that opt-in.** Makers who want a fully private decision use the
  site form instead; the GitHub form says so up front.
- **Spam control.** Posting an issue requires a GitHub account; the form forces
  structured fields (official URL, discipline, pricing, an honest drawback,
  affiliation declaration), and forwarding is a deliberate owner/agent action,
  never automatic on issue creation.
- **Dry-run by default.** The sync script prints payloads and posts nothing unless
  `--forward` is passed; incomplete issues are skipped and reported.

## Audit follow-ups (28 Dec 2026)

Done: 2FA on the account (owner) · branch protection on `main` for both this repo
and the profile repo (PR required, force-push/deletion blocked, admins enforced) ·
profile repo accidentally created private — fixed to public (script boolean bug
fixed) · sync script `--limit 200` · email routing domain-gated (above) · shields.io
badges removed from the profile README (no third-party fetch).

Second-pass hardening (same day): secret scanning + push protection + Dependabot
security updates enabled on both repos (validity checks remain off — GitHub gates
them behind GHAS); **Actions disabled** on both repos (zero workflows exist — re-enable
deliberately if ever needed); vulnerability alerts on; sync script now (a) only
honours the actually-ticked affiliation checkbox parsed from its own form section,
(b) compares registrable domains for the email gate, (c) warns when an issue was
edited after creation, (d) stops gracefully on HTTP 429 instead of dying mid-run.

Prepared locally, **live deploy pending**: WP prompt-injection hardening in
`scripts-wp/snippet_tool_suggestions.php` (untrusted-data fencing + whitespace
flattening in the AI review prompt; missing/invalid `fit` now defaults to `no`),
plus a bounded retention purge (`tdt_sg_purge_pii`: IP/UA meta deleted from decided
suggestions older than 30 days, run at the end of each review run).
The repo copy — byte-identical to live snippet 568 except 8 copy lines — fails
`php -l` with “Unmatched '}'” at the shortcode close, before and after the patch,
while the live site runs it fine; deploy therefore needs the snippet-editor path
(patch the two anchored regions in snippet 568), not a blind file replace.

Still yours: remove the `workflow` scope from the laptop tokens
(`gh auth refresh -h github.com --remove-scopes workflow` per account) and enable
2FA check on `fuzzman22` too.

## Shopfront (built, awaiting owner login)

`scripts-wp/github_shopfront.py` (run as `@thedesigntoolssite`, `--dry-run` to preview):
profile bio + website field, repo descriptions/homepages/topics for all 5 repos,
the special profile repo `<owner>/<owner>` seeded from `github/profile-README.md`,
and pins for the main repo + the two largest awesome-list forks.
