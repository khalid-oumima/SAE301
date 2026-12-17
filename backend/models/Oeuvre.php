<?php

require_once __DIR__ . "/../config/Database.php";

class Oeuvre
{
    private int $id;
    private int $lieu_id;
    private int $etape_id;
    private string $title;
    private ?string $artist;
    private ?int $year_created;
    private ?string $description_debutant;
    private ?string $description_expert;
    private ?string $image_url;

    // Constructeur
    public function __construct(
        int $id,
        int $lieu_id,
        int $etape_id,
        string $title,
        ?string $artist,
        ?int $year_created,
        ?string $description_debutant,
        ?string $description_expert,
        ?string $image_url
    ) {
        $this->id = $id;
        $this->lieu_id = $lieu_id;
        $this->etape_id = $etape_id;
        $this->title = $title;
        $this->artist = $artist;
        $this->year_created = $year_created;
        $this->description_debutant = $description_debutant;
        $this->description_expert = $description_expert;
        $this->image_url = $image_url;
    }

    // Récupérer toutes les œuvres
    public static function getAll(): array
    {
        return self::selectionner("SELECT * FROM oeuvre ORDER BY id");
    }

    // Récupérer les œuvres d'un lieu
    public static function getByLieuId(int $lieu_id): array
    {
        return self::selectionner(
            "SELECT * FROM oeuvre WHERE lieu_id = :lieu_id ORDER BY id",
            ["lieu_id" => $lieu_id]
        );
    }

    // Récupérer les œuvres d'une étape
    public static function getByEtapeId(int $etape_id): array
    {
        return self::selectionner(
            "SELECT * FROM oeuvre WHERE etape_id = :etape_id ORDER BY id",
            ["etape_id" => $etape_id]
        );
    }

    // Récupérer une œuvre par son identifiant
    public static function getById(int $id): ?Oeuvre
    {
        $oeuvres = self::selectionner(
            "SELECT * FROM oeuvre WHERE id = :id",
            ["id" => $id]
        );

        return $oeuvres[0] ?? null;
    }

    // Exécuter une requête SELECT et renvoyer un tableau d'objets Oeuvre
    private static function selectionner(string $sql, array $parametres = []): array
    {
        $connexion = Database::getInstance()->getConnection();

        $requete = $connexion->prepare($sql);
        $requete->execute($parametres);

        $oeuvres = [];

        while ($donnees = $requete->fetch()) {
            $oeuvres[] = self::fromArray($donnees);
        }

        return $oeuvres;
    }

    // Transformer une ligne SQL en objet Oeuvre
    private static function fromArray(array $donnees): Oeuvre
    {
        return new Oeuvre(
            (int) $donnees["id"],
            (int) $donnees["lieu_id"],
            (int) $donnees["etape_id"],
            $donnees["title"],
            $donnees["artist"],
            $donnees["year_created"] !== null ? (int) $donnees["year_created"] : null,
            $donnees["description_debutant"],
            $donnees["description_expert"],
            $donnees["image_url"]
        );
    }

    // Description adaptée au niveau du visiteur ("debutant" ou "expert")
    // Si la description expert est vide, on retombe sur la version débutant
    public function getDescription(string $niveau = "debutant"): ?string
    {
        if ($niveau === "expert" && !empty($this->description_expert)) {
            return $this->description_expert;
        }

        return $this->description_debutant;
    }

    // Version tableau (même forme que frontend/data/oeuvres.json)
    public function toArray(): array
    {
        return [
            "id" => $this->id,
            "lieu_id" => $this->lieu_id,
            "etape_id" => $this->etape_id,
            "title" => $this->title,
            "artist" => $this->artist,
            "year_created" => $this->year_created,
            "description_debutant" => $this->description_debutant,
            "description_expert" => $this->description_expert,
            "image_url" => $this->image_url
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

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getArtist(): ?string
    {
        return $this->artist;
    }

    public function getYearCreated(): ?int
    {
        return $this->year_created;
    }

    public function getDescriptionDebutant(): ?string
    {
        return $this->description_debutant;
    }

    public function getDescriptionExpert(): ?string
    {
        return $this->description_expert;
    }

    public function getImageUrl(): ?string
    {
        return $this->image_url;
    }
}
