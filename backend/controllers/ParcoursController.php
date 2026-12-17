<?php

require_once __DIR__ . "/Controller.php";
require_once __DIR__ . "/../models/Parcours.php";

class ParcoursController extends Controller
{
    // GET /api/parcours
    // Filtres possibles : ?actifs=1 (ou 0)  ?difficulty=facile
    public static function liste(array $parametres, array $query): array
    {
        $criteres = [
            "is_active" => self::booleenOptionnel($query, "actifs"),
            "difficulty" => self::texteOptionnel($query, "difficulty")
        ];

        return self::filtrer(self::versTableaux(Parcours::getAll()), $criteres);
    }

    // GET /api/parcours/{id}
    // Le parcours contient la liste ordonnée de ses étapes dans « etape_ids »
    public static function detailParcours(array $parametres, array $query): array
    {
        return self::detail(
            Parcours::getById($parametres["id"]),
            "Parcours introuvable."
        );
    }

    // GET /api/parcours/{id}/etapes
    // Les étapes complètes du parcours, dans l'ordre de la visite
    public static function etapes(array $parametres, array $query): array
    {
        $parcours = Parcours::getById($parametres["id"]);

        if ($parcours === null) {
            throw new ApiException(404, "Parcours introuvable.");
        }

        return self::versTableaux($parcours->getEtapes());
    }
}
