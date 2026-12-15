# Suggest-tool page — manual copy fix

The live page intro lives in the WordPress page (`post_content`), not in the
repo. Snippet 568's auto-create string has been updated for fresh installs, but
**the existing page needs this manual find/replace in Elementor/Text view**.
No production write was made by me.

## Find

```
Know a design tool that belongs in the directory? Suggest it below — four fields, under a minute. We review every suggestion against our curation standards and email you the decision. If it fits, we'll send you the fastest way to get it listed.
```

## Replace

```
Know a design tool that belongs in the directory? Suggest it below — four fields, under a minute.

Suggesting is free and is only a fit check: we review the tool against our curation standards and email the decision. A suggestion never creates a listing. If it fits, publishing is a one-time $1.99 instant listing — we publish the page and email you the live link. Want to skip the check? Publish now for $1.99.
```

## Code-side (needs the `suggest_disclosure` flag ON)

With the flag on, the form shortcode itself also shows:
- a "How this works" panel with three numbered steps (free fit check → decision email → $1.99 instant listing);
- two entry cards: "Not sure it fits? Suggest it (free)" and "Ready? Publish for $1.99";
- a paid card linking to `/submit-tool/`;
- a form note: "Suggesting is free; publishing is not…";
- a success message that repeats the $1.99 requirement.

All of it is flag-gated; with the flag OFF the form renders exactly as before.
Switch this flag on **first** in the rollout (`deploy/DEPLOY.md`) because it is
copy-only and the safest toggle.
