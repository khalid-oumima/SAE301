<?php

require_once __DIR__ . "/../config/Database.php";

class Contribution
{
    // Statuts possibles d'une contribution (modération)
    public const STATUTS = ["en_attente", "approuvee", "refusee"];

    private int $id;
    private int $user_id;
    private int $lieu_id;
    private int $etape_id;
    private string $title;
    private string $content;
    private ?string $type;
    private ?string $status;
    private ?string $created_at;

    // Constructeur
    public function __construct(
        int $id,
        int $user_id,
        int $lieu_id,
        int $etape_id,
        string $title,
        string $content,
        ?string $type,
        ?string $status,
        ?string $created_at
    ) {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->lieu_id = $lieu_id;
        $this->etape_id = $etape_id;
        $this->title = $title;
        $this->content = $content;
        $this->type = $type;
        $this->status = $status;
        $this->created_at = $created_at;
    }

    // Récupérer toutes les contributions
    public static function getAll(): array
    {
        return self::selectionner("SELECT * FROM contribution ORDER BY id");
    }

    // Récupérer une contribution par son identifiant
    public static function getById(int $id): ?Contribution
    {
        $contributions = self::selectionner(
            "SELECT * FROM contribution WHERE id = :id",
            ["id" => $id]
        );

        return $contributions[0] ?? null;
    }

    // Récupérer les contributions d'une étape (filtre facultatif sur le statut)
    public static function getByEtapeId(int $etape_id, ?string $status = null): array
    {
        if ($status === null) {
            return self::selectionner(
                "SELECT * FROM contribution WHERE etape_id = :etape_id ORDER BY id",
                ["etape_id" => $etape_id]
            );
        }

        return self::selectionner(
            "SELECT * FROM contribution
             WHERE etape_id = :etape_id AND status = :status
             ORDER BY id",
            ["etape_id" => $etape_id, "status" => $status]
        );
    }

    // Contributions validées d'une étape (onglet « Regards » de la fiche)
    public static function getApprouveesByEtapeId(int $etape_id): array
    {
        return self::getByEtapeId($etape_id, "approuvee");
    }

    // Récupérer les contributions d'un utilisateur
    public static function getByUserId(int $user_id): array
    {
        return self::selectionner(
            "SELECT * FROM contribution WHERE user_id = :user_id ORDER BY id",
            ["user_id" => $user_id]
        );
    }

    // Récupérer les contributions ayant un statut donné (page d'administration)
    public static function getByStatus(string $status): array
    {
        return self::selectionner(
            "SELECT * FROM contribution WHERE status = :status ORDER BY id",
            ["status" => $status]
        );
    }

    // Créer une contribution : elle est toujours « en_attente » jusqu'à modération
    public static function creer(
        int $user_id,
        int $lieu_id,
        int $etape_id,
        string $title,
        string $content,
        ?string $type = null
    ): Contribution {
        $title = trim($title);
        $content = trim($content);

        if ($title === "" || mb_strlen($title) > 200) {
            throw new InvalidArgumentException("Titre invalide (1 à 200 caractères).");
        }

        if ($content === "") {
            throw new InvalidArgumentException("Le contenu ne peut pas être vide.");
        }

        if ($type !== null && mb_strlen($type) > 50) {
            throw new InvalidArgumentException("Type invalide (50 caractères maximum).");
        }

        $connexion = Database::getInstance()->getConnection();

        $sql = "INSERT INTO contribution
                    (user_id, lieu_id, etape_id, title, content, type, status)
                VALUES
                    (:user_id, :lieu_id, :etape_id, :title, :content, :type, 'en_attente')";

        $requete = $connexion->prepare($sql);
        $requete->execute([
            "user_id" => $user_id,
            "lieu_id" => $lieu_id,
            "etape_id" => $etape_id,
            "title" => $title,
            "content" => $content,
            "type" => $type
        ]);

        return self::getById((int) $connexion->lastInsertId());
    }

    // Modérer une contribution : renvoie false si elle n'existe pas
    public static function changerStatut(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUTS, true)) {
            throw new InvalidArgumentException("Statut inconnu : " . $status);
        }

        $connexion = Database::getInstance()->getConnection();

        $sql = "UPDATE contribution SET status = :status WHERE id = :id";

        $requete = $connexion->prepare($sql);
        $requete->execute(["status" => $status, "id" => $id]);

        return self::getById($id) !== null;
    }

    // Supprimer une contribution : renvoie true si une ligne a été supprimée
    public static function supprimer(int $id): bool
    {
        $connexion = Database::getInstance()->getConnection();

        $requete = $connexion->prepare("DELETE FROM contribution WHERE id = :id");
        $requete->execute(["id" => $id]);

        return $requete->rowCount() > 0;
    }

    // Exécuter une requête SELECT et renvoyer un tableau d'objets Contribution
    private static function selectionner(string $sql, array $parametres = []): array
    {
        $connexion = Database::getInstance()->getConnection();

        $requete = $connexion->prepare($sql);
        $requete->execute($parametres);

        $contributions = [];

        while ($donnees = $requete->fetch()) {
            $contributions[] = self::fromArray($donnees);
        }

        return $contributions;
    }

    // Transformer une ligne SQL en objet Contribution
    private static function fromArray(array $donnees): Contribution
    {
        return new Contribution(
            (int) $donnees["id"],
            (int) $donnees["user_id"],
            (int) $donnees["lieu_id"],
            (int) $donnees["etape_id"],
            $donnees["title"],
            $donnees["content"],
            $donnees["type"],
            $donnees["status"],
            $donnees["created_at"]
        );
    }

    // Version tableau (même forme que frontend/data/contributions.json)
    // La date est au format ISO 8601 : « 2026-12-10T14:30:00 »
    public function toArray(): array
    {
        return [
            "id" => $this->id,
            "user_id" => $this->user_id,
            "lieu_id" => $this->lieu_id,
            "etape_id" => $this->etape_id,
            "title" => $this->title,
            "content" => $this->content,
            "type" => $this->type,
            "status" => $this->status,
            "created_at" => $this->created_at !== null
                ? str_replace(" ", "T", $this->created_at)
                : null
        ];
    }

    // Getters
    public function getId(): int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->user_id;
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

    public function getContent(): string
    {
        return $this->content;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }
}
