<?php

require_once __DIR__ . "/../config/Database.php";

class Question
{
    private int $id;
    private int $lieu_id;
    private int $etape_id;
    private string $question;
    private ?string $type;
    private ?string $niveau;
    private array $options;
    private ?string $bonne_reponse;
    private ?string $explication;

    // Constructeur
    public function __construct(
        int $id,
        int $lieu_id,
        int $etape_id,
        string $question,
        ?string $type,
        ?string $niveau,
        array $options,
        ?string $bonne_reponse,
        ?string $explication
    ) {
        $this->id = $id;
        $this->lieu_id = $lieu_id;
        $this->etape_id = $etape_id;
        $this->question = $question;
        $this->type = $type;
        $this->niveau = $niveau;
        $this->options = $options;
        $this->bonne_reponse = $bonne_reponse;
        $this->explication = $explication;
    }

    // Récupérer toutes les questions
    public static function getAll(): array
    {
        return self::selectionner("SELECT * FROM question ORDER BY id");
    }

    // Récupérer les questions d'un niveau ("debutant" ou "expert")
    public static function getByNiveau(string $niveau): array
    {
        return self::selectionner(
            "SELECT * FROM question WHERE niveau = :niveau ORDER BY id",
            ["niveau" => $niveau]
        );
    }

    // Récupérer les questions d'une étape
    public static function getByEtapeId(int $etape_id): array
    {
        return self::selectionner(
            "SELECT * FROM question WHERE etape_id = :etape_id ORDER BY id",
            ["etape_id" => $etape_id]
        );
    }

    // Récupérer les questions d'un lieu
    public static function getByLieuId(int $lieu_id): array
    {
        return self::selectionner(
            "SELECT * FROM question WHERE lieu_id = :lieu_id ORDER BY id",
            ["lieu_id" => $lieu_id]
        );
    }

    // Récupérer une question par son identifiant
    public static function getById(int $id): ?Question
    {
        $questions = self::selectionner(
            "SELECT * FROM question WHERE id = :id",
            ["id" => $id]
        );

        return $questions[0] ?? null;
    }

    // Exécuter une requête SELECT et renvoyer un tableau d'objets Question
    private static function selectionner(string $sql, array $parametres = []): array
    {
        $connexion = Database::getInstance()->getConnection();

        $requete = $connexion->prepare($sql);
        $requete->execute($parametres);

        $questions = [];

        while ($donnees = $requete->fetch()) {
            $questions[] = self::fromArray($donnees);
        }

        return $questions;
    }

    // Transformer une ligne SQL en objet Question
    // La colonne options contient du JSON : on la décode en tableau PHP
    private static function fromArray(array $donnees): Question
    {
        $options = [];

        if ($donnees["options"] !== null) {
            $decodees = json_decode($donnees["options"], true);

            if (is_array($decodees)) {
                $options = $decodees;
            }
        }

        return new Question(
            (int) $donnees["id"],
            (int) $donnees["lieu_id"],
            (int) $donnees["etape_id"],
            $donnees["question"],
            $donnees["type"],
            $donnees["niveau"],
            $options,
            $donnees["bonne_reponse"],
            $donnees["explication"]
        );
    }

    // Vérifier si la réponse donnée est la bonne
    public function estBonneReponse(string $reponse): bool
    {
        return $this->bonne_reponse !== null
            && trim($reponse) === $this->bonne_reponse;
    }

    // Version tableau (même forme que frontend/data/questions.json)
    public function toArray(): array
    {
        return [
            "id" => $this->id,
            "lieu_id" => $this->lieu_id,
            "etape_id" => $this->etape_id,
            "question" => $this->question,
            "type" => $this->type,
            "niveau" => $this->niveau,
            "options" => $this->options,
            "bonne_reponse" => $this->bonne_reponse,
            "explication" => $this->explication
        ];
    }

    // Getters
    public function getId(): int
    {
        return $this->id;
    }

    public function getLieuId(): int
    {
        return $this->lieu_id;
    }

    public function getEtapeId(): int
    {
        return $this->etape_id;
    }

    public function getQuestion(): string
    {
        return $this->question;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function getNiveau(): ?string
    {
        return $this->niveau;
    }

    public function getOptions(): array
    {
        return $this->options;
    }

    public function getBonneReponse(): ?string
    {
        return $this->bonne_reponse;
    }

    public function getExplication(): ?string
    {
        return $this->explication;
    }
}
