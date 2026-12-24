<?php
/**
 * Child process of test_lineage.php (leading "_": not a suite).
 *
 * Replays ONE request through the real include/lineage.php. IN_ADMIN is a
 * constant, so every scenario runs in its own process.
 *
 * Environment (set by the suite):
 *   BD_L_OUT         file where the events seen by the doubles are recorded (JSON)
 *   BD_L_IN_ADMIN    "1" defines IN_ADMIN (the script is admin.php), "0" leaves it undefined
 *   BD_L_ADMIN       "1" for an administrator
 *   BD_L_WEBMASTER   "1" for the webmaster
 *   BD_L_CONF        the $conf rows, as JSON
 *   BD_L_DB_VERSION  version column of the themes row ("" = no row)
 *   BD_L_FS_VERSION  Version: header of the theme files
 *   BD_L_PURGE_FAILS "1": the purge throws
 *   BD_L_HUB         the hub's root (.local/), where the REAL jm-conf.php is read
 *   BD_L_NO_CONF     "1": no common to load (a clone without a build)
 *   BD_L_LINEAGE     the copy of include/lineage.php to run, alone in its folder: the commons the
 *                    test runner lays in include/ must not reach it
 *   BD_L_MODE        "apply" (default: the admin page), "notify" (a public page), "activate" or "roundtrip"
 *
 * Doubles: only the Piwigo boundary (rights, SQL, template
 * purge, language, page). The guard, the classification and the actions are the
 * REAL ones. is_admin() / is_webmaster() default to fail-closed.
 */

$events = array('writes' => array(), 'queries' => 0, 'sql' => array(), 'purges' => 0, 'infos' => array());
register_shutdown_function(function () use (&$events) {
  file_put_contents(getenv('BD_L_OUT'), json_encode($events));
});

if (getenv('BD_L_IN_ADMIN') === '1') {
  define('IN_ADMIN', true);
}
define('PHPWG_ROOT_PATH', sys_get_temp_dir() . '/');
define('THEMES_TABLE', 'piwigo_themes');

function is_admin() {
  return getenv('BD_L_ADMIN') === '1';
}
function is_webmaster() {
  return getenv('BD_L_WEBMASTER') === '1';
}
function l10n($key) {
  return strpos($key, 'bd_lineage_pending') === 0 ? $key . ' %s' : $key;
}
function get_root_url() {
  return '/gallery/';
}
// No conf_update_param() double on purpose: the stamp is written by jm_conf_set() (the
// hub's REAL common, below), and a call to the core's function would die here, unknown.
define('CONFIG_TABLE', 'piwigo_config');

// The config table, as a store of rows: seeded from $conf, written by the REAL jm_conf_set().
$bd_store = json_decode(getenv('BD_L_CONF'), true);
function pwg_query($sql) {
  global $events, $bd_store;
  $events['queries']++;
  $events['sql'][] = $sql;
  if (strpos($sql, 'piwigo_themes') !== false) {
    $v = getenv('BD_L_DB_VERSION');
    return $v === '' ? array() : array(array('version' => $v));
  }
  if (preg_match('/^SELECT value FROM piwigo_config WHERE param="([a-z0-9_]+)" LIMIT 1$/', $sql, $m)) {
    return isset($bd_store[$m[1]]) ? array(array('value' => $bd_store[$m[1]])) : array();
  }
  if (preg_match('/^INSERT INTO piwigo_config \(param,value\) VALUES\("([a-z0-9_]+)","(.*)"\) ON DUPLICATE KEY UPDATE value="(.*)"$/s', $sql, $m)) {
    // What MySQL does with the escaped literal: the stored value is the UNescaped text.
    $bd_store[$m[1]] = stripslashes($m[2]);
    $events['writes'][$m[1]] = $bd_store[$m[1]];
    return array();
  }
  throw new RuntimeException('unexpected SQL: ' . $sql);
}
function pwg_db_fetch_assoc(&$rows) {
  return array_shift($rows);
}
function pwg_db_real_escape_string($s) {
  return addslashes($s);
}

// The election boundary: jm_boot_require_one() loads the hub's REAL jm-conf.php. BD_L_NO_CONF=1
// models a clone without a build (no jm-boot.php, no injected common): nothing to load.
if (getenv('BD_L_NO_CONF') !== '1') {
  function jm_boot_require_one($name, $dir) {
    $file = getenv('BD_L_HUB') . '/include/' . $name;
    if (!is_readable($file)) {
      return false;
    }
    require_once $file;
    return true;
  }
}

class BdFakeTemplate {
  public function delete_compiled_templates() {
    global $events;
    if (getenv('BD_L_PURGE_FAILS') === '1') {
      throw new RuntimeException('purge failed');
    }
    $events['purges']++;
  }
}
$template = new BdFakeTemplate();
$page = array('infos' => array());
$conf = json_decode(getenv('BD_L_CONF'), true);

$themeconf = sys_get_temp_dir() . '/bd_lineage_themeconf_' . getmypid() . '.php';
file_put_contents($themeconf, "<?php\n/*\nTheme Name: X\nVersion: " . getenv('BD_L_FS_VERSION') . "\n*/\n");

require getenv('BD_L_LINEAGE');
switch (getenv('BD_L_MODE')) {
  case 'notify':
    \BootstrapDarkroom\Lineage::notifyPending($themeconf);
    break;
  case 'activate':
    \BootstrapDarkroom\Lineage::recordActivation($themeconf);
    break;
  case 'roundtrip':
    // The stamp written with an apostrophe in its origin, read back as it was stored.
    $write = new ReflectionMethod('\BootstrapDarkroom\Lineage', 'writeStamp');
    if (PHP_VERSION_ID < 80100) {
      $write->setAccessible(true); // PHP 7.4 baseline; a no-op, and deprecated, from 8.1
    }
    $write->invoke(null, '0.1.0', "it's \"quoted\" \\ back");
    $events['roundtrip'] = jm_conf_get('bootstrap_darkroom_lineage');
    break;
  default:
    \BootstrapDarkroom\Lineage::apply($themeconf);
}

$events['infos'] = $page['infos'];
@unlink($themeconf);
