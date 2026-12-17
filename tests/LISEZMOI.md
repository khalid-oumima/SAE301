# Tests de la visite 3D (Joris)

Carte Trello « [GP · Joris] Tests et recette (tests générés par IA) ».
Le cahier de recette complet est dans `docs/recette/cahier_de_recette_visite_3d.md`.

## Ce qui est testé

| Fichier | Quoi | Besoin |
|---|---|---|
| `donnees.test.mjs` | Les JSON de `data/` et `assets/3d/` vont bien ensemble (étapes, parcours, œuvres, saisons, époques, poids des GLB). | Node.js seul |
| `visite.test.mjs` | La visite dans un vrai navigateur : la version 2 (`visite3d/`, 360° et 3D libre) et la version légère (`visite-legere.html`, avec chargement, navigation, saisons, époques, fiche de l'œuvre, admin A4, accessibilité, mobile, éco-conception). | Node.js + Google Chrome |

## Lancer les tests

Il faut Node.js 20 ou plus récent (https://nodejs.org). Dans un terminal, depuis le dossier `tests` :

```
npm install          (une seule fois : installe playwright-core, sans télécharger de navigateur)
npm test             (tests des données, environ 1 seconde)
npm run test:visite  (tests dans Chrome, environ 1 minute)
npm run test:tout    (les deux)
```

Chaque test affiche `ok` (réussi) ou `not ok` (échoué) avec la raison. Un test marqué `# TODO`
signale un problème connu qui ne vient pas de la 3D (ex. les chemins d'images de `data/`).

Si Chrome n'est pas trouvé, indiquer son chemin :
`set CHROME_PATH=C:\Program Files\Google\Chrome\Application\chrome.exe` (Windows), puis relancer.

Les tests lancent leur propre petit serveur local : pas besoin de Live Server.
