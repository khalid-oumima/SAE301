// Tests des données de la visite 3D (Joris, carte « Tests et recette »).
// Vérifie que les JSON de Khalid (data/) et ceux de la 3D (assets/3d/) vont bien ensemble.
// Lancer : npm test (dans le dossier tests)

import { test, describe } from 'node:test';
import assert from 'node:assert/strict';
import { lireJSON, existe, taille, nomsObjetsGLB } from './outils.mjs';

const etapes = lireJSON('data/etapes.json');
const parcours = lireJSON('data/parcours.json');
const oeuvres = lireJSON('data/oeuvres.json');
const lieux = lireJSON('data/lieux.json');
const positions = lireJSON('assets/3d/positions_etapes.json');
const saisons = lireJSON('assets/3d/saisons.json');
const epoques = lireJSON('assets/3d/epoques.json');
const recit = lireJSON('assets/3d/recit.json');

const estTriplet = (v) => Array.isArray(v) && v.length === 3 && v.every((n) => Number.isFinite(n));
const idsEtapes = new Set(etapes.map((e) => e.id));

describe('T-D1 · Étapes et points de vue 3D', () => {
    test('chaque étape a un point de vue dans la 3D', () => {
        const sansVue = etapes.filter((e) => !positions[e.id]).map((e) => e.id);
        assert.deepEqual(sansVue, [], `étapes sans point de vue : ${sansVue}`);
    });

    test('chaque point de vue a une position et une cible [x, y, z]', () => {
        Object.entries(positions).filter(([id]) => id !== '_note').forEach(([id, vue]) => {
            assert.ok(estTriplet(vue.position), `position invalide pour l'étape ${id}`);
            assert.ok(estTriplet(vue.cible), `cible invalide pour l'étape ${id}`);
        });
    });

    test('chaque point de vue correspond à une étape qui existe', () => {
        const orphelins = Object.keys(positions).filter((id) => id !== '_note' && !idsEtapes.has(Number(id)));
        assert.deepEqual(orphelins, []);
    });

    test('les points de vue sont dans le domaine (moins de 300 m du centre)', () => {
        Object.entries(positions).filter(([id]) => id !== '_note').forEach(([id, vue]) => {
            const [x, , z] = vue.position;
            assert.ok(Math.hypot(x, z) < 300, `étape ${id} hors du domaine`);
        });
    });
});

describe('T-D2 · Parcours', () => {
    test('les parcours ne contiennent que des étapes qui existent', () => {
        parcours.forEach((p) => p.etape_ids.forEach((id) => {
            assert.ok(idsEtapes.has(id), `parcours ${p.id} : étape ${id} inconnue`);
        }));
    });

    test('chaque parcours actif a au moins une étape visitable en 3D', () => {
        parcours.filter((p) => p.is_active).forEach((p) => {
            assert.ok(p.etape_ids.some((id) => positions[id]), `parcours ${p.id} vide en 3D`);
        });
    });
});

describe('T-D3 · Œuvres et images (fiche V7)', () => {
    test('chaque œuvre est rattachée à une étape qui existe', () => {
        oeuvres.forEach((o) => assert.ok(idsEtapes.has(o.etape_id), `œuvre ${o.id} : étape ${o.etape_id} inconnue`));
    });

    // Signalé à Khalid : les chemins des JSON ne correspondent pas aux images de assets/img/.
    // Marqué « à faire » pour ne pas bloquer les autres tests tant que ce n'est pas corrigé.
    const imagesManquantes = [...oeuvres, ...lieux].filter((x) => x.image_url && !existe(x.image_url));
    test('les images des œuvres et des lieux existent', {
        todo: imagesManquantes.length ? `${imagesManquantes.length} chemins à corriger dans data/ (Khalid)` : false
    }, () => {
        assert.deepEqual(imagesManquantes.map((x) => x.image_url), []);
    });
});

describe('T-D4 · Saisons (carte #92)', () => {
    test('les 4 saisons ont un nom et une ambiance complète', () => {
        assert.deepEqual(saisons.ordre, ['printemps', 'ete', 'automne', 'hiver']);
        saisons.ordre.forEach((s) => {
            assert.ok(saisons.noms[s], `nom manquant : ${s}`);
            ['ciel', 'soleil', 'intensite_soleil', 'hauteur_soleil', 'ciel_lumiere', 'sol_lumiere']
                .forEach((cle) => assert.ok(saisons.ambiance[s][cle] !== undefined, `${s} : ${cle} manquant`));
        });
    });

    test('les couleurs des matériaux sont des codes valides (#RRGGBB)', () => {
        Object.entries(saisons.materiaux).forEach(([mat, couleurs]) => {
            Object.entries(couleurs).forEach(([s, c]) => {
                assert.match(c, /^#[0-9a-f]{6}$/i, `${mat} / ${s} : ${c}`);
            });
        });
    });
});

describe('T-D5 · Époques (carte #92)', () => {
    const tousLesNoms = ['z1_maison', 'z2_clos_normand', 'z3_jardin_eau']
        .flatMap((z) => nomsObjetsGLB(`assets/3d/${z}.glb`));

    test('chaque époque a un nom, un texte et un filtre', () => {
        epoques.ordre.forEach((e) => {
            assert.ok(epoques.noms[e] && epoques.textes[e], `époque ${e} incomplète`);
            assert.ok(e in epoques.filtre, `filtre manquant : ${e}`);
        });
    });

    test('les objets cachés en 1893 existent bien dans les modèles 3D', () => {
        epoques.absents['1893'].forEach((prefixe) => {
            assert.ok(tousLesNoms.some((n) => n.startsWith(prefixe)), `aucun objet « ${prefixe} » dans les GLB`);
        });
    });

    test('les remarques par étape visent des étapes qui existent', () => {
        Object.values(epoques.etapes).forEach((parEtape) => Object.keys(parEtape).forEach((id) => {
            assert.ok(idsEtapes.has(Number(id)), `étape ${id} inconnue`);
        }));
    });
});

describe('T-D6 · Récit de chargement (V5)', () => {
    test('chaque carte du récit a une année et un texte', () => {
        assert.ok(recit.length >= 3);
        recit.forEach((c) => assert.ok(c.annee && c.texte));
    });
});

describe('T-T1 · Éco-conception : poids de la 3D', () => {
    test('les 4 modèles GLB pèsent moins de 1 Mo au total', () => {
        const total = ['z0_terrain', 'z1_maison', 'z2_clos_normand', 'z3_jardin_eau']
            .reduce((s, z) => s + taille(`assets/3d/${z}.glb`), 0);
        assert.ok(total < 1024 * 1024, `${Math.round(total / 1024)} Ko`);
    });

    test('Three.js est en local (pas de CDN) et le décodeur Draco est présent', () => {
        assert.ok(existe('assets/vendor/three/build/three.module.js'));
        assert.ok(existe('assets/vendor/three/examples/jsm/libs/draco/gltf/draco_decoder.wasm'));
    });
});
