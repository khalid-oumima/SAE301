<?php
/**
 * Modération des contributions (A2).
 *
 * POST api/admin/moderation.php
 *   id          identifiant de la contribution
 *   action      « valider », « refuser » ou « supprimer »
 *   motif       (facultatif, pour « refuser ») clé d'un motif de refus
 *   csrf_token  jeton fourni par la session de l'administration (A0)
 *               (ou en-tête X-CSRF-Token)
 *
 * Les données peuvent être envoyées en JSON ou en formulaire.
 * Réponse JSON : { success, id, status, message, compteurs }
 * (status vaut « supprimee » après une suppression)
 */

require_once __DIR__ . "/../../../admin/includes/auth.php";
require_once __DIR__ . "/../../../admin/includes/csrf.php";
require_once __DIR__ . "/../../config/Database.php";

$motifs = require __DIR__ . "/../../../admin/includes/moderation_motifs.php";

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");

function repondre(array $donnees, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Allow: POST");
    repondre(["success" => false, "error" => "Méthode non autorisée."], 405);
}

// Seul l'administrateur connecté peut modérer
if (!isAdmin()) {
    repondre(["success" => false, "error" => "Connexion administrateur requise."], 401);
}

// Données envoyées en JSON ou en formulaire
$donnees = $_POST;

if (stripos($_SERVER["CONTENT_TYPE"] ?? "", "application/json") !== false) {
    $json = json_decode((string) file_get_contents("php://input"), true);

    if (!is_array($json)) {
        repondre(["success" => false, "error" => "Le JSON envoyé est invalide."], 400);
    }

    $donnees = $json;
}

// Jeton CSRF : dans le corps ou dans l'en-tête X-CSRF-Token
$jeton = $donnees["csrf_token"] ?? ($_SERVER["HTTP_X_CSRF_TOKEN"] ?? null);

if (!verifyCsrf(is_string($jeton) ? $jeton : null)) {
    repondre([
        "success" => false,
        "error" => "Jeton CSRF invalide. Rechargez la page puis réessayez."
    ], 403);
}

$id = filter_var($donnees["id"] ?? null, FILTER_VALIDATE_INT);
$action = $donnees["action"] ?? "";

$statuts = ["valider" => "approuvee", "refuser" => "refusee", "supprimer" => "supprimee"];

if (!$id || $id < 1) {
    repondre(["success" => false, "error" => "Identifiant de contribution invalide."], 400);
}

if (!is_string($action) || !isset($statuts[$action])) {
    repondre([
        "success" => false,
        "error" => "Action inconnue.",
        "actions_autorisees" => array_keys($statuts)
    ], 400);
}

// Motif de refus : doit faire partie de la liste proposée
$motif = $donnees["motif"] ?? null;

if ($action !== "refuser" || $motif === "" || !is_string($motif)) {
    $motif = null;
}

if ($motif !== null && !isset($motifs[$motif])) {
    repondre(["success" => false, "error" => "Motif de refus inconnu."], 400);
}

try {
    $pdo = Database::getInstance()->getConnection();

    $requete = $pdo->prepare("SELECT id, pseudo FROM contribution WHERE id = :id");
    $requete->execute(["id" => $id]);
    $contribution = $requete->fetch();

    if (!$contribution) {
        repondre(["success" => false, "error" => "Cette contribution n'existe pas."], 404);
    }

    $statut = $statuts[$action];

    if ($action === "supprimer") {
        $pdo->prepare("DELETE FROM contribution WHERE id = :id")->execute(["id" => $id]);
    } else {
        // Le motif n'est conservé que pour un refus
        $maj = $pdo->prepare(
            "UPDATE contribution SET status = :status, refusal_reason = :motif WHERE id = :id"
        );
        $maj->execute(["status" => $statut, "motif" => $motif, "id" => $id]);
    }

    // Compteurs à jour pour les onglets de la page
    $compteurs = ["en_attente" => 0, "approuvee" => 0, "refusee" => 0];

    foreach ($pdo->query("SELECT status, COUNT(*) AS n FROM contribution GROUP BY status") as $ligne) {
        if (isset($compteurs[$ligne["status"]])) {
            $compteurs[$ligne["status"]] = (int) $ligne["n"];
        }
    }

    $auteur = $contribution["pseudo"] !== null && $contribution["pseudo"] !== ""
        ? $contribution["pseudo"]
        : "Visiteur";

    repondre([
        "success" => true,
        "id" => $id,
        "status" => $statut,
        "message" => [
            "approuvee" => "La contribution de " . $auteur . " est validée : elle est visible sur le site.",
            "refusee" => "La contribution de " . $auteur . " est refusée : elle ne sera pas publiée.",
            "supprimee" => "La contribution de " . $auteur . " est supprimée."
        ][$statut],
        "compteurs" => $compteurs
    ]);

} catch (Throwable $e) {
    error_log("Modération : " . $e->getMessage());
    repondre(["success" => false, "error" => "Erreur lors de la modération."], 500);
}
