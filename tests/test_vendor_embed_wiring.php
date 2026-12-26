<?php
/**
 * Wiring of the embedded third-party libraries of the admin panel (piwigo_local#2181).
 *
 * The theme ships CodeMirror, CKEditor 5 and the two fonts of the admin shell in its ZIP, under
 * assets/vendor/, and serves them through the shared resolver jm-libs.php. When this wiring breaks, it
 * breaks silently: the page still renders, only a font, the code editor or the legal notice editor is
 * missing (both editors fall back to a plain textarea).
 *
 *  1. admin.inc.php loads jm-libs.php (INJECT_PHP_COMMONS drops the file, it does not load it), then
 *     registers the theme with the template engine, before anything is rendered.
 *  2. The CodeMirror stylesheet is resolved after the registration, and tested before it is written.
 *  3. The modal editor receives the theme's own resolver, by a bare call, after the registration.
 *  4. The configuration served is exercised with the hub's REAL commons and the closure admin.inc.php
 *     SHIPS, extracted from its source: never a copy written here.
 *  5. bd-body.tpl writes the resolver's tags, the core of CodeMirror before its mode.
 *  6. Neither the lifecycle, the method tables nor the scripts know the downloaded libraries any more.
 *  7. .env.project declares the new regime, and injects no common of the former one.
 *  8. obsolete.list removes from an updated gallery the files the ZIP no longer carries, and none it
 *     still carries: the removal happens AFTER the extraction.
 *
 * Out of scope: the public pages' own components (node_modules/, assets/fonts/, tools/vendor.json).
 *
 * Run: php tests/test_vendor_embed_wiring.php (needs the workspace hub ../.local).
 */
require_once __DIR__ . '/_hub.php';
jm_test_hub('commons.php');
jm_test_hub('sandbox.php');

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

/** Same as bd_assert() on a strict equality, showing what was found. */
function bd_same($got, $want, $m) {
  bd_assert($got === $want, $got === $want ? $m : $m . ' (got ' . var_export($got, true) . ')');
}

/**
 * True when the token at $pos starts a file-level statement: no brace open, and the previous statement
 * ended. A branch, braced or not, gives false: the call would only hold for some of the pages. Limit:
 * the alternative syntax (if (...): ... endif;) is not read.
 */
function bd_is_file_statement($code, $pos) {
  $at = 0;
  $depth = 0;
  $before = ';';
  foreach (token_get_all($code) as $t) {
    if ($at === $pos) {
      return $depth === 0 && ($before === ';' || $before === '}');
    }
    $id = is_array($t) ? $t[0] : null;
    $silent = in_array($id, array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true) || ($id === T_OPEN_TAG && $at === 0);
    $at += strlen(is_array($t) ? $t[1] : $t);
    if ($silent) {
      continue;
    }
    // A brace inside a text is part of a string token; those of an interpolation close with a bare "}".
    if ($t === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
      $depth++;
    } elseif ($t === '}') {
      $depth--;
    }
    $before = $t;
  }
  return false;
}

/** True when every position was found and they strictly increase. */
function bd_in_order(array $positions) {
  for ($i = 0, $n = count($positions); $i < $n; $i++) {
    if ($positions[$i] === false || ($i > 0 && $positions[$i] <= $positions[$i - 1])) {
      return false;
    }
  }
  return $positions !== array();
}

/**
 * Trimmed top-level arguments of every call of the global function $name in a source without comments.
 * Not calls: the definition, a method of the same name, a mention in a string.
 */
function bd_call_arguments($code, $name) {
  $tokens = token_get_all($code);
  $texts = array_map(function ($t) { return is_array($t) ? $t[1] : $t; }, $tokens);
  // Positions of the tokens that are not blank: the neighbourhood of a call is read on them.
  $useful = array_values(array_filter(array_keys($texts), function ($i) use ($texts) {
    return trim($texts[$i]) !== '';
  }));
  $calls = array();
  foreach ($useful as $k => $i) {
    // PHP 8 yields "\name" as one token, PHP 7.4 as two.
    if (strcasecmp(ltrim($texts[$i], '\\'), $name) !== 0
        || !isset($useful[$k + 1]) || $texts[$useful[$k + 1]] !== '('
        || ($k > 0 && in_array(strtolower($texts[$useful[$k - 1]]), array('function', '->', '?->', '::'), true))) {
      continue;
    }
    $args = array();
    $current = '';
    $depth = 0;
    for ($j = $useful[$k + 1] + 1, $n = count($texts); $j < $n; $j++) {
      if (in_array($texts[$j], array('(', '[', '{', '${'), true)) {
        $depth++;
      } elseif (in_array($texts[$j], array(')', ']', '}'), true)) {
        if ($depth === 0) {
          break;
        }
        $depth--;
      } elseif ($texts[$j] === ',' && $depth === 0 && !is_array($tokens[$j])) {
        $args[] = trim($current);
        $current = '';
        continue;
      }
      $current .= $texts[$j];
    }
    if ($args !== array() || trim($current) !== '') {
      $args[] = trim($current);
    }
    $calls[] = $args;
  }
  return $calls;
}

$root = dirname(__DIR__);
$raw = function ($rel) use ($root) {
  return (string) file_get_contents($root . '/' . $rel);
};
// Code without comments: a call quoted in a comment wires nothing.
$code = function ($rel) use ($raw) {
  return jm_test_strip_php_comments($raw($rel));
};
// Files tracked by git: the injected commons, gitignored, are not among them.
$tracked = array_values(array_filter(array_map('trim', explode("\n",
  (string) shell_exec('git -C ' . escapeshellarg($root) . ' ls-files 2>&1'))), 'strlen'));

// The expected declaration, key by key.
$expected = array(
  'fonts/Outfit-latin-var.woff2', 'fonts/SourceSans3-latin-var.woff2',
  'codemirror/codemirror.min.css', 'codemirror/codemirror.min.js', 'codemirror/mode/css.min.js',
  'ckeditor5/ckeditor5.umd.js', 'ckeditor5/ckeditor5.css', 'ckeditor5/translations/fr.umd.js',
);

$env = array();
foreach (file($root . '/.local/scripts/.env.project', FILE_IGNORE_NEW_LINES) as $line) {
  if (preg_match('/^((?:INJECT|BUILD)_[A-Z_]+)=(.*)$/', trim($line), $m)) {
    $env[$m[1]] = array_values(array_filter(array_map('trim', explode(',', $m[2])), 'strlen'));
  }
}
$declared = isset($env['INJECT_VENDOR_ASSETS']) ? $env['INJECT_VENDOR_ASSETS'] : array();

// ── 1. The admin entry point ────────────────────────────────────────────────
$admin        = $code('admin/admin.inc.php');
$pos_dispatch = strpos($admin, 'jm_ws_admin_page_dispatch(');
$pos_load     = strpos($admin, "jm_boot_require_one('jm-libs.php'");
$pos_register = strpos($admin, "jm_libs_register('bootstrap_darkroom'");
$pos_render   = strpos($admin, 'set_filenames(');
bd_assert($pos_load !== false, 'admin.inc.php loads jm-libs.php by a literal jm_boot_require_one()');
bd_assert(strpos($admin, "bd_admin_require('jm-libs.php'") === false,
  'admin.inc.php does not load jm-libs.php through bd_admin_require(), which the fleet guard cannot read');
bd_assert($pos_register !== false, 'admin.inc.php registers the theme with the resolver');
bd_assert($pos_register !== false && preg_match('/(function_exists|is_callable)\(\s*[\'"]jm_libs_/', $admin) === 0,
  'the registration is a bare call (no function_exists(\'jm_libs_...\') in the file)');
bd_assert($pos_register !== false && bd_is_file_statement($admin, $pos_register),
  'the registration is a file-level statement, in no branch');
bd_assert(bd_in_order(array($pos_dispatch, $pos_load, $pos_register, $pos_render)),
  'AJAX dispatcher (which exits), then load, then registration, then first render');
// The folder is derived, never written: a theme lives under themes/, in the folder it is installed in.
bd_same(bd_call_arguments($admin, 'jm_libs_register'),
  array(array("'bootstrap_darkroom'", '$bd_root', "get_root_url() . 'themes/' . BD_ID . '/'", '$template')),
  'the registration receives the root, the URL derived from the installed folder, and the template engine');

$sites = array();
$php_read = array();
foreach ($tracked as $rel) {
  if (substr($rel, -4) !== '.php' || preg_match('#^(tests|node_modules)/#', $rel)) {
    continue;
  }
  $php_read[] = $rel;
  if (strpos($code($rel), 'jm_libs_register(') !== false) {
    $sites[] = $rel;
  }
}
bd_assert(in_array('admin/admin.inc.php', $php_read, true) && in_array('themeconf.inc.php', $php_read, true),
  'admin.inc.php and themeconf.inc.php are among the PHP files read (anti-vacuity)');
bd_same($sites, array('admin/admin.inc.php'), 'a single file registers: a single rendering zone');

// ── 2. The CodeMirror stylesheet ────────────────────────────────────────────
$pos_css = strpos($admin, "\$bd_cm_css = jm_libs_url('bootstrap_darkroom', 'codemirror/codemirror.min.css');");
$pos_if  = strpos($admin, 'if ($bd_cm_css !== null');
bd_assert(bd_in_order(array($pos_register, $pos_css, $pos_if, strpos($admin, "append('head_elements'"), $pos_render)),
  'the CodeMirror stylesheet is resolved after the registration, by a literal key, and tested before it enters head_elements');
bd_assert(preg_match('/if \(\$bd_cm_css !== null[^{]*\{\s*\$template->append\(\'head_elements\',[^;]*htmlspecialchars\(\$bd_cm_css, ENT_QUOTES\)/', $admin) === 1,
  'the stylesheet is written only under its test, escaped (never href="")');

// ── 3. The modal editor ─────────────────────────────────────────────────────
$editor_calls = bd_call_arguments($admin, 'jm_rich_editor_assign_with');
$pos_editor   = strpos($admin, 'jm_rich_editor_assign_with(');
$pos_cond     = strpos($admin, "if (is_file(\$bd_tpl . 'jm-rich-editor-modal.tpl')) {");
$closure      = isset($editor_calls[0][1]) ? $editor_calls[0][1] : '';
bd_same(array(count($editor_calls), isset($editor_calls[0]) ? count($editor_calls[0]) : 0, isset($editor_calls[0][0]) ? $editor_calls[0][0] : ''),
  array(1, 2, '$template'), 'admin.inc.php calls jm_rich_editor_assign_with() once, with the engine and a resolver');
bd_assert(preg_match('/^function\s*\(\s*\$key\s*\)\s*\{\s*return\s+jm_libs_url\(\'bootstrap_darkroom\',\s*\$key\);\s*\}$/', $closure) === 1,
  'the resolver is a closure that calls jm_libs_url(\'bootstrap_darkroom\', $key)');
bd_assert(bd_in_order(array($pos_register, strpos($admin, "bd_admin_require('jm-rich-editor.php'"), $pos_cond, $pos_editor, $pos_render)),
  'registration, load of the editor, call, then render');
bd_assert($pos_cond !== false && bd_is_file_statement($admin, $pos_cond)
  && preg_match('/if \(is_file\(\$bd_tpl \. \'jm-rich-editor-modal\.tpl\'\)\) \{\s*jm_rich_editor_assign_with\(/', $admin) === 1,
  'the only condition around the call is the presence of the modal shell');
bd_assert(preg_match('/jm_rich_editor_assign_with\([^}]*\}\);\s*\$template->assign\(array\(\s*\'JM_RICH_EDITOR_PARTIAL\'/', $admin) === 1,
  'the same condition guards the assignment of the shell partial');
bd_assert($pos_editor !== false && preg_match('/(function_exists|is_callable)\(\s*[\'"]jm_rich_editor_/', $admin) === 0,
  'the editor call is bare: no function_exists(\'jm_rich_editor_...\')');
bd_same(bd_call_arguments($admin, 'jm_rich_editor_assign'), array(), 'admin.inc.php no longer calls jm_rich_editor_assign()');
bd_assert(preg_match('/@jm-rich-editor-regime commun\b[^\n]*\n(?:[^\n]*\n){0,3}\s*jm_rich_editor_assign_with\(/',
  str_replace("\r\n", "\n", $raw('admin/admin.inc.php'))) === 1,
  'the "commun" regime tag sits in the four lines above the call');

// ── 4. The configuration served ─────────────────────────────────────────────
$sb  = jm_test_sandbox('bd-libs');
$ext = $sb . 'ext';
bd_same(glob($sb . '*'), array(), 'the sandbox is empty (no leftover of a previous run)');
mkdir($ext . '/include', 0755, true);
define('PHPWG_ROOT_PATH', $sb);
$user = array('language' => 'fr_FR');
$lang = array();
// The resolver logs every refused key: to the sandbox, not to the screen.
ini_set('log_errors', '1');
ini_set('error_log', $sb . 'log.txt');
$bd_errors = array();
set_error_handler(function ($no, $msg) {
  $GLOBALS['bd_errors'][] = $msg;
  return true;
});
$write_manifest = function (array $keys) use ($ext) {
  file_put_contents($ext . '/include/jm-build-info.php',
    '<?php return ' . var_export(array('vendor_assets' => $keys), true) . ';');
};
foreach ($declared as $key) {
  $target = $ext . '/assets/vendor/' . $key;
  if (!is_dir(dirname($target))) {
    mkdir(dirname($target), 0755, true);
  }
  file_put_contents($target, 'x');
}
$write_manifest($declared);

jm_test_require_common('jm-libs.php');
jm_test_require_common('jm-rich-editor.php');

$resolver = null;
if ($closure !== '') {
  file_put_contents($sb . 'closure.php', '<?php return ' . $closure . ';');
  $resolver = include $sb . 'closure.php';
}
bd_assert(is_callable($resolver), 'the closure shipped by admin.inc.php is callable');
// A resolver that is not callable stops here: null would make the common take the former regime's one.
$served = function () use ($resolver) {
  $config = is_callable($resolver) ? jm_rich_editor_config(null, $resolver) : array();
  $urls = array();
  foreach (array('js', 'css', 'langJs') as $k) {
    // Without the version (?v=<file date>), which changes at every run.
    $urls[$k] = isset($config[$k]) ? preg_replace('/\?v=\d+$/', '', $config[$k]) : null;
  }
  return $urls;
};

jm_libs_register('bootstrap_darkroom', $ext, 'U');
bd_same($served(), array(
  'js'     => 'U/assets/vendor/ckeditor5/ckeditor5.umd.js',
  'css'    => 'U/assets/vendor/ckeditor5/ckeditor5.css',
  'langJs' => 'U/assets/vendor/ckeditor5/translations/fr.umd.js',
), 'the editor is served from the theme\'s folder: script, stylesheet, translation');
bd_assert(strpos((string) jm_libs_url('bootstrap_darkroom', 'codemirror/codemirror.min.css'), 'U/assets/vendor/codemirror/') === 0,
  'the CodeMirror stylesheet is served from the theme\'s folder');

// Partial upload: the stylesheet is missing, the editor does not show without it.
@unlink($ext . '/assets/vendor/ckeditor5/ckeditor5.css');
jm_libs_reset();
jm_libs_register('bootstrap_darkroom', $ext, 'U');
$partial = $served();
bd_same(array($partial['js'], $partial['css']), array('', ''),
  'stylesheet missing on disk: neither script nor stylesheet, the notice stays a plain textarea');

// A tree without a build: the list is empty.
$write_manifest(array());
jm_libs_reset();
jm_libs_register('bootstrap_darkroom', $ext, 'U');
$empty = $served();
bd_same(array($empty['js'], $empty['css']), array('', ''), 'empty manifest: neither script nor stylesheet');
bd_same(jm_libs_url('bootstrap_darkroom', 'codemirror/codemirror.min.css'), null, 'empty manifest: no CodeMirror stylesheet');
bd_same($bd_errors, array(), 'no PHP error nor warning in the three cases');
restore_error_handler();

// ── 5. The templates ────────────────────────────────────────────────────────
$body = jm_test_strip_tpl_comments($raw('admin/template/bd-body.tpl'));
preg_match_all('/\{jm_lib ext="bootstrap_darkroom" key="([^"]+)"\}/', $body, $m);
bd_same($m[1], array('codemirror/codemirror.min.js', 'codemirror/mode/css.min.js'),
  'bd-body.tpl writes the core of CodeMirror, then its CSS mode');
$templates = array_values(preg_grep('#^(admin/)?template/.*\.tpl$#', $tracked));
$former = array();
foreach ($templates as $rel) {
  if (preg_match('/\{jm_vendor_asset|\$JM_VENDOR_/', $raw($rel)) === 1) {
    $former[] = $rel;
  }
}
bd_assert(in_array('admin/template/bd-body.tpl', $templates, true), 'bd-body.tpl is among the templates read (anti-vacuity)');
bd_same($former, array(), 'no template writes the tag nor the variables of the former regime');

// ── 6. Lifecycle, method tables, scripts, references ────────────────────────
$maintain = $raw('admin/maintain.inc.php');
bd_assert($maintain !== '' && preg_match('/jm[_-]vendor|ensureVendorStore|jm-commons|vendor store/i', $maintain) === 0,
  'maintain.inc.php no longer names the former regime, comments included');
bd_assert(strpos(jm_test_php_function_body($code('admin/maintain.inc.php'), 'activate'), '$this->recordLineage();') !== false,
  'activate() still stamps the lineage');
bd_assert(strpos($raw('admin/save.php'), 'function bd_admin_save_methods') !== false
  && strpos($raw('admin/save.php') . $admin, 'bd_admin_vendor_methods') === false,
  'save.php no longer defines bd_admin_vendor_methods(), admin.inc.php no longer calls it');

// Read with their comments: a mere mention of the primitive embeds its module in the bundle.
$scripts = array_values(preg_grep('#^admin/assets/js/.*\.js$#', $tracked));
$alerts = array();
foreach ($scripts as $rel) {
  if (preg_match('/vendor-?(Alert|Retry|Dismiss)/i', $raw($rel)) === 1) {
    $alerts[] = $rel;
  }
}
bd_assert(in_array('admin/assets/js/bd-admin.js', $scripts, true), 'bd-admin.js is among the scripts read (anti-vacuity)');
bd_same($alerts, array(), 'no script names the former alert, its methods, nor initVendorAlert() (definition and call)');

// The documentation written for the user, the changelogs and the third-party files are not own sources.
$own = array_values(array_filter($tracked, function ($rel) {
  return !preg_match('#^(?:(?:tests|tools/tests|node_modules|assets/fonts|\.local)/|(?:README|LISEZMOI|CHANGELOG|CHANGEMENTS)\.md$|obsolete\.list$)#', $rel);
}));
$references = array();
foreach ($own as $rel) {
  if (preg_match('/VENDOR-STORE|shared (third-party )?asset (store|bundle)|asset-alert|vendor store/i', $raw($rel)) === 1) {
    $references[] = $rel;
  }
}
bd_assert(count(array_intersect(array('admin/admin.inc.php', 'admin/descriptor.php', 'admin/template/bd-body.tpl'), $own)) === 3,
  'admin.inc.php, descriptor.php and bd-body.tpl are among the own sources read (anti-vacuity)');
bd_same($references, array(), 'no own source names VENDOR-STORE nor the shared asset store');

// ── 7. The build manifest ───────────────────────────────────────────────────
$php_commons = isset($env['INJECT_PHP_COMMONS']) ? $env['INJECT_PHP_COMMONS'] : array();
$tpl_commons = isset($env['INJECT_TPL_COMMONS']) ? $env['INJECT_TPL_COMMONS'] : array();
bd_same($declared, $expected, '.env.project declares INJECT_VENDOR_ASSETS, key by key');
bd_same(array_values(array_intersect($declared, array('marked.min.js', 'mermaid.min.js', 'paged.polyfill.min.js'))), array(),
  '.env.project declares no library of the help drawer (the theme has none)');
bd_assert(!isset($env['INJECT_VENDOR_ASSETS_PRO']), '.env.project declares no key for a Pro ZIP (the theme has none)');
bd_same(isset($env['BUILD_TESTS_DIR']) ? $env['BUILD_TESTS_DIR'] : null, array('tests'), '.env.project declares BUILD_TESTS_DIR=tests');
bd_assert(in_array('jm-libs.php', $php_commons, true), '.env.project injects the resolver jm-libs.php');
// jm-cert.php, jm-download-hardened.php, jm-zip-install.php and jm-constants.php have no loader in the theme.
$former = array();
foreach ($env as $name => $values) {
  foreach ($values as $v) {
    if (strpos($v, 'jm-vendor') === 0
        || in_array($v, array('jm-cert.php', 'jm-download-hardened.php', 'jm-zip-install.php', 'jm-constants.php'), true)) {
      $former[] = "$name:$v";
    }
  }
}
bd_same($former, array(), '.env.project injects no common of the former regime, nor those left without a loader');
bd_assert(!in_array('jm-http.php', $php_commons, true), '.env.project no longer injects jm-http.php, orphaned with the free update channel');

// ── 8. obsolete.list ────────────────────────────────────────────────────────
$obsolete = array();
foreach (file($root . '/obsolete.list', FILE_IGNORE_NEW_LINES) as $line) {
  // Trimmed as the core reads it: spaces, then leading and trailing slashes.
  $line = trim(trim($line), '/');
  if ($line !== '' && $line[0] !== '#') {
    $obsolete[] = $line;
  }
}
foreach (array('include/jm-vendor.php', 'include/jm-vendor-pins.php', 'include/jm-vendor.lang.php',
               'admin/template/jm-vendor-alert.tpl', 'include/jm-cert.php', 'include/jm-download-hardened.php',
               'include/jm-zip-install.php', 'include/jm-constants.php') as $path) {
  bd_assert(in_array($path, $obsolete, true), "obsolete.list lists $path");
}

$shipped = array();
foreach ($php_commons as $f) {
  $shipped[] = 'include/' . $f;
}
foreach ($tpl_commons as $f) {
  $shipped[] = 'admin/template/' . $f;
}
foreach ($declared as $f) {
  $shipped[] = 'assets/vendor/' . $f;
}
bd_assert(count($php_commons) > 0 && count($tpl_commons) > 0, 'injected paths are known (anti-vacuity)');
// The core also deletes listed FOLDERS with their whole content: an entry is wrong when it names a
// shipped path or one of its parent folders (whole segments).
$wrong = array();
foreach ($obsolete as $entry) {
  foreach ($shipped as $path) {
    if (strpos($path . '/', $entry . '/') === 0) {
      $wrong[] = $entry;
      break;
    }
  }
}
bd_same($wrong, array(), 'obsolete.list names no path .env.project still injects, nor a folder that contains one');

echo $fail === 0 ? "\nAll good.\n" : "\n$fail failure(s).\n";
exit($fail === 0 ? 0 : 1);
