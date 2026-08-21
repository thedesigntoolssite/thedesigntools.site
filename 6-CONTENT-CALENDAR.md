# 6 — Content Calendar

**Last updated:** 20 August 2026
**Also in Notion:** [Content Calendar](https://app.notion.com/p/8b80abce25e0456695903dd58a272f53)

## Actual state, checked against WordPress on 20 August 2026

The plan below drifted from what is really scheduled. Verified reality:

- **7 posts published**, most recently *26 Design Tools You Can Use Without
  Signing Up* on 20 Aug.
- **14 posts scheduled**, running to **28 September 2026**.
- **0 drafts.** After 28 Sep the queue is empty.

Where the table below no longer matches what is scheduled:

| Planned | Actually scheduled |
|---|---|
| 14 Sep — Krita vs Procreate | 21 Sep |
| 21 Sep — Canva vs Figma | 28 Sep |
| 28 Sep — Blender vs Cinema 4D | not written |
| 5 Oct — Figma vs Adobe XD: Is XD Dead? | shipped early as *Adobe XD Is Discontinued: What Now?*, 14 Sep |
| — | *Free Creative Cloud Alternatives*, 25 Sep (unplanned addition) |

**Everything from 5 Oct onward in the table below is still unwritten.** That is
the single most important open item in this repo: the projections in the
[business plan](2-BUSINESS-PLAN.md) assume publishing continues, and its stated
most-likely failure mode is publishing quietly stopping. The queue reaching
28 Sep with nothing behind it is exactly what that looks like from the inside.

---

12 comparison articles, one per week, September through November 2026 —
following straight on from the three already scheduled through 31 August
(Penpot vs Figma, GIMP vs Photoshop, FreeCAD vs SolidWorks).

**Why weekly, not faster:** a domain under two weeks old is at real risk from
Google's scaled-content signals if it suddenly publishes dozens of pages at
once. Weekly is the fastest pace that still lets every article get the same
fact-checking the first three got — verified pricing, verified licence terms,
verified "is this still true" — rather than becoming a content mill.

**Amended 15 August 2026:** the MCP series (below) runs at one post every three
days rather than weekly. Daily was requested and considered; every-three-days
was chosen as the compromise that still reads as a deliberate series rather than
a publishing spike. The weekly rule still governs the standalone comparison
posts, and MCP dates are interleaved so no two posts ever land on the same day.

**Why no fabricated SEO scores:** an earlier draft of this plan asked for
numeric search-volume and 1–100 opportunity scores across 48 topics. There's
no Ahrefs/SEMrush/GSC access here to back numbers like that — inventing them
would be exactly the kind of confident-sounding fabrication this site's whole
editorial standard exists to avoid. The angle column below is qualitative and
honest instead.

---

| Date | Article | Discipline | Angle |
|---|---|---|---|
| 7 Sep | Inkscape vs Illustrator | Graphic Design | Fourth in the open-source trilogy — can a free vector tool replace Illustrator, and where does it still fall short |
| 14 Sep | Krita vs Procreate | Graphic Design | Desktop vs iPad, not just free vs paid — different audiences |
| 21 Sep | Canva vs Figma | Graphic Design | High search volume; genuinely different tools people conflate |
| 28 Sep | Blender vs Cinema 4D | Physical Product Design | Evergreen — check current Blender capability gaps honestly |
| 5 Oct | Figma vs Adobe XD: Is XD Dead? | Digital Product Design | Status-check article, same pattern as the Qwen 3.8 piece |
| 12 Oct | Framer vs Webflow | Web Builders & No-Code | Real pricing tiers and the CMS/animation trade-off |
| 19 Oct | Cursor vs GitHub Copilot | AI & Vibe Coding | Fast-moving category — verify pricing at write time, not from memory |
| 26 Oct | v0 vs Bolt | AI & Vibe Coding | Status-check as much as comparison |
| 2 Nov | Fusion 360 vs Onshape | Physical Product Design | Deliberately not another "vs SolidWorks" — cloud CAD vs cloud CAD |
| 9 Nov | SketchUp vs Revit | Architecture | Architecture discipline has no comparison article yet |
| 16 Nov | KiCad vs Eagle | Physical Product Design | Electronics/PCB angle, not yet covered. Eagle's licensing has changed hands before — verify current terms |
| 23 Nov | Notion vs Coda | Cross-Discipline & Workflow | Closes out thin coverage on the workflow cluster |

---

## The MCP series — pillar and cluster

Ten posts total: one pillar plus nine discipline cluster posts. The pillar
targets the broad head term and links out to all nine; each cluster post targets
a long-tail term and links back. Internal links concentrate authority on the
pillar and the pillar passes relevance back down, so the set reads as topical
depth on one subject rather than nine unrelated pages.

**Where this can actually win:** not on "MCP servers for designers" — toools.design
already ranks there with far more domain authority. The winnable terms are the CAD
and engineering ones, where coverage is genuinely thin: `freecad mcp`, `rhino mcp`,
`onshape mcp`, `mcp for mechanical engineers`. Low competition, high intent, and it
matches where this directory is actually differentiated.

**Title tag budget:** posts render as `{title} | The Design Tools Blog`. That
suffix is 24 characters against the site's 60-character cap, so every title
below is ≤36 characters.

| Date | Post | Discipline | Long-tail target |
|---|---|---|---|
| **15 Aug — published** | MCP Servers for Design & Engineering (pillar) | Cross-discipline | mcp servers for designers |
| 18 Aug — **scheduled** | MCP for Industrial Designers | Physical Product Design | rhino mcp, grasshopper mcp |
| 21 Aug — **scheduled** | MCP for Mechanical Engineers | Physical Product Design | onshape mcp, freecad mcp, solidworks mcp |
| 25 Aug — **scheduled** | MCP Servers for Product Design | Digital Product Design | figma mcp server, dev mode mcp |
| 28 Aug — **scheduled** | MCP Servers for Graphic Design | Graphic Design | adobe mcp, photoshop mcp |
| 1 Sep — **scheduled** | MCP Servers for Vibe Coding | AI & Vibe Coding | cursor mcp, claude code mcp |
| 4 Sep — **scheduled** | MCP for Design Systems | Design Systems & UI Kits | storybook mcp, design token mcp |
| 8 Sep — **scheduled** | MCP for Web Builders & No-Code | Web Builders & No-Code | webflow mcp, framer mcp |
| 11 Sep — **scheduled** | MCP Servers for Architects | Architecture | revit mcp, archicad mcp |

Dates skip 24 Aug, 31 Aug and 7 Sep, which already carry comparison posts.

**Scheduling needs the app password.** The WebSensePro MCP's `wsp_create_post`
and `wsp_update_post` have no date field, so a future publish date cannot be set
through it. Posts written that way land as drafts; either set the date in
wp-admin (Publish → Edit → pick the date, which is two clicks and visual) or
schedule over the WP REST API with `WP_APP_PASSWORD`, which is how the eight
comparison posts were scheduled.

Article sources are kept in `content/drafts/` so an unpublished piece is
recoverable if something happens to the site copy.

**All nine verified and scheduled as of 15 Aug 2026.** The last three turned out
far richer than expected rather than thin: Webflow, Storybook and Revit all ship
**official** servers, and Autodesk's Revit Public MCP Server (138 tools, Revit
2027) is the single biggest official release in the category. Framer and ArchiCAD
have nothing official, which the posts state plainly.

**The best cross-cutting finding — the tool ceiling.** Cursor has a soft ceiling
around 40 active tools; past roughly 50 visible tools models start selecting the
wrong one. So four to six servers, not fifteen, and a 138-tool server is
something to scope down rather than a feature. No competing design-focused
roundup mentions this, and it reframes every "best MCP servers" list as asking
the wrong question.

**The editorial angle, established by the pillar:** sort by *who built it*, not by
features. Vendor-built (Figma, Adobe, Mobbin, Onshape) / established community
(Blender, Rhino) / crowded community with no canonical version (FreeCAD, Fusion).
Two facts worth keeping straight, because the widely-shared competing article gets
the first one wrong:

- Blender MCP is **not** official — it is a community plugin, not Blender Foundation.
- Onshape's FeatureScript MCP server **is** official, and almost nobody covers it.

---

## Standard for every article, unchanged from the first three

- Verify pricing and licence terms against each vendor's own page, not memory
  or aggregator sites
- A real, honest "where it falls short" section — this is what makes the
  directory worth reading over a generic listicle
- Linked sources, with the month the facts were checked
- No borrowed images — original banner or none, same as the Qwen piece
- The newsletter signup attaches automatically; nothing to add per post

## What's deliberately not built yet

Programmatic SEO templates ("Best X for Y" pages generated from the tool
database) were considered and put on hold. The directory has zero affiliate
programs joined, so there's no revenue yet to justify that engineering
investment. Revisit once monetisation is live and there's real traffic to
scale into — see the [Roadmap](https://app.notion.com/p/3b7c84d8df1e81abb54ce037293e4f3c)
for the trigger points.
