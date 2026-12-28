# GitHub shopfront + tool suggestions — how it fits together

Built 28 Dec 2026. Public GitHub presence for `@thedesigntoolssite`, feeding the
site's existing automations. **No site keys live on GitHub, in Actions, or in any file
in this repo.** Everything below runs from the owner's machine with the owner's
existing logins.

## Data flow

```
Visitor on GitHub
  └─ "Suggest a design tool" issue form (.github/ISSUE_TEMPLATE/submit-tool.yml)
       · public issue, NO private email collected (template warns about this)
       · auto-labelled `tool-suggestion` by the form itself
  └─ Owner/agent runs (locally, on demand):
       python3 scripts-wp/github_suggestions_sync.py --forward
       · reads open labelled issues via `gh`
       · POSTs each new one to the site's existing PUBLIC suggestion endpoint
         POST https://thedesigntools.site/wp-json/tdt-sugg/v1/submit
         {name, url, desc, email, category, submitter}
       · email = the site's public contact inbox; the GitHub issue URL and
         submitter handle ride inside `desc`, so the decision email is
         traceable back to the issue thread
       · labels the issue `forwarded` so re-runs never double-post
  └─ Site automation (already live, unchanged): ~5-day AI review →
       approval emails the $1.99 Maker Verified instant-listing link,
       rejection emails the curation reason. A suggestion creates no listing.
  └─ Owner comments the outcome on the GitHub issue and moves it on the board.
```

Optional GitHub Project board ("Tool suggestions", Status:
Proposed → Forwarded → Listed / Declined): creation needs the `project` OAuth
scope, which the current login lacks — one-time:
`gh auth refresh -h github.com -s project`, then
`gh project create --owner thedesigntoolssite --title "Tool suggestions"`.
After that, pass its node id: `github_suggestions_sync.py --forward --project-id PVT_...`.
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
- **No PII beyond the site's public contact.** GitHub issues are public, so the form
  collects no email. Makers who want a private email decision use the site form.
- **Spam control.** Posting an issue requires a GitHub account; the form forces
  structured fields (official URL, discipline, pricing, an honest drawback,
  affiliation declaration), and forwarding is a deliberate owner/agent action,
  never automatic on issue creation.
- **Dry-run by default.** The sync script prints payloads and posts nothing unless
  `--forward` is passed; incomplete issues are skipped and reported.

## Shopfront (built, awaiting owner login)

`scripts-wp/github_shopfront.py` (run as `@thedesigntoolssite`, `--dry-run` to preview):
profile bio + website field, repo descriptions/homepages/topics for all 5 repos,
the special profile repo `<owner>/<owner>` seeded from `github/profile-README.md`,
and pins for the main repo + the two largest awesome-list forks.
