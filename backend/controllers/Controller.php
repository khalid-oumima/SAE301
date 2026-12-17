<?php

require_once __DIR__ . "/../routes/Router.php";

// Outils communs aux contrôleurs : lire les paramètres de l'URL (?lieu_id=2...)
// en les validant, et filtrer les résultats
abstract class Controller
{
    // Entier positif de la query string (?lieu_id=2), ou null s'il est absent
    protected static function entierOptionnel(array $query, string $nom): ?int
    {
        if (!isset($query[$nom]) || $query[$nom] === "") {
            return null;
        }

        $valeur = filter_var(
            $query[$nom],
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($valeur === false) {
            throw new ApiException(
                400,
                "Le paramètre « " . $nom . " » doit être un entier positif."
            );
        }

        return $valeur;
    }

    // Texte de la query string (?niveau=expert), ou null s'il est absent
    protected static function texteOptionnel(array $query, string $nom): ?string
    {
        if (!isset($query[$nom]) || $query[$nom] === "") {
            return null;
        }

        if (!is_string($query[$nom]) || strlen($query[$nom]) > 50) {
            throw new ApiException(
                400,
                "Le paramètre « " . $nom . " » est invalide."
            );
        }

        return $query[$nom];
    }

    // Booléen de la query string (?actifs=1 ou ?actifs=0), ou null s'il est absent
    protected static function booleenOptionnel(array $query, string $nom): ?bool
    {
        if (!isset($query[$nom]) || $query[$nom] === "") {
            return null;
        }

        $valeur = filter_var(
            $query[$nom],
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );

        if ($valeur === null) {
            throw new ApiException(
                400,
                "Le paramètre « " . $nom . " » doit valoir 1 ou 0."
            );
        }

        return $valeur;
    }

    // Transformer une liste d'objets en liste de tableaux (prêts pour le JSON)
    protected static function versTableaux(array $objets): array
    {
        return array_map(fn($objet) => $objet->toArray(), $objets);
    }

    // Garder seulement les lignes dont les champs valent les critères.
    // Un critère à null est ignoré (paramètre absent de l'URL).
    protected static function filtrer(array $lignes, array $criteres): array
    {
        foreach ($criteres as $champ => $valeur) {
            if ($valeur === null) {
                continue;
            }

            $lignes = array_filter(
                $lignes,
                fn($ligne) => $ligne[$champ] === $valeur
            );
        }

        return array_values($lignes);
    }

    // Détail d'un objet, ou erreur 404 s'il n'existe pas
    protected static function detail(?object $objet, string $messageIntrouvable): array
    {
        if ($objet === null) {
            throw new ApiException(404, $messageIntrouvable);
        }

        return $objet->toArray();
    }
}
