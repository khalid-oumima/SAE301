// Outils communs aux tests (Joris, carte « Tests et recette »).
import { readFileSync, existsSync, statSync } from 'node:fs';
import { createServer } from 'node:http';
import { join, extname, normalize } from 'node:path';
import { fileURLToPath } from 'node:url';

export const RACINE_SITE = fileURLToPath(new URL('../frontend/', import.meta.url));

export function lireJSON(chemin) {
    return JSON.parse(readFileSync(join(RACINE_SITE, chemin), 'utf8'));
}

export function existe(chemin) {
    return existsSync(join(RACINE_SITE, chemin));
}

export function taille(chemin) {
    return statSync(join(RACINE_SITE, chemin)).size;
}

// Noms des objets d'un fichier GLB (lus dans son en-tête JSON, sans Three.js).
export function nomsObjetsGLB(chemin) {
    const octets = readFileSync(join(RACINE_SITE, chemin));
    const longueur = octets.readUInt32LE(12);
    const gltf = JSON.parse(octets.subarray(20, 20 + longueur).toString('utf8'));
    return (gltf.nodes || []).map((n) => n.name || '');
}

// Petit serveur web local pour les tests de la visite (comme Live Server).
const TYPES = {
    '.html': 'text/html; charset=utf-8', '.js': 'text/javascript', '.mjs': 'text/javascript',
    '.css': 'text/css', '.json': 'application/json', '.glb': 'model/gltf-binary',
    '.wasm': 'application/wasm', '.svg': 'image/svg+xml', '.png': 'image/png',
    '.jpg': 'image/jpeg', '.webp': 'image/webp', '.ico': 'image/x-icon'
};

export function lancerServeur() {
    const serveur = createServer((req, res) => {
        let chemin = decodeURIComponent(new URL(req.url, 'http://x').pathname);
        if (chemin.endsWith('/')) chemin += 'index.html';
        const fichier = normalize(join(RACINE_SITE, chemin));
        if (!fichier.startsWith(normalize(RACINE_SITE)) || !existsSync(fichier) || statSync(fichier).isDirectory()) {
            res.writeHead(404);
            res.end('Introuvable');
            return;
        }
        res.writeHead(200, { 'Content-Type': TYPES[extname(fichier)] || 'application/octet-stream' });
        res.end(readFileSync(fichier));
    });
    return new Promise((resolve) => {
        serveur.listen(0, '127.0.0.1', () => resolve({
            url: `http://127.0.0.1:${serveur.address().port}/`,
            fermer: () => new Promise((r) => serveur.close(r))
        }));
    });
}
