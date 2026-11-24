<?php
class adminmenuUms extends moduleUms
{
  protected $_mainSlug = UMS_ADMIN_AREA_SLUG;
  private $_mainCap = 'manage_options';
  private $_menuHook = '';
  public function init()
  {
    parent::init();
    add_action('admin_menu', [$this, 'initMenu'], 9);
    add_action('admin_menu', [$this, 'markMenuGroup'], 999);
    $plugName = plugin_basename(UMS_DIR . UMS_MAIN_FILE);
  }
  public function initMenu()
  {
    $mainCap = $this->getMainCap();
    $mainSlug = dispatcherUms::applyFilters('adminMenuMainSlug', $this->_mainSlug);
    $mainMenuPageOptions = [
      'page_title' => UMS_WP_PLUGIN_NAME,
      // Sidebar label without "by Supsystic", like the other Supsystic plugins (.claude/fix/shared/adminbar-new-items.md)
      'menu_title' => __('Ultimate Maps', UMS_LANG_CODE),
      'capability' => $mainCap,
      'menu_slug' => $mainSlug,
      'function' => [frameUms::_()->getModule('options'), 'getAdminPage'],
    ];
    $mainMenuPageOptions = dispatcherUms::applyFilters('adminMenuMainOption', $mainMenuPageOptions);
    // The Supsystic icon, the same as in the other Supsystic plugins (CES menu logo; .claude/fix/shared/adminbar-new-items.md)
    $this->_menuHook = add_menu_page($mainMenuPageOptions['page_title'], $mainMenuPageOptions['menu_title'], $mainMenuPageOptions['capability'], $mainMenuPageOptions['menu_slug'], $mainMenuPageOptions['function'], UMS_IMG_PATH . 'supsystic-adminbar.png', '2.5');
    if ($this->_menuHook) {
      add_action('admin_head', [$this, 'printMenuIconStyle']);
    }
    // Internal tabs live in the plugin navigation; WordPress needs only the top-level entry.
  }
  /**
   * The menu icon is monochrome like the WordPress icons: the logo is a mask painted with the menu text colour, so the
   * admin colour scheme, hover and current states colour it (.claude/fix/shared/adminbar-new-items.md, "Sidebar icon colour").
   */
  public function printMenuIconStyle()
  {
    $li = '#adminmenu #' . esc_attr($this->_menuHook);
    $item = $li . ' .wp-menu-image';
    $spin = $li . ':hover .wp-menu-image::before, ' . $li . ' > a:focus .wp-menu-image::before';
    // content-box: the mask sits in the 20px content box under the 7px padding, like a dashicon glyph
    // (the default mask origin is the border box, which put the icon 3.5px too high)
    $mask = 'url("' . esc_url(UMS_IMG_PATH . 'supsystic-adminbar.png') . '") center / 20px 20px no-repeat content-box';
    echo '<style id="ums-menu-icon">' .
      $item . ' img { display: none; }' .
      $item . '::before { content: ""; display: block; box-sizing: content-box; width: 20px; height: 20px; padding: 7px 0 0; margin: 0 auto;' .
      ' background-color: currentColor; -webkit-mask: ' . $mask . '; mask: ' . $mask . ';' .
      // The gear turns once around its own centre on hover and back on leave, like the supsystic.com logo
      // (.claude/fix/shared/adminbar-new-items.md, "Sidebar icon: gear spins on hover")
      ' transform-origin: 50% calc(100% - 10px); transition: transform .6s cubic-bezier(.4, 0, .2, 1), background-color .2s ease, color .1s ease-in; }' .
      // While hovered the gear is Supsystic cyan; otherwise the WP scheme colours (currentColor)
      $spin . ' { transform: rotate(360deg); background-color: #4ae8ea; }' .
      '@media (prefers-reduced-motion: reduce) { ' . $item . '::before { transition: background-color .2s ease, color .1s ease-in; } ' . $spin . ' { transform: none; } }' .
      // A little space around the group of Supsystic items (.claude/fix/shared/sidebar-group-spacing.md)
      '#adminmenu li:not(.supsystic-menu-group) + li.supsystic-menu-group { margin-top: 8px; }' .
      '#adminmenu li.supsystic-menu-group + li:not(.supsystic-menu-group) { margin-top: 8px; }' .
      '</style>';
  }
  /**
   * Marks the plugin's own top-level item as one of the Supsystic group (spacing CSS above).
   */
  public function markMenuGroup()
  {
    global $menu;
    $slug = dispatcherUms::applyFilters('adminMenuMainSlug', $this->_mainSlug);
    foreach ((array) $menu as $k => $item) {
      if (isset($item[2]) && $item[2] === $slug && strpos((string) (isset($item[4]) ? $item[4] : ''), 'supsystic-menu-group') === false) {
        $menu[$k][4] = trim((isset($item[4]) ? $item[4] : '') . ' supsystic-menu-group');
      }
    }
  }
  public function getMainLink()
  {
    return uriUms::_(['baseUrl' => admin_url('admin.php'), 'page' => $this->getMainSlug()]);
  }
  public function getMainSlug()
  {
    return $this->_mainSlug;
  }
  public function getMainCap()
  {
    return dispatcherUms::applyFilters('adminMenuAccessCap', $this->_mainCap);
  }
}
