<?php
/**
 * Première installation de l'administration (à faire une seule fois).
 * - met la base à niveau si besoin (table administrateur, migration A4, tables des visites) ;
 * - crée le compte administrateur unique.
 * Dès qu'un compte existe, cette page renvoie vers la connexion : elle ne peut plus servir.
 */
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/../backend/config/Database.php';

function colonneExiste(PDO $pdo, string $table, string $colonne): bool
{
    $requete = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c'
    );
    $requete->execute(['t' => $table, 'c' => $colonne]);
    return (int) $requete->fetchColumn() > 0;
}

// Exécute un fichier .sql instruction par instruction (une erreur n'est jamais ignorée)
function executerFichier(PDO $pdo, string $nom): void
{
    $sql = file_get_contents(__DIR__ . '/../database/migrations/' . $nom);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*(\R|$)/', $sql) as $instruction) {
        if (trim($instruction) !== '') {
            $pdo->exec($instruction);
        }
    }
}

function mettreBaseANiveau(PDO $pdo): void
{
    executerFichier($pdo, '2026_12_17_create_administrateur.sql');

    // Migration A4 (textes débutant / expert des étapes + lien étape ⇄ œuvre)
    if (!colonneExiste($pdo, 'etape', 'description_debutant')) {
        executerFichier($pdo, '2026_12_18_a4_etapes_relations.sql');
    }

    // Contributions des visiteurs : colonnes ajoutées par Khalid le 17/12 (si la base est plus ancienne)
    if (!colonneExiste($pdo, 'contribution', 'pseudo')) {
        $pdo->exec('ALTER TABLE contribution
            MODIFY user_id INT(11) NULL,
            ADD COLUMN pseudo VARCHAR(80) NULL,
            ADD COLUMN image_path VARCHAR(255) NULL,
            ADD COLUMN author_certified TINYINT(1) NOT NULL DEFAULT 0');
    }

    // Visites enregistrées (bilan, reprise par code, statistiques)
    executerFichier($pdo, '2026_12_18_visites.sql');

    // V11 : niveau, saison et étape courante gardés pour reprendre la visite
    if (!colonneExiste($pdo, 'visite', 'niveau')) {
        executerFichier($pdo, '2026_12_18_v11_reprise.sql');
    }
}

$erreur = '';

$pdo = null;
$dejaInstalle = false;

try {
    $pdo = Database::getInstance()->getConnection();
} catch (Throwable $e) {
    $erreur = 'Connexion à la base impossible. Vérifiez que MAMP est lancé et que la base « sae301 » est importée.';
}

if ($pdo) {
    try {
        mettreBaseANiveau($pdo);
        $dejaInstalle = (int) $pdo->query('SELECT COUNT(*) FROM administrateur')->fetchColumn() > 0;
    } catch (Throwable $e) {
        // Site en local : on affiche le détail pour pouvoir corriger la base dans phpMyAdmin
        $erreur = 'Mise à jour de la base impossible : ' . $e->getMessage();
        $pdo = null;
    }
}

if ($dejaInstalle) {
    header('Location: login.php');
    exit;
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim((string) ($_POST['username'] ?? ''));
    $motDePasse = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirm'] ?? '');

    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $erreur = 'La demande a expiré. Rechargez la page puis réessayez.';
    } elseif ($identifiant === '' || mb_strlen($identifiant) > 100) {
        $erreur = "L'identifiant est obligatoire (100 caractères maximum).";
    } elseif (strlen($motDePasse) < 8) {
        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($motDePasse !== $confirmation) {
        $erreur = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $requete = $pdo->prepare(
            'INSERT INTO administrateur (id, username, password_hash) VALUES (1, :username, :password_hash)'
        );
        $requete->execute([
            'username' => $identifiant,
            'password_hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
        ]);
        header('Location: login.php?installe=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Installation de l'administration</title>
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="login-page">
<main class="login-card">
    <p class="eyebrow">SAE 3.01 · Première installation</p>
    <h1>Créer le compte administrateur</h1>
    <p class="muted">Cette étape ne se fait qu'une fois. Ensuite, vous vous connecterez avec ces identifiants.</p>

    <?php if ($erreur !== ''): ?>
        <p class="alert" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($pdo): ?>
    <form method="post" action="installation.php">
        <?= csrfField() ?>
        <label for="username">Identifiant</label>
        <input id="username" name="username" type="text" maxlength="100" autocomplete="username" required autofocus>

        <label for="password">Mot de passe (8 caractères minimum)</label>
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>

        <label for="password_confirm">Confirmer le mot de passe</label>
        <input id="password_confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password" required>

        <button type="submit">Créer le compte</button>
    </form>
    <?php endif; ?>
</main>
</body>
</html>
