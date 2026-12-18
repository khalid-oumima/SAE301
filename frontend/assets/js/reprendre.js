// V11 : reprendre une visite avec son code de sauvegarde (pas de compte visiteur).
// GET api/visites.php?code=... renvoie parcours, niveau, saison, étapes vues et étape courante.
// On remet ces choix dans le navigateur, puis la visite repart à la bonne étape.
import { fetchAPI } from './api.js';

const NIVEAUX = { debutant: 'débutant', intermediaire: 'intermédiaire', expert: 'expert' };
const SAISONS = { printemps: 'printemps', ete: 'été', automne: 'automne', hiver: 'hiver' };

const formulaire = document.getElementById('form-reprendre');
const champCode = document.getElementById('code');
const erreur = document.querySelector('.message-erreur');
const retrouvee = document.getElementById('visite-retrouvee');

function afficherErreur(message) {
    erreur.textContent = message;
    erreur.hidden = false;
    retrouvee.hidden = true;
}

async function chercherVisite(code) {
    const reponse = await fetch(`../backend/api/visites.php?code=${encodeURIComponent(code)}`);
    if (reponse.status === 404) return null;
    if (!reponse.ok) throw new Error(`HTTP ${reponse.status}`);
    return reponse.json();
}

function memoriser(visite, parcours, etapeCourante) {
    try {
        if (parcours) {
            sessionStorage.setItem('parcours', JSON.stringify({
                ...parcours,
                id: Number(parcours.id),
                nom: parcours.name,
                niveau: parcours.difficulty === 'facile' ? 'debutant' : parcours.difficulty,
                duree: Number(parcours.estimated_duration),
                etapes: parcours.etape_ids.length
            }));
            sessionStorage.setItem('idParcours', String(parcours.id));
        }
        if (visite.niveau) {
            sessionStorage.setItem('niveau', visite.niveau);
            localStorage.setItem('niveau', visite.niveau);
        }
        if (visite.saison) sessionStorage.setItem('saison', visite.saison);
        if (etapeCourante) sessionStorage.setItem('etapeCourante', String(etapeCourante));
        localStorage.setItem('etapesVues', JSON.stringify(visite.etapes_ids));
        // Le bilan réaffichera ce même code au lieu d'en créer un nouveau.
        sessionStorage.setItem('bilanVisite', JSON.stringify({
            signature: visite.etapes_ids.join(','),
            code: visite.code_sauvegarde
        }));
    } catch {
        // stockage indisponible : la visite redémarrera sans reprise
    }
}

formulaire.addEventListener('submit', async (e) => {
    e.preventDefault();
    erreur.hidden = true;
    const code = champCode.value.trim();
    if (!code) return afficherErreur('Saisissez votre code de sauvegarde.');

    let visite;
    try {
        visite = await chercherVisite(code);
    } catch {
        return afficherErreur('Impossible de vérifier le code pour le moment (serveur indisponible). Réessayez dans un instant.');
    }
    if (!visite) {
        return afficherErreur('Ce code est inconnu. Vérifiez-le ou commencez une nouvelle visite.');
    }

    const [parcoursListe, etapes] = await Promise.all([
        fetchAPI('data/parcours.json').catch(() => []),
        fetchAPI('data/etapes.json').catch(() => [])
    ]);
    const parcours = parcoursListe.find((p) => Number(p.id) === visite.parcours_id) || null;
    const total = parcours ? parcours.etape_ids.length : visite.etapes_ids.length;
    const etapeCourante = visite.etape_courante_id || visite.etapes_ids[visite.etapes_ids.length - 1];
    const nomEtape = etapes.find((et) => Number(et.id) === etapeCourante)?.name;

    memoriser(visite, parcours, etapeCourante);

    const infos = [parcours?.name, NIVEAUX[visite.niveau], SAISONS[visite.saison]].filter(Boolean).join(' · ');
    retrouvee.querySelector('[data-champ="resume"]').textContent = infos;
    retrouvee.querySelector('[data-champ="avancement"]').textContent =
        `${visite.etapes_ids.length} étape${visite.etapes_ids.length > 1 ? 's' : ''} vue${visite.etapes_ids.length > 1 ? 's' : ''} sur ${total}` +
        (nomEtape ? ` · reprise à « ${nomEtape} »` : '');
    retrouvee.querySelector('a').href = parcours ? `visite.html?parcours=${parcours.id}` : 'visite.html';
    retrouvee.hidden = false;
    retrouvee.focus();
});
