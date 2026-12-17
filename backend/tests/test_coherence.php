<?php

require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../models/Lieu.php";
require_once __DIR__ . "/../models/Etape.php";

// Même routeur que index.php : on lit la base comme le fera le front, via l'API
$router = require __DIR__ . "/../routes/api.php";

echo "<h2>Cohérence entre les fichiers JSON du front et la base de données</h2>";
echo "<p>Si une ligne est en échec, le champ qui diffère est indiqué : "
    . "corrigez le JSON ou la base pour qu'ils racontent la même chose.</p>";

// Deux valeurs sont identiques ; les nombres sont comparés sans tenir compte de int / float
function memeValeur($a, $b): bool
{
    if (is_numeric($a) && is_numeric($b) && !is_string($a) && !is_string($b)) {
        return abs($a - $b) < 0.000001;
    }

    return $a === $b;
}

// Comparer, ligne par ligne (repérée par son id), un fichier JSON et les données de la base
function comparer(string $nom, array $lignesJson, array $lignesBase): void
{
    $base = [];

    foreach ($lignesBase as $ligne) {
        $base[$ligne["id"]] = $ligne;
    }

    $idsJson = array_column($lignesJson, "id");
    $idsBase = array_keys($base);
    sort($idsJson);
    sort($idsBase);

    verifier(
        $nom . " : mêmes identifiants dans le JSON et dans la base (" . implode(", ", $idsJson) . ")",
        $idsJson === $idsBase
    );

    foreach ($lignesJson as $ligne) {
        $id = $ligne["id"];

        if (!isset($base[$id])) {
            verifier($nom . " n°" . $id . " : absent de la base", false);
            continue;
        }

        $differences = [];

        foreach ($ligne as $champ => $valeur) {
            if (!array_key_exists($champ, $base[$id]) || !memeValeur($valeur, $base[$id][$champ])) {
                $differences[] = $champ;
            }
        }

        verifier(
            $nom . " n°" . $id . " : identique"
                . ($differences === [] ? "" : " — champs différents : " . implode(", ", $differences)),
            $differences === []
        );
    }
}

// Lire une route de l'API et décoder le JSON
function lireApi(Router $router, string $chemin): array
{
    [$statut, $json] = $router->resoudre("GET", $chemin);

    return $statut === 200 ? json_decode($json, true) : [];
}

echo "<h3>Étapes</h3>";
comparer("Étape", lireJsonFront("etapes.json"), lireApi($router, "/api/etapes"));

echo "<h3>Œuvres</h3>";
comparer("Œuvre", lireJsonFront("oeuvres.json"), lireApi($router, "/api/oeuvres"));

echo "<h3>Parcours (avec la liste ordonnée des étapes)</h3>";
comparer("Parcours", lireJsonFront("parcours.json"), lireApi($router, "/api/parcours"));

echo "<h3>Questions</h3>";
comparer("Question", lireJsonFront("questions.json"), lireApi($router, "/api/questions"));

// Pas encore de route /api/lieux : on lit les lieux avec le modèle
echo "<h3>Lieux (avec leurs étapes)</h3>";

$lieuxBase = [];

foreach (Lieu::getAll() as $lieu) {
    $lieuxBase[] = [
        "id" => $lieu->getId(),
        "name" => $lieu->getName(),
        "description" => $lieu->getDescription(),
        "location" => $lieu->getLocation(),
        "model_3d" => $lieu->getModel3d(),
        "image_url" => $lieu->getImageUrl(),
        "etapes_ids" => array_map(
            fn($etape) => $etape->getId(),
            Etape::getByLieuId($lieu->getId())
        )
    ];
}

comparer("Lieu", lireJsonFront("lieux.json"), $lieuxBase);

// Les contributions et les utilisateurs ne sont volontairement pas comparés :
// utilisateurs.json est vide et les contributions de la base servent aux tests.

bilan();
