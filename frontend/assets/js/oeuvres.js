// Liste des œuvres (oeuvres.html) et crédits des tableaux (credits.html) · Mélanie
// Un seul script pour les deux pages : il remplit chaque [data-liste="oeuvres"]
// avec le <template> de la page (tpl-oeuvre ou tpl-credit).

import { fetchAPI } from './api.js';

const liste = document.querySelector('[data-liste="oeuvres"]');
const modele = document.getElementById('tpl-oeuvre') || document.getElementById('tpl-credit');

const CREDIT_PAR_DEFAUT = 'Domaine public, via Wikimedia Commons';

function niveauExpert() {
    try {
        return localStorage.getItem('niveau') === 'expert';
    } catch {
        return false;
    }
}

function remplir(bloc, oeuvre) {
    const valeurs = {
        ...oeuvre,
        description: niveauExpert() ? oeuvre.description_expert : oeuvre.description_debutant,
        credit: oeuvre.credit || CREDIT_PAR_DEFAUT,
    };
    bloc.querySelectorAll('[data-champ]').forEach((el) => {
        const champ = el.dataset.champ;
        if (champ === 'lien') {
            el.href = `plan.html?lieu=${oeuvre.lieu_id}`;
        } else if (el.tagName === 'IMG') {
            el.src = valeurs[champ] || '';
            el.alt = `${oeuvre.title}, ${oeuvre.artist}`;
        } else {
            el.textContent = valeurs[champ] ?? '';
        }
    });
}

async function afficherOeuvres() {
    if (!liste || !modele) return;
    try {
        const oeuvres = await fetchAPI('data/oeuvres.json');
        liste.replaceChildren(...oeuvres
            .sort((a, b) => a.year_created - b.year_created)
            .map((oeuvre) => {
                const copie = modele.content.cloneNode(true);
                remplir(copie, oeuvre);
                return copie;
            }));
    } catch (erreur) {
        console.error(erreur);
        liste.textContent = 'Les œuvres ne peuvent pas être chargées pour le moment.';
    }
}

afficherOeuvres();
