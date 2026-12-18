
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Réponse JSON
function repondre($donnees, $code = 200) {
    http_response_code($code);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

// Gestion des requêtes OPTIONS
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

// Connexion à la base de données
require_once __DIR__ . "/connexion.php";

// Vérifier la connexion
if (!isset($pdo)) {
    repondre(["error" => "Connexion à la base de données introuvable."], 500);
}

// --------------------------------------------------
// GET : récupérer les contributions publiées
// Seules les contributions validées par l'administrateur (modération A2)
// sont renvoyées : le site public n'affiche jamais les autres.
// --------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    try {
        $sql = "
            SELECT
                id,
                user_id,
                pseudo,
                lieu_id,
                etape_id,
                title,
                content,
                type,
                status,
                image_path,
                author_certified,
                created_at
            FROM contribution
            WHERE status = 'approuvee'
            ORDER BY created_at DESC
        ";

        $stmt = $pdo->query($sql);
        $contributions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        repondre([
            "success" => true,
            "contributions" => $contributions
        ]);

    } catch (PDOException $e) {
        repondre([
            "error" => "Erreur lors de la récupération des contributions.",
            "details" => $e->getMessage()
        ], 500);
    }
}

// --------------------------------------------------
// POST : ajouter une contribution
// --------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Récupération des données envoyées par Postman
    $contentType = $_SERVER["CONTENT_TYPE"] ?? "";

    if (stripos($contentType, "application/json") !== false) {

        $contenu = file_get_contents("php://input");
        $donnees = json_decode($contenu, true);

        if (!is_array($donnees)) {
            repondre(["error" => "Le JSON envoyé est invalide."], 400);
        }

    } else {
        $donnees = $_POST;
    }

    // Récupération des champs
    $pseudo = trim($donnees["pseudo"] ?? "");
    $lieu_id = $donnees["lieu_id"] ?? null;
    $etape_id = $donnees["etape_id"] ?? null;
    $type = trim($donnees["type"] ?? "");
    $title = trim($donnees["title"] ?? "");
    $content = trim($donnees["content"] ?? "");

    // Validation du pseudo
    if ($pseudo === "" || mb_strlen($pseudo) > 80) {
        repondre([
            "error" => "Le pseudo est obligatoire et limité à 80 caractères."
        ], 400);
    }

    // Validation du lieu
    if (!filter_var($lieu_id, FILTER_VALIDATE_INT) || $lieu_id <= 0) {
        repondre(["error" => "L'identifiant du lieu est invalide."], 400);
    }

    // Validation de l'étape
    if (!filter_var($etape_id, FILTER_VALIDATE_INT) || $etape_id <= 0) {
        repondre(["error" => "L'identifiant de l'étape est invalide."], 400);
    }

    // Validation du type
    $typesAutorises = ["anecdote", "commentaire", "photo", "information"];

    if (!in_array($type, $typesAutorises, true)) {
        repondre([
            "error" => "Le type de contribution est invalide.",
            "types_autorises" => $typesAutorises
        ], 400);
    }

    // Validation du titre
    if ($title === "") {
        repondre(["error" => "Le titre est obligatoire."], 400);
    }

    // Validation du contenu
    if ($content === "") {
        repondre(["error" => "Le contenu est obligatoire."], 400);
    }

    // Vérifier que le lieu existe
    try {
        $stmt = $pdo->prepare("SELECT id FROM lieu WHERE id = ?");
        $stmt->execute([$lieu_id]);

        if (!$stmt->fetch()) {
            repondre(["error" => "Ce lieu n'existe pas."], 404);
        }

        // Vérifier que l'étape appartient au lieu
        $stmt = $pdo->prepare(
            "SELECT id FROM etape WHERE id = ? AND lieu_id = ?"
        );
        $stmt->execute([$etape_id, $lieu_id]);

        if (!$stmt->fetch()) {
            repondre([
                "error" => "Cette étape n'existe pas ou n'appartient pas à ce lieu."
            ], 404);
        }

        // Enregistrer la contribution
        $sql = "
            INSERT INTO contribution
            (
                user_id,
                pseudo,
                lieu_id,
                etape_id,
                title,
                content,
                type,
                status,
                image_path,
                author_certified,
                created_at
            )
            VALUES
            (
                NULL,
                :pseudo,
                :lieu_id,
                :etape_id,
                :title,
                :content,
                :type,
                'en_attente',
                NULL,
                0,
                NOW()
            )
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":pseudo" => $pseudo,
            ":lieu_id" => $lieu_id,
            ":etape_id" => $etape_id,
            ":title" => $title,
            ":content" => $content,
            ":type" => $type
        ]);

        repondre([
            "success" => true,
            "message" => "Contribution enregistrée.",
            "id" => $pdo->lastInsertId(),
            "status" => "en_attente"
        ], 201);

    } catch (PDOException $e) {
        repondre([
            "error" => "Erreur lors de l'enregistrement de la contribution.",
            "details" => $e->getMessage()
        ], 500);
    }
}

// --------------------------------------------------
// Méthode non autorisée
// --------------------------------------------------

repondre([
    "error" => "Méthode HTTP non autorisée."
], 405);

?>
