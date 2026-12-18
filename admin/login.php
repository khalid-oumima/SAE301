<?php
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/../backend/config/Database.php';

if (isAdmin()) {
    header('Location: index.php');
    exit;
}

// Aucun compte administrateur encore créé : on passe par la première installation
try {
    $nbAdmins = (int) Database::getInstance()->getConnection()
        ->query('SELECT COUNT(*) FROM administrateur')->fetchColumn();
} catch (Throwable $e) {
    $nbAdmins = 0;
}
if ($nbAdmins === 0) {
    header('Location: installation.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        $erreur = 'La demande a expiré. Rechargez la page puis réessayez.';
    } else {
        $identifiantBrut = $_POST['username'] ?? '';
        $motDePasse = $_POST['password'] ?? '';
        $identifiant = is_string($identifiantBrut) ? trim($identifiantBrut) : '';
        $motDePasse = is_string($motDePasse) ? $motDePasse : '';

        try {
            $pdo = Database::getInstance()->getConnection();
            $requete = $pdo->prepare(
                'SELECT id, username, password_hash FROM administrateur WHERE id = 1 AND username = :username LIMIT 1'
            );
            $requete->execute(['username' => $identifiant]);
            $admin = $requete->fetch(PDO::FETCH_ASSOC);

            // Même message si le nom d'utilisateur ou le mot de passe est incorrect.
            if ($admin && password_verify($motDePasse, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                // Nouveau jeton après authentification.
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            }

            $erreur = 'Identifiant ou mot de passe incorrect.';
        } catch (Throwable $e) {
            error_log('Erreur de connexion admin : ' . $e->getMessage());
            $erreur = 'Connexion impossible pour le moment. Réessayez plus tard.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion administration</title>
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="login-page">
<main class="login-card">
    <p class="eyebrow">SAE 3.01 · Administration</p>
    <h1>Connexion</h1>
    <p class="muted">Connectez-vous pour accéder à l'espace d'administration.</p>

    <?php if (isset($_GET['installe'])): ?>
        <p class="notice notice-success" role="status">Compte créé. Vous pouvez vous connecter.</p>
    <?php endif; ?>

    <?php if ($erreur !== ''): ?>
        <p class="alert" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <?= csrfField() ?>
        <label for="username">Identifiant</label>
        <input id="username" name="username" type="text" maxlength="100" autocomplete="username" required autofocus>

        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>

        <button type="submit">Se connecter</button>
    </form>
    <p><a href="../frontend/index.html">← Retour au site</a></p>
</main>
</body>
</html>
