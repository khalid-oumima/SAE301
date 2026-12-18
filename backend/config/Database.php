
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
        $dernierProbleme = null;

        // On essaie chaque configuration jusqu'à ce qu'une connexion fonctionne
        foreach (self::configurations() as $config) {
            try {
                $this->connection = new PDO(
                    "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset=utf8mb4",
                    $config['username'],
                    $config['password']
                );

                $this->connection->setAttribute(
                    PDO::ATTR_ERRMODE,
                    PDO::ERRMODE_EXCEPTION
                );

                $this->connection->setAttribute(
                    PDO::ATTR_DEFAULT_FETCH_MODE,
                    PDO::FETCH_ASSOC
                );

                return;
            } catch (PDOException $e) {
                $dernierProbleme = $e;
            }
        }

        throw new RuntimeException(
            "Connexion à la base de données impossible.",
            0,
            $dernierProbleme
        );
    }

    /**
     * Réglages de connexion, du plus précis au plus général.
     * 1. config.local.php s'il existe (non versionné : réglages propres à chaque poste) ;
     * 2. XAMPP / WAMP (root sans mot de passe, port 3306) ;
     * 3. MAMP sur Mac (root / root, port 8889).
     */
    private static function configurations(): array
    {
        $base = [
            'host' => 'localhost',
            'port' => 3306,
            'dbname' => 'sae301',
            'username' => 'root',
            'password' => '',
        ];

        $configs = [];

        $fichierLocal = __DIR__ . '/config.local.php';
        if (is_file($fichierLocal)) {
            $configs[] = array_merge($base, require $fichierLocal);
        }

        $configs[] = $base;
        $configs[] = array_merge($base, ['host' => '127.0.0.1', 'port' => 8889, 'password' => 'root']);
        $configs[] = array_merge($base, ['host' => '127.0.0.1', 'port' => 3306, 'password' => 'root']);

        return $configs;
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
