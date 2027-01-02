<?php
/**
 * delete(): the uninstallation removes EVERYTHING the theme owns (redux issue #87,
 * LIFECYCLE-API § Désinstallation, piwigo_local#1749).
 *
 * The core does not touch a theme's configuration when it deletes the theme: delete() is the
 * only place that can. It used to keep the 'bootstrap_darkroom' row ("a reinstall must find its
 * settings back"); the decision is the opposite, as for every extension. Gone with it:
 *   - the settings row 'bootstrap_darkroom' and the keys inherited from the original,
 *   - the lineage stamp 'bootstrap_darkroom_lineage',
 *   - the former free update channel's keys 'bd_free_update_*',
 *   - the data folder local/bootstrap_darkroom/ (custom CSS, legal notice).
 * Never touched: any other row, any other folder of local/.
 *
 * METHOD: a sandbox copy of the theme's maintain.inc.php and include/ receives the hub's REAL
 * jm-config-purge.php and jm-data-dir.php (as the build injects them); the core is doubled at its boundary only (the
 * config table as an array, ThemeMaintain). A real folder tree stands in for the gallery's local/.
 *
 * Run: php tests/test_delete.php (needs the workspace hub ../.local).
 */

$fail = 0;
function bd_assert($c, $m) {
  global $fail;
  if (!$c) {
    fwrite(STDERR, "FAIL: $m\n");
    $fail++;
  } else {
    echo "ok: $m\n";
  }
}

function bd_rm_tree($dir) {
  if (is_link($dir)) {
    @unlink($dir) || @rmdir($dir);
    return;
  }
  if (!is_dir($dir)) {
    return;
  }
  foreach (scandir($dir) as $n) {
    if ($n !== '.' && $n !== '..') {
      is_dir($dir . '/' . $n) && !is_link($dir . '/' . $n) ? bd_rm_tree($dir . '/' . $n) : (@unlink($dir . '/' . $n) || @rmdir($dir . '/' . $n));
    }
  }
  @rmdir($dir);
}

$root = dirname(__DIR__);
require_once __DIR__ . '/_hub.php';
$hub = jm_test_hub_root();
if (!is_readable($hub . '/include/jm-config-purge.php')) {
  fwrite(STDERR, "FAIL: hub common not found ($hub/include/jm-config-purge.php)\n");
  exit(1);
}

$tmp = sys_get_temp_dir() . '/bd_del_' . getmypid() . '_' . uniqid();
$box = $tmp . '/theme';
mkdir($box . '/admin', 0777, true);
mkdir($box . '/include', 0777, true);
copy($root . '/admin/maintain.inc.php', $box . '/admin/maintain.inc.php');
foreach (glob($root . '/include/*.php') as $file) {
  copy($file, $box . '/include/' . basename($file));
}
copy($hub . '/include/jm-config-purge.php', $box . '/include/jm-config-purge.php');
copy($hub . '/include/jm-data-dir.php', $box . '/include/jm-data-dir.php');

// The gallery: its local/ folder, with the theme's data folder and its neighbours.
define('PHPWG_ROOT_PATH', $tmp . '/gallery/');
define('PWG_LOCAL_DIR', 'local/');
define('CONFIG_TABLE', 'piwigo_config');
$local = PHPWG_ROOT_PATH . PWG_LOCAL_DIR;
mkdir($local . 'bootstrap_darkroom/sub', 0777, true);
file_put_contents($local . 'bootstrap_darkroom/custom.css', 'body{}');
file_put_contents($local . 'bootstrap_darkroom/about-notice.html', '<p>x</p>');
file_put_contents($local . 'bootstrap_darkroom/sub/deep.txt', 'x');
mkdir($local . 'other_extension/data', 0777, true);
file_put_contents($local . 'other_extension/data/kept.txt', 'x');
mkdir($local . 'config', 0777, true);
file_put_contents($local . 'config/database.inc.php', '<?php');
// A link inside the data folder: removed on its own, its target (outside) is never followed.
$outside = $tmp . '/outside';
mkdir($outside, 0777, true);
file_put_contents($outside . '/precious.txt', 'keep');
// On Windows a junction needs no privilege, and PHP 7.4 does not see it as a link (hub #2393).
if (DIRECTORY_SEPARATOR === '\\') {
  exec('cmd /c mklink /J ' . escapeshellarg(str_replace('/', '\\', $local . 'bootstrap_darkroom/sub/link'))
    . ' ' . escapeshellarg(str_replace('/', '\\', $outside)) . ' 2>&1');
  clearstatcache();
  $linked = is_file($local . 'bootstrap_darkroom/sub/link/precious.txt');
} else {
  $linked = @symlink($outside, $local . 'bootstrap_darkroom/sub/link');
}

// The core's boundary: ThemeMaintain, and the config table.
class ThemeMaintain {
}
$GLOBALS['bd_config_rows'] = array(
  'bootstrap_darkroom'                      => '{"conf_version":24}',
  'bootstrap_darkroom_lineage'              => '{"version":"0.1.0"}',
  'bootstrap_darkroom_navbar_main_style'    => 'navbar-dark',
  'bd_free_update_cache'                    => '{}',
  'bd_free_update_dismissed'                => '2026-11-01',
  'bd_unrelated'                            => 'kept',
  'bootstrap_other'                         => 'kept',
  'bcbg_conf'                               => 'kept',
  'mosaic_conf'                             => 'kept',
);
function pwg_query($sql) {
  $rows =& $GLOBALS['bd_config_rows'];
  if ($sql === 'SELECT param FROM piwigo_config') {
    $out = array();
    foreach (array_keys($rows) as $p) {
      $out[] = array('param' => $p);
    }
    return $out;
  }
  if (preg_match('/^DELETE FROM piwigo_config WHERE param IN \((.*)\)$/', $sql, $m)) {
    foreach (explode(',', $m[1]) as $quoted) {
      unset($rows[trim($quoted, '"')]);
    }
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

require $box . '/admin/maintain.inc.php';
$maintain = new bootstrap_darkroom_maintain();
$maintain->delete();

$left = array_keys($GLOBALS['bd_config_rows']);
sort($left);
bd_assert($left === array('bcbg_conf', 'bd_unrelated', 'bootstrap_other', 'mosaic_conf'),
  'delete(): no row of the theme is left (settings, lineage stamp, inherited keys, former update channel), every other row stays (' . implode(',', $left) . ')');
bd_assert(!isset($GLOBALS['bd_config_rows']['bootstrap_darkroom_lineage']), 'delete(): the lineage stamp goes with the theme');
bd_assert(!isset($GLOBALS['bd_config_rows']['bootstrap_darkroom']), 'delete(): the settings row goes with the theme');
bd_assert(!is_dir($local . 'bootstrap_darkroom'), 'delete(): the data folder local/bootstrap_darkroom/ is gone, contents included');
bd_assert(is_file($local . 'other_extension/data/kept.txt'), 'delete(): never touches the data folder of another extension');
bd_assert(is_file($local . 'config/database.inc.php'), 'delete(): never touches local/config/');
if ($linked) {
  bd_assert(is_file($outside . '/precious.txt'), 'delete(): a link inside the data folder is removed alone, its target is never followed');
} else {
  echo "skip: symlink() unavailable on this machine, the link case is not exercised\n";
}

// A second delete() (the folder is already gone, nothing left to purge) is harmless.
$maintain->delete();
bd_assert(!is_dir($local . 'bootstrap_darkroom'), 'delete(): run again with nothing left, no error');

bd_rm_tree($tmp);
echo $fail === 0 ? "\nAll good.\n" : "\n$fail failure(s).\n";
exit($fail === 0 ? 0 : 1);
