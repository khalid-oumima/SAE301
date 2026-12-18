<?php
/**
 * A1 · Tableau de bord : indicateurs, graphique des visites, niveaux du quiz,
 * étapes et parcours les plus suivis, raccourci vers les contributions à modérer.
 * Les chiffres viennent des visites enregistrées de façon anonyme (api/visites.php)
 * et des contributions. Accessible une fois connecté (A0).
 */
require_once __DIR__ . '/includes/admin_helpers.php';

const PERIODES = [
    '7'   => '7 derniers jours',
    '30'  => '30 derniers jours',
    '90'  => '90 derniers jours',
    'tout' => 'Depuis le début',
];

$periode = $_GET['periode'] ?? '30';
if (!isset(PERIODES[$periode])) {
    $periode = '30';
}
$jours = $periode === 'tout' ? 0 : (int) $periode;
$debut = $jours > 0 ? date('Y-m-d 00:00:00', strtotime('-' . ($jours - 1) . ' days')) : '1970-01-01 00:00:00';
$debutPrecedent = $jours > 0 ? date('Y-m-d 00:00:00', strtotime('-' . (2 * $jours - 1) . ' days')) : null;

function nombre(int $n): string
{
    return number_format($n, 0, ',', "\u{00A0}");
}

function pourcent(float $part, float $total): int
{
    return $total > 0 ? (int) round($part * 100 / $total) : 0;
}

function ilYa(?string $date): string
{
    if (!$date) {
        return '';
    }
    $jours = (int) floor((time() - strtotime($date)) / 86400);
    return $jours <= 0 ? 'aujourd’hui' : 'il y a ' . $jours . ' j';
}

function estCreation(array $c): bool
{
    return in_array($c['type'] ?? '', ['photo', 'creation', 'image'], true) || !empty($c['image_path']);
}

$erreur = '';
$d = [
    'visites' => 0, 'variation' => null, 'termines' => 0,
    'contributions' => 0, 'commentaires' => 0, 'creations' => 0,
    'a_moderer' => 0, 'plus_ancienne' => null,
    'jours' => [], 'niveaux' => [], 'etapes' => [], 'parcours' => [], 'attente' => [],
];

try {
    $pdo = adminPdo();

    $compter = static function (string $sql, array $params) use ($pdo): int {
        $requete = $pdo->prepare($sql);
        $requete->execute($params);
        return (int) $requete->fetchColumn();
    };

    $d['visites'] = $compter('SELECT COUNT(*) FROM visite WHERE created_at >= :d', ['d' => $debut]);

    if ($debutPrecedent !== null) {
        $avant = $compter(
            'SELECT COUNT(*) FROM visite WHERE created_at >= :a AND created_at < :b',
            ['a' => $debutPrecedent, 'b' => $debut]
        );
        $d['variation'] = $avant > 0 ? (int) round(($d['visites'] - $avant) * 100 / $avant) : null;
    }

    // Parcours terminé = toutes les étapes du parcours choisi ont été vues.
    $d['termines'] = $compter(
        'SELECT COUNT(*) FROM visite v
         WHERE v.created_at >= :d AND v.parcours_id IS NOT NULL
           AND (SELECT COUNT(*) FROM parcours_etape pe WHERE pe.parcours_id = v.parcours_id) > 0
           AND (SELECT COUNT(*) FROM visite_etape ve WHERE ve.visite_id = v.id)
             >= (SELECT COUNT(*) FROM parcours_etape pe WHERE pe.parcours_id = v.parcours_id)',
        ['d' => $debut]
    );

    $requete = $pdo->prepare('SELECT type, image_path FROM contribution WHERE created_at >= :d');
    $requete->execute(['d' => $debut]);
    foreach ($requete->fetchAll(PDO::FETCH_ASSOC) as $contribution) {
        $d['contributions']++;
        estCreation($contribution) ? $d['creations']++ : $d['commentaires']++;
    }

    $requete = $pdo->query("SELECT COUNT(*), MIN(created_at) FROM contribution WHERE status = 'en_attente'");
    [$d['a_moderer'], $d['plus_ancienne']] = $requete->fetch(PDO::FETCH_NUM);
    $d['a_moderer'] = (int) $d['a_moderer'];

    $requete = $pdo->query(
        "SELECT c.pseudo, c.title, c.type, c.content, c.image_path, e.name AS etape
         FROM contribution c LEFT JOIN etape e ON e.id = c.etape_id
         WHERE c.status = 'en_attente' ORDER BY c.created_at ASC LIMIT 3"
    );
    $d['attente'] = $requete->fetchAll(PDO::FETCH_ASSOC);

    // Visites par jour (au plus 90 jours affichés)
    $nbJours = $jours > 0 ? $jours : 90;
    $debutGraphique = date('Y-m-d 00:00:00', strtotime('-' . ($nbJours - 1) . ' days'));
    $requete = $pdo->prepare('SELECT DATE(created_at) AS jour, COUNT(*) AS n FROM visite WHERE created_at >= :d GROUP BY jour');
    $requete->execute(['d' => $debutGraphique]);
    $parJour = $requete->fetchAll(PDO::FETCH_KEY_PAIR);
    for ($i = $nbJours - 1; $i >= 0; $i--) {
        $jour = date('Y-m-d', strtotime("-$i days"));
        $d['jours'][] = ['jour' => $jour, 'n' => (int) ($parJour[$jour] ?? 0), 'weekend' => (int) date('N', strtotime($jour)) >= 6];
    }

    $requete = $pdo->prepare('SELECT niveau, COUNT(*) FROM visite WHERE niveau IS NOT NULL AND created_at >= :d GROUP BY niveau');
    $requete->execute(['d' => $debut]);
    $d['niveaux'] = $requete->fetchAll(PDO::FETCH_KEY_PAIR);

    $requete = $pdo->prepare(
        'SELECT e.name, COUNT(*) AS n FROM visite_etape ve
         JOIN visite v ON v.id = ve.visite_id JOIN etape e ON e.id = ve.etape_id
         WHERE v.created_at >= :d GROUP BY e.id, e.name ORDER BY n DESC, e.name LIMIT 5'
    );
    $requete->execute(['d' => $debut]);
    $d['etapes'] = $requete->fetchAll(PDO::FETCH_ASSOC);

    $requete = $pdo->prepare(
        'SELECT p.name, COUNT(*) AS n FROM visite v JOIN parcours p ON p.id = v.parcours_id
         WHERE v.created_at >= :d GROUP BY p.id, p.name ORDER BY n DESC, p.name LIMIT 5'
    );
    $requete->execute(['d' => $debut]);
    $d['parcours'] = $requete->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $erreur = 'Les statistiques ne sont pas disponibles : la base de données doit être mise à niveau (admin/installation.php).';
}

$nom = (string) ($_SESSION['admin_username'] ?? 'admin');
$initiales = mb_strtoupper(mb_substr($nom, 0, 2));
$maxJour = max(1, ...array_column($d['jours'] ?: [['n' => 0]], 'n'));
$niveauxLibelles = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'expert' => 'Expert'];
$niveauxTotal = array_sum($d['niveaux']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Tableau de bord · Administration Giverny</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Homemade+Apple&family=Cormorant+Garamond:wght@500;600&family=Work+Sans:wght@400;500;600&family=Courier+Prime:wght@400;700&display=swap">
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="tableau-de-bord">
<div class="admin-grille">
    <aside class="menu">
        <p class="menu-logo">Giverny <span>Administration</span></p>
        <nav aria-label="Navigation administration">
            <ul>
                <li><a href="index.php" aria-current="page">Tableau de bord</a></li>
                <li><a href="moderation.php">Contributions<?php if ($d['a_moderer'] > 0): ?> <span class="pastille"><?= $d['a_moderer'] ?></span><?php endif; ?></a></li>
                <li><a href="lieux.php">Lieux et étapes</a></li>
                <li><a href="oeuvres.php">Œuvres</a></li>
                <li><a href="parcours.php">Parcours</a></li>
            </ul>
        </nav>
        <div class="menu-bas">
            <a href="../frontend/index.html">Voir le site <span aria-hidden="true">↗</span></a>
            <form method="post" action="logout.php">
                <?= csrfField() ?>
                <button type="submit">Déconnexion</button>
            </form>
        </div>
    </aside>

    <main class="contenu">
        <header class="entete">
            <div>
                <h1>Tableau de bord</h1>
                <form class="filtre-periode" method="get" action="index.php">
                    <label for="periode">Période :</label>
                    <select id="periode" name="periode" onchange="this.form.submit()">
                        <?php foreach (PERIODES as $valeur => $libelle): ?>
                            <option value="<?= h($valeur) ?>"<?= $periode === (string) $valeur ? ' selected' : '' ?>><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit">Afficher</button></noscript>
                </form>
            </div>
            <p class="compte"><?= h($nom) ?> · admin <span class="avatar" aria-hidden="true"><?= h($initiales) ?></span></p>
        </header>

        <?php if ($erreur !== ''): ?>
            <p class="alerte" role="alert"><?= h($erreur) ?></p>
        <?php endif; ?>

        <section class="indicateurs" aria-label="Indicateurs clés">
            <article class="carte">
                <h2>Visites</h2>
                <p class="valeur"><?= nombre($d['visites']) ?></p>
                <p class="detail"><?php if ($d['variation'] !== null): ?><?= $d['variation'] >= 0 ? '+' : '−' ?><?= abs($d['variation']) ?> % vs période précédente<?php else: ?>Visites enregistrées<?php endif; ?></p>
            </article>
            <article class="carte">
                <h2>Parcours terminés</h2>
                <p class="valeur"><?= pourcent($d['termines'], $d['visites']) ?> %</p>
                <p class="detail"><?= nombre($d['termines']) ?> sur <?= nombre($d['visites']) ?></p>
            </article>
            <article class="carte">
                <h2>Contributions</h2>
                <p class="valeur"><?= nombre($d['contributions']) ?></p>
                <p class="detail"><?= $d['commentaires'] ?> commentaire<?= $d['commentaires'] > 1 ? 's' : '' ?> · <?= $d['creations'] ?> création<?= $d['creations'] > 1 ? 's' : '' ?></p>
            </article>
            <a class="carte carte-sombre" href="moderation.php">
                <h2>À modérer</h2>
                <p class="valeur"><?= $d['a_moderer'] ?></p>
                <p class="detail"><?= $d['a_moderer'] > 0 ? 'la plus ancienne : ' . h(ilYa($d['plus_ancienne'])) : 'rien en attente' ?></p>
            </a>
        </section>

        <div class="rangee rangee-graphiques">
            <section class="carte" aria-labelledby="t-jours">
                <h2 id="t-jours">Visites par jour
                    <span class="legende"><i class="semaine"></i> semaine <i class="weekend"></i> week-end</span>
                </h2>
                <?php if (array_sum(array_column($d['jours'], 'n')) === 0): ?>
                    <p class="vide">Aucune visite enregistrée sur cette période.</p>
                <?php else: ?>
                    <div class="barres" role="img" aria-label="Visites par jour, <?= count($d['jours']) ?> derniers jours, maximum <?= $maxJour ?> par jour">
                        <?php foreach ($d['jours'] as $j): ?>
                            <span class="barre <?= $j['weekend'] ? 'weekend' : 'semaine' ?>"
                                  style="height: <?= max(2, (int) round($j['n'] * 100 / $maxJour)) ?>%"
                                  title="<?= h(date('d/m', strtotime($j['jour']))) ?> : <?= $j['n'] ?> visite<?= $j['n'] > 1 ? 's' : '' ?>"></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="carte" aria-labelledby="t-niveaux">
                <h2 id="t-niveaux">Niveaux du quiz</h2>
                <?php if ($niveauxTotal === 0): ?>
                    <p class="vide">Aucune donnée.</p>
                <?php else: ?>
                    <ul class="jauges">
                        <?php foreach ($niveauxLibelles as $cle => $libelle): $p = pourcent((int) ($d['niveaux'][$cle] ?? 0), $niveauxTotal); ?>
                            <li class="niveau-<?= $cle ?>">
                                <div><span><?= h($libelle) ?></span><strong><?= $p ?> %</strong></div>
                                <progress max="100" value="<?= $p ?>" aria-label="<?= h($libelle) ?>"><?= $p ?> %</progress>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <div class="rangee rangee-listes">
            <section class="carte" aria-labelledby="t-etapes">
                <h2 id="t-etapes">Étapes les plus vues</h2>
                <?php if (!$d['etapes']): ?>
                    <p class="vide">Aucune étape vue sur cette période.</p>
                <?php else: ?>
                    <ul class="classement">
                        <?php foreach ($d['etapes'] as $e): $p = pourcent((int) $e['n'], $d['visites']); ?>
                            <li><span><?= h($e['name']) ?></span><progress max="100" value="<?= $p ?>" aria-label="<?= h($e['name']) ?>"></progress><strong><?= $p ?> %</strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="carte" aria-labelledby="t-parcours">
                <h2 id="t-parcours">Parcours les plus suivis</h2>
                <?php if (!$d['parcours']): ?>
                    <p class="vide">Aucun parcours suivi sur cette période.</p>
                <?php else: ?>
                    <ul class="classement">
                        <?php foreach ($d['parcours'] as $p): $pc = pourcent((int) $p['n'], $d['visites']); ?>
                            <li><span><?= h($p['name']) ?></span><progress max="100" value="<?= $pc ?>" aria-label="<?= h($p['name']) ?>"></progress><strong><?= $pc ?> %</strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <section class="carte" aria-labelledby="t-attente">
            <h2 id="t-attente">Contributions à modérer <a class="tout-voir" href="moderation.php">Tout voir <span aria-hidden="true">→</span></a></h2>
            <?php if (!$d['attente']): ?>
                <p class="vide">Aucune contribution en attente.</p>
            <?php else: ?>
                <ul class="en-attente">
                    <?php foreach ($d['attente'] as $c): $creation = estCreation($c); ?>
                        <li>
                            <a href="moderation.php">
                                <strong><?= h($c['pseudo'] ?: 'Anonyme') ?><?= $c['etape'] ? ' · ' . h($c['etape']) : '' ?></strong>
                                <span><?= $creation ? 'Création' : 'Commentaire' ?> : <?= h($creation ? $c['title'] : '« ' . mb_strimwidth((string) $c['content'], 0, 70, '…') . ' »') ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
