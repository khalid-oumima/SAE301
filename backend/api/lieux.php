
<?php

require_once __DIR__ . "/../config/Database.php";

header("Content-Type: application/json; charset=utf-8");

try {
    $lieuId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

    if (!$lieuId || $lieuId <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "Identifiant du lieu invalide."]);
        exit;
    }

    $db = Database::getInstance()->getConnection();

    $stmt = $db->prepare(
        "SELECT
            id,
            lieu_id,
            name,
            description,
            ordre,
            position_x,
            position_y,
            position_z
         FROM etape
         WHERE lieu_id = :lieu_id
         ORDER BY ordre ASC"
    );

    $stmt->execute([":lieu_id" => $lieuId]);

    $etapes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($etapes as &$etape) {
        $etape["id"] = (int)$etape["id"];
        $etape["lieu_id"] = (int)$etape["lieu_id"];
        $etape["ordre"] = (int)$etape["ordre"];
        $etape["position_x"] = (float)$etape["position_x"];
        $etape["position_y"] = (float)$etape["position_y"];
        $etape["position_z"] = (float)$etape["position_z"];
    }

    unset($etape);

    echo json_encode(
        $etapes,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Erreur lors de la récupération des étapes du lieu."
    ], JSON_UNESCAPED_UNICODE);
}
