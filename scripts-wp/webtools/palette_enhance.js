
/* ------------------------------------------------------------------ *
 * Integration enhancements for the palette generator.
 * Appended after the tool's own script, so everything above is defined.
 * ------------------------------------------------------------------ */
(function () {
  var app = document.querySelector('.tdt-app--palette-generator');
  if (!app) { return; }

  /* --- 1. Wheel dragging -------------------------------------------
     The original bound mousedown to each .wheel-node. But every palette
     update calls drawColorWheel(), which does svg.innerHTML = html and
     destroys the very node being dragged — so the drag died the moment
     the palette first updated, and the wheel stopped responding.

     Binding to the <svg> instead fixes it, because the svg element is
     never replaced, only its children. Pointer capture then keeps events
     coming even when the cursor leaves the element. Dragging anywhere on
     the wheel now sets the hue, as it does in Adobe's. */
  var svg = document.getElementById('colorWheel');
  if (svg) {
    /* Neutralise the old per-node binding so the two cannot both run. */
    if (typeof window.startWheelDrag === 'function') {
      window.startWheelDrag = function (e) { if (e && e.preventDefault) { e.preventDefault(); } };
    }

    var dragging = false;

    function hueFromEvent(e) {
      var rect = svg.getBoundingClientRect();
      var px = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left - rect.width / 2;
      var py = (e.touches ? e.touches[0].clientY : e.clientY) - rect.top - rect.height / 2;
      var angle = Math.atan2(py, px) * 180 / Math.PI;
      if (angle < 0) { angle += 360; }
      return Math.round(angle);
    }

    function apply(e) {
      state.baseHue = hueFromEvent(e);
      if (typeof updateSliders === 'function') { updateSliders(); }
      if (typeof updateFromBase === 'function') { updateFromBase(); }
    }

    svg.style.touchAction = 'none';   /* stop the page scrolling under a drag */

    svg.addEventListener('pointerdown', function (e) {
      dragging = true;
      try { svg.setPointerCapture(e.pointerId); } catch (err) {}
      e.preventDefault();
      apply(e);
    });

    svg.addEventListener('pointermove', function (e) {
      if (!dragging) { return; }
      e.preventDefault();
      apply(e);
    });

    ['pointerup', 'pointercancel'].forEach(function (evt) {
      svg.addEventListener(evt, function (e) {
        dragging = false;
        try { svg.releasePointerCapture(e.pointerId); } catch (err) {}
      });
    });
  }

  /* --- 2. Click a swatch to copy its hex ---------------------------
     Right-click already opened a format menu, but left-click — the
     obvious gesture — did nothing. Ignores clicks on the swatch's own
     buttons so lock and delete still work. */
  var area = document.getElementById('swatchesArea');
  if (area) {
    area.addEventListener('click', function (e) {
      if (e.target.closest('button, .swatch-action-btn, a')) { return; }
      var card = e.target.closest('.swatch-card');
      if (!card) { return; }
      var i = parseInt(card.getAttribute('data-index'), 10);
      var sw = state.palette[i];
      if (!sw) { return; }
      var hex = sw.hex.toUpperCase();
      tdtCopy(hex).then(function (ok) {
        if (typeof showToast === 'function') {
          showToast(ok ? 'Copied ' + hex : 'Press Ctrl/Cmd+C to copy ' + hex);
        }
      });
    });
    area.style.cursor = 'pointer';
    area.setAttribute('title', 'Click a colour to copy its hex');
  }

  /* --- 3. Download the palette as a PNG -----------------------------
     exportPNG() existed but was buried behind the export modal. This puts
     it on the toolbar next to Random, where it is actually findable. */
  var toolbar = document.querySelector('.tdt-app--palette-generator .toolbar')
             || document.querySelector('.tdt-app--palette-generator .canvas-toolbar');
  var randomBtn = document.getElementById('randomBtn');
  if (randomBtn && typeof exportPNG === 'function' && !document.getElementById('tdtPngBtn')) {
    var btn = document.createElement('button');
    btn.id = 'tdtPngBtn';
    btn.type = 'button';
    btn.className = randomBtn.className.replace(/\bactive\b/, '');
    btn.textContent = 'Download PNG';
    btn.setAttribute('aria-label', 'Download this palette as a PNG image');
    btn.addEventListener('click', function () {
      try {
        exportPNG();
      } catch (err) {
        if (typeof showToast === 'function') { showToast('Could not export PNG'); }
      }
    });
    randomBtn.parentNode.insertBefore(btn, randomBtn);
  }
})();
