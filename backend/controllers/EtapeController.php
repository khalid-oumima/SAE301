<?php

require_once __DIR__ . "/Controller.php";
require_once __DIR__ . "/../models/Etape.php";

class EtapeController extends Controller
{
    // GET /api/etapes
    // Filtre possible : ?lieu_id=3
    public static function liste(array $parametres, array $query): array
    {
        $criteres = [
            "lieu_id" => self::entierOptionnel($query, "lieu_id")
        ];

        return self::filtrer(self::versTableaux(Etape::getAll()), $criteres);
    }

    // GET /api/etapes/{id}
    public static function detailEtape(array $parametres, array $query): array
    {
        return self::detail(
            Etape::getById($parametres["id"]),
            "Étape introuvable."
        );
    }
}
