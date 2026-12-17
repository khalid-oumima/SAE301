<?php

require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../models/Oeuvre.php";

echo "<h2>Test de la classe Oeuvre</h2>";

// Récupérer toutes les œuvres
$oeuvres = Oeuvre::getAll();

verifier("getAll() renvoie au moins une œuvre", count($oeuvres) >= 1);

foreach ($oeuvres as $oeuvre) {
    echo "<h3>" . htmlspecialchars($oeuvre->getTitle()) . "</h3>";

    echo "Artiste : " . htmlspecialchars($oeuvre->getArtist() ?? "") . "<br>";
    echo "Année : " . $oeuvre->getYearCreated() . "<br>";
    echo "Étape numéro : " . $oeuvre->getEtapeId() . "<br>";
    echo "Image : " . htmlspecialchars($oeuvre->getImageUrl() ?? "") . "<br>";
    echo "<hr>";
}

// Récupération par identifiant
echo "<h3>Récupération par identifiant</h3>";

$nympheas = Oeuvre::getById(1);

verifier("getById(1) renvoie une œuvre", $nympheas !== null);
verifier("L'œuvre 1 s'appelle « Les Nymphéas »", $nympheas !== null && $nympheas->getTitle() === "Les Nymphéas");
verifier("getById(9999) renvoie null", Oeuvre::getById(9999) === null);

// Récupération par lieu et par étape
echo "<h3>Récupération par lieu et par étape</h3>";

$jardinEau = Oeuvre::getByLieuId(3);
verifier("Le jardin d'eau (lieu 3) a au moins 2 œuvres", count($jardinEau) >= 2);

$etape8 = Oeuvre::getByEtapeId(8);
verifier("L'étape 8 a une œuvre", count($etape8) === 1);
verifier("L'œuvre de l'étape 8 est l'œuvre 1", count($etape8) === 1 && $etape8[0]->getId() === 1);
verifier("Une étape sans œuvre renvoie un tableau vide", Oeuvre::getByEtapeId(1) === []);

// Description selon le niveau du visiteur
echo "<h3>Description selon le niveau</h3>";

if ($nympheas !== null) {
    verifier(
        "getDescription() par défaut = description débutant",
        $nympheas->getDescription() === $nympheas->getDescriptionDebutant()
    );
    verifier(
        "getDescription('expert') = description expert",
        $nympheas->getDescription("expert") === $nympheas->getDescriptionExpert()
    );
    verifier(
        "Les descriptions débutant et expert sont différentes",
        $nympheas->getDescriptionDebutant() !== $nympheas->getDescriptionExpert()
    );
}

// Forme du tableau renvoyé : identique à frontend/data/oeuvres.json
echo "<h3>Forme du tableau (toArray)</h3>";

$json = lireJsonFront("oeuvres.json");

if ($nympheas !== null && count($json) > 0) {
    verifier(
        "toArray() a les mêmes clés que oeuvres.json",
        array_keys($nympheas->toArray()) === array_keys($json[0])
    );
}

bilan();
