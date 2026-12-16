// Fiche de l'œuvre (V7 + M4) : ouverture, onglets, remplissage, clavier
import { fetchAPI } from './api.js';

const fiche = document.getElementById('fiche-oeuvre');
const voile = document.querySelector('.fiche-voile');
const onglets = fiche ? [...fiche.querySelectorAll('[role="tab"]')] : [];
let elementAvantOuverture = null;
let donnees = null;

// Données : JSON d'exemple de Khalid (on branchera l'API plus tard)
async function chargerDonnees() {
    if (!donnees) {
        const [etapes, oeuvres, lieux, contributions] = await Promise.all([
            fetchAPI('data/etapes.json'),
            fetchAPI('data/oeuvres.json'),
            fetchAPI('data/lieux.json'),
            fetchAPI('data/contributions.json'),
        ]);
        donnees = { etapes, oeuvres, lieux, contributions };
    }
    return donnees;
}

// Remplit les [data-champ] d'un bloc avec les valeurs d'un objet
function remplir(bloc, objet) {
    bloc.querySelectorAll('[data-champ]').forEach((el) => {
        const valeur = objet[el.dataset.champ];
        if (valeur === undefined || valeur === null) return;
        if (el.tagName === 'IMG') el.src = valeur;
        else el.textContent = valeur;
    });
}

// Niveau du visiteur (enregistré par le quiz de Youness)
function niveauExpert() {
    try {
        return localStorage.getItem('niveau') === 'expert';
    } catch {
        return false;
    }
}

// Étapes déjà vues (servent au plan 2D, au bilan et à la reprise de visite)
export function etapesVues() {
    try {
        return JSON.parse(localStorage.getItem('etapesVues')) || [];
    } catch {
        return [];
    }
}

function marquerEtapeVue(id) {
    const vues = etapesVues();
    if (!vues.includes(id)) {
        vues.push(id);
        try {
            localStorage.setItem('etapesVues', JSON.stringify(vues));
        } catch {
            // stockage indisponible : on continue sans retenir
        }
    }
    document.dispatchEvent(new CustomEvent('etape-vue', { detail: id }));
}

// Onglets
function choisirOnglet(onglet) {
    onglets.forEach((o) => {
        const actif = o === onglet;
        o.setAttribute('aria-selected', actif);
        o.tabIndex = actif ? 0 : -1;
        document.getElementById(o.getAttribute('aria-controls')).hidden = !actif;
    });
}

onglets.forEach((onglet) => {
    onglet.addEventListener('click', () => choisirOnglet(onglet));
    onglet.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
        const visibles = onglets.filter((o) => !o.hidden);
        const i = visibles.indexOf(onglet) + (e.key === 'ArrowRight' ? 1 : -1);
        const suivant = visibles[(i + visibles.length) % visibles.length];
        choisirOnglet(suivant);
        suivant.focus();
    });
});

// Ouvrir la fiche d'une étape (appelée par la 3D de Joris et par le plan 2D)
export async function ouvrirFiche(idEtape) {
    if (!fiche) return;
    const { etapes, oeuvres, lieux, contributions } = await chargerDonnees();
    const id = Number(idEtape);
    const etape = etapes.find((e) => e.id === id);
    if (!etape) return;

    const oeuvre = oeuvres.find((o) => o.etape_id === id);
    const lieu = lieux.find((l) => l.id === etape.lieu_id);

    // Onglet « L'œuvre »
    fiche.querySelector('[data-champ="etape"]').textContent = etape.name;
    const figure = fiche.querySelector('#panneau-oeuvre figure');
    const description = fiche.querySelector('[data-champ="description"]');

    if (oeuvre) {
        remplir(fiche, oeuvre);
        figure.querySelector('img').alt = `${oeuvre.title}, ${oeuvre.artist}`;
        description.textContent = niveauExpert() ? oeuvre.description_expert : oeuvre.description_debutant;
        figure.hidden = false;
    } else {
        fiche.querySelector('[data-champ="title"]').textContent = etape.name;
        description.textContent = etape.description;
        figure.hidden = true;
    }

    // Onglet « Le lieu ⇄ le tableau » (photo du lieu en attendant la capture 3D de Joris)
    const ongletComparer = document.getElementById('onglet-comparer');
    ongletComparer.hidden = !oeuvre;
    if (oeuvre) {
        const imgLieu = fiche.querySelector('.comparateur-lieu');
        const imgTableau = fiche.querySelector('.comparateur-tableau');
        imgLieu.src = lieu ? lieu.image_url : '';
        imgLieu.alt = `Le lieu aujourd'hui : ${etape.name}`;
        imgTableau.src = oeuvre.image_url;
        imgTableau.alt = `Le tableau : ${oeuvre.title}`;
    }

    // Onglet « Regards » : contributions validées de l'étape
    const liste = fiche.querySelector('[data-liste="regards"]');
    const modele = document.getElementById('tpl-regard');
    const valides = contributions.filter((c) => c.etape_id === id && c.status === 'approuvee');
    liste.replaceChildren();
    valides.forEach((contribution) => {
        const copie = modele.content.cloneNode(true);
        remplir(copie, contribution);
        liste.append(copie);
    });
    fiche.querySelector('.regards-vide').hidden = valides.length > 0;
    fiche.querySelector('.fiche-contribuer').href = `contributions.html?etape=${id}`;

    marquerEtapeVue(id);

    // Affichage
    elementAvantOuverture = document.activeElement;
    choisirOnglet(onglets[0]);
    fiche.hidden = false;
    voile.hidden = false;
    document.body.classList.add('fiche-ouverte');
    fiche.querySelector('.fiche-fermer').focus();
}

export function fermerFiche() {
    fiche.hidden = true;
    voile.hidden = true;
    document.body.classList.remove('fiche-ouverte');
    if (elementAvantOuverture) elementAvantOuverture.focus();
}

if (fiche) {
    fiche.querySelector('.fiche-fermer').addEventListener('click', fermerFiche);
    voile.addEventListener('click', fermerFiche);

    // Échap pour fermer + focus piégé dans le panneau
    fiche.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            fermerFiche();
            return;
        }
        if (e.key !== 'Tab') return;
        const focusables = [...fiche.querySelectorAll('button, a[href], input')]
            .filter((el) => el.tabIndex >= 0 && el.offsetParent !== null);
        const premier = focusables[0];
        const dernier = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === premier) {
            e.preventDefault();
            dernier.focus();
        } else if (!e.shiftKey && document.activeElement === dernier) {
            e.preventDefault();
            premier.focus();
        }
    });
}

// Accessible depuis les autres scripts (3D de Joris) et la console
window.ouvrirFiche = ouvrirFiche;