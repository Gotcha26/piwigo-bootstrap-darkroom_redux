<?php
/**
 * Trailing plain-text segment of the breadcrumb.
 *
 * `ThemeController::stripBreadcrumbs()` removes the core's level separator from the
 * title and the stylesheet draws its own, only between two `.nav-breadcrumb-item`
 * (`scss/theme/_navs.scss`). The controller classes the links; a last segment left as
 * bare text (an extension page: « Home » + separator + title) is no item, so it comes
 * out glued to the previous link, without separator or spacing.
 *
 * The bare text after the last link is wrapped in the item the theme itself writes for
 * its own last crumb (`<span class="nav-breadcrumb-item active">`). Untouched: a title
 * that does not end in `</a>` + bare text (already wrapped, markup after the link, no
 * link at all).
 */

if (!defined('PHPWG_ROOT_PATH')) { die('Hacking attempt!'); }

function bd_breadcrumb_wrap_last_segment($title) {
  if (!is_string($title)) {
    return $title;
  }
  $out = preg_replace(
    '~(</a>)\s*([^<\s][^<]*)$~u',
    '$1<span class="nav-breadcrumb-item active">$2</span>',
    $title
  );
  return is_string($out) ? $out : $title;
}
