// Module commun pour les appels API

export async function fetchAPI(url, options = {}) {

    // Envoi de la requête à l'API
    const response = await fetch(url, options);

    // Vérification des erreurs HTTP
    if (!response.ok) {
        throw new Error(`Erreur HTTP : ${response.status}`);
    }

    // Récupération des données JSON
    return await response.json();
}