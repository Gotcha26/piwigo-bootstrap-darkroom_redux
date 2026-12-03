<?php
/**
 * EXIF summary card of the picture info panel (picture_info_cards.tpl), rendered with
 * the Smarty actually bundled with Piwigo (#105).
 *
 * THE DEFECT GUARDED. The core (include/picture_metadata.inc.php) indexes
 * $metadata.0.lines by the TRANSLATED label as soon as one exists in $lang, whatever
 * provides it (exif_view, Easy Camera EXIF, a local language file); otherwise by the
 * raw key. The card only looked up the translated labels under exif_view: without it,
 * it found nothing. It also prefixed the aperture with "f/" although Easy Camera EXIF
 * already renders "f/2".
 *
 * Cases:
 *   1. labels translated by ANY provider (exif_view absent);
 *   2. no translation: raw keys;
 *   3. aperture already prefixed ("f/2.8", "F/2.8"): no double prefix.
 * Plus non-regression: exif_view active, and a raw aperture still prefixed.
 *
 * NO FALSE GREEN. Depends on the Piwigo core (bundled Smarty), absent from a fresh
 * clone: when missing, this file SAYS so and exits 0 (same constant as the other
 * hub-dependent tests).
 *
 * Run: php tests/test_picture_info_exif_summary.php
 */

require_once __DIR__ . '/_hub.php';
jm_test_hub('workspace.php');   // jm_test_core_root()
define('BD_EXIF_SMARTY_CORE', jm_test_core_root() . '/include/smarty/libs/Smarty.class.php');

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

// Structural guard (#107), independent of the core: the EXIF card lives in its own partial,
// which picture_info_cards.tpl includes and which child themes (BC-BG) resolve through the
// core's template dirs. Moving it back inline would silently break them.
$bd_cards_src = @file_get_contents(dirname(__DIR__) . '/template/picture_info_cards.tpl');
$bd_exif_src = @file_get_contents(dirname(__DIR__) . '/template/picture_info_exif.tpl');
bd_assert($bd_exif_src !== false && strpos($bd_exif_src, 'id="card-metadata"') !== false,
  '#107: template/picture_info_exif.tpl exists and carries #card-metadata');
bd_assert($bd_cards_src !== false && strpos($bd_cards_src, "{include file='picture_info_exif.tpl'}") !== false,
  '#107: picture_info_cards.tpl includes picture_info_exif.tpl');
bd_assert($bd_cards_src !== false && strpos($bd_cards_src, 'id="card-metadata"') === false,
  '#107: picture_info_cards.tpl no longer holds an inline copy of the card');

// A long focal length ("100 mm (Eq. 162 mm)") or flash mode wraps: each has its own block
// beside the icon in a flex cell, so that no line runs back under it (a float does as soon
// as the text outgrows it).
foreach (array('camera-focal-length', 'camera-flash') as $bd_icon) {
  bd_assert($bd_exif_src !== false
    && preg_match('~d-flex align-items-start">\s*<span class="' . $bd_icon
      . '[^>]*></span><div class="bd-exif-value[^>]*>\{\$metadata\.0\.lines~', $bd_exif_src) === 1,
    "$bd_icon: value sits in its own block beside the icon");
}

// Both labels of the toggle button are theme strings: neither the core nor a plugin has them.
foreach (array('en_UK', 'fr_FR') as $bd_code) {
  $bd_lang_src = (string) @file_get_contents(dirname(__DIR__) . "/language/$bd_code/theme.lang.php");
  foreach (array('Show EXIF data', 'Hide EXIF data') as $bd_key) {
    bd_assert(strpos($bd_lang_src, "\$lang['$bd_key']") !== false, "$bd_code translates '$bd_key'");
  }
}

if (!is_readable(dirname(__DIR__) . '/template/picture_info_cards.tpl') || !is_readable(BD_EXIF_SMARTY_CORE)) {
  if ($fail > 0) {
    exit(1);
  }
  echo "NOT RUN - Piwigo core (Smarty) or template missing from this clone.\n";
  echo "This test counts as neither success nor failure: it does not run here.\n";
  exit(0);
}

require_once BD_EXIF_SMARTY_CORE;

/** Language catalogue of the running scenario: l10n() returns the key when missing, like the core. */
$GLOBALS['bd_exif_lang'] = array();
if (!function_exists('l10n')) {
  function l10n($k) {
    return isset($GLOBALS['bd_exif_lang'][$k]) ? $GLOBALS['bd_exif_lang'][$k] : $k;
  }
}

function bd_exif_render($compile_dir, array $lang, array $lines, array $loaded_plugins = array()) {
  $GLOBALS['bd_exif_lang'] = $lang;
  @mkdir($compile_dir, 0777, true);
  $smarty = new Smarty\Smarty();
  $smarty->setTemplateDir(dirname(__DIR__) . '/template/');
  $smarty->setCompileDir($compile_dir);
  $smarty->registerPlugin('modifiercompiler', 'translate', function ($params) {
    return 'l10n(' . $params[0] . ')';
  });
  $smarty->registerPlugin('modifier', 'translate_dec', function ($n, $s, $p) {
    return str_replace('%d', $n, $n > 1 ? $p : $s);
  });
  $smarty->registerPlugin('modifier', 'array_key_exists', 'array_key_exists');
  $smarty->registerPlugin('modifier', 'get_extent', function ($v) { return $v; });
  $smarty->registerPlugin('function', 'combine_script', function () { return ''; });
  $smarty->registerPlugin('block', 'footer_script', function () { return ''; });

  $smarty->assign(array(
    'ROOT_URL' => '/',
    'display_info' => array(
      'author' => false, 'rating_score' => false, 'created_on' => false,
      'posted_on' => false, 'visits' => false, 'dimensions' => false,
      'file' => false, 'filesize' => false, 'categories' => false,
      'privacy_level' => false, 'tags' => false,
    ),
    'current' => array(
      'id' => 42, 'level' => 0, 'path_ext' => 'jpg', 'name' => 'x',
      'file' => 'x.jpg', 'storage_category_id' => null,
      'TITLE' => 'x', 'TITLE_ESC' => 'x',
    ),
    'COMMENT_COUNT' => 0,
    'theme_config' => (object) array(
      'fluid_width' => false, 'comments_type' => 'piwigo',
      'comments_disqus_shortname' => '',
    ),
    'loaded_plugins' => $loaded_plugins,
    'metadata' => array(array('lines' => $lines)),
  ));
  $html = $smarty->fetch('picture_info_cards.tpl');
  // Only the summary card matters: the full table (#full_exif_data) repeats every
  // value and would skew the assertions.
  $cut = strpos($html, 'id="full_exif_data"');
  return $cut === false ? $html : substr($html, 0, $cut);
}

$root = sys_get_temp_dir() . '/bd-test-exif-summary-' . uniqid();

$raw = array(
  'Make' => 'FUJIFILM', 'Model' => 'X-T5', 'UndefinedTag:0xA434' => 'XF50mmF2 R WR',
  'FNumber' => '2', 'FocalLength' => '50 mm', 'ExposureTime' => '1/50 s',
  'ISOSpeedRatings' => '400', 'ExposureBiasValue' => '0 IL',
  'Flash' => 'Flash not fired',
);
$translated_names = array(
  'Make' => 'Marque', 'Model' => 'Modele', 'UndefinedTag:0xA434' => 'Objectif',
  'FNumber' => 'Ouverture', 'FocalLength' => 'Focale', 'ExposureTime' => 'Temps de pose',
  'ISOSpeedRatings' => 'Sensibilite ISO', 'ExposureBiasValue' => 'Correction', 'Flash' => 'Flash',
);
$lang = array();
$lines_translated = array();
foreach ($raw as $k => $v) {
  $lang['exif_field_' . $k] = $translated_names[$k];
  $lines_translated[$translated_names[$k]] = $v;
}
$values = array('FUJIFILM', 'X-T5', 'XF50mmF2 R WR', '50 mm', '1/50 s', '400', '0 IL', 'Flash not fired');

/** True when every value is in the HTML, else the first missing one. */
function bd_exif_has_all($html, array $values) {
  foreach ($values as $v) {
    if (strpos($html, $v) === false) {
      return $v;
    }
  }
  return true;
}

try {
  // 1 - labels translated by any provider, exif_view ABSENT.
  $l = $lines_translated;
  $l['Ouverture'] = 'f/2';
  $h = bd_exif_render($root . '/c1', $lang, $l);
  $missing = bd_exif_has_all($h, $values);
  bd_assert($missing === true,
    '1 (translated labels, no exif_view): card shows camera, lens, focal, shutter, ISO, bias, flash'
    . ($missing === true ? '' : " - missing '$missing'"));
  bd_assert(strpos($h, '> f/2') !== false && stripos($h, 'f/f/') === false,
    "1: aperture 'f/2' rendered without double prefix");

  // 2 - no translation: raw keys, raw aperture prefixed once by the card.
  $h = bd_exif_render($root . '/c2', array(), $raw);
  bd_assert(bd_exif_has_all($h, $values) === true, '2 (raw keys, no translation): card shows every value');
  bd_assert(strpos($h, '> f/2') !== false && stripos($h, 'f/f/') === false,
    "2: raw aperture '2' gets the 'f/' prefix exactly once");

  // 3 - aperture already prefixed, case included.
  foreach (array('f/2.8', 'F/2.8') as $i => $ap) {
    $r = $raw;
    $r['FNumber'] = $ap;
    $h = bd_exif_render($root . '/c3' . $i, array(), $r);
    bd_assert(strpos($h, '> ' . $ap) !== false && stripos($h, 'f/f/') === false,
      "3: already-prefixed '$ap' is not prefixed again");
  }

  // A 35 mm equivalent, in parentheses after the focal length, gets its own smaller line.
  $r = $raw;
  $r['FocalLength'] = '100 mm (Éq. ≈ 162 mm)';
  $h = bd_exif_render($root . '/c5', array(), $r);
  bd_assert(strpos($h, '>100 mm<small class="d-block text-nowrap">(Éq. ≈ 162 mm)</small></div>') !== false,
    '4: the equivalent focal length is on its own smaller line');
  $h = bd_exif_render($root . '/c6', array(), $raw);
  bd_assert(strpos($h, '>50 mm</div>') !== false && strpos($h, '<small class="d-block') === false,
    '4: a focal length without equivalent is left as is');

  // Non-regression - exif_view active, labels provided by it.
  $l = $lines_translated;
  $l['Ouverture'] = '2';
  $h = bd_exif_render($root . '/c4', $lang, $l, array('exif_view' => array()));
  bd_assert(bd_exif_has_all($h, $values) === true && strpos($h, '> f/2') !== false
    && stripos($h, 'f/f/') === false,
    'exif_view active: output unchanged, aperture prefixed once');
} catch (Throwable $e) {
  bd_assert(false, get_class($e) . ' - ' . $e->getMessage());
}

exit($fail === 0 ? 0 : 1);
