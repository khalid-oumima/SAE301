<?php
require_once __DIR__ . '/includes/admin_helpers.php';

$pdo = adminPdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$isEdit = $id > 0;
$errors = [];
$allowedDifficulties = ['facile', 'intermediaire', 'difficile'];

$data = [
    'name' => '',
    'description' => '',
    'difficulty' => 'facile',
    'estimated_duration' => '',
    'is_active' => '1',
];
$selectedEtapes = [];

// Charger les étapes avec leur lieu pour rendre la sélection compréhensible.
$etapes = $pdo->query(
    'SELECT e.id, e.name, e.lieu_id, l.name AS lieu_name
     FROM etape e
     INNER JOIN lieu l ON l.id = e.lieu_id
     ORDER BY l.name, e.ordre, e.name'
)->fetchAll(PDO::FETCH_ASSOC);

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT id, name, description, difficulty, estimated_duration, is_active FROM parcours WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        http_response_code(404);
        exit('Parcours introuvable.');
    }

    $data = array_merge($data, $existing);
    $data['estimated_duration'] = $existing['estimated_duration'] === null ? '' : (string) $existing['estimated_duration'];
    $data['is_active'] = (string) (int) $existing['is_active'];

    $stmt = $pdo->prepare('SELECT etape_id, ordre FROM parcours_etape WHERE parcours_id = :id ORDER BY ordre, etape_id');
    $stmt->execute(['id' => $id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $association) {
        $selectedEtapes[(int) $association['etape_id']] = (int) $association['ordre'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page puis réessayez.');
    }

    $data['name'] = trim((string) ($_POST['name'] ?? ''));
    $data['description'] = trim((string) ($_POST['description'] ?? ''));
    $data['difficulty'] = trim((string) ($_POST['difficulty'] ?? ''));
    $data['estimated_duration'] = trim((string) ($_POST['estimated_duration'] ?? ''));
    $data['is_active'] = (string) ($_POST['is_active'] ?? '0');

    if ($data['name'] === '') {
        $errors[] = 'Le nom du parcours est obligatoire.';
    } elseif ((function_exists('mb_strlen') ? mb_strlen($data['name'], 'UTF-8') : strlen($data['name'])) > 150) {
        $errors[] = 'Le nom du parcours ne doit pas dépasser 150 caractères.';
    }

    if (!in_array($data['difficulty'], $allowedDifficulties, true)) {
        $errors[] = 'Veuillez sélectionner un niveau de difficulté valide.';
    }

    $duration = null;
    if ($data['estimated_duration'] !== '') {
        $duration = filter_var($data['estimated_duration'], FILTER_VALIDATE_INT);
        if ($duration === false || $duration < 1 || $duration > 100000) {
            $errors[] = 'La durée doit être un nombre entier de minutes supérieur à zéro.';
        }
    }

    if (!in_array($data['is_active'], ['0', '1'], true)) {
        $errors[] = 'Le statut du parcours est invalide.';
    }

    // Récupération et validation de la liste des étapes sélectionnées.
    $postedIds = $_POST['etapes'] ?? [];
    $postedOrders = $_POST['ordre_etape'] ?? [];
    if (!is_array($postedIds)) {
        $postedIds = [];
    }
    if (!is_array($postedOrders)) {
        $postedOrders = [];
    }

    $selectedIds = [];
    foreach ($postedIds as $rawId) {
        $etapeId = filter_var($rawId, FILTER_VALIDATE_INT);
        if ($etapeId === false || $etapeId < 1) {
            $errors[] = 'Une étape sélectionnée possède un identifiant invalide.';
            continue;
        }
        $selectedIds[] = $etapeId;
    }
    $selectedIds = array_values(array_unique($selectedIds));

    $selectedEtapes = [];
    foreach ($selectedIds as $etapeId) {
        $position = filter_var($postedOrders[$etapeId] ?? null, FILTER_VALIDATE_INT);
        if ($position === false || $position < 1 || $position > 10000) {
            $errors[] = 'Chaque étape sélectionnée doit avoir un ordre entier positif.';
            continue;
        }
        $selectedEtapes[$etapeId] = $position;
    }

    if (count($selectedEtapes) !== count($selectedIds)) {
        $errors[] = 'Vérifiez l’ordre indiqué pour les étapes sélectionnées.';
    }

    if ($selectedIds) {
        $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
        $stmt = $pdo->prepare("SELECT id FROM etape WHERE id IN ($placeholders)");
        $stmt->execute($selectedIds);
        $validIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (count($validIds) !== count($selectedIds)) {
            $errors[] = 'Une ou plusieurs étapes sélectionnées n’existent plus.';
        }
    }

    // Deux étapes ne peuvent pas occuper la même position dans un parcours.
    if (!$errors && count(array_unique(array_values($selectedEtapes))) !== count($selectedEtapes)) {
        $errors[] = 'Chaque étape doit avoir une position différente dans le parcours.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $params = [
                'name' => $data['name'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'difficulty' => $data['difficulty'],
                'estimated_duration' => $duration,
                'is_active' => (int) $data['is_active'],
            ];

            if ($isEdit) {
                $params['id'] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE parcours
                     SET name = :name, description = :description, difficulty = :difficulty,
                         estimated_duration = :estimated_duration, is_active = :is_active
                     WHERE id = :id'
                );
                $stmt->execute($params);
                $parcoursId = $id;
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO parcours (name, description, difficulty, estimated_duration, is_active)
                     VALUES (:name, :description, :difficulty, :estimated_duration, :is_active)'
                );
                $stmt->execute($params);
                $parcoursId = (int) $pdo->lastInsertId();
            }

            // Remplacement atomique des associations, en conservant l'ordre saisi.
            $stmt = $pdo->prepare('DELETE FROM parcours_etape WHERE parcours_id = :id');
            $stmt->execute(['id' => $parcoursId]);

            if ($selectedEtapes) {
                asort($selectedEtapes, SORT_NUMERIC);
                $insert = $pdo->prepare(
                    'INSERT INTO parcours_etape (parcours_id, etape_id, ordre)
                     VALUES (:parcours_id, :etape_id, :ordre)'
                );
                foreach ($selectedEtapes as $etapeId => $position) {
                    $insert->execute([
                        'parcours_id' => $parcoursId,
                        'etape_id' => $etapeId,
                        'ordre' => $position,
                    ]);
                }
            }

            $pdo->commit();
            header('Location: parcours.php?success=' . ($isEdit ? 'updated' : 'created'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erreur enregistrement parcours admin : ' . $e->getMessage());
            $errors[] = 'Une erreur est survenue pendant l’enregistrement. Vérifiez la base de données et réessayez.';
        }
    }
}

adminHeader($isEdit ? 'Modifier un parcours' : 'Ajouter un parcours', 'parcours');
?>
<section class="panel form-panel">
    <?php if ($errors): ?>
        <div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="admin-form">
        <?= csrfField() ?>

        <label>Nom du parcours <span class="required">*</span>
            <input type="text" name="name" maxlength="150" required value="<?= h($data['name']) ?>">
        </label>

        <label>Description
            <textarea name="description" rows="4" maxlength="10000"><?= h($data['description']) ?></textarea>
        </label>

        <div class="form-grid-two">
            <label>Niveau de difficulté <span class="required">*</span>
                <select name="difficulty" required>
                    <option value="facile" <?= $data['difficulty'] === 'facile' ? 'selected' : '' ?>>Facile</option>
                    <option value="intermediaire" <?= $data['difficulty'] === 'intermediaire' ? 'selected' : '' ?>>Intermédiaire</option>
                    <option value="difficile" <?= $data['difficulty'] === 'difficile' ? 'selected' : '' ?>>Difficile</option>
                </select>
            </label>

            <label>Durée estimée (minutes)
                <input type="number" name="estimated_duration" min="1" max="100000" step="1" value="<?= h($data['estimated_duration']) ?>" placeholder="Ex. 30">
            </label>
        </div>

        <label>État du parcours
            <select name="is_active">
                <option value="1" <?= $data['is_active'] === '1' ? 'selected' : '' ?>>Actif (visible dans l’API publique)</option>
                <option value="0" <?= $data['is_active'] === '0' ? 'selected' : '' ?>>Inactif</option>
            </select>
        </label>

        <fieldset class="association-fieldset" id="etapes">
            <legend>Étapes du parcours</legend>
            <p class="help-text">Coche les étapes à inclure puis indique leur position. Les numéros doivent être uniques. L’ordre est enregistré dans la table <code>parcours_etape</code>.</p>

            <?php if (!$etapes): ?>
                <p class="muted">Aucune étape disponible. Crée d’abord des étapes dans le module A3/A4.</p>
            <?php else: ?>
                <div class="association-list">
                    <?php foreach ($etapes as $etape): ?>
                        <?php
                        $etapeId = (int) $etape['id'];
                        $isSelected = array_key_exists($etapeId, $selectedEtapes);
                        $position = $isSelected ? $selectedEtapes[$etapeId] : (count($selectedEtapes) + 1);
                        ?>
                        <div class="journey-option">
                            <label>
                                <input type="checkbox" name="etapes[]" value="<?= $etapeId ?>" <?= $isSelected ? 'checked' : '' ?>>
                                <span>
                                    <strong><?= h($etape['name']) ?></strong><br>
                                    <small><?= h($etape['lieu_name']) ?> · Étape #<?= $etapeId ?></small>
                                </span>
                            </label>
                            <label class="journey-order">
                                <span>Position</span>
                                <input type="number" name="ordre_etape[<?= $etapeId ?>]" min="1" max="10000" step="1" value="<?= (int) $position ?>" aria-label="Position de <?= h($etape['name']) ?>">
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </fieldset>

        <div class="form-actions">
            <button class="button-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le parcours' ?></button>
            <a class="button-secondary" href="parcours.php">Annuler</a>
        </div>
    </form>
</section>
<?php adminFooter(); ?>
