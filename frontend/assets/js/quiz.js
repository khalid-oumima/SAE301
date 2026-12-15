// === Quiz d'arrivée · Youness ===

// Questions provisoires en attendant le JSON de Khalid
const questions = [
    {
        question: "Quel peintre a créé les jardins de Giverny ?",
        reponses: [
            "Vincent van Gogh",
            "Claude Monet",
            "Pablo Picasso",
            "Paul Cézanne"
        ],
        bonneReponse: 1,
        explication: "Claude Monet a vécu à Giverny de 1883 à 1926."
    },
    {
        question: "À quel mouvement artistique appartient Claude Monet ?",
        reponses: [
            "Le cubisme",
            "Le surréalisme",
            "L'impressionnisme",
            "Le romantisme"
        ],
        bonneReponse: 2,
        explication: "Claude Monet est l'un des principaux représentants de l'impressionnisme."
    },
    {
        question: "Quelles fleurs Monet a-t-il souvent peintes dans son jardin d'eau ?",
        reponses: [
            "Les nymphéas",
            "Les roses",
            "Les tulipes",
            "Les tournesols"
        ],
        bonneReponse: 0,
        explication: "Les nymphéas sont au cœur de nombreuses œuvres de Claude Monet."
    },
    {
        question: "Quelle culture a inspiré le célèbre pont du jardin de Monet ?",
        reponses: [
            "La culture italienne",
            "La culture grecque",
            "La culture égyptienne",
            "La culture japonaise"
        ],
        bonneReponse: 3,
        explication: "Le pont japonais témoigne de l'intérêt de Monet pour l'art japonais."
    },
    {
        question: "En quelle année Claude Monet est-il décédé ?",
        reponses: [
            "1900",
            "1926",
            "1945",
            "1883"
        ],
        bonneReponse: 1,
        explication: "Claude Monet est décédé en 1926 à Giverny."
    }
];

// État du quiz
let questionActuelle = 0;
let score = 0;
let reponseDonnee = false;

// Récupération des éléments HTML
const question = document.getElementById("quiz-question");
const reponses = document.getElementById("quiz-reponses");
const compteur = document.getElementById("quiz-compteur");
const progression = document.getElementById("quiz-progression");
const explication = document.getElementById("quiz-explication");
const scoreElement = document.getElementById("quiz-score");
const suivant = document.getElementById("quiz-suivant");
const passer = document.getElementById("passer-quiz");

// Affichage de la question actuelle
function afficherQuestion() {

    const q = questions[questionActuelle];

    reponseDonnee = false;

    question.textContent = q.question;

    compteur.textContent =
        `Question ${questionActuelle + 1} sur ${questions.length}`;

    progression.max = questions.length;
    progression.value = questionActuelle + 1;

    reponses.innerHTML = "";
    explication.textContent = "";

    suivant.disabled = true;

    suivant.textContent =
        questionActuelle === questions.length - 1
        ? "Voir mon résultat →"
        : "Question suivante →";

    // Création des quatre boutons de réponse
    q.reponses.forEach((texte, index) => {

        const bouton = document.createElement("button");

        bouton.type = "button";
        bouton.classList.add("quiz-reponse");

        bouton.textContent =
            `${String.fromCharCode(65 + index)}. ${texte}`;

        bouton.addEventListener("click", () => {
            verifierReponse(index);
        });

        reponses.appendChild(bouton);
    });

    question.focus();
}

// Vérification de la réponse
function verifierReponse(index) {

    if (reponseDonnee) return;

    reponseDonnee = true;

    const q = questions[questionActuelle];
    const boutons = reponses.querySelectorAll("button");

    boutons.forEach((bouton, i) => {

        bouton.disabled = true;

        if (i === q.bonneReponse) {
            bouton.classList.add("correcte");
        }

        if (i === index && index !== q.bonneReponse) {
            bouton.classList.add("incorrecte");
        }
    });

    if (index === q.bonneReponse) {

        score++;

        explication.textContent =
            "Bonne réponse ! " + q.explication;

    } else {

        explication.textContent =
            "Bonne réponse : " +
            q.reponses[q.bonneReponse] +
            ". " + q.explication;
    }

    scoreElement.textContent =
        `Score : ${score}/${questions.length}`;

    suivant.disabled = false;
    suivant.focus();
}

// Calcul du niveau
function calculerNiveau(score) {

    if (score <= 2) {
        return "debutant";
    }

    if (score <= 4) {
        return "intermediaire";
    }

    return "expert";
}

// Enregistrement du résultat et redirection
function terminerQuiz() {

    const niveau = calculerNiveau(score);

    sessionStorage.setItem("score", score);
    sessionStorage.setItem("niveau", niveau);

    window.location.href = "parcours.html";
}

// Bouton question suivante
suivant.addEventListener("click", () => {

    if (!reponseDonnee) return;

    questionActuelle++;

    if (questionActuelle < questions.length) {
        afficherQuestion();
    } else {
        terminerQuiz();
    }
});

// Bouton passer le quiz
passer.addEventListener("click", () => {

    sessionStorage.setItem("score", "0");
    sessionStorage.setItem("niveau", "debutant");

    window.location.href = "parcours.html";
});

// Initialisation du quiz
afficherQuestion();