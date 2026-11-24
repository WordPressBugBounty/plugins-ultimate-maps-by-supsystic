// Classic editor (wp_editor / TinyMCE) toolbar button: pick an Ultimate Maps map and insert its shortcode.
// The map list comes with the editor settings (tiny_mce_before_init), so nothing is loaded outside editors.
// Same look and behaviour as the other Supsystic buttons (.claude/fix/shared/classic-editor-buttons.md).
(function () {
  if (typeof tinymce === 'undefined' || !tinymce.PluginManager) {
    return;
  }
  // Supsystic buttons: the icon turns Supsystic cyan on hover, like the admin menu gear (same rule in every plugin)
  function addStyle(doc) {
    if (!doc || doc.getElementById('ums-mce-button-css')) {
      return;
    }
    var style = doc.createElement('style');
    style.id = 'ums-mce-button-css';
    // TinyMCE resets everything inside its dialogs (.mce-container *), so these rules are a bit more specific
    var p = '.mce-container .supsystic-mce-pick';
    style.textContent =
      '.mce-btn.mce-supsystic-mce-btn:hover .mce-ico,.mce-btn.mce-supsystic-mce-btn:focus .mce-ico{color:#4ae8ea}' +
      p + '{display:block;white-space:normal;padding:16px 20px;box-sizing:border-box;width:100%}' +
      p + ' label{display:block;margin:0 0 6px;font-weight:600;color:#1d2327}' +
      p + ' input[type=search]{display:block;width:100%;box-sizing:border-box;margin:0 0 8px;padding:4px 8px;height:32px;border:1px solid #8c8f94;border-radius:4px;background:#fff;color:#1d2327}' +
      p + ' select{display:block;width:100%;box-sizing:border-box;padding:4px;border:1px solid #8c8f94;border-radius:4px;background:#fff;color:#1d2327;white-space:normal}' +
      p + ' select option{padding:4px 6px;color:#1d2327}' +
      p + ' .supsystic-mce-empty{display:block;margin:0 0 10px;color:#50575e;white-space:normal}' +
      p + ' .supsystic-mce-create{display:inline-block;margin-top:12px;color:#2271b1;text-decoration:underline;cursor:pointer}';
    (doc.head || doc.documentElement).appendChild(style);
  }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function getData(editor) {
    var d = editor.getParam('supsystic_ums_maps');
    if (typeof d === 'string') {
      try {
        d = JSON.parse(d);
      } catch (e) {
        d = null;
      }
    }
    return d && typeof d === 'object' ? d : { maps: [], i18n: {} };
  }

  tinymce.PluginManager.add('supsysticUltimateMap', function (editor) {
    var data = getData(editor);
    var t = data.i18n || {};
    addStyle(document);

    function open() {
      var maps = data.maps || [];
      var ids = { search: 'supsystic-ums-search-' + editor.id, select: 'supsystic-ums-select-' + editor.id };
      var html = '<div class="supsystic-mce-pick">';
      if (maps.length) {
        html += '<label for="' + ids.select + '">' + esc(t.select || 'Map') + '</label>';
        if (maps.length > 15) {
          html += '<input type="search" id="' + ids.search + '" placeholder="' + esc(t.search || 'Search maps') + '" autocomplete="off">';
        }
        html += '<select id="' + ids.select + '" size="' + Math.min(Math.max(maps.length, 4), 10) + '">';
        for (var i = 0; i < maps.length; i++) {
          html += '<option value="' + esc(maps[i].id) + '"' + (i === 0 ? ' selected' : '') + '>' + esc(maps[i].title) + ' (#' + esc(maps[i].id) + ')</option>';
        }
        html += '</select>';
      } else {
        html += '<p class="supsystic-mce-empty">' + esc(t.empty || 'There are no maps yet.') + '</p>';
      }
      if (data.createUrl) {
        html += '<a class="supsystic-mce-create" href="' + esc(data.createUrl) + '" target="_blank" rel="noopener">' + esc(t.create || 'Create a map in Ultimate Maps') + '</a>';
      }
      html += '</div>';

      var insert = function () {
        var sel = document.getElementById(ids.select);
        if (sel && sel.value) {
          editor.insertContent('[' + (data.shortcode || 'ultimate_maps') + ' id="' + parseInt(sel.value, 10) + '"]');
        }
        win.close();
      };
      var buttons = [{ text: t.cancel || 'Cancel', onclick: 'close' }];
      if (maps.length) {
        buttons.unshift({ text: t.insert || 'Insert', subtype: 'primary', onclick: insert });
      }
      var win = editor.windowManager.open({
        title: t.title || 'Insert an Ultimate Map',
        width: 460,
        height: maps.length ? (maps.length > 15 ? 300 : 250) : 110,
        body: [{ type: 'container', html: html, minWidth: 460, minHeight: maps.length ? (maps.length > 15 ? 300 : 250) : 110 }],
        buttons: buttons,
        onPostRender: function () {
          var search = document.getElementById(ids.search);
          var sel = document.getElementById(ids.select);
          if (sel) {
            sel.addEventListener('dblclick', insert);
            sel.addEventListener('keydown', function (e) {
              if (e.keyCode === 13) {
                e.preventDefault();
                insert();
              }
            });
          }
          if (search && sel) {
            search.addEventListener('input', function () {
              var q = search.value.toLowerCase();
              var first = null;
              for (var j = 0; j < sel.options.length; j++) {
                var hit = !q || sel.options[j].text.toLowerCase().indexOf(q) > -1;
                sel.options[j].hidden = !hit;
                if (hit && !first) {
                  first = sel.options[j];
                }
              }
              if (first) {
                first.selected = true;
              }
            });
            search.focus();
          } else if (sel) {
            sel.focus();
          }
        },
      });
    }

    editor.addCommand('supsysticUltimateMap', open);
    editor.addButton('supsysticUltimateMap', {
      icon: 'dashicon dashicons-location-alt',
      tooltip: t.tooltip || 'Insert an Ultimate Map',
      classes: 'supsystic-mce-btn',
      cmd: 'supsysticUltimateMap',
    });
  });
})();
