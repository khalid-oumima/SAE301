<?php
require_once __DIR__ . '/includes/admin_helpers.php';
adminHeader('Tableau de bord', 'accueil');
?>
<section class="panel">
    <h3>Bienvenue, <?= h($_SESSION['admin_username'] ?? 'administrateur') ?>.</h3>
    <p class="muted">Choisissez une rubrique pour consulter les contenus enregistrés dans la base SAE 3.01.</p>
    <div class="admin-cards">
        <a href="lieux.php"><strong>Lieux</strong><span>Consulter les lieux</span></a>
        <a href="etapes.php"><strong>Étapes</strong><span>Consulter et filtrer les étapes</span></a>
        <a href="oeuvres.php"><strong>Œuvres</strong><span>Consulter les œuvres</span></a>
        <a href="parcours.php"><strong>Parcours</strong><span>Consulter les parcours</span></a>
        <a href="moderation.php"><strong>Modération</strong><span>Valider ou refuser les contributions</span></a>
    </div>
</section>
<?php adminFooter(); ?>
