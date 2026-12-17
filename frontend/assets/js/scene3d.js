// Scène 3D de Giverny (Joris) : Three.js + modèles GLB exportés de Blender.
// Carte Trello #79 « Modèles Blender en GLB + première scène Three.js ».
// Carte Trello #84 : points interactifs des étapes et déplacements de caméra.
// Carte Trello #92 : saisons (couleurs des végétaux, ciel et lumière), filtre d'époque
//   (objets absents en 1893, style visuel ancien) et clic sur le sol pour placer une étape (admin A4).
//
// Utilisation :
//   import { creerScene } from './scene3d.js';
//   const visite = await creerScene(document.querySelector('#scene-3d'), {
//       surProgression: (pourcent) => { ... }
//   });

import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/addons/loaders/DRACOLoader.js';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

// Les 4 zones du domaine, un GLB par zone (compressés en Draco).
// Repère : 1 unité = 1 mètre, Y vers le haut, Grande Allée sur l'axe x = 0.
export const ZONES = {
    terrain: 'assets/3d/z0_terrain.glb',
    maison: 'assets/3d/z1_maison.glb',
    clos_normand: 'assets/3d/z2_clos_normand.glb',
    jardin_eau: 'assets/3d/z3_jardin_eau.glb'
};

const CHEMIN_DRACO = 'assets/vendor/three/examples/jsm/libs/draco/gltf/';

// Vérifie que le navigateur sait afficher de la 3D (sinon : mode 2D).
export function webglDisponible() {
    try {
        const canvas = document.createElement('canvas');
        return !!(window.WebGL2RenderingContext && canvas.getContext('webgl2'));
    } catch (e) {
        return false;
    }
}

export async function creerScene(conteneur, options = {}) {
    const zones = options.zones || Object.keys(ZONES);
    const surProgression = options.surProgression || (() => {});

    // --- Rendu ---
    const renderer = new THREE.WebGLRenderer({ antialias: true });
    // Pixel ratio plafonné à 2 : au-delà, la carte graphique travaille pour rien.
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;
    renderer.domElement.setAttribute('role', 'img');
    renderer.domElement.setAttribute('aria-label',
        'Vue en 3D de la maison et des jardins de Claude Monet à Giverny');
    renderer.domElement.style.display = 'block';
    conteneur.appendChild(renderer.domElement);

    // Le conteneur doit avoir une hauteur (règle #scene-3d dans style.css).
    // Filet de sécurité si la règle CSS manque : 70 % de la hauteur de l'écran.
    if (conteneur.clientHeight < 200) conteneur.style.height = '70vh';

    // --- Scène et lumières ---
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0xbfd8e6); // ciel clair
    scene.fog = new THREE.Fog(0xbfd8e6, 250, 700);

    const ciel = new THREE.HemisphereLight(0xdfeeff, 0x6b7f4a, 1.4);
    scene.add(ciel);
    // Lumière douce partout : sans elle, l'intérieur de la maison est trop sombre.
    const ambiante = new THREE.AmbientLight(0xffffff, 0.45);
    scene.add(ambiante);

    // Soleil venant du sud-ouest, avec ombres portées.
    const soleil = new THREE.DirectionalLight(0xfff1dc, 2.2);
    soleil.position.set(-120, 160, 90);
    soleil.castShadow = true;
    soleil.shadow.mapSize.set(2048, 2048);
    const ombre = soleil.shadow.camera;
    ombre.left = -200; ombre.right = 200; ombre.top = 200; ombre.bottom = -200;
    ombre.near = 10; ombre.far = 600;
    soleil.shadow.bias = -0.0005;
    scene.add(soleil);

    // --- Caméra et contrôles (orbite : glisser pour tourner, molette pour zoomer) ---
    const camera = new THREE.PerspectiveCamera(50, 1, 0.1, 2000);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.maxPolarAngle = Math.PI * 0.48; // ne pas passer sous le sol
    controls.minDistance = 1;
    controls.maxDistance = 600;

    // --- Chargement des GLB ---
    const manager = new THREE.LoadingManager();
    manager.onProgress = (url, charges, total) => surProgression(Math.round(charges / total * 100));

    const draco = new DRACOLoader(manager);
    draco.setDecoderPath(CHEMIN_DRACO);
    const loader = new GLTFLoader(manager);
    loader.setDRACOLoader(draco);

    const modeles = {};
    const resultats = await Promise.all(zones.map((nom) => loader.loadAsync(ZONES[nom])));
    resultats.forEach((gltf, i) => {
        const racine = gltf.scene;
        racine.name = zones[i];
        racine.traverse((objet) => {
            if (objet.isMesh) {
                objet.castShadow = true;
                objet.receiveShadow = true;
            }
        });
        scene.add(racine);
        modeles[zones[i]] = racine;
    });
    draco.dispose();

    // Cadrage : on place la caméra pour voir les jardins chargés
    // (le terrain est un grand plan, on ne le compte pas sauf s'il est seul).
    const boite = new THREE.Box3();
    Object.entries(modeles).forEach(([nom, racine]) => {
        if (nom !== 'terrain' || zones.length === 1) boite.expandByObject(racine);
    });
    const centre = boite.getCenter(new THREE.Vector3());
    const taille = boite.getSize(new THREE.Vector3());
    const rayon = Math.max(taille.x, taille.z) * 0.55;
    controls.target.copy(centre);
    camera.position.set(centre.x + rayon * 0.3, centre.y + rayon * 0.7, centre.z + rayon);
    controls.update();

    // --- Rendu à la demande (éco-conception) ---
    // On ne redessine que quand quelque chose bouge, pas 60 fois par seconde.
    let aDessiner = true;
    const demanderRendu = () => { aDessiner = true; };
    controls.addEventListener('change', demanderRendu);

    // Fonctions appelées à chaque image (ex. : déplacement de caméra en cours).
    // Une fonction renvoie false quand elle a fini : on la retire.
    let animations = [];

    function boucle(temps) {
        if (animations.length) {
            animations = animations.filter((anim) => anim(temps) !== false);
            aDessiner = true;
        }
        // update() renvoie true tant que l'inertie de la caméra continue.
        if (controls.update() || aDessiner) {
            renderer.render(scene, camera);
            aDessiner = false;
        }
    }
    renderer.setAnimationLoop(boucle);

    // --- Taille : le canvas suit son conteneur ---
    function redimensionner() {
        const largeur = conteneur.clientWidth;
        const hauteur = conteneur.clientHeight;
        if (!largeur || !hauteur) return;
        renderer.setSize(largeur, hauteur);
        camera.aspect = largeur / hauteur;
        camera.updateProjectionMatrix();
        demanderRendu();
    }
    new ResizeObserver(redimensionner).observe(conteneur);
    redimensionner();

    // --- Saisons ---
    // On range les matériaux par nom (un même nom peut exister dans plusieurs GLB)
    // et on garde leur couleur d'origine pour pouvoir revenir en arrière.
    const materiauxParNom = {};
    scene.traverse((objet) => {
        if (!objet.isMesh) return;
        const m = objet.material;
        if (!m.userData.couleurBase) m.userData.couleurBase = m.color.getHex();
        (materiauxParNom[m.name] ??= new Set()).add(m);
    });

    // donnees = contenu de assets/3d/saisons.json ; nom = 'printemps' | 'ete' | 'automne' | 'hiver'
    function appliquerSaison(donnees, nom) {
        const couleurs = donnees.materiaux || {};
        Object.entries(materiauxParNom).forEach(([nomMat, materiaux]) => {
            const couleur = couleurs[nomMat]?.[nom];
            materiaux.forEach((m) => m.color.set(couleur || m.userData.couleurBase));
        });
        const a = donnees.ambiance?.[nom];
        if (a) {
            scene.background.set(a.ciel);
            scene.fog.color.set(a.ciel);
            soleil.color.set(a.soleil);
            soleil.intensity = a.intensite_soleil;
            soleil.position.y = a.hauteur_soleil; // soleil plus bas en hiver : ombres plus longues
            ciel.color.set(a.ciel_lumiere);
            ciel.groundColor.set(a.sol_lumiere);
        }
        demanderRendu();
    }

    // --- Époques (1893, 1926, aujourd'hui) ---
    // donnees = contenu de assets/3d/epoques.json ; nom = '1893' | '1926' | 'aujourdhui'
    // On cache les objets qui n'existaient pas encore (ex. le pont japonais, construit en 1895)
    // et on donne un aspect ancien à l'image avec un filtre CSS (rien à recalculer en 3D).
    function appliquerEpoque(donnees, nom) {
        const absents = donnees.absents?.[nom] || [];
        Object.values(modeles).forEach((racine) => racine.traverse((objet) => {
            if (!objet.name) return;
            // Les objets dont le nom commence par un préfixe « absent » sont masqués (et leurs enfants avec).
            if (Object.values(donnees.absents || {}).flat().some((p) => objet.name.startsWith(p))) {
                objet.visible = !absents.some((p) => objet.name.startsWith(p));
            }
        }));
        renderer.domElement.style.filter = donnees.filtre?.[nom] || '';
        renderer.shadowMap.needsUpdate = true;
        demanderRendu();
    }

    // Point de vue actuel de la caméra (pour l'admin : « garder cette vue pour l'étape »).
    function vueActuelle() {
        const arrondi = (v) => v.toArray().map((n) => Math.round(n * 100) / 100);
        return { position: arrondi(camera.position), cible: arrondi(controls.target) };
    }

    // --- Déplacer la caméra vers un point de vue (vol en douceur) ---
    const reduireAnimations = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function deplacerCamera(position, cible, duree = 1600) {
        const departPos = camera.position.clone();
        const departCible = controls.target.clone();
        const arriveePos = new THREE.Vector3(...position);
        const arriveeCible = new THREE.Vector3(...cible);

        return new Promise((resolve) => {
            // Mouvements réduits demandés par le système : on saute directement.
            if (reduireAnimations || duree <= 0) {
                camera.position.copy(arriveePos);
                controls.target.copy(arriveeCible);
                demanderRendu();
                resolve();
                return;
            }
            let debut = null;
            animations.push((temps) => {
                if (debut === null) debut = temps;
                const t = Math.min((temps - debut) / duree, 1);
                const e = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2; // accélère puis freine
                camera.position.lerpVectors(departPos, arriveePos, e);
                controls.target.lerpVectors(departCible, arriveeCible, e);
                if (t === 1) {
                    resolve();
                    return false;
                }
                return true;
            });
        });
    }

    // Vue d'ensemble du domaine (celle du départ).
    const vueEnsemble = {
        position: camera.position.toArray(),
        cible: controls.target.toArray()
    };

    // --- Points interactifs (un repère cliquable par étape) ---
    const groupePoints = new THREE.Group();
    groupePoints.name = 'points_etapes';
    scene.add(groupePoints);

    function texturePoint(numero, actif) {
        const taille = 128;
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = taille;
        const ctx = canvas.getContext('2d');
        ctx.beginPath();
        ctx.arc(taille / 2, taille / 2, taille / 2 - 8, 0, Math.PI * 2);
        ctx.fillStyle = actif ? '#d3968c' : '#0a3323';   // glycine / vert nymphéa (charte)
        ctx.fill();
        ctx.lineWidth = 8;
        ctx.strokeStyle = '#f9f6ec';                      // ivoire
        ctx.stroke();
        ctx.fillStyle = actif ? '#0a3323' : '#f9f6ec';
        ctx.font = '700 60px "Courier Prime", monospace';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(String(numero), taille / 2, taille / 2 + 4);
        const texture = new THREE.CanvasTexture(canvas);
        texture.colorSpace = THREE.SRGBColorSpace;
        return texture;
    }

    // points : [{ id, numero, position: [x, y, z] }]
    function ajouterPoints(points) {
        groupePoints.clear();
        points.forEach((point) => {
            const materiau = new THREE.SpriteMaterial({
                map: texturePoint(point.numero, false),
                depthTest: false,        // toujours visible, même derrière un mur
                sizeAttenuation: false   // même taille à l'écran, de près comme de loin
            });
            const sprite = new THREE.Sprite(materiau);
            sprite.position.set(point.position[0], point.position[1] + 1.2, point.position[2]);
            sprite.scale.set(0.045, 0.045, 1);
            sprite.renderOrder = 10;
            sprite.userData = { id: point.id, numero: point.numero };
            groupePoints.add(sprite);
        });
        demanderRendu();
    }

    function surlignerPoint(id) {
        groupePoints.children.forEach((sprite) => {
            const actif = sprite.userData.id === id;
            sprite.material.map.dispose();
            sprite.material.map = texturePoint(sprite.userData.numero, actif);
            sprite.scale.setScalar(actif ? 0.06 : 0.045);
            // Le point de l'étape où l'on se trouve est masqué (on est dessus).
            sprite.visible = !actif;
        });
        demanderRendu();
    }

    // Clic (ou toucher) sur un point : on prévient la page.
    const rayon3d = new THREE.Raycaster();
    const souris = new THREE.Vector2();
    let departClic = null;

    renderer.domElement.addEventListener('pointerdown', (e) => {
        departClic = { x: e.clientX, y: e.clientY };
    });
    renderer.domElement.addEventListener('pointerup', (e) => {
        // Si la souris a bougé, c'était une rotation de caméra, pas un clic.
        if (!departClic || Math.hypot(e.clientX - departClic.x, e.clientY - departClic.y) > 6) return;
        const rect = renderer.domElement.getBoundingClientRect();
        souris.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        souris.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        rayon3d.setFromCamera(souris, camera);
        const touche = rayon3d.intersectObjects(groupePoints.children.filter((s) => s.visible))[0];
        if (touche && options.surClicPoint) {
            options.surClicPoint(touche.object.userData.id);
            return;
        }
        // Admin (A4) : clic sur le modèle = endroit où placer le repère d'une étape.
        if (options.surClicSol) {
            const sol = rayon3d.intersectObjects(Object.values(modeles), true).find((t) => estVisible(t.object));
            if (sol) options.surClicSol(sol.point.toArray().map((n) => Math.round(n * 100) / 100));
        }
    });

    // Un objet caché (ou dont un parent est caché) ne doit pas recevoir de clic.
    function estVisible(objet) {
        for (let o = objet; o; o = o.parent) if (!o.visible) return false;
        return true;
    }

    // Curseur « main » au survol d'un point.
    renderer.domElement.addEventListener('pointermove', (e) => {
        const rect = renderer.domElement.getBoundingClientRect();
        souris.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
        souris.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
        rayon3d.setFromCamera(souris, camera);
        const survol = rayon3d.intersectObjects(groupePoints.children.filter((s) => s.visible)).length > 0;
        renderer.domElement.style.cursor = survol ? 'pointer' : '';
    });

    return {
        scene, camera, renderer, controls, modeles, demanderRendu,
        deplacerCamera, vueEnsemble, vueActuelle, ajouterPoints, surlignerPoint,
        appliquerSaison, appliquerEpoque
    };
}
