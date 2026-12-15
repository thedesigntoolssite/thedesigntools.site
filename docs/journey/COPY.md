# Journey v2 — editable copy

All new user-facing and email copy is defined in **one constants block** in
`scripts-wp/snippet_journey_core.php`, function `tdt_journey_copy()`.
This file is the same list in editable form. Change the source and this file together.

Placeholders: `{tool}`, `{ref}`, `{email}`, `{link}`, `{reason}`, `{change}`.

## Relationship field

- Label: **Your connection to this tool**
- Help: **This decides how we write back. Pick the one that fits.**
- Options: **I make this tool** / **I use it** / **I'm suggesting for the maker** / **Not sure** (default `unknown`)

## Receipt email (no action links, no personal details beyond tool name and reference)

- Subject: `We received your suggestion: {tool} ({ref})`
- Body:
  ```
  Hi,

  We received your suggestion for {tool}. Your reference is {ref}.

  We check every suggestion against our curation standards and email the decision to the address you gave, typically within 5 days. A suggestion is free and creates no listing.

  Not you? Ignore this email.

  — The Design Tools
  ```

## Success message on the form

`Saved. Reference {ref}. Next: we check it against our curation standards, we email the decision to {email}, then an approved tool can be published from a prefilled form.`

Appended when `suggest_disclosure` is on:
`If approved, publishing is a one-time $1.99 instant listing. This suggestion alone does not create a listing.`

## Suggest-page disclosure (flag `suggest_disclosure`)

- Panel title: **How this works**
- Step 1: **1. Send a free suggestion. We check whether the tool fits our directory.**
- Step 2: **2. We email the decision. A suggestion never creates a listing.**
- Step 3: **3. If it fits, you can publish it yourself for a one-time $1.99 with instant listing. We publish the page and email you the live link.**
- Paid card: **Ready now? Publish your tool for $1.99 (instant listing)**
- Paid card help: **Skip the fit check. The page is labelled as a paid Maker Verified listing; payment is what makes it live.**
- Form note: **Suggesting is free; publishing is not. An approved suggestion does not put your tool on the site. To make a page live you choose the instant listing for a one-time $1.99. Publish now instead.**

## Approval — maker

- Subject: `Good news: {tool} fits The Design Tools`
- Body:
  ```
  Hi,

  {tool} fits The Design Tools. We would like to list it.

  A suggestion does not create a listing. You can review the details we already have and publish for a one-time $1.99 if you want to:
  {link}

  Your page will be labelled as a paid Maker Verified listing, written by us in our neutral format, and may be published without a drawbacks section.

  Not you? Ignore this email.

  — The Design Tools
  ```

## Approval — agent (same link, asks to forward)

- Subject: `Good news: {tool} fits The Design Tools`
- Body:
  ```
  Hi,

  The tool you suggested, {tool}, fits The Design Tools. You suggested it for the maker — please forward this to them.

  A suggestion does not create a listing. The maker can review the details we already have and publish for a one-time $1.99:
  {link}

  The page will be labelled as a paid Maker Verified listing, written by us in our neutral format, and may be published without a drawbacks section.

  Not you? Ignore this email.

  — The Design Tools
  ```

## Approval — "I use it" (no payment ask; same token link to send to the maker)

- Subject: `Your suggestion of {tool} fits The Design Tools`
- Body:
  ```
  Hi,

  The tool you suggested, {tool}, fits The Design Tools. You said you use it — thank you; this email is only the decision, and it does not create a listing or ask you to pay.

  If you know the maker, you can send them the details we have so they can choose whether to publish:
  {link}

  Not you? Ignore this email.

  — The Design Tools
  ```

## Rejection (all relationships)

- Subject: `About your suggestion of {tool}`
- Body:
  ```
  Hi,

  Thanks for suggesting {tool}. We are not going to take it further this time. {reason}

  {change}

  A suggestion does not create a listing, and there is nothing to pay.

  Not you? Ignore this email.

  — The Design Tools
  ```

`{reason}` comes from the single eligibility/reason list in `tdt_journey_copy()`/`tdt_journey_reasons()`.
For `duplicate`, `{change}` links to the existing tool page found by `tdt_subx_find_tools()`; other reasons get a plain "you're welcome to suggest it again if it changes" line.

## Submit-page "coding agent" panel (flag `agent_prompt`)

- Title: **Use a coding agent (optional)**
- Compact intro (visible): **Prefer to let a coding agent draft the details? Copy the prompt and they will submit a free suggestion for you. If it fits, we email you the link to review and pay $1.99 to publish.**
- Visible button: **Copy prompt for your agent** (text becomes "Copied" briefly).
- Collapsed `<details>` label: **How it works** — contains the three steps and the free-vs-paid note. The full prompt is held in a JSON script block and is not displayed.
- Prompt text (copied to clipboard, not shown):
  ```
  Read https://thedesigntools.site/submit.md and GET https://thedesigntools.site/wp-json/tdt-sugg/v1/spec first.
  Collect these fields about the tool: name, official URL, a specific description, an optional discipline slug, and the maker's email (required).
  POST them as JSON to https://thedesigntools.site/wp-json/tdt-sugg/v1/submit and report the reference ID to me.
  Explain both lanes clearly: this is a FREE suggestion — it only checks whether the tool fits our directory and creates NO listing. Publishing is a separate one-time $1.99 instant listing done by the maker in a browser after approval. Never claim the tool is listed, and do not attempt a payment.
  ```
- Steps:
  1. **1. Copy the prompt below.**
  2. **2. Paste it into your coding agent and give it the tool URL and your email.**
  3. **3. Check your inbox: a free suggestion gets a fit decision; if approved, the email has the link to review and pay $1.99 to publish.**
- Note: **A free suggestion only checks fit — it does not publish anything. Payment in the browser is what makes a page live. To publish now without waiting, use the paid form above.**

## Corrections (tool pages)

- Reader: **Spot something wrong? Submit a correction** — opens the Report widget; records the page URL. Secondary fallback: **Email us instead** → `mailto:hello@thedesigntools.site` with the tool URL in the subject. Never the paid form.
- Maker: **Are you the maker? Claim this page (free)** → `/maker/?claim=<post_id>`. Already-claimed pages keep the existing "Maker sign-in" box.
