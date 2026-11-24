// Block editor preview of the "Ultimate Maps by Supsystic" block.
// ServerSideRender inserts the map HTML as markup, so its inline <script> (which hands the map data to frontend.maps.js)
// never runs. This runs each such script once, the same way the page itself would.
(function () {
  if (typeof MutationObserver === 'undefined' || !document.documentElement) {
    return;
  }
  function runMapScripts(root) {
    if (!root || !root.querySelectorAll) {
      return;
    }
    var scripts = root.tagName === 'SCRIPT' ? [root] : root.querySelectorAll('script');
    for (var i = 0; i < scripts.length; i++) {
      var old = scripts[i];
      // Only the map's own data script (views/maps.php). Other scripts can merely mention the map, e.g. the widgets
      // screen preloads the widgets' HTML as text; running copies of those ran them again and again together with the
      // same helper of other plugins, and froze the page.
      var text = old.textContent;
      if (old.getAttribute('data-ums-ran') || (old.type && old.type !== 'text/javascript') || text.indexOf('(function(){var mapData=') !== 0 || text.indexOf('window.umsAllMapsInfo.push(mapData)') === -1) {
        continue;
      }
      old.setAttribute('data-ums-ran', '1');
      var fresh = document.createElement('script');
      fresh.setAttribute('data-ums-ran', '1');
      fresh.text = old.textContent;
      document.head.appendChild(fresh);
    }
  }
  new MutationObserver(function (records) {
    for (var i = 0; i < records.length; i++) {
      for (var j = 0; j < records[i].addedNodes.length; j++) {
        runMapScripts(records[i].addedNodes[j]);
      }
    }
  }).observe(document.documentElement, { childList: true, subtree: true });
  // The editor may load this file in <head>, before the content exists
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      runMapScripts(document.body);
    });
  } else {
    runMapScripts(document.body);
  }
})();
