
<?php

require_once __DIR__ . "/../config/Database.php";

header("Content-Type: application/json; charset=utf-8");

try {
    $db = Database::getInstance()->getConnection();

    $etape = $_GET["etape"] ?? null;

    $sql = "SELECT
                id,
                lieu_id,
                etape_id,
                title,
                artist,
                year_created,
                description_debutant,
                description_expert,
                image_url
            FROM oeuvre";

    $params = [];

    if ($etape !== null && $etape !== "") {
        if (!ctype_digit((string)$etape) || (int)$etape <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "Identifiant d'étape invalide."]);
            exit;
        }

        $sql .= " WHERE etape_id = :etape";
        $params[":etape"] = (int)$etape;
    }

    $sql .= " ORDER BY id ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    $oeuvres = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($oeuvres as &$oeuvre) {
        $oeuvre["id"] = (int)$oeuvre["id"];
        $oeuvre["lieu_id"] = (int)$oeuvre["lieu_id"];
        $oeuvre["etape_id"] = (int)$oeuvre["etape_id"];
        $oeuvre["year_created"] = (int)$oeuvre["year_created"];
    }

    unset($oeuvre);

    echo json_encode(
        $oeuvres,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Erreur lors de la récupération des œuvres."
    ], JSON_UNESCAPED_UNICODE);
}
