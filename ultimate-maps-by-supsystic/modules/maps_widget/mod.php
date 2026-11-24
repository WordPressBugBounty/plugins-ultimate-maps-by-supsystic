<?php
class maps_widgetUms extends moduleUms
{
  public function init()
  {
    parent::init();
    // Modules start on "init" priority 5, after WordPress ran "widgets_init" (init priority 1), so the hook alone never
    // registered the widget (since 1.2.x): register it right away in that case.
    if (did_action('widgets_init')) {
      $this->registerWidget();
    } else {
      add_action('widgets_init', [$this, 'registerWidget']);
    }
    // Block widget editor: only the "Ultimate Maps by Supsystic" block in the inserter, no "Legacy Widget" twin. Placed
    // widgets keep working and stay editable; the classic widget screen is not affected (.claude/fix/shared/wp-widgets-check.md)
    add_filter('widget_types_to_hide_from_legacy_widget_block', [$this, 'hideFromLegacyWidgetBlock']);
  }
  public function hideFromLegacyWidgetBlock($idBases)
  {
    if (class_exists('WP_Block_Type_Registry') && WP_Block_Type_Registry::get_instance()->is_registered('supsystic/ultimate-maps')) {
      $idBases = (array) $idBases;
      $idBases[] = 'umsmapswidget';
    }
    return $idBases;
  }
  public function registerWidget()
  {
    global $wp_widget_factory;
    register_widget('umsMapsWidget');
    // After widgets_init the factory has already set up its widgets: set up this one the same way (its saved instances too)
    if (did_action('widgets_init') && isset($wp_widget_factory->widgets['umsMapsWidget'])) {
      $wp_widget_factory->widgets['umsMapsWidget']->_register();
    }
  }
}
/**
 * Maps widget class
 */
class umsMapsWidget extends WP_Widget
{
  public function __construct()
  {
    $widgetOps = [
      'classname' => 'umsMapsWidget',
      'description' => __('Display an interactive map with markers in a sidebar or footer.', UMS_LANG_CODE),
    ];
    // The id base stays "umsMapsWidget", so widgets already placed keep working (.claude/fix/shared/wp-widgets-check.md)
    parent::__construct('umsMapsWidget', __('Ultimate Maps by Supsystic', UMS_LANG_CODE), $widgetOps);
  }
  public function widget($args, $instance)
  {
    ob_start();
    frameUms::_()->getModule('maps_widget')->getView()->displayWidget($instance);
    $html = ob_get_clean();
    if ($html === '') {
      return;
    }
    // Inside the theme's widget wrapper, like every other widget (sidebar spacing, Customizer partial refresh)
    echo isset($args['before_widget']) ? $args['before_widget'] : '';
    echo $html;
    echo isset($args['after_widget']) ? $args['after_widget'] : '';
  }
  public function form($instance)
  {
    frameUms::_()->getModule('maps_widget')->getView()->displayForm($instance, $this);
  }
  public function update($new_instance, $old_instance)
  {
    //frameUms::_()->getModule('supsystic_promo')->getModel()->saveUsageStat('map.widget.update');
    $instance = [];
    $instance['id'] = !empty($new_instance['id']) ? absint($new_instance['id']) : 0;

    foreach (['width', 'height', 'map_center', 'zoom'] as $key) {
      if (isset($new_instance[$key]) && $new_instance[$key] !== '') {
        $instance[$key] = sanitize_text_field(wp_unslash($new_instance[$key]));
      }
    }

    if (!empty($new_instance['align']) && in_array($new_instance['align'], ['left', 'center', 'right', 'none'], true)) {
      $instance['align'] = $new_instance['align'];
    }

    $instance['display_as_img'] = !empty($new_instance['display_as_img']) ? 1 : 0;
    foreach (['img_width', 'img_height'] as $key) {
      if (isset($new_instance[$key]) && $new_instance[$key] !== '') {
        $instance[$key] = absint($new_instance[$key]);
      }
    }

    return $instance;
  }
}
