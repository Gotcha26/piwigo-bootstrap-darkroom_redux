<?php
/**
 * Free update channel: removed, PEM announces the versions (piwigo_local#2275).
 *
 * The theme is updated through its own page of the Piwigo extension catalogue (PEM), by the core's
 * extension manager: it no longer checks anything itself. This guard states what THE THEME declares,
 * never what a hub common does with it:
 *   1. the files that build the ws method table carry no free_update block, no call to
 *      jm_ws_methods_free_update(), no freeUpdateInstall method (both quote styles);
 *   2. BEHAVIOUR: with a stand-in for the hub registrar that returns a witness method, no
 *      bd_admin_*_methods() function of the theme renders it;
 *   3. the manifest injects none of the channel's commons, nor jm-http.php, which only served it;
 *   4. the admin panel neither loads nor calls the channel, its descriptor fragment is gone, and no
 *      "Re-check" address is given to the Help & support block, which would then show a button that
 *      does nothing;
 *   5. obsolete.list removes from an updated gallery every file the channel had laid down.
 *
 * ⚠ STATIC ANALYSIS plus calls of the theme's own functions: no Piwigo core, no injected commons,
 * so it runs in a fresh clone.
 *
 * Run: php tests/test_free_channel_retired.php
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

// ── 3. Manifest: neither the channel's commons nor jm-http.php are injected ──
$env = $root . '/.local/scripts/.env.project';
$commons = array('INJECT_PHP_COMMONS' => array(), 'INJECT_TPL_COMMONS' => array());
foreach (is_file($env) ? file($env, FILE_IGNORE_NEW_LINES) : array() as $line) {
  foreach (array_keys($commons) as $key) {
    if (strpos(ltrim($line), $key . '=') === 0) {
      $commons[$key] = array_map('trim', explode(',', substr($line, strpos($line, '=') + 1)));
    }
  }
}
bd_assert(count($commons['INJECT_TPL_COMMONS']) > 5, 'INJECT_TPL_COMMONS read from the manifest (anti-vacuity)');
bd_assert(!array_intersect(array('jm-free-update-confirm.tpl', 'jm-free-update-banner.tpl'), $commons['INJECT_TPL_COMMONS']),
  'INJECT_TPL_COMMONS names neither jm-free-update-confirm.tpl nor jm-free-update-banner.tpl');
bd_assert(in_array('jm-admin-shell.tpl', $commons['INJECT_TPL_COMMONS'], true),
  'INJECT_TPL_COMMONS still names jm-admin-shell.tpl (anti-vacuity)');
bd_assert(!array_intersect(array('jm-free-update.php', 'jm-free-update.lang.php', 'jm-http.php'), $commons['INJECT_PHP_COMMONS']),
  'INJECT_PHP_COMMONS names none of jm-free-update.php, jm-free-update.lang.php, jm-http.php');
bd_assert(in_array('jm-boot.php', $commons['INJECT_PHP_COMMONS'], true),
  'INJECT_PHP_COMMONS still names jm-boot.php (anti-vacuity)');

// ── 4. Admin panel: no load, no call, no descriptor fragment, no "Re-check" address ──
// admin/save.php is required in section 2; bd_admin_save_methods() proves it (section 1).
bd_assert(!function_exists('bd_free_update_descriptor'), 'bd_free_update_descriptor() is no longer defined');
$code = array();
foreach (array('admin/admin.inc.php', 'admin/save.php', 'admin/descriptor.php') as $rel) {
  $raw = (string) file_get_contents($root . '/' . $rel);
  $code[$rel] = jm_test_strip_comments($raw, 'php');
  // bd_free_update_descriptor: a call left behind would be a fatal error on the admin page.
  bd_assert(preg_match('/jm_free_update|jm-free-update|bd_free_update_descriptor|[\'"]update[\'"]\s*=>/', $code[$rel]) === 0,
    "$rel: no jm_free_update, no jm-free-update, no bd_free_update_descriptor, no 'update' key");
  // Read WITH its comments: without the channel, a "Re-check" button would do nothing. Any case, to cover both
  // forms: the descriptor key recheck_url and the variable JM_HELP_RECHECK_URL assigned directly.
  bd_assert(preg_match_all('/recheck_url/i', $raw) === 0, "$rel: recheck_url is never named, in any case, comments included");
}
bd_assert(strpos($code['admin/admin.inc.php'], "jm_help_support_boot(\$template, \$bd_descriptor, array('inline' => false))") !== false,
  'admin.inc.php: the Help & support block still receives the descriptor (anti-vacuity)');
bd_assert(strpos($code['admin/descriptor.php'], "'support' =>") !== false
  && strpos($code['admin/descriptor.php'], "'partial'") !== false,
  'descriptor.php: the header and support blocks are read (anti-vacuity)');

// ── 5. obsolete.list lists every file the channel had laid down ─────────────
$obsolete = array_map('trim', file($root . '/obsolete.list', FILE_IGNORE_NEW_LINES));
foreach (array('admin/template/jm-free-update-confirm.tpl', 'include/jm-free-update.php', 'include/jm-free-update.lang.php',
               'admin/template/jm-free-update-banner.tpl', 'include/jm-http.php') as $path) {
  bd_assert(in_array($path, $obsolete, true), "obsolete.list lists $path");
}

exit($fail > 0 ? 1 : 0);
