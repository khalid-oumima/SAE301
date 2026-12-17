<?php

require_once __DIR__ . "/Controller.php";
require_once __DIR__ . "/../models/Oeuvre.php";

class OeuvreController extends Controller
{
    // GET /api/oeuvres
    // Filtres possibles : ?lieu_id=3  ?etape_id=8
    public static function liste(array $parametres, array $query): array
    {
        $criteres = [
            "lieu_id" => self::entierOptionnel($query, "lieu_id"),
            "etape_id" => self::entierOptionnel($query, "etape_id")
        ];

        return self::filtrer(self::versTableaux(Oeuvre::getAll()), $criteres);
    }

    // GET /api/oeuvres/{id}
    public static function detailOeuvre(array $parametres, array $query): array
    {
        return self::detail(
            Oeuvre::getById($parametres["id"]),
            "Œuvre introuvable."
        );
    }
}
