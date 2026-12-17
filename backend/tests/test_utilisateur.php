<?php

require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../models/Utilisateur.php";

echo "<h2>Test de la classe Utilisateur</h2>";

// Récupérer tous les utilisateurs
$utilisateurs = Utilisateur::getAll();

verifier("getAll() renvoie au moins un utilisateur", count($utilisateurs) >= 1);

foreach ($utilisateurs as $utilisateur) {
    echo htmlspecialchars($utilisateur->getUsername())
        . " (" . htmlspecialchars($utilisateur->getEmail()) . ")<br>";
}

// Lecture
echo "<h3>Lecture</h3>";

$testUser = Utilisateur::getById(1);

verifier("getById(1) renvoie un utilisateur", $testUser !== null);
verifier(
    "L'utilisateur 1 s'appelle test_user",
    $testUser !== null && $testUser->getUsername() === "test_user"
);
verifier("getById(9999) renvoie null", Utilisateur::getById(9999) === null);

$parEmail = Utilisateur::getByEmail("test@example.com");
verifier(
    "getByEmail() retrouve l'utilisateur 1",
    $parEmail !== null && $parEmail->getId() === 1
);
verifier("getByEmail() renvoie null pour une adresse inconnue", Utilisateur::getByEmail("inconnu@example.com") === null);

// Écriture : tout est fait dans une transaction annulée à la fin,
// la base reste donc exactement comme avant le test
echo "<h3>Création et mot de passe</h3>";

$connexion = Database::getInstance()->getConnection();
$connexion->beginTransaction();

try {
    $nouveau = Utilisateur::creer("eleve_test", "eleve.test@example.com", "motdepasse123");

    verifier("creer() renvoie un utilisateur", $nouveau instanceof Utilisateur);
    verifier("L'utilisateur créé est retrouvable par e-mail", Utilisateur::getByEmail("eleve.test@example.com") !== null);

    // Le mot de passe ne doit jamais être stocké en clair
    $requete = $connexion->prepare("SELECT password_hash FROM utilisateur WHERE id = :id");
    $requete->execute(["id" => $nouveau->getId()]);
    $hash = $requete->fetchColumn();

    verifier("Le mot de passe est stocké haché, pas en clair", $hash !== "motdepasse123" && strlen($hash) >= 60);
    verifier("verifierMotDePasse() accepte le bon mot de passe", $nouveau->verifierMotDePasse("motdepasse123"));
    verifier("verifierMotDePasse() refuse un mauvais mot de passe", !$nouveau->verifierMotDePasse("autre_mot_de_passe"));

    verifierException(
        "creer() avec une adresse e-mail déjà utilisée lève une InvalidArgumentException",
        InvalidArgumentException::class,
        fn() => Utilisateur::creer("autre_nom", "eleve.test@example.com", "motdepasse123")
    );

    verifierException(
        "creer() avec une adresse e-mail invalide lève une InvalidArgumentException",
        InvalidArgumentException::class,
        fn() => Utilisateur::creer("quelquun", "pas-un-email", "motdepasse123")
    );

    verifierException(
        "creer() avec un mot de passe trop court lève une InvalidArgumentException",
        InvalidArgumentException::class,
        fn() => Utilisateur::creer("quelquun", "quelquun@example.com", "court")
    );

    verifierException(
        "creer() avec un nom vide lève une InvalidArgumentException",
        InvalidArgumentException::class,
        fn() => Utilisateur::creer("  ", "quelquun@example.com", "motdepasse123")
    );

    // Version tableau : le hash ne doit jamais sortir de la classe
    $tableau = $nouveau->toArray();

    verifier("toArray() ne contient pas le hash du mot de passe", !array_key_exists("password_hash", $tableau));
    verifier("toArray() contient id, username et email", array_keys($tableau) === ["id", "username", "email"]);
} finally {
    $connexion->rollBack();
}

verifier(
    "Après le test, l'utilisateur de test n'existe plus en base",
    Utilisateur::getByEmail("eleve.test@example.com") === null
);

bilan();
