'use strict';
// Auto-inclusion des primitives communes : la livraison que le BUILD produit
// (piwigo_local#1920, #1957). La suite standard du hub juge toutes les livraisons JS
// (tools/minify-js.md § Test d'auto-inclusion d'une extension) ; ce fichier n'ajoute que les
// assertions propres au dépôt, sur deliveryOf() — il ne recompose jamais la livraison.
const { test } = require('node:test');
const assert = require('node:assert');
const path = require('node:path');

const { hubHelper } = require('./_hub.mjs');
const { autoincludeSuite, deliveryOf } = require(hubHelper('bundle-autoinclude.js'));

const PLUGIN = path.join(__dirname, '..', '..');   // tests/js/ → racine du dépôt
const noms = (cible) => deliveryOf(PLUGIN, cible).files;

autoincludeSuite(PLUGIN);

// ── Assertions propres au dépôt ──────────────────────────────────────────────

// Une primitive absente ne fait pas échouer le build : elle casse au premier clic.
test('bd-admin.js livre les primitives de la page d\'administration du thème', () => {
  const livre = noms('admin/assets/js/bd-admin.js');
  const attendues = [
    'jm-form-save.js', 'jm-ws.js', 'jm-flash.js', 'jm-dirty-tracker.js',   // Enregistrer
    'jm-accordion-mode.js', 'jm-ui-pref.js', 'jm-segmented-control.js',    // accordéons (les deux derniers par dépendance)
    'jm-reset-confirm.js',                                                  // brique reset
    'jm-export-import.js',
    'jm-rich-editor.js',                                                    // mentions légales (BDR#75)
    'jm-code-editor.js',                                                    // CSS personnalisé
    'jm-credits.js', 'jm-modal.js',
  ];
  for (const primitive of attendues) {
    assert.ok(livre.includes(primitive),
      `${primitive} doit être livré avec bd-admin.js : ${livre.join(', ')}`);
  }
});

// The libraries are embedded in the ZIP (piwigo_local#2181): the alert about the downloaded ones is
// gone. A mere mention of its primitive in a comment would bring its module back into the bundle.
test('bd-admin.js no longer ships jm-vendor-alert.js', () => {
  const livre = noms('admin/assets/js/bd-admin.js');
  assert.ok(livre.length > 5, `bundle read (anti-vacuity): ${livre.join(', ')}`);
  assert.ok(!livre.includes('jm-vendor-alert.js'),
    `jm-vendor-alert.js must not be delivered with bd-admin.js: ${livre.join(', ')}`);
});

// The Free channel only announces a version now (piwigo_local#2180): the confirmation card
// script is no longer part of the bundle, and bd-admin.js no longer declares jm.freeUpdate.
test('bd-admin.js no longer ships jm-free-update.js nor mentions jm.freeUpdate', () => {
  const livre = noms('admin/assets/js/bd-admin.js');
  assert.ok(livre.length > 5, `bundle read (anti-vacuity): ${livre.join(', ')}`);
  assert.ok(!livre.includes('jm-free-update.js'),
    `jm-free-update.js must not be delivered with bd-admin.js: ${livre.join(', ')}`);
  const source = require('node:fs').readFileSync(path.join(PLUGIN, 'admin/assets/js/bd-admin.js'), 'utf8');
  assert.ok(!source.includes('jm.freeUpdate'), 'bd-admin.js must not mention jm.freeUpdate');
});
