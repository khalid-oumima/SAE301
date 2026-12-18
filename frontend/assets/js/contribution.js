// V8 · Formulaire de contribution : commentaire ou création · Antoine
// - choix du type, compteur de caractères, aperçu de l'image
// - vérifications avant l'envoi, messages d'erreur reliés aux champs
// - envoi sans recharger la page (FormData), puis liste des contributions validées

import { fetchAPI } from './api.js';

// ----- Réglages -----------------------------------------------------------------------------
const SOURCES = {
  etapes: 'data/etapes.json',
  lieux: 'data/lieux.json',
  contributions: 'data/contributions.json', // GET : liste (JSON d'exemple)
  envoi: '../backend/api/contributions.php', // POST : route de Khalid
};

// Sans serveur PHP (Live Server), la route ne répond pas en JSON : on simule alors la réponse.
const SIMULER_SI_PAS_D_API = true;

// Noms des champs envoyés à l'API : un seul endroit à modifier si Khalid choisit d'autres noms
const CHAMPS_API = {
  pseudo: 'pseudo',
  type: 'type',
  etape: 'etape_id',
  lieu: 'lieu_id',
  contenu: 'content',
  image: 'image',
  titre: 'title',
  legende: 'legende',
};

const MAX_CARACTERES = 500;
const MAX_OCTETS = 2 * 1024 * 1024;
const FORMATS = ['image/jpeg', 'image/png', 'image/webp'];
const STATUTS_VALIDES = ['validee', 'validée', 'approuvee', 'approuvée', 'valide'];

// ----- Éléments -----------------------------------------------------------------------------
const form = document.getElementById('form-contribution');
const resume = document.getElementById('form-erreurs');
const message = document.querySelector('.message-formulaire');
const selectEtape = form.elements.etape;
const zoneCommentaire = form.querySelector('.champ-commentaire');
const zoneCreation = form.querySelector('.champ-creation');
const champCommentaire = form.elements.commentaire;
const compteur = form.querySelector('[data-compteur]');
const champImage = form.elements.image;
const apercu = form.querySelector('.apercu');
const apercuImg = apercu.querySelector('img');
const apercuInfo = apercu.querySelector('[data-apercu-info]');
const boutonEnvoyer = form.querySelector('[type="submit"]');

const champ = (objet, ...noms) => noms.map((n) => objet[n]).find((v) => v !== undefined && v !== null);
const typeChoisi = () => form.elements.type.value;
const octetsEnTexte = (o) => (o < 1024 * 1024 ? `${Math.round(o / 1024)} Ko` : `${(o / 1024 / 1024).toFixed(1).replace('.', ',')} Mo`);

// ----- Messages d'erreur --------------------------------------------------------------------
function afficherErreur(input, texte) {
  const zone = document.getElementById(`${input.id}-erreur`);
  input.setAttribute('aria-invalid', 'true');
  if (zone) {
    zone.textContent = texte;
    zone.hidden = false;
  }
}

function effacerErreur(input) {
  const zone = document.getElementById(`${input.id}-erreur`);
  input.removeAttribute('aria-invalid');
  if (zone) {
    zone.textContent = '';
    zone.hidden = true;
  }
}

function effacerToutesLesErreurs() {
  form.querySelectorAll('[aria-invalid]').forEach(effacerErreur);
  resume.hidden = true;
  resume.textContent = '';
}

// ----- Vérifications ------------------------------------------------------------------------
function verifierImage(fichier) {
  if (!fichier) return 'Choisissez une image.';
  if (!FORMATS.includes(fichier.type)) return 'Format non accepté : choisissez une image JPG, PNG ou WebP.';
  if (fichier.size > MAX_OCTETS) return `Cette image pèse ${octetsEnTexte(fichier.size)} : la limite est de 2 Mo.`;
  return '';
}

function verifier() {
  const erreurs = [];
  const ajouter = (input, texte) => {
    afficherErreur(input, texte);
    erreurs.push({ input, texte });
  };

  const { pseudo, charte, titre, auteur } = form.elements;

  if (!selectEtape.value) ajouter(selectEtape, 'Choisissez l’étape à laquelle se rapporte votre contribution.');

  const pseudoPropre = pseudo.value.trim();
  if (pseudoPropre.length < 2) ajouter(pseudo, 'Indiquez un pseudo d’au moins 2 caractères.');
  else if (pseudoPropre.length > 30) ajouter(pseudo, 'Votre pseudo ne doit pas dépasser 30 caractères.');

  if (typeChoisi() === 'commentaire') {
    const texte = champCommentaire.value.trim();
    if (!texte) ajouter(champCommentaire, 'Écrivez votre commentaire.');
    else if (texte.length > MAX_CARACTERES) ajouter(champCommentaire, `Votre commentaire fait ${texte.length} caractères : 500 au maximum.`);
  } else {
    const erreurImage = verifierImage(champImage.files[0]);
    if (erreurImage) ajouter(champImage, erreurImage);
    if (!titre.value.trim()) ajouter(titre, 'Donnez un titre à votre création.');
    if (!auteur.checked) ajouter(auteur, 'Cochez cette case pour confirmer que vous êtes l’auteur de l’image.');
  }

  if (!charte.checked) ajouter(charte, 'Acceptez la charte de participation pour envoyer votre contribution.');

  return erreurs;
}

function afficherResume(erreurs) {
  resume.textContent = erreurs.length === 1
    ? 'Un champ est à corriger avant l’envoi.'
    : `${erreurs.length} champs sont à corriger avant l’envoi.`;
  resume.hidden = false;
  erreurs[0].input.focus();
}

// ----- Interactions -------------------------------------------------------------------------
function changerType() {
  const creation = typeChoisi() === 'creation';
  zoneCreation.hidden = !creation;
  zoneCommentaire.hidden = creation;
  champCommentaire.required = !creation;
  champImage.required = creation;
  form.elements.titre.required = creation;
  form.elements.auteur.required = creation;
  effacerToutesLesErreurs();
}

function mettreAJourCompteur() {
  const n = champCommentaire.value.length;
  compteur.textContent = n;
  compteur.parentElement.classList.toggle('compteur-limite', n >= MAX_CARACTERES - 20);
}

function montrerApercu() {
  const fichier = champImage.files[0];
  if (apercuImg.src.startsWith('blob:')) URL.revokeObjectURL(apercuImg.src);
  apercu.hidden = true;
  effacerErreur(champImage);
  if (!fichier) return;

  const erreur = verifierImage(fichier);
  if (erreur) {
    afficherErreur(champImage, erreur);
    return;
  }
  apercuImg.src = URL.createObjectURL(fichier);
  apercuInfo.textContent = `${fichier.name} · ${octetsEnTexte(fichier.size)}`;
  apercu.hidden = false;
}

// ----- Envoi --------------------------------------------------------------------------------
function construireDonnees() {
  const d = new FormData();
  const pseudo = form.elements.pseudo.value.trim();
  d.append(CHAMPS_API.pseudo, pseudo);
  // L'API accepte « commentaire » et « photo » (pour une création)
  d.append(CHAMPS_API.type, typeChoisi() === 'commentaire' ? 'commentaire' : 'photo');
  d.append(CHAMPS_API.etape, selectEtape.value);
  d.append(CHAMPS_API.lieu, selectEtape.selectedOptions[0]?.dataset.lieu || '');
  if (typeChoisi() === 'commentaire') {
    d.append(CHAMPS_API.titre, `Commentaire de ${pseudo}`);
    d.append(CHAMPS_API.contenu, champCommentaire.value.trim());
  } else {
    const titre = form.elements.titre.value.trim();
    const legende = form.elements.legende.value.trim();
    d.append(CHAMPS_API.image, champImage.files[0]);
    d.append(CHAMPS_API.titre, titre);
    d.append(CHAMPS_API.legende, legende);
    d.append(CHAMPS_API.contenu, legende || titre);
  }
  return d;
}

async function envoyer(donnees) {
  const reponse = await fetch(SOURCES.envoi, { method: 'POST', body: donnees });
  const estJSON = (reponse.headers.get('content-type') || '').includes('json');

  if (!estJSON && SIMULER_SI_PAS_D_API) {
    // Pas de PHP sur ce serveur : réponse simulée pour pouvoir tester le formulaire
    await new Promise((r) => setTimeout(r, 600));
    return { succes: true, statut: 'en_attente' };
  }

  const resultat = await reponse.json();
  if (!reponse.ok) return { succes: false, message: resultat.error };
  return resultat;
}

function afficherMessage(texte, type) {
  message.className = `message-formulaire message-${type}`;
  message.innerHTML = texte;
  message.hidden = false;
  message.focus();
}

async function soumettre(e) {
  e.preventDefault();
  effacerToutesLesErreurs();
  message.hidden = true;

  const erreurs = verifier();
  if (erreurs.length) {
    afficherResume(erreurs);
    return;
  }

  boutonEnvoyer.disabled = true;
  boutonEnvoyer.textContent = 'Envoi…';
  try {
    const reponse = await envoyer(construireDonnees());
    if (reponse && reponse.succes === false) throw new Error(reponse.message || 'Refus du serveur');
    resetApresEnvoi = true;
    form.reset();
    changerType();
    mettreAJourCompteur();
    montrerApercu();
    afficherMessage('<strong>Merci, votre contribution sera visible après validation.</strong> Vous pouvez en proposer une autre ou <a href="visite.html">reprendre la visite</a>.', 'succes');
  } catch (erreur) {
    console.error(erreur);
    afficherMessage('Votre contribution n’a pas pu être envoyée. Vérifiez votre connexion et réessayez.', 'erreur');
  } finally {
    boutonEnvoyer.disabled = false;
    boutonEnvoyer.innerHTML = 'Envoyer <span aria-hidden="true">→</span>';
  }
}

// ----- Données : étapes et contributions validées -------------------------------------------
function remplirEtapes(etapes, lieux) {
  const nomLieu = (id) => champ(lieux.find((l) => champ(l, 'id', 'id_lieu') === id) || {}, 'nom', 'name') || 'Autres étapes';
  const groupes = new Map();
  etapes
    .slice()
    .sort((a, b) => champ(a, 'ordre', 'id') - champ(b, 'ordre', 'id'))
    .forEach((etape) => {
      const lieu = champ(etape, 'id_lieu', 'lieu_id');
      if (!groupes.has(lieu)) groupes.set(lieu, []);
      groupes.get(lieu).push(etape);
    });

  groupes.forEach((liste, lieu) => {
    const groupe = document.createElement('optgroup');
    groupe.label = nomLieu(lieu);
    liste.forEach((etape) => {
      const option = new Option(champ(etape, 'titre', 'name', 'nom'), champ(etape, 'id', 'id_etape'));
      option.dataset.lieu = lieu;
      groupe.append(option);
    });
    selectEtape.append(groupe);
  });

  // Étape transmise par la fiche de l'œuvre : contributions.html?etape=7
  const etapeDemandee = new URLSearchParams(location.search).get('etape');
  if (etapeDemandee) selectEtape.value = etapeDemandee;
}

function afficherContributions(contributions, etapes) {
  const liste = document.querySelector('[data-liste="contributions"]');
  const nomEtape = (id) => champ(etapes.find((e) => champ(e, 'id', 'id_etape') === id) || {}, 'titre', 'name', 'nom') || '';

  const validees = contributions
    .filter((c) => STATUTS_VALIDES.includes(String(champ(c, 'statut', 'status')).toLowerCase()))
    .sort((a, b) => String(champ(b, 'date_creation', 'created_at')).localeCompare(String(champ(a, 'date_creation', 'created_at'))));

  if (!validees.length) {
    liste.innerHTML = '<p class="regards-vide">Aucune contribution n’est encore publiée.</p>';
    return;
  }

  liste.replaceChildren(...validees.map((c) => {
    const estImage = ['creation', 'image', 'photo'].includes(champ(c, 'type'));
    const carte = document.getElementById(estImage ? 'tpl-creation' : 'tpl-contribution').content.firstElementChild.cloneNode(true);
    if (estImage) {
      const img = carte.querySelector('[data-champ="image"]');
      img.src = champ(c, 'image_path', 'image', 'contenu', 'content');
      img.alt = champ(c, 'legende', 'titre', 'title') || 'Création d’un visiteur';
      carte.querySelector('[data-champ="titre"]').textContent = champ(c, 'titre', 'title') || '';
    } else {
      carte.querySelector('[data-champ="contenu"]').textContent = `« ${champ(c, 'contenu', 'content')} »`;
    }
    carte.querySelector('[data-champ="pseudo"]').textContent = champ(c, 'pseudo') || 'Visiteur';
    carte.querySelector('[data-champ="etape"]').textContent = nomEtape(champ(c, 'id_etape', 'etape_id'));
    return carte;
  }));
}

async function chargerDonnees() {
  const [etapes, lieux, contributions] = await Promise.allSettled([
    fetchAPI(SOURCES.etapes),
    fetchAPI(SOURCES.lieux),
    fetchAPI(SOURCES.contributions),
  ]);
  const listeEtapes = etapes.status === 'fulfilled' ? etapes.value : [];

  if (listeEtapes.length) remplirEtapes(listeEtapes, lieux.status === 'fulfilled' ? lieux.value : []);
  else afficherErreur(selectEtape, 'La liste des étapes n’a pas pu être chargée. Rechargez la page.');

  if (contributions.status === 'fulfilled') afficherContributions(contributions.value, listeEtapes);
  else document.querySelector('[data-liste="contributions"]').innerHTML = '<p class="regards-vide">Les contributions n’ont pas pu être chargées.</p>';
}

// ----- Démarrage ----------------------------------------------------------------------------
form.addEventListener('change', (e) => {
  if (e.target.name === 'type') changerType();
  else if (e.target === champImage) montrerApercu();
  else if (e.target.getAttribute('aria-invalid')) effacerErreur(e.target);
});
form.addEventListener('input', (e) => {
  if (e.target === champCommentaire) mettreAJourCompteur();
  if (e.target.getAttribute('aria-invalid') && e.target !== champImage) effacerErreur(e.target);
});
let resetApresEnvoi = false;
form.addEventListener('reset', () => setTimeout(() => {
  changerType();
  mettreAJourCompteur();
  montrerApercu();
  // Le bouton « Effacer » masque le message ; un reset après envoi le laisse affiché
  if (!resetApresEnvoi) message.hidden = true;
  resetApresEnvoi = false;
}));
form.addEventListener('submit', soumettre);

changerType();
mettreAJourCompteur();
chargerDonnees();
