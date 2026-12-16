
<?php

require_once __DIR__ . "/../config/Database.php";

try {
    $db = Database::getInstance();

    $connexion = $db->getConnection();

    echo "Connexion à MySQL réussie !<br>";

    $requete = $connexion->query("SELECT * FROM lieu");

    $lieux = $requete->fetchAll();

    foreach ($lieux as $lieu) {
        echo $lieu["name"] . "<br>";
    }

} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
