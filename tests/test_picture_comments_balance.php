<?php
/**
 * Comments block of the picture page (picture_info_comments.tpl): every <div> it opens is closed,
 * whatever the case. Rendered with the Smarty actually bundled with Piwigo.
 *
 * THE DEFECT GUARDED. Two closing tags sat inside a condition their opening tag was not under:
 *   - .tab-content was closed only with a comment form. The core gives none to an anonymous
 *     visitor under the default comments_forall = false (include/picture_comment.inc.php), so any
 *     commented photo was affected;
 *   - #comments was not closed with Disqus.
 * Whatever followed on the page then ended up nested inside the picture info container.
 *
 * NO FALSE GREEN. Depends on the Piwigo core (bundled Smarty), absent from a fresh
 * clone: when missing, this file SAYS so and exits 0 (same constant as the other
 * hub-dependent tests).
 *
 * Run: php tests/test_picture_comments_balance.php
 */

require_once __DIR__ . '/_hub.php';
jm_test_hub('workspace.php');   // jm_test_core_root()
define('BD_COMMENTS_SMARTY_CORE', jm_test_core_root() . '/include/smarty/libs/Smarty.class.php');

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

if (!is_readable(BD_COMMENTS_SMARTY_CORE)) {
  echo "NOT RUN - Piwigo core (Smarty) missing from this clone.\n";
  echo "This test counts as neither success nor failure: it does not run here.\n";
  exit(0);
}
require_once BD_COMMENTS_SMARTY_CORE;

if (!function_exists('l10n')) {
  function l10n($k) {
    return $k;
  }
}

/** Renders the real template. Returns array(HTML, content of the footer scripts). */
function bd_comments_render($compile_dir, array $vars) {
  @mkdir($compile_dir, 0777, true);
  $script = '';
  $smarty = new Smarty\Smarty();
  $smarty->setTemplateDir(dirname(__DIR__) . '/template/');
  $smarty->setCompileDir($compile_dir);
  $smarty->registerPlugin('modifiercompiler', 'translate', function ($params) {
    return 'l10n(' . $params[0] . ')';
  });
  $smarty->registerPlugin('modifier', 'translate_dec', function ($n, $s, $p) {
    return str_replace('%d', $n, $n > 1 ? $p : $s);
  });
  $smarty->registerPlugin('modifier', 'get_extent', function ($v) { return $v; });
  $smarty->registerPlugin('block', 'footer_script', function ($params, $content) use (&$script) {
    $script .= (string) $content;
    return '';
  });
  $smarty->assign($vars);
  $html = $smarty->fetch('picture_info_comments.tpl');
  return array($html, $script);
}

/** Walks the <div> tags in order: opened, left open at the end, closed without being open. */
function bd_div_walk($html) {
  preg_match_all('#<div\b|</div>#', $html, $m);
  $depth = $opened = $stray = 0;
  foreach ($m[0] as $tag) {
    if ($tag !== '</div>') {
      $depth++;
      $opened++;
    } elseif ($depth > 0) {
      $depth--;
    } else {
      $stray++;
    }
  }
  return array('opened' => $opened, 'left' => $depth, 'stray' => $stray);
}

$form = array(
  'F_ACTION' => 'picture.php', 'KEY' => 'k', 'CONTENT' => '',
  'SHOW_AUTHOR' => true, 'AUTHOR_MANDATORY' => false, 'AUTHOR' => '',
  'SHOW_EMAIL' => true, 'EMAIL_MANDATORY' => false, 'EMAIL' => '',
  'SHOW_WEBSITE' => true, 'WEBSITE_URL' => '',
);
// name => array(number of comments, comment form, comments_type)
$cases = array(
  'comments and form' => array(2, $form, 'piwigo'),
  'form only' => array(0, $form, 'piwigo'),
  'comments without form' => array(2, null, 'piwigo'),
  'neither' => array(0, null, 'piwigo'),
  'Disqus' => array(2, $form, 'disqus'),
);

$root = sys_get_temp_dir() . '/bd-test-comments-balance-' . uniqid();
$i = 0;
foreach ($cases as $name => $case) {
  $vars = array(
    'COMMENT_COUNT' => $case[0],
    'COMMENT_LIST' => '<p>THE-LIST</p>',
    'theme_config' => (object) array('comments_type' => $case[2], 'comments_disqus_shortname' => 'my-gallery'),
  );
  if ($case[1] !== null) {
    $vars['comment_add'] = $case[1];
  }
  try {
    list($html, $script) = bd_comments_render($root . '/c' . $i++, $vars);
  } catch (Throwable $e) {
    bd_assert(false, "$name: " . get_class($e) . ' - ' . $e->getMessage());
    continue;
  }
  $walk = bd_div_walk($html);
  bd_assert($walk['left'] === 0 && $walk['stray'] === 0,
    "$name: every <div> is closed ({$walk['opened']} opened, {$walk['left']} left open, {$walk['stray']} stray closing)");

  if ($name === 'neither') {
    bd_assert(strpos($html, 'id="comments"') === false, "$name: no comments block");
    continue;
  }
  bd_assert(substr_count($html, 'id="comments"') === 1 && $walk['opened'] > 0, "$name: the block is rendered (anti-vacuity)");
  $disqus = $case[2] === 'disqus';
  bd_assert((strpos($html, 'id="disqus_thread"') !== false) === $disqus
    && (strpos($script, '.disqus.com/embed.js') !== false) === $disqus,
    $name . ($disqus ? ': the Disqus thread and its script are emitted' : ': nothing from Disqus'));
  if (!$disqus) {
    bd_assert((strpos($html, 'THE-LIST') !== false) === ($case[0] > 0)
      && (strpos($html, 'id="addcomment"') !== false) === ($case[1] !== null),
      "$name: list and form are rendered as asked");
  }
}

if (is_dir($root)) {
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
  foreach ($it as $f) {
    $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
  }
  @rmdir($root);
}

exit($fail === 0 ? 0 : 1);
