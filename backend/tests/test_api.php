<?php

require_once __DIR__ . "/helpers.php";

// Même routeur que index.php : on l'interroge directement, sans passer par HTTP
$router = require __DIR__ . "/../routes/api.php";

echo "<h2>Test de l'API (routes GET)</h2>";

// Appeler une route et décoder la réponse JSON
function appeler(Router $router, string $chemin, array $query = [], string $methode = "GET"): array
{
    [$statut, $json, $entetes] = $router->resoudre($methode, $chemin, $query);

    return [
        "statut" => $statut,
        "json" => $json,
        "corps" => $json !== null ? json_decode($json, true) : null,
        "entetes" => $entetes
    ];
}

// Les identifiants d'une liste de lignes
function ids(array $lignes): array
{
    return array_column($lignes, "id");
}

// Retrouver le chemin à partir de l'URL
echo "<h3>Lecture de l'URL (cheminDepuisRequete)</h3>";

verifier(
    "Avec mod_rewrite : /SAE301/backend/api/questions?niveau=expert -> /api/questions",
    Router::cheminDepuisRequete("/SAE301/backend/api/questions?niveau=expert", "/SAE301/backend/index.php") === "/api/questions"
);
verifier(
    "Sans mod_rewrite : /SAE301/backend/index.php/api/questions -> /api/questions",
    Router::cheminDepuisRequete("/SAE301/backend/index.php/api/questions", "/SAE301/backend/index.php") === "/api/questions"
);
verifier(
    "À la racine du serveur : /api/parcours/1 -> /api/parcours/1",
    Router::cheminDepuisRequete("/api/parcours/1", "/index.php") === "/api/parcours/1"
);
verifier(
    "Le « / » final est ignoré : /api/etapes/ -> /api/etapes",
    Router::cheminDepuisRequete("/api/etapes/", "/index.php") === "/api/etapes"
);
verifier(
    "Le dossier de l'application seul -> /",
    Router::cheminDepuisRequete("/SAE301/backend/", "/SAE301/backend/index.php") === "/"
);

// Liste des routes
echo "<h3>GET /api</h3>";

$r = appeler($router, "/api");
verifier("GET /api renvoie 200", $r["statut"] === 200);
verifier("GET /api décrit au moins 9 routes", count($r["corps"]["routes"] ?? []) >= 9);

// Questions
echo "<h3>Questions</h3>";

$json = lireJsonFront("questions.json");

$r = appeler($router, "/api/questions");
verifier("GET /api/questions renvoie 200", $r["statut"] === 200);
verifier("Il y a au moins 5 questions", count($r["corps"]) >= 5);
verifier("Chaque question a les mêmes clés que questions.json", array_keys($r["corps"][0]) === array_keys($json[0]));
verifier("Les options sont un vrai tableau JSON", is_array($r["corps"][0]["options"]) && count($r["corps"][0]["options"]) >= 3);

$r = appeler($router, "/api/questions", ["niveau" => "expert"]);
verifier(
    "?niveau=expert ne renvoie que des questions expert",
    count($r["corps"]) >= 1 && count(array_filter($r["corps"], fn($q) => $q["niveau"] !== "expert")) === 0
);

$r = appeler($router, "/api/questions", ["niveau" => "expert", "lieu_id" => "2"]);
verifier("?niveau=expert&lieu_id=2 renvoie exactement la question 5", ids($r["corps"]) === [5]);

$r = appeler($router, "/api/questions", ["etape_id" => "6"]);
verifier("?etape_id=6 contient la question 5", in_array(5, ids($r["corps"]), true));

$r = appeler($router, "/api/questions", ["niveau" => "inexistant"]);
verifier("Un filtre sans résultat renvoie 200 et une liste vide", $r["statut"] === 200 && $r["corps"] === []);

$r = appeler($router, "/api/questions", ["lieu_id" => "abc"]);
verifier("?lieu_id=abc renvoie 400", $r["statut"] === 400 && isset($r["corps"]["erreur"]));

$r = appeler($router, "/api/questions", ["lieu_id" => ["1"]]);
verifier("?lieu_id[]=1 (tableau) renvoie 400", $r["statut"] === 400);

$r = appeler($router, "/api/questions", ["lieu_id" => "-3"]);
verifier("?lieu_id=-3 renvoie 400", $r["statut"] === 400);

$r = appeler($router, "/api/questions/5");
verifier("GET /api/questions/5 renvoie 200", $r["statut"] === 200);
verifier("La question 5 a pour bonne réponse « Les capucines »", ($r["corps"]["bonne_reponse"] ?? "") === "Les capucines");

$r = appeler($router, "/api/questions/9999");
verifier("GET /api/questions/9999 renvoie 404", $r["statut"] === 404 && isset($r["corps"]["erreur"]));

$r = appeler($router, "/api/questions/abc");
verifier("GET /api/questions/abc renvoie 404 (route inconnue)", $r["statut"] === 404);

// Parcours
echo "<h3>Parcours</h3>";

$json = lireJsonFront("parcours.json");

$r = appeler($router, "/api/parcours");
verifier("GET /api/parcours renvoie 200 et au moins un parcours", $r["statut"] === 200 && count($r["corps"]) >= 1);
verifier("Chaque parcours a les mêmes clés que parcours.json", array_keys($r["corps"][0]) === array_keys($json[0]));
verifier("is_active est un vrai booléen JSON", is_bool($r["corps"][0]["is_active"]));

$r = appeler($router, "/api/parcours", ["actifs" => "1"]);
verifier(
    "?actifs=1 ne renvoie que des parcours actifs",
    count(array_filter($r["corps"], fn($p) => $p["is_active"] !== true)) === 0
);

$r = appeler($router, "/api/parcours", ["difficulty" => "facile"]);
verifier(
    "?difficulty=facile ne renvoie que des parcours faciles",
    count($r["corps"]) >= 1 && count(array_filter($r["corps"], fn($p) => $p["difficulty"] !== "facile")) === 0
);

$r = appeler($router, "/api/parcours", ["actifs" => "peut-etre"]);
verifier("?actifs=peut-etre renvoie 400", $r["statut"] === 400);

$r = appeler($router, "/api/parcours/1");
verifier("GET /api/parcours/1 renvoie 200", $r["statut"] === 200);
verifier("Le parcours 1 contient etape_ids = [1, 4, 7, 8]", ($r["corps"]["etape_ids"] ?? null) === [1, 4, 7, 8]);

$r = appeler($router, "/api/parcours/1/etapes");
verifier("GET /api/parcours/1/etapes renvoie 200", $r["statut"] === 200);
verifier("Les étapes du parcours 1 sont dans l'ordre de la visite (1, 4, 7, 8)", ids($r["corps"]) === [1, 4, 7, 8]);

$r = appeler($router, "/api/parcours/9999");
verifier("GET /api/parcours/9999 renvoie 404", $r["statut"] === 404);

$r = appeler($router, "/api/parcours/9999/etapes");
verifier("GET /api/parcours/9999/etapes renvoie 404", $r["statut"] === 404);

// Étapes
echo "<h3>Étapes</h3>";

$json = lireJsonFront("etapes.json");

$r = appeler($router, "/api/etapes");
verifier("GET /api/etapes renvoie 200 et 9 étapes", $r["statut"] === 200 && count($r["corps"]) === 9);
verifier("Chaque étape a les mêmes clés que etapes.json", array_keys($r["corps"][0]) === array_keys($json[0]));
verifier("Les positions sont des nombres", is_numeric($r["corps"][0]["position_x"]) && is_numeric($r["corps"][0]["position_z"]));

$r = appeler($router, "/api/etapes", ["lieu_id" => "3"]);
verifier(
    "?lieu_id=3 ne renvoie que des étapes du lieu 3",
    count($r["corps"]) >= 1 && count(array_filter($r["corps"], fn($e) => $e["lieu_id"] !== 3)) === 0
);

$r = appeler($router, "/api/etapes/8");
verifier("GET /api/etapes/8 renvoie 200", $r["statut"] === 200 && $r["corps"]["id"] === 8);

$r = appeler($router, "/api/etapes/9999");
verifier("GET /api/etapes/9999 renvoie 404", $r["statut"] === 404);

// Œuvres
echo "<h3>Œuvres</h3>";

$json = lireJsonFront("oeuvres.json");

$r = appeler($router, "/api/oeuvres");
verifier("GET /api/oeuvres renvoie 200 et au moins une œuvre", $r["statut"] === 200 && count($r["corps"]) >= 1);
verifier("Chaque œuvre a les mêmes clés que oeuvres.json", array_keys($r["corps"][0]) === array_keys($json[0]));

$r = appeler($router, "/api/oeuvres", ["etape_id" => "8"]);
verifier("?etape_id=8 renvoie l'œuvre 1", ids($r["corps"]) === [1]);

$r = appeler($router, "/api/oeuvres", ["lieu_id" => "3", "etape_id" => "8"]);
verifier("Deux filtres combinés (lieu 3 + étape 8) renvoient l'œuvre 1", ids($r["corps"]) === [1]);

$r = appeler($router, "/api/oeuvres/1");
verifier("GET /api/oeuvres/1 renvoie 200", $r["statut"] === 200);
verifier(
    "L'image de l'œuvre 1 utilise le nouveau chemin assets/img/oeuvres/",
    strpos($r["corps"]["image_url"] ?? "", "assets/img/oeuvres/") === 0
);
verifier(
    "Les accents et les « / » ne sont pas échappés dans le JSON envoyé",
    strpos($r["json"], "Les Nymphéas") !== false && strpos($r["json"], "assets/img/oeuvres/nympheas.webp") !== false
);

$r = appeler($router, "/api/oeuvres/9999");
verifier("GET /api/oeuvres/9999 renvoie 404", $r["statut"] === 404);

// Méthodes, erreurs et sécurité
echo "<h3>Méthodes, erreurs et sécurité</h3>";

$r = appeler($router, "/api/questions", [], "POST");
verifier("POST /api/questions renvoie 405", $r["statut"] === 405);
verifier("La réponse 405 indique les méthodes autorisées (Allow)", ($r["entetes"]["Allow"] ?? "") !== "");

$r = appeler($router, "/api/oeuvres/1", [], "DELETE");
verifier("DELETE /api/oeuvres/1 renvoie 405", $r["statut"] === 405);

$r = appeler($router, "/api/questions", [], "OPTIONS");
verifier("OPTIONS (vérification CORS du navigateur) renvoie 204 sans corps", $r["statut"] === 204 && $r["json"] === null);

$r = appeler($router, "/api/questions", [], "HEAD");
verifier("HEAD /api/questions renvoie 200", $r["statut"] === 200);

$r = appeler($router, "/api/questions/");
verifier("Le « / » final est toléré : /api/questions/ renvoie 200", $r["statut"] === 200);

$r = appeler($router, "/api/inconnu");
verifier("Une route inconnue renvoie 404 avec un message d'erreur", $r["statut"] === 404 && isset($r["corps"]["erreur"]));

$r = appeler($router, "/");
verifier("La racine « / » renvoie 404", $r["statut"] === 404);

// Les utilisateurs et les contributions ne sont pas exposés par cette première version
verifier("/api/utilisateurs n'existe pas", appeler($router, "/api/utilisateurs")["statut"] === 404);
verifier("/api/contributions n'existe pas", appeler($router, "/api/contributions")["statut"] === 404);

// Une tentative d'injection SQL dans l'URL ne casse rien : le paramètre est refusé
$r = appeler($router, "/api/etapes", ["lieu_id" => "1 OR 1=1"]);
verifier("?lieu_id=1 OR 1=1 est refusé (400)", $r["statut"] === 400);

$r = appeler($router, "/api/questions", ["niveau" => "' OR '1'='1"]);
verifier("?niveau=' OR '1'='1 ne renvoie aucune question (liste vide)", $r["statut"] === 200 && $r["corps"] === []);

bilan();
