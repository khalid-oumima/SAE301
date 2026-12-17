
<?php

require_once __DIR__ . "/../config/Database.php";

header("Content-Type: application/json; charset=utf-8");

function repondreVisite($donnees, $code = 200) {
    http_response_code($code);
    echo json_encode(
        $donnees,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    repondreVisite(["error" => "Méthode non autorisée."], 405);
}

try {
    $donnees = json_decode(file_get_contents("php://input"), true);

    if (!is_array($donnees)) {
        repondreVisite(["error" => "Corps JSON invalide."], 400);
    }

    $etapesIds = $donnees["etapes_ids"] ?? [];
    $parcoursId = $donnees["parcours_id"] ?? null;

    if (!is_array($etapesIds) || count($etapesIds) === 0) {
        repondreVisite(["error" => "La liste des étapes est obligatoire."], 400);
    }

    if (count($etapesIds) > 100) {
        repondreVisite(["error" => "Trop d'étapes dans la visite."], 400);
    }

    foreach ($etapesIds as $id) {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int)$id <= 0) {
            repondreVisite(["error" => "Un identifiant d'étape est invalide."], 400);
        }
    }

    $etapesIds = array_map("intval", $etapesIds);

    if (count(array_unique($etapesIds)) !== count($etapesIds)) {
        repondreVisite(["error" => "La liste contient des étapes en double."], 400);
    }

    if ($parcoursId !== null) {
        $parcoursId = filter_var($parcoursId, FILTER_VALIDATE_INT);

        if (!$parcoursId || $parcoursId <= 0) {
            repondreVisite(["error" => "Identifiant de parcours invalide."], 400);
        }
    }

    $db = Database::getInstance()->getConnection();
    $db->beginTransaction();

    // Générer un code de sauvegarde unique.
    do {
        $code = strtoupper(bin2hex(random_bytes(5)));

        $check = $db->prepare(
            "SELECT id FROM visite WHERE code_sauvegarde = :code"
        );

        $check->execute([":code" => $code]);

    } while ($check->fetch());

    // Créer la visite.
    $stmt = $db->prepare(
        "INSERT INTO visite (code_sauvegarde, parcours_id)
         VALUES (:code, :parcours)"
    );

    $stmt->execute([
        ":code" => $code,
        ":parcours" => $parcoursId
    ]);

    $visiteId = (int)$db->lastInsertId();

    // Ajouter les étapes dans l'ordre reçu.
    $insertEtape = $db->prepare(
        "INSERT INTO visite_etape (visite_id, etape_id, ordre)
         VALUES (:visite, :etape, :ordre)"
    );

    foreach ($etapesIds as $index => $etapeId) {
        $insertEtape->execute([
            ":visite" => $visiteId,
            ":etape" => $etapeId,
            ":ordre" => $index + 1
        ]);
    }

    $db->commit();

    repondreVisite([
        "message" => "Visite sauvegardée.",
        "id" => $visiteId,
        "code_sauvegarde" => $code,
        "etapes_ids" => $etapesIds
    ], 201);

} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }

    repondreVisite([
        "error" => "Erreur lors de la sauvegarde de la visite."
    ], 500);
}
