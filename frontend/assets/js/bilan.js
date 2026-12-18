// V9 : bilan de la visite + enregistrement anonyme (POST api/visites.php) + code de sauvegarde.
// Lit ce que les autres pages ont gardé : parcours et niveau (sessionStorage),
// étapes vues (localStorage, écrit par fiche.js), saison (sessionStorage, écrit par visite.js).
import { fetchAPI } from './api.js';

const NIVEAUX = { debutant: 'Débutant', intermediaire: 'Intermédiaire', expert: 'Expert' };
const SAISONS = { printemps: 'Printemps', ete: 'Été', automne: 'Automne', hiver: 'Hiver' };

const champ = (nom) => document.querySelector(`[data-champ="${nom}"]`);

function lire(stockage, cle, defaut = null) {
    try {
        const v = stockage.getItem(cle);
        return v === null ? defaut : v;
    } catch {
        return defaut;
    }
}

function lireJSON(stockage, cle, defaut) {
    try {
        return JSON.parse(lire(stockage, cle)) ?? defaut;
    } catch {
        return defaut;
    }
}

function ecrire(nom, texte) {
    const el = champ(nom);
    if (el) el.textContent = texte;
}

const pluriel = (n, mot) => `${n} ${mot}${n > 1 ? 's' : ''}`;

// Enregistrement anonyme : seuls les identifiants des étapes sont envoyés.
async function enregistrer(donnees) {
    const reponse = await fetch('../backend/api/visites.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(donnees)
    });
    if (!reponse.ok) throw new Error(`HTTP ${reponse.status}`);
    return (await reponse.json()).code_sauvegarde;
}

function afficherCode(code) {
    const el = champ('code');
    el.textContent = code;
    el.hidden = false;
    champ('etat-code')?.setAttribute('hidden', '');
}

function erreurCode(message) {
    const el = champ('etat-code');
    el.textContent = message;
    el.hidden = false;
}

async function demarrer() {
    const parcours = lireJSON(sessionStorage, 'parcours', null);
    const niveau = lire(sessionStorage, 'niveau') || lire(localStorage, 'niveau', 'debutant');
    const saison = lire(sessionStorage, 'saison', 'ete');
    const idsParcours = (parcours?.etape_ids || []).map(Number);
    const vuesToutes = lireJSON(localStorage, 'etapesVues', []).map(Number);

    // On compte les étapes vues du parcours choisi, dans l'ordre du parcours.
    const vues = idsParcours.length ? idsParcours.filter((id) => vuesToutes.includes(id)) : vuesToutes;
    const total = idsParcours.length || vues.length;

    ecrire('parcours', parcours?.name || parcours?.nom || 'Visite libre');
    ecrire('niveau', NIVEAUX[niveau] || niveau);
    ecrire('etapes_vues', total ? `${vues.length} / ${total}` : 'Aucune');
    ecrire('saison', SAISONS[saison] || saison);

    // Œuvres découvertes : celles des étapes vues.
    try {
        const oeuvres = await fetchAPI('data/oeuvres.json');
        const decouvertes = oeuvres.filter((o) => vues.includes(Number(o.etape_id)));
        const noms = [...new Set(decouvertes.map((o) => o.title))];
        const el = champ('oeuvres_decouvertes');
        el.textContent = noms.length ? `${pluriel(noms.length, 'œuvre')} : ${noms.join(', ')}` : 'Aucune pour le moment';
    } catch {
        ecrire('oeuvres_decouvertes', 'Non disponible');
    }

    // Code de sauvegarde : un seul enregistrement par visite (pas de doublon si on recharge la page).
    const memo = lireJSON(sessionStorage, 'bilanVisite', null);
    const signature = vues.join(',');
    if (memo && memo.signature === signature) {
        afficherCode(memo.code);
        return;
    }
    if (!vues.length) {
        erreurCode('Aucune étape vue : commencez une visite pour obtenir un code.');
        return;
    }
    try {
        const courante = Number(lire(sessionStorage, 'etapeCourante')) || vues[vues.length - 1];
        const code = await enregistrer({
            etapes_ids: vues,
            parcours_id: Number(parcours?.id) || null,
            niveau: Object.keys(NIVEAUX).includes(niveau) ? niveau : null,
            saison: Object.keys(SAISONS).includes(saison) ? saison : null,
            etape_courante_id: courante
        });
        sessionStorage.setItem('bilanVisite', JSON.stringify({ signature, code }));
        afficherCode(code);
    } catch {
        erreurCode('La visite n’a pas pu être enregistrée (serveur PHP indisponible). Réessayez en rechargeant la page.');
    }
}

demarrer();
