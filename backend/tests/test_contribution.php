<?php

require_once __DIR__ . "/helpers.php";
require_once __DIR__ . "/../models/Contribution.php";

echo "<h2>Test de la classe Contribution</h2>";

// Récupérer toutes les contributions
$contributions = Contribution::getAll();

verifier("getAll() renvoie au moins une contribution", count($contributions) >= 1);

foreach ($contributions as $contribution) {
    echo "<h3>" . htmlspecialchars($contribution->getTitle()) . "</h3>";

    echo "<p>" . htmlspecialchars($contribution->getContent()) . "</p>";

    echo "Utilisateur : " . $contribution->getUserId()
        . " · Étape : " . $contribution->getEtapeId()
        . " · Statut : " . htmlspecialchars($contribution->getStatus() ?? "")
        . "<br>";
    echo "<hr>";
}

// Lecture
echo "<h3>Lecture</h3>";

$contribution1 = Contribution::getById(1);

verifier("getById(1) renvoie une contribution", $contribution1 !== null);
verifier(
    "La contribution 1 est approuvée",
    $contribution1 !== null && $contribution1->getStatus() === "approuvee"
);
verifier("getById(9999) renvoie null", Contribution::getById(9999) === null);

$approuvees = Contribution::getApprouveesByEtapeId(8);
verifier(
    "getApprouveesByEtapeId(8) contient la contribution 1",
    count(array_filter($approuvees, fn($c) => $c->getId() === 1)) === 1
);
verifier(
    "getApprouveesByEtapeId() ne renvoie que des contributions approuvées",
    count(array_filter($approuvees, fn($c) => $c->getStatus() !== "approuvee")) === 0
);
verifier(
    "getByStatus('en_attente') ne renvoie que des contributions en attente",
    count(array_filter(
        Contribution::getByStatus("en_attente"),
        fn($c) => $c->getStatus() !== "en_attente"
    )) === 0
);
verifier("getByUserId(1) renvoie au moins une contribution", count(Contribution::getByUserId(1)) >= 1);

// Écriture : tout est fait dans une transaction annulée à la fin,
// la base reste donc exactement comme avant le test
echo "<h3>Création, modération et suppression</h3>";

$connexion = Database::getInstance()->getConnection();
$connexion->beginTransaction();

try {
    $nouvelle = Contribution::creer(1, 3, 8, "Titre de test", "Contenu de test", "commentaire");

    verifier("creer() renvoie une contribution", $nouvelle instanceof Contribution);
    verifier("Une nouvelle contribution est « en_attente »", $nouvelle->getStatus() === "en_attente");
    verifier("La contribution créée est retrouvable par son identifiant", Contribution::getById($nouvelle->getId()) !== null);
    verifier("La date de création est renseignée", $nouvelle->getCreatedAt() !== null);

    verifier("changerStatut(approuvee) réussit", Contribution::changerStatut($nouvelle->getId(), "approuvee"));
    verifier(
        "Le statut a bien été modifié en base",
        Contribution::getById($nouvelle->getId())->getStatus() === "approuvee"
    );
    verifier("changerStatut() sur une contribution inexistante renvoie false", Contribution::changerStatut(9999, "refusee") === false);

    verifierException(
        "changerStatut() avec un statut inconnu lève une InvalidArgumentException",
        InvalidArgumentException::class,
        fn() => Contribution::changerStatut($nouvelle->getId(), "valide")
    );

    verifierException(
        "creer() avec un titre vide lève une InvalidArgumentException",
        InvalidArgumentException::class,
        fn() => Contribution::creer(1, 3, 8, "   ", "Contenu")
    );

    verifierException(
        "creer() avec un contenu vide lève une InvalidArgumentException",
        InvalidArgumentException::class,
        fn() => Contribution::creer(1, 3, 8, "Titre", "")
    );

    // L'étape 1 appartient au lieu 1 : l'associer au lieu 3 doit être refusé par la base
    verifierException(
        "creer() avec une étape qui n'appartient pas au lieu est refusé par la base",
        PDOException::class,
        fn() => Contribution::creer(1, 3, 1, "Titre", "Contenu")
    );

    verifier("supprimer() supprime la contribution", Contribution::supprimer($nouvelle->getId()));
    verifier("La contribution supprimée n'existe plus", Contribution::getById($nouvelle->getId()) === null);
    verifier("supprimer() sur une contribution inexistante renvoie false", Contribution::supprimer(9999) === false);
} finally {
    $connexion->rollBack();
}

// Forme du tableau renvoyé : identique à frontend/data/contributions.json
echo "<h3>Forme du tableau (toArray)</h3>";

$json = lireJsonFront("contributions.json");

if ($contribution1 !== null && count($json) > 0) {
    $tableau = $contribution1->toArray();

    verifier(
        "toArray() a les mêmes clés que contributions.json",
        array_keys($tableau) === array_keys($json[0])
    );
    verifier(
        "La date de toArray() est au format ISO (avec un T)",
        strpos($tableau["created_at"], "T") === 10
    );
}

bilan();
