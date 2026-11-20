<?php
declare(strict_types=1);
require __DIR__ . '/questions.php';
require __DIR__ . '/config.php';

session_start();
$msg = '';

if (isset($_GET['deconnexion'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: resultats.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mdp'])) {
    if (MOT_DE_PASSE_RESULTATS === 'changez-moi') {
        $msg = 'Le mot de passe par défaut doit d\'abord être modifié dans config.php.';
    } elseif (hash_equals(MOT_DE_PASSE_RESULTATS, (string)$_POST['mdp'])) {
        session_regenerate_id(true);
        $_SESSION['bc_ok'] = true;
        header('Location: resultats.php');
        exit;
    } else {
        sleep(1);
        $msg = 'Mot de passe incorrect.';
    }
}

$connecte = !empty($_SESSION['bc_ok']) && MOT_DE_PASSE_RESULTATS !== 'changez-moi';

// Téléchargement du CSV brut
if ($connecte && isset($_GET['csv'])) {
    if (!is_file(FICHIER_CSV)) { http_response_code(404); exit('Aucune réponse pour le moment.'); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reponses-questionnaire-2027-' . date('Y-m-d') . '.csv"');
    readfile(FICHIER_CSV);
    exit;
}

$reponses = [];
if ($connecte && is_file(FICHIER_CSV)) {
    $fp = fopen(FICHIER_CSV, 'r');
    flock($fp, LOCK_SH);
    $entetes = fgetcsv($fp, 0, ';', '"', '');
    if ($entetes) {
        $entetes[0] = preg_replace('/^\xEF\xBB\xBF/', '', $entetes[0]);
        while (($r = fgetcsv($fp, 0, ';', '"', '')) !== false) {
            if (count($r) === count($entetes)) $reponses[] = array_combine($entetes, $r);
        }
    }
    flock($fp, LOCK_UN);
    fclose($fp);
}
$total = count($reponses);

// --- Calculs ---
$classement = [];
foreach (toutes_les_cles_types() as $k) {
    $notes = [];
    foreach ($reponses as $r) if (($r['note_' . $k] ?? '') !== '') $notes[] = (int)$r['note_' . $k];
    $n = count($notes);
    $dist = array_fill(1, 5, 0);
    foreach ($notes as $x) $dist[$x]++;
    $classement[$k] = [
        'lib' => libelle_type($k),
        'n' => $n,
        'moy' => $n ? array_sum($notes) / $n : 0,
        'fans' => $n ? ($dist[4] + $dist[5]) / $n * 100 : 0,
        'dist' => $dist,
    ];
}
uasort($classement, fn($a, $b) => [$b['moy'], $b['n']] <=> [$a['moy'], $a['n']]);

$stats = [];
foreach (CHOIX as $k => $q) {
    $c = array_fill_keys($q['options'], 0);
    $repondu = 0;
    foreach ($reponses as $r) {
        $v = $r[$k] ?? '';
        if ($v === '') continue;
        $repondu++;
        foreach (($q['type'] === 'multi' ? explode(SEP_MULTI, $v) : [$v]) as $x) if (isset($c[$x])) $c[$x]++;
    }
    $stats[$k] = ['q' => $q, 'c' => $c, 'repondu' => $repondu];
}

$textes = ['suggestion' => [], 'remarques' => []];
$benevoles = [];
foreach ($reponses as $r) {
    foreach ($textes as $k => $_) if (trim($r[$k] ?? '') !== '') $textes[$k][] = ltrim($r[$k], "'");
    $mail = trim($r['email'] ?? '');
    $tel  = ltrim(trim($r['telephone'] ?? ''), "'");
    if (($r['benevole'] ?? '') !== 'Non' && ($mail !== '' || $tel !== '' || trim($r['prenom'] ?? '') !== '')) {
        $benevoles[] = [
            'prenom' => ltrim(trim($r['prenom'] ?? ''), "'"),
            'email'  => $mail,
            'tel'    => $tel,
            'rep'    => $r['benevole'] ?: '—',
        ];
    }
}

function barre(float $pct, string $txt): string {
    $pct = max(0, min(100, $pct));
    return '<div class="barre"><span style="width:' . round($pct, 1) . '%"></span><em>' . h($txt) . '</em></div>';
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Résultats — <?= h(TITRE) ?></title>
<style>
:root{--fond:#f6f1ea;--carte:#fff;--encre:#2a2320;--doux:#6f625b;--accent:#b8452f;--ligne:#e6ddd3}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--fond);color:var(--encre);line-height:1.45}
header{background:var(--encre);color:#fff;padding:1.4rem 1rem}
header .in{max-width:62rem;margin:auto;display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between}
header h1{margin:0;font-size:1.35rem}
header a{color:#fff;text-decoration:none;border:1px solid rgba(255,255,255,.4);border-radius:8px;padding:.4rem .8rem;font-size:.9rem;margin-left:.4rem}
main{max-width:62rem;margin:1.2rem auto 3rem;padding:0 .8rem}
.card{background:var(--carte);border-radius:14px;padding:1.3rem;margin-bottom:1rem;box-shadow:0 1px 3px rgba(0,0,0,.06)}
h2{margin:0 0 .9rem;font-size:1.15rem}
.kpi{font-size:2.6rem;font-weight:800;color:var(--accent);line-height:1}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(18rem,1fr));gap:1rem}
table{width:100%;border-collapse:collapse;font-size:.95rem}
th,td{text-align:left;padding:.5rem .4rem;border-top:1px solid var(--ligne);vertical-align:middle}
th{font-size:.8rem;text-transform:uppercase;letter-spacing:.06em;color:var(--doux);border-top:0}
td.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.rang{color:var(--doux);width:2rem}
.barre{position:relative;background:#f1ebe4;border-radius:6px;height:1.5rem;min-width:7rem;overflow:hidden}
.barre span{position:absolute;inset:0 auto 0 0;background:var(--accent);opacity:.85;border-radius:6px}
.barre em{position:relative;font-style:normal;font-size:.8rem;font-weight:600;padding-left:.45rem;line-height:1.5rem;color:var(--encre);mix-blend-mode:multiply}
.dist{display:flex;height:.7rem;border-radius:4px;overflow:hidden;min-width:6rem;background:#eee}
.dist i{display:block;height:100%}
.d1{background:#d9d1c9}.d2{background:#e8c2b6}.d3{background:#e09a82}.d4{background:#c9644b}.d5{background:#9e3320}
.leg{display:flex;gap:.8rem;flex-wrap:wrap;font-size:.8rem;color:var(--doux);margin-top:.6rem}
.leg b{display:inline-block;width:.8rem;height:.8rem;border-radius:2px;vertical-align:-.1rem;margin-right:.25rem}
.opt{display:grid;grid-template-columns:minmax(7rem,40%) 1fr;gap:.5rem;align-items:center;margin:.35rem 0;font-size:.92rem}
ul.libre{margin:0;padding-left:1.1rem}
ul.libre li{margin:.35rem 0}
.vide{color:var(--doux);font-style:italic}
.login{max-width:22rem;margin:4rem auto}
.login input{width:100%;font:inherit;padding:.7rem;border:1.5px solid var(--ligne);border-radius:10px;margin:.6rem 0}
.login button{width:100%;padding:.75rem;border:0;border-radius:10px;background:var(--accent);color:#fff;font:inherit;font-weight:700;cursor:pointer}
.msg{color:#8a2a17;margin:.3rem 0 0}
.scroll{overflow-x:auto}
</style>
</head>
<body>
<?php if (!$connecte): ?>
  <main><div class="card login">
    <h2>Résultats du questionnaire</h2>
    <form method="post">
      <label for="mdp">Mot de passe</label>
      <input type="password" id="mdp" name="mdp" autofocus required>
      <button type="submit">Accéder</button>
      <?php if ($msg): ?><p class="msg"><?= h($msg) ?></p><?php endif; ?>
    </form>
  </div></main>
<?php else: ?>
<header><div class="in">
  <h1><?= h(ASSO) ?> — résultats « <?= h(TITRE) ?> »</h1>
  <div><a href="?csv=1">⬇ Télécharger le CSV</a><a href="?deconnexion=1">Déconnexion</a></div>
</div></header>
<main>
  <div class="grid">
    <section class="card"><h2>Réponses reçues</h2><div class="kpi"><?= $total ?></div>
      <p class="vide" style="margin:.6rem 0 0"><?= questionnaire_clos() ? 'Questionnaire clôturé le ' : 'Ouvert jusqu\'au ' ?><?= h(date_cloture_lisible()) ?></p></section>
    <?php $s = $stats['participation']; ?>
    <section class="card"><h2>Participation en 2026</h2>
      <?php foreach ($s['c'] as $opt => $n): $p = $s['repondu'] ? $n / $s['repondu'] * 100 : 0; ?>
        <div class="opt"><span><?= h($opt) ?></span><?= barre($p, $n . ' (' . round($p) . ' %)') ?></div>
      <?php endforeach; ?>
    </section>
  </div>

  <section class="card">
    <h2>Classement des types de soirées</h2>
    <?php if ($total === 0): ?><p class="vide">Aucune réponse pour le moment.</p><?php else: ?>
    <div class="scroll"><table>
      <tr><th></th><th>Type</th><th>Note moyenne /5</th><th>Notent 4 ou 5</th><th>Répartition des notes</th><th class="num">Avis</th></tr>
      <?php $i = 0; foreach ($classement as $c): $i++; ?>
      <tr>
        <td class="rang"><?= $i ?></td>
        <td><?= h($c['lib']) ?></td>
        <td><?= barre($c['moy'] / 5 * 100, $c['n'] ? number_format($c['moy'], 2, ',', ' ') : '—') ?></td>
        <td class="num"><?= $c['n'] ? round($c['fans']) . ' %' : '—' ?></td>
        <td><div class="dist"><?php for ($n = 1; $n <= 5; $n++): if ($c['dist'][$n]): ?><i class="d<?= $n ?>" style="width:<?= round($c['dist'][$n] / $c['n'] * 100, 1) ?>%" title="Note <?= $n ?> : <?= $c['dist'][$n] ?>"></i><?php endif; endfor; ?></div></td>
        <td class="num"><?= $c['n'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <div class="leg"><?php for ($n = 1; $n <= 5; $n++): ?><span><b class="d<?= $n ?>"></b>Note <?= $n ?></span><?php endfor; ?></div>
    <?php endif; ?>
  </section>

  <div class="grid">
    <?php foreach ($stats as $k => $s): if ($k === 'participation') continue; ?>
    <section class="card"><h2><?= h($s['q']['label']) ?></h2>
      <?php foreach ($s['c'] as $opt => $n): $p = $s['repondu'] ? $n / $s['repondu'] * 100 : 0; ?>
        <div class="opt"><span><?= h($opt) ?></span><?= barre($p, $n . ' (' . round($p) . ' %)') ?></div>
      <?php endforeach; ?>
      <?php if ($s['q']['type'] === 'multi'): ?><div class="leg">% des <?= $s['repondu'] ?> personnes ayant répondu à la question</div><?php endif; ?>
    </section>
    <?php endforeach; ?>
  </div>

  <div class="grid">
    <section class="card"><h2>Groupes et artistes suggérés (<?= count($textes['suggestion']) ?>)</h2>
      <?php if (!$textes['suggestion']): ?><p class="vide">Aucune suggestion.</p><?php else: ?>
      <ul class="libre"><?php foreach ($textes['suggestion'] as $t): ?><li><?= h($t) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card"><h2>Bénévoles avec contact (<?= count($benevoles) ?>)</h2>
      <?php if (!$benevoles): ?><p class="vide">Personne pour le moment.</p><?php else: ?>
      <div class="scroll"><table>
        <tr><th>Prénom</th><th>E-mail</th><th>Téléphone</th><th>Réponse</th></tr>
        <?php foreach ($benevoles as $b): ?>
        <tr>
          <td><?= $b['prenom'] !== '' ? h($b['prenom']) : '<span class="vide">—</span>' ?></td>
          <td><?= $b['email'] !== '' ? '<a href="mailto:' . h($b['email']) . '">' . h($b['email']) . '</a>' : '<span class="vide">—</span>' ?></td>
          <td style="white-space:nowrap"><?= $b['tel'] !== '' ? h($b['tel']) : '<span class="vide">—</span>' ?></td>
          <td><?= h($b['rep']) ?></td>
        </tr>
        <?php endforeach; ?>
      </table></div><?php endif; ?>
    </section>
  </div>

  <section class="card"><h2>Remarques et idées (<?= count($textes['remarques']) ?>)</h2>
    <?php if (!$textes['remarques']): ?><p class="vide">Aucune remarque.</p><?php else: ?>
    <ul class="libre"><?php foreach ($textes['remarques'] as $t): ?><li><?= nl2br(h($t)) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</main>
<?php endif; ?>
</body>
</html>
