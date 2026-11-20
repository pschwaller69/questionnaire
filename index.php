<?php
declare(strict_types=1);
require __DIR__ . '/questions.php';

const COOKIE = 'bc2027_repondu';
$etat = 'formulaire';
$erreur = '';

function nettoyer_texte(string $v, int $max): string {
    $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '');
    $v = mb_substr($v, 0, $max, 'UTF-8');
    // Protection contre l'injection de formules à l'ouverture dans Excel
    if ($v !== '' && strpbrk($v[0], '=+-@') !== false) $v = "'" . $v;
    return $v;
}

if (questionnaire_clos()) {
    $etat = 'clos';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pot = (string)($_POST['site_web'] ?? '');
    $ts  = (int)($_POST['ts'] ?? 0);
    if ($pot !== '' || $ts === 0 || time() - $ts < 4) {
        // Robot probable : on fait semblant d'accepter sans rien enregistrer.
        $etat = 'merci';
    } else {
        $ligne = ['date' => date('Y-m-d H:i:s')];

        $p = (string)($_POST['participation'] ?? '');
        $ligne['participation'] = in_array($p, CHOIX['participation']['options'], true) ? $p : '';

        $notes = is_array($_POST['note'] ?? null) ? $_POST['note'] : [];
        $nbNotes = 0;
        foreach (toutes_les_cles_types() as $k) {
            $n = (int)($notes[$k] ?? 0);
            $ligne['note_' . $k] = ($n >= 1 && $n <= 5) ? (string)$n : '';
            if ($ligne['note_' . $k] !== '') $nbNotes++;
        }

        foreach (CHOIX as $k => $q) {
            if ($k === 'participation') continue;
            if ($q['type'] === 'multi') {
                $vals = is_array($_POST[$k] ?? null) ? $_POST[$k] : [];
                $vals = array_values(array_intersect($q['options'], array_map('strval', $vals)));
                $ligne[$k] = implode(SEP_MULTI, $vals);
            } else {
                $v = (string)($_POST[$k] ?? '');
                $ligne[$k] = in_array($v, $q['options'], true) ? $v : '';
            }
        }

        $benevoleOk = in_array($ligne['benevole'], ['Oui', 'Peut-être'], true);
        foreach (TEXTES as $k => $q) {
            if (!empty($q['contact']) && !$benevoleOk) { $ligne[$k] = ''; continue; }
            if ($k === 'telephone') {
                $tel = trim((string)($_POST[$k] ?? ''));
                $ligne[$k] = preg_match('/^\+?[0-9 .()-]{6,20}$/', $tel) ? $tel : '';
                continue;
            }
            $ligne[$k] = nettoyer_texte((string)($_POST[$k] ?? ''), $q['max']);
        }
        if ($ligne['email'] !== '' && !filter_var($ligne['email'], FILTER_VALIDATE_EMAIL)) {
            $erreur = "L'adresse e-mail saisie ne semble pas valide. Corrigez-la ou laissez le champ vide.";
        }

        if ($nbNotes === 0) {
            $erreur = 'Merci de noter au moins un type de spectacle avant d\'envoyer.';
        } elseif ($erreur === '') {
            $dir = dirname(FICHIER_CSV);
            if (!is_dir($dir)) @mkdir($dir, 0750, true);
            $fp = @fopen(FICHIER_CSV, 'c+');
            if ($fp === false) {
                $erreur = "Désolé, votre réponse n'a pas pu être enregistrée (problème sur le serveur). Réessayez plus tard.";
            } else {
                flock($fp, LOCK_EX);
                $cols = colonnes_csv();
                if (fstat($fp)['size'] === 0) {
                    fwrite($fp, "\xEF\xBB\xBF"); // BOM UTF-8 pour Excel
                    fputcsv($fp, $cols, ';', '"', '');
                } else {
                    // Si les colonnes ont changé depuis les premières réponses, on réécrit le fichier
                    // avec le nouvel en-tête (correspondance par nom de colonne, rien n'est perdu).
                    rewind($fp);
                    $ancien = fgetcsv($fp, 0, ';', '"', '') ?: [];
                    if ($ancien) $ancien[0] = preg_replace('/^\xEF\xBB\xBF/', '', $ancien[0]);
                    if ($ancien !== $cols) {
                        $lignes = [];
                        while (($r = fgetcsv($fp, 0, ';', '"', '')) !== false) {
                            if (count($r) !== count($ancien)) continue;
                            $a = array_combine($ancien, $r);
                            $lignes[] = array_map(fn($c) => $a[$c] ?? '', $cols);
                        }
                        @copy(FICHIER_CSV, FICHIER_CSV . '.sauvegarde-' . date('Ymd-His'));
                        ftruncate($fp, 0);
                        rewind($fp);
                        fwrite($fp, "\xEF\xBB\xBF");
                        fputcsv($fp, $cols, ';', '"', '');
                        foreach ($lignes as $l) fputcsv($fp, $l, ';', '"', '');
                    }
                    fseek($fp, 0, SEEK_END);
                }
                $row = [];
                foreach (colonnes_csv() as $c) $row[] = $ligne[$c] ?? '';
                fputcsv($fp, $row, ';', '"', '');
                fflush($fp);
                flock($fp, LOCK_UN);
                fclose($fp);
                setcookie(COOKIE, '1', ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax']);
                header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?merci=1', true, 303);
                exit;
            }
        }
    }
}

if (isset($_GET['merci'])) {
    $etat = 'merci';
} elseif ($etat === 'formulaire' && $erreur === '' && isset($_COOKIE[COOKIE]) && !isset($_GET['encore'])) {
    $etat = 'deja';
}

// Valeurs à réafficher en cas d'erreur
$old = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];
function coche(array $old, string $k, string $v): string {
    $x = $old[$k] ?? null;
    if (is_array($x)) return in_array($v, $x, true) ? ' checked' : '';
    return $x === $v ? ' checked' : '';
}
function note_cochee(array $old, string $k, int $n): string {
    return ((int)($old['note'][$k] ?? 0) === $n) ? ' checked' : '';
}

function rendre_choix(string $k, array $q, array $old): void {
    $type = $q['type'] === 'multi' ? 'checkbox' : 'radio';
    $name = $q['type'] === 'multi' ? $k . '[]' : $k;
    echo '<fieldset class="q"><legend>' . h($q['label']) . '</legend><div class="pills">';
    foreach ($q['options'] as $i => $opt) {
        $id = $k . '_' . $i;
        echo '<input type="' . $type . '" id="' . h($id) . '" name="' . h($name) . '" value="' . h($opt) . '"' . coche($old, $k, $opt) . '>';
        echo '<label for="' . h($id) . '">' . h($opt) . '</label>';
    }
    echo '</div></fieldset>';
}

function rendre_texte(string $k, array $q, array $old): void {
    $v = h((string)($old[$k] ?? ''));
    echo '<div class="q"><label class="lbl" for="' . h($k) . '">' . h($q['label']) . '</label>';
    if ($q['type'] === 'textarea') {
        echo '<textarea id="' . h($k) . '" name="' . h($k) . '" maxlength="' . $q['max'] . '" rows="4">' . $v . '</textarea>';
    } else {
        $auto = ['email' => 'email', 'telephone' => 'tel', 'prenom' => 'name'][$k] ?? 'off';
        echo '<input type="' . h($q['type']) . '" id="' . h($k) . '" name="' . h($k) . '" maxlength="' . $q['max'] . '" autocomplete="' . $auto . '" value="' . $v . '">';
    }
    echo '</div>';
}

function section_ouvre(int $n): void {
    echo '<section class="card"><h2><span class="num">' . $n . '</span>' . h(SECTIONS[$n]) . '</h2>';
}
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h(ASSO . ' — ' . TITRE) ?></title>
<meta name="robots" content="noindex">
<style>
:root{--fond:#f6f1ea;--carte:#fff;--encre:#2a2320;--doux:#6f625b;--accent:#b8452f;--accent2:#e9b949;--ligne:#e6ddd3;--sel:#fbe9e4}
*{box-sizing:border-box}
body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--fond);color:var(--encre);line-height:1.5}
header{background:var(--encre);color:#fff;padding:2.2rem 1rem 2.6rem;text-align:center}
header .asso{letter-spacing:.18em;text-transform:uppercase;font-size:.8rem;color:var(--accent2);font-weight:600}
header h1{margin:.4rem 0 .6rem;font-size:clamp(1.6rem,4vw,2.3rem);line-height:1.2}
header p{margin:0 auto;max-width:36rem;color:#d9cfc7}
main{max-width:46rem;margin:-1.4rem auto 3rem;padding:0 .8rem}
.card{background:var(--carte);border-radius:14px;padding:1.4rem 1.3rem;margin-bottom:1rem;box-shadow:0 1px 3px rgba(0,0,0,.06)}
h2{display:flex;align-items:center;gap:.6rem;margin:0 0 1rem;font-size:1.2rem}
.num{display:inline-grid;place-items:center;width:1.8rem;height:1.8rem;border-radius:50%;background:var(--accent);color:#fff;font-size:.95rem}
fieldset{border:0;margin:0;padding:0}
.q{margin:0 0 1.3rem}
.q:last-child{margin-bottom:0}
legend,.lbl{display:block;font-weight:600;margin-bottom:.5rem;padding:0}
.pills{display:flex;flex-wrap:wrap;gap:.45rem}
.pills input,.notes input{position:absolute;opacity:0;pointer-events:none}
.pills label{border:1.5px solid var(--ligne);border-radius:999px;padding:.45rem .95rem;cursor:pointer;user-select:none;transition:.15s}
.pills label:hover{border-color:var(--accent)}
.pills input:checked+label{background:var(--accent);border-color:var(--accent);color:#fff}
.pills input:focus-visible+label,.notes input:focus-visible+label{outline:2px solid var(--accent2);outline-offset:2px}
input[type=text],input[type=email],input[type=tel],textarea{width:100%;font:inherit;padding:.65rem .8rem;border:1.5px solid var(--ligne);border-radius:10px;background:#fff}
input[type=text]:focus,input[type=email]:focus,input[type=tel]:focus,textarea:focus{outline:none;border-color:var(--accent)}
.contact{background:var(--sel);border-radius:12px;padding:1rem 1rem .4rem;margin:-.4rem 0 1.3rem}
.contact[hidden]{display:none}
.contact .q{margin-bottom:.9rem}
.contact-titre{font-weight:600;margin:0 0 .8rem}
.contact-note{font-size:.85rem;color:var(--doux);margin:0 0 .7rem}
.rappel{background:#fff4d6;border:1px solid var(--accent2);border-radius:10px;padding:.7rem .9rem;margin:0 0 .7rem;font-size:.92rem}
.rappel[hidden]{display:none}
.aide{color:var(--doux);font-size:.92rem;margin:-.4rem 0 1rem}
.echelle{display:flex;justify-content:space-between;font-size:.8rem;color:var(--doux);margin:0 0 .3rem auto;width:14.5rem}
.groupe{font-size:.8rem;letter-spacing:.12em;text-transform:uppercase;color:var(--accent);font-weight:700;margin:1.2rem 0 .3rem}
.groupe:first-of-type{margin-top:0}
.ligne{display:flex;align-items:center;justify-content:space-between;gap:.8rem;padding:.5rem 0;border-top:1px solid var(--ligne)}
.ligne .nom{flex:1}
.notes{display:flex;gap:.3rem;flex-shrink:0}
.notes label{display:grid;place-items:center;width:2.6rem;height:2.6rem;border:1.5px solid var(--ligne);border-radius:10px;cursor:pointer;font-weight:600;color:var(--doux);transition:.15s}
.notes label:hover{border-color:var(--accent)}
.notes input:checked+label{background:var(--accent);border-color:var(--accent);color:#fff}
@media (max-width:560px){
  .ligne{flex-direction:column;align-items:stretch;gap:.35rem}
  .notes{justify-content:space-between}
  .notes label{width:auto;flex:1}
  .echelle{display:none}
}
.envoyer{display:block;width:100%;padding:1rem;border:0;border-radius:12px;background:var(--accent);color:#fff;font:inherit;font-weight:700;font-size:1.1rem;cursor:pointer}
.envoyer:hover{filter:brightness(1.07)}
.erreur{background:#fde8e4;border:1px solid #f0b4a7;color:#8a2a17;border-radius:10px;padding:.8rem 1rem;margin-bottom:1rem}
.pot{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.fin{text-align:center;padding:2.5rem 1.5rem}
.fin .big{font-size:3rem;line-height:1}
.fin a{color:var(--accent)}
footer{text-align:center;color:var(--doux);font-size:.85rem;padding-bottom:2rem}
</style>
</head>
<body>
<header>
  <div class="asso"><?= h(ASSO) ?></div>
  <h1><?= h(TITRE) ?></h1>
  <p>Aidez-nous à construire la programmation de l'an prochain ! Le questionnaire est anonyme et prend environ 3 minutes.<?php if (!questionnaire_clos()): ?> Réponses jusqu'au <?= h(date_cloture_lisible()) ?>.<?php endif; ?></p>
</header>
<main>
<?php if ($etat === 'clos'): ?>
  <section class="card fin">
    <div class="big">🎭</div>
    <h2 style="justify-content:center">Le questionnaire est terminé</h2>
    <p>Merci à toutes celles et ceux qui ont répondu ! Rendez-vous bientôt pour découvrir la programmation 2027.</p>
  </section>
<?php elseif ($etat === 'merci'): ?>
  <section class="card fin">
    <div class="big">🎉</div>
    <h2 style="justify-content:center">Merci pour votre réponse !</h2>
    <p>Le conseil d'administration s'appuiera sur vos envies pour préparer la saison 2027.</p>
  </section>
<?php elseif ($etat === 'deja'): ?>
  <section class="card fin">
    <div class="big">✅</div>
    <h2 style="justify-content:center">Vous avez déjà répondu depuis cet appareil</h2>
    <p>Merci ! Si une autre personne de votre foyer souhaite répondre, <a href="?encore=1">c'est par ici</a>.</p>
  </section>
<?php else: ?>
<form method="post" action="" novalidate>
  <?php if ($erreur): ?><div class="erreur" role="alert"><?= h($erreur) ?></div><?php endif; ?>
  <input type="hidden" name="ts" value="<?= time() ?>">
  <div class="pot" aria-hidden="true"><label>Ne pas remplir <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></div>

  <?php section_ouvre(1); rendre_choix('participation', CHOIX['participation'], $old); ?></section>

  <?php section_ouvre(2); ?>
    <p class="aide">Notez chaque type de soirée de <strong>1</strong> (pas intéressé) à <strong>5</strong> (j'y serai !). Laissez vide si vous n'avez pas d'avis.</p>
    <div class="echelle"><span>1 · pas intéressé</span><span>5 · j'y serai !</span></div>
    <?php foreach (TYPES as $groupe => $items): ?>
      <div class="groupe"><?= h($groupe) ?></div>
      <?php foreach ($items as $k => $lib): ?>
        <div class="ligne" role="radiogroup" aria-label="<?= h($lib) ?>">
          <span class="nom"><?= h($lib) ?></span>
          <span class="notes">
            <?php for ($n = 1; $n <= 5; $n++): $id = 'n_' . $k . '_' . $n; ?>
              <input type="radio" id="<?= h($id) ?>" name="note[<?= h($k) ?>]" value="<?= $n ?>"<?= note_cochee($old, $k, $n) ?>>
              <label for="<?= h($id) ?>" title="<?= $n ?>/5"><?= $n ?></label>
            <?php endfor; ?>
          </span>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </section>

  <?php foreach ([3, 4] as $s): section_ouvre($s);
      foreach (CHOIX as $k => $q) if ($q['section'] === $s) rendre_choix($k, $q, $old);
      foreach (TEXTES as $k => $q) if ($q['section'] === $s && empty($q['contact'])) rendre_texte($k, $q, $old);
      echo '</section>';
  endforeach; ?>

  <?php section_ouvre(5);
      rendre_choix('soirees_libres', CHOIX['soirees_libres'], $old);
      rendre_texte('suggestion', TEXTES['suggestion'], $old);
      rendre_choix('benevole', CHOIX['benevole'], $old);
      $contactVisible = in_array($old['benevole'] ?? '', ['Oui', 'Peut-être'], true); ?>
    <div class="contact" id="contact"<?= $contactVisible ? '' : ' hidden' ?>>
      <p class="contact-titre">Super, merci ! Laissez-nous un moyen de vous joindre :</p>
      <?php foreach (['prenom', 'email', 'telephone'] as $k) rendre_texte($k, TEXTES[$k], $old); ?>
      <p class="contact-note">Ces coordonnées servent uniquement à vous recontacter pour le bénévolat. Le reste de vos réponses reste anonyme.</p>
      <div class="rappel" id="rappel" role="alert" hidden>Vous n'avez laissé ni e-mail ni téléphone : nous ne pourrons pas vous recontacter. Complétez un des deux champs, ou cliquez à nouveau sur « Envoyer » pour envoyer quand même.</div>
    </div>
  <?php rendre_texte('remarques', TEXTES['remarques'], $old); ?>
  </section>

  <button type="submit" class="envoyer">Envoyer mes réponses</button>
</form>
<script>
// Un second clic sur une note déjà cochée l'efface (pour revenir à « sans avis »).
// Bloc contact bénévole : visible seulement pour Oui / Peut-être.
(function () {
  var bloc = document.getElementById('contact'), rappel = document.getElementById('rappel');
  var form = bloc && bloc.closest('form'); if (!form) return;
  var dejaPrevenu = false;
  function choix() { var c = form.querySelector('input[name="benevole"]:checked'); return c ? c.value : ''; }
  function maj() { bloc.hidden = !(choix() === 'Oui' || choix() === 'Peut-être'); if (bloc.hidden) rappel.hidden = true; }
  form.querySelectorAll('input[name="benevole"]').forEach(function (r) { r.addEventListener('change', maj); });
  ['email', 'telephone'].forEach(function (id) {
    document.getElementById(id).addEventListener('input', function () { rappel.hidden = true; });
  });
  form.addEventListener('submit', function (e) {
    if (bloc.hidden || dejaPrevenu) return;
    var mail = document.getElementById('email').value.trim(), tel = document.getElementById('telephone').value.trim();
    if (!mail && !tel) {
      e.preventDefault(); dejaPrevenu = true; rappel.hidden = false;
      bloc.scrollIntoView({ behavior: 'smooth', block: 'center' });
      document.getElementById('email').focus({ preventScroll: true });
    }
  });
  maj();
})();

document.querySelectorAll('.notes').forEach(function (g) {
  var avant = null;
  g.addEventListener('pointerdown', function (e) {
    var lab = e.target.closest('label'); if (!lab) return;
    var inp = document.getElementById(lab.htmlFor); avant = inp && inp.checked ? inp : null;
  });
  g.addEventListener('click', function (e) {
    var lab = e.target.closest('label'); if (!lab) return;
    var inp = document.getElementById(lab.htmlFor);
    if (avant && avant === inp) { e.preventDefault(); inp.checked = false; }
    avant = null;
  });
});
</script>
<?php endif; ?>
</main>
<footer><?= h(ASSO) ?> · Questionnaire adhérents <?= date('Y') ?> · <span title="Mise à jour du <?= h(VERSION_DATE) ?>">v<?= h(VERSION) ?></span></footer>
</body>
</html>
