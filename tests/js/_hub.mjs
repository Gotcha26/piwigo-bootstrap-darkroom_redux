/**
 * Amorce Node : localise le hub `.local/` en REMONTANT l'arbre (#677).
 *
 * ⛔ NE PAS ÉDITER UNE COPIE. Jumeau exact de `_hub.php` ; chaque dépôt en porte
 * une copie nommée `_hub.mjs`, dont `test_hub_fingerprint.py` compare
 * l'empreinte à celle-ci.
 *
 * 🔵 Depuis #1038, la remontée elle-même vit dans `_hub_root.js` (CommonJS,
 * voisin de ce fichier) — `hubRoot()` réexporté ici est un simple relais.
 * ESM peut importer un module CommonJS nativement, donc pas de duplication.
 * Cette amorce reste utile pour son seul usage actuel : `hubHelper()`, qui
 * charge un commun de test ES depuis un hook `before()` asynchrone (seul
 * point du parc qui a besoin d'un module ES ici — cf. `ca-patcher-token.test.js`).
 */
import fs from 'node:fs';
import path from 'node:path';
import { hubRoot } from './_hub_root.js';

export { hubRoot };

let helpers = null;

/**
 * @param {string} rel Nom d'un fichier de `include/tests/_helpers/`.
 * @returns {string} Chemin absolu.
 * @throws si le hub ou le fichier est introuvable — ⛔ jamais de repli muet :
 *         une suite verte sans sa garde ne garde rien.
 */
export function hubHelper(rel) {
  if (helpers === null) {
    helpers = path.join(hubRoot(), 'include', 'tests', '_helpers');
  }
  const chemin = path.join(helpers, rel);
  if (!fs.existsSync(chemin)) {
    throw new Error(`hubHelper : commun introuvable « ${rel} » (cherché : ${chemin})`);
  }
  return chemin;
}
