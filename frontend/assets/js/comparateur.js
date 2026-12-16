// Comparateur lieu ⇄ tableau (souris, doigt et clavier grâce à <input type="range">)

export function initComparateur(comparateur) {
    const curseur = comparateur.querySelector('.comparateur-curseur');
    if (!curseur) return;

    const mettreAJour = () => {
        comparateur.style.setProperty('--position', `${curseur.value}%`);
    };

    curseur.addEventListener('input', mettreAJour);
    mettreAJour();
}

document.querySelectorAll('[data-comparateur]').forEach(initComparateur);