<?php
namespace BootstrapDarkroom;

if (!defined('PHPWG_ROOT_PATH')) {
  die('Hacking attempt!');
}

require_once __DIR__ . '/about.php';
require_once __DIR__ . '/skins.php';

class Config {

  const CONF_PARAM = 'bootstrap_darkroom';
  // 22: about_title, about_piwigo (and the about_notice file). A row stored at 21
  // is completed with their defaults in memory (populateConfig), never rewritten
  // at boot (#61).
  // 23: color_mode, the light and dark skins and their navbar sets (#81).
  // 24: text_contrast (#83).
  const CONF_VERSION = 24;

  /** color_mode values: one skin for everyone, or a light / dark pair. */
  const COLOR_MODE_SINGLE = 'single';
  const COLOR_MODE_PAIR = 'pair';

  const TYPE_BOOL = 'bool';
  const TYPE_STRING = 'string';
  const TYPE_NUM = 'numeric';
  const TYPE_FILE = 'file';

  const KEY_VERSION = 'conf_version';

  const KEY_FLUID_WIDTH = 'fluid_width';
  const KEY_FLUID_WIDTH_COL_XXL = 'fluid_width_col_xxl';
  const KEY_BOOTSTRAP_THEME = 'bootstrap_theme';
  const KEY_BOOTSWATCH_THEME = 'bootswatch_theme';
  const KEY_MATERIAL_COLOR = 'material_color';
  const KEY_NAVBAR_MAIN_STYLE = 'navbar_main_style';
  const KEY_NAVBAR_MAIN_BG = 'navbar_main_bg';
  const KEY_NAVBAR_CONTEXTUAL_STYLE = 'navbar_contextual_style';
  const KEY_NAVBAR_CONTEXTUAL_BG = 'navbar_contextual_bg';

  // Light / dark switch (#81). In 'pair' mode, the visitor's mode picks one of the
  // two skins and its navbar set; the keys above then only serve 'single' mode.
  const KEY_COLOR_MODE = 'color_mode';
  const KEY_BOOTSTRAP_THEME_LIGHT = 'bootstrap_theme_light';
  const KEY_BOOTSTRAP_THEME_DARK = 'bootstrap_theme_dark';
  const KEY_NAVBAR_MAIN_STYLE_LIGHT = 'navbar_main_style_light';
  const KEY_NAVBAR_MAIN_BG_LIGHT = 'navbar_main_bg_light';
  const KEY_NAVBAR_CONTEXTUAL_STYLE_LIGHT = 'navbar_contextual_style_light';
  const KEY_NAVBAR_CONTEXTUAL_BG_LIGHT = 'navbar_contextual_bg_light';
  const KEY_NAVBAR_MAIN_STYLE_DARK = 'navbar_main_style_dark';
  const KEY_NAVBAR_MAIN_BG_DARK = 'navbar_main_bg_dark';
  const KEY_NAVBAR_CONTEXTUAL_STYLE_DARK = 'navbar_contextual_style_dark';
  const KEY_NAVBAR_CONTEXTUAL_BG_DARK = 'navbar_contextual_bg_dark';

  const KEY_SLICK_ENABLED = 'slick_enabled';
  const KEY_SLICK_LAZYLOAD = 'slick_lazyload';
  const KEY_SLICK_INFINITE = 'slick_infinite';
  const KEY_SLICK_CENTERED = 'slick_centered';
  const KEY_PAGE_HEADER = 'page_header';
  const KEY_PAGE_HEADER_FULL = 'page_header_full';
  const KEY_PAGE_HEADER_IMAGE = 'page_header_image';
  const KEY_PAGE_HEADER_BOTH_NAVS = 'page_header_both_navs';
  const KEY_PICTURE_INFO = 'picture_info';
  const KEY_PHOTOSWIPE = 'photoswipe';
  const KEY_PHOTOSWIPE_INTERVAL = 'photoswipe_interval';
  const KEY_THUMBNAIL_LINKTO = 'thumbnail_linkto';
  const KEY_THUMBNAIL_CAPTION = 'thumbnail_caption';
  const KEY_THUMBNAIL_DESC = 'thumbnail_desc';
  const KEY_THUMBNAIL_CAT_DESC = 'thumbnail_cat_desc';
  const KEY_CATEGORY_WELLS = 'category_wells';
  const KEY_LOGO_IMAGE_ENABLED = 'logo_image_enabled';
  const KEY_LOGO_IMAGE_PATH = 'logo_image_path';
  const KEY_QUICKSEARCH_NAVBAR = 'quicksearch_navbar';
  const KEY_CAT_DESCRIPTIONS = 'cat_descriptions';
  const KEY_CAT_NB_IMAGES = 'cat_nb_images';
  const KEY_THUMBNAIL_NB_IMAGES = 'thumbnail_nb_images';
  const KEY_VIEW_DEFAULT = 'view_default';
  const KEY_VIEW_TOGGLE = 'view_toggle';
  // Text contrast (#83): 0-100, 0 = the skin untouched.
  const KEY_TEXT_CONTRAST = 'text_contrast';

  const KEY_SOCIAL_ENABLED = 'social_enabled';
  const KEY_SOCIAL_BUTTONS = 'social_buttons';
  const KEY_SOCIAL_TWITTER = 'social_twitter';
  const KEY_SOCIAL_FACEBOOK = 'social_facebook';
  const KEY_SOCIAL_PINTEREST = 'social_pinterest';
  const KEY_SOCIAL_VK = 'social_vk';

  const KEY_COMMENTS_TYPE = 'comments_type';
  const KEY_COMMENTS_DISQUS_SHORTNAME = 'comments_disqus_shortname';
  const KEY_TAG_CLOUD_TYPE = 'tag_cloud_type';

  const KEY_CUSTOM_CSS = 'custom_css';

  // About page (#75).
  const KEY_ABOUT_TITLE = 'about_title';
  const KEY_ABOUT_PIWIGO = 'about_piwigo';
  const KEY_ABOUT_NOTICE = 'about_notice';

  private $defaults = array(
      self::KEY_FLUID_WIDTH => false,
      self::KEY_FLUID_WIDTH_COL_XXL => true,
      self::KEY_BOOTSTRAP_THEME => 'material-darkroom',
      self::KEY_BOOTSWATCH_THEME => 'cerulean',
      self::KEY_MATERIAL_COLOR => 'teal',
      self::KEY_NAVBAR_MAIN_STYLE => 'navbar-dark',
      self::KEY_NAVBAR_MAIN_BG => 'bg-dark',
      self::KEY_NAVBAR_CONTEXTUAL_STYLE => 'navbar-dark',
      self::KEY_NAVBAR_CONTEXTUAL_BG => 'bg-primary',
      self::KEY_COLOR_MODE => self::COLOR_MODE_SINGLE,
      // Navbar sets as bd-admin.js navbarFor() derives them from these two skins.
      self::KEY_BOOTSTRAP_THEME_LIGHT => 'bootstrap-default',
      self::KEY_BOOTSTRAP_THEME_DARK => 'bootstrap-darkroom',
      self::KEY_NAVBAR_MAIN_STYLE_LIGHT => 'navbar-dark',
      self::KEY_NAVBAR_MAIN_BG_LIGHT => 'bg-dark',
      self::KEY_NAVBAR_CONTEXTUAL_STYLE_LIGHT => 'navbar-light',
      self::KEY_NAVBAR_CONTEXTUAL_BG_LIGHT => 'bg-light',
      self::KEY_NAVBAR_MAIN_STYLE_DARK => 'navbar-dark',
      self::KEY_NAVBAR_MAIN_BG_DARK => 'bg-dark',
      self::KEY_NAVBAR_CONTEXTUAL_STYLE_DARK => 'navbar-dark',
      self::KEY_NAVBAR_CONTEXTUAL_BG_DARK => 'bg-light',
      self::KEY_SLICK_ENABLED => true,
      self::KEY_SLICK_LAZYLOAD => 'ondemand',
      self::KEY_SLICK_INFINITE => false,
      self::KEY_SLICK_CENTERED => false,
      self::KEY_PAGE_HEADER => 'jumbotron',
      self::KEY_PAGE_HEADER_FULL => false,
      self::KEY_PAGE_HEADER_IMAGE => '',
      self::KEY_PAGE_HEADER_BOTH_NAVS => true,
      self::KEY_PICTURE_INFO => 'cards',
      self::KEY_PHOTOSWIPE => true,
      self::KEY_PHOTOSWIPE_INTERVAL => '3500',
      self::KEY_THUMBNAIL_LINKTO => 'picture',
      self::KEY_THUMBNAIL_CAPTION => true,
      self::KEY_THUMBNAIL_DESC => false,
      self::KEY_THUMBNAIL_CAT_DESC => 'simple',
      self::KEY_CATEGORY_WELLS => 'never',
      self::KEY_LOGO_IMAGE_ENABLED => false,
      self::KEY_LOGO_IMAGE_PATH => '',
      self::KEY_QUICKSEARCH_NAVBAR => true,
      self::KEY_CAT_DESCRIPTIONS => false,
      self::KEY_CAT_NB_IMAGES => true,
      self::KEY_SOCIAL_ENABLED => true,
      self::KEY_SOCIAL_BUTTONS => false,
      self::KEY_SOCIAL_TWITTER => true,
      self::KEY_SOCIAL_FACEBOOK => true,
      self::KEY_SOCIAL_PINTEREST => true,
      self::KEY_SOCIAL_VK => true,
      self::KEY_COMMENTS_TYPE => 'piwigo',
      self::KEY_COMMENTS_DISQUS_SHORTNAME => null,
      self::KEY_TAG_CLOUD_TYPE => 'basic',
      self::KEY_CUSTOM_CSS => null,
      self::KEY_THUMBNAIL_NB_IMAGES => false,
      self::KEY_VIEW_DEFAULT => 'grid',
      self::KEY_VIEW_TOGGLE => true,
      self::KEY_TEXT_CONTRAST => 0,
      self::KEY_ABOUT_TITLE => null,
      self::KEY_ABOUT_PIWIGO => About::PIWIGO_ORIGINAL,
      self::KEY_ABOUT_NOTICE => null,
  );

  private $types = array(
      self::KEY_FLUID_WIDTH => self::TYPE_BOOL,
      self::KEY_FLUID_WIDTH_COL_XXL => self::TYPE_BOOL,
      self::KEY_BOOTSTRAP_THEME => self::TYPE_STRING,
      self::KEY_BOOTSWATCH_THEME => self::TYPE_STRING,
      self::KEY_MATERIAL_COLOR => self::TYPE_STRING,
      self::KEY_NAVBAR_MAIN_STYLE => self::TYPE_STRING,
      self::KEY_NAVBAR_MAIN_BG => self::TYPE_STRING,
      self::KEY_NAVBAR_CONTEXTUAL_STYLE => self::TYPE_STRING,
      self::KEY_NAVBAR_CONTEXTUAL_BG => self::TYPE_STRING,
      self::KEY_COLOR_MODE => self::TYPE_STRING,
      self::KEY_BOOTSTRAP_THEME_LIGHT => self::TYPE_STRING,
      self::KEY_BOOTSTRAP_THEME_DARK => self::TYPE_STRING,
      self::KEY_NAVBAR_MAIN_STYLE_LIGHT => self::TYPE_STRING,
      self::KEY_NAVBAR_MAIN_BG_LIGHT => self::TYPE_STRING,
      self::KEY_NAVBAR_CONTEXTUAL_STYLE_LIGHT => self::TYPE_STRING,
      self::KEY_NAVBAR_CONTEXTUAL_BG_LIGHT => self::TYPE_STRING,
      self::KEY_NAVBAR_MAIN_STYLE_DARK => self::TYPE_STRING,
      self::KEY_NAVBAR_MAIN_BG_DARK => self::TYPE_STRING,
      self::KEY_NAVBAR_CONTEXTUAL_STYLE_DARK => self::TYPE_STRING,
      self::KEY_NAVBAR_CONTEXTUAL_BG_DARK => self::TYPE_STRING,
      self::KEY_SLICK_ENABLED => self::TYPE_BOOL,
      self::KEY_SLICK_LAZYLOAD => self::TYPE_STRING,
      self::KEY_SLICK_INFINITE => self::TYPE_BOOL,
      self::KEY_SLICK_CENTERED => self::TYPE_BOOL,
      self::KEY_PAGE_HEADER => self::TYPE_STRING,
      self::KEY_PAGE_HEADER_FULL => self::TYPE_BOOL,
      self::KEY_PAGE_HEADER_IMAGE => self::TYPE_STRING,
      self::KEY_PAGE_HEADER_BOTH_NAVS => self::TYPE_BOOL,
      self::KEY_PICTURE_INFO => self::TYPE_STRING,
      self::KEY_PHOTOSWIPE => self::TYPE_BOOL,
      self::KEY_PHOTOSWIPE_INTERVAL => self::TYPE_NUM,
      self::KEY_THUMBNAIL_LINKTO => self::TYPE_STRING,
      self::KEY_THUMBNAIL_CAPTION => self::TYPE_BOOL,
      self::KEY_THUMBNAIL_DESC => self::TYPE_BOOL,
      self::KEY_THUMBNAIL_CAT_DESC => self::TYPE_STRING,
      self::KEY_CATEGORY_WELLS => self::TYPE_STRING,
      self::KEY_LOGO_IMAGE_ENABLED => self::TYPE_BOOL,
      self::KEY_LOGO_IMAGE_PATH => self::TYPE_STRING,
      self::KEY_QUICKSEARCH_NAVBAR => self::TYPE_BOOL,
      self::KEY_CAT_DESCRIPTIONS => self::TYPE_BOOL,
      self::KEY_CAT_NB_IMAGES => self::TYPE_BOOL,
      self::KEY_SOCIAL_ENABLED => self::TYPE_BOOL,
      self::KEY_SOCIAL_BUTTONS => self::TYPE_BOOL,
      self::KEY_SOCIAL_TWITTER => self::TYPE_BOOL,
      self::KEY_SOCIAL_FACEBOOK => self::TYPE_BOOL,
      self::KEY_SOCIAL_PINTEREST => self::TYPE_BOOL,
      self::KEY_SOCIAL_VK => self::TYPE_BOOL,
      self::KEY_COMMENTS_TYPE => self::TYPE_STRING,
      self::KEY_COMMENTS_DISQUS_SHORTNAME => self::TYPE_STRING,
      self::KEY_TAG_CLOUD_TYPE => self::TYPE_STRING,
      self::KEY_CUSTOM_CSS => self::TYPE_FILE,
      self::KEY_THUMBNAIL_NB_IMAGES => self::TYPE_BOOL,
      self::KEY_VIEW_DEFAULT => self::TYPE_STRING,
      self::KEY_VIEW_TOGGLE => self::TYPE_BOOL,
      self::KEY_TEXT_CONTRAST => self::TYPE_NUM,
      self::KEY_ABOUT_TITLE => self::TYPE_STRING,
      self::KEY_ABOUT_PIWIGO => self::TYPE_STRING,
      // A file, like the Custom CSS: a legal notice may outgrow the conf row (a
      // TEXT column shared by every setting, once JSON-escaped).
      self::KEY_ABOUT_NOTICE => self::TYPE_FILE,
  );

  /**
   * Values cleaned before they are stored, by key (About:: methods). The notice is
   * HTML from the rich editor: sanitized here, and again before display.
   */
  private $normalizers = array(
      self::KEY_ABOUT_TITLE => 'normalizeTitle',
      self::KEY_ABOUT_PIWIGO => 'normalizePiwigoMode',
      self::KEY_ABOUT_NOTICE => 'cleanNotice',
  );

  /**
   * Content typed by the admin, kept by reset() (fleet doctrine CONFIG-MANAGER,
   * "_preserve_on_reset"). Everything else is a setting and goes back to its
   * default. Never a key of $defaults: it is not a setting, and must never be
   * stored.
   *
   * - custom_css: free CSS, stored as local/bootstrap_darkroom/custom.css.
   * - logo_image_path, page_header_image: paths / URLs of the gallery's own
   *   images. Their switches (logo_image_enabled, page_header...) are reset.
   * - comments_disqus_shortname: the gallery's Disqus account. comments_type is
   *   reset, so Disqus is no longer used until it is selected again.
   * - about_title, about_notice: the About page's title and legal notice, both
   *   written by the webmaster. about_piwigo is a setting: it is reset.
   */
  private $preserve_on_reset = array(
      self::KEY_CUSTOM_CSS,
      self::KEY_LOGO_IMAGE_PATH,
      self::KEY_PAGE_HEADER_IMAGE,
      self::KEY_COMMENTS_DISQUS_SHORTNAME,
      self::KEY_ABOUT_TITLE,
      self::KEY_ABOUT_NOTICE,
  );

  private $config = array();

  /** Keys present in the stored row, before defaults fill the gaps. */
  private $stored_keys = array();

  private $files = array();

  public function __construct() {
    global $conf;

    // Initialise the files array
    $this->initFiles();

    // Create initial config if necessary
    if (!isset($conf[self::CONF_PARAM])) {
      $this->createDefaultConfig();
      return;
    }

    // Load and JSON decode the config
    $loaded = json_decode($conf[self::CONF_PARAM], true);
    $this->stored_keys = is_array($loaded) ? array_keys($loaded) : array();

    // Check for current version
    if (isset($loaded[self::KEY_VERSION]) && $loaded[self::KEY_VERSION] == self::CONF_VERSION) {
      $this->config = $loaded;
      // A key missing from a row stored at the current version gets its default,
      // in memory only (piwigo_local#1846). A stored null stays null.
      foreach ($this->defaults as $key => $default) {
        if (!array_key_exists($key, $this->config)) {
          $this->config[$key] = $default;
        }
      }
      return;
    }

    // Invalid or old config: rebuild it in memory (defaults + stored values).
    // Construction is a read, and this runs on every public request: the row is
    // rewritten at the next explicit save(), never here (#61).
    $this->createDefaultConfig();
    if (is_array($loaded)) {
      $this->populateConfig($loaded);
    }
  }

  /**
   * Data folder of the theme under the gallery's local/: the custom CSS and the legal
   * notice live there. The theme owns it, delete() removes it (LIFECYCLE-API).
   *
   * @return string With its trailing slash.
   */
  public static function dataDir() {
    return PHPWG_ROOT_PATH . PWG_LOCAL_DIR . 'bootstrap_darkroom/';
  }

  private function initFiles() {
    $this->files[self::KEY_CUSTOM_CSS] = self::dataDir() . 'custom.css';
    $this->files[self::KEY_ABOUT_NOTICE] = self::dataDir() . 'about-notice.html';
  }

  public function __set($key, $value) {
    if (array_key_exists($key, $this->defaults)) {
      if (isset($this->normalizers[$key])) {
        $value = call_user_func(array(__NAMESPACE__ . '\About', $this->normalizers[$key]), $value);
      }
      if ($key === self::KEY_TEXT_CONTRAST) {
        $value = self::clampContrast($value);
      }
      switch ($this->types[$key]) {
        case self::TYPE_STRING:
          $this->config[$key] = !empty($value) ? $value : null;
          break;
        case self::TYPE_BOOL:
          $this->config[$key] = $value ? true : false;
          break;
        case self::TYPE_NUM:
          $this->config[$key] = is_numeric($value) ? $value : $this->defaults[$key];
          break;
        case self::TYPE_FILE:
          $this->saveFile($key, $value);
          break;
      }
    }
  }

  /**
   * A text contrast level (#83): an integer 0-100 whatever the input. Applied when
   * the setting is written and again when it is rendered, so that a tampered row
   * never reaches the <style> element of header.tpl.
   *
   * @param  mixed $value Posted or stored value.
   * @return int
   */
  public static function clampContrast($value) {
    if (!is_numeric($value)) {
      return 0;
    }
    return (int) max(0, min(100, round((float) $value)));
  }

  public function __get($key) {
    if (array_key_exists($key, $this->defaults)) {
      switch ($this->types[$key]) {
        case self::TYPE_STRING:
        case self::TYPE_BOOL:
        case self::TYPE_NUM:
          return $this->config[$key];
        case self::TYPE_FILE:
          return $this->loadFile($key);
      }
    } else {
      return null;
    }
  }

  public function __isset($key) {
    return isset($this->config[$key]);
  }

  /**
   * The loaded configuration: a stored null stays null, and a key missing from
   * the stored row holds its default (isStored() tells them apart). The Custom
   * CSS is not in it (it is a file, read through __get()). Used by the settings
   * export.
   *
   * @return array
   */
  public function toArray() {
    return $this->config;
  }

  /**
   * The view the public pages render: 'list', 'grid', or '' (grid, nothing chosen yet).
   *
   * - Toggle hidden: the view is imposed. The configured default applies and the
   *   visitor's 'view' cookie is ignored, whatever an earlier visit left in it.
   * - Toggle shown: the visitor's cookie wins over the default, which only applies
   *   when there is no cookie. A default of 'grid' with no cookie stays '', the
   *   markup the theme has always produced for a visitor who never clicked.
   *
   * @param  mixed $cookie The raw 'view' cookie, null when absent.
   * @return string 'list', 'grid' or ''.
   */
  public function effectiveView($cookie) {
    $default = (isset($this->config[self::KEY_VIEW_DEFAULT]) && $this->config[self::KEY_VIEW_DEFAULT] === 'list') ? 'list' : 'grid';
    if (isset($this->config[self::KEY_VIEW_TOGGLE]) && !$this->config[self::KEY_VIEW_TOGGLE]) {
      return $default;
    }
    if (is_string($cookie) && $cookie !== '') {
      return $cookie === 'list' ? 'list' : 'grid';
    }
    return $default === 'list' ? 'list' : '';
  }

  /**
   * Whether the stored row holds this key: false for a setting added after the
   * last save, which only has its default in memory.
   *
   * @param  string $key
   * @return bool
   */
  public function isStored($key) {
    return in_array($key, $this->stored_keys, true);
  }

  /**
   * Light / dark mode (#81): the visitor picks one of two skins. Any other stored
   * value is single mode, today's behaviour.
   *
   * @return bool
   */
  public function isPairMode() {
    return isset($this->config[self::KEY_COLOR_MODE]) && $this->config[self::KEY_COLOR_MODE] === self::COLOR_MODE_PAIR;
  }

  /**
   * Puts the skin and the navbar set of one mode in the keys every template reads
   * (bootstrap_theme, navbar_*), so that header.tpl, menubar.tpl and the child
   * themes need no change. In memory only: the public side never saves, and the
   * admin panel builds its own Config.
   *
   * A mode whose skin is empty (never chosen) leaves the single-mode keys as they are.
   *
   * @param  string $mode Skins::LIGHT or Skins::DARK.
   * @return void
   */
  public function applyColorMode($mode) {
    if (!$this->isPairMode() || ($mode !== Skins::LIGHT && $mode !== Skins::DARK)) {
      return;
    }
    $skin = isset($this->config['bootstrap_theme_' . $mode]) ? $this->config['bootstrap_theme_' . $mode] : null;
    if (!is_string($skin) || $skin === '') {
      return;
    }
    $this->config[self::KEY_BOOTSTRAP_THEME] = $skin;
    foreach (array('navbar_main_style', 'navbar_main_bg', 'navbar_contextual_style', 'navbar_contextual_bg') as $key) {
      $value = isset($this->config[$key . '_' . $mode]) ? $this->config[$key . '_' . $mode] : null;
      if (is_string($value) && $value !== '') {
        $this->config[$key] = $value;
      }
    }
  }

  public function fromPost(array $post) {
    foreach (array_keys($this->defaults) as $key) {
      $this->__set($key, isset($post[$key]) ? stripslashes($post[$key]) : null);
    }
  }

  public function save() {
    // conf_update_param() only escapes the array/object branch, where it does
    // addslashes(serialize($value)). A string value goes through
    // boolean_to_string(), which returns it untouched, and is then interpolated
    // straight into the INSERT. A JSON payload is a string, and json_encode()
    // does not escape single quotes: any setting containing an apostrophe
    // breaks the query.
    //
    // Escaping here rather than passing the raw array on purpose: the array
    // branch would store serialize() output, while __construct() reads the row
    // back with json_decode(). Switching the stored format would make every
    // existing installation decode null on upgrade and silently fall back to
    // the default configuration.
    //
    // Proposed upstream as Piwigo/piwigo-bootstrap-darkroom#422.
    conf_update_param(self::CONF_PARAM, addslashes(json_encode($this->config)));
  }

  /**
   * Back to the defaults, for the whole theme, then saved: every setting is reset,
   * except the content listed in $preserve_on_reset. A preserved stored value is
   * copied back over its default; a preserved file is left untouched, a file that
   * is not preserved is deleted (its default is "no file").
   */
  public function reset() {
    $kept = array();
    foreach ($this->preserve_on_reset as $key) {
      if ($this->types[$key] !== self::TYPE_FILE && array_key_exists($key, $this->config)) {
        $kept[$key] = $this->config[$key];
      }
    }
    foreach ($this->types as $key => $type) {
      // file_exists(): saveFile() would create an empty file where there is none.
      if ($type === self::TYPE_FILE && !in_array($key, $this->preserve_on_reset, true)
          && file_exists($this->files[$key])) {
        $this->saveFile($key, null);
      }
    }
    $this->createDefaultConfig();
    foreach ($kept as $key => $value) {
      $this->config[$key] = $value;
    }
    $this->save();
  }

  private function createDefaultConfig() {
    $this->config = $this->defaults;
    $this->config[self::KEY_VERSION] = self::CONF_VERSION;
  }

  private function populateConfig(array $config) {
    foreach (array_keys($this->defaults) as $key) {
      if (isset($config[$key])) {
        $this->config[$key] = $config[$key];
      }
    }
  }
  private function saveFile($key, $content) {
    $file = $this->files[$key];
    $dir = dirname($file);
    if (!file_exists($dir)) {
      mkdir($dir, 0755, true);
    }
    if (empty($content)) {
      // No content, no file: never an empty one left behind.
      if (file_exists($file)) {
        unlink($file);
      }
    } else {
      file_put_contents($file, $content);
    }
  }
                                                                                                                                                                                                   
  private function loadFile($key) {
    $file = $this->files[$key];
    if (file_exists($file)) {
      return file_get_contents($file);
    } else {
      return null;
    }
  }
}
?>
