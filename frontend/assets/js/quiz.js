
// === Quiz d'arrivée · Youness ===

// Données récupérées depuis les fichiers JSON
let questions = [];
let oeuvres = [];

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
const image = document.getElementById("quiz-image");
const credit = document.getElementById("quiz-credit");

// Chargement des données JSON
async function chargerQuiz() {
    try {
        const [repQuestions, repOeuvres] = await Promise.all([
            fetch("data/questions.json"),
            fetch("data/oeuvres.json")
        ]);

        if (!repQuestions.ok || !repOeuvres.ok) {
            throw new Error("Impossible de charger les fichiers JSON.");
        }

        questions = await repQuestions.json();
        oeuvres = await repOeuvres.json();

        questions = questions
            .filter(q =>
                q.type === "qcm" &&
                Array.isArray(q.options) &&
                q.options.length === 4 &&
                q.options.includes(q.bonne_reponse)
            )
            .slice(0, 5);

        if (questions.length === 0) {
            throw new Error("Aucune question disponible.");
        }

        scoreElement.textContent = `Score : 0/${questions.length}`;

        afficherQuestion();

    } catch (erreur) {
        console.error(erreur);

        question.textContent = "Le quiz est momentanément indisponible.";
        explication.textContent =
            "Vous pouvez passer directement à la visite.";
        suivant.disabled = true;
    }
}

// Affichage de l'œuvre associée à la question
function afficherIllustration(q) {

    const oeuvre = oeuvres.find(
        element => element.etape_id === q.etape_id
    );

    image.hidden = true;
    image.removeAttribute("src");
    credit.textContent = "";

    if (!oeuvre || !oeuvre.image_url) return;

    image.alt = oeuvre.title;

    image.onload = () => {
        image.hidden = false;
        credit.textContent =
            `${oeuvre.title} · ${oeuvre.artist}, ${oeuvre.year_created}`;
    };

    image.onerror = () => {
        image.hidden = true;
        credit.textContent = "";
    };

    image.src = oeuvre.image_url;
}

// Affichage de la question actuelle
function afficherQuestion() {

    const q = questions[questionActuelle];

    reponseDonnee = false;

    question.textContent = q.question;

    compteur.textContent =
        `Question ${questionActuelle + 1} sur ${questions.length}`;

    progression.max = questions.length;
    progression.value = questionActuelle + 1;
    // Affichage des segments de progression
    const segments = document.getElementById("quiz-segments");

    segments.replaceChildren();

    questions.forEach((_, index) => {
    const segment = document.createElement("span");

    segment.classList.add("quiz-segment");

    if (index <= questionActuelle) {
        segment.classList.add("actif");
    }

    segments.appendChild(segment);
});
    reponses.innerHTML = "";
    explication.textContent = "";

    suivant.disabled = true;

    suivant.textContent =
        questionActuelle === questions.length - 1
        ? "Voir mon résultat →"
        : "Question suivante →";

    afficherIllustration(q);

    // Création des quatre boutons de réponse
    q.options.forEach((texte, index) => {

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

    const reponseCorrecte =
        q.options[index] === q.bonne_reponse;

    boutons.forEach((bouton, i) => {

        bouton.disabled = true;

        if (q.options[i] === q.bonne_reponse) {
            bouton.classList.add("correcte");
        }

        if (i === index && !reponseCorrecte) {
            bouton.classList.add("incorrecte");
        }
    });

    if (reponseCorrecte) {

        score++;

        explication.textContent =
            "Bonne réponse ! " + q.explication;

    } else {

        explication.textContent =
            "Bonne réponse : " +
            q.bonne_reponse +
            ". " + q.explication;
    }

    scoreElement.textContent =
        `Score : ${score}/${questions.length}`;

    suivant.disabled = false;
    suivant.focus();
}

// Calcul du niveau selon le taux de réussite
function calculerNiveau(score) {

    const taux = score / questions.length;

    if (taux <= 0.4) {
        return "debutant";
    }

    if (taux < 1) {
        return "intermediaire";
    }

    return "expert";
}

// Enregistrement du résultat et redirection
function terminerQuiz() {

    const niveau = calculerNiveau(score);

    sessionStorage.setItem("score", String(score));
    sessionStorage.setItem("totalQuestions", String(questions.length));
    sessionStorage.setItem("niveau", niveau);
    localStorage.setItem("niveau", niveau);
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
    sessionStorage.setItem("totalQuestions", String(questions.length));
    sessionStorage.setItem("niveau", "debutant");
    localStorage.setItem("niveau", "debutant");
    window.location.href = "parcours.html";
});

// Initialisation du quiz
chargerQuiz();
