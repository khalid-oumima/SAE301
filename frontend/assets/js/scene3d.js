// Scène 3D de Giverny (Joris) : Three.js + modèles GLB exportés de Blender.
// Carte Trello #79 « Modèles Blender en GLB + première scène Three.js ».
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
    const camera = new THREE.PerspectiveCamera(50, 1, 0.5, 2000);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.maxPolarAngle = Math.PI * 0.48; // ne pas passer sous le sol
    controls.minDistance = 5;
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

    function boucle() {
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

    return { scene, camera, renderer, controls, modeles, demanderRendu };
}
