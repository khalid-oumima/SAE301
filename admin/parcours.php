<?php
require_once __DIR__ . '/includes/admin_helpers.php';

$pdo = adminPdo();
$errors = [];
$successMessages = [
    'created' => 'Le parcours a été créé.',
    'updated' => 'Le parcours a été modifié.',
    'deleted' => 'Le parcours a été supprimé.',
    'reordered' => 'L’ordre des étapes a été mis à jour.',
];

// Suppression exclusivement en POST, avec vérification CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page puis réessayez.');
    }

    $deleteId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$deleteId || $deleteId < 1) {
        $errors[] = 'Identifiant de parcours invalide.';
    } else {
        try {
            // La clé étrangère fk_pe_parcours supprime les associations automatiquement.
            $stmt = $pdo->prepare('DELETE FROM parcours WHERE id = :id');
            $stmt->execute(['id' => $deleteId]);
            header('Location: parcours.php?success=deleted');
            exit;
        } catch (Throwable $e) {
            error_log('Erreur suppression parcours admin : ' . $e->getMessage());
            $errors[] = 'Impossible de supprimer ce parcours pour le moment.';
        }
    }
}

$items = $pdo->query(
    'SELECT p.id, p.name, p.difficulty, p.estimated_duration, p.is_active,
            COUNT(pe.etape_id) AS etapes_count
     FROM parcours p
     LEFT JOIN parcours_etape pe ON pe.parcours_id = p.id
     GROUP BY p.id, p.name, p.difficulty, p.estimated_duration, p.is_active
     ORDER BY p.name, p.id'
)->fetchAll(PDO::FETCH_ASSOC);

$rows = [];
foreach ($items as $item) {
    $id = (int) $item['id'];
    $actions = '<div class="table-actions">'
        . '<a class="button-small" href="parcours-form.php?id=' . $id . '">Modifier</a>'
        . '<a class="button-small" href="parcours-form.php?id=' . $id . '#etapes">Gérer les étapes</a>'
        . '<form method="post" onsubmit="return confirm(\'Supprimer définitivement ce parcours ?\');">'
        . csrfField()
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<button class="button-small button-danger" type="submit">Supprimer</button>'
        . '</form></div>';

    $rows[] = [
        '<strong>#' . $id . ' · ' . h($item['name']) . '</strong>',
        h($item['difficulty'] ?: '—'),
        h($item['estimated_duration'] !== null ? $item['estimated_duration'] . ' min' : '—'),
        (int) $item['etapes_count'],
        (int) $item['is_active'] === 1 ? '<span class="status-active">Actif</span>' : '<span class="status-inactive">Inactif</span>',
        $actions,
    ];
}

adminHeader('Gestion des parcours', 'parcours');
?>
<section class="panel">
    <div class="panel-heading">
        <div>
            <h3>Parcours enregistrés</h3>
            <p class="muted"><?= count($items) ?> parcours</p>
        </div>
        <a class="button-primary" href="parcours-form.php">+ Ajouter un parcours</a>
    </div>

    <?php if (isset($_GET['success'], $successMessages[$_GET['success']])): ?>
        <div class="notice notice-success"><?= h($successMessages[$_GET['success']]) ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <?php renderAdminTable(
        ['Parcours', 'Niveau', 'Durée', 'Nombre d’étapes', 'État', 'Actions'],
        $rows,
        'Aucun parcours enregistré.'
    ); ?>
</section>
<?php adminFooter(); ?>
