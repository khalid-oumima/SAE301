<?php

// Erreur « prévue » de l'API : un code HTTP (404, 400...) et un message pour le visiteur
class ApiException extends Exception
{
    private int $statut;
    private array $entetes;

    public function __construct(int $statut, string $message, array $entetes = [])
    {
        parent::__construct($message);

        $this->statut = $statut;
        $this->entetes = $entetes;
    }

    public function getStatut(): int
    {
        return $this->statut;
    }

    public function getEntetes(): array
    {
        return $this->entetes;
    }
}

// Petit routeur : associe une URL (« /api/parcours/{id}/etapes ») à une fonction.
// Les paramètres entre accolades sont toujours des entiers positifs.
class Router
{
    private array $routes = [];

    // Déclarer une route accessible en GET
    public function get(string $modele, callable $action, string $description = ""): void
    {
        // "/api/parcours/{id}/etapes" devient une expression régulière
        $regex = "#^" . preg_replace('#\{(\w+)\}#', '(?P<$1>\d{1,9})', $modele) . "$#";

        $this->routes[] = [
            "modele" => $modele,
            "regex" => $regex,
            "action" => $action,
            "description" => $description
        ];
    }

    // Liste des routes déclarées (renvoyée par GET /api)
    public function decrire(): array
    {
        $liste = [];

        foreach ($this->routes as $route) {
            $liste[] = [
                "methode" => "GET",
                "chemin" => $route["modele"],
                "description" => $route["description"]
            ];
        }

        return ["routes" => $liste];
    }

    // Trouver la route correspondant à la requête et fabriquer la réponse.
    // Renvoie [code HTTP, corps JSON (ou null), en-têtes supplémentaires].
    // Cette méthode n'écrit rien à l'écran : c'est index.php qui envoie la réponse.
    public function resoudre(string $methode, string $chemin, array $query = []): array
    {
        $methode = strtoupper($methode);

        // HEAD = GET sans le corps (index.php retire le corps)
        if ($methode === "HEAD") {
            $methode = "GET";
        }

        $chemin = "/" . trim($chemin, "/");

        try {
            // Requête de vérification envoyée par le navigateur avant un appel d'un autre site
            if ($methode === "OPTIONS") {
                return [204, null, ["Allow" => "GET, HEAD, OPTIONS"]];
            }

            foreach ($this->routes as $route) {
                if (preg_match($route["regex"], $chemin, $trouve) !== 1) {
                    continue;
                }

                // L'URL existe mais pas avec cette méthode (POST, DELETE...)
                if ($methode !== "GET") {
                    throw new ApiException(
                        405,
                        "Méthode non autorisée : cette route accepte seulement GET.",
                        ["Allow" => "GET, HEAD, OPTIONS"]
                    );
                }

                // Paramètres de l'URL (« id ») convertis en entiers
                $parametres = [];

                foreach ($trouve as $nom => $valeur) {
                    if (is_string($nom)) {
                        $parametres[$nom] = (int) $valeur;
                    }
                }

                $donnees = call_user_func($route["action"], $parametres, $query);

                return [200, self::encoder($donnees), []];
            }

            throw new ApiException(404, "Route introuvable.");
        } catch (ApiException $e) {
            return [
                $e->getStatut(),
                self::encoder(["erreur" => $e->getMessage()]),
                $e->getEntetes()
            ];
        } catch (Throwable $e) {
            // Erreur imprévue (base de données arrêtée, bug...) :
            // le détail va dans le journal PHP, jamais dans la réponse
            error_log("[API] " . get_class($e) . " : " . $e->getMessage());

            return [500, self::encoder(["erreur" => "Erreur interne du serveur."]), []];
        }
    }

    // Transformer des données PHP en JSON (accents et « / » conservés tels quels)
    public static function encoder($donnees): string
    {
        return json_encode(
            $donnees,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }

    // Retrouver le chemin de l'API à partir de l'URL demandée :
    //   /SAE301/backend/api/questions?niveau=expert  ->  /api/questions
    //   /SAE301/backend/index.php/api/questions      ->  /api/questions (sans mod_rewrite)
    public static function cheminDepuisRequete(string $requestUri, string $scriptName): string
    {
        $chemin = parse_url($requestUri, PHP_URL_PATH);

        if (!is_string($chemin)) {
            $chemin = "/";
        }

        $chemin = rawurldecode($chemin);

        // On retire le dossier de l'application (« /SAE301/backend »)
        $dossier = rtrim(str_replace("\\", "/", dirname($scriptName)), "/");

        if ($dossier !== "") {
            if ($chemin === $dossier) {
                $chemin = "/";
            } elseif (strpos($chemin, $dossier . "/") === 0) {
                $chemin = substr($chemin, strlen($dossier));
            }
        }

        // Sans mod_rewrite, l'URL contient aussi « /index.php »
        if ($chemin === "/index.php") {
            $chemin = "/";
        } elseif (strpos($chemin, "/index.php/") === 0) {
            $chemin = substr($chemin, strlen("/index.php"));
        }

        return "/" . trim($chemin, "/");
    }
}
