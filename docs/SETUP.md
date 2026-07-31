# WordPress & Plugin Setup Guide

## Prerequisites

- Domain: `thedesigntools.site` (already registered)
- Hosting: Managed WordPress host (WP Engine, Kinsta, Cloudways recommended)
- Local dev environment: WordPress local (Local by Flywheel, MAMP, or Docker)
- FTP/SFTP or command line access

---

## Step 1: WordPress Installation

### Option A: Managed Hosting (Recommended)

1. Sign up at [WP Engine](https://wpengine.com), [Kinsta](https://kinsta.com), or similar
2. Create a new WordPress site pointing to `thedesigntools.site`
3. Complete initial WordPress setup (site title, tagline, admin user)
4. Install WordPress 6.4+ (most hosts auto-update)

### Option B: Self-Hosted with cPanel

1. Log in to cPanel
2. Go to **Softaculous Apps Installer** (or **WordPress Manager**)
3. Click **Install WordPress**
4. Configure:
   - **Domain:** thedesigntools.site
   - **Database Prefix:** tdt_
   - **Admin Username:** (your choice)
   - **Admin Email:** hello@thedesigntools.site
5. Complete installation

---

## Step 2: Essential WordPress Plugins

Install these plugins in WordPress Admin → Plugins → Add New:

### Core Plugins (Required)

| Plugin | Purpose | Notes |
|--------|---------|-------|
| **Advanced Custom Fields Pro** | Custom fields for tool metadata | License required ($99/year) |
| **Elementor Pro** | Page builder | License required ($99/year) |
| **FacetWP** | Filtering & faceted search | License required ($99/year) |
| **Yoast SEO** | SEO optimization | Free + premium option |
| **WP Rocket** | Caching & performance | Paid ($39-199/year) |
| **Wordfence Security** | Security & malware scanning | Free tier sufficient |

### Supporting Plugins

| Plugin | Purpose |
|--------|---------|
| **All in One Schema Rich Snippets** | Rich snippets for tools |
| **Jetpack by Wordpress.com** | Stats, security, performance |
| **Akismet Anti-Spam** | Spam protection |
| **Duplicate Post** | Clone posts/tools for quick creation |
| **Import any XML/CSV** | For bulk importing tools |
| **Custom Post Type UI** | Manage custom post types (if not using ACF) |

### Installation Steps

```bash
# Via WP-CLI (if available on your host):
wp plugin install advanced-custom-fields-pro --activate
wp plugin install elementor --activate
wp plugin install wpseo --activate
wp plugin install wp-rocket --activate
wp plugin install wordfence --activate
```

Or manually:
1. Go to WordPress Admin → Plugins → Add New
2. Search for plugin name
3. Click "Install Now"
4. Click "Activate"

---

## Step 3: Configure Core Plugins

### Advanced Custom Fields (ACF) Pro

1. Add your ACF Pro license key:
   - Go to **ACF → Settings**
   - Paste license key from email
   - Save

2. Import ACF field groups:
   - Download `docs/ACF_EXPORT.json` (exported field group)
   - Go to **ACF → Tools**
   - Under "Import Field Groups," upload the JSON file
   - Confirm import

3. Verify field groups created:
   - Go to **ACF → Field Groups**
   - Should see: "Tool Metadata," "Curation & Editorial," "Monetization"

### Elementor Pro

1. Activate Elementor Pro license:
   - Go to **Elementor → License**
   - Paste license key
   - Save

2. Install theme:
   - Go to **Elementor → Theme Builder**
   - Install recommended theme or use existing (Hello Elementor is free)

### FacetWP

1. Activate FacetWP license:
   - Go to **FacetWP → License**
   - Paste license key
   - Save

2. Create facets (filtering options):
   - Go to **FacetWP → Facets**
   - Add New Facet:
     - **Name:** Design Discipline
     - **Source:** Taxonomy (Category)
     - **Taxonomy:** Category (select all tool categories)
     - Save & repeat for other facets

3. Enable faceted search:
   - Go to **FacetWP → Settings**
   - Enable SEO-friendly URLs
   - Save

### Yoast SEO

1. Run setup wizard:
   - Go to **Yoast SEO → Settings**
   - Complete setup wizard

2. Configure:
   - Set company name: "The Design Tools"
   - Upload company logo
   - Configure XML sitemaps

### WP Rocket

1. Enter license key:
   - Go to **WP Rocket → License**
   - Paste key

2. Enable essential features:
   - Cache: Enable
   - File Optimization: Enable (CSS/JS)
   - LazyLoad: Enable
   - Cloudflare: Connect if using Cloudflare CDN

---

## Step 4: Create Custom Post Type: "Tool"

### Using Custom Post Type UI (Easiest)

1. Go to **CPT UI → Add New**
2. Configure:
   - **Post Type Slug:** tool
   - **Plural Label:** Tools
   - **Singular Label:** Tool
   - **Supports:** Title, Editor, Thumbnail, Custom Fields, Revisions
   - **Show in REST:** Yes (for API access)
3. Save

### Or manually via WordPress

Add to your child theme's `functions.php`:

```php
add_action('init', function() {
    register_post_type('tool', [
        'label' => 'Tools',
        'public' => true,
        'supports' => ['title', 'editor', 'thumbnail', 'custom-fields', 'revisions'],
        'rewrite' => ['slug' => 'tools', 'with_front' => false],
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-admin-tools',
    ]);
});
```

---

## Step 5: Create Taxonomies (Categories & Tags)

### Using Custom Post Type UI

1. Go to **CPT UI → Add New Taxonomy**
2. Create "Tool Category" taxonomy:
   - **Taxonomy Slug:** tool_category
   - **Attached to:** tool
   - **Hierarchical:** Yes (this makes it like Categories)
3. Save

3. Create "Tool Tag" (Personas) taxonomy:
   - **Taxonomy Slug:** tool_tag
   - **Attached to:** tool
   - **Hierarchical:** No (this makes it like Tags)
4. Save

### Add Category Terms

Go to **Tools → Tool Categories** and add:

**Digital Product Design**
- Wireframing & Prototyping
- User Research & Testing
- Design Systems & Components
- Handoff & Collaboration
- Accessibility & Audit
- Analytics & Heatmaps

**Graphic Design**
- Vector Graphics & Illustration
- Image Editing & Raster Art
- Typography & Font Tools
- Layout & Desktop Publishing
- Color & Palette Tools
- Mockup & Presentation Tools
- Motion Graphics & Animation

**Physical Product Design**
- 3D CAD & Modeling
- Visualization & Rendering
- Prototyping & Fabrication
- Materials & CMF
- Manufacturing & Sourcing
- Sustainability & Compliance

**Architecture**
- BIM (Building Information Modeling)
- Parametric & Generative Design
- Architectural Rendering & VR
- Environmental Analysis & Sustainability
- Construction & Documentation
- Interior & Landscape Design

**Cross-Discipline**
- Project Management
- File Management & Version Control
- Productivity & Focus Tools
- Learning & Inspiration
- Communication & Feedback
- Collaboration & Whiteboarding

### Add Persona Tags

Go to **Tools → Tool Tags** and add:
- Product Designer
- Graphic Designer
- Industrial Designer
- Architect
- Creative Director
- Maker
- Student
- Freelancer
- Agency

---

## Step 6: Configure Permalinks

1. Go to **Settings → Permalinks**
2. Select "Custom Structure"
3. Enter: `/tools/%postname%/`
4. Save changes
5. Flush rewrite rules (WordPress does this automatically)

---

## Step 7: Theme Setup

### If using Hello Elementor (Free)

1. Go to **Appearance → Themes**
2. Install "Hello Elementor" by Elementor
3. Activate it

### Configure Theme

1. Go to **Elementor → Global Settings**
2. Under "Default Colors," set your brand colors
3. Under "Default Fonts," choose Elementor's default fonts or add custom Google Fonts

---

## Step 8: Create Homepage Template

Using Elementor Pro's Theme Builder:

1. Go to **Elementor → Theme Builder**
2. Click "Add New Template"
3. Select "Homepage"
4. Use the pre-built landing page template or start from scratch
5. Add sections:
   - Hero section (tagline, CTA)
   - Five discipline tabs with featured tools
   - Latest editorial content (3 featured articles)
   - Premium membership CTA
   - Newsletter signup
   - Testimonials
   - Footer with links

---

## Step 9: Create Single Tool Template

Using Elementor Pro:

1. Go to **Elementor → Theme Builder**
2. Click "Add New Template"
3. Select "Single Post" (or "Single Tool" if available)
4. Add sections:
   - Tool header (title, logo/screenshot)
   - Tool metadata (price, platform, subscription)
   - Tool description (from post content)
   - Affiliate link / Discount code button (prominent CTA)
   - Key features
   - Pros & cons
   - Alternatives
   - Related tools (sidebar or footer)
5. Save & publish

---

## Step 10: Setup Email Marketing Integration

### Using Mailchimp

1. Create a Mailchimp account at [mailchimp.com](https://mailchimp.com)
2. Create an audience named "The Design Tools"
3. Get your API key:
   - Account → Extras → API Keys
   - Copy your API key
4. Install plugin: **Mailchimp for WordPress**
5. Connect to Mailchimp:
   - Go to **MC4WP → Integrations**
   - Paste API key
   - Select audience
6. Create signup form:
   - Go to **MC4WP → Forms**
   - Add new form or edit default
   - Add to homepage widget area or sidebar

### Alternative: ConvertKit

1. Create ConvertKit account
2. Create a form
3. Use the embed code in a Custom HTML widget in Elementor

---

## Step 11: Security Hardening

1. **Wordfence Security:**
   - Go to **Wordfence → Firewall**
   - Enable WAF (Web Application Firewall)
   - Enable login security

2. **Update WordPress, plugins, themes:**
   - Check **Dashboard → Updates** weekly
   - Enable auto-updates in `wp-config.php`:
     ```php
     define('WP_AUTO_UPDATE_CORE', true);
     ```

3. **Change database prefix:**
   - During WordPress installation, use non-standard prefix (e.g., `tdt_`)
   - If already installed, use a plugin like "Change Database Prefix"

4. **Disable file editing:**
   - Add to `wp-config.php`:
     ```php
     define('DISALLOW_FILE_EDIT', true);
     ```

---

## Step 12: Performance Optimization

1. **WP Rocket:**
   - Go to **WP Rocket → Settings**
   - Enable:
     - Caching
     - Minify CSS/JS
     - LazyLoad images
     - Defer JS loading
   - Under Advanced: Enable RUCSS if available

2. **Image Optimization:**
   - Install **Shortpixel Image Optimizer** (free tier: 100 images/month)
   - Or use **Imagify** (Elementor integration)
   - Optimize all images to WebP format

3. **Cloudflare CDN:**
   - Sign up at [cloudflare.com](https://cloudflare.com) (free tier)
   - Update nameservers to Cloudflare
   - Activate free CDN cache

---

## Step 13: Testing Checklist

- [ ] WordPress admin login works
- [ ] All plugins activated and no errors
- [ ] Custom post type "Tool" appears in admin menu
- [ ] Tool taxonomies (categories & tags) created
- [ ] Permalinks set to `/tools/%postname%/`
- [ ] ACF fields visible when creating a tool
- [ ] Elementor theme builder accessible
- [ ] Homepage template editable in Elementor
- [ ] Single tool template editable in Elementor
- [ ] Email signup form appears on homepage
- [ ] Site loads without errors (check browser console)
- [ ] Mobile responsiveness looks good
- [ ] SEO settings configured (Yoast showing green lights)

---

## Next Steps

1. Proceed to **docs/ACF_SETUP.md** to configure custom fields
2. Then **docs/CONTENT_CALENDAR.md** to plan first editorial content
3. Finally, import tools from `content/tools-master.csv`

---

*Setup completed: You're ready to start adding tools and editorial content!*
