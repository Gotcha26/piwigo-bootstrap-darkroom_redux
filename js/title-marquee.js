/*
 * Hover marquee for truncated titles (album and photo thumbnail cards).
 *
 * Markup: <.marquee-title (clipped, ellipsis)> <.marquee-text>title</.marquee-text> </...>
 * At rest the text stays inline so the ellipsis shows. On hover (or keyboard focus) we measure
 * the hidden part, then let CSS slide the text to reveal it. Distance and duration are handed
 * over as custom properties; the keyframes live in theme.css. Measuring on hover rather than
 * at load keeps it correct after a resize or a late web font.
 */
(function ($) {
  var SPEED = 40; // px per second
  var MIN_DURATION = 1.5; // seconds

  function start() {
    var $title = $(this);
    var text = $title.find('.marquee-text')[0];
    if (!text) {
      return;
    }
    // getBoundingClientRect gives the full text width even though it is clipped.
    var hidden = text.getBoundingClientRect().width - this.clientWidth;
    if (hidden <= 1) {
      return;
    }
    text.style.setProperty('--scroll-dist', '-' + Math.ceil(hidden) + 'px');
    text.style.setProperty('--scroll-duration', Math.max(MIN_DURATION, hidden / SPEED) + 's');
    $title.addClass('is-scrolling');
  }

  function stop() {
    $(this).removeClass('is-scrolling');
  }

  $(function () {
    $(document)
      .on('mouseenter focusin', '.marquee-title', start)
      .on('mouseleave focusout', '.marquee-title', stop);
  });
})(jQuery);
