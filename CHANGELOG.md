# Changelog

Notable changes to Bootstrap Darkroom (redux), release by release.

## [1.1.0]

This release brings Bootstrap Darkroom (redux) into compliance with the publication rules of the Piwigo extension catalog (PEM).

### Changed

- New versions are announced and installed by Piwigo's extension manager only.
- The libraries and fonts the theme needs (the panel's rich editor and CSS editor) ship with it: it no longer downloads them from the publisher's site nor loads them from jsDelivr. The archive is slightly larger.

### Fixed

- Photo page: the page footer is no longer nested inside the information block, with Disqus or when the visitor cannot comment.

## [1.0.0]

First public release of Bootstrap Darkroom (redux): a Piwigo theme that puts photos first, with a dark style inspired by Lightroom, a full-screen slideshow and a layout adapted to phones, tablets and computers. An independent fork of Thomas Kuther's Bootstrap Darkroom, it takes the original's place without losing anything: the selected theme, settings, user preferences and child themes are all kept.

### Added

**A style designed for photos**

- Darkroom, the default style: a dark, low-contrast palette with no glare, which does not compete with the images.
- More than 30 colour styles (Bootswatch, Bootstrap Material Design and Darkroom), picked from a grid of thumbnails.
- An optional light / dark switch for visitors: the webmaster picks a light style and a dark style, and a moon / sun button appears in the navigation bar. A first-time visitor gets the mode of their system.
- An optional page header: a full-width background image with a fade, or a large welcome banner.
- Aligned cards: album and photo thumbnails line up row by row, whatever the length of their titles.

**Navigation designed for images**

- A full-screen slideshow: autoplay, HTML5 video, and album thumbnails that can open it directly.
- Shooting data in the slideshow: the `i` key or the tab on the right edge slides in the photo's EXIF data — camera, lens and exposure at a glance, then every field the gallery displays. Opening it does not count a visit.
- A carousel on a photo's page to move on to the next image without going back to the album.
- An adaptive layout: navigation bars, carousel, slideshow and video fit the screen, and images load on demand, at the size suited to the device.
- Better support for plugins: the buttons they add to the bar no longer break it, and they can add their own rows to a photo's information panel.

**A theme to configure your way**

- A settings panel with tabs, with a caption and a tooltip on every setting; settings that depend on another one only appear when they are useful.
- A built-in CSS editor, whose overrides are kept outside the theme folder and therefore survive updates; child themes remain possible.
- A maintenance section to export, import and reset the settings, reserved to the webmaster.
- A public About page: the gallery's legal notice, credits and licences of every redistributed component.
- A lossless takeover from the original: after the files are replaced, the webmaster browsing the gallery sees a message with a link to the theme's settings page; opening it completes the takeover, without touching the settings.

**Respectful of visitors**

- No request to a third party for display: all fonts are served by your own server and comment avatars are a local image (no Google Fonts, no Gravatar).
- The theme is available in French and English.
