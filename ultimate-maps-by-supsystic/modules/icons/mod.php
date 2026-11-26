<?php
class iconsUms extends moduleUms
{
  // Elements kept in an uploaded SVG: shapes, text, references inside the file, gradients and filters.
  private $_svgElements = [
    'svg',
    'g',
    'path',
    'rect',
    'circle',
    'ellipse',
    'line',
    'polyline',
    'polygon',
    'text',
    'tspan',
    'tref',
    'textPath',
    'altGlyph',
    'glyphRef',
    'altGlyphDef',
    'altGlyphItem',
    'glyph',
    'missing-glyph',
    'desc',
    'title',
    'use',
    'symbol',
    'defs',
    'clipPath',
    'filter',
    'pattern',
    'mask',
    'marker',
    'image',
    'switch',
    'style',
    'view',
    'linearGradient',
    'radialGradient',
    'stop',
    'feBlend',
    'feColorMatrix',
    'feComponentTransfer',
    'feComposite',
    'feConvolveMatrix',
    'feDiffuseLighting',
    'feDisplacementMap',
    'feDistantLight',
    'feDropShadow',
    'feFlood',
    'feFuncA',
    'feFuncB',
    'feFuncG',
    'feFuncR',
    'feGaussianBlur',
    'feMerge',
    'feMergeNode',
    'feMorphology',
    'feOffset',
    'fePointLight',
    'feSpecularLighting',
    'feSpotLight',
    'feTile',
    'feTurbulence',
  ];
  // Attributes kept in an uploaded SVG (and aria-*). Links and url() are limited further in _cleanSvgAttributes().
  private $_svgAttributes = [
    'id',
    'xml:lang',
    'xml:space',
    'height',
    'width',
    'x',
    'y',
    'z',
    'x1',
    'x2',
    'y1',
    'y2',
    'cx',
    'cy',
    'r',
    'rx',
    'ry',
    'fx',
    'fy',
    'fr',
    'dx',
    'dy',
    'd',
    'points',
    'rotate',
    'version',
    'baseProfile',
    'preserveAspectRatio',
    'viewBox',
    'transform',
    'transform-origin',
    'style',
    'class',
    'type',
    'media',
    'lang',
    'role',
    'focusable',
    'pathLength',
    'textLength',
    'lengthAdjust',
    'startOffset',
    'method',
    'spacing',
    'side',
    'href',
    'xlink:href',
    'xlink:title',
    'xlink:show',
    'xlink:actuate',
    'xlink:type',
    'xlink:role',
    'xlink:arcrole',
    'xlink:label',
    'xlink:from',
    'xlink:to',
    'requiredFeatures',
    'systemLanguage',
    'fill',
    'fill-opacity',
    'fill-rule',
    'stroke',
    'stroke-width',
    'stroke-linecap',
    'stroke-linejoin',
    'stroke-miterlimit',
    'stroke-dasharray',
    'stroke-dashoffset',
    'stroke-opacity',
    'opacity',
    'display',
    'visibility',
    'cursor',
    'paint-order',
    'isolation',
    'mix-blend-mode',
    'shape-rendering',
    'text-rendering',
    'image-rendering',
    'font',
    'font-family',
    'font-size',
    'font-size-adjust',
    'font-stretch',
    'font-style',
    'font-variant',
    'font-weight',
    'text-anchor',
    'pointer-events',
    'clip',
    'clip-path',
    'clip-rule',
    'clipPathUnits',
    'marker',
    'marker-start',
    'marker-mid',
    'marker-end',
    'marker-height',
    'marker-units',
    'marker-width',
    'markerHeight',
    'markerUnits',
    'markerWidth',
    'refX',
    'refY',
    'orient',
    'mask',
    'mask-type',
    'maskContentUnits',
    'maskUnits',
    'pattern',
    'patternContentUnits',
    'patternTransform',
    'patternUnits',
    'filter',
    'filterUnits',
    'filterRes',
    'primitiveUnits',
    'gradientTransform',
    'gradientUnits',
    'spreadMethod',
    'stop-color',
    'stop-opacity',
    'offset',
    'result',
    'in',
    'in2',
    'mode',
    'values',
    'operator',
    'k1',
    'k2',
    'k3',
    'k4',
    'order',
    'kernelMatrix',
    'kernelUnitLength',
    'divisor',
    'bias',
    'targetX',
    'targetY',
    'edgeMode',
    'preserveAlpha',
    'surfaceScale',
    'diffuseConstant',
    'specularConstant',
    'specularExponent',
    'limitingConeAngle',
    'pointsAtX',
    'pointsAtY',
    'pointsAtZ',
    'azimuth',
    'elevation',
    'scale',
    'xChannelSelector',
    'yChannelSelector',
    'tableValues',
    'slope',
    'intercept',
    'amplitude',
    'exponent',
    'stdDeviation',
    'radius',
    'baseFrequency',
    'numOctaves',
    'seed',
    'stitchTiles',
    'color',
    'direction',
    'overflow',
    'enable-background',
    'writing-mode',
    'word-spacing',
    'glyph-orientation-horizontal',
    'glyph-orientation-vertical',
    'kerning',
    'letter-spacing',
    'alignment-baseline',
    'baseline-shift',
    'dominant-baseline',
    'text-decoration',
    'unicode-bidi',
    'color-interpolation',
    'color-interpolation-filters',
    'color-profile',
    'color-rendering',
    'flood-color',
    'flood-opacity',
    'lighting-color',
    'vector-effect',
  ];
  public function init()
  {
    parent::init();
    add_filter('upload_mimes', [$this, 'addMimeTypes']);
    add_filter('wp_handle_upload_prefilter', [$this, 'simple_svg_sanitize_file']);
    add_filter('wp_handle_sideload_prefilter', [$this, 'sanitizeSideloadedSvg']);
    // The stored file, whatever way it came: wp_upload_bits() (XML-RPC) has no prefilter
    add_filter('wp_handle_upload', [$this, 'sanitizeStoredSvg'], 1, 2);
    $this->getModel()->checkDefIcons();
    /*if(frameUms::_()->isAdminPlugPage()){
			$umsExistsIcons = $this->getModel()->getIcons();
			frameUms::_()->addJSVar('iconOpts', 'umsExistsIcons', $umsExistsIcons);
			frameUms::_()->addScript('iconOpts', $this->getModPath() .'js/iconOpts.js');			
		}*/
  }
  public function addMimeTypes($mimes)
  {
    $mimes['svg'] = 'image/svg+xml';
    return $mimes;
  }
  // Sanitize SVG files upon upload.
  public function simple_svg_sanitize_file($file)
  {
    // A failed upload has no file: WordPress reports its error itself
    if (!is_array($file) || empty($file['tmp_name']) || !empty($file['error'])) {
      return $file;
    }
    $name = isset($file['name']) ? $file['name'] : '';
    $type = isset($file['type']) ? $file['type'] : '';
    if ($this->_isSvg($name, $type) && !$this->_sanitizeSvgOnDisk($file['tmp_name'])) {
      $file['error'] = 'Unable to sanitize SVG file.';
    }
    return $file;
  }
  // Files that come not as a form upload: the body of a REST request, remote images.
  public function sanitizeSideloadedSvg($file)
  {
    return $this->_isTrustedSideload() ? $file : $this->simple_svg_sanitize_file($file);
  }
  // The last check: the file that has been stored in the uploads folder.
  public function sanitizeStoredSvg($upload, $context = 'upload')
  {
    if (!is_array($upload) || empty($upload['file']) || !empty($upload['error'])) {
      return $upload;
    }
    if (!$this->_isSvg($upload['file'], isset($upload['type']) ? $upload['type'] : '') || !is_file($upload['file'])) {
      return $upload;
    }
    if ('sideload' === $context && $this->_isTrustedSideload()) {
      return $upload;
    }
    if (!$this->_sanitizeSvgOnDisk($upload['file'])) {
      wp_delete_file($upload['file']);
      return ['error' => 'Unable to sanitize SVG file.'];
    }
    return $upload;
  }
  // Importers: users who may publish any HTML, background jobs and WP-CLI work with their files as before.
  private function _isTrustedSideload()
  {
    return current_user_can('unfiltered_html') || wp_doing_cron() || (defined('WP_CLI') && WP_CLI);
  }
  // The type comes from the client, so the extension decides; the type only adds files.
  private function _isSvg($name, $type)
  {
    return 'svg' === strtolower(trim(pathinfo((string) $name, PATHINFO_EXTENSION))) || 0 === stripos((string) $type, 'image/svg+xml');
  }
  private function _sanitizeSvgOnDisk($path)
  {
    $svg = @file_get_contents($path);
    if (false === $svg) {
      return false;
    }
    // Importers reserve a name with an empty file first
    if ('' === trim($svg)) {
      return true;
    }
    $isGzip = 0 === strpos($svg, "\x1f\x8b");
    if ($isGzip) {
      $svg = function_exists('gzdecode') ? @gzdecode($svg, 10485760) : false;
      if (empty($svg)) {
        return false;
      }
    }
    $clean = $this->simple_svg_sanitize($svg);
    if (!$clean) {
      return false;
    }
    return $clean === $svg || false !== file_put_contents($path, $isGzip ? gzencode($clean) : $clean);
  }
  /**
   * SVG sanitization function: only the listed elements and attributes are left, links and url() lead only inside the
   * file, no DOCTYPE, processing instructions and comments.
   * @param string $svg
   * @return string|bool False if it is not an SVG document
   */
  public function simple_svg_sanitize($svg)
  {
    $dom = $this->_loadSvg($svg);
    if ($dom && $dom->doctype) {
      $dom = $this->_loadSvg($this->_replaceSvgEntities($dom));
    }
    $root = $dom && !$dom->doctype ? $dom->documentElement : null;
    if (!$root || 'svg' !== $root->localName || !$this->_isSvgNamespace($root)) {
      return false;
    }
    $this->_cleanSvgAttributes($root);
    $this->_cleanSvgChildren($root);

    // A new document: without the DOCTYPE and everything around the root
    $clean = new DOMDocument('1.0', 'UTF-8');
    $clean->appendChild($clean->importNode($root, true));
    return $clean->saveXML();
  }
  // Load the SVG into a DOMDocument.
  private function _loadSvg($svg)
  {
    $svg = ltrim((string) $svg, " \t\r\n");
    if ('' === $svg || !class_exists('DOMDocument')) {
      return false;
    }
    $dom = new DOMDocument();
    $errorsMode = libxml_use_internal_errors(true);
    $dom->resolveExternals = false;
    $dom->substituteEntities = false;
    $loaded = $dom->loadXML($svg, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_NOWARNING | LIBXML_NOERROR);
    libxml_clear_errors();
    libxml_use_internal_errors($errorsMode);
    return $loaded ? $dom : false;
  }
  // The document without its DOCTYPE: its short text entities (Adobe Illustrator keeps the namespaces there) become plain text.
  private function _replaceSvgEntities($dom)
  {
    $entities = ['amp' => '&amp;', 'lt' => '&lt;', 'gt' => '&gt;', 'quot' => '&quot;', 'apos' => '&apos;'];
    preg_match_all('/<!ENTITY\s+([a-z_:][\w:.-]*)\s+(["\'])(.{0,255}?)\2\s*>/is', (string) $dom->doctype->internalSubset, $found, PREG_SET_ORDER);
    foreach ($found as $entity) {
      $entities += [$entity[1] => htmlspecialchars($entity[3], ENT_QUOTES, 'UTF-8')];
    }
    return preg_replace_callback(
      '/&([a-z_:][\w:.-]*);/i',
      function ($match) use ($entities) {
        return isset($entities[$match[1]]) ? $entities[$match[1]] : '';
      },
      (string) $dom->saveXML($dom->documentElement)
    );
  }
  private function _isSvgNamespace($element)
  {
    return empty($element->namespaceURI) || 'http://www.w3.org/2000/svg' === $element->namespaceURI;
  }
  private function _cleanSvgChildren($parent)
  {
    $child = $parent->firstChild;
    while ($child) {
      $next = $child->nextSibling;
      switch ($child->nodeType) {
        case XML_ELEMENT_NODE:
          if (!in_array($child->localName, $this->_svgElements, true) || !$this->_isSvgNamespace($child)) {
            $parent->removeChild($child);
            break;
          }
          $this->_cleanSvgAttributes($child);
          if (in_array($child->localName, ['style', 'title', 'desc'], true)) {
            $text = $child->textContent;
            $this->_setSvgText($child, 'style' === $child->localName ? $this->_cleanSvgCss($text) : $text);
          } else {
            $this->_cleanSvgChildren($child);
          }
          break;
        case XML_TEXT_NODE:
        case XML_CDATA_SECTION_NODE:
          break;
        default:
          $parent->removeChild($child);
      }
      $child = $next;
    }
  }
  private function _cleanSvgAttributes($element)
  {
    // Not by name: attributes with the same name and another prefix must all be here
    foreach (iterator_to_array($element->attributes, false) as $attribute) {
      $name = $attribute->nodeName;
      if (!in_array($name, $this->_svgAttributes, true) && !preg_match('/^aria-[a-z]+$/', $name)) {
        $element->removeAttributeNode($attribute);
        continue;
      }
      $value = $attribute->value;
      if ('href' === $name || 'xlink:href' === $name) {
        $isImage = 'image' === $element->localName && preg_match('#^\s*data:image/(png|jpe?g|gif|webp|avif|bmp|x-icon)\s*[;,]#i', $value);
        if (!$isImage && '#' !== substr(ltrim($value), 0, 1)) {
          $element->removeAttributeNode($attribute);
          continue;
        }
      } elseif ('style' === $name || preg_match('/url\s*\(|\\\\/i', $value)) {
        $value = $this->_cleanSvgCss($value);
      }
      if ($value !== $attribute->value) {
        $this->_setSvgText($attribute, $value);
      }
    }
  }
  private function _setSvgText($node, $text)
  {
    while ($node->firstChild) {
      $node->removeChild($node->firstChild);
    }
    if ('' !== $text) {
      $node->appendChild($node->ownerDocument->createTextNode($text));
    }
  }
  // Styles stay, but nothing is loaded from outside the file.
  private function _cleanSvgCss($css)
  {
    $css = preg_replace('#/\*.*?(\*/|$)#s', ' ', (string) $css);
    $unsafe = '/@import|url\s*\(|image-set\s*\(|expression\s*\(|javascript\s*:|behaviou?r\s*:|-moz-binding/i';
    // The same words written with CSS escapes
    if (false !== strpos($css, '\\') && preg_match_all($unsafe, $this->_decodeCssEscapes($css)) !== preg_match_all($unsafe, $css)) {
      return '';
    }
    $css = preg_replace('/@import[^;]*;?/i', '', $css);
    if (preg_match('/@import|image-set\s*\(|expression\s*\(|javascript\s*:|behaviou?r\s*:|-moz-binding/i', $css)) {
      return '';
    }
    return (string) preg_replace_callback('/url\s*\(\s*("[^"]*"|\'[^\']*\'|[^)"\']*)\s*\)?/i', [$this, '_cleanSvgCssUrl'], $css);
  }
  private function _cleanSvgCssUrl($match)
  {
    $url = trim($match[1], " \t\r\n\f\"'");
    $isData = preg_match('#^data:(image/(png|jpe?g|gif|webp|avif|bmp|x-icon)|font/[\w.+-]+|application/(x-)?font[\w.+-]*|application/vnd\.ms-fontobject|application/octet-stream)\s*[;,]#i', $url);
    return '#' === substr($url, 0, 1) || $isData ? $match[0] : 'none';
  }
  private function _decodeCssEscapes($css)
  {
    $css = preg_replace_callback(
      '/\\\\([0-9a-f]{1,6})\s?/i',
      function ($match) {
        $code = hexdec($match[1]);
        return $code > 31 && $code < 127 ? chr($code) : ' ';
      },
      $css
    );
    return preg_replace('/\\\\(\r\n|.)/s', '$1', $css);
  }
}
