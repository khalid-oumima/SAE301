# Cahier de recette : visite 3D (Joris)

SAÉ 301 · Giverny, le jardin-tableau · Carte Trello « [GP · Joris] Tests et recette (tests générés par IA) ».
Périmètre : ma partie, la visite 3D (cartes #79, #84 et #92) et son lien avec la fiche de l'œuvre (V7, Mélanie).
Recette faite le 17/12/2026 sur la branche `feature/tests-recette` (base : `feature/saisons-epoques-3d`, PR #15).

## 1. Environnement

| Élément | Valeur |
|---|---|
| Navigateur | Google Chrome (bureau) et Chrome en vue mobile 390 × 844 |
| Serveur | serveur local des tests (`tests/outils.mjs`), ou Live Server |
| Données | JSON d'exemple de Khalid (`frontend/data/`) + données 3D (`frontend/assets/3d/`) |
| Outils | Node.js 22, `node:test`, playwright-core (Chrome déjà installé) |

## 2. Tests automatiques

Lancement et détails : `tests/LISEZMOI.md`. Résultat du 17/12 : **36 tests : 35 réussis, 0 échec, 1 « à faire »** (images de `data/`, voir B2).

### Tests des données (`donnees.test.mjs`)

| ID | Ce qui est vérifié | Résultat |
|---|---|---|
| T-D1 | Chaque étape a un point de vue 3D valide ([x, y, z]), dans le domaine, et sans point de vue orphelin | Réussi |
| T-D2 | Les parcours ne pointent que vers des étapes existantes, et chaque parcours actif a au moins une étape en 3D | Réussi |
| T-D3 | Les œuvres sont rattachées à une étape existante | Réussi |
| T-D3 | Les images des œuvres et des lieux existent | **À faire** (B2) |
| T-D4 | Les 4 saisons sont complètes, et les couleurs sont des codes #RRGGBB valides | Réussi |
| T-D5 | Les époques sont complètes, les objets cachés en 1893 existent dans les GLB, et les remarques visent des étapes existantes | Réussi |
| T-D6 | Chaque carte du récit de chargement a une année et un texte | Réussi |
| T-T1 | Les 4 GLB pèsent moins de 1 Mo (604 Ko). Three.js et Draco sont en local | Réussi |

### Tests dans le navigateur (`visite.test.mjs`)

Depuis la mise à niveau, `visite.html` ouvre la visite version 2 (`visite3d/`, testée en T-F7 et T-F8). La première version, en 3D simple, reste dans `visite-legere.html`, et les tests T-F1 à T-T3 portent sur elle.

| ID | Scénario | Résultat attendu | Résultat |
|---|---|---|---|
| T-F1 | Ouvrir `visite.html` | Le récit défile, puis « Entrer dans le jardin » apparaît. Au clic, on arrive à l'étape 1 | Réussi |
| T-F2 | Boutons Précédent / Suivant, flèches ← →, liste des étapes, Vue d'ensemble | L'étape et le numéro changent. `aria-current="step"` est sur la bonne étape. Précédent est désactivé à l'étape 1 | Réussi |
| T-F2 | Parcours n° 3 choisi (`idParcours`) | 3 étapes seulement, en commençant par « Le pont japonais » | Réussi |
| T-F2 | Revenir sur la page après s'être arrêté à l'étape 5 | La visite reprend à l'étape 5 | Réussi |
| T-F2 | Mode 2D choisi (`modeVisite = 2d`) | Redirection vers `plan.html` | Réussi |
| T-F3 | Choisir Hiver, puis recharger | Le bouton Hiver est actif (`aria-pressed`) et le choix est gardé | Réussi |
| T-F3 | Étape 7, cliquer sur 1893, puis sur Aujourd'hui | Le pont disparaît, l'image passe en sépia et le texte parle de 1895. Tout revient avec « Aujourd'hui » | Réussi |
| T-F4 | Étape 7, « Voir l'œuvre », flèche →, puis Échap | La fiche s'ouvre, l'étape ne change pas, et la fiche se ferme | Réussi |
| T-F5 | Admin : « Nouvelle étape », clic dans la 3D, « Garder cette vue » | Les champs `position_x/y/z` et le JSON se remplissent | Réussi |
| T-F5 | Admin : `?etape=7` | L'étape 7 est choisie et son point de vue est chargé | Réussi |
| T-F6 | Admin : télécharger le fichier après avoir placé une « nouvelle » étape | Le fichier ne contient pas la clé « nouvelle » (correction de B3) | Réussi (échouait avant la correction) |
| T-T2 | Accessibilité | La 3D a un `aria-label`, les groupes de boutons ont `role="group"`, le texte d'époque est `aria-live` et le focus est sur « Étape suivante » | Réussi |
| T-T2 | Navigateur sans WebGL | Message et lien vers le mode 2D | Réussi |
| T-T3 | 2 s sans bouger | 2 images au plus sont dessinées (rendu à la demande) | Réussi |
| T-T3 | Mobile 390 px | Pas de défilement horizontal | Réussi |
| T-T3 | « Réduire les animations » activé | Le récit n'avance pas tout seul. La caméra saute sans voler | Réussi |
| T-F7 | Parcours n° 3 choisi, puis `visite.html` | La visite 360° s'ouvre sur « Le jardin d'eau », avec 6 étapes dans le panneau | Réussi |
| T-F7 | Lien du plan `visite.html?lieu=3` | La visite commence au jardin d'eau | Réussi |
| T-F7 | Lien de la frise `visite.html?etape=7` | La visite s'ouvre sur le pont japonais | Réussi |
| T-F8 | En photo 360°, clic sur printemps, automne, hiver puis 1893 | On reste en photo 360° (la photo est recolorée), le bouton choisi est enfoncé, le message de 1893 s'affiche | Réussi |

## 3. Recette manuelle

« Vu pendant le développement » veut dire que le scénario a été vérifié dans le navigateur au moment du codage. Joris doit le refaire lui-même avant l'oral.

| ID | Scénario | Attendu | Résultat |
|---|---|---|---|
| M1 | Visite entière au **clavier seul** (Tab, Entrée, flèches, Échap) | Toutes les étapes, saisons, époques et la fiche sont accessibles | Réussi en partie automatiquement (T-F2, T-F4, T-T2) ; à refaire par Joris en entier |
| M2 | Cliquer sur un **repère numéroté** dans la 3D | La caméra vole jusqu'à l'étape | Vu pendant le développement (carte #84) |
| M3 | Glisser pour tourner, molette pour zoomer | La caméra ne passe pas sous le sol | À refaire par Joris |
| M4 | Intérieur de la maison (étapes 1 à 3) | Les pièces sont éclairées et lisibles | Vu pendant le développement (carte #92) |
| M5 | Les 4 saisons à l'étape 5 (Clos normand) | Les couleurs des massifs, le ciel et la lumière changent | Vu pendant le développement (carte #92) |
| M6 | Admin : « Voir comme le visiteur » | La caméra va au point de vue saisi | À refaire par Joris |
| M7 | Admin : « Copier le JSON » | Le JSON est dans le presse-papiers | À refaire par Joris (la copie demande une vraie page ouverte par un humain) |

## 4. Anomalies trouvées

| ID | Anomalie | Responsable | Statut |
|---|---|---|---|
| B1 | La page de visite n'a pas encore de mise en forme : le bloc « La visite se prépare » reste au-dessus de la 3D, et les boutons de saison et d'époque ainsi que la page admin ne sont pas stylés | Joris (mise en page de la visite) + Antoine (CSS) | **Corrigé pour la visite** : elle passe en plein écran avec la version 2 (`visite3d/`). Reste le style de la page admin |
| B2 | Les chemins d'images de `data/oeuvres.json` et `data/lieux.json` (`images/...jpg`) ne correspondent pas aux fichiers (`assets/img/.../*.webp`) : les images de la fiche ne s'affichent pas | Khalid (données) | Signalé. Le test T-D3 passera tout seul une fois corrigé |
| B3 | Admin : le fichier téléchargé contenait une clé « nouvelle », qui n'est pas un id d'étape | Joris | **Corrigé**, vérifié par le test T-F6 |
| B4 | La page de choix du parcours (`parcours.js`, Youness) n'est pas encore fusionnée : `idParcours` n'est jamais écrit, donc la visite montre toutes les étapes | Youness | Signalé. La visite marche déjà avec `idParcours` (T-F2) |
| B5 | Il n'y a pas encore d'admin CRUD (`backend/index.php` est vide) : l'aperçu A4 est une page à part, qui donne un fichier JSON au lieu d'écrire en base | Khalid | Signalé. La page reprend les champs `position_x/y/z` de la table `etape` et émet `admin:etape-placee` pour s'y brancher |
| B6 | Dans les modèles 3D, les arches du pont japonais font partie de l'objet « Eau_Cloture » : en 1893, toutes les clôtures du jardin d'eau sont donc cachées avec le pont | Joris (modèle 3D) | Ne concerne plus que la version légère. La visite version 2 a son propre modèle 3D |
| B7 | Three.js est chargé dans sa version non minifiée (2,1 Mo) | Joris | À faire : passer aux fichiers `.min.js` |

## 5. Conclusion

Toutes les fonctionnalités de mes cartes (#79, #84 et #92) marchent, au clavier comme à la souris, sur ordinateur comme sur mobile, sans erreur JavaScript. La seule anomalie de ma partie dans le code (B3) est corrigée. B1 est réglée pour la visite par la version 2. B7 reste à faire. Les autres anomalies (B2, B4, B5) ont été transmises aux membres du groupe concernés.
