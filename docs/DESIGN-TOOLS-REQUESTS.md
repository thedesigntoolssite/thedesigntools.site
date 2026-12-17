# Design Tools Requests — implementation handoff

**Branch:** `feature/design-tools-requests`
**Snippet file:** `scripts-wp/snippet_requests.php`
**Page:** `/design-tools-requests/` (auto-created once, shortcode `[tdt_requests_board]`)
**Status:** implemented, not deployed. No production data or live snippet was touched.

A live developer opportunity board inspired by remade.wiki's request flow, built
from first principles for The Design Tools. Designers describe a problem and a
proposed solution, the community votes and comments, and verified developers
declare what they are building. The board publishes an open JSON feed for
developers and AI agents.

A request is a wish, not a promise that it will be built. That sentence is on
the page and in the API spec deliberately.

---

## 1. Data model

Two private CPTs, four small custom tables. No ACF PRO, no new WordPress users,
no admin capability for any visitor.

### `tdt_request` (private CPT, moderation UI)

| Meta | Meaning |
|---|---|
| `_tdt_req_state` | `approved` / `building` / `shipped` / `pending` / `rejected` |
| `_tdt_req_problem`, `_tdt_req_solution` | The brief, also mirrored into `post_content` so WP search works |
| `_tdt_req_software` | JSON array of affected products |
| `_tdt_req_refs` | JSON array of validated http(s) reference URLs |
| `_tdt_req_category` | Slug from `tool_category`, or the built-in fallback list |
| `_tdt_req_dupes` | JSON list of duplicate candidates found at submission |
| `_tdt_req_name`, `_tdt_req_email` | Submitter identity — **email never rendered publicly** |
| `_tdt_req_ip`, `_tdt_req_source`, `_tdt_req_created` | Provenance |

### `tdt_request_dev` (private CPT)

A developer **profile**, not a WordPress account. Name, email (hashed for lookup),
GitHub URL, bio, skills, verification state. Verification is a double opt-in:
a 48-hour token emailed to the address; redeeming it sets an HMAC-signed,
HttpOnly, SameSite=Lax cookie (`tdt_req_dev`, 30 days). No `wp_set_auth_cookie`,
no role, no `wp-admin` access — see `.cursor/rules/customer-account-security.mdc`.

### Custom tables (created by `tdt_req_migrate()` via `dbDelta`, version option `tdt_requests_db_version`)

- `wp_tdt_req_votes` — `(request_id, voter)` unique; `voter` is an HMAC of the
  connection identity, so **no raw IP is stored**.
- `wp_tdt_req_comments` — body, optional author, `state` (`approved`/`hidden`/`spam`), bot flags.
- `wp_tdt_req_commits` — one row per developer per request; status, repo URL, note.
  Unique `(request_id, dev_id)` makes declaring interest idempotent.
- `wp_tdt_req_updates` — project updates attached to a commitment.

Migration is additive and idempotent. Deactivating the snippet leaves all data
in place; reactivating restores the board.

---

## 2. API

Base: `https://thedesigntools.site/wp-json/tdt-req/v1`

| Method | Route | Purpose |
|---|---|---|
| GET | `/requests` | Search, category, status (`all/open/building/shipped`), sort (`trending/top/score/new`), pagination |
| GET | `/request/<id>` | Request + comments + commitments + updates |
| GET | `/stats` | Totals, categories, underserved categories |
| GET | `/export` | All public requests with scores and commitments (CC BY 4.0) |
| GET | `/spec` | Machine-readable API description for agents |
| GET | `/token` | Short-lived single-use write token |
| GET | `/me` | Current developer session (if any) |
| POST | `/submit` | New request; duplicate hints returned in the response |
| POST | `/vote` | One vote per connection per request |
| POST | `/comment` | Comment; link-heavy content is held for review |
| POST | `/developer` | Register a developer profile + send confirmation email |
| POST | `/developer/verify` | Redeem the email token, start the developer session |
| POST | `/commit` | Verified developers only: interested/investigating/building/shipped |
| POST | `/update` | Verified developers only: post a project update |
| POST | `/admin/moderate`, `/admin/comment`, `/admin/selftest` | `manage_options` only |

Every live GET calls `litespeed_control_set_nocache` + `nocache_headers()`:
LiteSpeed otherwise caches REST responses for a week.

### Opportunity score (documented in code, 0–100)

`45% demand (1-e^(-votes/10)) + 20% discussion (1-e^(-comments/5)) + 20% category
underserved (1 - listed-tool share) + 15% freshness (e^(-age/90))`.

"Trending" is votes cast in the last 7 days. Underserved categories rank by
request count weighted by the share of the directory already covering them. The
formula is deliberately explainable — no black-box ranking on an editorial site.

---

## 3. Security and moderation

Defence in depth, following the bug-report and tool-suggestion snippets:

1. **Origin check** — `Sec-Fetch-Site` must be `same-origin`; a foreign `Origin`
   is refused before any validation or database work.
2. **One-time write token** — HMAC over nonce + issued-at + hashed connection
   identity, 10-minute server-clock window, single-use. Minted by an uncached
   REST route, never embedded in a cached page (the frozen-nonce trap).
3. **Honeypot + rate limits** — reuses `tdt_rate_limit_ok()` when available,
   with per-connection transient buckets otherwise. Votes have a separate,
   higher limit and a unique-key dedup.
4. **Server-side validation** — length caps, sanitizers, http(s)-only URLs with a
   real host, category whitelist, commitment-status whitelist, GitHub host check.
5. **Moderation** — low-risk requests auto-publish; anything with a duplicate
   candidate or more than three references goes to `pending`. The owner reviews
   in **Design Requests → All requests** (state views, per-row decision links,
   `manage_options` + a per-record nonce). Comments with link walls or bot
   signals are stored as `hidden`, never lost silently.
6. **No privilege escalation** — visitors, voters and developers never become
   WordPress users with capabilities. Admin actions independently check the
   capability and nonce; a developer cannot change another developer's commitment.
7. **Output escaping** — all values `esc_html`/`esc_attr`/`esc_url`; user links
   carry `rel="nofollow noopener"`; JS builds cards with `textContent`, never
   `innerHTML` with user data.

---

## 4. Front end

- Self-contained CSS printed from `wp_head` (guarded by an `is_page()` check,
  because `wp_head` runs before the shortcode) and JS from `wp_footer`.
- No `<script>` inside shortcode output — the `wpautop()` trap that has broken
  this site three times.
- Design-system tokens with fallbacks: Inter body, Space Grotesk headings,
  monospace micro-labels, 4/8/12/16px radius family, hairline borders, no
  animation on load, no `backdrop-filter` on cards.
- Responsive: two-column at desktop, single column below 900px, single-column
  controls below 600px, 15px inputs (no iOS zoom).
- Accessibility: real labels, `aria-live` on lists and messages, keyboard
  focusable buttons, visible focus states via `:focus-visible`.

---

## 5. Connected entry points (how this links to the rest of the site)

| Entry | Where it goes today | The link added here |
|---|---|---|
| `/suggest-tool/` free form (snippet 568, private CPT `tdt_suggestion`) | Owner's **Tool Suggestions** queue + TDT Dashboard block. Approving sends the paid-listing email; it never creates a listing. | A note at the bottom of `/suggest-tool/` points "can't find the tool at all?" readers to the Requests board. Each suggestion row in wp-admin gets **Send to Requests board** (idempotent, `manage_options` + per-record nonce) which creates an approved request and stores the link both ways. |
| `/design-tools-requests/` public board | `tdt_request`, community votes/comments, developer commitments | The submit form points back to `/suggest-tool/` for tools that already exist. |
| GitHub request form `.github/ISSUE_TEMPLATE/tool-request.yml` — "I wish this existed" | A maintainer adds the `board-request` label | Board via the public REST API (GET `/token` → POST `/submit`). **Free.** |
| GitHub suggestion form `.github/ISSUE_TEMPLATE/tool-suggestion.yml` — "this tool exists" | A maintainer adds the `tool-suggestion` label | Free lead queue via snippet 568's agent REST API. **Free.** AI agents welcome. |
| Both forms → `.github/workflows/mirror-submissions.yml` | Public issues, maintainer review | Mirrors through public APIs, comments with the destination, duplicate hints and the explicit note that listing is a separate $1.99 step. No secret or token in the repo; a hidden marker prevents double-posting. See [docs/GITHUB-SUBMISSIONS.md](GITHUB-SUBMISSIONS.md). |
| wp-admin **Design Requests → New request (internal)** | Creates an approved `tdt_request` directly | `manage_options` + nonce; for seeding a request on a designer's behalf. Linked from the dashboard notice and finder. |

The TDT Dashboard `tdt_dash_tasks` finder now has four entries (board, review queue, internal form, tool suggestions), and the dashboard home shows a live one-line summary with all four links. Everything degrades gracefully when snippet 568 or 341 is inactive — the CPT checks and `function_exists()` guards mean no fatal errors.

---

## 6. Tests

`scripts-wp/test_requests.php` is an offline harness — WordPress function stubs,
no network or database. It runs the actual snippet body.

```
php -l <wrapped snippet>                       # PHP syntax
php scripts-wp/test_requests.php all           # 67 assertions, exit 1 on FAIL
php scripts-wp/test_requests.php dump_js_raw   # JS source for a browser syntax check
```

Covered: CPT/route registration, migration SQL, validation (including unsafe URL
dropping), duplicate detection inputs, token issue/use/reuse/forgery/expiry,
vote dedup and state gating, comment moderation, developer registration and
verification, signed-cookie session, commitment upsert and state transitions,
opportunity scoring, list/search/export, render guards (no inline script),
CSS/JS placement, origin/JSON guards, admin capability denial, suggestion →
request hand-off (including idempotency), cross-links, dashboard finder and
summary, and the internal form's capability and fields.

The JS was additionally parsed by Chromium's engine (`new Function(...)`) with
no syntax errors.

---

## 7. Deployment (not done — requires approval)

```
python3 scripts-wp/deploy_new_snippet.py \
  --name "Design Tools Requests" \
  --file scripts-wp/snippet_requests.php \
  --scope global \
  --probe /design-tools-requests/
```

The script health-checks the site, purges LiteSpeed twice, and rolls back on a
non-200. After deployment: open `/design-tools-requests/`, call
`GET /wp-json/tdt-req/v1/admin/selftest` (all `ok`), then POST one test request
from a logged-out browser window and moderate it from wp-admin.

---

## 8. Remaining tasks / deliberate scope cuts

- **Email templates** are plain text; they could be moved into the editable
  content system later.
- **Developer identity** is email verification, not OAuth/GitHub sign-in. A
  GitHub URL is stored and validated, but ownership is not proven via GitHub.
- **Comments are flat** (a `parent_id` column exists, but the UI does not nest
  replies yet).
- **Duplicate detection** uses normalized-title similarity plus the existing
  `tdt_subx_find_tools()` helper when snippet 391 is active; fuzzy full-text
  matching could be added later.
- **No gamification or email digests** yet — the board is the single source.
- An owner settings screen for thresholds (`vote_limit`, `auto_publish`,
  `show_scores`) is not built; values are filterable via `tdt_req_cfg`.
- GitHub mirroring is deliberately **maintainer-triggered** (`board-request`
  label) rather than automatic on every new issue, so the public API cannot be
  used as a drive-by posting channel from GitHub.
- The TDT Dashboard integration is a finder entry plus a plain summary line;
  adding a native card inside snippet 341 would require editing that snippet,
  which was intentionally left untouched.
