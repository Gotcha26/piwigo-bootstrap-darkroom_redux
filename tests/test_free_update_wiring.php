<?php
/**
 * Free update channel: the theme no longer wires the INSTALLATION (piwigo_local#2180).
 *
 * The channel announces a version; the update itself goes through the core's extension manager.
 * This guard states what THE THEME declares, never what the hub common does with it, so it passes
 * against the hub from before as well as the hub from after:
 *   1. the files that build the ws method table carry no free_update block, no call to
 *      jm_ws_methods_free_update(), no freeUpdateInstall method (both quote styles);
 *   2. BEHAVIOUR: with a stand-in for the hub registrar that returns a witness method, no
 *      bd_admin_*_methods() function of the theme renders it;
 *   3. the confirmation card is no longer injected, the banner still is;
 *   4. the channel descriptor keeps slug / dir / type and carries no ws_id key;
 *   5. obsolete.list lists the removed card.
 *
 * ⚠ STATIC ANALYSIS plus calls of the theme's own functions: no Piwigo core, no injected commons,
 * so it runs in a fresh clone.
 *
 * Run: php tests/test_free_update_wiring.php
 */

require_once __DIR__ . '/_hub.php';
jm_test_hub('zone_i18n.php');   // jm_test_strip_comments()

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

$root = dirname(__DIR__);

// ── 1. Form lock: the files that build the ws table ─────────────────────────
// Whole files, comments stripped, both quote styles: not only the first call located.
$saveSrc = '';
$expimpSrc = '';
foreach (array('admin/save.php', 'admin/export-import.php', 'admin/admin.inc.php') as $rel) {
  $src = jm_test_strip_comments((string) file_get_contents($root . '/' . $rel), 'php');
  if ($rel === 'admin/save.php') {
    $saveSrc = $src;
  } elseif ($rel === 'admin/export-import.php') {
    $expimpSrc = $src;
  }
  bd_assert(preg_match('/[\'"]free_update[\'"]/', $src) === 0
    && preg_match('/jm_ws_methods_free_update\s*\(/', $src) === 0
    && strpos($src, 'freeUpdateInstall') === false,
    "$rel: no 'free_update' string, no jm_ws_methods_free_update() call, no freeUpdateInstall");
}
bd_assert(strpos($saveSrc, 'function bd_admin_save_methods') !== false
  && strpos($expimpSrc, 'function bd_admin_expimp_methods') !== false,
  'save.php, export-import.php: the rest of the table (save, export / import) is located and survives the removal (anti-vacuity)');
bd_assert(strpos($saveSrc, 'function bd_admin_free_update_methods') === false,
  'save.php: the install method table function is gone');

// ── 2. Behaviour: no method function of the theme renders the install method ──
if (!defined('PHPWG_ROOT_PATH')) {
  define('PHPWG_ROOT_PATH', './');
}
// Stand-in for the hub registrar, BEFORE the require: it returns a witness method, as the
// current hub does for any extension handing it a block. The theme must not call it.
if (!function_exists('jm_ws_methods_free_update')) {
  function jm_ws_methods_free_update($cfg) {
    return array('bootstrap_darkroom.freeUpdateInstall' => array());
  }
}
require_once $root . '/include/config.php';   // Config, read by bd_admin_save_methods()
require_once $root . '/admin/save.php';
require_once $root . '/admin/export-import.php';

$rendered = array();
$callables = 0;
foreach (get_defined_functions()['user'] as $fn) {
  if (preg_match('/^bd_admin_.*_methods$/', $fn) === 1) {
    $callables++;
    $rendered = array_merge($rendered, (array) call_user_func($fn));
  }
}
bd_assert($callables >= 2, 'the theme\'s method table functions are found (anti-vacuity): ' . $callables);
bd_assert(!array_key_exists('bootstrap_darkroom.freeUpdateInstall', $rendered),
  'BEHAVIOUR: no bd_admin_*_methods() function renders the install method');

// ── 3. Manifest: the card is no longer injected, the banner still is ────────
$env = $root . '/.local/scripts/.env.project';
$tplCommons = '';
foreach (is_file($env) ? file($env, FILE_IGNORE_NEW_LINES) : array() as $line) {
  if (strpos(ltrim($line), 'INJECT_TPL_COMMONS=') === 0) {
    $tplCommons = trim(substr($line, strpos($line, '=') + 1));
    break;
  }
}
$list = array_map('trim', explode(',', $tplCommons));
bd_assert(count($list) > 5, 'INJECT_TPL_COMMONS read from the manifest (anti-vacuity)');
bd_assert(!in_array('jm-free-update-confirm.tpl', $list, true),
  'INJECT_TPL_COMMONS no longer names jm-free-update-confirm.tpl');
bd_assert(in_array('jm-free-update-banner.tpl', $list, true),
  'INJECT_TPL_COMMONS still names jm-free-update-banner.tpl');

// ── 4. Descriptor: slug / dir / type kept, no ws_id ─────────────────────────
bd_assert(function_exists('bd_free_update_descriptor'), 'bd_free_update_descriptor() is defined');
$themes = (object) array('fs_themes' => array('bootstrap_darkroom' => array('version' => '1.0.0')));
$desc = function_exists('bd_free_update_descriptor') ? bd_free_update_descriptor() : array();
$update = isset($desc['update']) && is_array($desc['update']) ? $desc['update'] : array();
bd_assert(isset($update['slug'], $update['dir'], $update['type']) && $update['type'] === 'theme',
  'the descriptor\'s "update" block keeps slug, dir and type=theme');
// Non-return guard: ws_id never figured in this descriptor (the slug makes the prefix).
bd_assert(!array_key_exists('ws_id', $update),
  'non-return guard: the descriptor\'s "update" block carries no ws_id key');

// ── 5. obsolete.list lists the removed card ─────────────────────────────────
$obsolete = array_map('trim', file($root . '/obsolete.list', FILE_IGNORE_NEW_LINES));
bd_assert(in_array('admin/template/jm-free-update-confirm.tpl', $obsolete, true),
  'obsolete.list lists admin/template/jm-free-update-confirm.tpl');

exit($fail > 0 ? 1 : 0);
