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
        $message = 'Identifiant d’étape invalide.';
        $messageType = 'error';
    } else {
        try {
            $stmt = $pdo->prepare('DELETE FROM etape WHERE id = :id');
            $stmt->execute(['id' => $id]);
            $message = $stmt->rowCount() ? 'L’étape a été supprimée.' : 'Cette étape n’existe plus.';
        } catch (PDOException $e) {
            $message = 'Impossible de supprimer cette étape pour le moment.';
            $messageType = 'error';
        }
    }
}

$lieuId = filter_input(INPUT_GET, 'lieu', FILTER_VALIDATE_INT) ?: 0;
$parcoursId = filter_input(INPUT_GET, 'parcours', FILTER_VALIDATE_INT) ?: 0;
$lieux = $pdo->query('SELECT id, name FROM lieu ORDER BY name')->fetchAll();
$parcours = $pdo->query('SELECT id, name FROM parcours ORDER BY name')->fetchAll();
$sql = 'SELECT e.id, e.name, e.ordre, e.position_x, e.position_y, e.position_z, l.name AS lieu_name
        FROM etape e INNER JOIN lieu l ON l.id = e.lieu_id';
$params = [];
if ($parcoursId > 0) {
    $sql .= ' INNER JOIN parcours_etape pe ON pe.etape_id = e.id AND pe.parcours_id = :parcours_id';
    $params['parcours_id'] = $parcoursId;
}
$where = [];
if ($lieuId > 0) {
    $where[] = 'e.lieu_id = :lieu_id';
    $params['lieu_id'] = $lieuId;
}
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY l.name, e.ordre, e.id';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etapes = $stmt->fetchAll();
$rows = [];
foreach ($etapes as $e) {
    $id = (int) $e['id'];
    $actions = '<div class="table-actions">'
        . '<a class="button-small" href="etape-form.php?id=' . $id . '">Modifier</a>'
        . '<form method="post" onsubmit="return confirm(\'Supprimer cette étape ? Les œuvres, questions et associations aux parcours liées à cette étape seront également supprimées.\');">'
        . csrfField()
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button class="button-small button-danger" type="submit">Supprimer</button></form></div>';
    $rows[] = [
        '<strong>#' . $id . ' · ' . h($e['name']) . '</strong>',
        h($e['lieu_name']),
        (int) $e['ordre'],
        'X : ' . h($e['position_x']) . '<br>Y : ' . h($e['position_y']) . '<br>Z : ' . h($e['position_z']),
        $actions,
    ];
}

adminHeader('Gestion des étapes', 'etapes');
?>
<section class="panel">
    <?php if ($message !== ''): ?><p class="notice <?= $messageType === 'error' ? 'notice-error' : 'notice-success' ?>"><?= h($message) ?></p><?php endif; ?>
    <div class="panel-heading"><div><h3>Filtres</h3><p class="muted">Filtrer les étapes par lieu et/ou par parcours.</p></div></div>
    <form method="get" class="filters">
        <label>Lieu<select name="lieu"><option value="0">Tous les lieux</option><?php foreach ($lieux as $lieu): ?><option value="<?= (int) $lieu['id'] ?>" <?= $lieuId === (int) $lieu['id'] ? 'selected' : '' ?>><?= h($lieu['name']) ?></option><?php endforeach; ?></select></label>
        <label>Parcours<select name="parcours"><option value="0">Tous les parcours</option><?php foreach ($parcours as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $parcoursId === (int) $p['id'] ? 'selected' : '' ?>><?= h($p['name']) ?></option><?php endforeach; ?></select></label>
        <button class="button-primary" type="submit">Appliquer</button><a class="button-secondary link-button" href="etapes.php">Réinitialiser</a>
    </form>
</section>
<section class="panel">
    <div class="panel-heading"><div><h3>Étapes enregistrées</h3><p class="muted"><?= count($etapes) ?> résultat(s)</p></div><a class="button-primary link-button" href="etape-form.php">+ Ajouter une étape</a></div>
    <?php renderAdminTable(['Étape', 'Lieu', 'Ordre', 'Position dans la scène 3D', 'Actions'], $rows, 'Aucune étape ne correspond à ces filtres.'); ?>
    <p class="help-text">La suppression d’une étape supprime également ses œuvres, questions et associations aux parcours, conformément aux contraintes de la base SQL.</p>
</section>
<?php adminFooter(); ?>
