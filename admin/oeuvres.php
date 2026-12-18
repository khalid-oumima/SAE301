<?php
require_once __DIR__ . '/includes/admin_helpers.php';
$pdo = adminPdo();
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page puis réessayez.');
    }
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        $message = 'Identifiant d’œuvre invalide.';
        $messageType = 'error';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('DELETE FROM etape_oeuvre WHERE oeuvre_id = :id');
            $stmt->execute(['id' => $id]);
            $stmt = $pdo->prepare('DELETE FROM oeuvre WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $deleted = $stmt->rowCount();
            $pdo->commit();
            $message = $deleted ? 'L’œuvre et ses associations aux étapes ont été supprimées.' : 'Cette œuvre n’existe plus.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $message = 'Impossible de supprimer cette œuvre. Vérifiez si elle est utilisée par d’autres données.';
            $messageType = 'error';
        }
    }
}

$sql = 'SELECT o.id, o.title, o.artist, o.year_created, o.image_url, l.name AS lieu_name,
               COUNT(DISTINCT eo.etape_id) AS etapes_count,
               GROUP_CONCAT(DISTINCT e.name ORDER BY e.ordre, e.name SEPARATOR ", ") AS etapes_names
        FROM oeuvre o
        LEFT JOIN lieu l ON l.id = o.lieu_id
        LEFT JOIN etape_oeuvre eo ON eo.oeuvre_id = o.id
        LEFT JOIN etape e ON e.id = eo.etape_id
        GROUP BY o.id, o.title, o.artist, o.year_created, o.image_url, l.name
        ORDER BY o.title';
$items = $pdo->query($sql)->fetchAll();
$rows = [];
foreach ($items as $item) {
    $id = (int) $item['id'];
    $actions = '<div class="table-actions">'
        . '<a class="button-small" href="oeuvre-form.php?id=' . $id . '">Modifier</a>'
        . '<form method="post" onsubmit="return confirm(\'Supprimer cette œuvre et ses associations aux étapes ?\');">'
        . csrfField()
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button class="button-small button-danger" type="submit">Supprimer</button></form></div>';
    $rows[] = [
        '<strong>#' . $id . ' · ' . h($item['title']) . '</strong>',
        h($item['artist'] ?: '—'),
        h($item['year_created'] ?: '—'),
        h($item['lieu_name'] ?: '—'),
        h($item['etapes_names'] ?: '—'),
        (int) $item['etapes_count'],
        h($item['image_url'] ?: '—'),
        $actions,
    ];
}

adminHeader('Gestion des œuvres', 'oeuvres');
?>
<section class="panel">
    <?php if ($message !== ''): ?><p class="notice <?= $messageType === 'error' ? 'notice-error' : 'notice-success' ?>"><?= h($message) ?></p><?php endif; ?>
    <div class="panel-heading">
        <div><h3>Œuvres enregistrées</h3><p class="muted"><?= count($items) ?> œuvre(s)</p></div>
        <a class="button-primary link-button" href="oeuvre-form.php">+ Ajouter une œuvre</a>
    </div>
    <?php renderAdminTable(['Œuvre', 'Artiste', 'Année', 'Lieu', 'Étapes associées', 'Nb. étapes', 'Image', 'Actions'], $rows, 'Aucune œuvre enregistrée.'); ?>
    <p class="help-text">Une œuvre peut être associée à plusieurs étapes, mais toutes les étapes associées doivent appartenir au même lieu.</p>
</section>
<?php adminFooter(); ?>
