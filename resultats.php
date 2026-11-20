<?php
declare(strict_types=1);
require __DIR__ . '/questions.php';
require __DIR__ . '/config.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/donnees.php';

header('Cache-Control: private, no-cache');
$msg = '';

if (isset($_GET['deconnexion'])) {
    deconnecter();
    header('Location: resultats.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mdp'])) {
    if (MOT_DE_PASSE_RESULTATS === 'changez-moi') {
        $msg = 'Le mot de passe doit d\'abord être défini dans config.local.php.';
    } elseif (hash_equals(MOT_DE_PASSE_RESULTATS, (string)$_POST['mdp'])) {
        connecter();
        header('Location: resultats.php');
        exit;
    } else {
        sleep(1);
        $msg = 'Mot de passe incorrect.';
    }
}

$connecte = est_connecte();

// Petit point d'accès JSON pour le suivi en direct (nombre de réponses).
if (isset($_GET['etat'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!$connecte) { http_response_code(401); echo '{"erreur":"non connecté"}'; exit; }
    clearstatcache(true, FICHIER_CSV);
    echo json_encode(['total' => count(lire_reponses()), 'modif' => is_file(FICHIER_CSV) ? filemtime(FICHIER_CSV) : 0, 'version' => VERSION]);
    exit;
}

$S = $connecte ? synthese() : null;
$modif = is_file(FICHIER_CSV) ? filemtime(FICHIER_CSV) : 0;

function barre(float $pct, string $txt): string {
    $pct = max(0, min(100, $pct));
    return '<div class="barre"><div class="piste"><span style="width:' . round($pct, 1) . '%"></span></div><em>' . h($txt) . '</em></div>';
}

function bloc_choix(string $titre, array $s): string {
    $o = '<section class="card"><h2>' . h($titre) . '</h2>';
    foreach ($s['c'] as $opt => $n) {
        $p = $s['repondu'] ? $n / $s['repondu'] * 100 : 0;
        $o .= '<div class="opt"><span>' . h($opt) . '</span>' . barre($p, $n . ' (' . round($p) . ' %)') . '</div>';
    }
    if ($s['q']['type'] === 'multi') $o .= '<div class="leg">Plusieurs réponses possibles · % des ' . $s['repondu'] . ' personnes ayant répondu</div>';
    return $o . '</section>';
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>Résultats — <?= h(TITRE) ?></title>
<link rel="manifest" href="manifest.webmanifest">
<meta name="theme-color" content="#2a2320">
<link rel="icon" href="icones/icone-192.png" sizes="192x192">
<link rel="apple-touch-icon" href="icones/apple-touch-icon.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Résultats B&amp;C">
<style>
:root{--fond:#f6f1ea;--carte:#fff;--encre:#2a2320;--doux:#6f625b;--accent:#b8452f;--or:#e9b949;--ligne:#e6ddd3}
*{box-sizing:border-box}
html{font-size:16px}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--fond);color:var(--encre);line-height:1.45}
header{background:var(--encre);color:#fff;padding:calc(.9rem + env(safe-area-inset-top)) max(1.2rem, env(safe-area-inset-right)) .9rem max(1.2rem, env(safe-area-inset-left));position:sticky;top:0;z-index:5}
header .in{max-width:min(1700px,100%);margin:auto;display:flex;flex-wrap:wrap;gap:.6rem 1.2rem;align-items:center;justify-content:space-between}
header .asso{font-size:.72rem;letter-spacing:.16em;text-transform:uppercase;color:var(--or);font-weight:700}
header h1{margin:.1rem 0 0;font-size:1.25rem;line-height:1.2}
.outils{display:flex;flex-wrap:wrap;gap:.45rem;align-items:center}
.btn{color:#fff;text-decoration:none;border:1px solid rgba(255,255,255,.35);background:transparent;border-radius:9px;padding:.45rem .85rem;font:inherit;font-size:.9rem;cursor:pointer;white-space:nowrap}
.btn:hover{background:rgba(255,255,255,.1)}
.btn.plein{background:var(--accent);border-color:var(--accent)}
.btn.discret{border-color:transparent;color:#cfc4bb;padding-inline:.5rem}
.direct{font-size:.8rem;color:#cfc4bb;display:flex;align-items:center;gap:.4rem}
.direct i{width:.55rem;height:.55rem;border-radius:50%;background:#5cb85c;display:inline-block;animation:pulse 2s infinite}
.direct.horsligne i{background:#999;animation:none}
@keyframes pulse{50%{opacity:.35}}
main{max-width:min(1700px,100%);margin:1.2rem auto 3rem;padding:0 max(1.2rem, env(safe-area-inset-left))}
.card{background:var(--carte);border-radius:14px;padding:1.3rem 1.4rem;box-shadow:0 1px 3px rgba(0,0,0,.06);min-width:0}
h2{margin:0 0 .9rem;font-size:1.15rem}
.kpis{display:grid;grid-template-columns:minmax(12rem,.6fr) minmax(18rem,1.4fr) minmax(12rem,.6fr);gap:1rem;margin-bottom:1rem}
.kpi{font-size:3.2rem;font-weight:800;color:var(--accent);line-height:1}
.sous{color:var(--doux);font-size:.9rem;margin:.5rem 0 0}
.grille{display:grid;grid-template-columns:repeat(auto-fit,minmax(20rem,1fr));gap:1rem;margin:1rem 0}
.deux{display:grid;grid-template-columns:repeat(auto-fit,minmax(26rem,1fr));gap:1rem;margin:1rem 0}
table{width:100%;border-collapse:collapse}
th,td{text-align:left;padding:.55rem .5rem;border-top:1px solid var(--ligne);vertical-align:middle}
th{font-size:.78rem;text-transform:uppercase;letter-spacing:.06em;color:var(--doux);border-top:0}
td.num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
tr.podium td{font-weight:650}
tr.podium td:first-child{color:var(--accent)}
.rang{color:var(--doux);width:2.2rem}
.col-barre{width:38%}
.barre{display:flex;align-items:center;gap:.6rem;min-width:7rem}
.barre .piste{flex:1;position:relative;background:#f1ebe4;border-radius:6px;height:1.3rem;overflow:hidden}
.barre span{position:absolute;inset:0 auto 0 0;background:var(--accent);border-radius:6px}
.barre em{font-style:normal;font-size:.85rem;font-weight:650;color:var(--encre);min-width:4.6rem;white-space:nowrap;font-variant-numeric:tabular-nums}
.col-barre .barre em{min-width:2.2rem}
.dist{display:flex;height:.75rem;border-radius:4px;overflow:hidden;min-width:6rem;background:#eee}
.dist i{display:block;height:100%}
.d1{background:#d9d1c9}.d2{background:#e8c2b6}.d3{background:#e09a82}.d4{background:#c9644b}.d5{background:#9e3320}
.leg{display:flex;gap:.9rem;flex-wrap:wrap;font-size:.8rem;color:var(--doux);margin-top:.6rem}
.leg b{display:inline-block;width:.8rem;height:.8rem;border-radius:2px;vertical-align:-.1rem;margin-right:.25rem}
.opt{display:grid;grid-template-columns:minmax(7rem,40%) 1fr;gap:.6rem;align-items:center;margin:.4rem 0;font-size:.95rem}
ul.libre{margin:0;padding-left:1.1rem}
ul.libre li{margin:.4rem 0}
.vide{color:var(--doux);font-style:italic}
.scroll{overflow-x:auto}
.login{max-width:22rem;margin:4rem auto}
.login input{width:100%;font:inherit;padding:.7rem;border:1.5px solid var(--ligne);border-radius:10px;margin:.6rem 0}
.login button{width:100%;padding:.75rem;border:0;border-radius:10px;background:var(--accent);color:#fff;font:inherit;font-weight:700;cursor:pointer}
.msg{color:#8a2a17;margin:.3rem 0 0}
.pied{text-align:center;color:var(--doux);font-size:.82rem;padding:0 1rem calc(1.5rem + env(safe-area-inset-bottom));margin-top:-1.5rem}
.toast{position:fixed;left:50%;bottom:1.2rem;transform:translateX(-50%);background:var(--encre);color:#fff;padding:.6rem 1rem;border-radius:10px;font-size:.9rem;box-shadow:0 4px 14px rgba(0,0,0,.2);z-index:9}
.toast[hidden]{display:none}
.installer[hidden]{display:none}
.seul-projection{display:none}

/* --- Mode projection : plein écran, gros caractères, coordonnées masquées --- */
html.projection{font-size:clamp(17px,1.25vw,30px)}
html.projection header .outils > :not(.garder){display:none}
html.projection .seul-projection{display:inline-flex}
html.projection .prive{display:none}
html.projection main{max-width:100%}
html.projection .kpi{font-size:4rem}

@media (max-width:760px){
  .kpis{grid-template-columns:1fr 1fr}
  .kpis .card:nth-child(2){grid-column:1/-1;order:3}
  .deux,.grille{grid-template-columns:1fr}
  .col-dist,.col-fans,.col-avis{display:none}
  header{position:static}
  header h1{font-size:1.05rem}
  .btn{padding:.4rem .7rem;font-size:.85rem}
  .card{padding:1.1rem 1rem}
  th,td{padding:.5rem .3rem}
  .opt{grid-template-columns:minmax(5.5rem,35%) 1fr}
}
@media print{header,.toast{display:none}body{background:#fff}.card{box-shadow:none;border:1px solid #ddd;break-inside:avoid}}
</style>
</head>
<body>
<?php if (!$connecte): ?>
  <main><div class="card login">
    <h2>Résultats du questionnaire</h2>
    <form method="post">
      <label for="mdp">Mot de passe</label>
      <input type="password" id="mdp" name="mdp" autocomplete="current-password" autofocus required>
      <button type="submit">Accéder</button>
      <?php if ($msg): ?><p class="msg"><?= h($msg) ?></p><?php endif; ?>
      <p class="vide" style="font-size:.85rem;margin-top:.8rem">La connexion est mémorisée 60 jours sur cet appareil.</p>
      <p class="vide" style="font-size:.8rem;margin-top:.4rem">Version <?= h(VERSION) ?> du <?= h(VERSION_DATE) ?></p>
    </form>
  </div></main>
<?php else: ?>
<header><div class="in">
  <div>
    <div class="asso"><?= h(ASSO) ?></div>
    <h1>Résultats · <?= h(TITRE) ?></h1>
  </div>
  <div class="outils">
    <span class="direct garder" id="direct" title="La page se met à jour toute seule à chaque nouvelle réponse"><i></i><span id="direct-txt">En direct</span></span>
    <button type="button" class="btn installer" id="installer" hidden>📲 Installer</button>
    <button type="button" class="btn" id="projeter">🖥️ Projeter</button>
    <a class="btn plein" href="export.php?format=pdf" target="_blank" rel="noopener">📄 PDF à imprimer</a>
    <a class="btn plein" href="export.php?format=pptx">📊 PowerPoint</a>
    <a class="btn discret" href="export.php?format=csv" title="Données brutes pour Excel">CSV</a>
    <a class="btn discret" href="?deconnexion=1" onclick="navigator.serviceWorker&&navigator.serviceWorker.controller&&navigator.serviceWorker.controller.postMessage('deconnexion')">Déconnexion</a>
    <button type="button" class="btn garder seul-projection" id="quitter">✕ Quitter la projection</button>
  </div>
</div></header>
<main>
  <div class="kpis">
    <section class="card"><h2>Réponses reçues</h2><div class="kpi" id="total"><?= $S['total'] ?></div>
      <p class="sous"><?= h($S['periode']) ?></p></section>
    <?php $s = $S['stats']['participation']; ?>
    <section class="card"><h2><?= h(TITRES_COURTS['participation']) ?></h2>
      <?php foreach ($s['c'] as $opt => $n): $p = $s['repondu'] ? $n / $s['repondu'] * 100 : 0; ?>
        <div class="opt"><span><?= h($opt) ?></span><?= barre($p, $n . ' (' . round($p) . ' %)') ?></div>
      <?php endforeach; ?>
    </section>
    <section class="card"><h2>Bénévoles</h2><div class="kpi"><?= count($S['benevoles']) ?></div>
      <p class="sous">personne<?= count($S['benevoles']) > 1 ? 's' : '' ?> prête<?= count($S['benevoles']) > 1 ? 's' : '' ?> à aider, avec coordonnées</p></section>
  </div>

  <section class="card">
    <h2>Classement des types de soirées</h2>
    <?php if ($S['total'] === 0): ?><p class="vide">Aucune réponse pour le moment.</p><?php else: ?>
    <div class="scroll"><table>
      <tr><th></th><th>Type</th><th class="col-barre">Note moyenne /5</th><th class="col-fans" style="text-align:right">Notent 4 ou 5</th><th class="col-dist">Répartition des notes</th><th class="num col-avis">Avis</th></tr>
      <?php $i = 0; foreach ($S['classement'] as $c): $i++; ?>
      <tr<?= $i <= 3 && $c['n'] ? ' class="podium"' : '' ?>>
        <td class="rang"><?= $i ?></td>
        <td><?= h($c['lib']) ?></td>
        <td class="col-barre"><?= barre($c['moy'] / 5 * 100, $c['n'] ? fmt_moy($c['moy']) : '—') ?></td>
        <td class="num col-fans"><?= $c['n'] ? round($c['fans']) . ' %' : '—' ?></td>
        <td class="col-dist"><div class="dist"><?php for ($n = 1; $n <= 5; $n++): if ($c['dist'][$n]): ?><i class="d<?= $n ?>" style="width:<?= round($c['dist'][$n] / $c['n'] * 100, 1) ?>%" title="Note <?= $n ?> : <?= $c['dist'][$n] ?>"></i><?php endif; endfor; ?></div></td>
        <td class="num col-avis"><?= $c['n'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <div class="leg col-dist"><?php for ($n = 1; $n <= 5; $n++): ?><span><b class="d<?= $n ?>"></b>Note <?= $n ?></span><?php endfor; ?></div>
    <?php endif; ?>
  </section>

  <div class="grille">
    <?php foreach (['ambiance', 'lieux', 'moments', 'saisons', 'prix', 'enfants', 'soirees_libres', 'benevole'] as $k) echo bloc_choix(TITRES_COURTS[$k], $S['stats'][$k]); ?>
  </div>

  <div class="deux">
    <section class="card"><h2>Groupes et artistes suggérés (<?= count($S['textes']['suggestion']) ?>)</h2>
      <?php if (!$S['textes']['suggestion']): ?><p class="vide">Aucune suggestion.</p><?php else: ?>
      <ul class="libre"><?php foreach ($S['textes']['suggestion'] as $t): ?><li><?= h($t) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card"><h2>Remarques et idées (<?= count($S['textes']['remarques']) ?>)</h2>
      <?php if (!$S['textes']['remarques']): ?><p class="vide">Aucune remarque.</p><?php else: ?>
      <ul class="libre"><?php foreach ($S['textes']['remarques'] as $t): ?><li><?= nl2br(h($t)) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>

  <section class="card prive"><h2>Contacts bénévoles (<?= count($S['benevoles']) ?>) <span class="vide" style="font-size:.8rem;font-weight:400">— masqués en mode projection</span></h2>
    <?php if (!$S['benevoles']): ?><p class="vide">Personne pour le moment.</p><?php else: ?>
    <div class="scroll"><table>
      <tr><th>Prénom</th><th>E-mail</th><th>Téléphone</th><th>Réponse</th></tr>
      <?php foreach ($S['benevoles'] as $b): ?>
      <tr>
        <td><?= $b['prenom'] !== '' ? h($b['prenom']) : '<span class="vide">—</span>' ?></td>
        <td><?= $b['email'] !== '' ? '<a href="mailto:' . h($b['email']) . '">' . h($b['email']) . '</a>' : '<span class="vide">—</span>' ?></td>
        <td style="white-space:nowrap"><?= $b['tel'] !== '' ? '<a href="tel:' . h(preg_replace('/[^0-9+]/', '', $b['tel'])) . '">' . h($b['tel']) . '</a>' : '<span class="vide">—</span>' ?></td>
        <td><?= h($b['rep']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div><?php endif; ?>
  </section>
</main>
<footer class="pied"><?= h(ASSO) ?> · Résultats du questionnaire · version <?= h(VERSION) ?> du <?= h(VERSION_DATE) ?></footer>
<div class="toast" id="toast" hidden></div>

<script>
(function () {
  var html = document.documentElement;
  var modif = <?= (int)$modif ?>, total = <?= (int)$S['total'] ?>, version = <?= json_encode(VERSION) ?>;
  var toast = document.getElementById('toast');
  function afficher(msg) { toast.textContent = msg; toast.hidden = false; clearTimeout(afficher.t); afficher.t = setTimeout(function () { toast.hidden = true; }, 4000); }
  function heure() { return new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }); }

  // --- Mode projection (conservé dans l'adresse #projection, y compris après mise à jour) ---
  function projeter(on) {
    html.classList.toggle('projection', on);
    if (on) {
      if (location.hash !== '#projection') history.replaceState(null, '', '#projection');
      if (document.documentElement.requestFullscreen && !document.fullscreenElement) document.documentElement.requestFullscreen().catch(function () {});
    } else {
      history.replaceState(null, '', location.pathname);
      if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen().catch(function () {});
    }
  }
  document.getElementById('projeter').addEventListener('click', function () { projeter(true); });
  document.getElementById('quitter').addEventListener('click', function () { projeter(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && html.classList.contains('projection')) projeter(false); });
  if (location.hash === '#projection') html.classList.add('projection');

  // --- Suivi en direct : vérifie toutes les 30 s, recharge si de nouvelles réponses sont arrivées ---
  var direct = document.getElementById('direct'), directTxt = document.getElementById('direct-txt');
  directTxt.textContent = 'En direct · ' + heure();
  function verifier() {
    fetch('resultats.php?etat=1', { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { if (r.status === 401) { location.reload(); throw 0; } return r.json(); })
      .then(function (j) {
        direct.classList.remove('horsligne');
        if (j.version && j.version !== version) {
          // Nouvelle version déployée sur le serveur : on recharge pour la prendre.
          try { sessionStorage.setItem('bc_toast', 'Application mise à jour en v' + j.version); } catch (e) {}
          location.reload();
        } else if (j.modif !== modif || j.total !== total) {
          var nouv = j.total - total;
          try { sessionStorage.setItem('bc_toast', nouv > 0 ? (nouv > 1 ? nouv + ' nouvelles réponses' : '1 nouvelle réponse') : 'Résultats mis à jour'); } catch (e) {}
          location.reload();
        } else {
          directTxt.textContent = 'En direct · ' + heure();
        }
      })
      .catch(function (e) { if (e !== 0) { direct.classList.add('horsligne'); directTxt.textContent = 'Hors ligne'; } });
  }
  setInterval(function () { if (!document.hidden) verifier(); }, 30000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) verifier(); });
  try { var t = sessionStorage.getItem('bc_toast'); if (t) { sessionStorage.removeItem('bc_toast'); afficher('🎉 ' + t); } } catch (e) {}

  // --- Application installable ---
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js?v=<?= rawurlencode(VERSION) ?>').catch(function () {});
  var invite = null, btn = document.getElementById('installer');
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); invite = e; btn.hidden = false; });
  btn.addEventListener('click', function () {
    if (!invite) return;
    invite.prompt();
    invite.userChoice.finally(function () { invite = null; btn.hidden = true; });
  });
  window.addEventListener('appinstalled', function () { btn.hidden = true; afficher('Application installée ✔'); });
})();
</script>
<?php endif; ?>
</body>
</html>
