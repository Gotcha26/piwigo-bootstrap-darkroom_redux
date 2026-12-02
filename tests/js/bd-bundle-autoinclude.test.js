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
    'jm-vendor-alert.js', 'jm-free-update.js',                              // canal Free
    'jm-rich-editor.js',                                                    // mentions légales (BDR#75)
    'jm-code-editor.js',                                                    // CSS personnalisé
    'jm-credits.js', 'jm-modal.js',
  ];
  for (const primitive of attendues) {
    assert.ok(livre.includes(primitive),
      `${primitive} doit être livré avec bd-admin.js : ${livre.join(', ')}`);
  }
});
