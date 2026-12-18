<?php
/**
 * A6 · Statistiques : parcours les plus suivis, niveaux du quiz, étapes les plus vues,
 * contributions (répartition et taux de validation), saison la plus choisie, export CSV.
 * Données anonymes : seules les visites enregistrées par api/visites.php sont comptées.
 */
require_once __DIR__ . '/includes/admin_helpers.php';
require_once __DIR__ . '/includes/stats.php';

[$periode, $jours, $debut] = periodeDemandee();

$niveauxLibelles = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'expert' => 'Expert'];
$saisonsLibelles = ['printemps' => 'Printemps', 'ete' => 'Été', 'automne' => 'Automne', 'hiver' => 'Hiver'];

$erreur = '';
$s = [
    'visites' => 0, 'parcours' => [], 'niveaux' => [], 'etapes' => [], 'saisons' => [],
    'contributions' => 0, 'commentaires' => 0, 'creations' => 0, 'validees' => 0, 'refusees' => 0,
    'a_moderer' => 0,
];

try {
    $pdo = adminPdo();
    $lire = static function (string $sql, array $params, int $mode = PDO::FETCH_ASSOC) use ($pdo): array {
        $requete = $pdo->prepare($sql);
        $requete->execute($params);
        return $requete->fetchAll($mode);
    };
    $p = ['d' => $debut];

    $s['visites'] = (int) $lire('SELECT COUNT(*) FROM visite WHERE created_at >= :d', $p, PDO::FETCH_COLUMN)[0];
    $s['parcours'] = $lire(
        'SELECT p.name, COUNT(*) AS n FROM visite v JOIN parcours p ON p.id = v.parcours_id
         WHERE v.created_at >= :d GROUP BY p.id, p.name ORDER BY n DESC, p.name',
        $p
    );
    $s['niveaux'] = $lire('SELECT niveau, COUNT(*) FROM visite WHERE niveau IS NOT NULL AND created_at >= :d GROUP BY niveau', $p, PDO::FETCH_KEY_PAIR);
    $s['saisons'] = $lire('SELECT saison, COUNT(*) FROM visite WHERE saison IS NOT NULL AND created_at >= :d GROUP BY saison', $p, PDO::FETCH_KEY_PAIR);
    $s['etapes'] = $lire(
        'SELECT e.name, COUNT(*) AS n FROM visite_etape ve
         JOIN visite v ON v.id = ve.visite_id JOIN etape e ON e.id = ve.etape_id
         WHERE v.created_at >= :d GROUP BY e.id, e.name ORDER BY n DESC, e.name',
        $p
    );

    foreach ($lire('SELECT type, image_path, status FROM contribution WHERE created_at >= :d', $p) as $c) {
        $s['contributions']++;
        estCreation($c) ? $s['creations']++ : $s['commentaires']++;
        if ($c['status'] === 'approuvee') {
            $s['validees']++;
        } elseif ($c['status'] === 'refusee') {
            $s['refusees']++;
        }
    }
    $s['a_moderer'] = (int) $pdo->query("SELECT COUNT(*) FROM contribution WHERE status = 'en_attente'")->fetchColumn();
} catch (PDOException $e) {
    $erreur = 'Les statistiques ne sont pas disponibles : la base de données doit être mise à niveau (admin/installation.php).';
}

$niveauxTotal = array_sum($s['niveaux']);
$saisonsTotal = array_sum($s['saisons']);
$traitees = $s['validees'] + $s['refusees'];
$tauxValidation = $traitees > 0 ? pourcent($s['validees'], $traitees) : null;
arsort($s['saisons']);
$saisonTop = $s['saisons'] ? array_key_first($s['saisons']) : null;

// ---------- Export CSV (Excel français : séparateur « ; », UTF-8 avec BOM) ----------
if (($_GET['export'] ?? '') === 'csv' && $erreur === '') {
    // Une cellule qui commence par = + - @ serait lue comme une formule par Excel.
    $cellule = static fn($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    $lignes = [['Rubrique', 'Libellé', 'Valeur', 'Part (%)']];
    $lignes[] = ['Général', 'Période', PERIODES[$periode], ''];
    $lignes[] = ['Général', 'Visites', $s['visites'], ''];
    foreach ($s['parcours'] as $r) {
        $lignes[] = ['Parcours suivis', $r['name'], $r['n'], pourcent($r['n'], $s['visites'])];
    }
    foreach ($niveauxLibelles as $cle => $libelle) {
        $n = (int) ($s['niveaux'][$cle] ?? 0);
        $lignes[] = ['Niveaux du quiz', $libelle, $n, pourcent($n, $niveauxTotal)];
    }
    foreach ($s['etapes'] as $r) {
        $lignes[] = ['Étapes vues', $r['name'], $r['n'], pourcent($r['n'], $s['visites'])];
    }
    foreach ($saisonsLibelles as $cle => $libelle) {
        $n = (int) ($s['saisons'][$cle] ?? 0);
        $lignes[] = ['Saisons choisies', $libelle, $n, pourcent($n, $saisonsTotal)];
    }
    $lignes[] = ['Contributions', 'Total', $s['contributions'], ''];
    $lignes[] = ['Contributions', 'Commentaires', $s['commentaires'], pourcent($s['commentaires'], $s['contributions'])];
    $lignes[] = ['Contributions', 'Créations', $s['creations'], pourcent($s['creations'], $s['contributions'])];
    $lignes[] = ['Contributions', 'Validées', $s['validees'], ''];
    $lignes[] = ['Contributions', 'Refusées', $s['refusees'], ''];
    $lignes[] = ['Contributions', 'Taux de validation', $tauxValidation ?? '', ''];

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="statistiques-giverny-' . date('Y-m-d') . '.csv"');
    header('X-Content-Type-Options: nosniff');
    $sortie = fopen('php://output', 'w');
    fwrite($sortie, "\xEF\xBB\xBF");
    foreach ($lignes as $ligne) {
        fputcsv($sortie, array_map($cellule, $ligne), ';', '"', '\\');
    }
    fclose($sortie);
    exit;
}

$nom = (string) ($_SESSION['admin_username'] ?? 'admin');
$initiales = mb_strtoupper(mb_substr($nom, 0, 2));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Statistiques · Administration Giverny</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Homemade+Apple&family=Cormorant+Garamond:wght@500;600&family=Work+Sans:wght@400;500;600&family=Courier+Prime:wght@400;700&display=swap">
    <link rel="stylesheet" href="assets/dashboard.css">
</head>
<body class="tableau-de-bord">
<div class="admin-grille">
    <?php menuAdmin('statistiques', $s['a_moderer']); ?>

    <main class="contenu">
        <header class="entete">
            <div>
                <h1>Statistiques</h1>
                <form class="filtre-periode" method="get" action="statistiques.php">
                    <label for="periode">Période :</label>
                    <select id="periode" name="periode" onchange="this.form.submit()">
                        <?php foreach (PERIODES as $valeur => $libelle): ?>
                            <option value="<?= h($valeur) ?>"<?= $periode === (string) $valeur ? ' selected' : '' ?>><?= h($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span>· données anonymes</span>
                    <noscript><button type="submit">Afficher</button></noscript>
                </form>
            </div>
            <p class="compte"><?= h($nom) ?> · admin <span class="avatar" aria-hidden="true"><?= h($initiales) ?></span></p>
        </header>

        <?php if ($erreur !== ''): ?>
            <p class="alerte" role="alert"><?= h($erreur) ?></p>
        <?php endif; ?>

        <div class="rangee rangee-graphiques">
            <section class="carte" aria-labelledby="t-parcours">
                <h2 id="t-parcours">Parcours les plus suivis</h2>
                <?php if (!$s['parcours']): ?>
                    <p class="vide">Aucun parcours suivi sur cette période.</p>
                <?php else: ?>
                    <ul class="classement">
                        <?php foreach ($s['parcours'] as $r): $pc = pourcent($r['n'], $s['visites']); ?>
                            <li><span><?= h($r['name']) ?></span><progress max="100" value="<?= $pc ?>" aria-label="<?= h($r['name']) ?>"></progress><strong><?= $r['n'] ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="carte" aria-labelledby="t-niveaux">
                <h2 id="t-niveaux">Répartition des niveaux</h2>
                <?php if ($niveauxTotal === 0): ?>
                    <p class="vide">Aucune donnée.</p>
                <?php else: ?>
                    <ul class="jauges">
                        <?php foreach ($niveauxLibelles as $cle => $libelle): $pc = pourcent((int) ($s['niveaux'][$cle] ?? 0), $niveauxTotal); ?>
                            <li class="niveau-<?= $cle ?>">
                                <div><span><?= h($libelle) ?></span><strong><?= $pc ?> %</strong></div>
                                <progress max="100" value="<?= $pc ?>" aria-label="<?= h($libelle) ?>"><?= $pc ?> %</progress>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <div class="rangee rangee-listes">
            <section class="carte" aria-labelledby="t-etapes">
                <h2 id="t-etapes">Étapes les plus vues</h2>
                <?php if (!$s['etapes']): ?>
                    <p class="vide">Aucune étape vue sur cette période.</p>
                <?php else: ?>
                    <ul class="classement">
                        <?php foreach (array_slice($s['etapes'], 0, 8) as $r): $pc = pourcent($r['n'], $s['visites']); ?>
                            <li><span><?= h($r['name']) ?></span><progress max="100" value="<?= $pc ?>" aria-label="<?= h($r['name']) ?>"></progress><strong><?= $pc ?> %</strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <div class="colonne">
                <section class="carte" aria-labelledby="t-contrib">
                    <h2 id="t-contrib">Contributions</h2>
                    <dl class="chiffres">
                        <div><dt>Total</dt><dd><?= nombre($s['contributions']) ?></dd></div>
                        <div><dt>Commentaires</dt><dd><?= pourcent($s['commentaires'], $s['contributions']) ?> %</dd></div>
                        <div><dt>Créations</dt><dd><?= pourcent($s['creations'], $s['contributions']) ?> %</dd></div>
                        <div><dt>Taux de validation</dt><dd><?= $tauxValidation === null ? '—' : $tauxValidation . ' %' ?></dd></div>
                    </dl>
                </section>

                <section class="carte" aria-labelledby="t-saison">
                    <h2 id="t-saison">Saison la plus choisie</h2>
                    <p class="valeur"><?= $saisonTop ? h($saisonsLibelles[$saisonTop] ?? $saisonTop) : '—' ?></p>
                    <?php if ($saisonTop): ?>
                        <p class="detail"><?= pourcent((int) $s['saisons'][$saisonTop], $saisonsTotal) ?> % des visites</p>
                    <?php endif; ?>
                </section>
            </div>
        </div>

        <p class="export"><a class="bouton-export" href="statistiques.php?periode=<?= h($periode) ?>&amp;export=csv">Exporter en CSV <span aria-hidden="true">↓</span></a></p>
    </main>
</div>
</body>
</html>
