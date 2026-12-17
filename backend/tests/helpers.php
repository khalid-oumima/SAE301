<?php

// Petit utilitaire commun aux tests : affiche ✔ ou ✘ pour chaque vérification
// puis un bilan. Aucune bibliothèque nécessaire.

// Le navigateur doit lire la page en UTF-8 (accents et symboles ✔ ✘)
if (PHP_SAPI !== "cli" && !headers_sent()) {
    header("Content-Type: text/html; charset=utf-8");
}

$GLOBALS["tests_total"] = 0;
$GLOBALS["tests_reussis"] = 0;

// Vérifier une condition et afficher le résultat
function verifier(string $libelle, bool $condition): void
{
    $GLOBALS["tests_total"]++;

    if ($condition) {
        $GLOBALS["tests_reussis"]++;
    }

    echo ($condition ? "✔ " : "✘ ")
        . htmlspecialchars($libelle) . "<br>\n";
}

// Vérifier qu'un morceau de code lève bien l'exception attendue
function verifierException(string $libelle, string $classe, callable $action): void
{
    try {
        $action();
        verifier($libelle, false);
    } catch (Throwable $e) {
        verifier($libelle, $e instanceof $classe);
    }
}

// Afficher le bilan de la page de test
function bilan(): void
{
    $reussis = $GLOBALS["tests_reussis"];
    $total = $GLOBALS["tests_total"];

    echo "<p><strong>" . $reussis . " / " . $total
        . " vérifications réussies</strong></p>\n";
}

// Lire un fichier JSON du front (frontend/data/...) pour comparer les formes
function lireJsonFront(string $nom): array
{
    $chemin = __DIR__ . "/../../frontend/data/" . $nom;

    return json_decode(file_get_contents($chemin), true) ?? [];
}
