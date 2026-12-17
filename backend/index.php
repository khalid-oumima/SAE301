<?php

// Point d'entrée de l'API.
// Toutes les URL « .../backend/api/... » arrivent ici (voir .htaccess).
//
// Exemples (XAMPP) :
//   http://localhost/SAE301/backend/api/questions
//   http://localhost/SAE301/backend/api/parcours/1/etapes
//   http://localhost/SAE301/backend/api            (liste des routes)

// Une erreur PHP ne doit jamais s'afficher au milieu du JSON (elle va dans le journal)
ini_set("display_errors", "0");

// Certains fichiers inclus (Database.php...) commencent par une ligne vide, qui serait
// envoyée avant le JSON et avant les en-têtes HTTP : on met la sortie en mémoire tampon.
ob_start();

$router = require __DIR__ . "/routes/api.php";

$methode = $_SERVER["REQUEST_METHOD"] ?? "GET";

$chemin = Router::cheminDepuisRequete(
    $_SERVER["REQUEST_URI"] ?? "/",
    $_SERVER["SCRIPT_NAME"] ?? "/index.php"
);

[$statut, $corps, $entetes] = $router->resoudre($methode, $chemin, $_GET);

// On jette tout texte parasite produit pendant le chargement (lignes vides, avertissements)
while (ob_get_level() > 0) {
    ob_end_clean();
}

http_response_code($statut);

header("Content-Type: application/json; charset=utf-8");
header("X-Content-Type-Options: nosniff");

// Autorise le front à appeler l'API même s'il est servi depuis un autre port
// (Live Server, Vite...). L'API est en lecture seule et ses données sont publiques.
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, HEAD, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

foreach ($entetes as $nom => $valeur) {
    header($nom . ": " . $valeur);
}

// HEAD = mêmes en-têtes que GET, mais sans corps
if ($corps !== null && strtoupper($methode) !== "HEAD") {
    echo $corps;
}
