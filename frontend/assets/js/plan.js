// Plan cliquable du domaine (V4) et visite en mode 2D (V12 + M3)
import { fetchAPI } from './api.js';
import { ouvrirFiche, etapesVues } from './fiche.js';

const zones = [...document.querySelectorAll('.zone-lieu')];
const apercu = document.querySelector('.apercu-lieu');
const sectionEtapes = document.getElementById('etapes');
const titreEtapes = document.getElementById('titre-etapes');
const listeEtapes = document.querySelector('[data-liste="etapes"]');
const modeleEtape = document.getElementById('tpl-etape-2d');
const lien3d = document.querySelector('.lien-3d');

let lieux = [];
let etapes = [];

// Étapes d'un lieu, dans l'ordre de la visite
function etapesDuLieu(idLieu) {
    return etapes
        .filter((e) => e.lieu_id === idLieu)
        .sort((a, b) => a.ordre - b.ordre);
}

// Un lieu est « visité » si au moins une de ses étapes a été vue
function lieuVisite(idLieu) {
    const vues = etapesVues();
    return etapesDuLieu(idLieu).some((e) => vues.includes(e.id));
}

// Nom lisible de chaque zone (ex. « La maison, 3 étapes, déjà visité ») + coche
function mettreAJourZones() {
    zones.forEach((zone) => {
        const id = Number(zone.dataset.lieu);
        const lieu = lieux.find((l) => l.id === id);
        if (!lieu) return;
        const visite = lieuVisite(id);
        const nb = etapesDuLieu(id).length;
        zone.setAttribute('aria-label', `${lieu.name}, ${nb} étapes${visite ? ', déjà visité' : ''}`);
        zone.classList.toggle('est-visite', visite);
    });
}

// Aperçu au survol ou au focus clavier
function afficherApercu(idLieu) {
    const lieu = lieux.find((l) => l.id === idLieu);
    if (!lieu) return;
    apercu.querySelector('[data-champ="name"]').textContent = lieu.name;
    apercu.querySelector('[data-champ="description"]').textContent = lieu.description;
    apercu.querySelector('[data-champ="nb_etapes"]').textContent = etapesDuLieu(idLieu).length;
    apercu.hidden = false;
}

// Liste des étapes du lieu choisi (V12)
function afficherEtapes(idLieu) {
    const vues = etapesVues();
    listeEtapes.replaceChildren();
    etapesDuLieu(idLieu).forEach((etape) => {
        const copie = modeleEtape.content.cloneNode(true);
        copie.querySelector('button').dataset.etape = etape.id;
        copie.querySelector('[data-champ="name"]').textContent = etape.name;
        copie.querySelector('.etape-vue').hidden = !vues.includes(etape.id);
        listeEtapes.append(copie);
    });
}

// Choix d'un lieu sur le plan
function choisirLieu(idLieu, deplacerFocus = true) {
    const lieu = lieux.find((l) => l.id === idLieu);
    if (!lieu) return;
    zones.forEach((z) => z.classList.toggle('est-choisi', Number(z.dataset.lieu) === idLieu));
    titreEtapes.textContent = `Les étapes : ${lieu.name}`;
    lien3d.href = `visite.html?lieu=${idLieu}`;
    afficherEtapes(idLieu);
    sectionEtapes.hidden = false;
    if (deplacerFocus) titreEtapes.focus();
}

// Événements sur les zones du plan
zones.forEach((zone) => {
    const id = Number(zone.dataset.lieu);
    zone.addEventListener('mouseenter', () => afficherApercu(id));
    zone.addEventListener('focus', () => afficherApercu(id));
    zone.addEventListener('click', (e) => {
        e.preventDefault();
        choisirLieu(id);
    });
});

// Clic sur une étape : ouverture de la fiche (carte V7)
listeEtapes.addEventListener('click', (e) => {
    const bouton = e.target.closest('button[data-etape]');
    if (bouton) ouvrirFiche(bouton.dataset.etape);
});

// Quand une fiche est ouverte : on coche l'étape et on met à jour le plan
document.addEventListener('etape-vue', (e) => {
    const coche = listeEtapes.querySelector(`button[data-etape="${e.detail}"] .etape-vue`);
    if (coche) coche.hidden = false;
    mettreAJourZones();
});

// Parcours choisi sur la page parcours (Youness) : ses étapes, dans l'ordre du parcours
function parcoursChoisi() {
    try {
        return JSON.parse(sessionStorage.getItem('parcours'));
    } catch {
        return null;
    }
}

function afficherParcours(parcours) {
    const ids = parcours.etape_ids || [];
    const vues = etapesVues();
    titreEtapes.textContent = `Votre parcours : ${parcours.nom || parcours.name}`;
    listeEtapes.replaceChildren();
    ids.map((id) => etapes.find((e) => e.id === Number(id))).filter(Boolean).forEach((etape) => {
        const copie = modeleEtape.content.cloneNode(true);
        copie.querySelector('button').dataset.etape = etape.id;
        copie.querySelector('[data-champ="name"]').textContent = etape.name;
        copie.querySelector('.etape-vue').hidden = !vues.includes(etape.id);
        listeEtapes.append(copie);
    });
    lien3d.href = `visite.html?parcours=${parcours.id}`;
    sectionEtapes.hidden = false;
}

// Démarrage : chargement des données (JSON d'exemple, puis API)
async function init() {
    [lieux, etapes] = await Promise.all([
        fetchAPI('data/lieux.json'),
        fetchAPI('data/etapes.json'),
    ]);
    mettreAJourZones();

    // plan.html?lieu=2 ouvre directement les étapes du Clos normand ;
    // sinon, on affiche les étapes du parcours choisi, s'il y en a un
    const lieuDansUrl = Number(new URLSearchParams(location.search).get('lieu'));
    const parcours = parcoursChoisi();
    if (lieuDansUrl) choisirLieu(lieuDansUrl, false);
    else if (parcours) afficherParcours(parcours);
}

init();
