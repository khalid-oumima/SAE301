<?php

// Table des routes de l'API : une ligne = une URL.
// Ce fichier renvoie le routeur configuré (utilisé par index.php et par les tests).

require_once __DIR__ . "/Router.php";
require_once __DIR__ . "/../controllers/QuestionController.php";
require_once __DIR__ . "/../controllers/ParcoursController.php";
require_once __DIR__ . "/../controllers/EtapeController.php";
require_once __DIR__ . "/../controllers/OeuvreController.php";

$router = new Router();

// Liste de toutes les routes (aide pour les développeurs du front)
$router->get("/api", fn() => $router->decrire(), "Liste des routes disponibles");

// Questions du quiz
$router->get(
    "/api/questions",
    [QuestionController::class, "liste"],
    "Questions du quiz. Filtres : ?niveau=expert ?lieu_id=1 ?etape_id=6"
);
$router->get(
    "/api/questions/{id}",
    [QuestionController::class, "detailQuestion"],
    "Une question"
);

// Parcours de visite
$router->get(
    "/api/parcours",
    [ParcoursController::class, "liste"],
    "Parcours de visite. Filtres : ?actifs=1 ?difficulty=facile"
);
$router->get(
    "/api/parcours/{id}",
    [ParcoursController::class, "detailParcours"],
    "Un parcours, avec la liste ordonnée de ses étapes (etape_ids)"
);
$router->get(
    "/api/parcours/{id}/etapes",
    [ParcoursController::class, "etapes"],
    "Les étapes complètes d'un parcours, dans l'ordre de la visite"
);

// Étapes
$router->get(
    "/api/etapes",
    [EtapeController::class, "liste"],
    "Étapes de la visite. Filtre : ?lieu_id=3"
);
$router->get(
    "/api/etapes/{id}",
    [EtapeController::class, "detailEtape"],
    "Une étape"
);

// Œuvres
$router->get(
    "/api/oeuvres",
    [OeuvreController::class, "liste"],
    "Œuvres. Filtres : ?lieu_id=3 ?etape_id=8"
);
$router->get(
    "/api/oeuvres/{id}",
    [OeuvreController::class, "detailOeuvre"],
    "Une œuvre"
);

return $router;
