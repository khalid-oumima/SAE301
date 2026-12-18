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

## Modération des contributions (A2)

- Page : `admin/moderation.php` (accessible une fois connecté). Liste filtrable par statut
  (en attente, validées, refusées) et par type (commentaire ou création), aperçu du texte ou de
  l'image avec l'étape concernée, boutons **Valider** et **Refuser** (**Publier** sur mobile).
- Route : `POST backend/api/admin/moderation.php` avec `id`, `action` (`valider`, `refuser` ou
  `supprimer`), `motif` (facultatif, pour un refus : clés dans `admin/includes/moderation_motifs.php`)
  et le jeton `csrf_token` (corps JSON ou en-tête `X-CSRF-Token`). Réponses : 401 sans connexion,
  403 si le jeton est invalide, 404 si la contribution n'existe pas.
- Valider passe la contribution à `approuvee`, refuser à `refusee`. Le site public
  (`GET backend/api/contributions.php`, onglet « Regards » de la fiche, page contributions) ne
  renvoie que les contributions `approuvee`.
- Base de données : si la table `contribution` n'a pas de clé primaire (ancien schéma), importer
  `database/migrations/2026_12_18_a2_contribution_cle_primaire.sql`, puis
  `database/migrations/2026_12_18_a2_motif_refus.sql` (colonne `refusal_reason`).
- Contributions d'exemple pour tester : `database/seeds/contributions_demo.sql`.
