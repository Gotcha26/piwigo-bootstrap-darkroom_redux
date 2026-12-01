<?php
/**
 * Settings export / import: the schema version of the file is a FILE FORMAT constant, not the
 * version of the stored settings (redux issue #96, CONFIG-EXPORT-IMPORT, piwigo_local#1748 / #1892).
 *
 * Passing Config::CONF_VERSION as the schema version made every new setting (CONF_VERSION is raised
 * with each one) turn all the exports already written into `schema_too_old`. The theme now writes
 * BD_CONFIG_SCHEMA_VERSION, which rises only if the file format changes, and declares the accepted
 * range that covers the exports already published (20 to 23, then 24).
 *
 * The verdict is the REAL one: the hub's jm_config_import_validate() judges files against the
 * scope the theme really declares (bd_admin_expimp_cfg()).
 *
 * Run: php tests/test_export_import_schema.php (needs the workspace hub ../.local).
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

define('PHPWG_ROOT_PATH', sys_get_temp_dir() . '/');
require_once __DIR__ . '/_hub.php';
require_once jm_test_hub_root() . '/include/jm-export-import.php';
require_once dirname(__DIR__) . '/include/config.php';
require_once dirname(__DIR__) . '/admin/export-import.php';

$cfg = bd_admin_expimp_cfg();

/** A file as the export writes it, at the given schema version (null: no marker). */
function bd_file($version) {
  $file = array('_plugin' => 'bootstrap_darkroom', 'fluid_width' => true);
  if ($version !== null) {
    $file['_schema_version'] = $version;
  }
  return json_encode($file);
}

function bd_verdict($version) {
  global $cfg;
  $r = jm_config_import_validate(bd_file($version), $cfg);
  return isset($r['error']) ? $r['error'] : 'ok';
}

// The exports already published carry the settings version of their day: 20 to 23, and 24 for the build in hand.
foreach (array(20, 21, 22, 23, 24) as $published) {
  bd_assert(bd_verdict($published) === 'ok', "an export at schema $published is still imported");
}
bd_assert(bd_verdict(19) === 'schema_too_old', 'an export older than the accepted range is refused (schema_too_old)');
bd_assert(bd_verdict(BD_CONFIG_SCHEMA_VERSION + 1) === 'schema_too_new', 'an export from a newer format is refused (schema_too_new)');

// The export writes the format constant, whatever the settings version is.
$written = jm_config_export_payload(array('snapshot' => function () { return array('fluid_width' => true); }) + $cfg);
bd_assert(isset($written['_schema_version']) && $written['_schema_version'] === BD_CONFIG_SCHEMA_VERSION,
  'the exported file carries BD_CONFIG_SCHEMA_VERSION');
bd_assert($cfg['schema_version_min'] === BD_CONFIG_SCHEMA_VERSION_MIN && BD_CONFIG_SCHEMA_VERSION_MIN <= 20,
  'the accepted range reaches back to the first published export (20)');

// The property that matters: raising the settings version must not touch the format version. Config::CONF_VERSION
// is not read by the export code at all (a mutation that wires it back is caught here, not by a coincidence of values).
$code = '';
foreach (token_get_all(file_get_contents(dirname(__DIR__) . '/admin/export-import.php')) as $t) {
  if (is_array($t) && ($t[0] === T_COMMENT || $t[0] === T_DOC_COMMENT)) {
    continue;
  }
  $code .= is_array($t) ? $t[1] : $t;
}
bd_assert(strpos($code, 'CONF_VERSION') === false,
  'admin/export-import.php never reads Config::CONF_VERSION (the settings version, raised with every setting)');
bd_assert(BD_CONFIG_SCHEMA_VERSION >= 23, 'the format version is not below the last published export (23)');

echo $fail === 0 ? "\nAll good.\n" : "\n$fail failure(s).\n";
exit($fail === 0 ? 0 : 1);
