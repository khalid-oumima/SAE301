
<?php

class Database
{
    // Instance unique de la classe
    private static ?Database $instance = null;

    // Connexion PDO
    private PDO $connection;

    // Constructeur privé : empêche la création directe
    private function __construct()
    {
        $host = "localhost";
        $dbname = "sae301";
        $username = "root";
        $password = "";

        try {
            $this->connection = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password
            );

            $this->connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->connection->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {
            throw new RuntimeException(
                "Connexion à la base de données impossible.",
                0,
                $e
            );
        }
    }

    // Récupère l'instance unique
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }

        return self::$instance;
    }

    // Retourne la connexion PDO
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    // Empêche le clonage
    private function __clone() {}

    // Empêche la désérialisation
    public function __wakeup(): void
    {
        throw new RuntimeException(
            "Impossible de désérialiser Database."
        );
    }
}
