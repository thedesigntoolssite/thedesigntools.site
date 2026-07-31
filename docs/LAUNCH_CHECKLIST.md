# Launch Readiness Checklist

Complete this checklist before going live on thedesigntools.site.

---

## Infrastructure & Hosting (Week 1)

- [ ] Domain `thedesigntools.site` registered and pointing to hosting
- [ ] SSL certificate installed (HTTPS working)
- [ ] WordPress 6.4+ installed and updated
- [ ] All plugins installed and activated:
  - [ ] Advanced Custom Fields Pro
  - [ ] Elementor Pro
  - [ ] FacetWP
  - [ ] Yoast SEO
  - [ ] WP Rocket
  - [ ] Wordfence Security
- [ ] Plugin licenses activated and valid
- [ ] Admin user account created and secured
- [ ] Secondary admin account created (backup)
- [ ] Database backed up
- [ ] Staging environment configured (for testing before live updates)

---

## WordPress Core Configuration (Week 1)

- [ ] Site title: "The Design Tools"
- [ ] Site tagline: "Every tool. Every discipline. One place."
- [ ] Timezone set correctly
- [ ] Date/time format configured
- [ ] Permalink structure: `/tools/%postname%/`
- [ ] Admin email: hello@thedesigntools.site
- [ ] Discourage search engine indexing: DISABLED (we want indexing)
- [ ] Default comment settings: DISABLED (no comments on tool posts)

---

## Custom Post Types & Taxonomies (Week 1-2)

- [ ] Custom post type "Tool" registered
  - [ ] Slug: `tool`
  - [ ] Labels: singular "Tool," plural "Tools"
  - [ ] Supports: Title, Editor, Thumbnail, Custom Fields
  - [ ] Show in REST: Enabled
- [ ] Tool Category taxonomy created
  - [ ] Hierarchical: Yes
  - [ ] Show in REST: Enabled
  - [ ] All category terms created (see TAXONOMY_GUIDE.md)
- [ ] Tool Tag taxonomy created
  - [ ] Hierarchical: No
  - [ ] All persona tags created
- [ ] Post & page default categories/tags set
- [ ] Admin appears correctly in WordPress menu

---

## ACF Configuration (Week 2)

- [ ] ACF Pro license activated
- [ ] Field groups created or imported:
  - [ ] Tool Metadata (vendor, price, platform, maturity, etc.)
  - [ ] Curation & Editorial (why we recommend, strengths, alternatives)
  - [ ] Monetization (affiliate links, discount codes, sponsorship info)
- [ ] All fields display correctly on tool edit screen
- [ ] Conditional logic working (e.g., "Trial Length" shows only if "Free Trial = True")
- [ ] Repeater fields functional (Strengths, Features, Integrations)
- [ ] Taxonomy fields showing persona & category options
- [ ] ACF exported to JSON and saved in version control

---

## Page & Template Building (Week 2-3)

### Homepage
- [ ] Elementor theme builder activated
- [ ] Homepage template created
- [ ] Design sections complete:
  - [ ] Hero section (tagline, CTA)
  - [ ] Five domain tabs with featured tools from each
  - [ ] Latest editorial content (3 featured articles)
  - [ ] Premium membership CTA (if Phase 2)
  - [ ] Newsletter signup form (Mailchimp integrated)
  - [ ] Testimonials from design professionals
  - [ ] Footer with links (About, Contact, etc.)
- [ ] Homepage displays correctly on desktop & mobile
- [ ] No broken images or styling issues
- [ ] CTA buttons linked and functional

### Single Tool Template
- [ ] Elementor single post template created (for "Tool" post type)
- [ ] Displays:
  - [ ] Tool title & logo/screenshot
  - [ ] Tool metadata (price, platform, subscription type)
  - [ ] Tool description (post content)
  - [ ] **Affiliate link / Discount code button** (prominent CTA)
  - [ ] Key features (from ACF repeater field)
  - [ ] Pros & cons (from ACF repeater field)
  - [ ] Alternatives section (linked related tools)
  - [ ] Related tools sidebar/footer
  - [ ] Sharing buttons (Pinterest, Twitter, LinkedIn)
- [ ] Looks good on mobile
- [ ] Affiliate button stands out (high conversion focus)

### Footer Template
- [ ] Footer navigation links
- [ ] Copyright & legal pages links
- [ ] Email signup or direct Mailchimp link
- [ ] Social media icons (Twitter, LinkedIn, Dribbble, Pinterest)

---

## Content & Data (Week 2-3)

- [ ] 120+ tools imported into database
  - [ ] From CSV (see content/tools-master.csv)
  - [ ] All ACF fields populated
  - [ ] Categories & tags assigned
  - [ ] Affiliate links & discount codes entered
  - [ ] Featured images/logos added
- [ ] Each tool has:
  - [ ] 300-500 word description
  - [ ] Why we recommend it (ACF field)
  - [ ] Strengths & drawbacks (repeater fields)
  - [ ] Category assignment
  - [ ] 2-5 persona tags
  - [ ] Affiliate link (if program exists)
  - [ ] Discount code (if available)
- [ ] No duplicate tools
- [ ] Tools across all 5 disciplines represented
- [ ] Pricing information accurate

---

## Editorial Content (Week 3)

- [ ] First editorial article written & published
  - [ ] Topic: Tool comparison or new tools roundup
  - [ ] 1,500+ words
  - [ ] Includes affiliate links
  - [ ] Featured image
  - [ ] Category assigned
- [ ] Next 4 weeks of editorial calendar scheduled:
  - [ ] Week 1: Top new tools
  - [ ] Week 2: Deep-dive comparison
  - [ ] Week 3: Guest interview (invite sent)
  - [ ] Week 4: Discount roundup
- [ ] Sample posts created for:
  - [ ] Tool comparison format
  - [ ] Interview format
  - [ ] Discount roundup format
- [ ] Draft posts reviewed for tone, accuracy, affiliate links

---

## Email Marketing (Week 3)

- [ ] Mailchimp account created
- [ ] Audience "The Design Tools" created
- [ ] Mailchimp plugin installed & connected to WordPress
- [ ] Email signup form created
- [ ] Form embedded on homepage
- [ ] Form embedded in sidebar / footer
- [ ] Welcome sequence configured (3-5 emails)
- [ ] Double opt-in enabled (compliance)
- [ ] Privacy policy mentions email collection

---

## Search Engine Optimization (Week 3)

- [ ] Yoast SEO configured
- [ ] XML sitemap generated and submitted to Google Search Console
- [ ] Company/organization schema added (Rich Snippets)
- [ ] Homepage meta title & description optimized
- [ ] Tool post template has SEO fields filled
- [ ] Internal linking strategy planned (tools link to related)
- [ ] Robots.txt properly configured (not blocking crawlers)
- [ ] Google Search Console setup complete
  - [ ] Property added (thedesigntools.site)
  - [ ] Sitemap submitted
  - [ ] Mobile-friendly test passed
- [ ] Bing Webmaster Tools setup (optional but recommended)
- [ ] Structure data (JSON-LD) validates without errors

---

## Performance & Optimization (Week 3)

- [ ] WP Rocket configured:
  - [ ] Cache enabled
  - [ ] CSS/JS minified
  - [ ] Images lazy-loaded
  - [ ] Database optimized
- [ ] Image optimization in place:
  - [ ] All images converted to WebP
  - [ ] Shortpixel or Imagify configured
  - [ ] Image sizes optimized (no oversized images)
- [ ] Cloudflare CDN configured (free tier minimum)
- [ ] Page speed tested:
  - [ ] Google PageSpeed Insights: 80+ score
  - [ ] GTmetrix: A/B grade
  - [ ] No critical Lighthouse issues
- [ ] Mobile responsiveness verified:
  - [ ] Homepage works on iPhone/iPad
  - [ ] Tool pages work on mobile
  - [ ] Forms readable on small screens
- [ ] No console errors (check browser DevTools)

---

## Security & Compliance (Week 3-4)

- [ ] SSL certificate valid (HTTPS on all pages)
- [ ] Wordfence Security configured:
  - [ ] Firewall enabled
  - [ ] Login protection enabled
  - [ ] 2FA enabled for admin accounts
- [ ] Backup strategy in place:
  - [ ] Daily automated backups configured
  - [ ] Off-site backup (not just on hosting)
  - [ ] Backup tested (verify restore works)
- [ ] Privacy Policy page created & linked in footer
- [ ] Cookie notice (if using analytics) — GDPR compliant
- [ ] Contact form or email collection compliant with CAN-SPAM
- [ ] Database prefix non-standard (not `wp_`)
- [ ] File editing disabled in wp-config.php
- [ ] Security headers configured (X-Frame-Options, etc.)

---

## Analytics & Tracking (Week 4)

- [ ] Google Analytics 4 installed
  - [ ] Tracking ID: UA-XXXXX-XX
  - [ ] Verified hitting Google Analytics dashboard
- [ ] Conversion goals set up:
  - [ ] Affiliate link clicks
  - [ ] Email signup
  - [ ] Tool page views
  - [ ] Newsletter clicks
- [ ] Hotjar installed (optional, for user behavior)
- [ ] No tracking conflicts (check for duplicate tags)
- [ ] Privacy policy mentions analytics

---

## Social Media & Promotion (Week 4)

- [ ] Twitter account created (@thedesigntools)
  - [ ] Profile complete with bio and link
  - [ ] Sharing buttons on site
- [ ] LinkedIn page created
- [ ] Pinterest board created (design tools)
- [ ] Dribbble profile link added (if applicable)
- [ ] Social meta tags added (Open Graph, Twitter Card)
  - [ ] Image, title, description for sharing
- [ ] First promotional posts drafted:
  - [ ] Twitter thread: "120 design tools, one directory"
  - [ ] LinkedIn post: "We analyzed 120 design tools..."
  - [ ] Email to cold list (personal network)

---

## Testing (Week 4)

### Functionality
- [ ] Create a test tool post — all fields work
- [ ] Edit tool post — changes save correctly
- [ ] Delete tool post — deletion works
- [ ] Filter by category — shows correct tools
- [ ] Filter by persona tag — shows correct tools
- [ ] Filter by multiple tags — AND/OR logic correct
- [ ] Search functionality works (if enabled)
- [ ] Related tools display correctly
- [ ] Affiliate links click-through correctly (test redirect)
- [ ] Email signup processes form
- [ ] Newsletter opens and renders correctly

### Browser & Device
- [ ] Desktop browsers: Chrome, Firefox, Safari, Edge
- [ ] Mobile browsers: Safari (iOS), Chrome (Android)
- [ ] Tablets: iPad (Safari), Android tablet (Chrome)
- [ ] Responsive design breakpoints all work
- [ ] No layout shifts or broken elements

### Forms
- [ ] Email signup form accepts email
- [ ] No validation errors with valid input
- [ ] Invalid emails rejected
- [ ] Confirmation email received (double opt-in)
- [ ] Contact form (if included) works

---

## Legal & Brand (Week 4)

- [ ] Privacy Policy page created
  - [ ] Covers data collection (email, analytics)
  - [ ] Covers affiliate disclosure
  - [ ] Includes unsubscribe link
- [ ] Terms of Service created (optional but recommended)
- [ ] Affiliate Disclosure page created
  - [ ] Clear statement that we earn commissions
  - [ ] FTC disclosure compliant
- [ ] About page created
  - [ ] Explains mission & curation philosophy
  - [ ] Links to team or contact info
- [ ] Copyright notice in footer: "© 2026 The Design Tools"
- [ ] Logo & branding consistent across site
- [ ] Favicon set (site icon appears in browser tab)

---

## Final Testing (Launch Day - 24 hours before)

- [ ] Full site tested end-to-end:
  - [ ] Click 10 random tools, verify each loads
  - [ ] Test affiliate links click through
  - [ ] Sign up for newsletter
  - [ ] Filter by each category
  - [ ] Read an editorial article
  - [ ] Share a tool on social media
- [ ] All links verified (no 404s):
  - [ ] Internal links
  - [ ] Affiliate links
  - [ ] Social media links
  - [ ] External resource links
- [ ] Mobile site thoroughly tested
- [ ] Performance metrics green:
  - [ ] PageSpeed: 80+ desktop, 70+ mobile
  - [ ] No critical Lighthouse issues
- [ ] SEO checklist passed:
  - [ ] Sitemap submitted to Google
  - [ ] Robots.txt allows crawling
  - [ ] Meta titles & descriptions filled
  - [ ] Schema markup validated
- [ ] Backup verified and restorable
- [ ] No warnings in WordPress admin

---

## Launch (Week 4)

- [ ] Schedule social posts for launch day
- [ ] Prepare launch email to initial list
- [ ] Brief key partners/affiliates on launch
- [ ] Final site review (CEO/stakeholder sign-off)
- [ ] Disable staging mode (make sure not in maintenance mode)
- [ ] Go live: `thedesigntools.site` publicly accessible
- [ ] Post social announcements
- [ ] Send launch email
- [ ] Monitor analytics for first day traffic
- [ ] Check error logs for issues
- [ ] Respond to early feedback / comments

---

## Post-Launch (Week 5+)

- [ ] First week monitoring:
  - [ ] Analytics dashboard active
  - [ ] Error logs checked daily
  - [ ] User feedback collected
  - [ ] Affiliate commission tracking verified
- [ ] Publish Week 2 editorial content on schedule
- [ ] Reach out to tool vendors for affiliate programs
- [ ] Begin outreach to design influencers
- [ ] Plan first guest interview
- [ ] A/B test email subject lines

---

## Sign-Off

- **Project Lead:** _________________ Date: _______
- **QA Tester:** _________________ Date: _______
- **Stakeholder Approval:** _________________ Date: _______

---

*Checklist completed — Ready for public launch!*
