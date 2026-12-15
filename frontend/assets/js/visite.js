// Page visite.html : lance la scène 3D (Joris, carte Trello #79).
// Le chargement narratif (V5) et les points interactifs (V6) arrivent avec la carte #84.

import { creerScene, webglDisponible } from './scene3d.js';

const conteneur = document.querySelector('#scene-3d');
const barre = document.querySelector('#progression-3d');
const chargement = document.querySelector('#chargement');

function afficherProgression(pourcent) {
    if (!barre) return;
    barre.value = pourcent;
    barre.textContent = pourcent + ' %';
}

async function demarrer() {
    if (!conteneur) return;

    // Pas de WebGL : on propose directement le mode 2D.
    if (!webglDisponible()) {
        conteneur.innerHTML = '<p>Votre navigateur ne peut pas afficher la 3D. ' +
            '<a href="plan.html">Continuer la visite en mode 2D</a>.</p>';
        if (chargement) chargement.hidden = true;
        return;
    }

    try {
        const visite = await creerScene(conteneur, { surProgression: afficherProgression });
        afficherProgression(100);
        if (chargement) chargement.hidden = true;
        // Accès depuis la console pour tester : window.visite3d.scene, .camera…
        window.visite3d = visite;
    } catch (erreur) {
        console.error(erreur);
        conteneur.innerHTML = '<p>La scène 3D n\'a pas pu être chargée. ' +
            '<a href="plan.html">Continuer la visite en mode 2D</a>.</p>';
        if (chargement) chargement.hidden = true;
    }
}

demarrer();
