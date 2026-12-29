<?php
/**
 * The legal notice preview of the About page keeps its list markers (redux issue #130).
 *
 * Why: the shared reset (.jm-plugin-admin ul, ol) sets list-style: none. The preview shows the notice as
 * the administrator wrote it, so the local rule has to give bullets and numbers back.
 *
 * Run: php tests/test_notice_preview.php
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

$scss = file_get_contents(dirname(__DIR__) . '/admin/assets/css/bd-admin.scss');
// Sass comments out of the stylesheet: only the rules matter.
$code = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', $scss);

// The block under the shell frontier, up to its closing brace in column 0.
preg_match('/^\.jm-plugin-admin \.bd-notice-view \{.*?^\}/ms', $code, $m);
$block = isset($m[0]) ? $m[0] : '';
bd_assert($block !== '', 'bd-admin.scss: the preview rules sit under the shell frontier');
// revert: the browser's own markers, nested levels included.
bd_assert(preg_match('/^\s*ul,\s*ol \{[^}]*list-style: revert;/m', $block) === 1,
  'bd-admin.scss: the lists of the preview get their bullets and numbers back');

echo $fail === 0 ? "\nAll good.\n" : "\n$fail failure(s).\n";
exit($fail === 0 ? 0 : 1);
