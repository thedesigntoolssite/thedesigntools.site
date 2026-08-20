/* TDT Whiteboard loader.
 * Injected by WordPress in the footer. Loads the whiteboard app and styles
 * only when a whiteboard enters the viewport — zero impact on first paint.
 *
 * The app script is an ES module and imports its chunk siblings itself, so
 * only the entry file URL is needed here.
 */
(function () {
  'use strict'

  var PRELOAD_MARGIN = '560px 0px'

  function injectStyles(href) {
    var existing = document.querySelector('link[data-tdt-wb="css"]')
    if (existing && existing.getAttribute('href') === href) return
    var link = document.createElement('link')
    link.rel = 'stylesheet'
    link.href = href
    link.setAttribute('data-tdt-wb', 'css')
    document.head.appendChild(link)
  }

  function injectModule(src) {
    var existing = document.querySelector('script[data-tdt-wb="js"]')
    if (existing && existing.src === src) return
    var script = document.createElement('script')
    script.type = 'module'
    script.src = src
    script.setAttribute('data-tdt-wb', 'js')
    document.head.appendChild(script)
  }

  function loadAll(containers) {
    for (var i = 0; i < containers.length; i++) {
      var el = containers[i]
      var js = el.getAttribute('data-wb-js')
      var css = el.getAttribute('data-wb-css')
      if (js) injectModule(js)
      if (css) injectStyles(css)
    }
  }

  function boot(container) {
    var containers = [container]
    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(
        function (entries) {
          for (var i = 0; i < entries.length; i++) {
            if (entries[i].isIntersecting) {
              observer.disconnect()
              loadAll(containers)
              return
            }
          }
        },
        { rootMargin: PRELOAD_MARGIN }
      )
      observer.observe(container)
    } else {
      loadAll(containers)
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', onReady)
  } else {
    onReady()
  }

  function onReady() {
    var els = document.querySelectorAll('[data-tdt-whiteboard]')
    for (var i = 0; i < els.length; i++) boot(els[i])
  }

  // Rescan at `load` in case a widget rendered a whiteboard after the loader ran.
  window.addEventListener('load', onReady)
})()