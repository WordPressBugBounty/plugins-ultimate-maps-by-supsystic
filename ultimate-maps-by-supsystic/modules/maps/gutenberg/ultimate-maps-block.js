(function (blocks, element, components, i18n, serverSideRender, blockEditor) {
  var el = element.createElement;
  var __ = i18n.__;
  var ServerSideRender = serverSideRender && serverSideRender.default ? serverSideRender.default : serverSideRender;
  var mapsData = window.umsGutenbergMaps || {};
  var mapsOptions = mapsData.maps || [{ label: __('Select a map', 'ultimate-maps-by-supsystic'), value: '' }];
  // The Supsystic icon and the Edit / Create links, like the other Supsystic blocks (.claude/fix/shared/builder-blocks-branding.md)
  // draggable=false + pointer-events:none: otherwise dragging from the inserter drags the picture itself and inserts an
  // Image block with the logo (B073). The same element is the "Supsystic" category icon below.
  var icon = mapsData.icon ? el('img', { src: mapsData.icon, alt: '', width: 24, height: 24, draggable: false, style: { width: 24, height: 24, pointerEvents: 'none' } }) : 'location-alt';
  var link = function (href, text) {
    return components.ExternalLink ? el(components.ExternalLink, { href: href }, text) : el('a', { href: href, target: '_blank', rel: 'noopener noreferrer' }, text);
  };
  var createLink = function () {
    return mapsData.canManage && mapsData.newUrl ? link(mapsData.newUrl, __('Create a map in Ultimate Maps', 'ultimate-maps-by-supsystic')) : null;
  };

  blocks.registerBlockType('supsystic/ultimate-maps', {
    // In the shared "Supsystic" category, so the title has no "by Supsystic" (.claude/fix/shared/gutenberg-supsystic-category.md)
    title: __('Ultimate Maps', 'ultimate-maps-by-supsystic'),
    description: __('Display an interactive map with markers: OpenStreetMap with no API key, or Mapbox, Bing, Thunderforest and more.', 'ultimate-maps-by-supsystic'),
    icon: icon,
    category: 'supsystic',
    keywords: [
      __('map', 'ultimate-maps-by-supsystic'),
      __('maps', 'ultimate-maps-by-supsystic'),
      __('supsystic', 'ultimate-maps-by-supsystic'),
    ],
    attributes: {
      // Same default as the server (empty). A preselected default map was never saved in the block (WordPress leaves
      // default values out), so the page showed nothing; now the block asks for a map and stores the one chosen.
      map_id: {
        type: 'string',
        default: '',
      },
      width: {
        type: 'string',
        default: '',
      },
      height: {
        type: 'number',
      },
      align: {
        type: 'string',
        default: '',
      },
    },
    edit: function (props) {
      var attrs = props.attributes;
      var selectedMapId = attrs.map_id || '';
      var heightValue = typeof attrs.height === 'undefined' ? '' : attrs.height;
      var InspectorControls = blockEditor && blockEditor.InspectorControls ? blockEditor.InspectorControls : null;
      var mapSelect = function (label) {
        return el(components.SelectControl, {
          label: label,
          value: selectedMapId,
          options: mapsOptions,
          onChange: function (value) {
            props.setAttributes({ map_id: value });
          },
        });
      };
      var settings = el(
        components.PanelBody,
        { title: __('Map Settings', 'ultimate-maps-by-supsystic'), initialOpen: true },
        mapSelect(__('Select Map', 'ultimate-maps-by-supsystic')),
        mapsData.canManage && selectedMapId && mapsData.editUrl
          ? el('p', {}, link(mapsData.editUrl + encodeURIComponent(selectedMapId), __('Edit this map in Ultimate Maps', 'ultimate-maps-by-supsystic')))
          : null,
        mapsData.canManage ? el('p', {}, createLink()) : null,
        el(components.TextControl, {
          label: __('Width', 'ultimate-maps-by-supsystic'),
          value: attrs.width || '',
          placeholder: '100%',
          onChange: function (value) {
            props.setAttributes({ width: value });
          },
        }),
        el(components.TextControl, {
          label: __('Height', 'ultimate-maps-by-supsystic'),
          type: 'number',
          min: 50,
          step: 10,
          value: heightValue,
          onChange: function (value) {
            var parsedValue = parseInt(value, 10);
            props.setAttributes({ height: value === '' || isNaN(parsedValue) ? undefined : parsedValue });
          },
        }),
        el(components.SelectControl, {
          label: __('Alignment', 'ultimate-maps-by-supsystic'),
          value: attrs.align || '',
          options: [
            { label: __('Default', 'ultimate-maps-by-supsystic'), value: '' },
            { label: __('Left', 'ultimate-maps-by-supsystic'), value: 'left' },
            { label: __('Center', 'ultimate-maps-by-supsystic'), value: 'center' },
            { label: __('Right', 'ultimate-maps-by-supsystic'), value: 'right' },
            { label: __('None', 'ultimate-maps-by-supsystic'), value: 'none' },
          ],
          onChange: function (value) {
            props.setAttributes({ align: value });
          },
        })
      );
      // The map itself in the content; its settings in the block sidebar (in the content on very old editors)
      var preview = selectedMapId && ServerSideRender
        ? el(ServerSideRender, {
            block: 'supsystic/ultimate-maps',
            attributes: attrs,
          })
        : el(
            components.Placeholder,
            { icon: icon, label: __('Ultimate Maps', 'ultimate-maps-by-supsystic') },
            mapSelect(__('Select an Ultimate Maps by Supsystic map to display it here.', 'ultimate-maps-by-supsystic')),
            mapsData.canManage ? el('div', { style: { width: '100%', marginTop: '8px' } }, createLink()) : null
          );

      return el(
        'div',
        { className: props.className },
        InspectorControls ? el(InspectorControls, {}, settings) : settings,
        preview
      );
    },
    save: function () {
      return null;
    },
  });
  // The category icon: the same Supsystic logo as the block
  if (blocks.updateCategory && mapsData.icon) {
    blocks.updateCategory('supsystic', { icon: icon });
  }
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.i18n, window.wp.serverSideRender, window.wp.blockEditor || window.wp.editor);
