
<?php

require_once __DIR__ . "/../config/Database.php";

class Etape
{
    private int $id;
    private int $lieu_id;
    private string $name;
    private ?string $description;
    private int $ordre;
    private float $position_x;
    private float $position_y;
    private float $position_z;

    // Constructeur
    public function __construct(
        int $id,
        int $lieu_id,
        string $name,
        ?string $description,
        int $ordre,
        float $position_x,
        float $position_y,
        float $position_z
    ) {
        $this->id = $id;
        $this->lieu_id = $lieu_id;
        $this->name = $name;
        $this->description = $description;
        $this->ordre = $ordre;
        $this->position_x = $position_x;
        $this->position_y = $position_y;
        $this->position_z = $position_z;
    }

    // Récupérer toutes les étapes
    public static function getAll(): array
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM etape ORDER BY lieu_id, ordre";
        $requete = $connexion->query($sql);

        $etapes = [];

        while ($donnees = $requete->fetch()) {
            $etapes[] = self::fromArray($donnees);
        }

        return $etapes;
    }

    // Récupérer les étapes d'un lieu
    public static function getByLieuId(int $lieu_id): array
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM etape
                WHERE lieu_id = :lieu_id
                ORDER BY ordre";

        $requete = $connexion->prepare($sql);
        $requete->execute(["lieu_id" => $lieu_id]);

        $etapes = [];

        while ($donnees = $requete->fetch()) {
            $etapes[] = self::fromArray($donnees);
        }

        return $etapes;
    }

    // Récupérer une étape par son identifiant
    public static function getById(int $id): ?Etape
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM etape WHERE id = :id";

        $requete = $connexion->prepare($sql);
        $requete->execute(["id" => $id]);

        $donnees = $requete->fetch();

        if (!$donnees) {
            return null;
        }

        return self::fromArray($donnees);
    }

    // Transformer une ligne SQL en objet Etape
    private static function fromArray(array $donnees): Etape
    {
        return new Etape(
            (int) $donnees["id"],
            (int) $donnees["lieu_id"],
            $donnees["name"],
            $donnees["description"],
            (int) $donnees["ordre"],
            (float) $donnees["position_x"],
            (float) $donnees["position_y"],
            (float) $donnees["position_z"]
        );
    }

    // Version tableau (même forme que frontend/data/etapes.json)
    public function toArray(): array
    {
        return [
            "id" => $this->id,
            "lieu_id" => $this->lieu_id,
            "name" => $this->name,
            "description" => $this->description,
            "ordre" => $this->ordre,
            "position_x" => $this->position_x,
            "position_y" => $this->position_y,
            "position_z" => $this->position_z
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

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getOrdre(): int
    {
        return $this->ordre;
    }

    public function getPositionX(): float
    {
        return $this->position_x;
    }

    public function getPositionY(): float
    {
        return $this->position_y;
    }

    public function getPositionZ(): float
    {
        return $this->position_z;
    }
}
