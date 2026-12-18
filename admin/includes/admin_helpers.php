<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/../../backend/config/Database.php';

requireAdmin();

function adminPdo(): PDO
{
    return Database::getInstance()->getConnection();
}

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** $styles : feuilles de style propres à la page (chemins relatifs à admin/). */
function adminHeader(string $title, string $active, array $styles = []): void
{
    $nav = [
        'index.php' => ['Accueil', 'accueil'],
        'lieux.php' => ['Lieux', 'lieux'],
        'etapes.php' => ['Étapes', 'etapes'],
        'oeuvres.php' => ['Œuvres', 'oeuvres'],
        'parcours.php' => ['Parcours', 'parcours'],
        'moderation.php' => ['Modération', 'moderation'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> · Administration SAE 3.01</title>
        <link rel="stylesheet" href="assets/admin.css">
        <link rel="stylesheet" href="assets/crud.css">
        <?php foreach ($styles as $style): ?>
            <link rel="stylesheet" href="<?= h($style) ?>">
        <?php endforeach; ?>
    </head>
    <body>
    <header class="admin-header">
        <div><p class="eyebrow">SAE 3.01</p><h1>Administration</h1></div>
        <form method="post" action="logout.php">
            <?= csrfField() ?>
            <button class="button-secondary" type="submit">Déconnexion</button>
        </form>
    </header>
    <nav class="admin-nav" aria-label="Navigation administration">
        <?php foreach ($nav as $url => [$label, $key]): ?>
            <a href="<?= h($url) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
        <a href="../frontend/index.html">Voir le site ↗</a>
    </nav>
    <main class="admin-main">
        <div class="page-heading"><div><p class="eyebrow">Gestion des contenus</p><h2><?= h($title) ?></h2></div></div>
    <?php
}

function adminFooter(): void
{
    ?>
    </main>
    </body>
    </html>
    <?php
}

/** Affiche le gabarit commun des tableaux d'administration. */
function renderAdminTable(array $columns, array $rows, string $emptyMessage = 'Aucun résultat.'): void
{
    ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr>
                <?php foreach ($columns as $column): ?><th scope="col"><?= h($column) ?></th><?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td class="empty-cell" colspan="<?= count($columns) ?>"><?= h($emptyMessage) ?></td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr><?php foreach ($row as $cell): ?><td><?= $cell ?></td><?php endforeach; ?></tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
