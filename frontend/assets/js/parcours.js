
// === V3 : résultat et choix du parcours · Youness ===

import { fetchAPI } from "./api.js";

let parcours = [];
let etapes = [];
let oeuvres = [];
let parcoursChoisi = null;

// Résultat du quiz
const score = sessionStorage.getItem("score") || "0";
const totalQuestions = sessionStorage.getItem("totalQuestions");

const niveaux = {
    debutant: "Débutant",
    intermediaire: "Intermédiaire",
    expert: "Expert"
};

const niveauEnregistre =
    sessionStorage.getItem("niveauQuiz") ||
    sessionStorage.getItem("niveau");

const niveauQuiz = Object.hasOwn(niveaux, niveauEnregistre)
    ? niveauEnregistre
    : "debutant";

const themes = {
    "jardin-eau": "Le jardin d'eau",
    "vie-monet": "La vie de Monet",
    "japon": "L'influence japonaise",
    "tableau-realite": "Tableau et réalité"
};

const descriptions = {
    debutant: "Nous vous proposons un parcours court, avec des explications simples.",
    intermediaire: "Approfondissez votre découverte de Monet et de ses jardins.",
    expert: "Explorez les œuvres, les influences artistiques et les techniques de Claude Monet."
};

// Éléments HTML
const resultatNiveau = document.getElementById("resultat-niveau");
const resultatScore = document.getElementById("resultat-score");
const resultatDescription = document.getElementById("resultat-description");

const recommandation = document.getElementById("parcours-recommande");
const liste = document.getElementById("liste-parcours");

const filtreNiveau = document.getElementById("filtre-niveau");
const filtreDuree = document.getElementById("filtre-duree");
const filtreTheme = document.getElementById("filtre-theme");

const lancerVisite = document.getElementById("lancer-visite");
const message = document.getElementById("parcours-message");
const nombreParcours = document.getElementById("nombre-parcours");
const reinitialiser = document.getElementById("reinitialiser-filtres");

// Affichage du résultat
resultatNiveau.textContent = niveaux[niveauQuiz];

resultatScore.textContent = Number(totalQuestions) > 0
    ? `Votre score : ${score} / ${totalQuestions}`
    : "Quiz non effectué";

resultatDescription.textContent = descriptions[niveauQuiz];

filtreNiveau.value = niveauQuiz;

// Mode 2D par défaut sur mobile
function initialiserMode() {

    const mobile = window.matchMedia("(max-width: 768px)").matches;

    document.querySelector(
        `input[name="mode-visite"][value="${mobile ? "2d" : "3d"}"]`
    ).checked = true;
}

initialiserMode();

// Conversion des niveaux de la base de données
function convertirNiveau(niveau) {

    return niveau === "facile" ? "debutant" : niveau;
}

// Chargement des données
async function chargerParcours() {

    try {

        const [donnees, donneesEtapes, donneesOeuvres] =
            await Promise.all([
                fetchAPI("data/parcours.json"),
                fetchAPI("data/etapes.json"),
                fetchAPI("data/oeuvres.json")
            ]);

        etapes = donneesEtapes;
        oeuvres = donneesOeuvres;

        parcours = donnees
            .filter(p => p.is_active === true ||
                         Number(p.is_active) === 1)
            .map(p => ({
                ...p,
                id: Number(p.id),
                nom: p.name,
                niveau: convertirNiveau(p.difficulty),
                duree: Number(p.estimated_duration),
                etapes: p.etape_ids.length
            }));

        configurerFiltres();
        afficherParcours();

    } catch (erreur) {

        console.error(erreur);

        recommandation.textContent =
            "Impossible de charger les parcours.";

        lancerVisite.disabled = true;
    }
}

// Configuration des filtres
function configurerFiltres() {

    const durees = [...new Set([
        10, 20, 40,
        ...parcours.map(p => p.duree)
    ])].sort((a, b) => a - b);

    filtreDuree.replaceChildren(
        new Option("Toutes les durées", "")
    );

    durees.forEach(duree => {
        filtreDuree.add(
            new Option(`${duree} min`, duree)
        );
    });

    // Les thèmes doivent être fournis par les données
    filtreTheme.disabled = !parcours.some(p => p.theme);

    if (filtreTheme.disabled) {
        filtreTheme.value = "";
    }

    creerBoutonsFiltres();
}

// Transformation des listes en boutons accessibles
function creerBoutons(select, conteneurId, libelle) {

    const conteneur = document.getElementById(conteneurId);

    conteneur.replaceChildren();
    conteneur.setAttribute("role", "group");
    conteneur.setAttribute("aria-label", libelle);

    Array.from(select.options).forEach(option => {

        const bouton = document.createElement("button");

        bouton.type = "button";
        bouton.classList.add("filtre-option");
        bouton.textContent = option.textContent;

        bouton.disabled = select.disabled || option.disabled;

        bouton.setAttribute(
            "aria-pressed",
            String(select.value === option.value)
        );

        bouton.addEventListener("click", () => {

            select.value = option.value;

            actualiserBoutons();
            afficherParcours();
        });

        bouton.dataset.valeur = option.value;

        conteneur.appendChild(bouton);
    });
}

function creerBoutonsFiltres() {

    creerBoutons(filtreNiveau, "options-niveau", "Niveau");
    creerBoutons(filtreDuree, "options-duree", "Durée");
    creerBoutons(filtreTheme, "options-theme", "Thème");
}

// Actualisation de l'état des filtres
function actualiserBoutons() {

    const groupes = [
        [filtreNiveau, "options-niveau"],
        [filtreDuree, "options-duree"],
        [filtreTheme, "options-theme"]
    ];

    groupes.forEach(([select, id]) => {

        document.getElementById(id)
            .querySelectorAll("button")
            .forEach(bouton => {

                bouton.setAttribute(
                    "aria-pressed",
                    String(bouton.dataset.valeur === select.value)
                );
            });
    });
}

// Chemins des œuvres présents dans le projet
function cheminImage(oeuvre) {

    const chemins = {
        "nympheas.jpg": "nympheas.webp",
        "jardin_giverny.jpg": "jardin-giverny.webp",
        "pont_japonais.jpg": "pont-japonais.webp"
    };

    const fichier = oeuvre.image_url.split("/").pop();

    return "assets/img/oeuvres/" +
        (chemins[fichier] || fichier);
}

// Illustration liée aux étapes du parcours
function creerIllustration(p) {

    const visuel = document.createElement("div");
    visuel.classList.add("parcours-visuel");

    const oeuvre = oeuvres.find(o =>
        p.etape_ids.some(id =>
            Number(id) === Number(o.etape_id)
        ) && o.image_url
    );

    if (oeuvre) {

        const image = document.createElement("img");

        image.src = cheminImage(oeuvre);
        image.alt = oeuvre.title;
        image.decoding = "async";

        visuel.appendChild(image);

    } else {

        const premiereEtape = etapes.find(e =>
            Number(e.id) === Number(p.etape_ids[0])
        );

        const imagesLieux = {
            1: "maison.webp",
            2: "clos-normand.webp",
            3: "jardin-eau.webp"
        };

        const fichier = imagesLieux[premiereEtape?.lieu_id];

        if (fichier) {

            const image = document.createElement("img");

            image.src = "assets/img/lieux/" + fichier;
            image.alt = premiereEtape.name;

            visuel.appendChild(image);
        }
    }

    return visuel;
}

// Création d'une carte de parcours
function creerCarte(p, recommande = false) {

    const carte = document.createElement("article");

    carte.classList.add(
        recommande ? "parcours-carte-detail" : "carte-parcours"
    );

    carte.dataset.id = p.id;

    const contenu = document.createElement("div");
    contenu.classList.add("parcours-carte-contenu");

    if (recommande) {

        carte.appendChild(creerIllustration(p));

        const suggestion = document.createElement("p");

        suggestion.classList.add("parcours-suggestion");

        suggestion.textContent = p.niveau === niveauQuiz
            ? "Proposé pour vous"
            : "Parcours correspondant à vos critères";

        contenu.appendChild(suggestion);
    }

    const titre = document.createElement("h3");
    titre.textContent = p.nom;

    const infos = document.createElement("p");
    infos.classList.add("parcours-infos");

    infos.textContent =
        `${niveaux[p.niveau] || p.niveau} · ${p.duree} min · ${p.etapes} étapes`;

    if (p.theme) {
        infos.textContent += ` · ${themes[p.theme] || p.theme}`;
    }

    const description = document.createElement("p");
    description.textContent = p.description;

    contenu.append(titre, infos, description);

    // Étapes dans l'ordre défini par le parcours
    const listeEtapes = document.createElement("ol");
    listeEtapes.classList.add("parcours-etapes");

    p.etape_ids.forEach(id => {

        const etape = etapes.find(e =>
            Number(e.id) === Number(id)
        );

        if (etape) {

            const element = document.createElement("li");

            element.textContent = etape.name;

            listeEtapes.appendChild(element);
        }
    });

    contenu.appendChild(listeEtapes);

    const bouton = document.createElement("button");

    bouton.type = "button";
    bouton.classList.add("choisir-parcours");

    bouton.textContent = recommande
        ? "Commencer ce parcours →"
        : "Choisir ce parcours";

    bouton.addEventListener("click", () => {

        selectionnerParcours(p);

        if (recommande) {
            commencerVisite();
        }
    });

    contenu.appendChild(bouton);

    carte.appendChild(contenu);

    return carte;
}

// Sélection d'un parcours
function selectionnerParcours(p) {

    parcoursChoisi = p;

    document.querySelectorAll(
        ".carte-parcours, .parcours-carte-detail"
    ).forEach(carte => {

        const selectionne = Number(carte.dataset.id) === p.id;

        carte.classList.toggle("selectionne", selectionne);

        const bouton = carte.querySelector(".choisir-parcours");

        if (carte.classList.contains("carte-parcours")) {

            bouton.setAttribute(
                "aria-pressed", String(selectionne)
            );

            bouton.textContent = selectionne
                ? "Parcours sélectionné"
                : "Choisir ce parcours";
        }
    });

    lancerVisite.disabled = false;

    message.textContent =
        `Parcours sélectionné : ${p.nom}`;
}

// Filtrage
function afficherParcours() {

    const niveau = filtreNiveau.value;
    const duree = filtreDuree.value;
    const theme = filtreTheme.value;

    const resultats = parcours.filter(p =>
        p.niveau === niveau &&
        (!duree || p.duree === Number(duree)) &&
        (!theme || p.theme === theme)
    );

    recommandation.replaceChildren();
    liste.replaceChildren();

    parcoursChoisi = null;
    lancerVisite.disabled = true;
    message.textContent = "";

    nombreParcours.textContent =
        `Parcours correspondants : ${resultats.length}`;

    if (!resultats.length) {

        const information = document.createElement("p");

        information.classList.add("parcours-carte-contenu");

        information.textContent =
            "Aucun parcours ne correspond à vos critères. Modifiez les filtres.";

        recommandation.appendChild(information);

        return;
    }

    recommandation.appendChild(
        creerCarte(resultats[0], true)
    );

    resultats.slice(1).forEach(p => {

        liste.appendChild(creerCarte(p));
    });

    selectionnerParcours(resultats[0]);
}

// Réinitialisation des filtres
reinitialiser.addEventListener("click", () => {

    filtreNiveau.value = niveauQuiz;
    filtreDuree.value = "";
    filtreTheme.value = "";

    initialiserMode();

    actualiserBoutons();
    afficherParcours();
});

// Lancement de la visite
function commencerVisite() {

    if (!parcoursChoisi) return;

    const mode = document.querySelector(
        'input[name="mode-visite"]:checked'
    ).value;

    // Compatibilité avec la visite de Joris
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

    // Compatibilité avec les fiches de Mélanie
    localStorage.setItem(
        "niveau", parcoursChoisi.niveau
    );

    // Une nouvelle visite commence à la première étape
    sessionStorage.removeItem("etapeCourante");

    const destination =
        `visite.html?parcours=${parcoursChoisi.id}`;

    window.location.href = mode === "2d"
        ? destination + "#mode2d"
        : destination;
}

lancerVisite.addEventListener("click", commencerVisite);

// Initialisation
chargerParcours();
