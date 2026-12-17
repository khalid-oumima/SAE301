
// === Quiz + parcours · Youness ===

// Données récupérées depuis les fichiers JSON
let parcours = [];
let etapes = [];

// Récupération du résultat du quiz
const score = sessionStorage.getItem("score") || "0";
const totalQuestions = sessionStorage.getItem("totalQuestions");
const niveauQuiz = sessionStorage.getItem("niveau") || "debutant";

// Traduction des niveaux
const niveaux = {
    debutant: "Débutant",
    intermediaire: "Intermédiaire",
    expert: "Expert"
};

// Traduction des thèmes
const themes = {
    "jardin-eau": "Le jardin d'eau",
    "vie-monet": "La vie de Monet",
    "japon": "L'influence japonaise",
    "tableau-realite": "Tableau et réalité"
};

// Récupération des éléments HTML
const resultatNiveau = document.getElementById("resultat-niveau");
const resultatScore = document.getElementById("resultat-score");
const recommandation = document.getElementById("parcours-recommande");
const liste = document.getElementById("liste-parcours");
const filtreNiveau = document.getElementById("filtre-niveau");
const filtreDuree = document.getElementById("filtre-duree");
const filtreTheme = document.getElementById("filtre-theme");
const lancerVisite = document.getElementById("lancer-visite");
const message = document.getElementById("parcours-message");

let parcoursChoisi = null;

// Affichage du résultat du quiz
resultatNiveau.textContent = niveaux[niveauQuiz] || "Débutant";

resultatScore.textContent = Number(totalQuestions) > 0
    ? `Score : ${score}/${totalQuestions}`
    : "Quiz non effectué";

filtreNiveau.value = niveauQuiz;

// Mode 2D par défaut sur mobile
if (window.matchMedia("(max-width: 768px)").matches) {
    document.querySelector(
        'input[name="mode-visite"][value="2d"]'
    ).checked = true;
}

// Harmonisation des niveaux du JSON
function convertirNiveau(difficulty) {

    if (difficulty === "facile") {
        return "debutant";
    }

    return difficulty;
}

// Chargement des données
async function chargerParcours() {

    try {

        const [repParcours, repEtapes] = await Promise.all([
            fetch("data/parcours.json"),
            fetch("data/etapes.json")
        ]);

        if (!repParcours.ok || !repEtapes.ok) {
            throw new Error("Impossible de charger les données.");
        }

        const donnees = await repParcours.json();

        etapes = await repEtapes.json();

        // Adaptation de la structure JSON
        parcours = donnees
            .filter(p => p.is_active === true)
            .map(p => ({
                ...p,
                nom: p.name,
                niveau: convertirNiveau(p.difficulty),
                duree: p.estimated_duration,
                etapes: p.etape_ids.length
            }));

        // Génération des durées disponibles
        const durees = [...new Set(
            parcours.map(p => p.duree)
        )].sort((a, b) => a - b);

        filtreDuree.replaceChildren(
            new Option("Toutes les durées", "")
        );

        durees.forEach(duree => {
            filtreDuree.add(
                new Option(`${duree} minutes`, duree)
            );
        });

        // Désactivation du filtre si les thèmes sont absents
        filtreTheme.disabled = !parcours.some(p => p.theme);

        if (filtreTheme.disabled) {
            filtreTheme.replaceChildren(
                new Option("Thèmes indisponibles", "")
            );
        }

        afficherParcours();

    } catch (erreur) {

        console.error(erreur);

        recommandation.textContent =
            "Impossible de charger les parcours.";

        lancerVisite.disabled = true;
    }
}

// Création d'une carte de parcours
function creerCarte(p, recommande = false) {

    const carte = document.createElement("article");

    if (!recommande) {
        carte.classList.add("carte-parcours");
    }

    carte.dataset.id = p.id;

    const titre = document.createElement("h3");
    titre.textContent = p.nom;

    const description = document.createElement("p");
    description.textContent = p.description;

    const infos = document.createElement("p");
    infos.classList.add("parcours-infos");

    infos.textContent =
        `${niveaux[p.niveau] || p.niveau} · ${p.duree} min · ${p.etapes} étapes`;

    carte.append(titre, description, infos);

    // Affichage du thème si disponible
    if (p.theme) {

        const theme = document.createElement("p");

        theme.textContent = themes[p.theme] || p.theme;

        carte.appendChild(theme);
    }

    // Affichage des étapes du parcours
    const listeEtapes = document.createElement("ol");

    listeEtapes.classList.add("parcours-etapes");

    p.etape_ids.forEach(id => {

        const etape = etapes.find(e => e.id === id);

        if (etape) {

            const element = document.createElement("li");

            element.textContent = etape.name;

            listeEtapes.appendChild(element);
        }
    });

    carte.appendChild(listeEtapes);

    // Bouton de sélection
    const bouton = document.createElement("button");

    bouton.type = "button";
    bouton.classList.add("choisir-parcours");
    bouton.textContent = "Choisir ce parcours";
    bouton.setAttribute("aria-pressed", "false");

    bouton.addEventListener("click", () => {
        selectionnerParcours(p);
    });

    carte.appendChild(bouton);

    return carte;
}

// Sélection d'un parcours
function selectionnerParcours(p) {

    parcoursChoisi = p;

    document.querySelectorAll(
        ".carte-parcours, #parcours-recommande article"
    ).forEach(carte => {

        const selectionne =
            Number(carte.dataset.id) === p.id;

        carte.classList.toggle("selectionne", selectionne);

        const bouton = carte.querySelector(".choisir-parcours");

        bouton.setAttribute(
            "aria-pressed", String(selectionne)
        );

        bouton.textContent = selectionne
            ? "Parcours sélectionné"
            : "Choisir ce parcours";
    });

    lancerVisite.disabled = false;

    message.textContent =
        `Parcours sélectionné : ${p.nom}`;
}

// Affichage et filtrage des parcours
function afficherParcours() {

    const niveau = filtreNiveau.value;
    const duree = filtreDuree.value;
    const theme = filtreTheme.value;

    const resultats = parcours.filter(p => {

        return p.niveau === niveau
            && (!duree || p.duree === Number(duree))
            && (!theme || p.theme === theme);
    });

    recommandation.replaceChildren();
    liste.replaceChildren();

    parcoursChoisi = null;

    lancerVisite.disabled = true;

    message.textContent = "";

    // Aucun résultat disponible
    if (resultats.length === 0) {

        recommandation.textContent =
            "Aucun parcours ne correspond à vos critères.";

        liste.textContent =
            "Essayez de modifier le niveau ou la durée.";

        return;
    }

    // Parcours recommandé
    recommandation.appendChild(
        creerCarte(resultats[0], true)
    );

    // Autres parcours disponibles
    resultats.slice(1).forEach(p => {
        liste.appendChild(creerCarte(p));
    });

    if (resultats.length === 1) {

        liste.textContent =
            "Aucun autre parcours pour ces critères.";
    }

    selectionnerParcours(resultats[0]);
}

// Mise à jour des filtres
filtreNiveau.addEventListener("change", afficherParcours);
filtreDuree.addEventListener("change", afficherParcours);
filtreTheme.addEventListener("change", afficherParcours);

// Lancement de la visite
lancerVisite.addEventListener("click", () => {

    if (!parcoursChoisi) return;

    const mode = document.querySelector(
        'input[name="mode-visite"]:checked'
    ).value;

    // Enregistrement des préférences
    sessionStorage.setItem(
        "parcours", JSON.stringify(parcoursChoisi)
    );

    sessionStorage.setItem(
        "idParcours", String(parcoursChoisi.id)
    );

    sessionStorage.setItem("niveauQuiz", niveauQuiz);

    sessionStorage.setItem(
        "niveau", parcoursChoisi.niveau
    );

    sessionStorage.setItem("modeVisite", mode);

    // Redirection vers la visite
    if (mode === "2d") {

        window.location.href = "visite.html#mode2d";

    } else {

        window.location.href = "visite.html";
    }
});

// Initialisation
chargerParcours();
