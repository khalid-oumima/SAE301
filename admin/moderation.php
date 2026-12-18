<?php
/**
 * A2 — Modération des contributions.
 * Accessible uniquement une fois connecté (A0). Les boutons appellent
 * POST api/admin/moderation.php avec le jeton CSRF de la session.
 */
require_once __DIR__ . '/includes/admin_helpers.php';

$motifs = require __DIR__ . '/includes/moderation_motifs.php';

const LIBELLES_STATUT = ['en_attente' => 'En attente', 'approuvee' => 'Validée', 'refusee' => 'Refusée'];

/** Une « création » est une image (photo, dessin) ; le reste est un texte. */
function typeAffiche(array $c): string
{
    return in_array($c['type'], ['photo', 'creation', 'image'], true) || !empty($c['image_path'])
        ? 'creation'
        : 'commentaire';
}

/** Adresse de l'image vue depuis admin/ (les images sont dans frontend/). */
function urlImage(?string $chemin): string
{
    if ($chemin === null || $chemin === '') {
        return '';
    }

    return preg_match('#^(https?:)?//#', $chemin) ? $chemin : '../frontend/' . ltrim($chemin, '/');
}

/** « IMAGE PNG · 1,4 Mo » : format et poids du fichier quand il est sur le serveur. */
function infosImage(?string $chemin): string
{
    if ($chemin === null || $chemin === '' || preg_match('#^(https?:)?//#', $chemin)) {
        return 'Image';
    }

    $fichier = __DIR__ . '/../frontend/' . ltrim($chemin, '/');
    $format = strtoupper(pathinfo($chemin, PATHINFO_EXTENSION));

    if (!is_file($fichier)) {
        return 'Image ' . $format;
    }

    $octets = filesize($fichier);
    $poids = $octets >= 1048576
        ? number_format($octets / 1048576, 1, ',', '') . ' Mo'
        : round($octets / 1024) . ' Ko';

    return trim('Image ' . $format . ' · ' . $poids);
}

function jourFr(?string $date): string
{
    $t = $date ? strtotime($date) : false;

    return $t ? date('d/m', $t) : '';
}

function dateHeureFr(?string $date): string
{
    $t = $date ? strtotime($date) : false;

    return $t ? date('d/m', $t) . ' à ' . date('G \h i', $t) : '';
}

$contributions = adminPdo()->query(
    'SELECT c.id, c.pseudo, c.title, c.content, c.type, c.status, c.refusal_reason, c.image_path,
            c.author_certified, c.created_at, e.name AS etape_nom
     FROM contribution c
     LEFT JOIN etape e ON e.id = c.etape_id
     ORDER BY c.created_at DESC, c.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);

$compteurs = ['en_attente' => 0, 'approuvee' => 0, 'refusee' => 0];

foreach ($contributions as &$c) {
    // Tout statut inconnu est traité comme « en attente » : rien n'est publié par erreur
    if (!isset($compteurs[$c['status']])) {
        $c['status'] = 'en_attente';
    }

    $compteurs[$c['status']]++;
}
unset($c);

$nom = (string) ($_SESSION['admin_username'] ?? 'administrateur');
$initiales = mb_strtoupper(mb_substr($nom, 0, 2));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modération des contributions · Administration Giverny</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Homemade+Apple&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Work+Sans:wght@400;500;600&family=Courier+Prime:wght@400;700&display=swap">
    <link rel="stylesheet" href="assets/moderation.css">
</head>
<body class="page-moderation">
<a class="lien-evitement" href="#contenu">Aller au contenu</a>

<div class="admin-mise-en-page">

    <aside class="menu-lateral">
        <a class="menu-logo" href="index.php">
            <span class="menu-logo-nom">Giverny</span>
            <span class="menu-logo-sous">Administration</span>
        </a>

        <nav class="menu-nav" aria-label="Navigation administration">
            <a href="index.php">Tableau de bord</a>
            <a href="moderation.php" aria-current="page">
                Contributions
                <span class="menu-pastille" data-compteur-menu <?= $compteurs['en_attente'] ? '' : 'hidden' ?>><?= $compteurs['en_attente'] ?></span>
            </a>
            <a href="lieux.php">Lieux et étapes</a>
            <a href="oeuvres.php">Œuvres</a>
            <a href="parcours.php">Parcours</a>
        </nav>

        <div class="menu-pied">
            <a href="../frontend/index.html">Voir le site <span aria-hidden="true">↗</span></a>
            <form method="post" action="logout.php">
                <?= csrfField() ?>
                <button type="submit">Déconnexion</button>
            </form>
        </div>
    </aside>

    <main class="contenu" id="contenu">

        <header class="contenu-entete">
            <div>
                <h1>Modération des contributions</h1>
                <p class="resume">
                    <span data-compteur="en_attente"><?= $compteurs['en_attente'] ?></span> en attente ·
                    <span data-compteur="approuvee"><?= $compteurs['approuvee'] ?></span> validées ·
                    <span data-compteur="refusee"><?= $compteurs['refusee'] ?></span> refusées
                </p>
            </div>
            <p class="utilisateur"><?= h($nom) ?> · admin <span class="avatar" aria-hidden="true"><?= h($initiales) ?></span></p>
        </header>

        <section id="moderation"
                 data-csrf="<?= h(csrfToken()) ?>"
                 data-api="../backend/api/admin/moderation.php">

            <div class="filtres">
                <div class="filtres-statut" role="group" aria-label="Filtrer par statut">
                    <button type="button" class="pastille" data-filtre-statut="en_attente" aria-pressed="true">
                        En attente (<span data-compteur="en_attente"><?= $compteurs['en_attente'] ?></span>)
                    </button>
                    <button type="button" class="pastille" data-filtre-statut="approuvee" aria-pressed="false">Validées</button>
                    <button type="button" class="pastille" data-filtre-statut="refusee" aria-pressed="false">Refusées</button>
                </div>

                <label class="pastille pastille-select">
                    <span class="sr-only">Filtrer par type</span>
                    <select id="filtre-type">
                        <option value="tous">Tous les types</option>
                        <option value="commentaire">Commentaires</option>
                        <option value="creation">Créations</option>
                    </select>
                </label>
            </div>

            <p id="moderation-message" class="message" role="status" aria-live="polite" hidden></p>
            <noscript><p class="message est-erreur">JavaScript est nécessaire pour valider ou refuser sans recharger la page.</p></noscript>

            <div class="espace">

                <!-- Liste -->
                <div class="liste">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">Type</th>
                                <th scope="col">Contribution</th>
                                <th scope="col">Étape</th>
                                <th scope="col">Date</th>
                            </tr>
                        </thead>
                        <tbody id="moderation-liste">
                        <?php foreach ($contributions as $c):
                            $type = typeAffiche($c);
                            $auteur = $c['pseudo'] !== null && $c['pseudo'] !== '' ? $c['pseudo'] : 'Visiteur';
                            $extrait = $type === 'creation'
                                ? $c['title'] . ' (image)'
                                : '« ' . mb_strimwidth((string) $c['content'], 0, 44, '…') . ' »';
                            ?>
                            <tr data-id="<?= (int) $c['id'] ?>" data-status="<?= h($c['status']) ?>"
                                data-type="<?= h($type) ?>" data-auteur="<?= h($auteur) ?>">
                                <td data-label="Type">
                                    <span class="badge <?= $type === 'creation' ? 'badge-creation' : 'badge-commentaire' ?>">
                                        <?= $type === 'creation' ? 'Création' : 'Commentaire' ?>
                                    </span>
                                </td>
                                <td data-label="Contribution">
                                    <button type="button" class="ligne-ouvrir">
                                        <strong><?= h($auteur) ?></strong>
                                        <span class="extrait"><?= h($extrait) ?></span>
                                    </button>
                                </td>
                                <td data-label="Étape"><?= h($c['etape_nom'] ?? '—') ?></td>
                                <td data-label="Date"><?= h(jourFr($c['created_at'])) ?></td>

                                <!-- Mobile (M5) : les boutons sont directement sur la carte -->
                                <td class="ligne-actions">
                                    <button type="button" class="bouton bouton-plein" data-action="valider"
                                            aria-label="Publier la contribution de <?= h($auteur) ?>">Publier</button>
                                    <button type="button" class="bouton bouton-contour" data-action="refuser"
                                            aria-label="Refuser la contribution de <?= h($auteur) ?>">Refuser</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p id="moderation-vide" class="liste-vide" hidden>Aucune contribution dans cette catégorie.</p>
                </div>

                <!-- Détail de la contribution sélectionnée -->
                <div class="detail-zone" id="detail-zone">
                    <?php foreach ($contributions as $c):
                        $type = typeAffiche($c);
                        $image = urlImage($c['image_path']);
                        $auteur = $c['pseudo'] !== null && $c['pseudo'] !== '' ? $c['pseudo'] : 'Visiteur';
                        $meta = $type === 'creation'
                            ? 'Création · ' . infosImage($c['image_path'])
                            : 'Commentaire · ' . mb_strlen((string) $c['content']) . ' caractères';
                        ?>
                        <article class="detail" data-id="<?= (int) $c['id'] ?>" data-status="<?= h($c['status']) ?>" hidden>
                            <p class="detail-meta"><?= h($meta) ?></p>
                            <h2><?= h($auteur) ?>, « <?= h($c['title']) ?> »</h2>
                            <p class="detail-etape">
                                Étape « <?= h($c['etape_nom'] ?? 'inconnue') ?> » · envoyée le <?= h(dateHeureFr($c['created_at'])) ?>
                            </p>

                            <?php if ($type === 'creation'): ?>
                                <?php if ($image !== ''): ?>
                                    <img class="detail-image" src="<?= h($image) ?>" loading="lazy"
                                         alt="Création de <?= h($auteur) ?> : <?= h($c['title']) ?>">
                                <?php else: ?>
                                    <p class="detail-image detail-image-vide">Aucune image enregistrée</p>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (trim((string) $c['content']) !== ''): ?>
                                <blockquote class="detail-texte">« <?= nl2br(h($c['content'])) ?> »</blockquote>
                            <?php endif; ?>

                            <p class="detail-certif <?= (int) $c['author_certified'] ? 'est-certifie' : '' ?>">
                                <?= (int) $c['author_certified']
                                    ? '<span aria-hidden="true">✓</span> Auteur certifié · diffusion autorisée'
                                    : 'Auteur non certifié' ?>
                            </p>

                            <div class="detail-motif">
                                <label for="motif-<?= (int) $c['id'] ?>">Motif en cas de refus</label>
                                <select id="motif-<?= (int) $c['id'] ?>" data-motif>
                                    <option value="">Choisir un motif</option>
                                    <?php foreach ($motifs as $cle => $libelle): ?>
                                        <option value="<?= h($cle) ?>" <?= $c['refusal_reason'] === $cle ? 'selected' : '' ?>><?= h($libelle) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="detail-actions">
                                <button type="button" class="bouton bouton-plein" data-action="valider">
                                    Valider <span aria-hidden="true">✓</span>
                                </button>
                                <button type="button" class="bouton bouton-contour" data-action="refuser">Refuser</button>
                                <button type="button" class="bouton-lien" data-action="supprimer">Supprimer</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    <p class="detail-vide" id="detail-vide" hidden>Sélectionnez une contribution pour la lire en grand.</p>
                </div>
            </div>
        </section>
    </main>
</div>

<script src="assets/moderation.js" defer></script>
</body>
</html>
