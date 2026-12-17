// Tests de la visite 3D dans un vrai navigateur (Joris, carte « Tests et recette »).
// visite.html mène à la visite version 2 (visite3d/, tests T-F7) ; la version légère est visite-legere.html.
// Utilise Google Chrome déjà installé sur l'ordinateur (paquet playwright-core, aucun navigateur à télécharger).
// Lancer : npm run test:visite (dans le dossier tests). Autre Chrome : variable CHROME_PATH.

import { test, describe, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { chromium } from 'playwright-core';
import { lancerServeur } from './outils.mjs';

const ATTENTE_3D = 90000; // la 3D peut être lente sans carte graphique
let serveur, navigateur;

before(async () => {
    serveur = await lancerServeur();
    navigateur = await chromium.launch({
        ...(process.env.CHROME_PATH ? { executablePath: process.env.CHROME_PATH } : { channel: 'chrome' }),
        args: ['--enable-unsafe-swiftshader', '--ignore-gpu-blocklist']
    });
});

after(async () => {
    await navigateur?.close();
    await serveur?.fermer();
});

// Ouvre une page en relevant les erreurs JavaScript (les images manquantes de data/ sont ignorées).
async function ouvrir(chemin, stockage = {}) {
    const page = await navigateur.newPage({ viewport: { width: 1280, height: 900 } });
    const erreurs = [];
    page.on('pageerror', (e) => erreurs.push(e.message));
    page.on('console', (m) => {
        if (m.type() === 'error' && !/404|Failed to load resource/.test(m.text())) erreurs.push(m.text());
    });
    await page.addInitScript((s) => Object.entries(s).forEach(([k, v]) => sessionStorage.setItem(k, v)), stockage);
    await page.goto(serveur.url + chemin);
    return { page, erreurs };
}

async function entrerDansLeJardin(page) {
    await page.waitForSelector('#passer-chargement:not([hidden])', { timeout: ATTENTE_3D });
    await page.click('#passer-chargement');
    await page.waitForTimeout(2200); // vol de la caméra
}

const etapeAffichee = (page) => page.textContent('[data-champ="titre_etape"]');

describe('T-F1 · Chargement narratif et entrée (V5)', () => {
    test('le récit s\'affiche puis le bouton « Entrer dans le jardin » apparaît', async () => {
        const { page, erreurs } = await ouvrir('visite-legere.html');
        await page.waitForSelector('.recit [data-champ="annee"]');
        await page.waitForSelector('#passer-chargement:not([hidden])', { timeout: ATTENTE_3D });
        assert.equal((await page.textContent('#passer-chargement')).trim(), 'Entrer dans le jardin');
        await entrerDansLeJardin(page);
        assert.ok(await page.isHidden('#chargement'));
        assert.equal(await etapeAffichee(page), 'Le salon-atelier');
        assert.deepEqual(erreurs, []);
        await page.close();
    });
});

describe('T-F2 · Navigation entre les étapes (V6)', () => {
    test('boutons, flèches du clavier et liste des étapes', async () => {
        const { page, erreurs } = await ouvrir('visite-legere.html');
        await entrerDansLeJardin(page);
        assert.ok(await page.isDisabled('#etape-precedente'), 'pas d\'étape avant la première');
        await page.click('#etape-suivante');
        assert.equal(await etapeAffichee(page), 'La salle à manger jaune');
        await page.keyboard.press('ArrowRight');
        assert.equal(await page.textContent('[data-champ="numero_etape"]'), '3');
        await page.keyboard.press('ArrowLeft');
        assert.equal(await page.textContent('[data-champ="numero_etape"]'), '2');
        assert.equal(await page.locator('[data-liste="etapes"] button').count(), 9);
        await page.locator('[data-liste="etapes"] button').nth(6).click();
        assert.equal(await page.getAttribute('[data-liste="etapes"] li:nth-child(7) button', 'aria-current'), 'step');
        await page.click('#vue-ensemble');
        assert.equal(await etapeAffichee(page), 'vue d\'ensemble du domaine');
        assert.deepEqual(erreurs, []);
        await page.close();
    });

    test('un parcours choisi (idParcours) ne montre que ses étapes, dans son ordre', async () => {
        const { page } = await ouvrir('visite-legere.html', { idParcours: '3' });
        await entrerDansLeJardin(page);
        assert.equal(await page.textContent('[data-champ="nb_etapes"]'), '3');
        assert.equal(await etapeAffichee(page), 'Le pont japonais');
        await page.close();
    });

    test('la visite reprend à l\'étape où le visiteur s\'était arrêté', async () => {
        const { page } = await ouvrir('visite-legere.html', { etapeCourante: '5' });
        await entrerDansLeJardin(page);
        assert.equal(await page.textContent('[data-champ="numero_etape"]'), '5');
        await page.close();
    });

    test('le mode 2D choisi renvoie vers le plan', async () => {
        const { page } = await ouvrir('visite.html', { modeVisite: '2d' });
        await page.waitForURL(/plan\.html/);
        await page.close();
    });
});

describe('T-F3 · Saisons et époques (carte #92)', () => {
    test('changer de saison met à jour les boutons et est gardé au rechargement', async () => {
        const { page, erreurs } = await ouvrir('visite-legere.html');
        await entrerDansLeJardin(page);
        await page.click('.btn-saison[data-saison="hiver"]');
        assert.equal(await page.getAttribute('.btn-saison[data-saison="hiver"]', 'aria-pressed'), 'true');
        assert.equal(await page.getAttribute('.btn-saison[data-saison="ete"]', 'aria-pressed'), 'false');
        await page.reload();
        await page.waitForSelector('#passer-chargement:not([hidden])', { timeout: ATTENTE_3D });
        assert.equal(await page.getAttribute('.btn-saison[data-saison="hiver"]', 'aria-pressed'), 'true');
        assert.deepEqual(erreurs, []);
        await page.close();
    });

    test('1893 cache le pont japonais et explique pourquoi à l\'étape 7', async () => {
        const { page } = await ouvrir('visite-legere.html', { etapeCourante: '7' });
        await entrerDansLeJardin(page);
        await page.click('.btn-epoque[data-epoque="1893"]');
        const pontVisible = () => page.evaluate(() => {
            let visible = null;
            window.visite3d.scene.traverse((o) => { if (o.name.startsWith('Pont_Japonais')) visible = o.visible; });
            return visible;
        });
        assert.equal(await pontVisible(), false);
        assert.match(await page.textContent('#texte-epoque'), /1895/);
        assert.match(await page.evaluate(() => window.visite3d.renderer.domElement.style.filter), /sepia/);
        await page.click('.btn-epoque[data-epoque="aujourdhui"]');
        assert.equal(await pontVisible(), true);
        assert.equal(await page.evaluate(() => window.visite3d.renderer.domElement.style.filter), '');
        await page.close();
    });
});

describe('T-F4 · Lien avec la fiche de l\'œuvre (V7, Mélanie)', () => {
    test('« Voir l\'œuvre » ouvre la fiche, les flèches ne changent pas d\'étape, Échap la ferme', async () => {
        const { page } = await ouvrir('visite-legere.html', { etapeCourante: '7' });
        await entrerDansLeJardin(page);
        assert.equal((await page.textContent('#voir-fiche')).trim(), 'Voir l\'œuvre');
        await page.click('#voir-fiche');
        await page.waitForFunction(() => document.body.classList.contains('fiche-ouverte'));
        await page.keyboard.press('ArrowRight');
        assert.equal(await page.textContent('[data-champ="numero_etape"]'), '7');
        await page.keyboard.press('Escape');
        await page.waitForFunction(() => !document.body.classList.contains('fiche-ouverte'));
        await page.close();
    });
});

describe('T-F5 · Aperçu 3D pour placer une étape (admin A4)', () => {
    test('un clic dans la 3D place le repère et remplit les champs de la table etape', async () => {
        const { page, erreurs } = await ouvrir('admin-etape-3d.html');
        await page.waitForFunction(() => window.admin3d, null, { timeout: ATTENTE_3D });
        await page.selectOption('#choix-etape', 'nouvelle');
        await page.waitForTimeout(2000);
        const zone = await page.locator('#scene-3d canvas').boundingBox();
        await page.mouse.click(zone.x + zone.width / 2, zone.y + zone.height * 0.6);
        const x = await page.inputValue('[name="position_x"]');
        assert.notEqual(x, '', 'position_x doit être rempli');
        assert.match(await page.textContent('#sortie-json'), /"nouvelle"/);
        await page.click('#garder-vue');
        assert.match(await page.textContent('#message-admin'), /Vue enregistrée/);
        assert.deepEqual(erreurs, []);
        await page.close();
    });

    test('une étape existante charge son point de vue', async () => {
        const { page } = await ouvrir('admin-etape-3d.html?etape=7');
        await page.waitForFunction(() => window.admin3d, null, { timeout: ATTENTE_3D });
        assert.equal(await page.inputValue('#choix-etape'), '7');
        assert.notEqual(await page.inputValue('[name="cible_z"]'), '');
        await page.close();
    });
});

describe('T-T2 · Accessibilité de la visite', () => {
    test('la 3D a un nom accessible et les groupes de boutons sont étiquetés', async () => {
        const { page } = await ouvrir('visite-legere.html');
        await entrerDansLeJardin(page);
        assert.ok(await page.getAttribute('#scene-3d canvas', 'aria-label'));
        assert.equal(await page.getAttribute('#saisons', 'role'), 'group');
        assert.equal(await page.getAttribute('#epoques', 'role'), 'group');
        assert.equal(await page.getAttribute('#texte-epoque', 'aria-live'), 'polite');
        // Le bouton « Étape suivante » reçoit le focus à l'entrée : la visite se fait au clavier.
        assert.equal(await page.evaluate(() => document.activeElement.id), 'etape-suivante');
        await page.close();
    });

    test('sans WebGL, la page propose le mode 2D', async () => {
        const page = await navigateur.newPage();
        await page.addInitScript(() => { window.WebGL2RenderingContext = undefined; });
        await page.goto(serveur.url + 'visite-legere.html');
        await page.waitForSelector('#scene-3d a[href="plan.html"]');
        await page.close();
    });
});

describe('T-T3 · Éco-conception et mobile', () => {
    test('rendu à la demande : la carte graphique ne travaille pas quand rien ne bouge', async () => {
        const { page } = await ouvrir('visite-legere.html');
        await entrerDansLeJardin(page);
        await page.waitForTimeout(1500); // fin de l'inertie de la caméra
        const images = await page.evaluate(async () => {
            const avant = window.visite3d.renderer.info.render.frame;
            await new Promise((r) => setTimeout(r, 2000));
            return window.visite3d.renderer.info.render.frame - avant;
        });
        assert.ok(images <= 2, `${images} images dessinées en 2 s d'inactivité`);
        await page.close();
    });

    test('sur mobile (390 px), la page ne déborde pas en largeur', async () => {
        const page = await navigateur.newPage({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
        await page.goto(serveur.url + 'visite-legere.html');
        await page.waitForSelector('#passer-chargement:not([hidden])', { timeout: ATTENTE_3D });
        await page.click('#passer-chargement');
        await page.waitForTimeout(1500);
        const deborde = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        assert.ok(deborde <= 1, `débordement de ${deborde} px`);
        await page.close();
    });

    test('animations réduites : le récit n\'avance pas tout seul', async () => {
        const page = await navigateur.newPage({ reducedMotion: 'reduce' });
        await page.goto(serveur.url + 'visite-legere.html');
        await page.waitForSelector('.recit [data-champ="annee"]');
        const premiere = await page.textContent('.recit [data-champ="annee"]');
        await page.waitForTimeout(6500);
        assert.equal(await page.textContent('.recit [data-champ="annee"]'), premiere);
        await page.close();
    });
});

describe('T-F6 · Correction trouvée pendant la recette', () => {
    test('B3 : le fichier téléchargé ne contient pas l\'étape « nouvelle » (pas d\'id en base)', async () => {
        const { page } = await ouvrir('admin-etape-3d.html');
        await page.waitForFunction(() => window.admin3d, null, { timeout: ATTENTE_3D });
        await page.selectOption('#choix-etape', 'nouvelle');
        await page.waitForTimeout(2000);
        const zone = await page.locator('#scene-3d canvas').boundingBox();
        await page.mouse.click(zone.x + zone.width / 2, zone.y + zone.height * 0.6);
        const [telechargement] = await Promise.all([page.waitForEvent('download'), page.click('#telecharger-json')]);
        const contenu = JSON.parse(await new Response((await telechargement.createReadStream())).text());
        assert.ok(!('nouvelle' in contenu));
        assert.ok(contenu['7'], 'les autres étapes sont gardées');
        await page.close();
    });
});

describe('T-F7 · Visite version 2 : photos 360° et 3D libre (visite3d/)', () => {
    test('visite.html ouvre la visite 360°, avec le parcours choisi sur la page parcours', async () => {
        const { page, erreurs } = await ouvrir('visite.html', { idParcours: '3' });
        await page.waitForURL(/visite3d\//);
        await page.waitForFunction(() => document.querySelector('#titreEtape')?.textContent !== 'Chargement', null, { timeout: ATTENTE_3D });
        assert.match(await page.textContent('#nomParcours'), /jardin d.eau/i);
        assert.equal(await page.locator('#panneau ol button').count(), 6);
        assert.deepEqual(erreurs, []);
        await page.close();
    });

    test('un lien du plan (?lieu=3) commence au jardin d\'eau', async () => {
        const { page } = await ouvrir('visite.html?lieu=3');
        await page.waitForURL(/visite3d\//);
        await page.waitForFunction(() => document.querySelector('#titreEtape')?.textContent !== 'Chargement', null, { timeout: ATTENTE_3D });
        assert.match(await page.textContent('#ou'), /jardin d.eau/i);
        await page.close();
    });

    test('un lien de la frise (?etape=7) ouvre le pont japonais', async () => {
        const { page } = await ouvrir('visite.html?etape=7');
        await page.waitForURL(/visite3d\/\?etape=pont_1899/);
        await page.waitForFunction(() => document.querySelector('#titreEtape')?.textContent !== 'Chargement', null, { timeout: ATTENTE_3D });
        assert.match(await page.textContent('#titreEtape'), /pont/i);
        await page.close();
    });
});

describe('T-F8 · Saisons et 1893 en photo 360° (visite3d/)', () => {
    test('changer de saison ou passer en 1893 garde la vue photo 360°', async () => {
        const { page, erreurs } = await ouvrir('visite3d/index.html?etape=pont_1899');
        await page.waitForFunction(() => document.querySelector('#titreEtape')?.textContent !== 'Chargement', null, { timeout: ATTENTE_3D });
        const go = page.locator('#go');
        if (await go.isVisible()) await go.click();
        const vue = () => page.getAttribute('#vues [aria-pressed="true"]', 'data-v');
        assert.equal(await vue(), 'photo');
        for (const s of ['printemps', 'automne', 'hiver']) {
            await page.click(`#saisons [data-s="${s}"]`);
            assert.equal(await page.getAttribute(`#saisons [data-s="${s}"]`, 'aria-pressed'), 'true');
            assert.equal(await vue(), 'photo', `la saison ${s} ne doit pas repasser en 3D libre`);
        }
        await page.click('#epoques [data-e="1893"]');
        assert.equal(await page.getAttribute('#epoques [data-e="1893"]', 'aria-pressed'), 'true');
        assert.equal(await vue(), 'photo', '1893 ne doit pas repasser en 3D libre');
        assert.match(await page.textContent('#toast'), /1893/);
        assert.deepEqual(erreurs, []);
        await page.close();
    });
});
