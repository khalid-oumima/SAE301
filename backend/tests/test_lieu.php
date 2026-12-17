
<?php

require_once __DIR__ . "/../models/Lieu.php";

echo "<h2>Test de la classe Lieu</h2>";

// Récupérer tous les lieux
$lieux = Lieu::getAll();

foreach ($lieux as $lieu) {
    echo "<h3>" . htmlspecialchars($lieu->getName()) . "</h3>";

    echo "<p>";
    echo htmlspecialchars($lieu->getDescription() ?? "");
    echo "</p>";

    echo "<p>Localisation : ";
    echo htmlspecialchars($lieu->getLocation() ?? "");
    echo "</p>";
}

// Tester la récupération par ID
echo "<hr>";

$lieu = Lieu::getById(1);

if ($lieu !== null) {
    echo "Lieu numéro 1 : ";
    echo htmlspecialchars($lieu->getName());
} else {
    echo "Lieu introuvable.";
}
