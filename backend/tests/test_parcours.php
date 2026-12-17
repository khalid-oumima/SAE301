<?php

require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../models/Parcours.php";

echo "<h2>Test de la classe Parcours</h2>";

// Récupérer tous les parcours
$parcours = Parcours::getAll();

verifier("getAll() renvoie au moins un parcours", count($parcours) >= 1);

foreach ($parcours as $p) {
    echo "<h3>" . htmlspecialchars($p->getName()) . "</h3>";

    echo "<p>" . htmlspecialchars($p->getDescription() ?? "") . "</p>";

    echo "Difficulté : " . htmlspecialchars($p->getDifficulty() ?? "") . "<br>";
    echo "Durée estimée : " . $p->getEstimatedDuration() . " min<br>";
    echo "Actif : " . ($p->isActive() ? "oui" : "non") . "<br>";
    echo "Étapes : " . implode(", ", $p->getEtapeIds()) . "<br>";
    echo "<hr>";
}

verifier(
    "getAll(true) ne renvoie que des parcours actifs",
    count(array_filter(Parcours::getAll(true), fn($p) => !$p->isActive())) === 0
);

// Récupération par identifiant
echo "<h3>Récupération par identifiant</h3>";

$decouverte = Parcours::getById(1);

verifier("getById(1) renvoie un parcours", $decouverte !== null);
verifier(
    "Le parcours 1 s'appelle « Découverte de Giverny »",
    $decouverte !== null && $decouverte->getName() === "Découverte de Giverny"
);
verifier("getById(9999) renvoie null", Parcours::getById(9999) === null);

// Étapes d'un parcours, dans l'ordre de la visite
echo "<h3>Étapes d'un parcours</h3>";

if ($decouverte !== null) {
    verifier(
        "Les étapes du parcours 1 sont 1, 4, 7, 8 dans cet ordre",
        $decouverte->getEtapeIds() === [1, 4, 7, 8]
    );

    $etapes = $decouverte->getEtapes();

    verifier("getEtapes() renvoie 4 objets Etape", count($etapes) === 4 && $etapes[0] instanceof Etape);

    foreach ($etapes as $etape) {
        echo htmlspecialchars($etape->getName()) . "<br>";
    }
}

$complet = Parcours::getById(2);

verifier(
    "La visite complète (parcours 2) compte 9 étapes",
    $complet !== null && count($complet->getEtapeIds()) === 9
);

// Forme du tableau renvoyé : identique à frontend/data/parcours.json
echo "<h3>Forme du tableau (toArray)</h3>";

$json = lireJsonFront("parcours.json");

if ($decouverte !== null && count($json) > 0) {
    verifier(
        "toArray() a les mêmes clés que parcours.json",
        array_keys($decouverte->toArray()) === array_keys($json[0])
    );
}

bilan();
