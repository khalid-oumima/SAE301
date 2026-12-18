<?php
require_once __DIR__ . '/includes/admin_helpers.php';
$pdo = adminPdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$isEdit = $id > 0;
$errors = [];
$data = [
    'title' => '', 'artist' => '', 'year_created' => '',
    'description_debutant' => '', 'description_expert' => '', 'image_url' => '',
    'lieu_id' => '', 'etape_id' => '',
];
$selectedEtapes = [];
$lieux = $pdo->query('SELECT id, name FROM lieu ORDER BY name')->fetchAll();
$etapes = $pdo->query('SELECT e.id, e.lieu_id, e.name, e.ordre, l.name AS lieu_name FROM etape e INNER JOIN lieu l ON l.id=e.lieu_id ORDER BY l.name, e.ordre, e.name')->fetchAll();

if (!$lieux || !$etapes) {
    http_response_code(400);
    exit('Créez d’abord au moins un lieu et une étape avant d’ajouter une œuvre.');
}

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM oeuvre WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Œuvre introuvable.');
    }
    $data = array_merge($data, $existing);
    $stmt = $pdo->prepare('SELECT etape_id FROM etape_oeuvre WHERE oeuvre_id = :id ORDER BY etape_id');
    $stmt->execute(['id' => $id]);
    $selectedEtapes = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    // Compatibilité : les anciennes œuvres possèdent toujours un etape_id principal.
    if (!$selectedEtapes && !empty($existing['etape_id'])) $selectedEtapes = [(int) $existing['etape_id']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page puis réessayez.');
    }

    foreach (['title', 'artist', 'year_created', 'description_debutant', 'description_expert', 'image_url', 'lieu_id', 'etape_id'] as $field) {
        $data[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    if ($data['title'] === '') {
        $errors[] = 'Le titre de l’œuvre est obligatoire.';
    } elseif ((function_exists('mb_strlen') ? mb_strlen($data['title'], 'UTF-8') : strlen($data['title'])) > 200) {
        $errors[] = 'Le titre ne doit pas dépasser 200 caractères.';
    }
    if ((function_exists('mb_strlen') ? mb_strlen($data['artist'], 'UTF-8') : strlen($data['artist'])) > 150) {
        $errors[] = 'Le nom de l’artiste ne doit pas dépasser 150 caractères.';
    }
    if ((function_exists('mb_strlen') ? mb_strlen($data['image_url'], 'UTF-8') : strlen($data['image_url'])) > 255) {
        $errors[] = 'Le chemin de l’image ne doit pas dépasser 255 caractères.';
    }

    $lieuId = filter_var($data['lieu_id'], FILTER_VALIDATE_INT);
    $primaryEtapeId = filter_var($data['etape_id'], FILTER_VALIDATE_INT);
    if (!$lieuId || $lieuId < 1) $errors[] = 'Veuillez sélectionner un lieu valide.';
    if (!$primaryEtapeId || $primaryEtapeId < 1) $errors[] = 'Veuillez sélectionner une étape principale.';

    $year = null;
    if ($data['year_created'] !== '') {
        $year = filter_var($data['year_created'], FILTER_VALIDATE_INT);
        if ($year === false || $year < 1 || $year > 9999) $errors[] = 'L’année doit être un entier compris entre 1 et 9999.';
    }

    $postedEtapes = $_POST['etapes'] ?? [];
    if (!is_array($postedEtapes)) $postedEtapes = [];
    $selectedEtapes = array_values(array_unique(array_filter(array_map('intval', $postedEtapes), static fn ($value) => $value > 0)));
    if ($primaryEtapeId && !in_array((int) $primaryEtapeId, $selectedEtapes, true)) $selectedEtapes[] = (int) $primaryEtapeId;

    if ($lieuId && $primaryEtapeId) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM etape WHERE id = :etape_id AND lieu_id = :lieu_id');
        $stmt->execute(['etape_id' => $primaryEtapeId, 'lieu_id' => $lieuId]);
        if (!(int) $stmt->fetchColumn()) $errors[] = 'L’étape principale doit appartenir au lieu sélectionné.';
    }
    if ($selectedEtapes && $lieuId) {
        $placeholders = implode(',', array_fill(0, count($selectedEtapes), '?'));
        $stmt = $pdo->prepare("SELECT id FROM etape WHERE lieu_id = ? AND id IN ($placeholders)");
        $stmt->execute(array_merge([(int) $lieuId], $selectedEtapes));
        if (count($stmt->fetchAll(PDO::FETCH_COLUMN)) !== count($selectedEtapes)) {
            $errors[] = 'Toutes les étapes associées doivent appartenir au lieu sélectionné.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $params = [
                'lieu_id' => (int) $lieuId,
                'etape_id' => (int) $primaryEtapeId,
                'title' => $data['title'],
                'artist' => $data['artist'] !== '' ? $data['artist'] : null,
                'year_created' => $year,
                'description_debutant' => $data['description_debutant'] !== '' ? $data['description_debutant'] : null,
                'description_expert' => $data['description_expert'] !== '' ? $data['description_expert'] : null,
                'image_url' => $data['image_url'] !== '' ? $data['image_url'] : null,
            ];
            if ($isEdit) {
                $params['id'] = $id;
                $stmt = $pdo->prepare('UPDATE oeuvre SET lieu_id=:lieu_id, etape_id=:etape_id, title=:title, artist=:artist, year_created=:year_created, description_debutant=:description_debutant, description_expert=:description_expert, image_url=:image_url WHERE id=:id');
                $stmt->execute($params);
                $oeuvreId = $id;
            } else {
                $stmt = $pdo->prepare('INSERT INTO oeuvre (lieu_id, etape_id, title, artist, year_created, description_debutant, description_expert, image_url) VALUES (:lieu_id, :etape_id, :title, :artist, :year_created, :description_debutant, :description_expert, :image_url)');
                $stmt->execute($params);
                $oeuvreId = (int) $pdo->lastInsertId();
            }

            // Synchronisation de la relation plusieurs-à-plusieurs ajoutée en A4.
            $stmt = $pdo->prepare('DELETE FROM etape_oeuvre WHERE oeuvre_id = :id');
            $stmt->execute(['id' => $oeuvreId]);
            $insert = $pdo->prepare('INSERT INTO etape_oeuvre (etape_id, oeuvre_id) VALUES (:etape_id, :oeuvre_id)');
            foreach ($selectedEtapes as $etapeId) {
                $insert->execute(['etape_id' => $etapeId, 'oeuvre_id' => $oeuvreId]);
            }
            $pdo->commit();
            header('Location: oeuvres.php?success=' . ($isEdit ? 'updated' : 'created'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Une erreur est survenue pendant l’enregistrement. Vérifiez la base de données et réessayez.';
        }
    }
}

adminHeader($isEdit ? 'Modifier une œuvre' : 'Ajouter une œuvre', 'oeuvres');
?>
<section class="panel form-panel">
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="admin-form" id="oeuvre-form">
        <?= csrfField() ?>
        <label>Titre de l’œuvre <span class="required">*</span><input type="text" name="title" maxlength="200" required value="<?= h($data['title']) ?>"></label>
        <div class="form-grid-two">
            <label>Artiste<input type="text" name="artist" maxlength="150" value="<?= h($data['artist']) ?>" placeholder="Ex. Claude Monet"></label>
            <label>Année de création<input type="number" name="year_created" min="1" max="9999" step="1" value="<?= h($data['year_created']) ?>" placeholder="Ex. 1906"></label>
        </div>
        <label>Lieu <span class="required">*</span>
            <select name="lieu_id" id="lieu_id" required>
                <option value="">Sélectionner un lieu</option>
                <?php foreach ($lieux as $lieu): ?><option value="<?= (int) $lieu['id'] ?>" <?= (string) $data['lieu_id'] === (string) $lieu['id'] ? 'selected' : '' ?>><?= h($lieu['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Étape principale <span class="required">*</span>
            <select name="etape_id" id="etape_id" required>
                <option value="">Sélectionner une étape</option>
                <?php foreach ($etapes as $etape): ?><option value="<?= (int) $etape['id'] ?>" data-lieu-id="<?= (int) $etape['lieu_id'] ?>" <?= (string) $data['etape_id'] === (string) $etape['id'] ? 'selected' : '' ?>><?= h($etape['lieu_name'] . ' — ' . $etape['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <fieldset class="association-fieldset">
            <legend>Autres étapes associées</legend>
            <p class="help-text">Une œuvre peut être affichée dans plusieurs étapes du même lieu. L’étape principale sera automatiquement associée.</p>
            <div class="association-list" id="etapes-list">
                <?php foreach ($etapes as $etape): $etapeId = (int) $etape['id']; ?>
                    <label class="association-option" data-lieu-id="<?= (int) $etape['lieu_id'] ?>">
                        <input type="checkbox" name="etapes[]" value="<?= $etapeId ?>" <?= in_array($etapeId, $selectedEtapes, true) ? 'checked' : '' ?>>
                        <span><?= h($etape['name']) ?></span><small><?= h($etape['lieu_name']) ?> · étape #<?= $etapeId ?></small>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="form-grid-two">
            <label>Description débutant<textarea name="description_debutant" rows="6"><?= h($data['description_debutant']) ?></textarea></label>
            <label>Description expert<textarea name="description_expert" rows="6"><?= h($data['description_expert']) ?></textarea></label>
        </div>
        <label>Chemin de l’image<input type="text" name="image_url" maxlength="255" value="<?= h($data['image_url']) ?>" placeholder="assets/img/oeuvres/nom-image.webp"></label>
        <div class="form-actions">
            <button class="button-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer l’œuvre' ?></button>
            <a class="button-secondary link-button" href="oeuvres.php">Annuler</a>
        </div>
    </form>
</section>
<script>
(() => {
    const lieuSelect = document.getElementById('lieu_id');
    const primarySelect = document.getElementById('etape_id');
    const checkOptions = document.querySelectorAll('#etapes-list [data-lieu-id]');
    const updateEtapes = () => {
        const selectedLieu = lieuSelect.value;
        [...primarySelect.options].forEach((option) => {
            if (!option.value) return;
            option.hidden = option.dataset.lieuId !== selectedLieu;
            if (option.hidden && option.selected) primarySelect.value = '';
        });
        checkOptions.forEach((option) => {
            option.hidden = option.dataset.lieuId !== selectedLieu;
            if (option.hidden) option.querySelector('input').checked = false;
        });
    };
    lieuSelect.addEventListener('change', updateEtapes);
    updateEtapes();
})();
</script>
<?php adminFooter(); ?>
