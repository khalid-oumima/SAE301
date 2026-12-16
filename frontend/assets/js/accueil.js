// Accueil (V1 + M1) · Antoine
// Remplit les sections « Trois lieux à explorer » et « Regards des visiteurs »
// avec les gabarits #tpl-lieu et #tpl-contribution d'index.html.

import { fetchAPI } from './api.js';

// Sources des données : les JSON d'exemple de Khalid pour l'instant.
// Au point de jeudi, remplacer par les routes de l'API (api/lieux.php, etc.).
const SOURCES = {
  lieux: 'data/lieux.json',
  etapes: 'data/etapes.json',
  contributions: 'data/contributions.json',
};

// Images des cartes, en attendant que la base fournisse un chemin valide
const IMAGES_LIEUX = {
  1: { src: 'assets/img/lieux/maison.webp', alt: 'La maison de l’artiste vue du jardin aux roses, peinte par Claude Monet' },
  2: { src: 'assets/img/lieux/clos-normand.webp', alt: 'Le jardin de l’artiste à Giverny, peint par Claude Monet en 1900' },
  3: { src: 'assets/img/lieux/jardin-eau.webp', alt: 'Les nymphéas de l’étang, peints par Claude Monet' },
};

// Statuts considérés comme « validés » (le nom exact reste à fixer avec Khalid)
const STATUTS_VALIDES = ['validee', 'validée', 'approuvee', 'approuvée', 'valide'];

// Les JSON d'exemple utilisent des noms anglais (name, content…) et la BDD des noms
// français (nom, contenu…) : on accepte les deux tant que ce n'est pas tranché.
const champ = (objet, ...noms) => noms.map((n) => objet[n]).find((v) => v !== undefined && v !== null);

function remplirLieux(lieux) {
  const liste = document.querySelector('[data-liste="lieux"]');
  const gabarit = document.getElementById('tpl-lieu');
  if (!liste || !gabarit) return;

  liste.replaceChildren(...lieux.map((lieu, i) => {
    const carte = gabarit.content.firstElementChild.cloneNode(true);
    const id = champ(lieu, 'id', 'id_lieu');
    const image = IMAGES_LIEUX[id];
    const nbEtapes = (champ(lieu, 'etapes_ids') || []).length;

    const img = carte.querySelector('[data-champ="image"]');
    img.src = image ? image.src : champ(lieu, 'image', 'image_url');
    img.alt = image ? image.alt : '';
    img.width = 388;
    img.height = 300;
    img.loading = 'lazy';
    img.decoding = 'async';

    carte.querySelector('[data-champ="nom"]').textContent = champ(lieu, 'nom', 'name');
    carte.querySelector('[data-champ="description"]').textContent = champ(lieu, 'description');

    const lien = carte.querySelector('[data-champ="lien"]');
    lien.href = `visite.html?lieu=${id}`;
    lien.setAttribute('aria-label', `Visiter ce lieu : ${champ(lieu, 'nom', 'name')}`);

    // Étiquette « 01 · 3 étapes » au-dessus du titre
    const etiquette = document.createElement('p');
    etiquette.className = 'label label-meta carte-lieu-etiquette';
    etiquette.textContent = `${String(i + 1).padStart(2, '0')}${nbEtapes ? ` · ${nbEtapes} étapes` : ''}`;
    carte.querySelector('[data-champ="nom"]').before(etiquette);

    return carte;
  }));
}

function remplirContributions(contributions, etapes) {
  const liste = document.querySelector('#regards [data-liste="contributions"]');
  const gabarit = document.getElementById('tpl-contribution');
  if (!liste || !gabarit) return;

  const nomEtape = (id) => {
    const etape = etapes.find((e) => champ(e, 'id', 'id_etape') === id);
    return etape ? champ(etape, 'titre', 'name', 'nom') : '';
  };

  const validees = contributions
    .filter((c) => STATUTS_VALIDES.includes(String(champ(c, 'statut', 'status')).toLowerCase()))
    .filter((c) => champ(c, 'type') !== 'creation' && champ(c, 'type') !== 'image')
    .sort((a, b) => String(champ(b, 'date_creation', 'created_at')).localeCompare(String(champ(a, 'date_creation', 'created_at'))))
    .slice(0, 3);

  if (!validees.length) {
    liste.innerHTML = '<p class="regards-vide">Aucune contribution n’est encore publiée. <a href="contributions.html">Partagez la première</a>.</p>';
    return;
  }

  liste.replaceChildren(...validees.map((c) => {
    const carte = gabarit.content.firstElementChild.cloneNode(true);
    carte.querySelector('[data-champ="contenu"]').textContent = `« ${champ(c, 'contenu', 'content')} »`;
    carte.querySelector('[data-champ="pseudo"]').textContent = champ(c, 'pseudo') || 'Visiteur';
    carte.querySelector('[data-champ="etape"]').textContent = nomEtape(champ(c, 'id_etape', 'etape_id'));
    return carte;
  }));
}

function afficherErreur(selecteur, message) {
  const zone = document.querySelector(selecteur);
  if (zone) zone.innerHTML = `<p class="regards-vide">${message}</p>`;
}

async function init() {
  // Les lieux et les contributions se chargent en parallèle : une erreur sur l'un n'empêche pas l'autre
  const [lieux, etapes, contributions] = await Promise.allSettled([
    fetchAPI(SOURCES.lieux),
    fetchAPI(SOURCES.etapes),
    fetchAPI(SOURCES.contributions),
  ]);

  if (lieux.status === 'fulfilled') remplirLieux(lieux.value);
  else afficherErreur('[data-liste="lieux"]', 'Les lieux n’ont pas pu être chargés. Vous pouvez <a href="plan.html">ouvrir le plan du domaine</a>.');

  if (contributions.status === 'fulfilled') {
    remplirContributions(contributions.value, etapes.status === 'fulfilled' ? etapes.value : []);
  } else {
    afficherErreur('#regards [data-liste="contributions"]', 'Les contributions n’ont pas pu être chargées.');
  }
}

init();
