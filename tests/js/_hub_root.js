'use strict';
/**
 * Amorce CommonJS : localise le hub `.local/` en REMONTANT l'arbre (#1038).
 *
 * ⛔ NE PAS ÉDITER UNE COPIE. Ce fichier est la source canonique ; chaque dépôt
 * qui référence `.local/` depuis un test JS en porte une copie nommée
 * `_hub_root.js`, et `test_hub_fingerprint.py` compare leurs empreintes (ainsi
 * que celles de `_hub.php` et `_hub.mjs`).
 *
 * 🔴 POURQUOI CE FICHIER EXISTE À CÔTÉ DE `_hub.mjs`. `_hub.mjs` est un module
 * ES : le charger depuis du CommonJS exige `import()`, toujours asynchrone.
 * Plusieurs sites font un `require()` SYNCHRONE en tête de fichier (ex.
 * `require(path.join(HUB, 'scripts', 'minify.js'))`), exécuté avant toute
 * possibilité d'`await` — incompatible avec un import dynamique. Ce fichier,
 * CommonJS pur (`__dirname` natif, pas besoin d'`import.meta.url`), se charge
 * par un `require()` ordinaire, synchrone, partout.
 *
 * Même raison qu'en PHP (`_hub.php`) et qu'en JS pour `_hub.mjs` : un chemin
 * relatif fixe casse en worktree, la remontée jusqu'au marqueur non.
 */
const fs = require('fs');
const path = require('path');

let racine = null;

/**
 * @returns {string} Chemin absolu de `.local/` (racine du hub), par remontée
 *          jusqu'au marqueur `.local/include/tests/_helpers/`.
 * @throws {Error} si la racine du système de fichiers est franchie sans trouver
 *         le marqueur — jamais de repli muet.
 */
function hubRoot() {
  if (racine !== null) return racine;

  const remontes = [];
  let courant = __dirname;
  while (true) {
    remontes.push(courant);
    const candidat = path.join(courant, '.local');
    if (fs.existsSync(path.join(candidat, 'include', 'tests', '_helpers'))) {
      racine = candidat;
      return racine;
    }
    // Cas du hub lui-même : `.local/` EST le dépôt courant.
    if (path.basename(courant) === '.local'
        && fs.existsSync(path.join(courant, 'include', 'tests', '_helpers'))) {
      racine = courant;
      return racine;
    }
    const parent = path.dirname(courant);
    if (parent === courant) {
      throw new Error(
        'hubRoot : hub introuvable. Dossiers remontés :\n  - ' + remontes.join('\n  - ')
        + '\nAttendu quelque part au-dessus : .local/include/tests/_helpers/'
      );
    }
    courant = parent;
  }
}

module.exports = { hubRoot };
