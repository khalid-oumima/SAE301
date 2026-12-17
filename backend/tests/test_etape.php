
<?php

require_once __DIR__ . "/../models/Etape.php";

echo "<h2>Test de la classe Etape</h2>";

// Récupérer toutes les étapes
$etapes = Etape::getAll();

foreach ($etapes as $etape) {
    echo "<h3>" . htmlspecialchars($etape->getName()) . "</h3>";

    echo "Lieu numéro : " . $etape->getLieuId() . "<br>";

    echo "Description : "
        . htmlspecialchars($etape->getDescription() ?? "") . "<br>";

    echo "Ordre : " . $etape->getOrdre() . "<br>";

    echo "Position : "
        . $etape->getPositionX() . ", "
        . $etape->getPositionY() . ", "
        . $etape->getPositionZ() . "<br>";

    echo "<hr>";
}

// Tester les étapes du lieu numéro 1
echo "<h2>Étapes de la maison de Claude Monet</h2>";

$etapesMaison = Etape::getByLieuId(1);

foreach ($etapesMaison as $etape) {
    echo htmlspecialchars($etape->getName()) . "<br>";
}
