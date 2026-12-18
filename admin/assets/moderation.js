// A2 — Modération : valider, refuser ou supprimer sans recharger la page.
// POST api/admin/moderation.php avec le jeton CSRF de la session (A0).

(() => {
  const racine = document.getElementById('moderation');
  if (!racine) return;

  const jeton = racine.dataset.csrf;
  const adresse = racine.dataset.api;
  const corps = document.getElementById('moderation-liste');
  const selectType = document.getElementById('filtre-type');
  const message = document.getElementById('moderation-message');
  const vide = document.getElementById('moderation-vide');
  const detailVide = document.getElementById('detail-vide');
  const boutonsStatut = [...document.querySelectorAll('[data-filtre-statut]')];
  const STATUT_APRES = { valider: 'approuvee', refuser: 'refusee' };

  let statutFiltre = 'en_attente';
  let selection = null;
  let minuteur = null;

  const lignes = () => [...corps.querySelectorAll('tr')];
  const detail = (id) => document.querySelector(`.detail[data-id="${id}"]`);

  const correspond = (ligne) =>
    ligne.dataset.status === statutFiltre
    && (selectType.value === 'tous' || ligne.dataset.type === selectType.value);

  // ---------- Affichage ----------

  function afficher() {
    const visibles = lignes().filter((ligne) => {
      const ok = correspond(ligne);
      ligne.hidden = !ok;
      return ok;
    });

    // La contribution sélectionnée doit être visible : sinon on prend la première
    if (!visibles.some((l) => l.dataset.id === selection)) {
      selection = visibles[0] ? visibles[0].dataset.id : null;
    }

    lignes().forEach((ligne) => {
      if (ligne.dataset.id === selection) ligne.setAttribute('aria-current', 'true');
      else ligne.removeAttribute('aria-current');
    });

    document.querySelectorAll('.detail').forEach((d) => { d.hidden = d.dataset.id !== selection; });

    vide.hidden = visibles.length > 0;
    detailVide.hidden = selection !== null;

    boutonsStatut.forEach((b) => {
      b.setAttribute('aria-pressed', String(b.dataset.filtreStatut === statutFiltre));
    });

    majBoutons();
  }

  function majCompteurs() {
    const total = { en_attente: 0, approuvee: 0, refusee: 0 };
    lignes().forEach((l) => { if (l.dataset.status in total) total[l.dataset.status] += 1; });

    Object.entries(total).forEach(([statut, n]) => {
      document.querySelectorAll(`[data-compteur="${statut}"]`).forEach((el) => { el.textContent = n; });
    });

    const pastille = document.querySelector('[data-compteur-menu]');
    pastille.textContent = total.en_attente;
    pastille.hidden = total.en_attente === 0;
  }

  // Un bouton est inutile quand la contribution a déjà ce statut
  function majBoutons() {
    lignes().forEach((ligne) => {
      const zones = [ligne, detail(ligne.dataset.id)].filter(Boolean);
      zones.forEach((zone) => {
        const valider = zone.querySelector('[data-action="valider"]');
        const refuser = zone.querySelector('[data-action="refuser"]');
        if (valider) valider.disabled = ligne.dataset.status === 'approuvee';
        if (refuser) refuser.disabled = ligne.dataset.status === 'refusee';
      });
    });
  }

  function afficherMessage(texte, succes) {
    clearTimeout(minuteur);
    message.textContent = texte;
    message.className = `message ${succes ? 'est-succes' : 'est-erreur'}`;
    message.setAttribute('role', succes ? 'status' : 'alert');
    message.hidden = false;
    if (succes) minuteur = setTimeout(() => { message.hidden = true; }, 6000);
  }

  // ---------- Envoi ----------

  async function moderer(ligne, action, zone) {
    const id = ligne.dataset.id;
    const boutons = [...ligne.querySelectorAll('button'), ...(detail(id)?.querySelectorAll('button') || [])];
    const motif = zone?.querySelector('[data-motif]')?.value || '';

    boutons.forEach((b) => { b.disabled = true; });

    // La ligne suivante prendra la place de celle qui quitte la liste
    const visibles = lignes().filter((l) => !l.hidden);
    const suivante = visibles[visibles.indexOf(ligne) + 1] || visibles[visibles.indexOf(ligne) - 1];

    try {
      const reponse = await fetch(adresse, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': jeton },
        body: JSON.stringify({ id: Number(id), action, motif, csrf_token: jeton }),
      });

      let donnees = {};
      try { donnees = await reponse.json(); } catch { /* réponse non JSON */ }

      if (reponse.status === 401) {
        afficherMessage('Votre session a expiré : reconnectez-vous.', false);
        setTimeout(() => { window.location.href = 'login.php'; }, 1500);
        return;
      }

      if (!reponse.ok || !donnees.success) throw new Error(donnees.error || 'La modération a échoué.');

      if (action === 'supprimer') {
        detail(id)?.remove();
        ligne.remove();
      } else {
        ligne.dataset.status = STATUT_APRES[action];
        const d = detail(id);
        if (d) d.dataset.status = STATUT_APRES[action];
        // Le motif n'est gardé que pour un refus
        const select = d?.querySelector('[data-motif]');
        if (select && action === 'valider') select.value = '';
      }

      if (suivante && !correspond(ligne)) selection = suivante.dataset.id;

      majCompteurs();
      afficher();
      afficherMessage(donnees.message, true);
    } catch (erreur) {
      afficher();
      afficherMessage(erreur.message || 'Impossible de joindre le serveur.', false);
    }
  }

  // ---------- Événements ----------

  racine.addEventListener('click', (e) => {
    const bouton = e.target.closest('[data-action]');

    if (bouton) {
      if (bouton.disabled) return;
      const zone = bouton.closest('.detail');
      const ligne = zone
        ? corps.querySelector(`tr[data-id="${zone.dataset.id}"]`)
        : bouton.closest('tr');
      if (!ligne) return;

      if (bouton.dataset.action === 'supprimer'
        && !window.confirm('Supprimer définitivement cette contribution ?')) return;

      moderer(ligne, bouton.dataset.action, zone);
      return;
    }

    const ligne = e.target.closest('#moderation-liste tr');
    if (ligne && !e.target.closest('.ligne-actions')) {
      selection = ligne.dataset.id;
      afficher();
    }
  });

  boutonsStatut.forEach((b) => {
    b.addEventListener('click', () => { statutFiltre = b.dataset.filtreStatut; afficher(); });
  });

  selectType.addEventListener('change', afficher);

  afficher();
})();
