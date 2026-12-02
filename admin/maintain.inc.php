<?php
defined('PHPWG_ROOT_PATH') or die('Hacking attempt!');

/**
 * Lifecycle descriptor of the theme, loaded by the core
 * (admin/include/themes.class.php) with include_once, expecting the class
 * "<theme_id>_maintain": bootstrap_darkroom_maintain.
 *
 * No install(), no update(): ThemeMaintain only declares activate(),
 * deactivate() and delete(), and there is no autoupdate_theme(). Nothing runs
 * when a theme's version changes; activate() (a manual reactivation) is the
 * only hook.
 *
 * This file boots its own commons: the core includes it alone, before
 * admin/admin.inc.php or themeconf.inc.php have run. The jm-* commons are
 * injected at build time and absent from a fresh clone, hence the defensive boot.
 *
 * During its own activation the theme is not active yet, and jm-boot only elects
 * among active extensions: the elected copies are other extensions' ones, and the
 * local copy is the fallback when none ships the common.
 */

$bd_maintain_boot = dirname(dirname(__FILE__)) . '/include/jm-boot.php';
if (!function_exists('jm_boot_require_one') && is_readable($bd_maintain_boot)) {
  require_once $bd_maintain_boot;
}
unset($bd_maintain_boot);

if (!function_exists('jm_boot_require_one')) {
  // Last resort: jm-boot.php absent (clone without a build), never an election.
  function jm_boot_require_one($n, $d, $c = array()) {
    $p = rtrim($d, '/\\') . '/' . $n;
    if (is_readable($p)) {
      require_once $p;
      return true;
    }
    return false;
  }
}

class bootstrap_darkroom_maintain extends ThemeMaintain {
  /** Folder of the injected commons: themes/bootstrap_darkroom/include. */
  private function inc() {
    return dirname(dirname(__FILE__)) . '/include';
  }

  public function activate($theme_version, &$errors = array()) {
    $this->ensureVendorStore();
    $this->recordLineage();
  }

  public function deactivate() {
    // Nothing to undo. Never purge local/jm-commons/ here: the asset store is
    // shared with the fleet plugins.
  }

  /**
   * Uninstallation removes EVERYTHING the theme owns (LIFECYCLE-API § Désinstallation,
   * piwigo_local#1749): the core does not touch the configuration when it deletes a
   * theme, so this is the only place that does. Deactivation, for its part, keeps it all.
   *
   * - the settings row 'bootstrap_darkroom', the lineage stamp 'bootstrap_darkroom_lineage'
   *   and the keys the theme inherited from the original ('bootstrap_darkroom_*'): one
   *   prefix, 'bootstrap_darkroom', which names nothing but this theme;
   * - the free update channel's keys, 'bd_free_update_*': a discovery cache and a
   *   dismissal date written under the theme's short prefix by the jm-free-update common
   *   (piwigo_local#1514). Narrow on purpose: 'bd' is too short to be a namespace;
   * - the data folder local/bootstrap_darkroom/ (custom CSS, legal notice).
   *
   * The original and the redux share the settings row: deleting either build deletes the
   * settings of the other, a loss the decision accepts. Never touched: local/jm-commons/,
   * the asset store shared with the fleet.
   */
  public function delete() {
    if (jm_boot_require_one('jm-config-purge.php', $this->inc())
        && function_exists('jm_purge_plugin_config')) {
      jm_purge_plugin_config('bootstrap_darkroom');
      jm_purge_plugin_config('bd_free_update_');
    }
    $this->removeDataDir();
  }

  /**
   * Removes the theme's data folder under local/, links never followed: a link is
   * unlinked on its own, its target is left alone. Best effort (a file that resists
   * stays), and never fatal: the core is deleting the theme.
   */
  private function removeDataDir() {
    require_once $this->inc() . '/config.php';
    $dir = rtrim(\BootstrapDarkroom\Config::dataDir(), '/\\');
    if (is_link($dir)) {
      @unlink($dir) || @rmdir($dir);
      return;
    }
    if (is_dir($dir)) {
      $this->removeTree($dir);
    }
  }

  /** Recursive removal without following links. */
  private function removeTree($dir) {
    $names = @scandir($dir);
    if ($names === false) {
      return;
    }
    foreach ($names as $name) {
      if ($name === '.' || $name === '..') {
        continue;
      }
      $path = $dir . '/' . $name;
      if (is_link($path)) {
        // Windows: a link to a folder is removed by rmdir(), not unlink().
        @unlink($path) || @rmdir($path);
      } elseif (is_dir($path)) {
        $this->removeTree($path);
      } else {
        @unlink($path);
      }
    }
    @rmdir($dir);
  }

  /**
   * Stamps the files version the installation now runs (issue #59). The core
   * controls this path, so no guard of ours; fail-soft like the vendor store. The
   * stamp is written by jm_conf_set(), which Lineage loads by election; it is read back
   * in $conf by the next request (the write does not update $conf), never by an SQL read.
   */
  private function recordLineage() {
    $lineage = $this->inc() . '/lineage.php';
    if (is_readable($lineage)) {
      require_once $lineage;
      \BootstrapDarkroom\Lineage::recordActivation(dirname(dirname(__FILE__)) . '/themeconf.inc.php');
    }
  }

  /**
   * Shared third-party asset store: installs, repairs or refreshes
   * local/jm-commons/ (fonts served by the admin panel).
   *
   * Fail-soft: jm_vendor_ensure() never throws, it logs and returns false, so an
   * activation never dies here. Loaded through jm_boot_require_one(), never a
   * bare require: an extension left behind would otherwise impose its stale copy.
   * Without an update() hook, a new revision of the store reaches a gallery when
   * the theme is reactivated, or through any fleet plugin's own update().
   */
  private function ensureVendorStore() {
    $inc = $this->inc();
    if (jm_boot_require_one('jm-http.php', $inc)
        && jm_boot_require_one('jm-vendor-pins.php', $inc)
        && jm_boot_require_one('jm-vendor.php', $inc)
        && function_exists('jm_vendor_ensure')) {
      jm_vendor_ensure();
    }
  }
}
