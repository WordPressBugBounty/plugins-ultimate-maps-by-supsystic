<?php

class mapsViewUms extends viewUms
{
  private static $_mapsData;
  private $_mapsObj = [];
  private $_shortCodeHtmlParams = ['width', 'height', 'align'];
  private $_paramsCanNotBeEmpty = ['width', 'height'];
  private $_mapStyles = [];
  private $_displayColumns = [];

  private $_mapsApiUrls = [];

  public function getApiKey($engine)
  {
    $apiKey = '';

    if (
      $userApiKey = dispatcherUms::applyFilters(
        'rewriteApiKey',
        frameUms::_()
          ->getModule('options')
          ->get($engine . '_key'),
      )
    ) {
      $apiKey = trim($userApiKey);
    }
    return $apiKey;
  }
  private function _getMapsEngine($engine)
  {
    if (strpos($engine, 'l-') === 0) {
      $engine = 'leaflet';
    }
    return $engine;
  }
  // Public alias
  public function getMapsEngine($engine)
  {
    return $this->_getMapsEngine($engine);
  }
  private function _getMapsFullEngine($engine)
  {
    return $engine;
  }
  private function _getApiUrl($engine)
  {
    if (!isset($this->_mapsApiUrls[$engine])) {
      $apiUrl = '';
      switch ($engine) {
        case 'bing':
          $apiUrl = 'https://www.bing.com/mapspreview/sdk/mapcontrol/?callback=umsBingMapsLoadComplete';
          break;
        case 'leaflet':
          $apiUrl = frameUms::_()->getModule('maps')->getModPath() . 'js/leaflet.js';
          break;
          /*case 'mapbox':
                      //$apiUrl = 'https://api.mapbox.com/mapbox.js/v3.1.1/mapbox.js';
                      $apiUrl = 'https://api.tiles.mapbox.com/mapbox-gl-js/v0.49.0/mapbox-gl.js';
                      break;*/
      }
      $urlParams = dispatcherUms::applyFilters('apiUrlParams', ['key' => $this->getApiKey($engine)]);
      $this->_mapsApiUrls[$engine] = $apiUrl . (strpos($apiUrl, '?') === false ? '?' : '&') . http_build_query($urlParams);
    }
    return $this->_mapsApiUrls[$engine];
  }
  private function _connectApiAssets($engine, $fullEngine, $map = [], $forAdminArea = false)
  {
    $assetPrimaryName = 'ums_' . $engine . '_maps_api';
    switch ($engine) {
      case 'leaflet':
        frameUms::_()->addStyle($assetPrimaryName, frameUms::_()->getModule('maps')->getModPath() . 'css/leaflet.css');
        break;
    }
    frameUms::_()->addScript($assetPrimaryName, $this->_getApiUrl($engine));
    if ($engine == 'leaflet' && $this->_shouldConnectMapLibreAssets($fullEngine, $map, $forAdminArea)) {
      $this->_connectMapLibreAssets($assetPrimaryName);
    }
    switch ($engine) {
      case 'leaflet':
        $fullEngineSlugName = explode('-', $fullEngine);
        $leafletTypesName = 'umsLeaFletTypes__' . (isset($fullEngineSlugName[1]) ? $fullEngineSlugName[1] : $fullEngineSlugName[0]);
        $leafletTypesName = preg_replace('/[^A-Za-z0-9_]/', '', $leafletTypesName);
        frameUms::_()->addJSVar($assetPrimaryName, $leafletTypesName, $this->_getMapLeaFletTypes($fullEngine));
        break;
    }
  }
  private function _connectMarkerClusterAssets($engine)
  {
    switch ($engine) {
      case 'leaflet':
        frameUms::_()->addStyle('ums_' . $engine . '_markercluster_api', frameUms::_()->getModule('maps')->getModPath() . 'js/assets/MarkerCluster.css');
        frameUms::_()->addStyle('ums_' . $engine . '_markercluster_def_api', frameUms::_()->getModule('maps')->getModPath() . 'js/assets/MarkerCluster.Default.css');
        frameUms::_()->addScript('ums_' . $engine . '_markercluster_api', frameUms::_()->getModule('maps')->getModPath() . 'js/assets/leaflet.markercluster.js');
        break;
    }
  }
  private function _connectMapLibreAssets($leafletHandle)
  {
    frameUms::_()->addStyle('ums_maplibre_gl_css', frameUms::_()->getModule('maps')->getModPath() . 'js/assets/maplibre-gl/maplibre-gl.css', [], '5.24.0');
    frameUms::_()->addScript('ums_maplibre_gl_js', frameUms::_()->getModule('maps')->getModPath() . 'js/assets/maplibre-gl/maplibre-gl.js', [], '5.24.0');
    frameUms::_()->addScript('ums_maplibre_gl_leaflet_js', frameUms::_()->getModule('maps')->getModPath() . 'js/assets/maplibre-gl-leaflet/leaflet-maplibre-gl.js', [$leafletHandle, 'ums_maplibre_gl_js'], '0.1.4');
  }
  private function _shouldConnectMapLibreAssets($fullEngine, $map = [], $forAdminArea = false)
  {
    if ($fullEngine != 'leaflet') {
      return false;
    }
    if ($forAdminArea) {
      return true;
    }
    return !empty($map['params']['map_type']) && $this->_isOpenFreeMapType($map['params']['map_type']);
  }
  private function _isOpenFreeMapType($mapType)
  {
    return is_string($mapType) && strpos($mapType, 'openfreemap:') === 0;
  }
  public function addMapData($params)
  {
    if (empty(self::$_mapsData)) {
      self::$_mapsData = [];
    }
    if (!empty($params)) {
      self::$_mapsData[] = $params;
    }
  }
  public function getMapData()
  {
    return self::$_mapsData;
  }
  public function getMapsObj()
  {
    if (empty($this->_mapsObj)) {
      $mapsInPosts = $this->getModule()->getMapsInPosts();

      foreach ($mapsInPosts as $mapId) {
        $mapObj = frameUms::_()->getModule('maps')->getModel()->getMapById($mapId);

        if (empty($mapObj)) {
          continue;
        }

        $mapObj['isDisplayed'] = false;
        $this->_mapsObj[$mapObj['view_id']] = $mapObj;
      }
    }
    return $this->_mapsObj;
  }
  public function addMapStyles($mapViewId)
  {
    $mapObj = is_array($mapViewId) ? $mapViewId : $this->_mapsObj[$mapViewId];
    $mapsInPostsParams = $this->getModule()->_mapsInPostsParams;

    if (!empty($mapsInPostsParams) && !empty($mapsInPostsParams[$mapObj['view_id']])) {
      $mapObj = $this->applyShortcodeHtmlParams($mapObj, $mapsInPostsParams[$mapObj['view_id']]);
    }
    $this->assign('currentMap', $mapObj);
    array_push($this->_mapStyles, $mapObj['view_id']);

    return parent::getContent('mapsMapStyles');
  }
  public function drawMap($params)
  {
    $mapObj = [];
    $mapMarkersGroupsList = [];

    foreach ($this->_mapsObj as $view_id => $map) {
      if ($map['id'] == $params['id'] && !$map['isDisplayed']) {
        $this->_mapsObj[$view_id]['isDisplayed'] = true;
        $mapObj = $this->_mapsObj[$view_id];
        break;
      }
    }
    $mapObj = $mapObj ? $mapObj : frameUms::_()->getModule('maps')->getModel()->getMapById($params['id']);

    if (empty($mapObj)) {
      return isset($params['id']) ? sprintf(__('Map with ID %d not found', UMS_LANG_CODE), $params['id']) : __('Map not found', UMS_LANG_CODE);
    }
    // Asked before the shortcode attributes are applied: they must not switch it off
    $visitorMarkers = !empty($mapObj['params']['frontend_add_markers']);
    $mapObj = $this->applyShortcodeHtmlParams($mapObj, $params);
    $mapObj = $this->applyShortcodeMapParams($mapObj, $params);

    if (isset($params['plugin-info']) && $params['plugin-info'] == 'Membership-by-Supsystic' && isset($params['membership-params'])) {
      $membershipModule = frameUms::_()->getModule('membership');
      if ($membershipModule) {
        $membershipModel = $membershipModule->getModel('membership_presets');
        if ($membershipModel) {
          $params = $membershipModel->prepareParamsWithMarkers($params);
          $membershipModel->replaceMapsParamsForMembership($mapObj, $params);
        }
      }
    }
    if (!empty($mapObj['markers'])) {
      if (!empty($params['marker_show_description'])) {
        foreach ($mapObj['markers'] as $key => $marker) {
          if (isset($marker['params']['show_description'])) {
            unset($mapObj['markers'][$key]['params']['show_description']);
          }
          if ($marker['id'] == $params['marker_show_description']) {
            $mapObj['markers'][$key]['params']['show_description'] = 1;
          }
        }
      }

      if (!empty($params['marker_category'])) {
        $category = explode(',', $params['marker_category']);
        foreach ($mapObj['markers'] as $key => $marker) {
          if (count(array_intersect($marker['marker_group_ids'], $category)) > 0) {
            continue;
          }
          unset($mapObj['markers'][$key]);
        }
        $mapObj['markers'] = array_values($mapObj['markers']); // 'reindex' array
      }
      // Maps that take markers from site visitors (PRO "Add markers from the front end"): their markers can't run
      // script on the page. Markers of the other maps come from the site's own editors and are printed as saved.
      if ($visitorMarkers || !empty($mapObj['params']['frontend_add_markers'])) {
        $mapObj['markers'] = $this->_neutralizeMarkersForOutput($mapObj['markers']);
      }
    }
    if (empty($mapObj['params']['map_display_mode'])) {
      $mapObj['params']['map_display_mode'] = 'map';
    }
    if ($mapMarkersGroupsList) {
      $mapObj['marker_groups'] = frameUms::_()->getModule('marker_groups')->getModel()->getMarkerGroupsByIds($mapMarkersGroupsList);
    }

    if (isset($mapObj['params']['markers_list_type']) && !empty($mapObj['params']['markers_list_type'])) {
      frameUms::_()->getModule('templates')->loadFontAwesome();
    }

    $mapObj['params']['markers_list_type'] = isset($params['markers_list_type']) ? $this->_cleanShortcodeParam('markers_list_type', $params['markers_list_type']) : (isset($mapObj['params']['markers_list_type']) && !empty($mapObj['params']['markers_list_type']) ? $mapObj['params']['markers_list_type'] : '');
    $mapObj = dispatcherUms::applyFilters('mapDataRender', $mapObj);
    $mapObj['params']['ss_html'] = $this->generateSocialSharingHtml($mapObj);

    $this->connectMapsAssets($mapObj);

    // for Membership activity Map add window
    if (!empty($params['membership-integrating'])) {
      $this->assign('mbsIntegrating', $params['id']);
      $mapObj['mbs_presets'] = 1;
    }
    // for Membership activity draw post
    if (!empty($params['membership-id'])) {
      $this->assign('mbsMapId', $params['membership-id']);
      if (!empty($params['membership-params'])) {
        $this->assign('mbsMapInfo', json_encode($params['membership-params']));
      }
      $mapObj['mbs_created'] = 1;
    }

    frameUms::_()->addScript('frontend.maps', $this->getModule()->getModPath() . 'js/frontend.maps.js', ['jquery', 'commonUms', 'coreUms', 'ums.core.maps', 'ums.core.marker'], false, true);
    $this->addMapData(dispatcherUms::applyFilters('mapDataToJs', $mapObj));

    $this->assign('markersDisplayType', $mapObj['params']['markers_list_type']);
    $this->assign('currentMap', $mapObj);
    $res = '';
    if (!in_array($mapObj['view_id'], $this->_mapStyles)) {
      $res .= $this->addMapStyles($mapObj);
    }
    return $res . parent::getInlineContent('mapsDrawMap') . $this->getInlineMapDataJs($mapObj);
  }

  /**
   * Front end, maps with visitor markers: marker descriptions and links can't run script (on* attributes, javascript: links).
   * The stored markers are not changed; everything else in the description is printed as before.
   */
  private function _neutralizeMarkersForOutput($markers)
  {
    if (empty($markers) || !is_array($markers)) {
      return $markers;
    }
    foreach ($markers as $key => $marker) {
      if (!empty($marker['description']) && is_string($marker['description'])) {
        $markers[$key]['description'] = utilsUms::neutralizeActiveHtml($marker['description']);
      }
      if (!empty($marker['params']['marker_link_src']) && utilsUms::isScriptUrl($marker['params']['marker_link_src'])) {
        $markers[$key]['params']['marker_link'] = 0;
        $markers[$key]['params']['marker_link_src'] = '';
      }
    }
    return $markers;
  }
  private function getInlineMapDataJs($mapObj)
  {
    $jsonOptions = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $mapJson = function_exists('wp_json_encode') ? wp_json_encode($mapObj, $jsonOptions) : json_encode($mapObj, $jsonOptions);
    if (empty($mapJson)) {
      return '';
    }
    return '<script type="text/javascript">(function(){var mapData=' .
      $mapJson .
      ';window.umsAllMapsInfo=window.umsAllMapsInfo||[];window.umsAllMapsInfo.push(mapData);if(typeof window.umsWaitForFrontendMaps==="function"){window.umsWaitForFrontendMaps();}else if(typeof window.umsInitPendingMaps==="function"){window.umsInitPendingMaps();}}());</script>';
  }
  public function applyShortcodeHtmlParams($mapObj, $params)
  {
    //Add support shortcode data-tables-by-supsystic and other shortcodes START
    $address = $mapObj['params']['map_center']['address'];
    if (strpos($address, '[') !== false && strpos($address, ']') !== false) {
      ob_start();
      $address = do_shortcode($address);
      ob_get_clean();
      if (strpos($address, 'supsystic-table') !== false) {
        preg_match('/data-original-value="(.*?)"/', $address, $match);
        $address = !empty($match[1]) ? $match[1] : '';
      }
      $mapObj['params']['map_center']['address'] = $address;
      $remoteUrl = 'https://nominatim.openstreetmap.org/search?q=' . $address . '&format=json&polygon=0&addressdetails=1';
      $remoteGet = wp_remote_get($remoteUrl);
      if (!empty($remoteGet) && !is_wp_error($remoteGet) && !empty($remoteGet['body'])) {
        $remoteGet = json_decode($remoteGet['body']);
        $addressLat = !empty($remoteGet[0]->lat) ? $remoteGet[0]->lat : '';
        $addressLon = !empty($remoteGet[0]->lon) ? $remoteGet[0]->lon : '';
        $mapObj['params']['map_center']['coord_x'] = $addressLat;
        $mapObj['params']['map_center']['coord_y'] = $addressLon;
      }
    }
    //Add support shortcode data-tables-by-supsystic and other shortcodes END
    foreach ($this->_shortCodeHtmlParams as $code) {
      if (isset($params[$code])) {
        if (in_array($code, $this->_paramsCanNotBeEmpty) && empty($params[$code])) {
          continue;
        }
        $mapObj['html_options'][$code] = $this->_cleanShortcodeParam($code, $params[$code]);
      }
    }
    return $mapObj;
  }
  /**
   * Values of shortcode attributes are written by everybody who can write posts, and WordPress turns \x3c in them into "<".
   * They get into HTML attributes, styles and scripts of the page: they can't open a tag, and the ones used in styles can't
   * add rules.
   */
  private function _cleanShortcodeParam($code, $value)
  {
    if (is_array($value)) {
      foreach ($value as $k => $v) {
        $value[$k] = $this->_cleanShortcodeParam($code, $v);
      }
      return $value;
    }
    if (!is_string($value)) {
      return $value;
    }
    if (in_array($code, $this->_shortCodeHtmlParams, true) || preg_match('/_(?:color|size|units|width|height|dimension)$|^slider_simple_table_width_/', $code)) {
      return str_replace(['{', '}', '<', '>', ';', '@', '\\', '"', "'", '/*'], '', $value);
    }
    return str_replace(['<', '>', '"'], ['&lt;', '&gt;', '&quot;'], $value);
  }
  public function applyShortcodeMapParams($mapObj, $params)
  {
    $shortCodeMapParams = $this->getModel()->getParamsList();

    if (isset($params['map_center']) && is_string($params['map_center'])) {
      if (strpos($params['map_center'], ';')) {
        $centerXY = array_map('trim', explode(';', $params['map_center']));
        $params['map_center'] = [
          'coord_x' => $centerXY[0],
          'coord_y' => $centerXY[1],
        ];
      } elseif (is_numeric($params['map_center'])) {
        // Map center - is coords of one of it's marker
        $params['map_center'] = (int) trim($params['map_center']);
        $found = false;

        if (!empty($mapObj['markers'])) {
          foreach ($mapObj['markers'] as $marker) {
            if ($marker['id'] == $params['map_center']) {
              $params['map_center'] = [
                'coord_x' => $marker['coord_x'],
                'coord_y' => $marker['coord_y'],
              ];
              $found = true;
              break;
            }
          }
        }
        // If no marker with such ID were found - just unset it to prevent map broke
        if (!$found) {
          unset($params['map_center']);
        }
      } else {
        // If it is set, but not valid - just unset it to not break user map
        unset($params['map_center']);
      }
    }
    foreach ($shortCodeMapParams as $code) {
      if (isset($params[$code])) {
        if (in_array($code, $this->_paramsCanNotBeEmpty) && empty($params[$code])) {
          continue;
        }
        // Lists (KML files) come only from the map itself
        if (!is_array($params[$code]) && (0 === strpos($code, 'kml_') || (isset($mapObj['params'][$code]) && is_array($mapObj['params'][$code])))) {
          continue;
        }
        $mapObj['params'][$code] = $this->_cleanShortcodeParam($code, $params[$code]);
      }
    }
    return $mapObj;
  }
  public function addMapDataToJs()
  {
    frameUms::_()->addJSVar('frontend.maps', 'umsAllMapsInfo', self::$_mapsData);
  }
  public function getDisplayColumns()
  {
    if (empty($this->_displayColumns)) {
      $this->_displayColumns = [
        'id' => ['label' => __('ID'), 'db' => 'id'],
        'title' => ['label' => __('Title'), 'db' => 'title'],
        'list_html_options' => ['label' => __('Html options'), 'db' => 'html_options'],
        'list_markers' => ['label' => __('Markers'), 'db' => 'markers'],
        'operations' => ['label' => __('Operations'), 'db' => 'operations'],
      ];
    }
    return $this->_displayColumns;
  }
  public function getListMarkers($map)
  {
    $this->assign('map', $map);
    return parent::getContent('mapsListMarkers');
  }
  public function getListOperations($map)
  {
    $this->assign('map', $map);
    $this->assign('editLink', $this->getModule()->getEditMapLink($map['id']));
    return parent::getContent('mapsListOperations');
  }
  public function getTabContent()
  {
    $list = $this->getModel()->getAdminListPage();
    frameUms::_()->addScript('admin.maps.list', $this->getModule()->getModPath() . 'js/admin.maps.list.js', ['jquery'], UMS_VERSION_PLUGIN . '-native-list-1');
    frameUms::_()->addJSVar('admin.maps.list', 'umsMapListConfig', [
      'listUrl' => uriUms::mod('maps', 'getAdminListPage', ['reqType' => 'ajax']),
      'removeUrl' => uriUms::mod('maps', 'removeGroup', ['reqType' => 'ajax']),
      'cloneUrl' => uriUms::mod('maps', 'cloneMapGroup', ['reqType' => 'ajax']),
      'nonce' => wp_create_nonce('ums_nonce'),
      'initial' => [
        'page' => $list['page'],
        'perPage' => $list['perPage'],
        'sort' => $list['sort'],
        'dir' => $list['dir'],
        'recordsTotal' => $list['recordsTotal'],
      ],
      'labels' => [
        'of' => __('of', UMS_LANG_CODE),
        'maps' => __('maps', UMS_LANG_CODE),
        'confirmDelete' => __('Delete selected maps?', UMS_LANG_CODE),
        'confirmClone' => __('Clone selected maps?', UMS_LANG_CODE),
        'requestFailed' => __('The request failed. Please try again.', UMS_LANG_CODE),
        'deleted' => __('Maps deleted.', UMS_LANG_CODE),
        'cloned' => __('Maps cloned.', UMS_LANG_CODE),
      ],
    ]);
    frameUms::_()->addStyle('admin.maps.list', $this->getModule()->getModPath() . 'css/admin.maps.list.css', [], UMS_VERSION_PLUGIN . '-native-list-1');

    $this->assign('addNewLink', frameUms::_()->getModule('options')->getTabUrl('maps_add_new'));
    $this->assign('list', $list);
    return parent::getContent('mapsAdmin');
  }
  public function getAdminListRows($maps)
  {
    $this->assign('maps', $maps);
    return parent::getContent('mapsAdminListRows');
  }
  public function getEditMap($id = 0)
  {
    $editMap = $id ? true : false;
    $isPro = frameUms::_()->getModule('supsystic_promo')->isPro();

    // TODO: Add possibility to get engine - from map params
    $engine = $defEngine = frameUms::_()->getModule('options')->get('def_engine');
    /*$engineFromReq = reqUms::getVar('ums_engine');
        if(!empty($engineFromReq)) {
            $defEngine = $engineFromReq;
        }*/
    //$gMapApiParams = array('language' => '');
    $markerLists = $this->getModule()->getMarkerLists();
    $positionsList = $this->getModule()->getControlsPositions();
    $isContactFormsInstalled = utilsUms::classExists('frameCfs');

    $allStylizationsList = $this->getModule()->getStylizationsList();
    $stylizationsForSelect = ['none' => __('None', UMS_LANG_CODE)];

    foreach ($allStylizationsList as $styleName => $json) {
      $stylizationsForSelect[$styleName] = $styleName; // JSON data will be attached on js side
    }
    frameUms::_()->getModule('templates')->loadJqGrid();
    frameUms::_()->addScript('jquery-ui-sortable');
    frameUms::_()->addScript('wp.tabs', UMS_JS_PATH . 'wp.tabs.js');
    frameUms::_()->addScript('admin.maps.edit', $this->getModule()->getModPath() . 'js/admin.maps.edit.js', [], UMS_VERSION_PLUGIN . '-ed-1');
    frameUms::_()->addScript('admin.marker.edit', frameUms::_()->getModule('marker')->getModPath() . 'js/admin.marker.edit.js', [], UMS_VERSION_PLUGIN . '-mk-2');

    frameUms::_()->addStyle('admin.maps', $this->getModule()->getModPath() . 'css/admin.maps.css');
    // The editor layout (group tabs, search, cards, switches); only the look, the fields stay as they are
    frameUms::_()->addStyle('admin.maps.edit-ui', $this->getModule()->getModPath() . 'css/admin.maps.edit-ui.css', [], UMS_VERSION_PLUGIN . '-ed-1');
    frameUms::_()->addScript('admin.maps.edit-ui', $this->getModule()->getModPath() . 'js/admin.maps.edit-ui.js', ['jquery'], UMS_VERSION_PLUGIN . '-ed-1');
    frameUms::_()->addJSVar('admin.maps.edit-ui', 'umsEditUi', $this->getEditUiTexts());

    frameUms::_()->addJSVar('admin.maps.edit', 'umsMapShortcode', UMS_SHORTCODE);
    frameUms::_()->addJSVar('admin.maps.edit', 'umsAllStylizationsList', $allStylizationsList);
    frameUms::_()->addJSVar('admin.maps.edit', 'umsMapsListUrl', frameUms::_()->getModule('options')->getTabUrl('maps'));

    // jqGrid tables urls
    $umsMarkersTblDataUrl = uriUms::mod('marker', 'getListForTbl', ['reqType' => 'ajax', 'map_id' => $id, '_wpnonce' => wp_create_nonce('ums_nonce')]);
    frameUms::_()->addJSVar('admin.maps.edit', 'umsMarkersTblDataUrl', $umsMarkersTblDataUrl);
    frameUms::_()->addJSVar('admin.marker.edit', 'umsMarkersTblDataUrl', $umsMarkersTblDataUrl);

    /*if($isPro) {
            $umsShapesTblDataUrl =  uriUms::mod('shape', 'getListForTbl', array('reqType' => 'ajax', 'map_id' => $id));
            frameUms::_()->addJSVar('admin.maps.edit', 'umsShapesTblDataUrl', $umsShapesTblDataUrl);
            frameUms::_()->addJSVar('admin.shape.edit', 'umsShapesTblDataUrl', $umsShapesTblDataUrl);
        }*/
    $map = [];
    if ($editMap) {
      $map = $this->getModel()->getMapById($id);
      $engine = empty($map['engine']) ? $defEngine : $map['engine'];
      //$gMapApiParams = $map['params'];
      $mapMarkersGroupsList = [];
      $mapMarkersGroups = [];

      if ($map['markers'] && !empty($map['markers'])) {
        foreach ($map['markers'] as $marker) {
          if ($marker['marker_group_id']) {
            if (in_array($marker['marker_group_id'], $mapMarkersGroupsList)) {
              continue;
            }
            array_push($mapMarkersGroupsList, $marker['marker_group_id']);
          }
        }
      }
      if ($mapMarkersGroupsList) {
        $allMarkerGroupsList = frameUms::_()->getModule('marker_groups')->getModel()->getAllMarkerGroups();

        foreach ($allMarkerGroupsList as $group) {
          if (in_array($group['id'], $mapMarkersGroupsList)) {
            array_push($mapMarkersGroups, $group);
          }
        }
        $map['marker_groups'] = $mapMarkersGroups;
      }

      $this->assign('map', $map);

      frameUms::_()->addJSVar('admin.maps.edit', 'umsMainMap', $map);
    } else {
      // Only a known engine key may come from the request (it is reflected into the form).
      $engineFromReq = (string) reqUms::getVar('ums_engine');
      if ($engineFromReq !== '' && array_key_exists($engineFromReq, $this->getModule()->getEngines())) {
        $this->assign('engineFromReq', $engineFromReq);
      }
    }

    $this->connectMapsAssets($map, true);

    $this->assign('engineOpts', $this->_getEngineOpts($engine));
    $this->assign('editMap', $editMap);
    $this->assign('isPro', $isPro);
    $this->assign('icons', frameUms::_()->getModule('icons')->getModel()->getIcons());
    $this->assign('countries', $this->getModule()->getCountriesList());
    $this->assign('stylizationsForSelect', $stylizationsForSelect);
    $this->assign('positionsList', $positionsList);
    $this->assign('mainLink', frameUms::_()->getModule('supsystic_promo')->getMainLink());
    $this->assign('markerLists', $markerLists);
    $this->assign(
      'markerGroupsForSelect',
      frameUms::_()
        ->getModule('marker_groups')
        ->getModel()
        ->getMarkerGroupsForSelect(['0' => __('None', UMS_LANG_CODE)]),
    );
    $this->assign('viewId', $editMap ? $map['view_id'] : 'preview_id_' . mt_rand(1, 9999));
    $this->assign('promoModPath', frameUms::_()->getModule('supsystic_promo')->getModPath());

    if ($isContactFormsInstalled) {
      frameUms::_()->addJSVar('admin.maps.edit', 'umsContactFormEditUrl', frameCfs::_()->getModule('options')->getTabUrl('forms_edit'));
      $this->assign('contactFormsForSelect', $this->getAllContactForms());
    }
    $this->assign('isContactFormsInstalled', $isContactFormsInstalled);

    $membershipModule = frameUms::_()->getModule('membership');
    if ($membershipModule) {
      $membershipModel = $membershipModule->getModel('membership_presets');
      if (!$membershipModel) {
        $this->assign('membershipPluginError', __('Error inside google maps plugin.', UMS_LANG_CODE));
      } elseif ($membershipModel->isPluginActive() === null) {
        $this->assign('pluginInstallUrl', $membershipModel->getPluginInstallUrl());
      } elseif (!$membershipModel->isPluginActive()) {
        $this->assign('membershipPluginError', __('To use this feature, You need to reactivate your Ultimate Maps by Supsystic plugin.'), UMS_LANG_CODE);
      } else {
        $this->assign('canUseMembershipFeature', 1);
      }
    } else {
      $this->assign('membershipPluginError', __('To use this feature, You need to reactivate your Ultimate Maps by Supsystic plugin.'), UMS_LANG_CODE);
    }

    $this->assign('addProElementAttrs', $isPro ? '' : ' title="' . esc_html(__("This option is available in <a target='_blank' href='%s'>PRO version</a> only, you can get it <a target='_blank' href='%s'>here.</a>", UMS_LANG_CODE)) . '"');
    $this->assign('addProElementClass', $isPro ? '' : 'supsystic-tooltip umsProOpt');
    $isCustSearchAndMarkersPeriodAvailable = true;
    if ($isPro) {
      // It's not available for old PRO
      $isCustSearchAndMarkersPeriodAvailable = false;
      if (frameUms::_()->getModule('custom_controls') && method_exists(frameUms::_()->getModule('custom_controls'), 'isCustSearchAndMarkersPeriodAvailable') && frameUms::_()->getModule('custom_controls')->isCustSearchAndMarkersPeriodAvailable()) {
        $isCustSearchAndMarkersPeriodAvailable = true;
      }
    }
    $this->assign('isCustSearchAndMarkersPeriodAvailable', $isCustSearchAndMarkersPeriodAvailable);
    $this->assign('enginesForSelect', $this->getModule()->getEnginesForSelect());
    $this->assign('defEngine', $defEngine);
    $this->assign('engine', $engine);

    $promoData = frameUms::_()->getModule('supsystic_promo')->addPromoMapTabs();
    //$this->assign('promoData', frameUms::_()->getModule('supsystic_promo')->addPromoMapTabs());

    $this->assign('tabs', [
      'umsMapTab' => [
        'label' => __('Map', UMS_LANG_CODE),
        'icon' => 'fa-globe',
        'content' => parent::getContent('mapsEditMap'),
      ],
      'umsMarkerTab' => [
        'label' => __('Markers', UMS_LANG_CODE),
        'icon' => 'fa-map-marker',
        'btns' => [['id' => 'umsAddNewMarkerBtn', 'label' => __('New', UMS_LANG_CODE)]],
        'content' => parent::getContent('mapsEditMarkers'),
      ],
      // Those 2 - for future ;)
      'umsShapeTab' => [
        'label' => __('Shapes', UMS_LANG_CODE),
        'icon' => 'fa-cubes',
        'btns' => [['id' => 'umsAddNewShapeBtn', 'classes' => 'umsProOpt', 'label' => __('New', UMS_LANG_CODE)]],
        'content' =>
          $isPro && frameUms::_()->getModule('shape')
            ? frameUms::_()
              ->getModule('shape')
              ->getView()
              ->getEditShapes([
                'editMap' => $editMap,
                'map' => $map,
                'id' => $id,
              ])
            : $promoData['umsShapeTab']['content'],
      ],
      /*'umsHeatmapTab' => array(
                'label' => __('Heatmap Layer', UMS_LANG_CODE),
                'icon' => 'fa-map',
                'content' => parent::getContent('mapsEditHeatmap'),
            ),*/
    ]);
    return parent::getContent('mapsEdit');
  }
  /**
   * Texts of the editor layout (admin.maps.edit-ui.js): groups, cards and the PRO notes of the free version.
   */
  public function getEditUiTexts()
  {
    return [
      'proUrl' => frameUms::_()->getModule('supsystic_promo')->getMainLink(),
      'readMore' => __('Read more', UMS_LANG_CODE),
      'groups' => __('Settings groups', UMS_LANG_CODE),
      'search' => __('Search settings', UMS_LANG_CODE),
      'noMatch' => __('No settings match your search.', UMS_LANG_CODE),
      'group_basics' => __('Basics', UMS_LANG_CODE),
      'group_view' => __('Center & Zoom', UMS_LANG_CODE),
      'group_controls' => __('Controls', UMS_LANG_CODE),
      'group_look' => __('Look', UMS_LANG_CODE),
      'group_markers' => __('Markers', UMS_LANG_CODE),
      'group_layers' => __('Layers', UMS_LANG_CODE),
      'group_info' => __('Info window', UMS_LANG_CODE),
      'group_more' => __('More', UMS_LANG_CODE),
      'card_general' => __('Name and size', UMS_LANG_CODE),
      'cardDesc_general' => __('How the map is called and how much room it takes on the page.', UMS_LANG_CODE),
      'card_controls' => __('Navigation and gestures', UMS_LANG_CODE),
      'cardDesc_controls' => __('What visitors can do with the map: zoom buttons, dragging, the mouse wheel.', UMS_LANG_CODE),
      'card_view' => __('Center and zoom', UMS_LANG_CODE),
      'cardDesc_view' => __('Where the map opens and how close visitors can zoom.', UMS_LANG_CODE),
      'card_look' => __('Map look', UMS_LANG_CODE),
      'cardDesc_look' => __('The tiles of the map: streets, terrain, satellite and more.', UMS_LANG_CODE),
      'card_markers' => __('Markers on the map', UMS_LANG_CODE),
      'cardDesc_markers' => __('Descriptions on hover and groups of close markers.', UMS_LANG_CODE),
      'card_list' => __('Markers list', UMS_LANG_CODE),
      'cardDesc_list' => __('A slider or a table of all markers under or beside the map.', UMS_LANG_CODE),
      'card_kml' => __('KML layers', UMS_LANG_CODE),
      'cardDesc_kml' => __('Routes, areas and points from KML files over the map.', UMS_LANG_CODE),
      'card_poi' => __('Points of interest', UMS_LANG_CODE),
      'cardDesc_poi' => __('Hide hotels, fuel stations and other places of the base map.', UMS_LANG_CODE),
      'card_visitors' => __('Markers from visitors', UMS_LANG_CODE),
      'cardDesc_visitors' => __('Visitors add their own markers to the map from the page.', UMS_LANG_CODE),
      'card_infownd' => __('Info window', UMS_LANG_CODE),
      'cardDesc_infownd' => __('The popup with the marker or shape description.', UMS_LANG_CODE),
      'card_marker' => __('Marker', UMS_LANG_CODE),
      'cardDesc_marker' => __('The name and the text of the popup.', UMS_LANG_CODE),
      'card_place' => __('Icon and location', UMS_LANG_CODE),
      'cardDesc_place' => __('The pin, its place on the map and its categories.', UMS_LANG_CODE),
      'card_behaviour' => __('On click and hover', UMS_LANG_CODE),
      'cardDesc_behaviour' => __('What happens when visitors click or point at the marker.', UMS_LANG_CODE),
      'card_period' => __('Show between dates', UMS_LANG_CODE),
      'cardDesc_period' => __('The marker appears on the map only for the dates you set.', UMS_LANG_CODE),
      'card_shape' => __('Shape', UMS_LANG_CODE),
      'cardDesc_shape' => __('Pick a type to draw a new shape, or edit the chosen one.', UMS_LANG_CODE),
      'card_shapeLook' => __('Look and description', UMS_LANG_CODE),
      'cardDesc_shapeLook' => __('Lines, fill and the text of the popup.', UMS_LANG_CODE),
      'card_points' => __('Points', UMS_LANG_CODE),
      'cardDesc_points' => __('Type an address or coordinates, or click the map to add points.', UMS_LANG_CODE),
      'pro_markers_list' => __('Photo sliders and a searchable table of your locations next to the map are in Ultimate Maps PRO.', UMS_LANG_CODE),
      'pro_kml' => __('KML layers from a file or a link, with their points imported as markers, are in Ultimate Maps PRO.', UMS_LANG_CODE),
      'pro_hide_poi' => __('Hiding the points of interest of the base map is in Ultimate Maps PRO.', UMS_LANG_CODE),
      'pro_frontend_markers' => __('Letting visitors add markers from the page, with limits and categories, is in Ultimate Maps PRO.', UMS_LANG_CODE),
      'pro_marker_period' => __('Showing a marker only between two dates is in Ultimate Maps PRO.', UMS_LANG_CODE),
    ];
  }
  public function getAllContactForms()
  {
    $formsList = [];
    $forms = frameCfs::_()->getModule('forms')->getModel()->getSimpleList('original_id != 0 AND ab_id = 0');

    if ($forms) {
      foreach ($forms as $f) {
        $formsList[$f['id']] = $f['label'];
      }
    }
    return $formsList;
  }

  public function connectMapsAssets($map, $forAdminArea = false, $params = [])
  {
    /*$map['params']['language'] = isset($map['params']['language']) && !empty($map['params']['language'])
                ? $map['params']['language']
                : utilsUms::getLangCode2Letter();*/

    frameUms::_()->addScript('ums.core.maps', $this->getModule()->getModPath() . 'js/core.maps.js');
    frameUms::_()->addScript('ums.core.marker', frameUms::_()->getModule('marker')->getModPath() . 'js/core.marker.js');

    $defEngine = frameUms::_()->getModule('options')->get('def_engine');
    $engine = !empty($map) && !empty($map['engine']) ? $map['engine'] : $defEngine;
    if ($params && isset($params['force_engine'])) {
      $engine = $params['force_engine'];
    }

    $fullEngine = $this->_getMapsFullEngine($engine);
    $engine = $this->_getMapsEngine($engine);

    $this->_connectApiAssets($engine, $fullEngine, $map, $forAdminArea);
    frameUms::_()->addScript('ums_' . $engine . '.core.maps', $this->getModule()->getModPath() . 'js/engines/core.' . $engine . '.js');
    frameUms::_()->addScript('ums_' . $engine . '.core.marker', frameUms::_()->getModule('marker')->getModPath() . 'js/engines/core.' . $engine . '.marker.js', [], UMS_VERSION_PLUGIN . '-mk-2');

    // Connect markers clusterization assets
    if ((!empty($map) && (isset($map['params']['marker_clasterer']) && $map['params']['marker_clasterer'] != 'none')) || $forAdminArea || ($params && isset($params['add_clasterer']))) {
      $this->_connectMarkerClusterAssets($engine);
    }
    frameUms::_()->addStyle('core.maps', $this->getModule()->getModPath() . 'css/core.maps.css');

    dispatcherUms::doAction('afterConnectMapAssets', $map, $forAdminArea);
  }

  /**
   * Builder previews (Elementor editor, block editor) get map HTML without a page load. Nothing of the maps is loaded
   * up front: the page gets the list of the scripts and styles of each map, and js/builder.preview.js loads the list of
   * a map only when that map shows up. A page without maps loads nothing more.
   * @return array ['assets' => [['t' => js|css, 'h', 'src', 'data', 'before', 'after'], ...], 'maps' => [map id => [asset index, ...]], 'all' => [...]]
   */
  public function getBuilderPreviewAssets()
  {
    $wpScripts = wp_scripts();
    $wpStyles = wp_styles();
    $maps = frameUms::_()->getModule('maps')->getModel()->getAllMaps();
    if (empty($maps)) {
      $maps = [[]];
    }
    $res = ['assets' => [], 'maps' => [], 'all' => []];
    $index = [];
    foreach ($maps as $map) {
      $queued = ['css' => $wpStyles->queue, 'js' => $wpScripts->queue];
      frameUms::_()->getModule('templates')->loadCoreJs(true);
      $this->connectMapsAssets($map);
      frameUms::_()->addScript('frontend.maps', $this->getModule()->getModPath() . 'js/frontend.maps.js', ['jquery', 'commonUms', 'coreUms', 'ums.core.maps', 'ums.core.marker'], false, true);
      $list = [];
      foreach (['css' => $wpStyles, 'js' => $wpScripts] as $type => $deps) {
        $added = array_values(array_diff($deps->queue, $queued[$type]));
        // Only listed: nothing of it is printed on the page
        $deps->dequeue($added);
        foreach ($this->_builderPreviewOrder($deps, $added) as $handle) {
          $key = $type . ':' . $handle;
          if (!isset($index[$key])) {
            $asset = $this->_builderPreviewAsset($deps, $handle, $type);
            $index[$key] = $asset ? count($res['assets']) : -1;
            if ($asset) {
              $res['assets'][] = $asset;
            }
          }
          if ($index[$key] >= 0) {
            $list[] = $index[$key];
          }
        }
      }
      $res['maps'][isset($map['id']) ? (int) $map['id'] : 0] = $list;
      $res['all'] = array_values(array_unique(array_merge($res['all'], $list)));
    }
    return $res;
  }
  /**
   * Handles with their dependencies first, in the order WordPress would print them.
   */
  private function _builderPreviewOrder($deps, $handles, &$seen = [])
  {
    $out = [];
    foreach ($handles as $handle) {
      if (isset($seen[$handle]) || !isset($deps->registered[$handle])) {
        continue;
      }
      $seen[$handle] = true;
      $out = array_merge($out, $this->_builderPreviewOrder($deps, (array) $deps->registered[$handle]->deps, $seen), [$handle]);
    }
    return $out;
  }
  /**
   * One script or style for the builder preview list: its URL (as WordPress builds it) and its inline code.
   */
  private function _builderPreviewAsset($deps, $handle, $type)
  {
    $obj = $deps->registered[$handle];
    $isJs = $type === 'js';
    $data = $isJs ? $deps->get_data($handle, 'data') : '';
    $before = $isJs ? $deps->get_data($handle, 'before') : [];
    $after = $deps->get_data($handle, 'after');
    $src = $obj->src;
    if ($src) {
      if (!preg_match('|^(https?:)?//|', $src) && !($deps->content_url && strpos($src, $deps->content_url) === 0)) {
        $src = $deps->base_url . $src;
      }
      $ver = $obj->ver === null ? '' : ($obj->ver ? $obj->ver : $deps->default_version);
      if ($ver !== '' && $ver !== false) {
        $src = add_query_arg('ver', $ver, $src);
      }
      $src = esc_url_raw(apply_filters($isJs ? 'script_loader_src' : 'style_loader_src', $src, $handle));
    } elseif (!$data && empty($before) && empty($after)) {
      return null; // a group handle like "jquery": its dependencies carry the files
    }
    return [
      't' => $type,
      'h' => $handle,
      'src' => $src ? $src : '',
      'data' => is_string($data) ? $data : '',
      'before' => is_array($before) ? implode("\n", array_filter($before, 'is_string')) : '',
      'after' => is_array($after) ? implode("\n", array_filter($after, 'is_string')) : '',
    ];
  }
  public function generateSocialSharingHtml($map)
  {
    $res = '';
    $socialSharingHtml = apply_filters('supsystic_maps_sm_html', '', $map);

    if (!empty($socialSharingHtml)) {
      $res = $socialSharingHtml;
    }

    return $res;
  }

  private function _getEngineOpts($engine)
  {
    $modes = [];
    $fullEngine = $this->_getMapsFullEngine($engine);
    $leafletEngine = $this->_getMapsEngine($fullEngine);
    switch ($fullEngine) {
      case 'bing':
        $modes = [
          'navigation_bar_mode' => [
            'compact' => __('Compact', UMS_LANG_CODE),
            'default' => __('Default', UMS_LANG_CODE),
            'minified' => __('Minified', UMS_LANG_CODE),
            //'none' => __('None', UMS_LANG_CODE),
          ],
          'map_type' => [
            'aerial' => __('Aerial', UMS_LANG_CODE),
            'canvasDark' => __('Canvas Dark', UMS_LANG_CODE),
            'canvasLight' => __('Canvas Light', UMS_LANG_CODE),
            'birdseye' => __('Birdseye', UMS_LANG_CODE),
            'grayscale' => __('Grayscale', UMS_LANG_CODE),
            // This two are not working propertly somehow
            //'mercator' => 'mercator', 'ordnanceSurvey' => 'ordnanceSurvey',
            'road' => __('Road', UMS_LANG_CODE),
            'streetside' => __('Street side', UMS_LANG_CODE),
          ],
          'hide_poi' => true,
          'map_stylization' => false, // :)
        ];
        break;
      case 'l-mapbox':
        $modes = [];
        break;
      case 'l-thunderforest':
        $modes = [];
        break;
      case 'l-maptiles':
        $modes = [];
        break;
      case 'leaflet':
        $modes = [];
        break;
    }
    // Apply common styles
    if ($leafletEngine == 'leaflet') {
      $mapLeafletTypes = $this->_getMapLeaFletTypesForSelect($fullEngine);
      $typesForSelect = [];
      foreach ($mapLeafletTypes as $t => $tD) {
        $typesForSelect[$t] = is_array($tD) ? $tD['label'] : $tD;
      }
      $modes = array_merge($modes, [
        'navigation_bar_mode' => [
          'full' => __('Full (Zoom + Scale)', UMS_LANG_CODE),
          'zoom_only' => __('Zoom Only', UMS_LANG_CODE),
          'scale_only' => __('Scale Only', UMS_LANG_CODE),
          'none' => __('None', UMS_LANG_CODE),
        ],
        'map_type' => $typesForSelect,
        'map_stylization' => false,
      ]);
    }
    return $modes;
  }
  private function _getMapLeaFletTypesForSelect($engine)
  {
    $types = $this->_getMapLeaFletTypes($engine);
    foreach ($types as $typeUrl => $typeData) {
      if (strpos($typeUrl, 'basemaps.cartocdn.com') !== false) {
        unset($types[$typeUrl]);
      }
    }
    return $types;
  }
  // TODO: Move all those provider map types data detection here
  private function _getMapLeaFletTypes($engine)
  {
    $types = [];
    switch ($engine) {
      case 'l-mapbox':
        $types = [
          'streets-v11' => ['label' => __('Streets', UMS_LANG_CODE), 'attr' => 'В© <a href="https://www.mapbox.com/">Mapbox</a> | В© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'],
          'outdoors-v11' => __('Outdoors', UMS_LANG_CODE),
          'light-v10' => __('Light', UMS_LANG_CODE),
          'dark-v10' => __('Dark', UMS_LANG_CODE),
          'satellite-v9' => __('Satellite', UMS_LANG_CODE),
          // 'mapbox.terrain-rgb' => __('Terrain RGB', UMS_LANG_CODE),
        ];
        break;
      case 'l-thunderforest':
        $types = [
          'cycle' => ['label' => __('OpenCycleMap', UMS_LANG_CODE), 'attr' => 'В© <a href="http://www.thunderforest.com/">Thunderforest</a> | В© <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'],
          'transport' => __('Transport', UMS_LANG_CODE),
          'landscape' => __('Landscape', UMS_LANG_CODE),
          'outdoors' => __('Outdoors', UMS_LANG_CODE),
          'transport-dark' => __('Transport Dark', UMS_LANG_CODE),
          'spinal-map' => __('Spinal Map', UMS_LANG_CODE),
          'pioneer' => __('Pioneer', UMS_LANG_CODE),
          'mobile-atlas' => __('Mobile Atlas', UMS_LANG_CODE),
          'neighbourhood' => __('Neighbourhood', UMS_LANG_CODE),
        ];
        break;
      case 'leaflet':
        $osmAttr = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
        $cartoAttr = $osmAttr . ' &copy; <a href="https://carto.com/">CARTO</a>';
        $esriAttr = 'Tiles &copy; Esri';
        $openFreeMapAttr = '<a href="https://openfreemap.org/">OpenFreeMap</a> | &copy; <a href="https://www.openmaptiles.org/">OpenMapTiles</a> | ' . $osmAttr;
        $openMapsTopoAttr = '<a href="https://github.com/sletuffe/OpenTopoMap">&copy; OpenTopoMap-R</a> <a href="https://openmaps.fr/donate">Donation</a> ' . $osmAttr;
        $openMapsHikingAttr = '<a href="https://wiki.openstreetmap.org/wiki/OpenHikingMap">&copy; OpenHikingMap</a> <a href="https://openmaps.fr/donate">Donation</a> ' . $osmAttr;
        $types = [
            'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png' => [
                'label' => __('Default', UMS_LANG_CODE),
                'attr' => $osmAttr,
            ],
            'https://tile.openstreetmap.de/{z}/{x}/{y}.png' => [
                'label' => __('OSM Germany', UMS_LANG_CODE),
                'attr' => $osmAttr,
            ],
            'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png' => [
                'label' => __('OSM Humanitarian', UMS_LANG_CODE),
                'attr' => $osmAttr,
            ],
            'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png' => [
                'label' => __('OpenTopoMap', UMS_LANG_CODE),
                'attr' => 'Map data: ' . $osmAttr . ', <a href="http://viewfinderpanoramas.org">SRTM</a> | Map style: &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)',
            ],
            'https://tileserver.memomaps.de/tilegen/{z}/{x}/{y}.png' => [
                'label' => __('OPNVKarte (Transit)', UMS_LANG_CODE),
                'attr' => 'Map <a href="https://memomaps.de/">memomaps.de</a> CC-BY-SA, map data ' . $osmAttr,
            ],
            'https://{s}.tiles.openrailwaymap.org/standard/{z}/{x}/{y}.png' => [
                'label' => __('OpenRailwayMap', UMS_LANG_CODE),
                'attr' => 'Map data: ' . $osmAttr . ' | Map style: &copy; <a href="https://www.OpenRailwayMap.org">OpenRailwayMap</a> (CC-BY-SA)',
            ],
            'openfreemap:positron' => [
                'label' => __('OpenFreeMap Positron', UMS_LANG_CODE),
                'attr' => $openFreeMapAttr,
                'layer' => 'maplibre',
                'style' => 'https://tiles.openfreemap.org/styles/positron',
            ],
            'openfreemap:bright' => [
                'label' => __('OpenFreeMap Bright', UMS_LANG_CODE),
                'attr' => $openFreeMapAttr,
                'layer' => 'maplibre',
                'style' => 'https://tiles.openfreemap.org/styles/bright',
            ],
            'openfreemap:liberty' => [
                'label' => __('OpenFreeMap Liberty', UMS_LANG_CODE),
                'attr' => $openFreeMapAttr,
                'layer' => 'maplibre',
                'style' => 'https://tiles.openfreemap.org/styles/liberty',
            ],
            'openfreemap:dark' => [
                'label' => __('OpenFreeMap Dark', UMS_LANG_CODE),
                'attr' => $openFreeMapAttr,
                'layer' => 'maplibre',
                'style' => 'https://tiles.openfreemap.org/styles/dark',
            ],
            'openfreemap:fiord' => [
                'label' => __('OpenFreeMap Fiord', UMS_LANG_CODE),
                'attr' => $openFreeMapAttr,
                'layer' => 'maplibre',
                'style' => 'https://tiles.openfreemap.org/styles/fiord',
            ],
            'https://{s}.tile-cyclosm.openstreetmap.fr/cyclosm/{z}/{x}/{y}.png' => [
                'label' => __('CyclOSM', UMS_LANG_CODE),
                'attr' => '&copy; <a href="https://www.cyclosm.org/">CyclOSM</a> | ' . $osmAttr,
            ],
            'https://tile.openmaps.fr/opentopomap/{z}/{x}/{y}.png' => [
                'label' => __('OpenMaps.fr OpenTopoMap-R', UMS_LANG_CODE),
                'attr' => $openMapsTopoAttr,
            ],
            'https://tile.openmaps.fr/openhikingmap/{z}/{x}/{y}.png' => [
                'label' => __('OpenMaps.fr OpenHikingMap', UMS_LANG_CODE),
                'attr' => $openMapsHikingAttr,
            ],
            'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png' => [
                'label' => __('CartoDB Positron', UMS_LANG_CODE),
                'attr' => $cartoAttr,
            ],
            'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png' => [
                'label' => __('CartoDB Dark Matter', UMS_LANG_CODE),
                'attr' => $cartoAttr,
            ],
            'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png' => [
                'label' => __('CartoDB Voyager', UMS_LANG_CODE),
                'attr' => $cartoAttr,
            ],
            'https://{s}.basemaps.cartocdn.com/light_nolabels/{z}/{x}/{y}{r}.png' => [
                'label' => __('CartoDB Positron No Labels', UMS_LANG_CODE),
                'attr' => $cartoAttr,
            ],
            'https://{s}.basemaps.cartocdn.com/dark_nolabels/{z}/{x}/{y}{r}.png' => [
                'label' => __('CartoDB Dark No Labels', UMS_LANG_CODE),
                'attr' => $cartoAttr,
            ],
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}' => [
                'label' => __('Esri World Street', UMS_LANG_CODE),
                'attr' => $esriAttr . ' &mdash; Source: Esri, DeLorme, NAVTEQ, USGS, Intermap, iPC, NRCAN, Esri Japan, METI, Esri China (Hong Kong), Esri (Thailand), TomTom, 2012',
            ],
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}' => [
                'label' => __('Esri World Topo', UMS_LANG_CODE),
                'attr' => $esriAttr . ' &mdash; Esri, DeLorme, NAVTEQ, TomTom, Intermap, iPC, USGS, FAO, NPS, NRCAN, GeoBase, Kadaster NL, Ordnance Survey, Esri Japan, METI, Esri China (Hong Kong)',
            ],
            'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}' => [
                'label' => __('Esri Satellite', UMS_LANG_CODE),
                'attr' => $esriAttr . ' &mdash; Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community',
            ],
            'https://server.arcgisonline.com/ArcGIS/rest/services/NatGeo_World_Map/MapServer/tile/{z}/{y}/{x}' => [
                'label' => __('Esri NatGeo', UMS_LANG_CODE),
                'attr' => $esriAttr . ' &mdash; National Geographic, Esri, DeLorme, NAVTEQ, UNEP-WCMC, USGS, NASA, ESA, METI, NRCAN, GEBCO, NOAA, iPC',
            ],
            'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}' => [
                'label' => __('Esri Gray', UMS_LANG_CODE),
                'attr' => $esriAttr . ' &mdash; Esri, DeLorme, NAVTEQ',
            ],
        ];
        break;
      case 'l-maptiles':
        $types = [
          'en' => ['label' => __('English world map', UMS_LANG_CODE), 'attr' => 'В© <a href="https://www.maptilesapi.com/">Map Tiles API</a> | В© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'],
          'es' => ['label' => __('Spanish world map', UMS_LANG_CODE), 'attr' => 'В© <a href="https://www.maptilesapi.com/">Map Tiles API</a> | В© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'],
          'fr' => ['label' => __('French world map', UMS_LANG_CODE), 'attr' => 'В© <a href="https://www.maptilesapi.com/">Map Tiles API</a> | В© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'],
        ];
        break;
    }
    return $types;
  }
}
