<?php

require_once __DIR__ . "/Controller.php";
require_once __DIR__ . "/../models/Question.php";

class QuestionController extends Controller
{
    // GET /api/questions
    // Filtres possibles : ?niveau=expert  ?lieu_id=1  ?etape_id=6
    public static function liste(array $parametres, array $query): array
    {
        $criteres = [
            "niveau" => self::texteOptionnel($query, "niveau"),
            "lieu_id" => self::entierOptionnel($query, "lieu_id"),
            "etape_id" => self::entierOptionnel($query, "etape_id")
        ];

        return self::filtrer(self::versTableaux(Question::getAll()), $criteres);
    }

    // GET /api/questions/{id}
    public static function detailQuestion(array $parametres, array $query): array
    {
        return self::detail(
            Question::getById($parametres["id"]),
            "Question introuvable."
        );
    }
}
