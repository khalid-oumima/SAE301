<?php
/**
 * Fonctions communes au tableau de bord (A1) et aux statistiques (A6) :
 * périodes, formats des nombres et menu latéral.
 */

const PERIODES = [
    '7'    => '7 derniers jours',
    '30'   => '30 derniers jours',
    '90'   => '90 derniers jours',
    'tout' => 'Depuis le début',
];

/** Période demandée dans l'adresse (?periode=30) : clé, nombre de jours (0 = tout) et date de début. */
function periodeDemandee(): array
{
    $periode = (string) ($_GET['periode'] ?? '30');
    if (!isset(PERIODES[$periode])) {
        $periode = '30';
    }
    $jours = $periode === 'tout' ? 0 : (int) $periode;
    $debut = $jours > 0 ? date('Y-m-d 00:00:00', strtotime('-' . ($jours - 1) . ' days')) : '1970-01-01 00:00:00';

    return [$periode, $jours, $debut];
}

function nombre(int $n): string
{
    return number_format($n, 0, ',', "\u{00A0}");
}

function pourcent(float $part, float $total): int
{
    return $total > 0 ? (int) round($part * 100 / $total) : 0;
}

function estCreation(array $c): bool
{
    return in_array($c['type'] ?? '', ['photo', 'creation', 'image'], true) || !empty($c['image_path']);
}

/** Menu latéral vert de l'administration ($actif : accueil ou statistiques). */
function menuAdmin(string $actif, int $aModerer = 0): void
{
    $liens = [
        ['accueil', 'index.php', 'Tableau de bord'],
        ['contributions', 'moderation.php', 'Contributions'],
        ['lieux', 'lieux.php', 'Lieux et étapes'],
        ['oeuvres', 'oeuvres.php', 'Œuvres'],
        ['parcours', 'parcours.php', 'Parcours'],
        ['statistiques', 'statistiques.php', 'Statistiques'],
    ];
    ?>
    <aside class="menu">
        <p class="menu-logo">Giverny <span>Administration</span></p>
        <nav aria-label="Navigation administration">
            <ul>
                <?php foreach ($liens as [$cle, $url, $libelle]): ?>
                    <li><a href="<?= h($url) ?>"<?= $actif === $cle ? ' aria-current="page"' : '' ?>><?= h($libelle) ?><?php if ($cle === 'contributions' && $aModerer > 0): ?> <span class="pastille"><?= $aModerer ?></span><?php endif; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="menu-bas">
            <a href="../frontend/index.html">Voir le site <span aria-hidden="true">↗</span></a>
            <form method="post" action="logout.php">
                <?= csrfField() ?>
                <button type="submit">Déconnexion</button>
            </form>
        </div>
    </aside>
    <?php
}
