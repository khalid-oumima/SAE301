
<?php

require_once __DIR__ . "/../config/Database.php";

header("Content-Type: application/json; charset=utf-8");

try {
    $db = Database::getInstance()->getConnection();

    $sql = "SELECT
                id,
                lieu_id,
                name,
                description,
                ordre,
                position_x,
                position_y,
                position_z
            FROM etape
            ORDER BY lieu_id ASC, ordre ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute();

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
        "error" => "Erreur lors de la récupération des étapes."
    ], JSON_UNESCAPED_UNICODE);
}
