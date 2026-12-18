// Module commun pour les appels API · Youness
//
// Les pages demandent toujours « data/xxx.json ».
// - Sur un serveur PHP (MAMP), on interroge d'abord la vraie API de Khalid (backend/api/xxx.php) :
//   les données viennent alors de la base MySQL, en AJAX.
// - Sans PHP (Live Server) ou si l'API ne répond pas, on se rabat sur le JSON d'exemple,
//   qui a exactement le même format.

const API = '../backend/api/';
const ROUTES_API = ['questions', 'parcours', 'etapes', 'oeuvres', 'contributions'];

// null = pas encore testé ; false = pas d'API sur ce serveur (on ne réessaie pas à chaque appel)
let apiDisponible = null;

async function lireJSON(url, options) {
    const response = await fetch(url, options);
    if (!response.ok) {
        throw new Error(`Erreur HTTP : ${response.status}`);
    }
    return response.json();
}

// Certaines routes renvoient { success, contributions: [...] } : on garde seulement la liste
function enListe(donnees, nom) {
    if (Array.isArray(donnees)) return donnees;
    if (donnees && Array.isArray(donnees[nom])) return donnees[nom];
    return null;
}

export async function fetchAPI(url, options = {}) {
    const nom = url.match(/^data\/(\w+)\.json$/)?.[1];

    if (nom && ROUTES_API.includes(nom) && apiDisponible !== false && location.protocol.startsWith('http')) {
        try {
            const liste = enListe(await lireJSON(`${API}${nom}.php`, options), nom);
            if (liste) {
                apiDisponible = true;
                return liste;
            }
        } catch {
            // Réponse non JSON (pas de PHP) ou base indisponible : repli sur le JSON
        }
        if (apiDisponible === null) apiDisponible = false;
    }

    return lireJSON(url, options);
}
