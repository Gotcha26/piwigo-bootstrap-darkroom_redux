<?php
/**
 * The panel's methods (save, reset, export, import) are answered by the theme's admin
 * page (jm_ws_admin_page_dispatch), with the visitor on another theme.
 *
 * Why: ws.php only loads the themeconf of the visitor's theme, so a method declared
 * there is unknown to a webmaster browsing with another theme. The admin page loads
 * admin/admin.inc.php for any installed theme, and the panel posts to it.
 *
 * The theme has ONE access level, 'admin' (piwigo_local#1433): jm_access_gate() at
 * the top of admin.inc.php refuses a non-administrator before the dispatcher, and
 * an administrator who is not the webmaster may save. The "Maintenance & advanced
 * options" methods (reset, export, import) are reserved to the webmaster by
 * jm_access_gate_webmaster(), right after the gate.
 *
 * METHOD: a sandbox copy of the theme (admin/*.php, include/*.php) whose include/
 * receives the hub commons jm-access.php, jm-ws.php, jm-libs.php and jm-export-import.php,
 * as the build would inject them (read from the hub, never written into the working tree). One child process
 * per scenario includes the REAL admin.inc.php under a simulated POST. admin.inc.php loads
 * the commons ITSELF: if jm-ws.php were loaded after the dispatcher, or a method missing
 * from the table passed to it, the page would render (RENDER_REACHED) instead of answering.
 *
 * Run: php tests/test_ws_admin_dispatch.php (needs the workspace hub ../.local).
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
require_once __DIR__ . '/_hub.php';
$hub  = jm_test_hub_root();
foreach (array('jm-access.php', 'jm-ws.php', 'jm-libs.php', 'jm-export-import.php') as $common) {
  if (!is_readable($hub . '/include/' . $common)) {
    fwrite(STDERR, "FAIL: hub common not found ($hub/include/$common)\n");
    exit(1);
  }
}

$tmp = sys_get_temp_dir() . '/bd_ws_' . getmypid() . '_' . uniqid();

// Fake core: PwgError only exists in include/ws_core.inc.php, which the dispatcher
// loads itself (admin.php?page=theme does not).
$core = $tmp . '/core';
@mkdir($core . '/include', 0777, true);
file_put_contents($core . '/include/ws_core.inc.php', '<?php
class PwgError {
  private $c;
  private $m;
  public function __construct($code, $message) {
    $this->c = $code;
    $this->m = $message;
  }
  public function code() {
    return $this->c;
  }
  public function message() {
    return $this->m;
  }
}
');

// Sandbox: the theme's PHP, plus the commons the build injects.
$box = $tmp . '/theme';
foreach (array('admin', 'include') as $dir) {
  @mkdir($box . '/' . $dir, 0777, true);
  foreach (glob($root . '/' . $dir . '/*.php') as $file) {
    copy($file, $box . '/' . $dir . '/' . basename($file));
  }
}
foreach (array('jm-access.php', 'jm-ws.php', 'jm-libs.php', 'jm-export-import.php') as $common) {
  copy($hub . '/include/' . $common, $box . '/include/' . $common);
}

/**
 * @param  array $post
 * @param  bool  $webmaster
 * @param  bool  $admin     False: a user who is not an administrator at all.
 * @return array{raw:string, json:?array, conf:?string, render:bool, denied:bool}
 */
function bd_run_post(array $post, $webmaster = true, $admin = true) {
  global $box, $core, $tmp;
  $conf = $tmp . '/conf_' . uniqid();
  putenv('BD_T_ROOT=' . $box);
  putenv('BD_T_CORE=' . $core);
  putenv('BD_T_CONF=' . $conf);
  putenv('BD_T_POST=' . json_encode($post));
  putenv('BD_T_WEBMASTER=' . ($webmaster ? '1' : '0'));
  putenv('BD_T_ADMIN=' . ($admin ? '1' : '0'));
  $lines = array();
  exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/_ws_admin_dispatch_child.php') . ' 2>&1', $lines);
  $raw = implode("\n", $lines);
  $written = is_file($conf) ? file_get_contents($conf) : null;
  @unlink($conf);
  return array(
    'raw'     => $raw,
    'json'    => json_decode($raw, true),
    'conf'    => $written,
    'render'  => strpos($raw, 'RENDER_REACHED') !== false,
    'denied'  => strpos($raw, 'ACCESS_DENIED') !== false,
  );
}

// 5. The settings save is DECLARED in the table (wrong token: refused, nothing written).
// The JSON is required, not only the absence of RENDER_REACHED: past an unanswered
// dispatch, the render path of this harness may die before it, which proves nothing.
$r = bd_run_post(array('method' => 'bootstrap_darkroom.settingsSave', 'pwg_token' => 'WRONG'));
bd_assert(!$r['render'] && isset($r['json']['err']) && $r['json']['err'] === 403 && $r['conf'] === null,
  'scenario 5: settingsSave is served by the dispatcher (wrong token -> 403, nothing written)');

// 6. The reset is DECLARED in the same table (wrong token: nothing written).
// Undeclared, the dispatcher would ignore it and the page would render.
$r = bd_run_post(array('method' => 'bootstrap_darkroom.settingsReset', 'pwg_token' => 'WRONG'));
bd_assert(!$r['render'] && isset($r['json']['err']) && $r['json']['err'] === 403 && $r['json']['message'] === 'invalid_token',
  'scenario 6: settingsReset is served by the dispatcher (wrong token -> 403 invalid_token)');

// 6b. Export and import are DECLARED in the same table. Asked by the webmaster, so
// that the access gate lets them through to the dispatcher (scenario 7 stops before it).
foreach (array('configExport', 'configImport') as $bd_m) {
  $r = bd_run_post(array('method' => 'bootstrap_darkroom.' . $bd_m, 'pwg_token' => 'WRONG'));
  bd_assert(!$r['render'] && isset($r['json']['err']) && $r['json']['err'] === 403 && $r['json']['message'] === 'invalid_token'
    && $r['conf'] === null,
    "scenario 6b: $bd_m is served by the dispatcher (wrong token -> 403 invalid_token) (output: " . substr($r['raw'], 0, 160) . ')');
}

// 7. Maintenance section methods by an administrator who is not the webmaster ->
// refused BEFORE the dispatcher (reserved by jm_access_gate_webmaster()), nothing
// written. The section is the webmaster's alone on every extension; the save stays
// open to that administrator (scenario 8).
foreach (array('settingsReset', 'configExport', 'configImport') as $bd_m) {
  $r = bd_run_post(array('method' => 'bootstrap_darkroom.' . $bd_m, 'pwg_token' => 'TOKEN_OK'), false);
  bd_assert($r['denied'] && $r['json'] === null && $r['conf'] === null && !$r['render'],
    "scenario 7: $bd_m by an administrator who is not the webmaster -> access_denied() before the dispatcher, nothing written (output: " . substr($r['raw'], 0, 160) . ')');
}

// 7b. Reset by the webmaster -> ok, settings written.
$r = bd_run_post(array('method' => 'bootstrap_darkroom.settingsReset', 'pwg_token' => 'TOKEN_OK'));
bd_assert(!$r['render'] && !$r['denied'] && isset($r['json']['stat']) && $r['json']['stat'] === 'ok'
  && isset($r['json']['result']['reset']) && $r['json']['result']['reset'] === true
  && $r['conf'] !== null && strpos($r['conf'], 'bootstrap_darkroom=') === 0,
  'scenario 7b: settingsReset by the webmaster -> ok, settings written (output: ' . substr($r['raw'], 0, 160) . ')');

// 8. Save by an administrator who is not the webmaster -> allowed, settings written.
$r = bd_run_post(array('method' => 'bootstrap_darkroom.settingsSave', 'pwg_token' => 'TOKEN_OK'), false);
bd_assert(!$r['render'] && !$r['denied'] && isset($r['json']['stat']) && $r['json']['stat'] === 'ok'
  && isset($r['json']['result']['saved']) && $r['json']['result']['saved'] === true
  && $r['conf'] !== null && strpos($r['conf'], 'bootstrap_darkroom=') === 0,
  'scenario 8: settingsSave by an administrator who is not the webmaster -> ok, settings written (output: ' . substr($r['raw'], 0, 160) . ')');

// 9. Wrong CSRF token on a save by that same administrator -> still refused.
$r = bd_run_post(array('method' => 'bootstrap_darkroom.settingsSave', 'pwg_token' => 'WRONG'), false);
bd_assert(!$r['render'] && isset($r['json']['err']) && $r['json']['err'] === 403 && $r['json']['message'] === 'invalid_token'
  && $r['conf'] === null,
  'scenario 9: settingsSave with a wrong token by a non-webmaster administrator -> 403 invalid_token, nothing written');

// 10. A user who is not an administrator: refused by the access gate, BEFORE the
// dispatcher (no JSON, nothing written), even with a valid token.
foreach (array('settingsSave', 'settingsReset') as $bd_m) {
  $r = bd_run_post(array('method' => 'bootstrap_darkroom.' . $bd_m, 'pwg_token' => 'TOKEN_OK'), false, false);
  bd_assert($r['denied'] && $r['json'] === null && $r['conf'] === null && !$r['render'],
    "scenario 10: $bd_m by a non-administrator -> access_denied() before the dispatcher, nothing written (output: " . substr($r['raw'], 0, 160) . ')');
}

// 11. The gate is the entry's first statement, before the dispatcher, never defensive.
$bd_entry = php_strip_whitespace($root . '/admin/admin.inc.php');
$bd_gate = strpos($bd_entry, "jm_access_gate('admin')");
$bd_disp = strpos($bd_entry, 'jm_ws_admin_page_dispatch(');
bd_assert($bd_gate !== false && $bd_disp !== false && $bd_gate < $bd_disp
  && preg_match("/function_exists\\s*\\(\\s*'jm_access_/", $bd_entry) === 0,
  "scenario 11: admin.inc.php calls jm_access_gate('admin') before the dispatcher, unguarded");
$bd_reserve = strpos($bd_entry, 'jm_access_gate_webmaster(');
bd_assert($bd_reserve !== false && $bd_reserve > $bd_gate && $bd_reserve < $bd_disp,
  'scenario 11: admin.inc.php reserves the Maintenance methods (jm_access_gate_webmaster) between the gate and the dispatcher');

// --- Client side: the reset goes through the admin page, never a form POST ---
$js_all = file_get_contents($root . '/admin/assets/js/bd-admin.js');
$js_code = preg_replace('#/\*.*?\*/#s', '', $js_all);
bd_assert(strpos($js_code, "jm.confirmReset(button, resetOptions())") !== false
  && strpos($js_code, 'registerResetConfirmVariant') === false,
  'bd-admin.js binds the shared jm.confirmReset with its outcomes, no registered variant (piwigo_local#1705)');
bd_assert(preg_match("/function resetOptions\\(\\)[\\s\\S]*?wsUrl:\\s*A\\.saveUrl/", $js_code) === 1,
  'bd-admin.js has the shared reset post to the admin page (wsUrl: A.saveUrl)');
$admin_src = file_get_contents($root . '/admin/admin.inc.php');
bd_assert(preg_match("/'brick' => 'reset', 'group' => 'maintenance', 'ws_prefix' => 'bootstrap_darkroom'\\)/", $admin_src) === 1,
  'admin.inc.php declares the reset brick with ws_prefix bootstrap_darkroom (bootstrap_darkroom.settingsReset)');

// Cleanup.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $f) {
  $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
}
@rmdir($tmp);

exit($fail === 0 ? 0 : 1);
