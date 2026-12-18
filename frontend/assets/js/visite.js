// Page visite.html (Joris)
// Carte #79 : lancement de la scène 3D.
// Carte #84 : V5 chargement narratif + V6 visite 3D (points interactifs, navigation entre étapes).
// Carte #92 : choix de la saison (printemps, été, automne, hiver) et de l'époque (1893, 1926, aujourd'hui).
//
// Données lues : data/etapes.json, data/parcours.json, data/oeuvres.json (Khalid),
// assets/3d/positions_etapes.json (point de vue 3D de chaque étape), assets/3d/recit.json (récit V5),
// assets/3d/saisons.json et assets/3d/epoques.json (carte #92).
// Choix du visiteur lu dans sessionStorage (écrit par parcours.js de Youness) : idParcours, modeVisite.
//
// Pour la fiche de l'œuvre (V7, Mélanie) : à chaque arrivée sur une étape, la page émet
//   document.addEventListener('visite:etape', (e) => { e.detail.etape, e.detail.oeuvres, e.detail.numero })

import { creerScene, webglDisponible } from './scene3d.js';

const conteneur = document.querySelector('#scene-3d');
const chargement = document.querySelector('#chargement');
const barre = document.querySelector('#progression-3d');
const boutonEntrer = document.querySelector('#passer-chargement');
const zoneRecit = document.querySelector('[data-liste="recit"]');
const listeEtapes = document.querySelector('[data-liste="etapes"]');
const btnPrecedente = document.querySelector('#etape-precedente');
const btnSuivante = document.querySelector('#etape-suivante');
const btnEnsemble = document.querySelector('#vue-ensemble');
const groupeSaisons = document.querySelector('#saisons');
const groupeEpoques = document.querySelector('#epoques');
const texteEpoque = document.querySelector('#texte-epoque');
const btnFiche = document.querySelector('#voir-fiche');

const reduireAnimations = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------- Petits outils ----------

async function lireJSON(url) {
    const reponse = await fetch(url);
    if (!reponse.ok) throw new Error(`Erreur HTTP ${reponse.status} sur ${url}`);
    return reponse.json();
}

// Remplit les éléments [data-champ="..."] d'un bloc avec les valeurs d'un objet.
function remplir(bloc, valeurs) {
    Object.entries(valeurs).forEach(([champ, valeur]) => {
        bloc.querySelectorAll(`[data-champ="${champ}"]`).forEach((el) => {
            el.textContent = valeur;
        });
    });
}

function afficherProgression(pourcent) {
    if (!barre) return;
    barre.value = pourcent;
    barre.textContent = pourcent + ' %';
}

function versMode2D(message) {
    if (conteneur) {
        conteneur.innerHTML = `<p>${message} <a href="plan.html">Continuer la visite en mode 2D</a>.</p>`;
    }
    if (chargement) chargement.hidden = true;
}

// ---------- V5 : chargement narratif ----------
// Pendant que la 3D se charge, on raconte l'histoire de Monet à Giverny, une carte à la fois.

function lancerRecit(cartes) {
    const moule = document.querySelector('#tpl-carte-recit');
    if (!zoneRecit || !moule || !cartes.length) return () => {};

    let index = 0;
    function montrer() {
        const carte = moule.content.cloneNode(true);
        remplir(carte, cartes[index]);
        zoneRecit.replaceChildren(carte);
        index = (index + 1) % cartes.length;
    }
    montrer();
    // 6 s par carte : le temps de lire. Pas de défilement automatique si l'utilisateur réduit les animations.
    const minuteur = reduireAnimations ? null : setInterval(montrer, 6000);
    // Bouton « suite » : lire à son rythme (et seul moyen d'avancer si les animations sont réduites).
    zoneRecit.addEventListener('click', montrer);
    return () => clearInterval(minuteur);
}

// ---------- Choix des étapes à visiter ----------

function etapesDuParcours(etapes, parcours) {
    const params = new URLSearchParams(window.location.search);
    const idParcours = Number(params.get('parcours') || sessionStorage.getItem('idParcours'));
    const idLieu = Number(params.get('lieu'));

    const parcoursChoisi = parcours.find((p) => p.id === idParcours);
    if (parcoursChoisi) {
        // Ordre défini par le parcours.
        return parcoursChoisi.etape_ids
            .map((id) => etapes.find((e) => e.id === id))
            .filter(Boolean);
    }
    // Sans parcours : toutes les étapes (ou celles d'un lieu), dans l'ordre maison → Clos normand → jardin d'eau.
    return etapes
        .filter((e) => !idLieu || e.lieu_id === idLieu)
        .sort((a, b) => a.lieu_id - b.lieu_id || a.ordre - b.ordre);
}

// ---------- Démarrage ----------

async function demarrer() {
    if (!conteneur) return;

    // Le visiteur a choisi le mode 2D sur la page parcours.
    if (window.location.hash === '#mode2d' || sessionStorage.getItem('modeVisite') === '2d') {
        window.location.replace('plan.html');
        return;
    }
    if (!webglDisponible()) {
        versMode2D('Votre navigateur ne peut pas afficher la 3D.');
        return;
    }

    // Récit : on le lance tout de suite, il ne bloque pas le reste.
    let arreterRecit = () => {};
    lireJSON('assets/3d/recit.json')
        .then((cartes) => { arreterRecit = lancerRecit(cartes); })
        .catch((e) => console.warn('Récit indisponible', e));

    let visite, donnees;
    try {
        [visite, donnees] = await Promise.all([
            creerScene(conteneur, {
                surProgression: afficherProgression,
                surClicPoint: (id) => allerAEtape(etapes.findIndex((e) => e.id === id))
            }),
            Promise.all([
                lireJSON('data/etapes.json'),
                lireJSON('data/parcours.json'),
                lireJSON('data/oeuvres.json'),
                lireJSON('assets/3d/positions_etapes.json'),
                lireJSON('assets/3d/saisons.json'),
                lireJSON('assets/3d/epoques.json')
            ])
        ]);
    } catch (erreur) {
        console.error(erreur);
        versMode2D('La scène 3D n\'a pas pu être chargée.');
        return;
    }
    afficherProgression(100);
    window.visite3d = visite; // pour tester depuis la console

    const [toutesEtapes, parcours, oeuvres, positions, saisons, epoques] = donnees;
    let epoqueChoisie = 'aujourdhui';

    // On ne garde que les étapes qui ont un point de vue dans la 3D.
    const etapes = etapesDuParcours(toutesEtapes, parcours).filter((e) => positions[e.id]);
    let courante = -1;

    // Repères numérotés dans la scène.
    visite.ajouterPoints(etapes.map((e, i) => ({
        id: e.id,
        numero: i + 1,
        position: positions[e.id].position
    })));

    // Liste des étapes (accessible au clavier et aux lecteurs d'écran).
    const mouleEtape = document.querySelector('#tpl-etape');
    if (listeEtapes && mouleEtape) {
        listeEtapes.replaceChildren(...etapes.map((e, i) => {
            const item = mouleEtape.content.cloneNode(true);
            const bouton = item.querySelector('button');
            bouton.textContent = `${i + 1}. ${e.name}`;
            bouton.addEventListener('click', () => allerAEtape(i));
            return item;
        }));
    }

    function mettreAJourBarre() {
        const etape = etapes[courante];
        remplir(document, {
            numero_etape: courante >= 0 ? courante + 1 : '–',
            nb_etapes: etapes.length,
            titre_etape: etape ? etape.name : 'vue d\'ensemble du domaine'
        });
        if (btnPrecedente) btnPrecedente.disabled = courante <= 0;
        if (btnSuivante) btnSuivante.disabled = courante >= etapes.length - 1;
        if (btnFiche) {
            btnFiche.hidden = !etape;
            const aOeuvre = etape && oeuvres.some((o) => o.etape_id === etape.id);
            btnFiche.textContent = aOeuvre ? 'Voir l\'œuvre' : 'Voir la fiche';
        }
        listeEtapes?.querySelectorAll('button').forEach((b, i) => {
            if (i === courante) b.setAttribute('aria-current', 'step');
            else b.removeAttribute('aria-current');
        });
    }

    async function allerAEtape(index) {
        if (index < 0 || index >= etapes.length) return;
        courante = index;
        const etape = etapes[index];
        const vue = positions[etape.id];

        mettreAJourBarre();
        afficherTexteEpoque();
        visite.surlignerPoint(etape.id);
        sessionStorage.setItem('etapeCourante', etape.id); // pour « Reprendre » et le bilan
        await visite.deplacerCamera(vue.position, vue.cible);

        // Arrivé : on prévient la fiche de l'œuvre (V7) et les autres scripts.
        document.dispatchEvent(new CustomEvent('visite:etape', {
            detail: {
                etape,
                numero: index + 1,
                oeuvres: oeuvres.filter((o) => o.etape_id === etape.id)
            }
        }));
    }

    function vueEnsemble() {
        courante = -1;
        mettreAJourBarre();
        afficherTexteEpoque();
        visite.surlignerPoint(null);
        visite.deplacerCamera(visite.vueEnsemble.position, visite.vueEnsemble.cible);
    }

    btnPrecedente?.addEventListener('click', () => allerAEtape(courante - 1));
    btnSuivante?.addEventListener('click', () => allerAEtape(courante + 1));
    btnEnsemble?.addEventListener('click', vueEnsemble);
    // Fiche de l'œuvre (V7, fiche.js de Mélanie) : ouverte sur demande pour l'étape en cours.
    btnFiche?.addEventListener('click', () => {
        if (courante >= 0 && window.ouvrirFiche) window.ouvrirFiche(etapes[courante].id);
    });

    // Flèches du clavier (sauf si on écrit dans un champ).
    document.addEventListener('keydown', (e) => {
        if (chargement && !chargement.hidden) return;
        if (document.body.classList.contains('fiche-ouverte')) return; // la fiche gère son clavier
        if (e.target.closest('input, textarea, select, [contenteditable]')) return;
        if (e.key === 'ArrowRight') allerAEtape(courante + 1);
        if (e.key === 'ArrowLeft') allerAEtape(courante - 1);
    });

    mettreAJourBarre();

    // ---------- Saisons (carte #92) ----------
    // Boutons créés depuis saisons.json ; la saison choisie est gardée pendant la visite.
    function choisirSaison(nom) {
        if (!saisons.ambiance?.[nom]) nom = 'ete';
        visite.appliquerSaison(saisons, nom);
        sessionStorage.setItem('saison', nom);
        groupeSaisons?.querySelectorAll('button').forEach((b) => {
            b.setAttribute('aria-pressed', String(b.dataset.saison === nom));
        });
        document.dispatchEvent(new CustomEvent('visite:saison', { detail: { saison: nom } }));
    }

    if (groupeSaisons) {
        groupeSaisons.replaceChildren(...saisons.ordre.map((nom) => {
            const bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.className = 'btn-saison';
            bouton.dataset.saison = nom;
            bouton.textContent = saisons.noms[nom];
            bouton.setAttribute('aria-pressed', 'false');
            bouton.addEventListener('click', () => choisirSaison(nom));
            return bouton;
        }));
    }
    choisirSaison(sessionStorage.getItem('saison') || 'ete');

    // ---------- Époques (carte #92) ----------
    // 1893 : le jardin d'eau vient d'être acheté (pas de pont japonais ni de nymphéas).
    // 1926 : le jardin à la mort de Monet. Aujourd'hui : le jardin restauré.
    // Texte lu par les lecteurs d'écran (aria-live) : l'époque, et ce qui change à l'étape en cours.
    function afficherTexteEpoque() {
        if (!texteEpoque) return;
        const etape = etapes[courante];
        const remarque = etape && epoques.etapes?.[epoqueChoisie]?.[etape.id];
        texteEpoque.textContent = remarque || epoques.textes[epoqueChoisie];
    }

    function choisirEpoque(nom) {
        if (!epoques.noms?.[nom]) nom = 'aujourdhui';
        epoqueChoisie = nom;
        visite.appliquerEpoque(epoques, nom);
        sessionStorage.setItem('epoque', nom);
        groupeEpoques?.querySelectorAll('button').forEach((b) => {
            b.setAttribute('aria-pressed', String(b.dataset.epoque === nom));
        });
        afficherTexteEpoque();
        document.dispatchEvent(new CustomEvent('visite:epoque', { detail: { epoque: nom } }));
    }

    if (groupeEpoques) {
        groupeEpoques.replaceChildren(...epoques.ordre.map((nom) => {
            const bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.className = 'btn-epoque';
            bouton.dataset.epoque = nom;
            bouton.textContent = epoques.noms[nom];
            bouton.setAttribute('aria-pressed', 'false');
            bouton.addEventListener('click', () => choisirEpoque(nom));
            return bouton;
        }));
    }
    choisirEpoque(sessionStorage.getItem('epoque') || 'aujourdhui');

    // Fin du chargement : le visiteur entre quand il a fini de lire.
    function entrer() {
        arreterRecit();
        if (chargement) chargement.hidden = true;
        // On reprend là où le visiteur s'était arrêté, sinon à la première étape.
        const reprise = etapes.findIndex((e) => e.id === Number(sessionStorage.getItem('etapeCourante')));
        allerAEtape(reprise >= 0 ? reprise : 0);
        btnSuivante?.focus();
    }

    if (boutonEntrer) {
        boutonEntrer.textContent = 'Entrer dans le jardin';
        boutonEntrer.hidden = false;
        boutonEntrer.addEventListener('click', entrer, { once: true });
        boutonEntrer.focus();
    } else {
        entrer();
    }
}

demarrer();
