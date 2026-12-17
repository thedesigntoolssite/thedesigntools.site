# GitHub submissions — free, and based on remade.wiki

**Read this before changing an issue template or the mirror workflow.**

The single most important distinction on this site:

| Action | Cost | What it does |
|---|---|---|
| **Publish a listing** | **$1.99 one-time** | The only paid path: [`/submit-tool/`](https://thedesigntools.site/submit-tool/) publishes a reviewed listing in minutes. |
| **Suggest a tool that exists** | **Free** | Enters the `tdt_suggestion` lead queue. Approval emails a link to the paid form — it never creates a listing. |
| **Request a tool that does not exist** | **Free** | Enters the public [Requests board](https://thedesigntools.site/design-tools-requests/) after maintainer review. A wish, not a promise. |

**GitHub issues are always free.** The workflow never charges, never publishes a
listing, and never creates a WordPress user or grants admin access.

This follows [remade.wiki's request flow](https://remade.wiki/requests/new/):
a GitHub-first form, public issues tied to the submitter's GitHub account,
maintainer review before anything appears, a clear statement that no repository
or technical specification is needed, and a warning not to include private
information.

---

## The two forms

Everything is in `.github/ISSUE_TEMPLATE/`:

| Template | Label | Goes to | Free? |
|---|---|---|---|
| `tool-request.yml` — "I wish this existed" | `board-request` | `POST /wp-json/tdt-req/v1/submit` → public board | Yes |
| `tool-suggestion.yml` — "this tool exists, please list it" | `tool-suggestion` | `POST /wp-json/tdt-sugg/v1/submit` → lead queue | Yes |
| `config.yml` | — | Choice page with both free forms, the paid listing link, and both agent API specs | — |

`blank_issues_enabled: false` keeps submissions on one of the two structured
paths, so the workflow always knows what to do.

Both forms state in their opening Markdown:

- what the form is for (and which one to use for the other case);
- that it is **free** and no listing is published or charged;
- that publishing a listing is a separate one-time $1.99 step;
- that the issue is **public** and linked to the GitHub account — no private data.

The request form deliberately has **no email field** (a request needs no reply
address; the board is public). The suggestion form has an **optional** email
field and warns it becomes public; when omitted, the workflow uses the owner
address and replies on the issue instead. This keeps snippet 568's required
email valid without publishing a stranger's address.

---

## The workflow

`.github/workflows/mirror-submissions.yml` runs on `issues: labeled`:

1. Only for the two labels above, never for pull requests.
2. Parses the form headings (robust to `?` and spaces in labels).
3. **Request:** fetches a one-time token from `GET /tdt-req/v1/token`, then POSTs
   to the board. Category is omitted — GitHub labels do not map 1:1 to
   disciplines and an invalid slug would be rejected.
4. **Suggestion:** POSTs directly to snippet 568's agent endpoint (no token).
   `relationship` defaults to `agent`, and `submitter` defaults to the GitHub
   handle prefixed with `@`.
5. Comments on the issue with the destination, any duplicate hints, the
   "wish, not a promise" line, and the explicit free-vs-paid note.
6. A hidden marker comment (`<!-- tdt-mirror:… -->`) makes re-applying a label a
   no-op.

No repository secret, API key or application password is involved. The site's
own origin check, honeypot, rate limits and validation still apply to every
mirrored submission.

---

## Agents

An AI agent can use either path:

- **GitHub:** open an issue with one of the two templates (via the `gh` CLI or
  the GitHub API) and let a maintainer apply the label. The issue is public and
  attributable — the same as a human submission.
- **Direct API:** read `GET /wp-json/tdt-req/v1/spec` (requests) or
  `GET /wp-json/tdt-sugg/v1/spec` (suggestions) for the exact fields, then POST
  to the corresponding `/submit` route. Requests need a short-lived token from
  `/token`; suggestions do not.

Neither path creates a listing or incurs a charge. If the maker later wants a
listing, that is the separate paid `/submit-tool/` flow.

---

## Dashboard

All four entry points are visible in the TDT Dashboard:

- **Inbox finder:** board, review queue, internal form, Tool suggestions.
- **GitHub & agents finder:** both free GitHub forms and these docs.
- **For makers finder:** the paid listing page, clearly labelled `$1.99`.
- **Dashboard home:** a live line with public requests / votes / developers,
  GitHub-sourced counts, and links to the board, queue, internal form,
  suggestions and the GitHub issues list.

The source of every request is stored (`_tdt_req_source`: `form`, `github`,
`suggestion-handoff`, `internal-admin`) and shown as a "From" column in the
Design Requests admin list, so a GitHub submission is never mistaken for a paid
listing.
