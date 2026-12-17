
<?php

require_once __DIR__ . "/../config/Database.php";

class Lieu
{
    private int $id;
    private string $name;
    private ?string $description;
    private ?string $location;
    private ?string $model_3d;
    private ?string $image_url;

    // Constructeur
    public function __construct(
        int $id,
        string $name,
        ?string $description,
        ?string $location,
        ?string $model_3d,
        ?string $image_url
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->location = $location;
        $this->model_3d = $model_3d;
        $this->image_url = $image_url;
    }

    // Récupérer tous les lieux
    public static function getAll(): array
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM lieu ORDER BY id";
        $requete = $connexion->query($sql);

        $lieux = [];

        while ($donnees = $requete->fetch()) {
            $lieux[] = new Lieu(
                (int) $donnees["id"],
                $donnees["name"],
                $donnees["description"],
                $donnees["location"],
                $donnees["model_3d"],
                $donnees["image_url"]
            );
        }

        return $lieux;
    }

    // Récupérer un lieu par son identifiant
    public static function getById(int $id): ?Lieu
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM lieu WHERE id = :id";

        $requete = $connexion->prepare($sql);
        $requete->execute(["id" => $id]);

        $donnees = $requete->fetch();

        if (!$donnees) {
            return null;
        }

        return new Lieu(
            (int) $donnees["id"],
            $donnees["name"],
            $donnees["description"],
            $donnees["location"],
            $donnees["model_3d"],
            $donnees["image_url"]
        );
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

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function getModel3d(): ?string
    {
        return $this->model_3d;
    }

    public function getImageUrl(): ?string
    {
        return $this->image_url;
    }
}
