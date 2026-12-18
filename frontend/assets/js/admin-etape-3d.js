// Page admin-etape-3d.html (Joris)
// Carte #92, partie A4 : aperçu 3D pour placer une étape depuis l'administration.
//
// - Clic dans la 3D : place le repère de l'étape (là où le visiteur se tient).
// - « Garder cette vue » : enregistre la position de la caméra et le point regardé.
// - Les champs position_x / position_y / position_z correspondent à la table `etape` (BDD de Khalid).
// - Le JSON produit a le même format que assets/3d/positions_etapes.json (utilisé par visite.js).
//
// Pour le CRUD de Khalid : chaque changement émet
//   document.addEventListener('admin:etape-placee', (e) => { e.detail.etape_id, e.detail.position, e.detail.cible })

import { creerScene, webglDisponible } from './scene3d.js';

const HAUTEUR_YEUX = 1.6; // en mètres, au-dessus du sol cliqué

const form = document.querySelector('#form-etape-3d');
const choix = document.querySelector('#choix-etape');
const conteneur = document.querySelector('#scene-3d');
const barre = document.querySelector('#progression-3d');
const message = document.querySelector('#message-admin');
const sortie = document.querySelector('#sortie-json');

async function lireJSON(url) {
    const reponse = await fetch(url);
    if (!reponse.ok) throw new Error(`Erreur HTTP ${reponse.status} sur ${url}`);
    return reponse.json();
}

const lireTriplet = (prefixe) => ['x', 'y', 'z'].map((axe) => Number(form.elements[`${prefixe}_${axe}`].value));
const ecrireTriplet = (prefixe, valeurs) => ['x', 'y', 'z'].forEach((axe, i) => {
    form.elements[`${prefixe}_${axe}`].value = valeurs ? valeurs[i] : '';
});
const triplet = (prefixe) => ['x', 'y', 'z'].every((axe) => form.elements[`${prefixe}_${axe}`].value !== '');

function informer(texte) {
    if (message) message.textContent = texte;
}

async function demarrer() {
    if (!form || !conteneur) return;
    if (!webglDisponible()) {
        informer('Ce navigateur ne peut pas afficher la 3D : saisissez les coordonnées à la main.');
        return;
    }

    let etapes, positions;
    try {
        [etapes, positions] = await Promise.all([
            lireJSON('data/etapes.json'),
            lireJSON('assets/3d/positions_etapes.json')
        ]);
    } catch (erreur) {
        console.error(erreur);
        informer('Impossible de lire les étapes.');
        return;
    }

    // Liste des étapes, plus une étape à créer.
    choix.replaceChildren(
        ...etapes.map((e) => new Option(`${e.id}. ${e.name}`, e.id)),
        new Option('Nouvelle étape', 'nouvelle')
    );

    const visite = await creerScene(conteneur, {
        surProgression: (p) => { if (barre) barre.value = p; },
        surClicSol: placerRepere
    });
    if (barre) barre.hidden = true;
    window.admin3d = visite; // pour tester depuis la console

    const idChoisi = () => choix.value;

    // Repères de toutes les étapes déjà placées, pour se repérer.
    function dessinerReperes() {
        const points = Object.entries(positions)
            .filter(([id, vue]) => id !== '_note' && vue.position)
            .map(([id, vue]) => ({ id, numero: id === 'nouvelle' ? '+' : id, position: vue.position }));
        visite.ajouterPoints(points);
    }

    // Met à jour le JSON affiché, la copie en mémoire et prévient le CRUD.
    function enregistrer() {
        if (!triplet('position')) return;
        const id = idChoisi();
        const vue = { ...(positions[id] || {}), position: lireTriplet('position') };
        if (triplet('cible')) vue.cible = lireTriplet('cible');
        positions[id] = vue;
        sortie.textContent = JSON.stringify({ [id]: vue }, null, 4);
        dessinerReperes();
        document.dispatchEvent(new CustomEvent('admin:etape-placee', {
            detail: { etape_id: id, position: vue.position, cible: vue.cible }
        }));
    }

    function placerRepere(point) {
        const position = [point[0], Math.round((point[1] + HAUTEUR_YEUX) * 100) / 100, point[2]];
        ecrireTriplet('position', position);
        if (!triplet('cible')) {
            // Sans cible : on regarde 5 m plus loin, dans la direction de la caméra.
            const cam = visite.camera.position;
            const dx = point[0] - cam.x;
            const dz = point[2] - cam.z;
            const longueur = Math.hypot(dx, dz) || 1;
            ecrireTriplet('cible', [
                Math.round((point[0] + dx / longueur * 5) * 100) / 100,
                Math.round((point[1] + 1.4) * 100) / 100,
                Math.round((point[2] + dz / longueur * 5) * 100) / 100
            ]);
        }
        enregistrer();
        informer(`Repère placé en x ${position[0]}, y ${position[1]}, z ${position[2]}.`);
    }

    function chargerEtape() {
        const vue = positions[idChoisi()];
        ecrireTriplet('position', vue?.position);
        ecrireTriplet('cible', vue?.cible);
        sortie.textContent = vue ? JSON.stringify({ [idChoisi()]: vue }, null, 4) : '';
        if (vue?.position && vue?.cible) {
            visite.deplacerCamera(vue.position, vue.cible);
            informer('Étape déjà placée : vous voyez ce que voit le visiteur.');
        } else {
            visite.deplacerCamera(visite.vueEnsemble.position, visite.vueEnsemble.cible);
            informer('Cette étape n\'est pas encore placée : cliquez dans la 3D.');
        }
    }

    choix.addEventListener('change', chargerEtape);
    form.addEventListener('change', (e) => { if (e.target !== choix) enregistrer(); });
    form.addEventListener('submit', (e) => e.preventDefault());

    document.querySelector('#garder-vue')?.addEventListener('click', () => {
        const vue = visite.vueActuelle();
        ecrireTriplet('position', vue.position);
        ecrireTriplet('cible', vue.cible);
        enregistrer();
        informer('Vue enregistrée pour cette étape.');
    });

    document.querySelector('#voir-vue')?.addEventListener('click', () => {
        if (!triplet('position') || !triplet('cible')) return informer('Placez d\'abord l\'étape.');
        visite.deplacerCamera(lireTriplet('position'), lireTriplet('cible'));
    });

    document.querySelector('#copier-json')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(sortie.textContent);
            informer('JSON copié.');
        } catch {
            informer('Copie impossible : sélectionnez le texte à la main.');
        }
    });

    // Fichier complet, à remettre dans assets/3d/ (tant que l'API d'écriture n'existe pas).
    document.querySelector('#telecharger-json')?.addEventListener('click', () => {
        // Une « nouvelle » étape n'a pas encore d'id dans la base : on ne la met pas dans le fichier.
        const { nouvelle, ...fichier } = positions;
        const blob = new Blob([JSON.stringify(fichier, null, 4) + '\n'], { type: 'application/json' });
        const lien = document.createElement('a');
        lien.href = URL.createObjectURL(blob);
        lien.download = 'positions_etapes.json';
        lien.click();
        URL.revokeObjectURL(lien.href);
        informer(nouvelle
            ? 'positions_etapes.json téléchargé, sans la nouvelle étape : créez-la d\'abord dans l\'admin pour avoir son numéro, puis placez-la.'
            : 'positions_etapes.json téléchargé : remplacez celui de assets/3d/.');
    });

    // Étape demandée dans l'adresse (ex. admin-etape-3d.html?etape=7), sinon la première.
    const demandee = new URLSearchParams(window.location.search).get('etape');
    if (demandee && [...choix.options].some((o) => o.value === demandee)) choix.value = demandee;
    dessinerReperes();
    chargerEtape();
}

demarrer();
