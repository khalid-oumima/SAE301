<?php

require_once __DIR__ . "/../config/Database.php";
require_once __DIR__ . "/Etape.php";

class Parcours
{
    private int $id;
    private string $name;
    private ?string $description;
    private ?string $difficulty;
    private ?int $estimated_duration;
    private bool $is_active;

    // Constructeur
    public function __construct(
        int $id,
        string $name,
        ?string $description,
        ?string $difficulty,
        ?int $estimated_duration,
        bool $is_active
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->difficulty = $difficulty;
        $this->estimated_duration = $estimated_duration;
        $this->is_active = $is_active;
    }

    // Récupérer tous les parcours (ou seulement les parcours actifs)
    public static function getAll(bool $seulementActifs = false): array
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM parcours";

        if ($seulementActifs) {
            $sql .= " WHERE is_active = 1";
        }

        $sql .= " ORDER BY id";

        $requete = $connexion->query($sql);

        $parcours = [];

        while ($donnees = $requete->fetch()) {
            $parcours[] = self::fromArray($donnees);
        }

        return $parcours;
    }

    // Récupérer un parcours par son identifiant
    public static function getById(int $id): ?Parcours
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM parcours WHERE id = :id";

        $requete = $connexion->prepare($sql);
        $requete->execute(["id" => $id]);

        $donnees = $requete->fetch();

        if (!$donnees) {
            return null;
        }

        return self::fromArray($donnees);
    }

    // Identifiants des étapes du parcours, dans l'ordre de la visite
    public function getEtapeIds(): array
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT etape_id FROM parcours_etape
                WHERE parcours_id = :parcours_id
                ORDER BY ordre";

        $requete = $connexion->prepare($sql);
        $requete->execute(["parcours_id" => $this->id]);

        $ids = [];

        while ($donnees = $requete->fetch()) {
            $ids[] = (int) $donnees["etape_id"];
        }

        return $ids;
    }

    // Étapes (objets Etape) du parcours, dans l'ordre de la visite
    public function getEtapes(): array
    {
        $etapes = [];

        foreach ($this->getEtapeIds() as $etape_id) {
            $etape = Etape::getById($etape_id);

            if ($etape !== null) {
                $etapes[] = $etape;
            }
        }

        return $etapes;
    }

    // Transformer une ligne SQL en objet Parcours
    private static function fromArray(array $donnees): Parcours
    {
        return new Parcours(
            (int) $donnees["id"],
            $donnees["name"],
            $donnees["description"],
            $donnees["difficulty"],
            $donnees["estimated_duration"] !== null
                ? (int) $donnees["estimated_duration"]
                : null,
            (bool) ($donnees["is_active"] ?? 1)
        );
    }

    // Version tableau (même forme que frontend/data/parcours.json)
    public function toArray(): array
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "description" => $this->description,
            "difficulty" => $this->difficulty,
            "estimated_duration" => $this->estimated_duration,
            "is_active" => $this->is_active,
            "etape_ids" => $this->getEtapeIds()
        ];
    }

    // Getters
    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getDifficulty(): ?string
    {
        return $this->difficulty;
    }

    public function getEstimatedDuration(): ?int
    {
        return $this->estimated_duration;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }
}
