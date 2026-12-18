<?php
require_once __DIR__ . '/includes/admin_helpers.php';
$pdo = adminPdo();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$isEdit = $id > 0;
$errors = [];
$data = ['name' => '', 'description' => '', 'location' => '', 'model_3d' => '', 'image_url' => ''];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM lieu WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Lieu introuvable.');
    }
    $data = array_merge($data, $existing);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Jeton CSRF invalide. Rechargez la page puis réessayez.');
    }

    foreach (array_keys($data) as $field) {
        $data[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    if ($data['name'] === '') $errors[] = 'Le nom du lieu est obligatoire.';
    if (iconv_strlen($data['name'], 'UTF-8') > 150) $errors[] = 'Le nom ne doit pas dépasser 150 caractères.';
    foreach (['location' => 255, 'model_3d' => 255, 'image_url' => 255] as $field => $max) {
        if (iconv_strlen($data[$field], 'UTF-8') > $max) $errors[] = 'Le champ ' . $field . ' ne doit pas dépasser ' . $max . ' caractères.';
    }

    if (!$errors) {
        $params = [
            'name' => $data['name'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'location' => $data['location'] !== '' ? $data['location'] : null,
            'model_3d' => $data['model_3d'] !== '' ? $data['model_3d'] : null,
            'image_url' => $data['image_url'] !== '' ? $data['image_url'] : null,
        ];
        if ($isEdit) {
            $params['id'] = $id;
            $stmt = $pdo->prepare('UPDATE lieu SET name=:name, description=:description, location=:location, model_3d=:model_3d, image_url=:image_url WHERE id=:id');
        } else {
            $stmt = $pdo->prepare('INSERT INTO lieu (name, description, location, model_3d, image_url) VALUES (:name, :description, :location, :model_3d, :image_url)');
        }
        $stmt->execute($params);
        header('Location: lieux.php?success=' . ($isEdit ? 'updated' : 'created'));
        exit;
    }
}

adminHeader($isEdit ? 'Modifier un lieu' : 'Ajouter un lieu', 'lieux');
?>
<section class="panel form-panel">
    <?php if ($errors): ?><div class="notice notice-error"><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="admin-form">
        <?= csrfField() ?>
        <label>Nom du lieu <span class="required">*</span><input type="text" name="name" maxlength="150" required value="<?= h($data['name']) ?>"></label>
        <label>Description<textarea name="description" rows="5"><?= h($data['description']) ?></textarea></label>
        <label>Localisation<input type="text" name="location" maxlength="255" value="<?= h($data['location']) ?>" placeholder="Ex. Giverny, France"></label>
        <label>Chemin du modèle 3D<input type="text" name="model_3d" maxlength="255" value="<?= h($data['model_3d']) ?>" placeholder="models/lieu.glb"></label>
        <label>Chemin de l’image<input type="text" name="image_url" maxlength="255" value="<?= h($data['image_url']) ?>" placeholder="assets/img/lieux/lieu.webp"></label>
        <div class="form-actions"><button class="button-primary" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le lieu' ?></button><a class="button-secondary link-button" href="lieux.php">Annuler</a></div>
    </form>
</section>
<?php adminFooter(); ?>
