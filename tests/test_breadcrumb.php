<?php
/**
 * Trailing plain-text segment of the breadcrumb (Gotcha26/piwigo_local#2134).
 *
 * Rule under test: after ThemeController has classed the links and removed the core's
 * separator, bare text after the last link becomes a `.nav-breadcrumb-item` (the
 * stylesheet only draws the separator between two items). Anything else is untouched.
 *
 * Run: php tests/test_breadcrumb.php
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

define('PHPWG_ROOT_PATH', sys_get_temp_dir() . '/');   // the loaded file carries the direct-access guard
require_once dirname(__DIR__) . '/include/breadcrumb.php';

$home = '<a class="nav-breadcrumb-item" href="/">Home</a>';
$span = '<span class="nav-breadcrumb-item active">';

bd_assert(bd_breadcrumb_wrap_last_segment($home . 'Ranking of the album') === $home . $span . 'Ranking of the album</span>',
  'bare last segment: wrapped as the active item');
bd_assert(bd_breadcrumb_wrap_last_segment($home . 'Palmar&egrave;s &amp; co') === $home . $span . 'Palmar&egrave;s &amp; co</span>',
  'entities in the bare segment: kept as written');
bd_assert(bd_breadcrumb_wrap_last_segment($home . ' Accents é') === $home . $span . 'Accents é</span>',
  'UTF-8 and leading space: handled');

$already = $home . $span . 'Title</span>';
bd_assert(bd_breadcrumb_wrap_last_segment($already) === $already,
  'last segment already an item: untouched');

$twoLinks = $home . '<a class="nav-breadcrumb-item" href="/a">Album</a>';
bd_assert(bd_breadcrumb_wrap_last_segment($twoLinks) === $twoLinks,
  'ends in a link: untouched');

bd_assert(bd_breadcrumb_wrap_last_segment('Only text') === 'Only text',
  'no link at all: untouched');
bd_assert(bd_breadcrumb_wrap_last_segment($home . '<b>Title</b>') === $home . '<b>Title</b>',
  'markup after the link: untouched');
bd_assert(bd_breadcrumb_wrap_last_segment('') === '' && bd_breadcrumb_wrap_last_segment(null) === null,
  'empty and non-string: returned as is');

exit($fail ? 1 : 0);
