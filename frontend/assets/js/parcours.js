// === Quiz + parcours · Youness ===

// Données provisoires en attendant le JSON de Khalid
const parcours = [
    {
        id: 1,
        nom: "Premiers pas à Giverny",
        niveau: "debutant",
        duree: 10,
        theme: "vie-monet",
        etapes: 4,
        description: "Découvrez la maison et les jardins de Claude Monet."
    },
    {
        id: 2,
        nom: "Au fil des nymphéas",
        niveau: "debutant",
        duree: 20,
        theme: "jardin-eau",
        etapes: 5,
        description: "Explorez le jardin d'eau et ses célèbres nymphéas."
    },
    {
        id: 3,
        nom: "L'influence japonaise",
        niveau: "intermediaire",
        duree: 20,
        theme: "japon",
        etapes: 6,
        description: "Découvrez l'influence du Japon dans l'univers de Monet."
    },
    {
        id: 4,
        nom: "Sur les traces de Monet",
        niveau: "intermediaire",
        duree: 40,
        theme: "vie-monet",
        etapes: 8,
        description: "Découvrez la vie et le travail du peintre à Giverny."
    },
    {
        id: 5,
        nom: "Du tableau à la réalité",
        niveau: "expert",
        duree: 40,
        theme: "tableau-realite",
        etapes: 10,
        description: "Comparez les œuvres de Monet avec les lieux qui les ont inspirées."
    },
    {
        id: 6,
        nom: "Les secrets du jardin d'eau",
        niveau: "expert",
        duree: 20,
        theme: "jardin-eau",
        etapes: 6,
        description: "Approfondissez votre connaissance du jardin de Monet."
    }
];

// Récupération du résultat du quiz
const score = sessionStorage.getItem("score") || "0";

const niveauQuiz =
    sessionStorage.getItem("niveau") || "debutant";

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
const resultatNiveau =
    document.getElementById("resultat-niveau");

const resultatScore =
    document.getElementById("resultat-score");

const recommandation =
    document.getElementById("parcours-recommande");

const liste =
    document.getElementById("liste-parcours");

const filtreNiveau =
    document.getElementById("filtre-niveau");

const filtreDuree =
    document.getElementById("filtre-duree");

const filtreTheme =
    document.getElementById("filtre-theme");

const lancerVisite =
    document.getElementById("lancer-visite");

const message =
    document.getElementById("parcours-message");

let parcoursChoisi = null;

// Affichage du résultat du quiz
resultatNiveau.textContent =
    niveaux[niveauQuiz] || "Débutant";

resultatScore.textContent = `Score : ${score}/5`;

filtreNiveau.value = niveauQuiz;

// Mode 2D par défaut sur mobile
if (window.matchMedia("(max-width: 768px)").matches) {
    document.querySelector(
        'input[name="mode-visite"][value="2d"]'
    ).checked = true;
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
        `${niveaux[p.niveau]} · ${p.duree} min · ${p.etapes} étapes`;

    const theme = document.createElement("p");
    theme.textContent = themes[p.theme];

    const bouton = document.createElement("button");

    bouton.type = "button";
    bouton.classList.add("choisir-parcours");
    bouton.textContent = "Choisir ce parcours";
    bouton.setAttribute("aria-pressed", "false");

    bouton.addEventListener("click", () => {
        selectionnerParcours(p);
    });

    carte.append(titre, description, infos, theme, bouton);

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

        carte.classList.toggle(
            "selectionne", selectionne
        );

        const bouton =
            carte.querySelector(".choisir-parcours");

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
            "Essayez de modifier la durée ou le thème.";

        return;
    }

    // Premier parcours recommandé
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

// Mise à jour des résultats lors du changement de filtre
filtreNiveau.addEventListener(
    "change", afficherParcours
);

filtreDuree.addEventListener(
    "change", afficherParcours
);

filtreTheme.addEventListener(
    "change", afficherParcours
);

// Lancement de la visite
lancerVisite.addEventListener("click", () => {

    if (!parcoursChoisi) return;

    const mode = document.querySelector(
        'input[name="mode-visite"]:checked'
    ).value;

    // Enregistrement des préférences du visiteur
    sessionStorage.setItem(
        "parcours", JSON.stringify(parcoursChoisi)
    );

    sessionStorage.setItem(
        "idParcours", parcoursChoisi.id
    );

    sessionStorage.setItem(
        "niveau", parcoursChoisi.niveau
    );

    sessionStorage.setItem(
        "modeVisite", mode
    );

    // Redirection provisoire vers la visite
    if (mode === "2d") {
        window.location.href = "visite.html#mode2d";
    } else {
        window.location.href = "visite.html";
    }
});

// Initialisation de la page
afficherParcours();