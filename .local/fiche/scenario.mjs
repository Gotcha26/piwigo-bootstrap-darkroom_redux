// Médias de la fiche produit Bootstrap Darkroom (redux). Lecture seule.
// NB : les deux galeries activent BC-BG (enfant) ; les écrans publics montrent donc l'enfant posé
// sur le parent. On met en avant ce que le parent apporte : diaporama PhotoSwipe + panneau EXIF
// (touche i), bascule clair/foncé, adaptatif, et surtout le panneau de réglages d'administration.
//   node scenario.mjs [shots|videos]
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { ouvrir, fermer, capturer, monter, fondu, survoler, instant } from '../../../.local/.claude/skills/piwigo-demo-video/fiche/lib.mjs';

const ICI = path.dirname(fileURLToPath(import.meta.url));
process.chdir(ICI);
const G = 'galerie.julien-moreau.fr';
const CLUB = 'galerie.clubphoto-pierrelattin.fr';
const PHOTO = '/picture.php?/853/category/27';
const ADMIN = '/admin.php?page=theme&theme=bootstrap_darkroom';
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'bd-fiche-'));
const mode = process.argv[2] || 'tout';
const pause = (p, ms) => p.waitForTimeout(ms);
const rm = (f) => { try { fs.rmSync(f); } catch (e) {} };

async function defiler(page, y, ms = 1800) {
  await page.evaluate(([y, ms]) => new Promise((ok) => {
    const d = scrollY, t0 = performance.now();
    const f = (t) => { const k = Math.min(1, (t - t0) / ms), e = k < .5 ? 2 * k * k : 1 - Math.pow(-2 * k + 2, 2) / 2; scrollTo(0, d + (y - d) * e); k < 1 ? requestAnimationFrame(f) : ok(); };
    requestAnimationFrame(f);
  }), [y, ms]);
}
async function pagePhoto(s) {
  await s.page.goto(s.url + PHOTO, { waitUntil: 'networkidle' });
  await pause(s.page, 2500);
}
async function ouvrirDiapo(s) {
  await survoler(s.page, '#theMainImage');
  await pause(s.page, 500);
  await s.page.locator('#theMainImage').click();
  await pause(s.page, 2200);
}
async function adminPage(s) {
  await s.page.goto(s.url + ADMIN, { waitUntil: 'networkidle' });
  await pause(s.page, 1200);
}
async function basculerSection(page, id) {
  await page.locator(`[data-section-id=${id}]`).first().locator('button, header, h2, h3').first().click();
  await pause(page, 700);
}
/** Page d'accueil du club, sans le 2e album (portraits de membres). */
async function accueilClub(s) {
  await s.page.goto(s.url + '/index.php', { waitUntil: 'networkidle' });
  await pause(s.page, 1500);
  await cacherMembres(s);
}
async function cacherMembres(s) {
  await s.page.evaluate(() => {
    document.querySelectorAll('img').forEach((i) => {
      if (i.getBoundingClientRect().top > 520) { const c = i.closest('.col-outer') || i.closest('.card') || i; c.style.display = 'none'; }
    });
  });
  await pause(s.page, 500);
}
const zoneTheme = (page, titre) => page.locator('[data-section-id=bd-colour]').locator('legend.jm-choice-grid__title').nth(titre).evaluate((e) => { e.scrollIntoView({ block: 'start' }); scrollBy(0, -30); });

// ---------------------------------------------------------------- captures fixes
async function captures() {
  // 01 diaporama + EXIF
  let s = await ouvrir({ galerie: G, anonyme: true });
  await pagePhoto(s);
  await capturer(s.page, 'screenshots/__bureau.webp');
  await ouvrirDiapo(s);
  await s.page.keyboard.press('i');
  await pause(s.page, 1800);
  await capturer(s.page, 'screenshots/01-diaporama-exif.webp');
  await fermer(s);

  // 02 clair / foncé (club)
  s = await ouvrir({ galerie: CLUB, anonyme: true });
  await accueilClub(s);
  await capturer(s.page, 'screenshots/__sombre.png.webp');
  await s.page.locator('.bd-mode-switch__btn').first().click();
  await pause(s.page, 1800);
  await cacherMembres(s);
  await capturer(s.page, 'screenshots/__clair.png.webp');
  await fermer(s);

  // 05 adaptatif : téléphone
  s = await ouvrir({ galerie: G, anonyme: true, largeur: 390, hauteur: 844, densite: 2 });
  await pagePhoto(s);
  await capturer(s.page, 'screenshots/__tel.webp', { largeur: 780 });
  await fermer(s);
  execFileSync('magick', ['-size', '1600x900', 'xc:#1f1f1f',
    '(', 'screenshots/__bureau.webp', '-resize', '1000x', ')', '-geometry', '+60+169', '-composite',
    '(', 'screenshots/__tel.webp', '-resize', 'x760', ')', '-geometry', '+1190+70', '-composite',
    '-quality', '88', 'screenshots/__composite.webp'], { stdio: 'inherit' });

  // 03 / 04 admin
  s = await ouvrir({ galerie: G });
  await adminPage(s);
  await zoneTheme(s.page, 4);
  await pause(s.page, 500);
  await capturer(s.page, 'screenshots/03-styles-couleurs.webp', { clip: { x: 420, y: 0, width: 820, height: 461 } });
  await adminPage(s);
  await basculerSection(s.page, 'bd-colour'); // referme
  await basculerSection(s.page, 'bd-picture');
  await s.page.evaluate(() => scrollTo(0, 100));
  await pause(s.page, 500);
  await capturer(s.page, 'screenshots/04-reglages-onglets.webp', { clip: { x: 400, y: 20, width: 880, height: 495 } });
  await fermer(s);

  // images dérivées
  fs.copyFileSync('screenshots/__sombre.png.webp', 'screenshots/02-clair-fonce.webp');
  fs.copyFileSync('screenshots/__composite.webp', 'screenshots/05-adaptatif.webp');
}

// ---------------------------------------------------------------- vidéos
async function videos() {
  // 121 / 01 : diaporama + EXIF
  let s = await ouvrir({ galerie: G, anonyme: true, video: TMP, curseur: true, largeur: 1280, hauteur: 720 });
  await pagePhoto(s);
  const t1 = instant(s);
  await ouvrirDiapo(s);
  await pause(s.page, 1200);
  await s.page.keyboard.press('i');
  await pause(s.page, 3200);
  await s.page.keyboard.press('i');
  await pause(s.page, 900);
  await s.page.keyboard.press('ArrowRight');
  await pause(s.page, 1800);
  const t2 = instant(s);
  let brut = await fermer(s);
  monter(brut, 'features/121-diaporama', { debut: t1 + 0.2, fin: t2 });

  // 119 / 03 : grille de styles
  s = await ouvrir({ galerie: G, video: TMP, curseur: true, largeur: 1280, hauteur: 720 });
  await adminPage(s);
  await zoneTheme(s.page, 4);
  await pause(s.page, 800);
  const a1 = instant(s);
  const cibles = async () => s.page.evaluate(() => [...document.querySelectorAll('[data-section-id=bd-colour] label')]
    .map((l) => l.getBoundingClientRect()).filter((r) => r.width > 50 && r.top > 120 && r.bottom < 640 && r.left > 420)
    .map((r) => [r.left + r.width / 2, r.top + r.height / 2]));
  let c = await cibles();
  for (const k of [0, 2, 4, 6, 8]) { if (c[k]) { await s.page.mouse.move(c[k][0], c[k][1], { steps: 30 }); await pause(s.page, 650); } }
  await defiler(s.page, await s.page.evaluate(() => scrollY + 480), 2400);
  c = await cibles();
  for (const k of [1, 3, 5]) { if (c[k]) { await s.page.mouse.move(c[k][0], c[k][1], { steps: 30 }); await pause(s.page, 650); } }
  const a2 = instant(s);
  brut = await fermer(s);
  monter(brut, 'features/119-styles', { debut: a1, fin: a2 });

  // 123 / 04 : réglages à onglets
  s = await ouvrir({ galerie: G, video: TMP, curseur: true, largeur: 1280, hauteur: 720 });
  await adminPage(s);
  await s.page.evaluate(() => scrollTo(0, 0));
  await pause(s.page, 600);
  const b1 = instant(s);
  await survoler(s.page, '.jm-tab-btn[data-tab=components], .jm-tab-btn:has-text("Composants")', 30);
  await pause(s.page, 500);
  await s.page.locator('.jm-tab-btn:has-text("Composants")').click();
  await pause(s.page, 1500);
  await survoler(s.page, '.jm-tab-btn:has-text("Réseaux sociaux")', 25);
  await s.page.locator('.jm-tab-btn:has-text("Réseaux sociaux")').click();
  await pause(s.page, 1300);
  await survoler(s.page, '.jm-tab-btn:has-text("Apparence")', 25);
  await s.page.locator('.jm-tab-btn:has-text("Apparence")').click();
  await pause(s.page, 800);
  await survoler(s.page, '[data-section-id=bd-picture]', 25);
  await basculerSection(s.page, 'bd-picture');
  await pause(s.page, 1600);
  const b2 = instant(s);
  brut = await fermer(s);
  monter(brut, 'features/123-reglages', { debut: b1, fin: b2 });

  // 120 / 02 et 122 / 05 : fondus
  fondu('screenshots/__sombre.png.webp', 'screenshots/__clair.png.webp', 'features/120-clair-fonce');
  fondu('screenshots/__bureau.webp', 'screenshots/__composite.webp', 'features/122-adaptatif');
}

if (mode === 'tout' || mode === 'shots') await captures();
if (mode === 'tout' || mode === 'videos') await videos();
