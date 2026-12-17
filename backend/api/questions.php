
<?php

require_once __DIR__ . "/../config/Database.php";

header("Content-Type: application/json; charset=utf-8");

try {
    // Connexion à la base de données
    $db = Database::getInstance()->getConnection();

    // Récupération des questions
    $sql = "SELECT
                id,
                lieu_id,
                etape_id,
                question,
                type,
                niveau,
                options,
                bonne_reponse,
                explication
            FROM question
            ORDER BY id ASC";

    $stmt = $db->prepare($sql);
    $stmt->execute();

    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Conversion des champs numériques et du tableau options
    foreach ($questions as &$question) {
        $question["id"] = (int) $question["id"];
        $question["lieu_id"] = (int) $question["lieu_id"];
        $question["etape_id"] = (int) $question["etape_id"];

        $question["options"] = json_decode(
            $question["options"],
            true
        );
    }

    unset($question);

    // Réponse JSON directe, comme questions.json
    echo json_encode(
        $questions,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "error" => "Erreur lors de la récupération des questions."
    ], JSON_UNESCAPED_UNICODE);
}
