
/* ------------------------------------------------------ usage analytics

   Consent-gated, matching how GA4 is already loaded on this site (snippet 13).
   If the visitor has not consented, gtag simply does not exist and every call
   here is a no-op — no queue, no fallback, nothing retained.

   Only interaction counts are recorded. No colour values, no palettes, no
   inputs of any kind leave the browser: what someone is designing is their
   business, and the privacy policy says nothing is collected, so nothing is. */
add_action( 'wp_footer', function () {
	if ( ! tdt_app_queue() ) { return; }
	?>
<script id="tdt-app-analytics">
(function(){
  var app = document.querySelector('.tdt-app');
  if (!app) { return; }
  var slug = app.getAttribute('data-app') || 'unknown';

  function track(action, label){
    if (typeof window.gtag !== 'function') { return; }   /* no consent, no-op */
    window.gtag('event', action, {
      event_category: 'interactive_tool',
      event_label: slug + (label ? ':' + label : '')
    });
  }

  /* Engagement, not a pageview: did they actually scroll the tool into view. */
  var seen = false;
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function(entries){
      entries.forEach(function(e){
        if (e.isIntersecting && !seen) { seen = true; track('tool_view'); io.disconnect(); }
      });
    }, { threshold: 0.4 });
    io.observe(app);
  }

  /* First meaningful interaction, once per session per tool. */
  var engaged = false;
  ['click','input','change'].forEach(function(evt){
    app.addEventListener(evt, function(){
      if (engaged) { return; }
      engaged = true;
      track('tool_engage');
    }, { passive: true, once: false });
  });

  /* Completion proxy: copying output is the point of all three tools. */
  app.addEventListener('click', function(e){
    var t = e.target.closest('button, .copy-menu-item, .swatch-card');
    if (!t) { return; }
    var txt = (t.textContent || '').toLowerCase();
    if (txt.indexOf('copy') > -1 || t.classList.contains('copy-menu-item')) {
      track('tool_copy');
    } else if (txt.indexOf('export') > -1 || txt.indexOf('download') > -1) {
      track('tool_export');
    }
  }, { passive: true });
})();
</script>
	<?php
}, 21 );
