# ACF Field Setup Guide

Advanced Custom Fields (ACF) manages the custom metadata for each tool in our directory. This document explains the field structure and how to configure it.

---

## Overview

We organize tool metadata into three field groups:

1. **Tool Metadata** — vendor info, pricing, platform, maturity
2. **Curation & Editorial** — why we recommend it, integrations, alternatives
3. **Monetization** — affiliate links, discount codes, sponsorship info

Each field group is attached to the custom post type `tool`.

---

## Field Group 1: Tool Metadata

**Location Rule:** Post Type equals Tool

### Fields

| Field Name | Field Type | Required | Notes |
|------------|-----------|----------|-------|
| Vendor Name | Text | Yes | Company/developer name (e.g., "Figma") |
| Website URL | URL | Yes | Official tool homepage |
| Price Range | Select | Yes | Free \| $1-50 \| $50-250 \| $250+ |
| Subscription Type | Select | Yes | One-time \| SaaS (monthly) \| Freemium \| Open Source |
| Free Trial Available | True/False | No | Whether a free trial exists |
| Trial Length (Days) | Number | Conditional | Only if Free Trial Available = True |
| Free Alternative Available | True/False | No | Whether free alternative exists |
| Free Alternative Tool | Post Object | Conditional | Link to free alternative tool (if available) |
| Platform | Checkbox | Yes | Multi-select: Web \| Mac \| Windows \| iOS \| Android |
| Release Year | Number | No | Year tool was founded/released |
| Maturity Status | Select | Yes | Stable \| Active Development \| Legacy \| Sunset |
| API Available | True/False | No | Whether tool offers API for integration |
| Learning Curve | Select | Yes | Beginner \| Intermediate \| Advanced |

**Settings per field:**
- Required: Check if mandatory for all tools
- Show in REST: Enable for API access
- Order: Arrange by importance

---

## Field Group 2: Curation & Editorial

**Location Rule:** Post Type equals Tool

### Fields

| Field Name | Field Type | Required | Notes |
|------------|-----------|----------|-------|
| Why We Recommend | Text Area | Yes | 150-250 words on why this tool belongs in our directory |
| Best For (Personas) | Taxonomy | Yes | Select persona tags (Product Designer, Architect, etc.) |
| Unique Strengths | Repeater | Yes | Add 3-5 bullet points (sub-field: Text) |
| Drawbacks & Limitations | Repeater | Yes | Add 2-3 limitations (sub-field: Text) |
| Top Features | Repeater | No | Add 5-8 key features (sub-field: Text) |
| Integration Compatibility | Repeater | No | E.g., "Works with Figma plugins" |
| Alternatives | Post Object (Multiple) | No | Link to competing/similar tools |
| Comparison Group | Text | No | E.g., "Figma vs Framer vs XD" (for editorial grouping) |
| Guest Interview Eligible | True/False | No | Flag tools/vendors we should interview |
| Last Updated | Date Picker | Yes | Date when this tool entry was last reviewed |
| Screenshots/Preview | Image | No | Additional screenshot or demo image |

**Field Repeater Sub-fields Example (Unique Strengths):**
```
Repeater: Unique Strengths
├── Strength (Text)
```

---

## Field Group 3: Monetization

**Location Rule:** Post Type equals Tool  
**Display:** Hidden from post editor (visible in REST API only, or custom admin screen)

### Fields

| Field Name | Field Type | Required | Notes |
|------------|-----------|----------|-------|
| Has Affiliate Program | True/False | Yes | Whether vendor offers affiliate commissions |
| Affiliate Program Name | Text | Conditional | E.g., "Figma Affiliate Program" (if Has Affiliate = True) |
| Affiliate URL | URL | Conditional | Tracking/affiliate link provided by vendor |
| Affiliate Commission Rate | Text | Conditional | E.g., "15%" or "$30 per annual subscription" |
| Discount Code Available | True/False | No | Whether exclusive code available |
| Discount Code | Text | Conditional | The actual code (e.g., "DESIGNTOOLS20") |
| Discount Code Value | Text | Conditional | E.g., "20% off first year" or "$50 credit" |
| Discount Code Expiry | Date Picker | Conditional | When code expires |
| Sponsored Placement | True/False | No | Whether tool has paid for featured placement |
| Sponsorship Start Date | Date Picker | Conditional | When sponsorship begins (if True) |
| Sponsorship End Date | Date Picker | Conditional | When sponsorship ends (if True) |
| Sponsorship Tier | Select | Conditional | Featured \| Standard \| Rotating |
| Sponsorship Notes | Text Area | No | Any special terms or notes |
| Featured Week | Select | No | Which week in the editorial calendar this is featured |
| Monetization Tier | Select | No | Free Listing \| Affiliate Only \| Sponsored \| Premium Partner |

---

## ACF JSON Export (for easy deployment)

Save this as `docs/acf-export.json` and import via **ACF → Tools → Import Field Groups**.

This JSON structure can be deployed to new instances of the site without manual field configuration.

### Format

```json
[
  {
    "key": "group_tool_metadata",
    "title": "Tool Metadata",
    "fields": [
      {
        "key": "field_vendor_name",
        "label": "Vendor Name",
        "name": "vendor_name",
        "type": "text",
        "required": 1
      },
      {
        "key": "field_website_url",
        "label": "Website URL",
        "name": "website_url",
        "type": "url",
        "required": 1
      }
      // ... more fields
    ],
    "location": [
      [
        {
          "param": "post_type",
          "operator": "==",
          "value": "tool"
        }
      ]
    ]
  },
  // ... more field groups
]
```

---

## How to Create Field Groups in ACF Admin

1. Go to **ACF → Field Groups**
2. Click "Add New"
3. Configure:
   - **Field Group Title:** "Tool Metadata" (or other group name)
   - **Description:** "Core metadata for each tool"
4. Add fields by clicking "Add Field":
   - **Field Label:** "Vendor Name"
   - **Field Name:** `vendor_name` (ACF auto-generates this)
   - **Field Type:** Text
   - **Required:** Check if mandatory
   - **Show in REST:** Enable for API access
5. After adding all fields, scroll to "Location":
   - Click "Add Rule"
   - Select: Post Type equals tool
6. **Publish** the field group

---

## Database Storage

ACF stores field values in WordPress's postmeta table:
- `wp_postmeta.meta_key` = field name (e.g., `vendor_name`)
- `wp_postmeta.meta_value` = field value
- `wp_postmeta.post_id` = tool post ID

---

## Querying ACF Fields in PHP

```php
// Get a single field value
$vendor = get_field('vendor_name', $post_id);

// Get all fields for a tool
$tool_data = get_fields($post_id);

// Query tools by ACF field value (requires additional plugin or custom query)
$tools = get_posts([
    'post_type' => 'tool',
    'meta_key' => 'vendor_name',
    'meta_value' => 'Figma',
    'posts_per_page' => -1,
]);
```

---

## Displaying ACF Fields in Elementor

When editing a single tool template in Elementor:

1. Add a **Text** widget
2. In the widget settings, under "Content":
   - Click the dynamic tag icon (lightning bolt)
   - Select **ACF Field**
   - Choose the field to display (e.g., "Vendor Name")
3. The field value auto-populates

Repeat for each ACF field you want to display on the template.

---

## Repeater Fields (Multiple Entries)

For fields like "Unique Strengths" or "Top Features," we use **Repeater** fields:

```php
// Display repeater field
$strengths = get_field('unique_strengths', $post_id);
if ($strengths) {
    echo '<ul>';
    foreach ($strengths as $strength) {
        echo '<li>' . esc_html($strength['strength']) . '</li>';
    }
    echo '</ul>';
}
```

In Elementor, use **ACF Repeater** widget for this.

---

## Taxonomy Fields (Categories & Tags)

For "Best For (Personas)" and other taxonomy selections:

```php
// Get taxonomy terms assigned to a tool
$personas = get_the_terms($post_id, 'tool_tag');
if ($personas && !is_wp_error($personas)) {
    foreach ($personas as $persona) {
        echo $persona->name; // Output: "Product Designer"
    }
}
```

---

## Conditional Logic

ACF allows showing/hiding fields based on other field values.

**Example:** Show "Trial Length (Days)" only if "Free Trial Available" = True

1. When editing "Trial Length (Days)" field:
   - Scroll to "Conditional Logic"
   - Click "Show when Rule matches"
   - Select: `Free Trial Available` equals `True`
   - Save

This keeps the interface clean — unnecessary fields hide until relevant.

---

## Best Practices

1. **Use consistent naming:** `snake_case` for field names (e.g., `vendor_name`, not `vendorName`)
2. **Export field groups:** After setup, export as JSON and save in version control
3. **Use Required fields wisely:** Only mark truly essential fields as required
4. **Add help text:** In each field settings, add guidance (e.g., "Format: Example - $99/year subscription")
5. **Test conditional logic:** Verify hidden fields work correctly
6. **Document field purposes:** Add descriptions in field group settings

---

## Troubleshooting

**Problem:** ACF fields don't appear on tool edit screen  
**Solution:** Check field group location rule is set to "Post Type equals tool"

**Problem:** Repeater fields not showing in Elementor  
**Solution:** Use ACF Repeater widget, not regular Text widget

**Problem:** Imported JSON file gives error  
**Solution:** Verify ACF Pro license is active, check JSON syntax with a JSON validator

---

## Next Steps

1. Create the three field groups in ACF admin (or import the JSON)
2. Test by creating a sample tool post
3. Verify all fields appear and save correctly
4. Proceed to docs/CONTENT_CALENDAR.md

---

*ACF Configuration Complete — Ready for tool data entry!*
