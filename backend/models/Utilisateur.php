<?php

require_once __DIR__ . "/../config/Database.php";

class Utilisateur
{
    private int $id;
    private string $username;
    private string $email;
    private string $password_hash;

    // Constructeur
    public function __construct(
        int $id,
        string $username,
        string $email,
        string $password_hash
    ) {
        $this->id = $id;
        $this->username = $username;
        $this->email = $email;
        $this->password_hash = $password_hash;
    }

    // Récupérer tous les utilisateurs
    public static function getAll(): array
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM utilisateur ORDER BY id";
        $requete = $connexion->query($sql);

        $utilisateurs = [];

        while ($donnees = $requete->fetch()) {
            $utilisateurs[] = self::fromArray($donnees);
        }

        return $utilisateurs;
    }

    // Récupérer un utilisateur par son identifiant
    public static function getById(int $id): ?Utilisateur
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM utilisateur WHERE id = :id";

        $requete = $connexion->prepare($sql);
        $requete->execute(["id" => $id]);

        $donnees = $requete->fetch();

        if (!$donnees) {
            return null;
        }

        return self::fromArray($donnees);
    }

    // Récupérer un utilisateur par son adresse e-mail
    public static function getByEmail(string $email): ?Utilisateur
    {
        $connexion = Database::getInstance()->getConnection();

        $sql = "SELECT * FROM utilisateur WHERE email = :email";

        $requete = $connexion->prepare($sql);
        $requete->execute(["email" => trim($email)]);

        $donnees = $requete->fetch();

        if (!$donnees) {
            return null;
        }

        return self::fromArray($donnees);
    }

    // Créer un utilisateur : le mot de passe est haché avant l'enregistrement
    public static function creer(
        string $username,
        string $email,
        string $motDePasse
    ): Utilisateur {
        $username = trim($username);
        $email = trim($email);

        if ($username === "" || mb_strlen($username) > 100) {
            throw new InvalidArgumentException(
                "Nom d'utilisateur invalide (1 à 100 caractères)."
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            throw new InvalidArgumentException("Adresse e-mail invalide.");
        }

        if (mb_strlen($motDePasse) < 8) {
            throw new InvalidArgumentException(
                "Le mot de passe doit contenir au moins 8 caractères."
            );
        }

        if (self::getByEmail($email) !== null) {
            throw new InvalidArgumentException(
                "Cette adresse e-mail est déjà utilisée."
            );
        }

        $connexion = Database::getInstance()->getConnection();

        $sql = "INSERT INTO utilisateur (username, email, password_hash)
                VALUES (:username, :email, :password_hash)";

        $requete = $connexion->prepare($sql);
        $requete->execute([
            "username" => $username,
            "email" => $email,
            "password_hash" => password_hash($motDePasse, PASSWORD_DEFAULT)
        ]);

        return self::getById((int) $connexion->lastInsertId());
    }

    // Vérifier un mot de passe saisi par rapport au hash enregistré
    public function verifierMotDePasse(string $motDePasse): bool
    {
        return password_verify($motDePasse, $this->password_hash);
    }

    // Transformer une ligne SQL en objet Utilisateur
    private static function fromArray(array $donnees): Utilisateur
    {
        return new Utilisateur(
            (int) $donnees["id"],
            $donnees["username"],
            $donnees["email"],
            $donnees["password_hash"]
        );
    }

    // Version tableau (pour json_encode) : le hash n'est jamais exposé
    public function toArray(): array
    {
        return [
            "id" => $this->id,
            "username" => $this->username,
            "email" => $this->email
        ];
    }

    // Getters (pas de getter pour le hash du mot de passe)
    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }
}
