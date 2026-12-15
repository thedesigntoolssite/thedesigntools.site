# Journey v2 — editorial policy wording gap (flag only)

This is a flag for the site owner, not an edit. No editorial policy text,
public copy, approval email or listing template was changed in Phase 4.

## The gap

The approval copy (source of truth: `tdt_journey_copy()` in
`scripts-wp/snippet_journey_core.php`, mirrored in `docs/journey/COPY.md`) tells
a maker:

> "Your page will be labelled as a paid Maker Verified listing, written by us
> in our neutral format, and may be published without a drawbacks section."

The site's editorial policy, as reflected in the submission workflow, says a
listing is written in the site's own voice with real drawbacks, and a thin
listing waits for content rather than going live. In the paid instant path a
listing can go live automatically with an empty `tool_drawbacks` field (the
AI writer is best-effort and only flags the gap to staff).

So two public promises can be read as conflicting:

1. "may be published without a drawbacks section" (paid approval email), and
2. "written by us in our neutral format" with real drawbacks (editorial standard).

Phase 4 makes the operational side visible — "Paid live tools with no
drawbacks" appears in the Pipeline needs-attention strip — but it does **not**
decide which sentence is right.

## What is needed from the owner

- Confirm the intended public wording for paid Maker Verified pages: either
  drawbacks are always required, or the approval email says plainly that a
  paid page can go live before its drawbacks are written.
- Change the copy in both places together (`tdt_journey_copy()` and
  `docs/journey/COPY.md`) if the wording changes. Do not change it here.

Status: **OPEN — wording decision required.** No files outside Phase 4's
allowed set were modified for this gap.
