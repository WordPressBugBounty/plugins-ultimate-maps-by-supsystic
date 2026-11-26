<?php
importClassUms('mobileDetectUms');
#[\AllowDynamicProperties]
class utilsUms
{
  public static $isMobile = null;

  public static function jsonEncode($arr)
  {
    return is_array($arr) || is_object($arr) ? json_encode_utf_normal($arr) : json_encode_utf_normal([]);
  }
  public static function jsonDecode($str)
  {
    if (is_array($str)) {
      return $str;
    }
    if (is_object($str)) {
      return (array) $str;
    }
    return empty($str) ? [] : json_decode($str, true);
  }
  public static function unserialize($data)
  {
    $data = preg_replace_callback(
      '!s:(\d+):"(.*?)";!',
      function ($match) {
        return $match[1] == strlen($match[2]) ? $match[0] : 's:' . strlen($match[2]) . ':"' . $match[2] . '";';
      },
      $data,
    );
    if (is_array($data)) {
      return $data;
    }
    return unserialize($data, ['allowed_classes' => false]);
  }
  public static function serialize($data)
  {
    return serialize($data);
  }
  public static function createDir($path, $params = ['chmod' => null, 'httpProtect' => false])
  {
    if (@mkdir($path)) {
      if (!is_null($params['chmod'])) {
        @chmod($path, $params['chmod']);
      }
      if (!empty($params['httpProtect'])) {
        self::httpProtectDir($path);
      }
      return true;
    }
    return false;
  }
  public static function httpProtectDir($path)
  {
    $content = 'DENY FROM ALL';
    if (strrpos($path, DS) != strlen($path)) {
      $path .= DS;
    }
    if (file_put_contents($path . '.htaccess', $content)) {
      return true;
    }
    return false;
  }
  /**
   * Copy all files from one directory ($source) to another ($destination)
   * @param string $source path to source directory
   * @params string $destination path to destination directory
   */
  public static function copyDirectories($source, $destination)
  {
    if (is_dir($source)) {
      @mkdir($destination);
      $directory = dir($source);
      while (false !== ($readdirectory = $directory->read())) {
        if ($readdirectory == '.' || $readdirectory == '..') {
          continue;
        }
        $PathDir = $source . '/' . $readdirectory;
        if (is_dir($PathDir)) {
          utilsUms::copyDirectories($PathDir, $destination . '/' . $readdirectory);
          continue;
        }
        copy($PathDir, $destination . '/' . $readdirectory);
      }
      $directory->close();
    } else {
      copy($source, $destination);
    }
  }
  public static function getIP()
  {
    $res = '';
    if (!isset($_SERVER['HTTP_CLIENT_IP']) || empty($_SERVER['HTTP_CLIENT_IP'])) {
      if (!isset($_SERVER['HTTP_X_REAL_IP']) || empty($_SERVER['HTTP_X_REAL_IP'])) {
        if (!isset($_SERVER['HTTP_X_SUCURI_CLIENTIP']) || empty($_SERVER['HTTP_X_SUCURI_CLIENTIP'])) {
          if (!isset($_SERVER['HTTP_X_FORWARDED_FOR']) || empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $res = $_SERVER['REMOTE_ADDR'];
          } else {
            $res = $_SERVER['HTTP_X_FORWARDED_FOR'];
          }
        } else {
          $res = $_SERVER['HTTP_X_SUCURI_CLIENTIP'];
        }
      } else {
        $res = $_SERVER['HTTP_X_REAL_IP'];
      }
    } else {
      $res = $_SERVER['HTTP_CLIENT_IP'];
    }

    return $res;
    //return (empty($_SERVER['HTTP_CLIENT_IP']) ? (empty($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['REMOTE_ADDR'] : $_SERVER['HTTP_X_FORWARDED_FOR']) : $_SERVER['HTTP_CLIENT_IP']);
  }

  /**
   * Parse xml file into simpleXML object
   * @param string $path path to xml file
   * @return mixed object SimpleXMLElement if success, else - false
   */
  public static function getXml($path)
  {
    if (is_file($path)) {
      return simplexml_load_file($path);
    }
    return false;
  }
  /**
   * Check if the element exists in array
   * @param array $param
   */
  public static function xmlAttrToStr($param, $element)
  {
    if (isset($param[$element])) {
      // convert object element to string
      return (string) $param[$element];
    } else {
      return '';
    }
  }
  public static function xmlNodeAttrsToArr($node)
  {
    $arr = [];
    foreach ($node->attributes() as $a => $b) {
      $arr[$a] = utilsUms::xmlAttrToStr($node, $a);
    }
    return $arr;
  }
  public static function deleteFile($str)
  {
    return @unlink($str);
  }
  public static function deleteDir($str)
  {
    if (is_file($str)) {
      return self::deleteFile($str);
    } elseif (is_dir($str)) {
      $scan = glob(rtrim($str, '/') . '/*');
      foreach ($scan as $index => $path) {
        utilsUms::deleteDir($path);
      }
      return @rmdir($str);
    }
  }
  /**
   * Retrives list of directories ()
   */
  public static function getDirList($path)
  {
    $res = [];
    if (is_dir($path)) {
      $files = scandir($path);
      foreach ($files as $f) {
        if ($f == '.' || $f == '..' || $f == '.svn') {
          continue;
        }
        if (!is_dir($path . $f)) {
          continue;
        }
        $res[$f] = ['path' => $path . $f . DS];
      }
    }
    return $res;
  }
  /**
   * Retrives list of files
   */
  public static function getFilesList($path)
  {
    $files = [];
    if (is_dir($path)) {
      $dirHandle = opendir($path);
      while (($file = readdir($dirHandle)) !== false) {
        if ($file != '.' && $file != '..' && $f != '.svn' && is_file($path . DS . $file)) {
          $files[] = $file;
        }
      }
    }
    return $files;
  }
  /**
   * Check if $var is object or something another in future
   */
  public static function is($var, $what = '')
  {
    if (!is_object($var)) {
      return false;
    }
    if (get_class($var) == $what) {
      return true;
    }
    return false;
  }
  /**
   * Get array with all monthes of year, uses in paypal pro and sagepay payment modules for now, than - who knows)
   * @return array monthes
   */
  public static function getMonthesArray()
  {
    static $monthsArray = [];
    //Some cache
    if (!empty($monthsArray)) {
      return $monthsArray;
    }
    for ($i = 1; $i < 13; $i++) {
      $monthsArray[sprintf('%02d', $i)] = strftime('%B', mktime(0, 0, 0, $i, 1, 2000));
    }
    return $monthsArray;
  }
  /**
   * Get an array with years range from current year
   * @param int $from - how many years from today ago
   * @param int $to - how many years in future
   * @param $formatKey - format for keys in array, @see strftime
   * @param $formatVal - format for values in array, @see strftime
   * @return array - years
   */
  public static function getYearsArray($from, $to, $formatKey = '%Y', $formatVal = '%Y')
  {
    $today = getdate();
    $yearsArray = [];
    for ($i = $today['year'] - $from; $i <= $today['year'] + $to; $i++) {
      $yearsArray[strftime($formatKey, mktime(0, 0, 0, 1, 1, $i))] = strftime($formatVal, mktime(0, 0, 0, 1, 1, $i));
    }
    return $yearsArray;
  }
  /**
   * Make replacement in $text, where it will be find all keys with prefix ":" and replace it with corresponding value
   * @see email_templatesModel::renderContent()
   * @see checkoutView::getSuccessPage()
   */
  public static function makeVariablesReplacement($text, $variables)
  {
    if (!empty($text) && !empty($variables) && is_array($variables)) {
      foreach ($variables as $k => $v) {
        $text = str_replace(':' . $k, $v, $text);
      }
      return $text;
    }
    return false;
  }
  public static function getCurrentWPThemeDir()
  {
    static $themePath;
    if (empty($themePath)) {
      $themePath = get_theme_root() . DS . utilsUms::getCurrentWPThemeCode() . DS;
    }
    return $themePath;
  }
  /**
   * Retrive full directory of plugin
   * @param string $name - plugin name
   * @return string full path in file system to plugin directory
   */
  public static function getPluginDir($name = '')
  {
    return WP_PLUGIN_DIR . DS . $name . DS;
  }
  public static function getPluginPath($name = '')
  {
    return WP_PLUGIN_URL . '/' . $name . '/';
  }
  public static function getExtModDir($plugName)
  {
    if (strpos($plugName, 'wp-content/themes') !== false) {
      //for modules in theme dir
      return ABSPATH . $plugName . DS;
    } else {
      return self::getPluginDir($plugName);
    }
  }
  public static function getExtModPath($plugName)
  {
    if (strpos($plugName, 'wp-content/themes') !== false) {
      //for modules in theme dir
      return UMS_SITE_URL . str_replace(DS, '/', $plugName) . '/';
    } else {
      return self::getPluginPath($plugName);
    }
  }
  public static function getCurrentWPThemePath()
  {
    return get_template_directory_uri();
  }
  public static function getCurrentWPThemeCode()
  {
    static $activeThemeName;
    if (empty($activeThemeName)) {
      $activeThemeName = wp_get_theme()->get('Name');
    }
    return $activeThemeName;
  }
  public static function isThisCommercialEdition()
  {
    /*$commercialModules = array('rating');
        foreach($commercialModules as $m) {
            if(!frameUms::_()->getModule($m))
                return false;
            if(!is_dir(frameUms::_()->getModule($m)->getModDir()))
                return false;
        }
        return true;*/
    foreach (frameUms::_()->getModules() as $m) {
      if (is_object($m) && $m->isExternal()) {
        // Should be at least one external module
        return true;
      }
    }
    return false;
  }
  public static function checkNum($val, $default = 0)
  {
    if (!empty($val) && is_numeric($val)) {
      return $val;
    }
    return $default;
  }
  public static function checkString($val, $default = '')
  {
    if (!empty($val) && is_string($val)) {
      return $val;
    }
    return $default;
  }
  /**
   * Retrives extension of file
   * @param string $path - path to a file
   * @return string - file extension
   */
  public static function getFileExt($path)
  {
    return strtolower(pathinfo($path, PATHINFO_EXTENSION));
  }
  public static function getRandStr($length = 10, $allowedChars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890', $params = [])
  {
    $result = '';
    $allowedCharsLen = strlen($allowedChars);
    if (isset($params['only_lowercase']) && $params['only_lowercase']) {
      $allowedChars = strtolower($allowedChars);
    }
    while (strlen($result) < $length) {
      $result .= substr($allowedChars, rand(0, $allowedCharsLen), 1);
    }

    return $result;
  }
  /**
   * Get current host location
   * @return string host string
   */
  public static function getHost()
  {
    return $_SERVER['HTTP_HOST'];
  }
  /**
   * Check if device is mobile
   * @return bool true if user are watching this site from mobile device
   */
  public static function isMobile()
  {
    if (self::$isMobile === null) {
      $mobileDetect = new mobileDetectUms();
      self::$isMobile = $mobileDetect->isMobile();
    }
    return self::$isMobile;
  }
  /**
   * Check if device is tablet
   * @return bool true if user are watching this site from tablet device
   */
  public static function isTablet()
  {
    $mobileDetect = new mobileDetectUms();
    return $mobileDetect->isTablet();
  }
  public static function getUploadsDir()
  {
    $uploadDir = wp_upload_dir();
    return $uploadDir['basedir'];
  }
  public static function getUploadsPath()
  {
    $uploadDir = wp_upload_dir();
    return $uploadDir['baseurl'];
  }
  public static function arrToCss($data)
  {
    $res = '';
    if (!empty($data)) {
      foreach ($data as $k => $v) {
        $res .= $k . ':' . $v . ';';
      }
    }
    return $res;
  }
  /**
   * Activate all CSP Plugins
   *
   * @return NULL Check if it's site or multisite and activate.
   */
  public static function activatePlugin()
  {
    global $wpdb;
    if (UMS_TEST_MODE) {
      add_action('activated_plugin', [frameUms::_(), 'savePluginActivationErrors']);
    }
    if (function_exists('is_multisite') && is_multisite()) {
      // $orig_id = $wpdb->blogid;
      $blog_id = $wpdb->get_col("SELECT blog_id FROM $wpdb->blogs");
      foreach ($blog_id as $id) {
        if (switch_to_blog($id)) {
          installerUms::init();
          restore_current_blog();
        }
      }
      // restore_current_blog();
      // switch_to_blog($orig_id);
      return;
    } else {
      installerUms::init();
    }
  }

  /**
   * Delete All CSP Plugins
   *
   * @return NULL Check if it's site or multisite and decativate it.
   */
  public static function deletePlugin()
  {
    global $wpdb;
    if (function_exists('is_multisite') && is_multisite()) {
      // $orig_id = $wpdb->blogid;
      $blog_id = $wpdb->get_col("SELECT blog_id FROM $wpdb->blogs");
      foreach ($blog_id as $id) {
        if (switch_to_blog($id)) {
          installerUms::delete();
          restore_current_blog();
        }
      }
      // restore_current_blog();
      // switch_to_blog($orig_id);
      return;
    } else {
      installerUms::delete();
    }
  }
  public static function deactivatePlugin()
  {
    global $wpdb;
    if (function_exists('is_multisite') && is_multisite()) {
      // $orig_id = $wpdb->blogid;
      $blog_id = $wpdb->get_col("SELECT blog_id FROM $wpdb->blogs");
      foreach ($blog_id as $id) {
        if (switch_to_blog($id)) {
          installerUms::deactivate();
          restore_current_blog();
        }
      }
      // restore_current_blog();
      // switch_to_blog($orig_id);
      return;
    } else {
      installerUms::deactivate();
    }
  }

  public static function isWritable($filename)
  {
    return is_writable($filename);
  }

  public static function isReadable($filename)
  {
    return is_readable($filename);
  }

  public static function fileExists($filename)
  {
    return file_exists($filename);
  }
  public static function isPluginsPage()
  {
    return basename(reqUms::getVar('SCRIPT_NAME', 'server')) === 'plugins.php';
  }
  public static function isSessionStarted()
  {
    if (version_compare(PHP_VERSION, '5.4.0') >= 0 && function_exists('session_status')) {
      return !(session_status() == PHP_SESSION_NONE);
    } else {
      return !(session_id() == '');
    }
  }
  public static function generateBgStyle($data)
  {
    $stageBgStyles = [];
    $stageBgStyle = '';
    switch ($data['type']) {
      case 'color':
        $stageBgStyles[] = 'background-color: ' . $data['color'];
        $stageBgStyles[] = 'opacity: ' . $data['opacity'];
        break;
      case 'img':
        $stageBgStyles[] = 'background-image: url(' . $data['img'] . ')';
        switch ($data['img_pos']) {
          case 'center':
            $stageBgStyles[] = 'background-repeat: no-repeat';
            $stageBgStyles[] = 'background-position: center center';
            break;
          case 'tile':
            $stageBgStyles[] = 'background-repeat: repeat';
            break;
          case 'stretch':
            $stageBgStyles[] = 'background-repeat: no-repeat';
            $stageBgStyles[] = '-moz-background-size: 100% 100%';
            $stageBgStyles[] = '-webkit-background-size: 100% 100%';
            $stageBgStyles[] = '-o-background-size: 100% 100%';
            $stageBgStyles[] = 'background-size: 100% 100%';
            break;
        }
        break;
    }
    if (!empty($stageBgStyles)) {
      $stageBgStyle = implode(';', $stageBgStyles);
    }
    return $stageBgStyle;
  }
  /**
   * Parse worumsess post/page/custom post type content for images and return it's IDs if there are images
   * @param string $content Post/page/custom post type content
   * @return array List of images IDs from content
   */
  public static function parseImgIds($content)
  {
    $res = [];
    preg_match_all('/wp-image-(?<ID>\d+)/', $content, $matches);
    if ($matches && isset($matches['ID']) && !empty($matches['ID'])) {
      $res = $matches['ID'];
    }
    return $res;
  }
  /**
   * Retrive file path in file system from provided URL, it should be in wp-content/uploads
   * @param string $url File url path, should be in wp-content/uploads
   * @return string Path in file system to file
   */
  public static function getUploadFilePathFromUrl($url)
  {
    $uploadsPath = self::getUploadsPath();
    $uploadsDir = self::getUploadsDir();
    return str_replace($uploadsPath, $uploadsDir, $url);
  }
  /**
   * Retrive file URL from provided file system path, it should be in wp-content/uploads
   * @param string $path File path, should be in wp-content/uploads
   * @return string URL to file
   */
  public static function getUploadUrlFromFilePath($path)
  {
    $uploadsPath = self::getUploadsPath();
    $uploadsDir = self::getUploadsDir();
    return str_replace($uploadsDir, $uploadsPath, $path);
  }
  public static function getUserBrowserString()
  {
    return isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : false;
  }
  public static function getBrowser()
  {
    $u_agent = self::getUserBrowserString();
    $bname = 'Unknown';
    $platform = 'Unknown';
    $version = '';
    $pattern = '';

    if ($u_agent) {
      //First get the platform?
      if (preg_match('/linux/i', $u_agent)) {
        $platform = 'linux';
      } elseif (preg_match('/macintosh|mac os x/i', $u_agent)) {
        $platform = 'mac';
      } elseif (preg_match('/windows|win32/i', $u_agent)) {
        $platform = 'windows';
      }
      // Next get the name of the useragent yes seperately and for good reason
      if ((preg_match('/MSIE/i', $u_agent) && !preg_match('/Opera/i', $u_agent)) || strpos($u_agent, 'Trident/7.0; rv:11.0') !== false) {
        $bname = 'Internet Explorer';
        $ub = 'MSIE';
      } elseif (preg_match('/Firefox/i', $u_agent)) {
        $bname = 'Mozilla Firefox';
        $ub = 'Firefox';
      } elseif (preg_match('/Chrome/i', $u_agent)) {
        $bname = 'Google Chrome';
        $ub = 'Chrome';
      } elseif (preg_match('/Safari/i', $u_agent)) {
        $bname = 'Apple Safari';
        $ub = 'Safari';
      } elseif (preg_match('/Opera/i', $u_agent)) {
        $bname = 'Opera';
        $ub = 'Opera';
      } elseif (preg_match('/Netscape/i', $u_agent)) {
        $bname = 'Netscape';
        $ub = 'Netscape';
      }

      // finally get the correct version number
      $known = ['Version', $ub, 'other'];
      $pattern = '#(?<browser>' . join('|', $known) . ')[/ ]+(?<version>[0-9.|a-zA-Z.]*)#';
      if (!preg_match_all($pattern, $u_agent, $matches)) {
        // we have no matching number just continue
      }

      // see how many we have
      $i = count($matches['browser']);
      if ($i != 1) {
        //we will have two since we are not using 'other' argument yet
        //see if version is before or after the name
        if (strripos($u_agent, 'Version') < strripos($u_agent, $ub)) {
          $version = $matches['version'][0];
        } else {
          $version = $matches['version'][1];
        }
      } else {
        $version = $matches['version'][0];
      }
    }

    // check if we have a number
    if ($version == null || $version == '') {
      $version = '?';
    }

    return [
      'userAgent' => $u_agent,
      'name' => $bname,
      'version' => $version,
      'platform' => $platform,
      'pattern' => $pattern,
    ];
  }
  public static function getBrowsersList()
  {
    return ['Unknown', 'Internet Explorer', 'Mozilla Firefox', 'Google Chrome', 'Apple Safari', 'Opera', 'Netscape'];
  }
  public static function getLangCode2Letter()
  {
    $lang = get_locale();
    return strlen($lang) > 2 ? substr($lang, 0, 2) : $lang;
  }
  public static function umsExtractImgTags($str)
  {
    preg_match_all('/<img[^>]+>/i', $str, $result);
    if (!empty($result) && !empty($result[0])) {
      return $result[0];
    }
    return false;
  }
  public static function classExists($name)
  {
    return !empty($name) && class_exists($name) ? true : false;
  }
  /**
   * Plugin tables are created as utf8 (3 bytes), where MySQL refuses emoji and other 4-byte characters and the whole
   * save fails. Strings with such characters get them as HTML entities (wp_encode_emoji, like WordPress does for posts).
   * Nothing changes for text without 4-byte characters or for tables that are already utf8mb4.
   * @param mixed $value String or array of strings
   * @param string $table Table name without prefix, e.g. 'ums_markers'
   * @param string $column Column to check the charset of
   * @return mixed
   */
  public static function encodeEmojiForTable($value, $table, $column = 'title')
  {
    static $charsets = [];
    if (is_array($value)) {
      foreach ($value as $k => $v) {
        $value[$k] = self::encodeEmojiForTable($v, $table, $column);
      }
      return $value;
    }
    if (!is_string($value) || !function_exists('wp_encode_emoji') || !preg_match('/[\x{10000}-\x{10FFFF}]/u', $value)) {
      return $value;
    }
    $key = $table . '.' . $column;
    if (!isset($charsets[$key])) {
      global $wpdb;
      $charset = $wpdb->get_col_charset($wpdb->prefix . $table, $column);
      $charsets[$key] = is_string($charset) ? $charset : '';
    }
    return $charsets[$key] === 'utf8mb4' ? $value : wp_encode_emoji($value);
  }
  /**
   * A URL that runs script when it is opened: javascript:, vbscript:, or data: (data:image/... is kept for pictures).
   * @param string $url
   * @param string $attr Attribute the URL comes from (src and poster may keep data:image/...)
   * @return bool
   */
  public static function isScriptUrl($url, $attr = 'href')
  {
    if (!is_string($url) || $url === '') {
      return false;
    }
    // Entities the way a browser reads them in a URL: &#106 and &#x6a also without ";", HTML5 names (&colon; &Tab;)
    $url = preg_replace_callback(
      '/&#(?:[xX]([0-9a-fA-F]{1,8})|([0-9]{1,10}));?/',
      function ($m) {
        $code = isset($m[1]) && $m[1] !== '' ? hexdec($m[1]) : (int) $m[2];
        return $code > 0 && $code < 0x110000 ? html_entity_decode('&#' . $code . ';', ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
      },
      $url
    );
    $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // Ignore spaces, control characters and the slashes/quotes of slashed request data (\"javascript:...\")
    $url = strtolower(ltrim(preg_replace('/[\x00-\x20\\\\]+/', '', $url), '"\''));
    if (strpos($url, 'javascript:') === 0 || strpos($url, 'vbscript:') === 0) {
      return true;
    }
    if (strpos($url, 'data:') === 0) {
      return !(in_array($attr, ['src', 'poster'], true) && strpos($url, 'data:image/') === 0);
    }
    return false;
  }
  /**
   * Removes only what makes HTML run script: on* attributes (onclick, onerror...) and javascript:/vbscript:/data: URLs.
   * Every tag, style and other attribute stays as it is, so pictures, links, videos and iframes look the same.
   * Used on output (the database is not changed) and on input from users without the unfiltered_html right.
   * @param string $html
   * @return string
   */
  public static function neutralizeActiveHtml($html)
  {
    if (!is_string($html) || $html === '' || strpos($html, '<') === false) {
      return $html;
    }
    $urlAttrs = ['href', 'src', 'action', 'formaction', 'xlink:href', 'data', 'poster', 'background', 'srcdoc'];
    // WordPress 6.3.2+: a real HTML tokenizer, the rest of the markup is kept byte for byte. Older tag processors
    // (6.2.0 - 6.3.1) remove only the first copy of a repeated attribute, so they get the pattern way below.
    if (class_exists('WP_HTML_Tag_Processor') && property_exists('WP_HTML_Tag_Processor', 'duplicate_attributes')) {
      $processor = new WP_HTML_Tag_Processor($html);
      while ($processor->next_tag()) {
        $names = $processor->get_attribute_names_with_prefix('on');
        if (!empty($names)) {
          foreach ($names as $name) {
            $processor->remove_attribute($name);
          }
        }
        foreach ($urlAttrs as $attr) {
          $value = $processor->get_attribute($attr);
          if ($attr === 'srcdoc' ? is_string($value) : self::isScriptUrl($value, $attr)) {
            $processor->remove_attribute($attr);
          }
        }
      }
      return $processor->get_updated_html();
    }
    return self::neutralizeActiveHtmlByPattern($html);
  }
  /**
   * neutralizeActiveHtml() for WordPress older than 6.3.2 (no tag processor, or one that keeps repeated attributes).
   * It doesn't look for where a tag ends (a quoted value may hold ">", textarea text may hold a tag, an attribute may
   * follow "/" or a closing quote without a space). Every on...= / srcdoc= and every attribute with a script URL that
   * follows a space, "/" or a quote is renamed to data-ums-off-..., wherever it stands. Only the name changes: values,
   * quotes and tags stay, so the markup is read the same way. Text that merely looks like "onfoo=" gets the prefix too.
   * @param string $html
   * @return string
   */
  public static function neutralizeActiveHtmlByPattern($html)
  {
    if (!is_string($html) || $html === '' || strpos($html, '<') === false) {
      return $html;
    }
    $before = '(?<=[\t\n\f\r \/"\'])';
    // Event handlers are "on" + 3 letters or more (oncut, onend, onerror...), so text like "one = two" is left alone
    $html = preg_replace('/' . $before . '(?=(?:on[a-z]{3}[^\t\n\f\r \/>="\']*|srcdoc)\s*=)/i', 'data-ums-off-', $html);
    return preg_replace_callback(
      '/' . $before . '(href|src|action|formaction|xlink:href|data|poster|background)(\s*=\s*)("[^"]*"|\'[^\']*\'|[^\t\n\f\r >]*)/i',
      function ($m) {
        $url = $m[3];
        if (strlen($url) > 1 && ($url[0] === '"' || $url[0] === "'") && substr($url, -1) === $url[0]) {
          $url = substr($url, 1, -1);
        }
        return utilsUms::isScriptUrl($url, strtolower($m[1])) ? 'data-ums-off-' . $m[0] : $m[0];
      },
      $html
    );
  }
  /**
   * Square brackets that can't start a shortcode (an invisible character after them). Also the ones written as entities:
   * an editor turns those into brackets when the text is saved again.
   * @param mixed $text
   * @return mixed
   */
  public static function disableShortcodes($text)
  {
    return is_string($text) ? preg_replace('/(?:\[|&#0*91;|&#x0*5b;|&lbrack;|&lsqb;)(?!\s|\xE2\x80\x8B)/i', "[\xE2\x80\x8B", $text) : $text;
  }
}
