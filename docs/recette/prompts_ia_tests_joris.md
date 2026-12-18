# Prompts IA : tests et recette de la visite 3D (Joris)

Le sujet demande de garder les prompts utilisés pour générer les tests avec l'IA.

**À lire avant tout :** la partie 1 donne mes vraies demandes, recopiées depuis mes messages. Ensuite, l'IA a écrit elle-même des consignes plus détaillées pour produire les tests : ce sont les prompts reformulés de la partie 2. Je ne les ai pas écrits mot pour mot, et je dois encore les relire avant le rendu (voir la partie 3).

## 1. Mes demandes, telles que je les ai écrites

> « Est-ce que du coup on peut faire la prochaine tâche ? Donc là c'est quoi ? C'est juste une tâche test ? Faut que tu fasses du code et tout pour faire les tests ou y a pas besoin ? […] Explique-moi comment tu fais pour la tâche. »

> « Tu fais cette tâche, tu récupères le code comme d'hab, tu fais cette tâche, on le commit […] »

Règles que j'ai données pour tout le projet : toujours récupérer d'abord le code de mes camarades, ne pas toucher à leur code, une branche claire par carte, et tout m'expliquer en français.

## 2. Consignes reformulées pour produire les tests

Je les ai reformulées en suivant les critères vus en cours : contexte, tâche précise, contraintes et format attendu.

### 2.1 Cadrage
> **Contexte :** SAÉ 301, site « Giverny, le jardin-tableau ». Ma partie est la 3D (cartes #79, #84 et #92 : scène Three.js, visite par étapes, saisons, époques, aperçu 3D pour l'admin), sur la branche `feature/saisons-epoques-3d`.
> **Tâche :** la carte « Tests et recette (tests générés par IA) » pour ma partie, après avoir récupéré le code à jour du groupe.
> **Contraintes :** ne pas modifier le code des autres, mais noter leurs problèmes pour eux.
> **Format :** des tests qu'on peut relancer, un cahier de recette (scénario, attendu, résultat, anomalies) et les corrections.

### 2.2 Tests des données
> Tests Node.js (`node:test`, sans bibliothèque) pour vérifier que les JSON de `frontend/data/` et de `frontend/assets/3d/` vont ensemble : chaque étape a un point de vue [x, y, z], les parcours et les œuvres pointent vers des étapes qui existent, les saisons et les époques sont complètes, les objets cachés en 1893 existent dans les GLB, et les modèles pèsent moins de 1 Mo. Un problème qui ne vient pas de la 3D est marqué « à faire », sans bloquer le reste. Les tests sont nommés T-D1, T-D2…

### 2.3 Tests dans le navigateur
> Tests de bout en bout avec `playwright-core` et le Chrome déjà installé, avec leur propre serveur local. Scénarios : chargement narratif, navigation (boutons, flèches, liste, parcours choisi, reprise, mode 2D), saisons gardées au rechargement, époque 1893 à l'étape 7, bouton « Voir l'œuvre » relié à la fiche de Mélanie, admin A4, accessibilité, mobile 390 px, rendu à la demande et animations réduites. Aucune erreur JavaScript ne doit apparaître.

### 2.4 Recette et corrections
> Chercher les anomalies et les classer par responsable. Ne corriger que celles de ma partie, avec pour chaque correction un test qui échoue avant et réussit après. Rédiger le cahier dans `docs/recette/`.

## 3. Ce qu'il me reste à faire

- Relire les consignes de la partie 2, les tests et le cahier.
- Relancer `npm run test:tout` dans `tests/`.
- Refaire à la main les scénarios M1 à M7 du cahier de recette, pour pouvoir en parler à l'oral.
