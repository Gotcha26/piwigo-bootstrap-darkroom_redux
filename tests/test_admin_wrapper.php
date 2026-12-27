<?php
/**
 * The panel's root wrapper: its id is the installed folder's name, derived from a constant, and it reads
 * the admin theme from the shared variable (redux issue #101; piwigo_local#1834 and #1709).
 *
 * Why: the script of the panel (getElementById, the tabs root, the dirty tracker) hangs on that id. A literal copied around drifts from the folder, and the old private variable
 * BD_THEME was the one name the wrapper read besides the shared JM_ADMIN_THEME of THEME-DETECTION.
 *
 * Property, on the files that carry it:
 *  1. bd-landing.tpl: the wrapper's id is {$BD_WRAPPER_ID}, its data-theme comes from $JM_ADMIN_THEME;
 *  2. admin.inc.php: BD_ID is basename(dirname(__DIR__)) (the root of the theme, seen from admin/), and the
 *     page assigns BD_WRAPPER_ID => BD_ID (a bare constant) and JM_ADMIN_THEME; BD_THEME is gone;
 *  3. no literal 'bd-admin' id is left in the script, the stylesheet or the templates (the JS selectors
 *     follow the id, through wrapperId);
 *  4. the template hands wrapperId to the script, which reads it;
 *  5. admin.inc.php loads jm-icons.php and assigns the status glyphs: JM_ICONS_JSON (data-jm-icons of
 *     jm-admin-shell.tpl) and JM_ICONS, the table offered to the shared templates, which none of those
 *     injected today reads. Injecting the common only drops the file; unassigned, a template silently
 *     falls back to its defaults;
 *  6. the stylesheet never names the wrapper's id (piwigo_local#2307): its tokens sit on the shell
 *     frontier, .jm-plugin-admin, and its dark rules under .jm-plugin-admin[data-theme="dark"].
 *
 * Run: php tests/test_admin_wrapper.php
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

$root = dirname(__DIR__);
$tpl  = file_get_contents($root . '/admin/template/bd-landing.tpl');
$page = file_get_contents($root . '/admin/admin.inc.php');
$js   = file_get_contents($root . '/admin/assets/js/bd-admin.js');
$scss = file_get_contents($root . '/admin/assets/css/bd-admin.scss');
$body = file_get_contents($root . '/admin/template/bd-body.tpl');

// Smarty comments out of the template before reading it.
$tpl_code = preg_replace('/\{\*.*?\*\}/s', '', $tpl);

preg_match('/<div\b[^>]*\bjm-plugin-admin\b[^>]*>/', $tpl_code, $wrapper);
$wrapper = isset($wrapper[0]) ? $wrapper[0] : '';
bd_assert($wrapper !== '', 'bd-landing.tpl: the root wrapper .jm-plugin-admin is there');
bd_assert(preg_match('/\bid="\{\$BD_WRAPPER_ID(\|[^}]*)?\}"/', $wrapper) === 1,
  'bd-landing.tpl: the wrapper id is {$BD_WRAPPER_ID}, never a literal');
bd_assert(strpos($wrapper, '$JM_ADMIN_THEME') !== false && strpos($wrapper, 'BD_THEME') === false,
  'bd-landing.tpl: the wrapper reads $JM_ADMIN_THEME, the shared variable (no private BD_THEME)');
bd_assert(preg_match('/wrapperId:\s*\'\{\$BD_WRAPPER_ID\|escape:\'javascript\'\}\'/', $tpl_code) === 1,
  'bd-landing.tpl: hands the id to the script as BDAdmin.wrapperId');

// PHP without comments.
$code = '';
foreach (token_get_all($page) as $t) {
  if (is_array($t) && ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
    continue;
  }
  $code .= is_array($t) ? $t[1] : $t;
}
bd_assert(preg_match('/define\(\s*\'BD_ID\'\s*,\s*basename\(\s*dirname\(\s*__DIR__\s*\)\s*\)\s*\)/', $code) === 1,
  'admin.inc.php: BD_ID = basename(dirname(__DIR__)), the theme folder as seen from admin/');
bd_assert(preg_match('/\'BD_WRAPPER_ID\'\s*=>\s*BD_ID\s*,/', $code) === 1,
  'admin.inc.php: BD_WRAPPER_ID is assigned the bare constant BD_ID');
bd_assert(preg_match('/\'JM_ADMIN_THEME\'\s*=>\s*\$bd_theme/', $code) === 1 && strpos($code, "'BD_THEME'") === false,
  'admin.inc.php: assigns JM_ADMIN_THEME (this page does not go through jm_assign_header()), no BD_THEME');

// Status glyphs: loaded, then assigned, then rendered.
$pos_load   = strpos($code, "bd_admin_require('jm-icons.php'");
$pos_icons  = preg_match('/\'JM_ICONS\'\s*=>\s*jm_icons_table\(\)/', $code, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : false;
$pos_json   = preg_match('/\'JM_ICONS_JSON\'\s*=>\s*jm_icons_json\(\)/', $code, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : false;
$pos_render = strpos($code, 'set_filenames(');
bd_assert($pos_load !== false, 'admin.inc.php: loads jm-icons.php through bd_admin_require()');
bd_assert($pos_icons !== false && $pos_load !== false && $pos_load < $pos_icons && $pos_icons < $pos_render,
  'admin.inc.php: assigns JM_ICONS after loading the common, before the render');
bd_assert($pos_json !== false && $pos_load !== false && $pos_load < $pos_json && $pos_json < $pos_render,
  'admin.inc.php: assigns JM_ICONS_JSON after loading the common, before the render');
bd_assert(preg_match('/if \(function_exists\(\'jm_icons_table\'\)\) \{[^}]*\'JM_ICONS\'[^}]*\'JM_ICONS_JSON\'/', $code) === 1,
  'admin.inc.php: both are assigned under function_exists(), the page still renders without the common');

// The folder name of the theme is what the constant yields once installed.
bd_assert(basename(dirname($root . '/admin/admin.inc.php', 2)) === basename($root),
  'BD_ID resolves to the root folder of the theme from admin/admin.inc.php');

// No literal id left anywhere.
foreach (array('bd-admin.js' => $js, 'bd-admin.scss' => $scss, 'bd-body.tpl' => $body, 'bd-landing.tpl' => $tpl_code) as $name => $src) {
  // The file NAME 'bd-admin.js' / 'bd-admin.css' is not the id: strip it before looking.
  $bare = preg_replace('/bd-admin\.(js|css|scss)\b/', '', $src);
  bd_assert(preg_match('/#bd-admin\b|[\'"]bd-admin[\'"]|id="bd-admin"/', $bare) !== 1,
    "$name: no literal 'bd-admin' id or selector left");
}
// Sass comments out of the stylesheet: only the selectors matter.
$scss_code = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $scss);
bd_assert(stripos($scss_code, '#bootstrap_darkroom') === false,
  'bd-admin.scss: no rule hangs on the wrapper id, #bootstrap_darkroom');
bd_assert(preg_match('/^\.jm-plugin-admin \{[^}]*--jm-code-editor-height:/m', $scss_code) === 1,
  'bd-admin.scss: the code editor token sits on the shell frontier, .jm-plugin-admin');
bd_assert(preg_match('/^\.jm-plugin-admin\[data-theme="dark"\] \{/m', $scss_code) === 1,
  'bd-admin.scss: the dark rules sit under .jm-plugin-admin[data-theme="dark"]');
bd_assert(strpos($js, 'A.wrapperId') !== false && strpos($js, 'getElementById(A.wrapperId)') !== false,
  'bd-admin.js: finds the panel through BDAdmin.wrapperId');

echo $fail === 0 ? "\nAll good.\n" : "\n$fail failure(s).\n";
exit($fail === 0 ? 0 : 1);
