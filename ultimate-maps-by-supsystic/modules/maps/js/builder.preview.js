// Builder previews (Elementor editor, block editor): a map arrives as HTML without a page load. The server gives the
// list of each map's scripts and styles (window.umsBuilderPreview); a map's list is loaded here only when that map
// shows up, in WordPress order, and then the map is started the usual way. Pages without maps load nothing more.
(function () {
  var cfg = window.umsBuilderPreview;
  if (!cfg || !cfg.assets || typeof Promise === 'undefined' || !document.querySelectorAll) {
    return;
  }
  var started = {};
  var chain = Promise.resolve();
  var real = null;

  function onPage(asset) {
    var attr = asset.t === 'js' ? 'src' : 'href';
    var els = document.querySelectorAll(asset.t === 'js' ? 'script[src]' : 'link[href]');
    var base = asset.src.split('?')[0];
    for (var i = 0; i < els.length; i++) {
      if ((els[i].getAttribute(attr) || '').split('?')[0] === base) {
        return true;
      }
    }
    return false;
  }
  function addInline(code, css) {
    if (!code) {
      return;
    }
    var el = document.createElement(css ? 'style' : 'script');
    if (css) {
      el.textContent = code;
    } else {
      el.text = code;
    }
    document.head.appendChild(el);
  }
  function load(i) {
    var asset = cfg.assets[i];
    if (!asset || started[i]) {
      return Promise.resolve();
    }
    started[i] = true;
    if (asset.src && onPage(asset)) {
      return Promise.resolve();
    }
    if (asset.t === 'css') {
      if (asset.src) {
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = asset.src;
        document.head.appendChild(link);
      }
      addInline(asset.after, true);
      return Promise.resolve();
    }
    addInline(asset.data);
    addInline(asset.before);
    if (!asset.src) {
      addInline(asset.after);
      return Promise.resolve();
    }
    return new Promise(function (resolve) {
      var script = document.createElement('script');
      script.src = asset.src;
      script.onload = script.onerror = function () {
        addInline(asset.after);
        resolve();
      };
      document.head.appendChild(script);
    });
  }
  // Maps handed over (window.umsAllMapsInfo) and not started yet
  function waitingMapIds() {
    var maps = window.umsAllMapsInfo || [];
    var done = window.g_umsInitializedMapViews || {};
    var ids = [];
    for (var i = 0; i < maps.length; i++) {
      if (maps[i] && !done[maps[i].view_html_id]) {
        ids.push(String(maps[i].id));
      }
    }
    return ids;
  }
  function loadFor(ids) {
    for (var i = 0; i < ids.length; i++) {
      var list = (cfg.maps && cfg.maps[ids[i]]) || cfg.all || [];
      for (var j = 0; j < list.length; j++) {
        (function (index) {
          chain = chain.then(function () {
            return load(index);
          });
        })(list[j]);
      }
    }
    return chain;
  }
  // The map script of each map calls umsWaitForFrontendMaps(): first its files are loaded, then the real one runs
  function wait() {
    var args = arguments;
    // While the page is still loading, the maps drawn into it get their files from the page itself (printed further
    // down): wait for them instead of loading second copies, which would run the map scripts twice
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function () {
        wait.apply(window, args);
      });
      return;
    }
    loadFor(waitingMapIds()).then(function () {
      take();
      if (real) {
        real.apply(window, args);
      }
    });
  }
  function take() {
    if (typeof window.umsWaitForFrontendMaps === 'function' && window.umsWaitForFrontendMaps !== wait) {
      real = window.umsWaitForFrontendMaps;
      window.umsWaitForFrontendMaps = wait;
    }
  }
  take();
  if (!real) {
    window.umsWaitForFrontendMaps = wait;
  }
  // A map drawn into the page itself (a sidebar widget, a shortcode in the theme) makes the page print frontend.maps.js,
  // whose umsWaitForFrontendMaps replaces this wrapper. Maps the builder adds afterwards must still get their own files
  // first (e.g. the marker cluster script), so wrap the page's function again once it is there.
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', take);
  }
  window.addEventListener('load', take);
  if (waitingMapIds().length) {
    wait();
  }
})();
