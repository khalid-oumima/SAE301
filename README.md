# SAÉ 301 · Giverny, le jardin-tableau

Visite virtuelle adaptative de la maison et des jardins de Claude Monet à Giverny.
Groupe : Antoine, Joris, Khalid, Mélanie, Youness · BUT MMI Le Puy-en-Velay.

## Arborescence

```
SAE301/
├── index.php            redirige vers le site visiteur
├── frontend/            site visiteur (HTML, CSS, JS en modules)
│   ├── assets/css/      un seul fichier : style.css (une section par personne)
│   ├── assets/js/       un fichier par fonctionnalité + api.js (appels AJAX communs)
│   ├── assets/img/      images en WebP (oeuvres/, lieux/, logo/)
│   ├── data/            JSON d'exemple (même format que l'API, utilisés si PHP ne répond pas)
│   └── visite3d/        visite 3D et photos 360° (Joris)
├── backend/             API PHP orientée objet (Khalid)
│   ├── api/             routes appelées en AJAX : questions, parcours, etapes, oeuvres, contributions, visites
│   ├── config/          Database.php (singleton PDO)
│   └── models/, controllers/, routes/, tests/
├── admin/               administration (CRUD lieux, étapes, œuvres, parcours)
├── database/            schema.sql (base complète) + migrations/
├── docs/                cahier de recette, prompts IA
└── tests/               tests automatiques de la visite 3D (Node.js)
```

## Lancer le site avec MAMP

1. Placer le dossier dans `htdocs`, démarrer MAMP.
2. Dans phpMyAdmin, importer `database/schema.sql` (crée la base `sae301`).
3. Ouvrir http://localhost:8888/SAE301/

La connexion à la base essaie automatiquement les réglages XAMPP/WAMP (root sans mot de passe)
puis MAMP (root / root, port 8889). Pour d'autres réglages : copier
`backend/config/config.local.exemple.php` en `config.local.php`.

## Administration

Lien « Administration » en bas de chaque page, ou http://localhost:8888/SAE301/admin/

À la première visite, la page d'installation met la base à niveau (compte administrateur,
migrations) et fait créer l'identifiant et le mot de passe. Ensuite : page de connexion classique.

## Données : API ou JSON

Les scripts demandent `data/xxx.json` à `fetchAPI()` (assets/js/api.js) :
- sur MAMP, la vraie API `backend/api/xxx.php` répond : les données viennent de MySQL, en AJAX ;
- sans PHP (Live Server), on se rabat sur le JSON d'exemple, au même format.

## Règles du groupe

- Une branche `feature/…` par carte Trello, partie d'`Accueil_v1`, et une pull request relue vers `Accueil_v1`.
- Un seul `style.css`, chacun écrit dans sa section.
- Images en WebP (1200 px max, environ 300 Ko max), avec `width`, `height` et `loading="lazy"`.
