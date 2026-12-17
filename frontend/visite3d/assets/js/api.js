// Couche de données : API PHP (api/*.php) quand le site tourne sur un serveur PHP/MySQL,
// sinon repli sur data/contenu.json + localStorage (démo statique).
const BASE = document.documentElement.dataset.base || '';
let C = null, MODE = document.documentElement.dataset.api === 'off' ? 'statique' : null;
async function contenu() {
  if (C) return C;
  try { C = await php('contenu.php'); if (!C || !C.etapes) throw 0; } // contenus modifiables dans l’administration
  catch (_) { C = await (await fetch(BASE + 'data/contenu.json')).json(); }
  return C;
}
async function php(route, opts) {
  if (MODE === 'statique') throw new Error('statique');
  try {
    const r = await fetch(BASE + 'api/' + route, opts);
    const t = r.headers.get('content-type') || '';
    if (!t.includes('json')) throw new Error('pas de PHP'); // 404 ou page HTML : pas d’API sur ce serveur
    MODE = 'php'; const j = await r.json(); if (!r.ok && !('ok' in j)) j.ok = false; return j;
  } catch (e) { if (MODE !== 'php') MODE = 'statique'; throw e; }
}
const LS = {get: (k, d) => { try { return JSON.parse(localStorage.getItem('giverny.' + k)) ?? d; } catch (_) { return d; } }, set: (k, v) => { try { localStorage.setItem('giverny.' + k, JSON.stringify(v)); } catch (_) {} }};
export const etat = {
  get niveau() { return LS.get('niveau', null); }, set niveau(v) { LS.set('niveau', v); },
  get score() { return LS.get('score', null); }, set score(v) { LS.set('score', v); },
  get parcours() { return LS.get('parcours', null); }, set parcours(v) { LS.set('parcours', v); },
  get vues() { return LS.get('vues', []); }, set vues(v) { LS.set('vues', v); },
  get mode() { return LS.get('mode', null); }, set mode(v) { LS.set('mode', v); },
  get lieu() { return LS.get('lieu', null); }, set lieu(v) { LS.set('lieu', v); },
  get code() { return LS.get('code', null); }, set code(v) { LS.set('code', v); }
};
export const niveauDeScore = s => s >= 5 ? 'expert' : s >= 3 ? 'intermediaire' : 'debutant';
export const NIVEAUX = {debutant: 'débutant', intermediaire: 'intermédiaire', expert: 'expert'};
export async function data() { return contenu(); }
export async function questions() {
  try { return await php('questions.php'); } catch (_) { const c = await contenu(); return c.questions; }
}
export async function parcoursPour(niveau, duree, theme) {
  const q = new URLSearchParams({niveau: niveau || '', duree: duree || '', theme: theme || ''});
  try { return await php('parcours.php?' + q); } catch (_) {}
  const c = await contenu(); const N = ['debutant', 'intermediaire', 'expert'];
  const score = p => (theme && p.theme !== theme ? 100 : 0) + Math.abs((+duree || p.duree_min) - p.duree_min) / 5 + (niveau ? Math.abs(N.indexOf(niveau) - N.indexOf(p.niveau)) * 2 : 0);
  return [...c.parcours].sort((a, b) => score(a) - score(b))[0];
}
export async function parcoursParId(id) { const c = await contenu(); return c.parcours.find(p => p.id === +id) || c.parcours[0]; }
export async function etapes(parcoursId) {
  try { return await php('etapes.php?parcours=' + encodeURIComponent(parcoursId || '')); } catch (_) {}
  const c = await contenu(); const p = c.parcours.find(x => x.id === +parcoursId);
  const ids = p ? p.etapes : c.etapes.map(e => e.id);
  return ids.map(id => c.etapes.find(e => e.id === id)).filter(Boolean);
}
export async function oeuvres(etapeId) {
  try { return await php('oeuvres.php' + (etapeId ? '?etape=' + etapeId : '')); } catch (_) {}
  const c = await contenu(); return etapeId ? c.oeuvres.filter(o => o.etape === +etapeId) : c.oeuvres;
}
// contributions : publiées seulement (statut « valide »)
const EXEMPLES = [
  {id: -1, pseudo: 'Lou', type: 'commentaire', contenu: 'On ne sait plus où est le ciel et où est l’eau. J’ai l’impression que le pont flotte.', etape: 8, statut: 'valide', date_creation: '2026-12-02'},
  {id: -2, pseudo: 'Mathis', type: 'commentaire', contenu: 'J’y suis allé petit, le jaune m’avait marqué. Le retrouver en hiver, c’est drôle.', etape: 2, statut: 'valide', date_creation: '2026-12-04'},
  {id: -3, pseudo: 'Inès', type: 'commentaire', contenu: 'Je n’avais jamais compris l’intérêt des séries avant de faire tourner les saisons.', etape: 11, statut: 'valide', date_creation: '2026-12-06'}
];
export async function contributions(etapeId) {
  try { return await php('contributions.php' + (etapeId ? '?etape=' + etapeId : '')); } catch (_) {}
  const all = EXEMPLES.concat(LS.get('contributions', [])).filter(c => c.statut === 'valide');
  return etapeId ? all.filter(c => c.etape === +etapeId) : all;
}
export async function contribuer(fd) {
  if (MODE !== 'statique') { try { return await php('contributions.php', {method: 'POST', body: fd}); } catch (e) { if (MODE === 'php') return {ok: false, erreur: 'Envoi impossible, réessayez plus tard.'}; } }
  // démo statique : la contribution est gardée dans ce navigateur, en attente de validation
  const l = LS.get('contributions', []);
  const c = {id: Date.now(), pseudo: fd.get('pseudo'), type: fd.get('type'), contenu: fd.get('contenu') || fd.get('legende') || '', etape: +fd.get('etape'), statut: 'en_attente', date_creation: new Date().toISOString().slice(0, 10)};
  const f = fd.get('image'); if (f && f.size) c.image = await new Promise(r => { const fr = new FileReader(); fr.onload = () => r(fr.result); fr.readAsDataURL(f); });
  l.push(c); LS.set('contributions', l);
  return {ok: true, statut: 'en_attente', demo: true};
}
export async function enregistrerVisite(v) {
  try { const r = await php('visites.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({...v, code: etat.code})}); if (r && r.code) etat.code = r.code; return r; } catch (_) {}
  const code = etat.code || ('GIV-' + Math.random().toString(36).slice(2, 6).toUpperCase());
  etat.code = code; LS.set('visite.' + code, v); return {ok: true, code};
}
export async function reprendreVisite(code) {
  try { const r = await php('visites.php?code=' + encodeURIComponent(code.trim().toUpperCase())); if (r.ok) etat.code = code.trim().toUpperCase(); return r; } catch (_) {}
  const k = code.trim().toUpperCase(), v = LS.get('visite.' + k, null); if (v) etat.code = k; return v ? {ok: true, visite: v} : {ok: false};
}
export const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
export const img = n => BASE + 'assets/oeuvres/' + n + '.webp';
// menu mobile
const mb = document.querySelector('.menu-btn');
if (mb) mb.addEventListener('click', () => { const n = document.querySelector('.nav'); const o = n.classList.toggle('ouvert'); mb.setAttribute('aria-expanded', o); });
