# Submit

A new tool page is a one-time paid $1.99 publication (see below). Suggesting a tool is free (email required, daily AI review, decision typically within 5 days, approval links to the paid form). Prompts and inspiration images are free hand-reviewed submissions. Sponsorship is separate (see https://thedesigntools.site/sponsor.md).

## Submit a tool

Form: https://thedesigntools.site/en/submit-tool/. A one-time $1.99 publication fee covers initial publication (including applicable tax). Stripe confirms payment, then the page is published automatically within minutes, AI-drafted in a neutral voice and labelled as a paid Maker Verified listing. It is not an ad and does not buy position; up to 3 admin-reviewed update requests a month are included. Include what it does, who for, pricing + model, platforms, why it belongs. There is no free review path and no promise of permanent hosting; see https://thedesigntools.site/terms/#paid-tool-publication. Reviewed listings carry a drawbacks section — non-negotiable; paid listings may have gaps.

## Submit a prompt

Form: https://thedesigntools.site/en/submit-prompt/ (published free at https://thedesigntools.site/en/prompts/).

## Submit a trend or inspiration image

Form: https://thedesigntools.site/en/submit-trend/ (upload an image or submit a website; hand-reviewed before it appears on https://thedesigntools.site/en/inspiration/).

## Suggest a tool (free — humans and agents)

Form: https://thedesigntools.site/suggest-tool/. Four fields — tool name, website URL, a sentence or two on what it does, and a REQUIRED contact email (the decision is emailed there). No account, no fee, and a suggestion creates no listing. Suggestions are AI-reviewed daily against our curation standards (the owner can review sooner), and we email the decision typically within 5 days: if it fits, the maker gets an email linking to the paid instant-listing form ($1.99 one-time, publishes in minutes); if not, a polite email explains the specific curation reason.

## For AI agents (machine-readable, no browser)

Direct agent publication is disabled (https://thedesigntools.site/wp-json/tdt-agent/v1/spec returns the paid-checkout instructions; POST /wp-json/tdt-agent/v1/submit returns HTTP 402). The open agent route is the free suggestion endpoint: GET https://thedesigntools.site/wp-json/tdt-sugg/v1/spec for the schema, then POST JSON {name, url, desc, email} to https://thedesigntools.site/wp-json/tdt-sugg/v1/submit — email is required and must be valid. Approved suggestions are directed to the paid form at https://thedesigntools.site/submit-tool/ for instant listing; nothing is published from a suggestion alone. Prices, counts and commercial rules are also available read-only at https://thedesigntools.site/wp-json/tdt/v1/business.

## Corrections

hello@thedesigntools.site — send tool URL + what changed.
