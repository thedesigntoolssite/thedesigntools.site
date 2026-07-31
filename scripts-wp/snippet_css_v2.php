// The Design Tools — stylesheet v2: refined UX with grain texture, better hierarchy
// Inspired by toools.design but optimized for directory & affiliate conversion

add_action( 'wp_head', function () { ?>
<style id="tdt-design-system-v2">
:root{
  --ink:#171717;
  --ink-2:#3F3F42;
  --sub:#71717A;
  --faint:#A1A1AA;
  --paper:#FFFFFF;
  --canvas:#F7F7F7;
  --line:#E6E6E6;
  --line-2:#EFEFEF;
  --accent:#2454FF;
  --free:#0B8A57;
  --free-bg:#E7F6EF;
  --deal:#B4530A;
  --deal-bg:#FDF0E3;
  --sponsored:#7C3AED;
  --sponsored-bg:#F3E8FF;
  --r-sm:8px; --r:12px; --r-lg:16px; --r-xl:22px;
  --shadow:0 1px 2px rgba(23,23,23,.04), 0 8px 24px rgba(23,23,23,.06);
  --shadow-lg:0 2px 4px rgba(23,23,23,.04), 0 16px 40px rgba(23,23,23,.10);
  --max:1280px;
}

body{ background:var(--canvas); color:var(--ink);
  font-family:"DMSans",-apple-system,BlinkMacSystemFont,"Segoe UI",Inter,sans-serif;
  -webkit-font-smoothing:antialiased;
  position:relative;
}
body::before{
  content:""; position:fixed; inset:0; pointer-events:none; z-index:9999;
  opacity:.035; mix-blend-mode:multiply;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='180' height='180'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
}
body a{ text-decoration:none; }
.wp-site-blocks > *{ margin-block-start:0; }

/* ---------- layout shell ----------
   The gutter is a variable so the header, hero, sections, archives and
   Elementor containers all line up on the same vertical edges. Change it
   here and everything moves together. */
:root{ --gutter:32px; --rhythm:72px; }

.tdt-section{
  max-width:var(--max); margin:0 auto;
  padding:var(--rhythm) var(--gutter) 0;
}
.tdt-section:last-child{ padding-bottom:var(--rhythm); }

/* Elementor ships its own kit (Roboto + a blue palette) which would repaint
   any native Heading/Text widget you drag in. Remapping Elementor's own
   global custom properties to our tokens means anything added in the editor
   inherits the design system automatically — no per-widget styling needed.
   body[class] (0,1,1) outbids Elementor's .elementor-kit-N (0,1,0). */
body[class]{
  --e-global-color-primary:var(--ink);
  --e-global-color-secondary:var(--ink-2);
  --e-global-color-text:var(--ink-2);
  --e-global-color-accent:var(--accent);
  --e-global-typography-primary-font-family:"DMSans";
  --e-global-typography-secondary-font-family:"DMSans";
  --e-global-typography-text-font-family:"DMSans";
  --e-global-typography-accent-font-family:"DMSans";
}
.elementor-widget-heading .elementor-heading-title,
.elementor-widget-text-editor,
.elementor-widget-button .elementor-button{ font-family:inherit; }
.elementor-widget-heading .elementor-heading-title{
  color:var(--ink); letter-spacing:-.025em; }

/* Elementor pages: match the same gutter and max width so an Elementor-built
   page sits on the identical grid as the archive templates. */
.elementor-section.elementor-section-boxed > .elementor-container,
.e-con.e-parent > .e-con-inner,
.e-con{ max-width:var(--max)!important; }
.e-con.e-parent{ padding-left:var(--gutter); padding-right:var(--gutter); }
.elementor-widget{ width:100%; }
/* Our widgets are full-bleed blocks; kill Elementor's default bottom margin
   so section rhythm is controlled in one place. */
.elementor-widget-tdt_tool_grid,
.elementor-widget-tdt_curated,
.elementor-widget-tdt_deals,
.elementor-widget-tdt_discipline_picker,
.elementor-widget-tdt_section_heading,
.elementor-widget-tdt_stats,
.elementor-widget-tdt_browse,
.elementor-widget-tdt_hero,
.elementor-widget-tdt_persona_grid{ margin-bottom:0; }

/* Vertical rhythm on Elementor pages. A section heading always opens a new
   block, so it carries the gap — keeping spacing in one place rather than
   spread across each container's padding settings. */
.elementor-widget-tdt_section_heading{ margin-top:var(--rhythm); }
.elementor-widget-tdt_newsletter{ margin-top:var(--rhythm); margin-bottom:var(--rhythm); }
.elementor-widget-tdt_stats{ margin-top:4px; }
/* The gutter already comes from the container; don't double it. */
.e-con .tdt-hero,
.e-con .tdt-browse{ padding-left:0; padding-right:0; }

/* ---------- sticky nav with refined spacing ---------- */
/* backdrop-filter deliberately lives on .tdt-header-inner, not .site-header:
   filter/backdrop-filter on an ancestor creates a new containing block for
   position:fixed descendants, which would break the fixed-position mobile
   nav panel (it would anchor to the header's own box instead of the
   viewport). Keeping it one level down avoids that entirely. */
.site-header{ background:rgba(247,247,247,.92);
  border-bottom:1px solid var(--line); position:sticky; top:0; z-index:200; }
.tdt-header-inner{ max-width:var(--max); margin:0 auto; padding:14px var(--gutter);
  display:flex; align-items:center; justify-content:space-between; gap:20px;
  backdrop-filter:saturate(180%) blur(12px); -webkit-backdrop-filter:saturate(180%) blur(12px); }
.tdt-logo{ font-weight:750; font-size:16px; letter-spacing:-.03em; color:var(--ink)!important; white-space:nowrap; }
.tdt-logo b{ color:var(--accent); font-weight:750; }
.tdt-nav{ display:flex; gap:2px; align-items:center; flex-wrap:wrap; }
.tdt-nav a{ font-size:13px; font-weight:550; color:var(--ink-2)!important;
  padding:8px 13px; border-radius:var(--r-sm); transition:all .15s; }
.tdt-nav a:hover{ background:rgba(23,23,23,.05); color:var(--ink)!important; }
.tdt-nav a.tdt-cta{ background:var(--ink); color:#fff!important; padding:9px 18px; border-radius:999px; font-weight:600; }
.tdt-nav a.tdt-cta:hover{ background:var(--accent); }

/* ---------- hero: clear value prop ---------- */
.tdt-hero{ max-width:var(--max); margin:0 auto; padding:72px var(--gutter) 4px; text-align:center; }
.tdt-hero h1{ font-size:clamp(36px,6vw,58px); font-weight:750; letter-spacing:-.04em;
  line-height:1.05; margin:0 0 16px; color:var(--ink); }
.tdt-hero__lede{ font-size:16px; line-height:1.62; color:var(--sub); max-width:580px; margin:0 auto; }

/* ---------- stats: proof of scale ---------- */
.tdt-stats{ display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:40px;
  justify-content:center; margin:40px auto 0; max-width:660px;
  padding:0 var(--gutter); }
.tdt-stat{ text-align:center; }
.tdt-stat b{ display:block; font-size:28px; font-weight:700; letter-spacing:-.02em; color:var(--accent); }
.tdt-stat span{ font-size:11px; color:var(--sub); text-transform:uppercase; letter-spacing:.08em; font-weight:600; margin-top:4px; }

/* ---------- section head: hierarchy + CTA ---------- */
.tdt-section-head{ display:flex; justify-content:space-between; align-items:flex-start;
  gap:16px; flex-wrap:wrap; margin-bottom:24px; }
.tdt-section-head h2{ font-size:22px; font-weight:700; letter-spacing:-.025em; margin:0 0 6px; }
.tdt-section-head p{ color:var(--sub); font-size:13.5px; margin:0; max-width:60ch; line-height:1.5; }
.tdt-section-note{ color:var(--sub); font-size:13px; margin:0 0 12px; font-style:italic; }
.tdt-see-all{ font-size:12px; font-weight:650; color:var(--accent)!important; white-space:nowrap;
  padding:8px 14px; border:1px solid var(--line); border-radius:999px; background:var(--paper);
  transition:all .15s; }
.tdt-see-all:hover{ border-color:var(--accent); background:rgba(36,84,255,.02); }

/* ---------- grid: responsive, breathing ---------- */
.tdt-grid{ display:grid; grid-template-columns:repeat(auto-fill,minmax(248px,1fr)); gap:16px; }
.tdt-grid.tdt-deal-grid{ grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:16px; }

/* ---------- card: clear hierarchy, sponsored state ---------- */
.tdt-card{ background:var(--paper); border:1px solid var(--line); border-radius:var(--r-lg);
  transition:border-color .18s, box-shadow .18s, transform .18s; overflow:hidden; }
.tdt-card:hover{ border-color:#D4D4D8; box-shadow:var(--shadow); transform:translateY(-2px); }
.tdt-card.tdt-card--sponsored{ border:1.5px solid var(--sponsored); background:linear-gradient(135deg, #fff 0%, rgba(243,232,255,.3) 100%); }
.tdt-card.tdt-card--placeholder{ border:1px dashed var(--line); background:rgba(247,247,247,.5); }
.tdt-card.tdt-card--placeholder:hover{ border-color:var(--line); transform:none; box-shadow:none; }
.tdt-card__link{ display:flex; flex-direction:column; height:100%; padding:16px; color:inherit!important; }
.tdt-card__top{ display:flex; align-items:flex-start; justify-content:space-between; gap:10px; margin-bottom:12px; }
.tdt-card__logo{ width:44px; height:44px; border-radius:var(--r); background:var(--canvas);
  border:1px solid var(--line-2); display:grid; place-items:center; flex:0 0 auto; overflow:hidden; }
.tdt-card__logo--dash{ font-size:22px; font-weight:300; color:var(--faint); }
.tdt-card__logo img{ width:26px; height:26px; object-fit:contain; display:block; }
.tdt-card__initial{ font-weight:700; font-size:17px; color:var(--sub); }
.tdt-card__tags{ display:flex; gap:5px; flex-wrap:wrap; justify-content:flex-end; }
.tdt-card__title{ font-size:15px!important; font-weight:650!important; letter-spacing:-.015em;
  margin:0 0 5px!important; color:var(--ink)!important; line-height:1.3; }
.tdt-card__desc{ font-size:13px; line-height:1.5; color:var(--sub); margin:0 0 auto; flex:1 1 auto; }
.tdt-card__foot{ display:flex; align-items:center; justify-content:space-between;
  padding-top:10px; margin-top:10px; border-top:1px solid var(--line-2); }
.tdt-card__price{ font-size:11.5px; font-weight:600; color:var(--faint); }
.tdt-card__arrow{ font-size:13px; color:var(--faint); transition:transform .18s,color .18s; }
.tdt-card:hover .tdt-card__arrow{ transform:translateX(3px); color:var(--accent); }

/* ---------- tags: priced, typed ---------- */
.tdt-tag{ display:inline-block; font-size:9.5px; font-weight:700; letter-spacing:.06em;
  text-transform:uppercase; padding:4px 8px; border-radius:6px; white-space:nowrap; }
.tdt-tag--free{ background:var(--free-bg); color:var(--free); }
.tdt-tag--freemium{ background:#EFF3FF; color:var(--accent); }
.tdt-tag--paid,.tdt-tag--onetime{ background:#F1F1F3; color:var(--sub); }
.tdt-tag--deal{ background:var(--deal-bg); color:var(--deal); font-weight:750; }
.tdt-tag--sponsored{ background:var(--sponsored-bg); color:var(--sponsored); font-weight:750; }
.tdt-tag--tax{ background:#F1F1F3; color:var(--ink-2)!important; text-transform:none;
  letter-spacing:0; font-weight:600; font-size:11.5px; padding:6px 10px; }
.tdt-tag--tax:hover{ background:var(--ink); color:#fff!important; }

/* ---------- deal card: image-forward, trust-building ---------- */
.tdt-deal-card{ display:flex; flex-direction:column; background:var(--paper); border:1px solid var(--line);
  border-radius:var(--r-lg); overflow:hidden; transition:all .18s; text-decoration:none!important; color:inherit!important; }
.tdt-deal-card:hover{ border-color:#D4D4D8; box-shadow:var(--shadow); transform:translateY(-2px); }
.tdt-deal-card.tdt-deal-card--placeholder{ border:1px dashed var(--line); background:rgba(247,247,247,.5); }
.tdt-deal-card.tdt-deal-card--placeholder:hover{ transform:none; box-shadow:none; }
.tdt-deal-card__banner{ height:120px; background:linear-gradient(135deg, var(--canvas) 0%, #f0f0f2 100%);
  display:grid; place-items:center; overflow:hidden; position:relative; }
.tdt-deal-card__banner--dash{ font-size:48px; font-weight:300; color:var(--faint); }
.tdt-deal-card__banner img{ width:100%; height:100%; object-fit:cover; }
.tdt-deal-card__body{ padding:16px; flex:1 1 auto; display:flex; flex-direction:column; }
.tdt-deal-card__body h3{ font-size:14px; font-weight:650; margin:0 0 6px; line-height:1.3; }
.tdt-deal-card__body p{ font-size:12.5px; color:var(--sub); margin:0 0 auto; line-height:1.4; }
.tdt-code-chip{ display:inline-block; background:var(--deal-bg); color:var(--deal); font-size:11px;
  font-weight:700; padding:6px 10px; border-radius:6px; margin-top:10px; letter-spacing:.04em; }
.tdt-code-chip--link{ background:var(--accent); color:#fff; }
.tdt-code-chip--soon{ background:#F1F1F3; color:var(--faint); }

/* ---------- browse: discoverable filters ---------- */
.tdt-browse{ max-width:var(--max); margin:0 auto; padding:32px var(--gutter) var(--rhythm); }
.tdt-browse__bar{ position:sticky; top:68px; z-index:50; background:var(--canvas);
  padding:14px 0 12px; margin-bottom:6px; }
.tdt-search{ width:100%; padding:12px 16px; font-size:14px; font-family:inherit;
  border:1px solid var(--line); border-radius:999px; background:var(--paper);
  color:var(--ink); outline:none; transition:all .15s; }
.tdt-search:focus{ border-color:var(--accent); box-shadow:0 0 0 3px rgba(36,84,255,.08); }
.tdt-search::placeholder{ color:var(--faint); }
.tdt-filters{ display:flex; gap:7px; flex-wrap:wrap; margin-top:10px; }
.tdt-chip{ font:inherit; font-size:12.5px; font-weight:550; padding:7px 13px; border-radius:999px;
  border:1px solid var(--line); background:var(--paper); color:var(--ink-2); cursor:pointer;
  transition:all .15s; }
.tdt-chip:hover{ border-color:var(--ink); }
.tdt-chip.is-active{ background:var(--ink); border-color:var(--ink); color:#fff; font-weight:600; }
.tdt-count{ font-size:12px; color:var(--faint); margin:0 0 12px; font-weight:550; }
.tdt-empty{ text-align:center; color:var(--sub); padding:48px 24px; font-size:14px; }

/* ---------- single tool: refined, focused ---------- */
.tdt-tool{ max-width:820px; margin:0 auto; padding:0 var(--gutter) var(--rhythm); }
.tdt-tool__hero{ display:flex; align-items:flex-start; gap:18px; flex-wrap:wrap;
  padding:36px 0 28px; border-bottom:1px solid var(--line); margin-bottom:28px; }
.tdt-tool__logo{ width:64px; height:64px; border-radius:16px; background:var(--paper);
  border:1px solid var(--line); display:grid; place-items:center; flex:0 0 auto; }
.tdt-tool__logo img{ width:40px; height:40px; object-fit:contain; }
.tdt-tool__heading{ flex:1 1 240px; }
.tdt-tool__title{ font-size:32px!important; font-weight:750!important; letter-spacing:-.03em;
  margin:0 0 8px!important; line-height:1.1; }
.tdt-tool__meta{ display:flex; gap:6px; flex-wrap:wrap; align-items:center; }
.tdt-btn{ display:inline-block; background:var(--ink); color:#fff!important; font-weight:600;
  font-size:13px; padding:11px 22px; border-radius:999px; transition:all .15s; cursor:pointer; border:none; }
.tdt-btn:hover{ background:var(--accent); transform:translateY(-1px); }
.tdt-btn--lg{ font-size:14px; padding:13px 28px; }
.tdt-deal{ display:flex; align-items:center; gap:12px; background:var(--deal-bg);
  border:1px solid #F2DCC2; border-radius:var(--r); padding:14px 18px; margin-bottom:24px; }
.tdt-deal strong{ font-size:10px; text-transform:uppercase; letter-spacing:.08em; color:var(--deal); }
.tdt-deal span{ font-size:13.5px; color:var(--ink); font-weight:550; }
.tdt-tool__lede{ font-size:16px; line-height:1.65; color:var(--ink-2); margin:0 0 28px; }
.tdt-tool__facts{ display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:1px;
  background:var(--line); border:1px solid var(--line); border-radius:var(--r);
  overflow:hidden; margin-bottom:36px; }
.tdt-tool__facts > div{ background:var(--paper); padding:14px 16px; }
.tdt-tool__facts span{ display:block; font-size:10px; text-transform:uppercase;
  letter-spacing:.07em; color:var(--faint); font-weight:650; margin-bottom:5px; }
.tdt-tool__facts b{ font-size:13.5px; font-weight:600; color:var(--ink); }
.tdt-tool h2{ font-size:20px!important; font-weight:700!important; letter-spacing:-.02em;
  margin:36px 0 12px!important; }
.tdt-tool p{ font-size:15px; line-height:1.68; color:var(--ink-2); }
.tdt-pros-cons{ display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
  gap:14px; margin:28px 0; }
.tdt-pros,.tdt-cons{ background:var(--paper); border:1px solid var(--line);
  border-radius:var(--r); padding:20px; }
.tdt-pros h3,.tdt-cons h3{ font-size:11px!important; text-transform:uppercase; letter-spacing:.07em;
  margin:0 0 12px!important; font-weight:700!important; }
.tdt-pros h3{ color:var(--free); }
.tdt-cons h3{ color:var(--deal); }
.tdt-pros ul,.tdt-cons ul{ margin:0; padding-left:18px; }
.tdt-pros li,.tdt-cons li{ font-size:13.5px; line-height:1.55; color:var(--ink-2); margin-bottom:7px; }
.tdt-related-title{ margin-top:48px!important; padding-top:28px; border-top:1px solid var(--line); }
.tdt-tool__cta{ text-align:center; margin-top:40px; }

/* ---------- newsletter: trust + simplicity ---------- */
.tdt-newsletter{ background:var(--paper); border:1px solid var(--line); border-radius:var(--r-lg);
  padding:32px 24px; text-align:center; max-width:500px; margin:48px auto; }
.tdt-newsletter h2{ font-size:22px; font-weight:700; letter-spacing:-.025em; margin:0 0 12px; }
.tdt-newsletter p{ color:var(--sub); font-size:14px; line-height:1.6; margin:0 0 20px; }
.tdt-newsletter__form{ display:flex; gap:8px; }
.tdt-newsletter__form input{ flex:1 1 auto; padding:10px 14px; font-size:13px; border:1px solid var(--line);
  border-radius:var(--r); background:var(--canvas); color:var(--ink); outline:none; transition:border .15s; }
.tdt-newsletter__form input:focus{ border-color:var(--accent); }
.tdt-newsletter__form button{ padding:10px 20px; background:var(--accent); color:#fff; border:none;
  border-radius:var(--r); font-weight:600; font-size:13px; cursor:pointer; transition:background .15s; }
.tdt-newsletter__form button:hover{ background:#1843CC; }
.tdt-hp{ position:absolute; left:-9999px; opacity:0; pointer-events:none; }
.tdt-newsletter__msg{ font-size:12px; color:var(--faint); margin-top:10px; min-height:16px; }

/* ---------- footer: scannable, trustful ---------- */
.site-footer{ background:var(--ink)!important; }
.tdt-footer-inner{ max-width:var(--max); margin:0 auto; padding:72px var(--gutter) 32px;
  display:grid; grid-template-columns:1.5fr 1fr 1fr 1fr; gap:36px; }
.tdt-footer-logo{ font-weight:750; font-size:15px; color:#fff; margin-bottom:10px; letter-spacing:-.02em; }
.tdt-footer-col p{ color:#8A8A93; font-size:12.5px; line-height:1.65; margin:0; }
.tdt-footer-col h3{ font-size:10px; text-transform:uppercase; letter-spacing:.08em;
  color:#71717A; font-weight:700; margin:0 0 13px; }
.tdt-footer-col a{ display:block; color:#D4D4D8!important; font-size:13px; margin-bottom:9px; transition:color .15s; }
.tdt-footer-col a:hover{ color:#fff!important; }
.tdt-footer-bottom{ border-top:1px solid #27272A; padding:22px var(--gutter) 0; text-align:center;
  color:#71717A; font-size:12px; }

/* ---------- long-form pages (About, Deals) ---------- */
.tdt-prose{ max-width:760px; margin:0 auto; padding-top:8px; }
.tdt-prose h2{ font-size:22px; font-weight:700; letter-spacing:-.025em; margin:38px 0 12px; }
.tdt-prose h3{ font-size:17px; font-weight:650; margin:28px 0 10px; }
.tdt-prose p{ font-size:15.5px; line-height:1.72; color:var(--ink-2); margin:0 0 16px; }
.tdt-prose ul,.tdt-prose ol{ margin:0 0 20px; padding-left:22px; }
.tdt-prose li{ font-size:15px; line-height:1.7; color:var(--ink-2); margin-bottom:8px; }
.tdt-prose a{ color:var(--accent); text-decoration:underline; text-underline-offset:2px; }
.tdt-prose > *:first-child{ margin-top:0; }

/* ---------- archive: clear hierarchy ---------- */
.tdt-archive-head{ max-width:var(--max); margin:0 auto; padding:64px var(--gutter) 0; }
.tdt-archive-head h1{ font-size:36px!important; font-weight:750!important; letter-spacing:-.03em; margin:0 0 10px!important; }
.tdt-archive-head p{ color:var(--sub); font-size:15px; max-width:60ch; margin:0 0 20px; }

/* ---------- responsive: shrink the shared gutter, not each rule ---------- */
@media(max-width:1100px){
  :root{ --gutter:28px; --rhythm:64px; }
  .tdt-footer-inner{ grid-template-columns:1fr 1fr; }
}
@media(max-width:768px){
  :root{ --gutter:20px; --rhythm:52px; }
  .tdt-hero{ padding:56px var(--gutter) 4px; }
  .tdt-hero h1{ font-size:clamp(28px,5vw,42px); }
  .tdt-stats{ grid-template-columns:1fr 1fr; gap:28px; }
  .tdt-grid{ grid-template-columns:repeat(auto-fill,minmax(158px,1fr)); gap:12px; }
  .tdt-grid.tdt-deal-grid{ grid-template-columns:1fr; }
}
@media(max-width:640px){
  :root{ --gutter:16px; --rhythm:44px; }
  .tdt-header-inner{ gap:10px; }
  .tdt-section-head{ flex-direction:column; }
  .tdt-section-head h2{ font-size:19px; }
  .tdt-tool__title{ font-size:26px!important; }
  .tdt-footer-inner{ grid-template-columns:1fr; gap:24px; }
  .tdt-newsletter__form{ flex-direction:column; }
  .tdt-newsletter__form input,.tdt-newsletter__form button{ width:100%; }
}

/* ---------- discipline picker: get to what matters fast ---------- */
.tdt-disc-grid{ display:grid; grid-template-columns:repeat(auto-fit,minmax(210px,1fr)); gap:12px; margin:0; }
.tdt-disc-card{ display:flex; flex-direction:column; align-items:center; justify-content:center; gap:10px;
  padding:24px 12px; background:var(--paper); border:1px solid var(--line); border-radius:var(--r-lg);
  text-decoration:none!important; color:inherit!important; transition:all .18s; text-align:center; }
.tdt-disc-card:hover{ border-color:var(--accent); box-shadow:var(--shadow); transform:translateY(-2px); }
.tdt-disc-card__mono{ display:flex; align-items:center; justify-content:center; width:56px; height:56px;
  border-radius:12px; background:linear-gradient(135deg, var(--accent) 0%, #5B7FFF 100%);
  color:#fff; font-weight:700; font-size:20px; }
.tdt-disc-card__name{ font-weight:600; font-size:13px; line-height:1.3; }
.tdt-disc-card__count{ font-size:11px; color:var(--faint); }

/* ---------- mobile hamburger nav ---------- */
.tdt-hamburger{ display:none; flex-direction:column; gap:5px; background:none; border:none;
  cursor:pointer; padding:4px; z-index:201; position:relative; }
.tdt-hamburger span{ width:20px; height:2px; background:var(--ink); border-radius:1px; transition:all .3s; }
.tdt-hamburger.is-open span:nth-child(1){ transform:rotate(45deg) translate(8px,8px); }
.tdt-hamburger.is-open span:nth-child(2){ opacity:0; }
.tdt-hamburger.is-open span:nth-child(3){ transform:rotate(-45deg) translate(7px,-7px); }
.tdt-mobile-nav{ position:fixed; top:60px; left:0; right:0; bottom:0; background:var(--canvas);
  transform:translateX(-100%); transition:transform .3s; z-index:199; padding:20px; overflow-y:auto;
  display:none; }
.tdt-mobile-nav.is-open{ transform:translateX(0); display:block; }
.tdt-mobile-nav a{ display:block; padding:12px 16px; color:var(--ink)!important;
  border-bottom:1px solid var(--line); font-weight:500; }
.tdt-mobile-nav a:hover{ background:rgba(23,23,23,.05); }

@media(max-width:768px){
  .tdt-hamburger{ display:flex; }
  .tdt-nav{ display:none; }
  .tdt-disc-grid{ grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:10px; }
}

/* ---------- override Elementor spacing ---------- */
.elementor-widget-spacer{ margin-bottom:0!important; }
.elementor-widget-text-editor h1,.elementor-widget-text-editor h2,.elementor-widget-text-editor h3{
  margin-block-start:0!important; }
</style>
<?php } , 99 );

// Filter script for [tools_browse]
add_action( 'wp_footer', function () { ?>
<script id="tdt-filter-v2">
(function(){
  const grid=document.getElementById('tdt-browse-grid');
  if(!grid)return;
  const search=document.getElementById('tdt-search'),chips=Array.from(document.querySelectorAll('#tdt-filters .tdt-chip')),
    countEl=document.getElementById('tdt-count'),emptyEl=document.getElementById('tdt-empty'),
    cards=Array.from(grid.querySelectorAll('.tdt-card'));
  let filter='all',type=null;
  function apply(){
    const q=(search&&search.value||'').trim().toLowerCase();
    let shown=0;
    cards.forEach(c=>{
      const okFilter=filter==='all'||(type==='model'?c.dataset.model===filter:c.dataset.discipline===filter),
        okSearch=!q||c.dataset.name.indexOf(q)>-1||c.textContent.toLowerCase().indexOf(q)>-1,
        show=okFilter&&okSearch;
      c.style.display=show?'':'none';
      if(show)shown++;
    });
    countEl.textContent=shown+(shown===1?' tool':' tools');
    emptyEl.hidden=shown!==0;
  }
  chips.forEach(chip=>chip.addEventListener('click',()=>{
    chips.forEach(c=>c.classList.remove('is-active'));chip.classList.add('is-active');
    filter=chip.dataset.filter;type=chip.dataset.type||null;apply();
  }));
  if(search)search.addEventListener('input',apply);
  apply();
})();
</script>

<script id="tdt-newsletter">
document.getElementById('tdt-newsletter-form')?.addEventListener('submit',async e=>{
  e.preventDefault();
  const form=e.target,email=form.email.value,msg=document.getElementById('tdt-newsletter-msg');
  form.email.disabled=true;form.querySelector('button').disabled=true;
  const r=await fetch('/wp-json/tdt/v1/subscribe',{method:'POST',body:JSON.stringify({email,hp:form.hp.value}),headers:{'Content-Type':'application/json'}});
  const d=await r.json();
  form.email.disabled=false;form.querySelector('button').disabled=false;
  if(r.ok){
    msg.textContent=d.already?'Already subscribed! 🎉':'Welcome! Check your inbox 📬';
    form.reset();
  }else msg.textContent='Hmm, something went wrong. Try again?';
});
</script>
<?php }, 99 );

// Mobile nav toggle
add_action( 'wp_footer', function () { ?>
<script id="tdt-mobile-nav">
document.addEventListener('DOMContentLoaded', function(){
  const toggle = document.querySelector('.tdt-hamburger');
  const nav = document.querySelector('.tdt-mobile-nav');
  if(toggle && nav){
    toggle.addEventListener('click', ()=>{
      toggle.classList.toggle('is-open');
      nav.classList.toggle('is-open');
    });
    nav.querySelectorAll('a').forEach(a=>a.addEventListener('click', ()=>{
      toggle.classList.remove('is-open');
      nav.classList.remove('is-open');
    }));
  }
});
</script>
<?php }, 99 );
