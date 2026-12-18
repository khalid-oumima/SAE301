# Administration (A0)

## Installation

1. Importer `database/migrations/2026_12_17_create_administrateur.sql` dans la base `sae301`.
2. Depuis un terminal, à la racine du projet, créer le compte unique :
   `php admin/tools/create_admin.php`
3. Ouvrir `http://localhost/SAE301/admin/` (adapter le chemin au nom du dossier local).

Le compte est créé avec `password_hash()`. Le script de création fonctionne uniquement en ligne de commande et ne peut pas être exécuté depuis le navigateur.

## Fonctions à réutiliser pour A2 (modération)

```php
require_once __DIR__ . '/../admin/includes/auth.php';
require_once __DIR__ . '/../admin/includes/csrf.php';

requireAdmin();                 // bloque l'accès si aucun administrateur n'est connecté
$token = csrfToken();            // génère/récupère le jeton de la session
if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Requête refusée.');
}
// Dans le formulaire HTML : echo csrfField();
```

Tous les formulaires qui modifient des données doivent envoyer `csrf_token` en POST et vérifier le jeton avant toute modification.
