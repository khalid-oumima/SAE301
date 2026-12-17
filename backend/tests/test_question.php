<?php

require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../models/Question.php";

echo "<h2>Test de la classe Question</h2>";

// Récupérer toutes les questions
$questions = Question::getAll();

verifier("getAll() renvoie au moins 5 questions", count($questions) >= 5);

foreach ($questions as $question) {
    echo "<h3>Question " . $question->getId() . " (" . htmlspecialchars($question->getNiveau() ?? "") . ")</h3>";

    echo "<p>" . htmlspecialchars($question->getQuestion()) . "</p>";

    echo "<ul>";
    foreach ($question->getOptions() as $option) {
        echo "<li>" . htmlspecialchars($option) . "</li>";
    }
    echo "</ul>";

    echo "Bonne réponse : " . htmlspecialchars($question->getBonneReponse() ?? "") . "<br>";
    echo "Explication : " . htmlspecialchars($question->getExplication() ?? "") . "<br>";
    echo "<hr>";
}

// Cohérence de chaque question
echo "<h3>Cohérence des questions</h3>";

foreach ($questions as $question) {
    $numero = "Question " . $question->getId();

    verifier(
        $numero . " : au moins 3 options",
        count($question->getOptions()) >= 3
    );
    verifier(
        $numero . " : la bonne réponse fait partie des options",
        in_array($question->getBonneReponse(), $question->getOptions(), true)
    );
    verifier(
        $numero . " : niveau « debutant » ou « expert »",
        in_array($question->getNiveau(), ["debutant", "expert"], true)
    );
}

// Les deux questions ajoutées : 4 (débutant, maison) et 5 (expert, Clos normand)
echo "<h3>Questions 4 et 5</h3>";

$q4 = Question::getById(4);
$q5 = Question::getById(5);

verifier("La question 4 existe", $q4 !== null);
verifier(
    "Question 4 : niveau debutant, lieu 1 (la maison)",
    $q4 !== null && $q4->getNiveau() === "debutant" && $q4->getLieuId() === 1
);
verifier(
    "Question 4 : la bonne réponse est « Impression, soleil levant »",
    $q4 !== null && $q4->getBonneReponse() === "Impression, soleil levant"
);

verifier("La question 5 existe", $q5 !== null);
verifier(
    "Question 5 : niveau expert, lieu 2 (le Clos normand)",
    $q5 !== null && $q5->getNiveau() === "expert" && $q5->getLieuId() === 2
);
verifier(
    "Question 5 : la bonne réponse est « Les capucines »",
    $q5 !== null && $q5->getBonneReponse() === "Les capucines"
);

// Vérification d'une réponse
echo "<h3>Vérification d'une réponse</h3>";

if ($q5 !== null) {
    verifier("estBonneReponse('Les capucines') est vrai", $q5->estBonneReponse("Les capucines"));
    verifier("estBonneReponse('Les tulipes') est faux", !$q5->estBonneReponse("Les tulipes"));
}

// Filtres
echo "<h3>Filtres</h3>";

$experts = Question::getByNiveau("expert");
verifier(
    "getByNiveau('expert') ne renvoie que des questions expert",
    count($experts) >= 1
        && count(array_filter($experts, fn($q) => $q->getNiveau() !== "expert")) === 0
);

verifier("getByEtapeId(6) contient la question 5", count(array_filter(
    Question::getByEtapeId(6),
    fn($q) => $q->getId() === 5
)) === 1);

verifier("getByLieuId(1) contient la question 4", count(array_filter(
    Question::getByLieuId(1),
    fn($q) => $q->getId() === 4
)) === 1);

verifier("getById(9999) renvoie null", Question::getById(9999) === null);

// Forme du tableau renvoyé : identique à frontend/data/questions.json
echo "<h3>Forme du tableau (toArray)</h3>";

$json = lireJsonFront("questions.json");

if ($q5 !== null && count($json) > 0) {
    verifier(
        "toArray() a les mêmes clés que questions.json",
        array_keys($q5->toArray()) === array_keys($json[0])
    );
}

// Le fichier JSON utilisé par le quiz doit contenir les 5 questions bien formées
echo "<h3>Fichier questions.json (utilisé par le quiz)</h3>";

verifier("questions.json contient 5 questions", count($json) === 5);

foreach ($json as $q) {
    verifier(
        "questions.json, question " . $q["id"] . " : la bonne réponse fait partie des options",
        in_array($q["bonne_reponse"], $q["options"], true)
    );
}

bilan();
