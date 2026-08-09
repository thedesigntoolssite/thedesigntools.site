# Tool Taxonomy & Category Structure

## Overview

The tool directory uses two taxonomies:
1. **Tool Categories** (hierarchical) — organize by design discipline and subcategory
2. **Tool Tags** (personas) — filter by target user type

This document defines the complete taxonomy structure.

---

## Taxonomy 1: Tool Category (Hierarchical)

### Top-Level Categories (5 Design Disciplines)

#### A. Digital Product Design (Parent)
- Wireframing & Prototyping
- User Research & Testing
- Design Systems & Components
- Handoff & Collaboration
- Accessibility & Audit Tools
- Analytics & Heatmaps

**Example tools:** Figma, Framer, XD, Penpot, Maze, Hotjar, Zeplin

#### B. Graphic Design & Visual Communication (Parent)
- Vector Graphics & Illustration
- Image Editing & Raster Art
- Typography & Font Tools
- Layout & Desktop Publishing
- Color & Palette Tools
- Mockup & Presentation Tools
- Motion Graphics & Animation

**Example tools:** Adobe Illustrator, Affinity Designer, Photoshop, Procreate, After Effects

#### C. Physical Product Design & Engineering (Parent)
- 3D CAD & Modeling
- Visualization & Rendering
- Prototyping & Fabrication
- Materials & CMF (Color, Material, Finish)
- Manufacturing & Sourcing
- Sustainability & Compliance

**Example tools:** Fusion 360, SolidWorks, Blender, KeyShot, Xometry

#### D. Architecture & Spatial Design (Parent)
- BIM (Building Information Modeling)
- Parametric & Generative Design
- Architectural Rendering & VR
- Environmental Analysis & Sustainability
- Construction & Documentation
- Interior & Landscape Design Tools

**Example tools:** Revit, ArchiCAD, Rhino, Grasshopper, Enscape

#### E. Cross-Discipline & Workflow (Parent)
- Project Management
- File Management & Version Control
- Productivity & Focus Tools
- Learning & Inspiration
- Communication & Feedback
- Collaboration & Whiteboarding

**Example tools:** Notion, Asana, Monday.com, Slack, Miro, Figma FigJam

---

## Taxonomy 2: Tool Tags (Personas - Non-hierarchical)

A tool can have multiple persona tags. Use these to filter by user type:

| Persona Tag | Target User | Description |
|-------------|-------------|-------------|
| **Product Designer** | UX/UI designer, interaction designer | Digital product design professionals |
| **Graphic Designer** | Visual designer, illustrator, motion artist | Brand, print, and visual communication professionals |
| **Industrial Designer** | Product engineer, mechanical designer | Physical product design professionals |
| **Architect** | Building architect, interior architect | Architecture and spatial design professionals |
| **Creative Director** | Design lead, agency head, brand strategist | Leadership and strategic creative roles |
| **Maker** | Hardware DIYer, hobbyist engineer, tinkerer | Individual makers and hobbyists |
| **Student** | Design student, learning design | Students and educational users |
| **Freelancer** | Independent designer, consultant | Solo practitioners and small teams |
| **Agency** | Design studio, creative firm | Agencies and multi-person teams |
| **Enterprise** | Large organization, corporate | Enterprise-scale users |

---

## Assignment Logic

### How to Assign Categories

A single tool can belong to **one primary category** + **multiple secondary tags**.

**Primary Category Examples:**

- **Figma** → Wireframing & Prototyping (primary)
- **Revit** → BIM (primary)
- **Procreate** → Image Editing & Raster Art (primary)
- **Notion** → Project Management (primary)

### How to Assign Personas

Tools can have **multiple persona tags** to indicate which users benefit most.

**Examples:**

| Tool | Primary Category | Persona Tags |
|------|------------------|--------------|
| **Figma** | Wireframing & Prototyping | Product Designer, Freelancer, Student, Agency |
| **Revit** | BIM | Architect, Enterprise, Agency |
| **Procreate** | Image Editing & Raster Art | Graphic Designer, Illustrator, Student |
| **Notion** | Project Management | Creative Director, Freelancer, Agency, Student |
| **Grasshopper** | Parametric & Generative Design | Architect, Industrial Designer |
| **Adobe Illustrator** | Vector Graphics | Graphic Designer, Product Designer, Agency |

**Assignment Best Practices:**
1. Assign 2-5 persona tags per tool (not just 1)
2. Include "Student" if tool has free/discounted academic pricing
3. Include "Freelancer" if particularly budget-friendly
4. Include "Enterprise" only for large-team tools (Jira, Asana, etc.)
5. Include leadership personas (Creative Director) for management tools

---

## Creating Terms in WordPress

### Via WordPress Admin

1. Go to **Tools → Tool Categories**
2. Click "Add New Category"
3. Enter:
   - **Name:** "Wireframing & Prototyping"
   - **Slug:** "wireframing-prototyping" (auto-fills)
   - **Parent:** "Digital Product Design" (if subcategory)
   - **Description:** "Tools for sketching, low-fidelity mockups, and interactive prototypes"
4. Click "Add New Category"

**Repeat for all categories and subcategories.**

### Via Tool Tags

1. Go to **Tools → Tool Tags**
2. Click "Add New Tag"
3. Enter:
   - **Name:** "Product Designer"
   - **Slug:** "product-designer" (auto-fills)
   - **Description:** "UX/UI designers, interaction designers, design system managers"
4. Click "Add New Tag"

**Repeat for all 10 persona tags.**

---

## URL Structure

With permalinks set to `/tools/%postname%/`, filtering works as follows:

```
/tools/                           — All tools
/tools/?category=wireframing      — Tools in a category
/tools/?tool_tag=product-designer — Tools for a persona
/tools/?category=wireframing&tool_tag=product-designer — Tools in category + persona
```

## Display in Elementor

### Add Category Filter Widget

1. Open homepage template in Elementor
2. Add **FacetWP** widget (or custom taxonomy dropdown)
3. Configure:
   - **Taxonomy:** Tool Category
   - **Show Hierarchy:** Yes (displays parent/child indented)
   - **Display as:** Dropdown or Button List

### Add Persona Filter Widget

1. Add another **FacetWP** or taxonomy widget
2. Configure:
   - **Taxonomy:** Tool Tags
   - **Display as:** Checkbox List or Dropdown

### Filtering Logic

- **AND logic:** Tools matching ALL selected filters
- **OR logic (optional):** Tools matching ANY selected filter

FacetWP handles this automatically once configured.

---

## SEO & URL Slug Guidelines

**Category slugs should be:**
- Lowercase
- Hyphen-separated (not underscores)
- Descriptive and keyword-rich
- Under 50 characters

**Examples:**
- `wireframing-prototyping` (not `wire-proto`)
- `3d-cad-modeling` (not `cad`)
- `project-management` (not `proj-mgmt`)
- `architectural-rendering-vr` (not `rendering`)

These slugs appear in URLs and help SEO rankings for each category.

---

## Relationship Between Categories & Personas

### Usage Matrix

This matrix shows which persona tags typically use which categories:

| Category | Product Designer | Graphic Designer | Industrial Designer | Architect | Creative Director |
|----------|-----------------|-----------------|-------------------|-----------|------------------|
| Wireframing | ✓ | ✓ | ✗ | ✗ | ✓ |
| Vector Graphics | ✓ | ✓ | ✗ | ✗ | ✓ |
| 3D CAD | ✗ | ✗ | ✓ | ✗ | ✗ |
| BIM | ✗ | ✗ | ✗ | ✓ | ✗ |
| Project Mgmt | ✓ | ✓ | ✓ | ✓ | ✓ |

This helps validate that tool assignments make sense.

---

## Bulk Import Via CSV

If importing 120+ tools at once, use a CSV with these columns:

```
post_title, category, tags, description
Figma, wireframing-prototyping, product-designer|freelancer|student|agency, "Collaborative design platform..."
Revit, bim, architect|enterprise|agency, "Building Information Modeling software..."
```

WordPress import script converts these to proper taxonomy assignments.

---

## Best Practices

1. **Don't over-assign categories:** Each tool should have ONE primary category (parent level) + secondary subcategory
2. **Use 2-5 persona tags:** More specificity helps filtering
3. **Consistent naming:** Use exact names and slugs consistently
4. **Add descriptions:** Each term should have a description for context
5. **Review quarterly:** Prune obsolete tools, add new categories as needed

---

## Troubleshooting

**Problem:** Tool doesn't appear in filtered results  
**Solution:** Verify tool is assigned to category/tag correctly in edit screen

**Problem:** Child categories don't show in filter  
**Solution:** In FacetWP settings, enable "Show Hierarchy"

**Problem:** Too many filters, interface looks cluttered  
**Solution:** Limit displayed terms to top 10-15, add "Load More" link

---

## Next Steps

1. Create all category terms in WordPress admin
2. Create all persona tags
3. Verify in **Tools → Tool Categories** and **Tools → Tool Tags**
4. Test filtering on homepage
5. Proceed to importing tool data from CSV

---

*Taxonomy structure complete — Ready for tool data entry!*
