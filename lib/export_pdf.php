<?php
// Rapport PDF imprimable (A4) des résultats du questionnaire.
require_once __DIR__ . '/fpdf/fpdf.php';

function pdf_txt(string $s): string {
    // FPDF travaille en Windows-1252 avec les polices standard (accents, €, « » ok).
    $s = str_replace(["\u{2019}", "\u{202F}", "\u{00A0}"], ["'", ' ', ' '], $s);
    $r = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
    return $r === false ? $s : $r;
}

class RapportPDF extends FPDF {
    const ACCENT = [184, 69, 47];
    const ENCRE  = [42, 35, 32];
    const DOUX   = [111, 98, 91];
    const FOND   = [241, 235, 228];
    const LIGNE  = [230, 221, 211];
    const OR     = [233, 185, 73];

    public string $pied = '';

    function Footer(): void {
        $this->SetY(-12);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(...self::DOUX);
        $this->Cell(0, 5, pdf_txt($this->pied), 0, 0, 'L');
        $this->Cell(0, 5, pdf_txt('Page ' . $this->PageNo() . ' / {nb}'), 0, 0, 'R');
    }

    function couleurTexte(array $c): void { $this->SetTextColor($c[0], $c[1], $c[2]); }
    function couleurFond(array $c): void { $this->SetFillColor($c[0], $c[1], $c[2]); }

    function place(float $h): void {
        if ($this->GetY() + $h > $this->GetPageHeight() - 18) $this->AddPage();
    }

    function titreSection(string $t): void {
        $this->place(18);
        $this->Ln(4);
        $this->SetFont('Helvetica', 'B', 13);
        $this->couleurTexte(self::ENCRE);
        $this->Cell(0, 7, pdf_txt($t), 0, 1);
        $this->SetDrawColor(...self::ACCENT);
        $this->SetLineWidth(0.6);
        $y = $this->GetY();
        $this->Line($this->lMargin, $y, $this->lMargin + 18, $y);
        $this->SetLineWidth(0.2);
        $this->Ln(3);
    }

    function barre(float $x, float $y, float $w, float $h, float $pct, string $txt): void {
        $pct = max(0, min(100, $pct));
        $this->couleurFond(self::FOND);
        $this->Rect($x, $y, $w, $h, 'F');
        if ($pct > 0) {
            $this->couleurFond(self::ACCENT);
            $this->Rect($x, $y, $w * $pct / 100, $h, 'F');
        }
        $this->SetFont('Helvetica', 'B', 8);
        $largeurTxt = $this->GetStringWidth(pdf_txt($txt)) + 3;
        $remplie = $w * $pct / 100;
        if ($remplie > $largeurTxt + 1) {
            $this->SetTextColor(255, 255, 255);
            $this->SetXY($x + 1, $y);
        } else {
            $this->couleurTexte(self::ENCRE);
            $this->SetXY($x + $remplie + 1, $y);
        }
        $this->Cell($largeurTxt, $h, pdf_txt($txt), 0, 0, 'L');
    }

    // Bloc question à choix : libellé + barre par option.
    function blocChoix(string $titre, array $s, float $x, float $w): float {
        $y0 = $this->GetY();
        $this->SetXY($x, $y0);
        $this->SetFont('Helvetica', 'B', 10);
        $this->couleurTexte(self::ENCRE);
        $this->MultiCell($w, 5, pdf_txt($titre), 0, 'L');
        $y = $this->GetY() + 1;
        $wl = min(42, $w * 0.42);
        foreach ($s['c'] as $opt => $n) {
            $p = $s['repondu'] ? $n / $s['repondu'] * 100 : 0;
            $this->SetXY($x, $y);
            $this->SetFont('Helvetica', '', 9);
            $this->couleurTexte(self::ENCRE);
            $this->Cell($wl, 5.5, pdf_txt($opt), 0, 0, 'L');
            $this->barre($x + $wl, $y + 0.5, $w - $wl, 4.5, $p, $n . ' (' . round($p) . ' %)');
            $y += 6.5;
        }
        if ($s['q']['type'] === 'multi') {
            $this->SetXY($x, $y);
            $this->SetFont('Helvetica', 'I', 7.5);
            $this->couleurTexte(self::DOUX);
            $this->Cell($w, 4, pdf_txt('Plusieurs réponses possibles · % des ' . $s['repondu'] . ' personnes ayant répondu'), 0, 0, 'L');
            $y += 4.5;
        }
        return $y + 3;
    }

    function hauteurBloc(array $s): float {
        return 7 + count($s['c']) * 6.5 + ($s['q']['type'] === 'multi' ? 4.5 : 0) + 4;
    }
}

function generer_pdf(array $S): string {
    $pdf = new RapportPDF('P', 'mm', 'A4');
    $pdf->AliasNbPages();
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(true, 18);
    $pdf->SetTitle(pdf_txt('Résultats — ' . TITRE), false);
    $pdf->SetAuthor(pdf_txt(ASSO), false);
    $pdf->pied = ASSO . ' · Résultats du questionnaire adhérents · généré le ' . $S['genere'] . ' · v' . VERSION;
    $pdf->AddPage();
    $L = $pdf->GetPageWidth() - 30;

    // Bandeau
    $pdf->couleurFond(RapportPDF::ENCRE);
    $pdf->Rect(0, 0, $pdf->GetPageWidth(), 42, 'F');
    $pdf->SetXY(15, 11);
    $pdf->SetFont('Helvetica', 'B', 8.5);
    $pdf->couleurTexte(RapportPDF::OR);
    $pdf->Cell(0, 5, pdf_txt(mb_strtoupper(ASSO) . '  ·  QUESTIONNAIRE ADHÉRENTS'), 0, 1);
    $pdf->SetX(15);
    $pdf->SetFont('Helvetica', 'B', 20);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->Cell(0, 10, pdf_txt('Résultats — ' . TITRE), 0, 1);
    $pdf->SetX(15);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->SetTextColor(217, 207, 199);
    $pdf->Cell(0, 6, pdf_txt($S['periode'] . '  ·  Rapport généré le ' . $S['genere']), 0, 1);

    // Chiffre clé + participation
    $pdf->SetY(50);
    $pdf->SetFont('Helvetica', 'B', 30);
    $pdf->couleurTexte(RapportPDF::ACCENT);
    $pdf->Cell($pdf->GetStringWidth((string)$S['total']) + 3, 14, (string)$S['total'], 0, 0, 'L');
    $pdf->SetFont('Helvetica', '', 11);
    $pdf->couleurTexte(RapportPDF::ENCRE);
    $pdf->Cell(0, 14, pdf_txt($S['total'] > 1 ? 'réponses reçues' : 'réponse reçue'), 0, 1);
    $pdf->Ln(1);
    $pdf->SetY($pdf->blocChoix(TITRES_COURTS['participation'], $S['stats']['participation'], 15, 120));

    // Classement
    $pdf->titreSection('Classement des types de soirées');
    if ($S['total'] === 0) {
        $pdf->SetFont('Helvetica', 'I', 10);
        $pdf->Cell(0, 6, pdf_txt('Aucune réponse pour le moment.'), 0, 1);
    } else {
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->couleurTexte(RapportPDF::DOUX);
        $pdf->MultiCell(0, 4.5, pdf_txt("Note de 1 (pas intéressé) à 5 (j'y serai !). « Notent 4 ou 5 » = part des personnes très intéressées parmi celles qui ont donné un avis."), 0, 'L');
        $pdf->Ln(2);
        $cols = [['', 8, 'L'], ['Type de soirée', 72, 'L'], ['Note moyenne / 5', 60, 'L'], ['Notent 4 ou 5', 25, 'R'], ['Avis', 15, 'R']];
        $entete = function () use ($pdf, $cols) {
            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->couleurTexte(RapportPDF::DOUX);
            foreach ($cols as [$t, $w, $a]) $pdf->Cell($w, 6, pdf_txt(mb_strtoupper($t)), 0, 0, $a);
            $pdf->Ln();
        };
        $entete();
        $i = 0;
        foreach ($S['classement'] as $c) {
            $i++;
            if ($pdf->GetY() + 7 > $pdf->GetPageHeight() - 18) { $pdf->AddPage(); $entete(); }
            $y = $pdf->GetY();
            $pdf->SetDrawColor(...RapportPDF::LIGNE);
            $pdf->Line(15, $y, 15 + $L, $y);
            if ($i <= 3 && $c['n'] > 0) { $pdf->couleurFond([251, 233, 228]); $pdf->Rect(15, $y, $L, 7, 'F'); }
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->couleurTexte(RapportPDF::DOUX);
            $pdf->Cell(8, 7, (string)$i, 0, 0, 'L');
            $pdf->SetFont('Helvetica', $i <= 3 && $c['n'] > 0 ? 'B' : '', 9.5);
            $pdf->couleurTexte(RapportPDF::ENCRE);
            $pdf->Cell(72, 7, pdf_txt($c['lib']), 0, 0, 'L');
            $pdf->barre(95, $y + 1.5, 55, 4, $c['moy'] / 5 * 100, $c['n'] ? fmt_moy($c['moy']) : '—');
            $pdf->SetXY(155, $y);
            $pdf->SetFont('Helvetica', '', 9.5);
            $pdf->couleurTexte(RapportPDF::ENCRE);
            $pdf->Cell(25, 7, $c['n'] ? round($c['fans']) . ' %' : pdf_txt('—'), 0, 0, 'R');
            $pdf->Cell(15, 7, (string)$c['n'], 0, 1, 'R');
        }
    }

    // Questions à choix, en deux colonnes
    $sections = ['Le format' => ['ambiance', 'lieux', 'moments', 'saisons'], 'Prix et public' => ['prix', 'enfants', 'soirees_libres'], 'Bénévolat' => ['benevole']];
    foreach ($sections as $titre => $cles) {
        // Garde le titre avec son premier bloc (et la phrase finale pour le bénévolat)
        $pdf->place($pdf->hauteurBloc($S['stats'][$cles[0]]) + 20 + ($titre === 'Bénévolat' ? 8 : 0));
        $pdf->titreSection($titre);
        $wCol = ($L - 10) / 2;
        for ($j = 0; $j < count($cles); $j += 2) {
            $a = $S['stats'][$cles[$j]];
            $b = isset($cles[$j + 1]) ? $S['stats'][$cles[$j + 1]] : null;
            $pdf->place(max($pdf->hauteurBloc($a), $b ? $pdf->hauteurBloc($b) : 0));
            $y = $pdf->GetY();
            $ya = $pdf->blocChoix(TITRES_COURTS[$cles[$j]], $a, 15, $wCol);
            $yb = $y;
            if ($b) { $pdf->SetY($y); $yb = $pdf->blocChoix(TITRES_COURTS[$cles[$j + 1]], $b, 15 + $wCol + 10, $wCol); }
            $pdf->SetY(max($ya, $yb));
        }
    }
    $nbContacts = count($S['benevoles']);
    $pdf->SetFont('Helvetica', '', 9.5);
    $pdf->couleurTexte(RapportPDF::ENCRE);
    $pdf->Cell(0, 6, pdf_txt($nbContacts . ' personne' . ($nbContacts > 1 ? 's ont' : ' a') . ' laissé ses coordonnées pour le bénévolat (liste en dernière page).'), 0, 1);

    // Textes libres
    $listes = ['Groupes et artistes suggérés' => $S['textes']['suggestion'], 'Remarques et idées' => $S['textes']['remarques']];
    foreach ($listes as $titre => $items) {
        $pdf->titreSection($titre . ' (' . count($items) . ')');
        if (!$items) {
            $pdf->SetFont('Helvetica', 'I', 9.5);
            $pdf->couleurTexte(RapportPDF::DOUX);
            $pdf->Cell(0, 6, pdf_txt('Aucune.'), 0, 1);
            continue;
        }
        foreach ($items as $t) {
            $pdf->place(8);
            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->couleurTexte(RapportPDF::ACCENT);
            $pdf->Cell(5, 5.5, chr(149), 0, 0, 'L');
            $pdf->SetFont('Helvetica', '', 9.5);
            $pdf->couleurTexte(RapportPDF::ENCRE);
            $pdf->MultiCell($L - 5, 5.5, pdf_txt($t), 0, 'L');
            $pdf->Ln(1);
        }
    }

    // Contacts bénévoles : page séparée, document interne
    $pdf->AddPage();
    $pdf->titreSection('Contacts bénévoles — document interne');
    $pdf->SetFont('Helvetica', 'I', 8.5);
    $pdf->couleurTexte(RapportPDF::DOUX);
    $pdf->MultiCell(0, 4.5, pdf_txt('Coordonnées laissées volontairement pour être recontacté au sujet du bénévolat. À ne pas diffuser en dehors du conseil d\'administration.'), 0, 'L');
    $pdf->Ln(2);
    if (!$S['benevoles']) {
        $pdf->SetFont('Helvetica', 'I', 9.5);
        $pdf->Cell(0, 6, pdf_txt('Personne pour le moment.'), 0, 1);
    } else {
        $cols = [['Prénom', 45], ['E-mail', 70], ['Téléphone', 40], ['Réponse', 25]];
        $pdf->SetFont('Helvetica', 'B', 7.5);
        $pdf->couleurTexte(RapportPDF::DOUX);
        foreach ($cols as [$t, $w]) $pdf->Cell($w, 6, pdf_txt(mb_strtoupper($t)), 0, 0, 'L');
        $pdf->Ln();
        foreach ($S['benevoles'] as $b) {
            $pdf->place(7);
            $y = $pdf->GetY();
            $pdf->SetDrawColor(...RapportPDF::LIGNE);
            $pdf->Line(15, $y, 15 + $L, $y);
            $pdf->SetFont('Helvetica', '', 9.5);
            $pdf->couleurTexte(RapportPDF::ENCRE);
            $vals = [$b['prenom'] ?: '—', $b['email'] ?: '—', $b['tel'] ?: '—', $b['rep']];
            foreach ($cols as $k => [$t, $w]) {
                $v = pdf_txt($vals[$k]);
                while ($pdf->GetStringWidth($v) > $w - 2 && strlen($v) > 3) $v = substr($v, 0, -2) . chr(133);
                $pdf->Cell($w, 7, $v, 0, 0, 'L');
            }
            $pdf->Ln();
        }
    }

    return $pdf->Output('S');
}
