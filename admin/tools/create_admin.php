<?php
/** Création initiale du compte administrateur. À lancer uniquement en CLI. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../backend/config/Database.php';

fwrite(STDOUT, 'Identifiant administrateur : ');
$username = trim((string) fgets(STDIN));
fwrite(STDOUT, 'Mot de passe (8 caractères minimum) : ');
$password = rtrim((string) fgets(STDIN), "\r\n");

if ($username === '' || strlen($username) > 100 || strlen($password) < 8) {
    fwrite(STDERR, "Identifiant invalide ou mot de passe trop court.\n");
    exit(1);
}

try {
    $pdo = Database::getInstance()->getConnection();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $requete = $pdo->prepare(
        'INSERT INTO administrateur (id, username, password_hash) VALUES (1, :username, :password_hash)'
    );
    $requete->execute(['username' => $username, 'password_hash' => $hash]);
    echo "Compte administrateur créé.\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Création impossible : un compte existe peut-être déjà. Détail : " . $e->getMessage() . "\n");
    exit(1);
}
