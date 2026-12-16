// V10 · Frise chronologique de la page « Claude Monet » · Antoine
// Une date = un vrai <button>. Une seule date ouverte à la fois : sa toile s'affiche
// dans le panneau sous la frise. Flèches gauche/droite, Début et Fin pour passer d'une date à l'autre.

import { fetchAPI } from './api.js';

const SOURCE = 'data/frise.json';
const DATE_OUVERTE_AU_DEPART = '1883'; // comme sur le wireframe V10

const liste = document.querySelector('[data-frise]');
const panneau = document.getElementById('frise-panneau');
const titre = panneau.querySelector('h3');
const texte = panneau.querySelector('.frise-texte p');
const toile = panneau.querySelector('.frise-toile');
const image = toile.querySelector('img');
const credit = toile.querySelector('figcaption');
const lien3D = panneau.querySelector('.frise-texte a');

let dates = [];
let boutons = [];
let indexOuvert = 0;

// Sur mobile, le panneau se place juste sous la date ouverte ; sur ordinateur, sous la frise
const mobile = window.matchMedia('(max-width: 600px)');
function placerPanneau() {
  if (mobile.matches && boutons[indexOuvert]) boutons[indexOuvert].parentElement.append(panneau);
  else liste.after(panneau);
}
mobile.addEventListener('change', placerPanneau);

function ouvrir(index, { focus = false } = {}) {
  const date = dates[index];
  indexOuvert = index;

  boutons.forEach((b, i) => b.setAttribute('aria-expanded', String(i === index)));

  titre.textContent = `${date.annee} · ${date.titre}`;
  texte.textContent = date.texte;

  if (date.image) {
    image.src = date.image;
    image.alt = date.alt || '';
    credit.textContent = date.credit || '';
    toile.hidden = false;
  } else {
    toile.hidden = true;
  }

  // « Voir ce lieu en 3D » seulement si la date est liée à une étape de la visite
  if (date.etape) {
    lien3D.href = `visite.html?etape=${date.etape}`;
    lien3D.hidden = false;
  } else {
    lien3D.hidden = true;
  }

  panneau.hidden = false;
  placerPanneau();
  if (focus) boutons[index].focus();
}

function naviguerAuClavier(e) {
  const actuel = boutons.indexOf(e.target);
  if (actuel === -1) return;
  const cibles = { ArrowRight: actuel + 1, ArrowDown: actuel + 1, ArrowLeft: actuel - 1, ArrowUp: actuel - 1, Home: 0, End: boutons.length - 1 };
  if (!(e.key in cibles)) return;
  e.preventDefault();
  const suivant = (cibles[e.key] + boutons.length) % boutons.length;
  ouvrir(suivant, { focus: true });
}

function construire() {
  liste.replaceChildren(...dates.map((date, i) => {
    const li = document.createElement('li');
    const bouton = document.createElement('button');
    bouton.type = 'button';
    bouton.className = 'frise-date';
    bouton.setAttribute('aria-expanded', 'false');
    bouton.setAttribute('aria-controls', 'frise-panneau');
    bouton.innerHTML = '<span class="frise-annee"></span><span class="frise-titre"></span>';
    bouton.querySelector('.frise-annee').textContent = date.annee;
    bouton.querySelector('.frise-titre').textContent = date.titre;
    bouton.addEventListener('click', () => ouvrir(i));
    li.append(bouton);
    return li;
  }));
  boutons = [...liste.querySelectorAll('button')];
  liste.addEventListener('keydown', naviguerAuClavier);

  const depart = Math.max(0, dates.findIndex((d) => d.annee === DATE_OUVERTE_AU_DEPART));
  ouvrir(depart);
}

async function init() {
  try {
    dates = await fetchAPI(SOURCE);
    construire();
  } catch (erreur) {
    console.error(erreur);
    liste.innerHTML = '<li class="frise-erreur">La frise n’a pas pu être chargée. Rechargez la page.</li>';
  }
}

init();
