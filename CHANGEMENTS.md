# Changements du 18/12 (version « SAE301-ameliore »)

## 1. Le quiz et les parcours fonctionnent
**Cause :** le travail de Youness (quiz.js, parcours.js, quiz.html, parcours.html et son CSS) était sur la branche
`feature/quiz-parcours`, jamais fusionnée dans `Accueil_v1`. Les pages du quiz n'avaient donc aucun script.
**Correction :** ses fichiers sont repris tels quels (sauf : chargement des données par `fetchAPI`, et
caractères accentués réparés dans les commentaires CSS).

## 2. La page des œuvres et les crédits s'affichent
**Cause :** les `<template>` existaient, mais aucun script ne les remplissait.
**Correction :** nouveau `assets/js/oeuvres.js` (une seule fonction pour les deux pages), noms des champs
alignés sur la base (`title`, `year_created`, `image_url`…), cartes stylées avec les règles des cartes des lieux.

## 3. L'administration est accessible
- Le lien « Administration » pointait vers `frontend/admin/` (inexistant) : il pointe vers `../admin/`.
- `Database.php` essaie XAMPP/WAMP puis MAMP (root/root, port 8889), ou `config.local.php` s'il existe.
- Nouvelle page `admin/installation.php` : à la première visite, elle met la base à niveau (table administrateur,
  migration A4, tables des visites, colonnes des contributions) et fait créer le compte. Ensuite : connexion normale.
- Lien « Voir le site » dans l'administration, « Retour au site » sur la connexion.

## 4. Les données viennent de la base (AJAX vers l'API)
`api.js` interroge d'abord `backend/api/xxx.php` ; si PHP ne répond pas (Live Server), il lit le JSON d'exemple.
Le formulaire de contribution envoie maintenant vers la vraie route de Khalid (réponse simulée seulement sans PHP).

## 5. Parcours visiteur
- Le plan 2D affiche les étapes du parcours choisi (page parcours → « 2D »).
- Chemins des images corrigés dans `data/oeuvres.json` et `data/lieux.json` (corrige aussi le test « TODO » de Joris).

## 6. CSS optimisé (rendu identique, vérifié par captures d'écran page par page)
- 108 déclarations du quiz/parcours toujours écrasées par des règles plus précises supprimées (26 règles vides en moins).
- Doublons fusionnés (`.logo-symbole`, `.hero-credit`, `.page-quiz`), règles d'éléments inexistants supprimées.
- Bug corrigé : les règles du comparateur de la fiche coupaient en deux le tableau de l'accueil ;
  elles sont maintenant limitées à `.fiche-oeuvre`.

## 7. Green coding et bonnes pratiques
- Images recompressées (WebP, 1200 px max) : 4,1 Mo → 2,4 Mo, dont `pont-japonais.webp` 1,6 Mo → 0,3 Mo.
- Un seul `database/schema.sql` à jour, `index.php` à la racine, `.gitignore`, `README.md`.

## À supprimer à la main (doublons ou fichiers vides)
- `frontend/src/` (copie de `assets/js/api.js`, inutilisée)
- `backend/data/sae301.sql` (remplacé par `database/schema.sql`, désormais identique et à jour)
- `backend/api/lieux/index.php` (fichier vide), `backend/.gitkeep`, `docs/README.md` et `docs/.gitignore` (vides)
- tous les `.DS_Store`
