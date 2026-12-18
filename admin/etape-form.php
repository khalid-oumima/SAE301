<?php
require_once __DIR__ . '/includes/admin_helpers.php';

$pdo = adminPdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$isEdit = $id > 0;
$errors = [];

$data = [
    'name' => '',
    'lieu_id' => '',
    'description_debutant' => '',
    'description_expert' => '',
    'ordre' => '1',
    'position_x' => '0',
    'position_y' => '0',
    'position_z' => '0',
];
$selectedOeuvres = [];
$selectedParcours = [];

$lieux = $pdo->query('SELECT id, name FROM lieu ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$oeuvres = $pdo->query('SELECT id, lieu_id, title FROM oeuvre ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);
$parcours = $pdo->query('SELECT id, name FROM parcours ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);

if (!$lieux) {
    http_response_code(400);
    exit('Créez d’abord un lieu avant d’ajouter une étape.');
}

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM etape WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        http_response_code(404);
        exit('Étape introuvable.');
    }

    $data = array_merge($data, $existing);
    // Compatibilité avec les anciennes données : description était le texte public unique.
    if (empty($data['description_debutant']) && !empty($existing['description'])) {
        $data['description_debutant'] = $existing['description'];
    }

    $stmt = $pdo->prepare('SELECT oeuvre_id FROM etape_oeuvre WHERE etape_id = :id');
    $stmt->execute(['id' => $id]);
    $selectedOeuvres = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $stmt = $pdo->prepare('SELECT parcours_id, ordre FROM parcours_etape WHERE etape_id = :id');
    $stmt->execute(['id' => $id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $association) {
        $selectedParcours[(int) $association['parcours_id']] = (int) $association['ordre'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page puis réessayez.');
    }

    foreach (['name', 'lieu_id', 'description_debutant', 'description_expert', 'ordre', 'position_x', 'position_y', 'position_z'] as $field) {
        $data[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    if ($data['name'] === '') {
        $errors[] = 'Le titre de l’étape est obligatoire.';
    } elseif (function_exists('mb_strlen') ? mb_strlen($data['name'], 'UTF-8') > 150 : strlen($data['name']) > 600) {
        $errors[] = 'Le titre ne doit pas dépasser 150 caractères.';
    }

    $lieuId = filter_var($data['lieu_id'], FILTER_VALIDATE_INT);
    if (!$lieuId || $lieuId < 1) {
        $errors[] = 'Veuillez sélectionner un lieu valide.';
    }

    $ordre = filter_var($data['ordre'], FILTER_VALIDATE_INT);
    if ($ordre === false || $ordre < 1) {
        $errors[] = 'L’ordre dans le lieu doit être un entier supérieur ou égal à 1.';
    }

    $coordinates = [];
    foreach (['position_x', 'position_y', 'position_z'] as $coordinate) {
        if ($data[$coordinate] === '' || !is_numeric($data[$coordinate]) || !is_finite((float) $data[$coordinate])) {
            $errors[] = 'Les coordonnées X, Y et Z doivent être des nombres valides.';
            break;
        }
        $coordinates[$coordinate] = (float) $data[$coordinate];
    }

    if ($lieuId) {
        $check = $pdo->prepare('SELECT COUNT(*) FROM lieu WHERE id = :id');
        $check->execute(['id' => $lieuId]);
        if (!(int) $check->fetchColumn()) {
            $errors[] = 'Le lieu sélectionné n’existe pas.';
        }
    }

    $postedOeuvres = $_POST['oeuvres'] ?? [];
    if (!is_array($postedOeuvres)) {
        $postedOeuvres = [];
    }
    $selectedOeuvres = array_values(array_unique(array_filter(array_map('intval', $postedOeuvres), static fn ($value) => $value > 0)));

    $postedParcoursIds = $_POST['parcours_ids'] ?? [];
    if (!is_array($postedParcoursIds)) {
        $postedParcoursIds = [];
    }
    $postedParcoursIds = array_values(array_unique(array_filter(array_map('intval', $postedParcoursIds), static fn ($value) => $value > 0)));
    $postedParcoursOrdres = $_POST['parcours_ordre'] ?? [];
    if (!is_array($postedParcoursOrdres)) {
        $postedParcoursOrdres = [];
    }
    $selectedParcours = [];

    foreach ($postedParcoursIds as $parcoursId) {
        $position = filter_var($postedParcoursOrdres[$parcoursId] ?? null, FILTER_VALIDATE_INT);
        if ($position === false || $position < 1) {
            $errors[] = 'Chaque parcours sélectionné doit avoir une position entière supérieure ou égale à 1.';
            continue;
        }
        $selectedParcours[$parcoursId] = $position;
    }

    if ($selectedOeuvres && $lieuId) {
        $placeholders = implode(',', array_fill(0, count($selectedOeuvres), '?'));
        $stmt = $pdo->prepare("SELECT id FROM oeuvre WHERE lieu_id = ? AND id IN ($placeholders)");
        $stmt->execute(array_merge([$lieuId], $selectedOeuvres));
        $validOeuvres = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (count($validOeuvres) !== count($selectedOeuvres)) {
            $errors[] = 'Toutes les œuvres sélectionnées doivent appartenir au lieu de cette étape.';
        }
    }

    if ($selectedParcours) {
        $ids = array_keys($selectedParcours);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id FROM parcours WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        if (count($stmt->fetchAll(PDO::FETCH_COLUMN)) !== count($ids)) {
            $errors[] = 'Un des parcours sélectionnés n’existe pas.';
        }
    }

    // Les anciennes clés étrangères de oeuvre et question imposent de conserver le lieu d'une étape liée.
    if ($isEdit && $lieuId && (int) $lieuId !== (int) ($existing['lieu_id'] ?? 0)) {
        $dependencies = $pdo->prepare(
            'SELECT '
            . '(SELECT COUNT(*) FROM oeuvre WHERE etape_id = :oeuvre_etape) + '
            . '(SELECT COUNT(*) FROM question WHERE etape_id = :question_etape) + '
            . '(SELECT COUNT(*) FROM etape_oeuvre WHERE etape_id = :association_etape)'
        );
        $dependencies->execute([
            'oeuvre_etape' => $id,
            'question_etape' => $id,
            'association_etape' => $id,
        ]);
        if ((int) $dependencies->fetchColumn() > 0) {
            $errors[] = 'Impossible de changer le lieu : cette étape possède déjà des œuvres ou des questions liées.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $params = [
                'lieu_id' => $lieuId,
                'name' => $data['name'],
                // On conserve description comme copie du texte débutant pour ne pas casser l'API existante.
                'description' => $data['description_debutant'] !== '' ? $data['description_debutant'] : null,
                'description_debutant' => $data['description_debutant'] !== '' ? $data['description_debutant'] : null,
                'description_expert' => $data['description_expert'] !== '' ? $data['description_expert'] : null,
                'ordre' => $ordre,
                'position_x' => $coordinates['position_x'],
                'position_y' => $coordinates['position_y'],
                'position_z' => $coordinates['position_z'],
            ];

            if ($isEdit) {
                $params['id'] = $id;
                $stmt = $pdo->prepare(
                    'UPDATE etape SET lieu_id=:lieu_id, name=:name, description=:description, '
                    . 'description_debutant=:description_debutant, description_expert=:description_expert, '
                    . 'ordre=:ordre, position_x=:position_x, position_y=:position_y, position_z=:position_z '
                    . 'WHERE id=:id'
                );
                $stmt->execute($params);
                $etapeId = $id;
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO etape (lieu_id, name, description, description_debutant, description_expert, ordre, position_x, position_y, position_z) '
                    . 'VALUES (:lieu_id, :name, :description, :description_debutant, :description_expert, :ordre, :position_x, :position_y, :position_z)'
                );
                $stmt->execute($params);
                $etapeId = (int) $pdo->lastInsertId();
            }

            // Synchroniser les œuvres associées à cette étape (relation plusieurs-à-plusieurs).
            $stmt = $pdo->prepare('DELETE FROM etape_oeuvre WHERE etape_id = :id');
            $stmt->execute(['id' => $etapeId]);
            if ($selectedOeuvres) {
                $insertOeuvre = $pdo->prepare('INSERT INTO etape_oeuvre (etape_id, oeuvre_id) VALUES (:etape_id, :oeuvre_id)');
                foreach ($selectedOeuvres as $oeuvreId) {
                    $insertOeuvre->execute(['etape_id' => $etapeId, 'oeuvre_id' => $oeuvreId]);
                }
            }

            // Synchroniser les parcours et la position de l'étape dans chacun d'eux.
            $stmt = $pdo->prepare('DELETE FROM parcours_etape WHERE etape_id = :id');
            $stmt->execute(['id' => $etapeId]);
            if ($selectedParcours) {
                $insertParcours = $pdo->prepare('INSERT INTO parcours_etape (parcours_id, etape_id, ordre) VALUES (:parcours_id, :etape_id, :ordre)');
                foreach ($selectedParcours as $parcoursId => $position) {
                    $insertParcours->execute([
                        'parcours_id' => $parcoursId,
                        'etape_id' => $etapeId,
                        'ordre' => $position,
                    ]);
                }
            }

            $pdo->commit();
            header('Location: etapes.php?success=' . ($isEdit ? 'updated' : 'created'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erreur enregistrement étape admin : ' . $e->getMessage());
            $errors[] = 'Une erreur est survenue pendant l’enregistrement. Vérifiez la base de données et réessayez.';
        }
    }
}

adminHeader($isEdit ? 'Modifier une étape' : 'Ajouter une étape', 'etapes');
?>
<section class="panel form-panel">
    <?php if ($errors): ?>
        <div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="admin-form">
        <?= csrfField() ?>

        <label>Titre de l’étape <span class="required">*</span>
            <input type="text" name="name" maxlength="150" required value="<?= h($data['name']) ?>">
        </label>

        <label>Lieu <span class="required">*</span>
            <select name="lieu_id" id="lieu_id" required>
                <option value="">Sélectionner un lieu</option>
                <?php foreach ($lieux as $lieu): ?>
                    <option value="<?= (int) $lieu['id'] ?>" <?= (string) $data['lieu_id'] === (string) $lieu['id'] ? 'selected' : '' ?>><?= h($lieu['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="form-grid-two">
            <label>Texte débutant
                <textarea name="description_debutant" rows="6" placeholder="Texte simple destiné au grand public…"><?= h($data['description_debutant']) ?></textarea>
            </label>
            <label>Texte expert
                <textarea name="description_expert" rows="6" placeholder="Texte approfondi destiné aux visiteurs experts…"><?= h($data['description_expert']) ?></textarea>
            </label>
        </div>

        <label>Ordre dans le lieu <span class="required">*</span>
            <input type="number" name="ordre" min="1" step="1" required value="<?= h($data['ordre']) ?>">
        </label>

        <fieldset class="coordinate-fields">
            <legend>Position dans la scène 3D (en attendant l’aperçu à la souris)</legend>
            <label>X <input type="number" name="position_x" step="any" required value="<?= h($data['position_x']) ?>"></label>
            <label>Y <input type="number" name="position_y" step="any" required value="<?= h($data['position_y']) ?>"></label>
            <label>Z <input type="number" name="position_z" step="any" required value="<?= h($data['position_z']) ?>"></label>
        </fieldset>

        <fieldset class="association-fieldset">
            <legend>Œuvres liées à cette étape</legend>
            <p class="help-text">Sélectionnez une ou plusieurs œuvres du même lieu. Une œuvre peut être associée à plusieurs étapes.</p>
            <div class="association-list" id="oeuvres-list">
                <?php foreach ($oeuvres as $oeuvre): ?>
                    <label class="association-option" data-lieu-id="<?= (int) $oeuvre['lieu_id'] ?>">
                        <input type="checkbox" name="oeuvres[]" value="<?= (int) $oeuvre['id'] ?>" <?= in_array((int) $oeuvre['id'], $selectedOeuvres, true) ? 'checked' : '' ?>>
                        <span><?= h($oeuvre['title']) ?></span>
                        <small>Œuvre #<?= (int) $oeuvre['id'] ?></small>
                    </label>
                <?php endforeach; ?>
                <?php if (!$oeuvres): ?><p class="muted">Aucune œuvre n’est encore enregistrée.</p><?php endif; ?>
            </div>
        </fieldset>

        <fieldset class="association-fieldset">
            <legend>Ajouter cette étape à des parcours</legend>
            <p class="help-text">Cochez les parcours concernés et indiquez la position de cette étape dans chacun d’eux.</p>
            <?php if ($parcours): ?>
                <div class="journey-list">
                    <?php foreach ($parcours as $p): $parcoursId = (int) $p['id']; ?>
                        <div class="journey-option">
                            <label>
                                <input type="checkbox" name="parcours_ids[]" value="<?= $parcoursId ?>" <?= array_key_exists($parcoursId, $selectedParcours) ? 'checked' : '' ?>>
                                <span><?= h($p['name']) ?></span>
                            </label>
                            <label class="journey-order">Position
                                <input type="number" name="parcours_ordre[<?= $parcoursId ?>]" min="1" step="1" value="<?= h($selectedParcours[$parcoursId] ?? 1) ?>">
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted">Aucun parcours n’est encore enregistré. Vous pourrez associer cette étape plus tard.</p>
            <?php endif; ?>
        </fieldset>

        <div class="form-actions">
            <button class="button-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer l’étape' ?></button>
            <a class="button-secondary link-button" href="etapes.php">Annuler</a>
        </div>
    </form>
</section>

<script>
(() => {
    const lieuSelect = document.getElementById('lieu_id');
    const options = document.querySelectorAll('#oeuvres-list [data-lieu-id]');
    const updateOeuvres = () => {
        const selectedLieu = lieuSelect.value;
        options.forEach((option) => {
            const matches = selectedLieu !== '' && option.dataset.lieuId === selectedLieu;
            option.hidden = !matches;
            if (!matches) {
                const checkbox = option.querySelector('input[type="checkbox"]');
                if (checkbox) checkbox.checked = false;
            }
        });
    };
    lieuSelect.addEventListener('change', updateOeuvres);
    updateOeuvres();
})();
</script>
<?php adminFooter(); ?>
