# Prompts IA : tests et recette de la visite 3D (Joris)

Le sujet demande de sauvegarder les prompts utilisés pour générer les tests. L'IA utilisée est Claude (Anthropic).
Chaque prompt suit les critères vus en cours : contexte, rôle, tâche précise, contraintes, format attendu.

## Prompt 1 : cadrage de la carte

> **Contexte :** SAÉ 301, site « Giverny, le jardin-tableau ». Je suis responsable de la 3D (cartes Trello #79, #84 et #92 : scène Three.js, visite par étapes, saisons, époques, aperçu 3D pour l'admin). Le code est sur GitHub (khalid-oumima/SAE301), sur la branche `feature/saisons-epoques-3d`.
> **Tâche :** fais la carte « Tests et recette (tests générés par IA) » pour ma partie. Récupère d'abord le code à jour de mes camarades.
> **Contraintes :** ne modifie pas le code des autres, et note leurs problèmes pour eux. Explique-moi en français ce que tu fais.
> **Format :** des tests qu'on peut relancer, un cahier de recette (scénario, attendu, résultat, anomalies) et les corrections.

## Prompt 2 : tests des données

> Écris des tests Node.js (`node:test`, sans bibliothèque) qui vérifient que les JSON de Khalid (`frontend/data/`) et ceux de la 3D (`frontend/assets/3d/`) sont cohérents : chaque étape a un point de vue [x, y, z], les parcours et les œuvres pointent vers des étapes existantes, les saisons et époques sont complètes, les objets cachés en 1893 existent dans les GLB, et le poids total des modèles reste sous 1 Mo (éco-conception). Un problème qui ne vient pas de la 3D doit être signalé comme « à faire », sans bloquer les autres tests. Nomme les tests T-D1, T-D2… en français.

## Prompt 3 : tests de la visite dans le navigateur

> Écris des tests de bout en bout avec `playwright-core`, en utilisant le Chrome déjà installé (pas de navigateur à télécharger). Ils doivent lancer leur propre serveur local. Scénarios : chargement narratif, navigation (boutons, flèches, liste, parcours choisi, reprise, mode 2D), saisons gardées au rechargement, époque 1893 à l'étape 7, bouton « Voir l'œuvre » relié à la fiche de Mélanie, admin A4, accessibilité (aria, focus, sans WebGL), mobile 390 px, rendu à la demande et animations réduites. Aucune erreur JavaScript ne doit apparaître. Nomme les tests T-F1… (fonctionnels) et T-T1… (techniques).

## Prompt 4 : recette et corrections

> Cherche les anomalies de la visite et classe-les par responsable (Joris, Khalid, Mélanie, Antoine, Youness). Corrige seulement celles de ma partie, et ajoute pour chaque correction un test qui échouait avant et réussit après. Rédige le cahier de recette dans `docs/recette/`.

## Vérification humaine

À faire par Joris avant le rendu : relire les tests et le cahier, relancer `npm run test:tout`, et refaire à la main les scénarios du cahier marqués « À refaire par Joris ».
