<?php
require_once __DIR__ . '/includes/admin_helpers.php';
$pdo = adminPdo();
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page puis réessayez.');
    }

    if (($_POST['action'] ?? '') === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            $message = 'Identifiant de lieu invalide.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM lieu WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $message = $stmt->rowCount() ? 'Le lieu a été supprimé.' : 'Ce lieu n’existe plus.';
            } catch (PDOException $e) {
                $message = 'Impossible de supprimer ce lieu pour le moment.';
                $messageType = 'error';
            }
        }
    }
}

$items = $pdo->query('SELECT l.id, l.name, l.location, l.description, l.image_url,
                             COUNT(DISTINCT e.id) AS etapes_count
                      FROM lieu l LEFT JOIN etape e ON e.lieu_id = l.id
                      GROUP BY l.id, l.name, l.location, l.description, l.image_url
                      ORDER BY l.name')->fetchAll();
$rows = [];
foreach ($items as $item) {
    $id = (int) $item['id'];
    $actions = '<div class="table-actions">'
        . '<a class="button-small" href="lieu-form.php?id=' . $id . '">Modifier</a>'
        . '<form method="post" onsubmit="return confirm(\'Supprimer ce lieu ? Ses étapes, œuvres, questions et associations seront également supprimées.\');">'
        . csrfField()
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button class="button-small button-danger" type="submit">Supprimer</button></form></div>';
    $rows[] = [
        '<strong>#' . $id . ' · ' . h($item['name']) . '</strong>',
        h($item['location'] ?: '—'),
        (int) $item['etapes_count'],
        h($item['image_url'] ?: '—'),
        $actions,
    ];
}

adminHeader('Gestion des lieux', 'lieux');
?>
<section class="panel">
    <?php if ($message !== ''): ?><p class="notice <?= $messageType === 'error' ? 'notice-error' : 'notice-success' ?>"><?= h($message) ?></p><?php endif; ?>
    <div class="panel-heading">
        <div><h3>Lieux enregistrés</h3><p class="muted"><?= count($items) ?> lieu(x)</p></div>
        <a class="button-primary link-button" href="lieu-form.php">+ Ajouter un lieu</a>
    </div>
    <?php renderAdminTable(['Lieu', 'Localisation', 'Nombre d’étapes', 'Image', 'Actions'], $rows, 'Aucun lieu enregistré.'); ?>
    <p class="help-text">Attention : la suppression d’un lieu entraîne aussi la suppression de ses étapes et des données qui leur sont rattachées (œuvres, questions et associations aux parcours), conformément aux relations SQL du projet.</p>
</section>
<?php adminFooter(); ?>
