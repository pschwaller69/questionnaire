<?php
// Lecture du CSV et calcul de la synthèse — partagé par la page résultats et les exports.

function lire_reponses(): array {
    $reponses = [];
    if (!is_file(FICHIER_CSV)) return $reponses;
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
    return $reponses;
}

function synthese(): array {
    $reponses = lire_reponses();

    $classement = [];
    foreach (toutes_les_cles_types() as $k) {
        $notes = [];
        foreach ($reponses as $r) if (($r['note_' . $k] ?? '') !== '') $notes[] = (int)$r['note_' . $k];
        $n = count($notes);
        $dist = array_fill(1, 5, 0);
        foreach ($notes as $x) if ($x >= 1 && $x <= 5) $dist[$x]++;
        $classement[$k] = [
            'lib'  => libelle_type($k),
            'n'    => $n,
            'moy'  => $n ? array_sum($notes) / $n : 0,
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

    // Regroupe les textes identiques (casse/espaces ignorés) : « Texte (×3) », les plus cités d'abord.
    foreach ($textes as $k => $liste) {
        $groupes = [];
        foreach ($liste as $t) {
            $cle = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $t)));
            if (!isset($groupes[$cle])) $groupes[$cle] = ['t' => trim($t), 'n' => 0];
            $groupes[$cle]['n']++;
        }
        uasort($groupes, fn($a, $b) => $b['n'] <=> $a['n']);
        $textes[$k] = array_values(array_map(fn($g) => $g['n'] > 1 ? $g['t'] . ' (×' . $g['n'] . ')' : $g['t'], $groupes));
    }

    return [
        'total'      => count($reponses),
        'classement' => $classement,
        'stats'      => $stats,
        'textes'     => $textes,
        'benevoles'  => $benevoles,
        'genere'     => date('d/m/Y à H:i'),
        'periode'    => (questionnaire_clos() ? 'Questionnaire clôturé le ' : "Ouvert jusqu'au ") . date_cloture_lisible(),
    ];
}

function fmt_moy(float $m): string {
    return number_format($m, 1, ',', ' ');
}

// Questions à choix présentées dans les exports, regroupées par thème.
const GROUPES_CHOIX = [
    'Le format'    => ['ambiance', 'lieux', 'moments', 'saisons'],
    'Prix et public' => ['prix', 'enfants', 'soirees_libres'],
];

// Titres courts pour les diapositives et le PDF.
const TITRES_COURTS = [
    'participation'  => 'Participation aux soirées en 2026',
    'ambiance'       => 'Danser ou écouter ?',
    'lieux'          => 'Lieux préférés',
    'moments'        => 'Moments préférés',
    'saisons'        => 'Saisons préférées',
    'prix'           => "Prix d'entrée acceptable",
    'enfants'        => 'Viendraient avec des enfants',
    'soirees_libres' => 'Intérêt pour les soirées libres',
    'benevole'       => 'Prêts à aider comme bénévoles',
];
