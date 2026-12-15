# Modèles 3D de Giverny (Joris)

Exportés de Blender (`giverny_v1.blend`) en glTF binaire, compressés en Draco avec gltf-transform.

| Fichier | Contenu | Poids |
|---|---|---|
| z0_terrain.glb | sol, route D5, chemins | 18 Ko |
| z1_maison.glb | maison, intérieurs, annexes | 146 Ko |
| z2_clos_normand.glb | Clos normand, Grande Allée, massifs | 250 Ko |
| z3_jardin_eau.glb | étang, pont japonais, saules, bambous | 180 Ko |

Repère : 1 unité = 1 mètre, Y vers le haut. Blender (x, y, z) → Three.js (x, z, −y).
Chaque objet porte `userData.col` (extras glTF) : `sol` marchable, `mur` obstacle, `eau` interdit, vide = décor.
Sources des tracés : © contributeurs OpenStreetMap (ODbL), orthophoto IGN (Etalab 2.0).
