# Data to verify — do NOT publish without checking (8 Oct 2026)

Rule: never hallucinate prices, versions, or licences. Every value below must be
validated via live fetch (vendor page) or existing directory data before it ships
in a title, meta, price block, or comparison table. Source per row when cleared.

## Prices / pricing models under CTR rewrite (Phase 1–2)

| Tool / page | Claim to verify | Source | Status |
|---|---|---|---|
| Park UI (tool 618) | "Free", MIT, "React/Vue/Solid via Ark UI" | https://park-ui.com + repo licence | title/meta reuse live values only — no new claim added |
| Sitepeel (tool 11341) | price model + signup requirement | vendor site + `tool_*` meta | verify before Phase 2 template shows "Free/Paid" prefix |
| FontBase | pricing (free vs paid tiers) | fontbase.io/pricing | verify before priority-page audit |
| Autodesk Forma | price ("quote"? per-user?) | autodesk.com forma pricing | verify — high-intent query "autodesk forma price" |
| Procreate Dreams | one-time price (USD) | procreate.com/dreams | verify — query "procreate dreams price" |
| Adobe XD | "discontinued" status wording | Adobe EOL notice | verify — query "adobe xd discontinued" |
| Rhino Inside Revit | "is it free" (for Revit licence holders?) | rhino3d.com/inside-revit | verify — query "is rhino inside revit free" |
| Klecks | price model | vendor site | verify before priority audit |
| Substance Sampler | subscription price | adobe.com substance pricing | verify |
| Morpholio Trace | price model | morpholioapps.com | verify |
| Webflow (agency post) | AI pivot claims, plan names | webflow.com official announcements | verify before retitle |
| Prusa BTS 2026 (new draft) | sale dates, discounts, SKUs | prusa3d.com / Prusa newsletter | REQUIRED before draft leaves draft status |
| Black Friday 2026 hub (new draft) | every deal price + date | vendor pages | REQUIRED; empty-state logic until verified deals exist |
| /design-tool-pricing/ "629 tools" | `wp_count_posts('tool')` = 629 (REST 8 Oct 2026) | live REST X-WP-Total | VERIFIED — safe to use 629 or dynamic tag |
| /no-signup/ "38" | count of `tool_no_signup=1` | needs live query | NOT verified — query before writing the number |

## Versions

| Claim | Source | Status |
|---|---|---|
| Blender 5.2.1, CUDA driver minimum 570 → 575 | blender.org release notes | carried over from live meta — re-verify if post body is touched |
| "Blender 5.2.1" as GSC query vs "release notes" focus kw | GSC (operator data) | focus kw should become `blender 5.2.1` (query-led) |

## Licences

| Tool | Licence field | Status |
|---|---|---|
| Park UI | MIT (live meta) | re-verify via repo before Phase 2 badge work |
| Any tool gaining an "Open Source" title prefix | `tool_open_source` + `tool_license` meta | only from stored meta, never inferred |

## Multilingual

- ES strings in `docs/title-tests.md` are **draft translations for a human reviewer**,
  not verified native copy. Ship ES Rank Math updates only after reviewer sign-off.
