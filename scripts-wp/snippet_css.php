// The Design Tools — stylesheet + filter script.
// All visual styling for the site lives in this snippet. Edit freely.

add_action( 'wp_head', function () { ?>
<style id="tdt-design-system">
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
  --r-sm:8px; --r:12px; --r-lg:16px; --r-xl:22px;
  --shadow:0 1px 2px rgba(23,23,23,.04), 0 8px 24px rgba(23,23,23,.06);
  --shadow-lg:0 2px 4px rgba(23,23,23,.04), 0 16px 40px rgba(23,23,23,.10);
  --max:1200px;
}

/* ---------- base ---------- */
body.tdt, body{ background:var(--canvas); color:var(--ink);
  font-family:"DMSans",-apple-system,BlinkMacSystemFont,"Segoe UI",Inter,sans-serif;
  -webkit-font-smoothing:antialiased; }
body a{ text-decoration:none; }
.wp-site-blocks > *{ margin-block-start:0; }

/* ---------- header ---------- */
.site-header{ background:rgba(247,247,247,.85); backdrop-filter:saturate(180%) blur(12px);
  -webkit-backdrop-filter:saturate(180%) blur(12px);
  border-bottom:1px solid var(--line); position:sticky; top:0; z-index:200; }
.tdt-header-inner{ max-width:var(--max); margin:0 auto; padding:14px 24px;
  display:flex; align-items:center; justify-content:space-between; gap:24px; }
.tdt-logo{ font-weight:750; font-size:17px; letter-spacing:-.03em; color:var(--ink)!important; white-space:nowrap; }
.tdt-logo b{ color:var(--accent); font-weight:750; }
.tdt-nav{ display:flex; gap:4px; align-items:center; flex-wrap:wrap; }
.tdt-nav a{ font-size:14px; font-weight:500; color:var(--ink-2)!important;
  padding:8px 12px; border-radius:var(--r-sm); transition:background .15s,color .15s; }
.tdt-nav a:hover{ background:rgba(23,23,23,.05); color:var(--ink)!important; }
.tdt-nav a.tdt-cta{ background:var(--ink); color:#fff!important; padding:9px 17px; border-radius:999px; font-weight:600; }
.tdt-nav a.tdt-cta:hover{ background:var(--accent); }

/* ---------- shell ---------- */
.tdt-wrap{ max-width:var(--max); margin:0 auto; padding:0 24px; }
.tdt-section{ max-width:var(--max); margin:0 auto; padding:56px 24px 0; }

/* ---------- hero ---------- */
.tdt-hero{ max-width:var(--max); margin:0 auto; padding:72px 24px 8px; text-align:center; }
.tdt-hero h1{ font-size:clamp(38px,5.5vw,60px); font-weight:750; letter-spacing:-.04em;
  line-height:1.04; margin:0 0 20px; color:var(--ink); }
.tdt-hero__lede{ font-size:18px; line-height:1.55; color:var(--sub); max-width:600px; margin:0 auto; }
.tdt-stats{ display:flex; gap:48px; justify-content:center; flex-wrap:wrap; margin:40px 0 0; }
.tdt-stat b{ display:block; font-size:26px; font-weight:700; letter-spacing:-.02em; }
.tdt-stat span{ font-size:12px; color:var(--sub); text-transform:uppercase; letter-spacing:.07em; font-weight:600; }

/* ---------- section head ---------- */
.tdt-section-head{ display:flex; justify-content:space-between; align-items:flex-end;
  gap:16px; flex-wrap:wrap; margin-bottom:22px; }
.tdt-section-head h2{ font-size:23px; font-weight:700; letter-spacing:-.025em; margin:0 0 5px; }
.tdt-section-head p{ color:var(--sub); font-size:14px; margin:0; max-width:60ch; }
.tdt-see-all{ font-size:13px; font-weight:600; color:var(--ink)!important; white-space:nowrap;
  padding:8px 14px; border:1px solid var(--line); border-radius:999px; background:var(--paper);
  transition:all .15s; }
.tdt-see-all:hover{ border-color:var(--ink); transform:translateX(2px); }

/* ---------- grid + cards ---------- */
.tdt-grid{ display:grid; grid-template-columns:repeat(auto-fill,minmax(248px,1fr)); gap:14px; }
.tdt-card{ background:var(--paper); border:1px solid var(--line); border-radius:var(--r-lg);
  transition:border-color .18s, box-shadow .18s, transform .18s; overflow:hidden; }
.tdt-card:hover{ border-color:#D4D4D8; box-shadow:var(--shadow); transform:translateY(-2px); }
.tdt-card__link{ display:flex; flex-direction:column; height:100%; padding:18px; color:inherit!important; }
.tdt-card__top{ display:flex; align-items:flex-start; justify-content:space-between; gap:10px; margin-bottom:14px; }
.tdt-card__logo{ width:44px; height:44px; border-radius:11px; background:var(--canvas);
  border:1px solid var(--line-2); display:grid; place-items:center; flex:0 0 auto; overflow:hidden; }
.tdt-card__logo img{ width:26px; height:26px; object-fit:contain; display:block; }
.tdt-card__initial{ font-weight:700; font-size:17px; color:var(--sub); }
.tdt-card__tags{ display:flex; gap:5px; flex-wrap:wrap; justify-content:flex-end; }
.tdt-card__title{ font-size:15.5px!important; font-weight:650!important; letter-spacing:-.015em;
  margin:0 0 6px!important; color:var(--ink)!important; line-height:1.3; }
.tdt-card__desc{ font-size:13px; line-height:1.5; color:var(--sub); margin:0 0 16px; flex:1 1 auto; }
.tdt-card__foot{ display:flex; align-items:center; justify-content:space-between;
  padding-top:12px; border-top:1px solid var(--line-2); }
.tdt-card__price{ font-size:12px; font-weight:600; color:var(--faint); }
.tdt-card__arrow{ font-size:14px; color:var(--faint); transition:transform .18s,color .18s; }
.tdt-card:hover .tdt-card__arrow{ transform:translateX(3px); color:var(--accent); }

/* ---------- tags ---------- */
.tdt-tag{ display:inline-block; font-size:10.5px; font-weight:700; letter-spacing:.045em;
  text-transform:uppercase; padding:4px 8px; border-radius:6px; white-space:nowrap; }
.tdt-tag--free{ background:var(--free-bg); color:var(--free); }
.tdt-tag--freemium{ background:#EFF3FF; color:var(--accent); }
.tdt-tag--paid,.tdt-tag--onetime{ background:#F1F1F3; color:var(--sub); }
.tdt-tag--deal{ background:var(--deal-bg); color:var(--deal); }
.tdt-tag--tax{ background:#F1F1F3; color:var(--ink-2)!important; text-transform:none;
  letter-spacing:0; font-weight:600; font-size:11.5px; }
.tdt-tag--tax:hover{ background:var(--ink); color:#fff!important; }

/* ---------- browse / filters ---------- */
.tdt-browse{ max-width:var(--max); margin:0 auto; padding:24px 24px 0; }
.tdt-browse__bar{ position:sticky; top:64px; z-index:50; background:var(--canvas);
  padding:14px 0 12px; margin-bottom:6px; }
.tdt-search{ width:100%; padding:13px 18px; font-size:15px; font-family:inherit;
  border:1px solid var(--line); border-radius:999px; background:var(--paper);
  color:var(--ink); outline:none; transition:border-color .15s, box-shadow .15s; }
.tdt-search:focus{ border-color:var(--ink); box-shadow:0 0 0 3px rgba(23,23,23,.06); }
.tdt-search::placeholder{ color:var(--faint); }
.tdt-filters{ display:flex; gap:7px; flex-wrap:wrap; margin-top:12px; }
.tdt-chip{ font:inherit; font-size:13px; font-weight:550; padding:7px 14px; border-radius:999px;
  border:1px solid var(--line); background:var(--paper); color:var(--ink-2); cursor:pointer;
  transition:all .15s; }
.tdt-chip:hover{ border-color:var(--ink); }
.tdt-chip.is-active{ background:var(--ink); border-color:var(--ink); color:#fff; }
.tdt-count{ font-size:12.5px; color:var(--faint); margin:0 0 14px; }
.tdt-empty{ text-align:center; color:var(--sub); padding:48px 0; font-size:15px; }

/* ---------- single tool ---------- */
.tdt-tool{ max-width:820px; margin:0 auto; padding:0 24px 64px; }
.tdt-tool__hero{ display:flex; align-items:center; gap:18px; flex-wrap:wrap;
  padding:36px 0 26px; border-bottom:1px solid var(--line); margin-bottom:28px; }
.tdt-tool__logo{ width:64px; height:64px; border-radius:16px; background:var(--paper);
  border:1px solid var(--line); display:grid; place-items:center; flex:0 0 auto; }
.tdt-tool__logo img{ width:36px; height:36px; object-fit:contain; }
.tdt-tool__heading{ flex:1 1 240px; }
.tdt-tool__title{ font-size:34px!important; font-weight:750!important; letter-spacing:-.03em;
  margin:0 0 9px!important; line-height:1.1; }
.tdt-tool__meta{ display:flex; gap:6px; flex-wrap:wrap; align-items:center; }
.tdt-btn{ display:inline-block; background:var(--ink); color:#fff!important; font-weight:600;
  font-size:14px; padding:13px 24px; border-radius:999px; transition:background .15s,transform .15s; }
.tdt-btn:hover{ background:var(--accent); transform:translateY(-1px); }
.tdt-btn--lg{ font-size:15px; padding:15px 32px; }
.tdt-deal{ display:flex; align-items:center; gap:12px; background:var(--deal-bg);
  border:1px solid #F2DCC2; border-radius:var(--r); padding:14px 18px; margin-bottom:24px; }
.tdt-deal strong{ font-size:11px; text-transform:uppercase; letter-spacing:.07em; color:var(--deal); }
.tdt-deal span{ font-size:14px; color:var(--ink); font-weight:550; }
.tdt-tool__lede{ font-size:17px; line-height:1.62; color:var(--ink-2); margin:0 0 28px; }
.tdt-tool__facts{ display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:1px;
  background:var(--line); border:1px solid var(--line); border-radius:var(--r);
  overflow:hidden; margin-bottom:36px; }
.tdt-tool__facts > div{ background:var(--paper); padding:15px 18px; }
.tdt-tool__facts span{ display:block; font-size:11px; text-transform:uppercase;
  letter-spacing:.07em; color:var(--faint); font-weight:650; margin-bottom:5px; }
.tdt-tool__facts b{ font-size:14px; font-weight:600; color:var(--ink); }
.tdt-tool h2{ font-size:21px!important; font-weight:700!important; letter-spacing:-.02em;
  margin:36px 0 12px!important; }
.tdt-tool p{ font-size:15.5px; line-height:1.68; color:var(--ink-2); }
.tdt-pros-cons{ display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
  gap:14px; margin:28px 0; }
.tdt-pros,.tdt-cons{ background:var(--paper); border:1px solid var(--line);
  border-radius:var(--r); padding:20px 22px; }
.tdt-pros h3,.tdt-cons h3{ font-size:12px!important; text-transform:uppercase; letter-spacing:.07em;
  margin:0 0 12px!important; font-weight:700!important; }
.tdt-pros h3{ color:var(--free); }
.tdt-cons h3{ color:var(--deal); }
.tdt-pros ul,.tdt-cons ul{ margin:0; padding-left:18px; }
.tdt-pros li,.tdt-cons li{ font-size:14px; line-height:1.55; color:var(--ink-2); margin-bottom:7px; }
.tdt-related-title{ margin-top:52px!important; padding-top:32px; border-top:1px solid var(--line); }
.tdt-tool__cta{ text-align:center; margin-top:44px; }

/* ---------- CTA band ---------- */
.tdt-cta-band{ background:var(--ink); color:#fff; text-align:center; padding:76px 24px;
  margin-top:80px; border-radius:var(--r-xl) var(--r-xl) 0 0; }
.tdt-cta-band h2{ font-size:30px; font-weight:750; letter-spacing:-.03em; margin:0 0 12px; color:#fff; }
.tdt-cta-band p{ color:#A1A1AA; max-width:500px; margin:0 auto; font-size:15px; line-height:1.6; }

/* ---------- footer ---------- */
.site-footer{ background:var(--ink)!important; }
.tdt-footer-inner{ max-width:var(--max); margin:0 auto; padding:60px 24px 30px;
  display:grid; grid-template-columns:1.5fr 1fr 1fr 1fr; gap:36px; }
.tdt-footer-logo{ font-weight:750; font-size:16px; color:#fff; margin-bottom:10px; letter-spacing:-.02em; }
.tdt-footer-col p{ color:#8A8A93; font-size:13px; line-height:1.62; margin:0; }
.tdt-footer-col h3{ font-size:11px; text-transform:uppercase; letter-spacing:.08em;
  color:#71717A; font-weight:700; margin:0 0 13px; }
.tdt-footer-col a{ display:block; color:#D4D4D8!important; font-size:13.5px; margin-bottom:9px; transition:color .15s; }
.tdt-footer-col a:hover{ color:#fff!important; }
.tdt-footer-bottom{ border-top:1px solid #27272A; padding:20px 24px; text-align:center;
  color:#71717A; font-size:12.5px; }

/* ---------- archive pages ---------- */
.tdt-archive-head{ max-width:var(--max); margin:0 auto; padding:52px 24px 0; }
.tdt-archive-head h1{ font-size:38px!important; font-weight:750!important; letter-spacing:-.03em; margin:0 0 10px!important; }
.tdt-archive-head p{ color:var(--sub); font-size:16px; max-width:60ch; margin:0; }
.tdt-crumbs{ font-size:13px; color:var(--faint); margin-bottom:14px; }
.tdt-crumbs a{ color:var(--sub)!important; }
.tdt-crumbs a:hover{ color:var(--ink)!important; }

/* hide theme chrome that fights the layout */
.hostinger-ai-page-title{ display:none!important; }
body.single-tool .wp-block-post-title,
body.single-tool .wp-block-post-date,
body.single-tool .wp-block-post-featured-image{ display:none!important; }

@media(max-width:900px){
  .tdt-footer-inner{ grid-template-columns:1fr 1fr; }
}
@media(max-width:640px){
  .tdt-header-inner{ padding:12px 16px; gap:12px; }
  .tdt-nav{ gap:2px; }
  .tdt-nav a{ padding:6px 8px; font-size:13px; }
  .tdt-hero{ padding:48px 16px 8px; }
  .tdt-stats{ gap:28px; }
  .tdt-section,.tdt-browse{ padding-left:16px; padding-right:16px; }
  .tdt-grid{ grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:10px; }
  .tdt-tool__title{ font-size:27px!important; }
  .tdt-footer-inner{ grid-template-columns:1fr; gap:28px; }
}
</style>
<?php } , 99 );

// Client-side search + discipline filtering for [tools_browse].
add_action( 'wp_footer', function () { ?>
<script id="tdt-filter">
(function(){
  var grid = document.getElementById('tdt-browse-grid');
  if (!grid) return;
  var search  = document.getElementById('tdt-search');
  var chips   = document.querySelectorAll('#tdt-filters .tdt-chip');
  var countEl = document.getElementById('tdt-count');
  var emptyEl = document.getElementById('tdt-empty');
  var cards   = Array.prototype.slice.call(grid.querySelectorAll('.tdt-card'));
  var filter  = 'all', type = null;

  function apply(){
    var q = (search && search.value || '').trim().toLowerCase();
    var shown = 0;
    cards.forEach(function(c){
      var okFilter = filter === 'all'
        || (type === 'model' ? c.dataset.model === filter : c.dataset.discipline === filter);
      var okSearch = !q || c.dataset.name.indexOf(q) !== -1
        || c.textContent.toLowerCase().indexOf(q) !== -1;
      var show = okFilter && okSearch;
      c.style.display = show ? '' : 'none';
      if (show) shown++;
    });
    if (countEl) countEl.textContent = shown + (shown === 1 ? ' tool' : ' tools');
    if (emptyEl) emptyEl.hidden = shown !== 0;
  }

  chips.forEach(function(chip){
    chip.addEventListener('click', function(){
      chips.forEach(function(c){ c.classList.remove('is-active'); });
      chip.classList.add('is-active');
      filter = chip.dataset.filter;
      type   = chip.dataset.type || null;
      apply();
    });
  });
  if (search) search.addEventListener('input', apply);
  apply();
})();
</script>
<?php }, 99 );
