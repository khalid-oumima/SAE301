
<?php

require_once __DIR__ . "/../config/Database.php";

header("Content-Type: application/json; charset=utf-8");

try {
    $db = Database::getInstance()->getConnection();

    $niveau = $_GET["niveau"] ?? null;
    $duree = $_GET["duree"] ?? null;

    $sql = "SELECT id, name, description, difficulty,
                   estimated_duration, is_active
            FROM parcours
            WHERE is_active = 1";

    $params = [];

    if ($niveau !== null && $niveau !== "") {
        $sql .= " AND difficulty = :niveau";
        $params[":niveau"] = $niveau;
    }

    // duree correspond à une durée maximale en minutes
    if ($duree !== null && $duree !== "") {
        if (!is_numeric($duree) || (int)$duree <= 0) {
            http_response_code(400);
            echo json_encode(["error" => "Durée invalide."]);
            exit;
        }

        $sql .= " AND estimated_duration <= :duree";
        $params[":duree"] = (int)$duree;
    }

    $sql .= " ORDER BY id ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    $parcours = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($parcours as &$p) {
        $p["id"] = (int)$p["id"];
        $p["estimated_duration"] = (int)$p["estimated_duration"];
        $p["is_active"] = (bool)$p["is_active"];

        $etapesStmt = $db->prepare(
            "SELECT etape_id
             FROM parcours_etape
             WHERE parcours_id = :id
             ORDER BY ordre ASC"
        );

        $etapesStmt->execute([":id" => $p["id"]]);

        $p["etape_ids"] = array_map(
            "intval",
            $etapesStmt->fetchAll(PDO::FETCH_COLUMN)
        );
    }

    unset($p);

    echo json_encode(
        $parcours,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Erreur lors de la récupération des parcours."
    ], JSON_UNESCAPED_UNICODE);
}
