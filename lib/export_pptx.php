<?php
// Présentation PowerPoint (16:9) des résultats, générée sans dépendance externe
// à partir du modèle vierge lib/modele.pptx. Grille de travail : 1280 × 720 « px ».

class Diapo {
    const EMU = 9525; // 1 px de la grille = 9525 EMU (slide 12 192 000 × 6 858 000)
    private array $formes = [];
    private int $id = 2;
    public string $fond = 'F6F1EA';

    private static function e(float $px): int { return (int)round($px * self::EMU); }
    private static function x(string $s): string { return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }

    function rect(float $x, float $y, float $w, float $h, string $couleur, bool $arrondi = false): void {
        if ($w <= 0 || $h <= 0) return;
        $id = $this->id++;
        $geom = $arrondi ? '<a:prstGeom prst="roundRect"><a:avLst><a:gd name="adj" fmla="val 12000"/></a:avLst></a:prstGeom>'
                         : '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>';
        $this->formes[] = '<p:sp><p:nvSpPr><p:cNvPr id="' . $id . '" name="Forme ' . $id . '"/><p:cNvSpPr/><p:nvPr/></p:nvSpPr>'
            . '<p:spPr><a:xfrm><a:off x="' . self::e($x) . '" y="' . self::e($y) . '"/><a:ext cx="' . self::e($w) . '" cy="' . self::e($h) . '"/></a:xfrm>'
            . $geom . '<a:solidFill><a:srgbClr val="' . $couleur . '"/></a:solidFill><a:ln><a:noFill/></a:ln></p:spPr>'
            . '<p:txBody><a:bodyPr/><a:lstStyle/><a:p><a:endParaRPr lang="fr-FR"/></a:p></p:txBody></p:sp>';
    }

    /**
     * Zone de texte. $lignes : chaîne (\n = nouveau paragraphe) ou liste de paragraphes.
     * Options : taille (pt), gras, couleur, align (l|ctr|r), ancre (t|ctr|b), puces, fond, interligne.
     */
    function texte(float $x, float $y, float $w, float $h, $lignes, array $o = []): void {
        $id = $this->id++;
        $taille = (int)round(($o['taille'] ?? 18) * 100);
        $couleur = $o['couleur'] ?? '2A2320';
        $gras = !empty($o['gras']) ? ' b="1"' : '';
        $ital = !empty($o['italique']) ? ' i="1"' : '';
        $align = $o['align'] ?? 'l';
        $ancre = $o['ancre'] ?? 't';
        $paras = is_array($lignes) ? $lignes : explode("\n", $lignes);
        $xmlP = '';
        foreach ($paras as $p) {
            $ppr = '<a:pPr algn="' . $align . '"';
            if (!empty($o['puces'])) $ppr .= ' marL="285750" indent="-285750"';
            $ppr .= '>';
            if (isset($o['interligne'])) $ppr .= '<a:spcBef><a:spcPts val="' . (int)($o['interligne'] * 100) . '"/></a:spcBef>';
            $ppr .= !empty($o['puces'])
                ? '<a:buClr><a:srgbClr val="B8452F"/></a:buClr><a:buFont typeface="Arial"/><a:buChar char="•"/>'
                : '<a:buNone/>';
            $ppr .= '</a:pPr>';
            $rpr = '<a:rPr lang="fr-FR" sz="' . $taille . '"' . $gras . $ital . ' dirty="0"><a:solidFill><a:srgbClr val="' . $couleur . '"/></a:solidFill>'
                 . '<a:latin typeface="Calibri"/><a:cs typeface="Calibri"/></a:rPr>';
            $xmlP .= '<a:p>' . $ppr . '<a:r>' . $rpr . '<a:t>' . self::x((string)$p) . '</a:t></a:r></a:p>';
        }
        $fill = isset($o['fond']) ? '<a:solidFill><a:srgbClr val="' . $o['fond'] . '"/></a:solidFill>' : '<a:noFill/>';
        $marge = self::e($o['marge'] ?? 4);
        $this->formes[] = '<p:sp><p:nvSpPr><p:cNvPr id="' . $id . '" name="Texte ' . $id . '"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr>'
            . '<p:spPr><a:xfrm><a:off x="' . self::e($x) . '" y="' . self::e($y) . '"/><a:ext cx="' . self::e($w) . '" cy="' . self::e($h) . '"/></a:xfrm>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>' . $fill . '</p:spPr>'
            . '<p:txBody><a:bodyPr wrap="square" lIns="' . $marge . '" tIns="' . $marge . '" rIns="' . $marge . '" bIns="' . $marge . '" anchor="' . $ancre . '" rtlCol="0"><a:noAutofit/></a:bodyPr>'
            . '<a:lstStyle/>' . $xmlP . '</p:txBody></p:sp>';
    }

    function xml(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<p:sld xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:p="http://schemas.openxmlformats.org/presentationml/2006/main">'
            . '<p:cSld><p:bg><p:bgPr><a:solidFill><a:srgbClr val="' . $this->fond . '"/></a:solidFill><a:effectLst/></p:bgPr></p:bg><p:spTree>'
            . '<p:nvGrpSpPr><p:cNvPr id="1" name=""/><p:cNvGrpSpPr/><p:nvPr/></p:nvGrpSpPr>'
            . '<p:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/><a:chOff x="0" y="0"/><a:chExt cx="0" cy="0"/></a:xfrm></p:grpSpPr>'
            . implode('', $this->formes)
            . '</p:spTree></p:cSld><p:clrMapOvr><a:masterClrMapping/></p:clrMapOvr></p:sld>';
    }
}

class Presentation {
    /** @var Diapo[] */
    public array $diapos = [];

    function ajouter(): Diapo { $d = new Diapo(); $this->diapos[] = $d; return $d; }

    function enregistrer(string $chemin): void {
        if (!copy(__DIR__ . '/modele.pptx', $chemin)) throw new RuntimeException('Modèle PowerPoint introuvable.');
        $z = new ZipArchive();
        if ($z->open($chemin) !== true) throw new RuntimeException('Impossible d\'ouvrir le fichier PowerPoint.');
        $ids = '';
        $rels = '';
        $types = '';
        foreach ($this->diapos as $i => $d) {
            $n = $i + 1;
            $z->addFromString("ppt/slides/slide$n.xml", $d->xml());
            $z->addFromString("ppt/slides/_rels/slide$n.xml.rels",
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slideLayout" Target="../slideLayouts/slideLayout7.xml"/></Relationships>');
            $ids .= '<p:sldId id="' . (255 + $n) . '" r:id="rIdS' . $n . '"/>';
            $rels .= '<Relationship Id="rIdS' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/slide" Target="slides/slide' . $n . '.xml"/>';
            $types .= '<Override PartName="/ppt/slides/slide' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.slide+xml"/>';
        }
        $pres = $z->getFromName('ppt/presentation.xml');
        $pres = str_replace('</p:sldMasterIdLst>', '</p:sldMasterIdLst><p:sldIdLst>' . $ids . '</p:sldIdLst>', $pres);
        $z->addFromString('ppt/presentation.xml', $pres);
        $r = $z->getFromName('ppt/_rels/presentation.xml.rels');
        $z->addFromString('ppt/_rels/presentation.xml.rels', str_replace('</Relationships>', $rels . '</Relationships>', $r));
        $t = $z->getFromName('[Content_Types].xml');
        $z->addFromString('[Content_Types].xml', str_replace('</Types>', $types . '</Types>', $t));
        $z->close();
    }
}

// ---------- Mise en page des résultats ----------

const PP_ACCENT = 'B8452F';
const PP_ENCRE = '2A2320';
const PP_DOUX = '6F625B';
const PP_FOND_BARRE = 'E9E0D6';
const PP_OR = 'E9B949';

function pp_cadre(Diapo $d, string $titre, int $num, int $nb): void {
    $d->texte(60, 28, 900, 24, mb_strtoupper(ASSO) . '  ·  ' . mb_strtoupper(TITRE), ['taille' => 11, 'gras' => true, 'couleur' => PP_ACCENT]);
    $d->texte(60, 52, 1160, 60, $titre, ['taille' => 30, 'gras' => true]);
    $d->rect(64, 114, 70, 5, PP_ACCENT);
    $d->texte(1080, 676, 160, 24, $num . ' / ' . $nb, ['taille' => 11, 'couleur' => PP_DOUX, 'align' => 'r']);
}

function pp_barre(Diapo $d, float $x, float $y, float $w, float $h, float $pct, string $txt, float $taille = 13): void {
    $pct = max(0, min(100, $pct));
    $d->rect($x, $y, $w, $h, PP_FOND_BARRE, true);
    $rempli = $w * $pct / 100;
    if ($rempli >= 8) $d->rect($x, $y, $rempli, $h, PP_ACCENT, true);
    $largTxt = mb_strlen($txt) * $taille * 0.75 + 16;
    if ($rempli > $largTxt) {
        $d->texte($x + 4, $y, $rempli - 8, $h, $txt, ['taille' => $taille, 'gras' => true, 'couleur' => 'FFFFFF', 'ancre' => 'ctr', 'marge' => 4]);
    } else {
        $d->texte($x + $rempli + 4, $y, $largTxt + 20, $h, $txt, ['taille' => $taille, 'gras' => true, 'couleur' => PP_ENCRE, 'ancre' => 'ctr', 'marge' => 4]);
    }
}

// Bloc « question à choix » : titre + une barre par option.
function pp_bloc(Diapo $d, float $x, float $y, float $w, string $titre, array $s): void {
    $pas = count($s['c']) > 4 ? 84 : 96;
    // Titre sur une ou deux lignes (≈ 12 px par caractère en 20 pt gras)
    $lignesTitre = max(1, (int)ceil(mb_strlen($titre) * 12 / ($w - 48)));
    $hTitre = 30 * $lignesTitre;
    if ($lignesTitre > 1) $pas = min($pas, 84);
    $d->rect($x, $y, $w, 40 + $hTitre + count($s['c']) * $pas + 34, 'FFFFFF', true);
    $d->texte($x + 24, $y + 18, $w - 48, $hTitre + 6, $titre, ['taille' => 20, 'gras' => true]);
    $yy = $y + 42 + $hTitre;
    foreach ($s['c'] as $opt => $n) {
        $p = $s['repondu'] ? $n / $s['repondu'] * 100 : 0;
        $d->texte($x + 24, $yy, $w - 48, 32, $opt, ['taille' => 17, 'couleur' => PP_ENCRE]);
        pp_barre($d, $x + 24, $yy + 36, $w - 48, 34, $p, $n . '  (' . round($p) . ' %)', 15);
        $yy += $pas;
    }
    if ($s['q']['type'] === 'multi') {
        $d->texte($x + 24, $yy + 2, $w - 48, 26, 'Plusieurs réponses possibles', ['taille' => 12, 'italique' => true, 'couleur' => PP_DOUX]);
    }
}

function pp_couper(string $t, int $max): string {
    $t = trim(preg_replace('/\s+/u', ' ', $t));
    return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
}

function generer_pptx(array $S, string $chemin): void {
    $P = new Presentation();
    $plan = []; // [callable] construit après pour connaître le nombre de diapos

    // 1. Couverture
    $plan[] = function (Diapo $d) use ($S) {
        $d->fond = PP_ENCRE;
        $d->texte(80, 150, 1100, 30, mb_strtoupper(ASSO) . '  ·  QUESTIONNAIRE ADHÉRENTS', ['taille' => 14, 'gras' => true, 'couleur' => PP_OR]);
        $d->texte(80, 190, 1100, 160, TITRE, ['taille' => 54, 'gras' => true, 'couleur' => 'FFFFFF']);
        $d->rect(84, 370, 90, 6, PP_ACCENT);
        $d->texte(80, 400, 500, 110, (string)$S['total'], ['taille' => 72, 'gras' => true, 'couleur' => PP_OR]);
        $d->texte(80, 505, 600, 40, $S['total'] > 1 ? 'réponses reçues' : 'réponse reçue', ['taille' => 22, 'couleur' => 'FFFFFF']);
        $d->texte(80, 600, 1100, 30, $S['periode'] . '  ·  Résultats au ' . $S['genere'] . '  ·  v' . VERSION,['taille' => 14, 'couleur' => 'D9CFC7']);
    };

    if ($S['total'] > 0) {
        // 2. Top 10
        $plan[] = function (Diapo $d, int $num, int $nb) use ($S) {
            pp_cadre($d, 'Le top 10 des envies', $num, $nb);
            $d->texte(60, 126, 1160, 26, "Note moyenne sur 5  ·  % de personnes très intéressées (note 4 ou 5)", ['taille' => 13, 'couleur' => PP_DOUX]);
            $y = 166;
            $i = 0;
            foreach (array_slice($S['classement'], 0, 10, true) as $c) {
                $i++;
                $d->texte(60, $y, 40, 46, (string)$i, ['taille' => 20, 'gras' => true, 'couleur' => $i <= 3 ? PP_ACCENT : PP_DOUX, 'ancre' => 'ctr']);
                $d->texte(100, $y, 420, 46, $c['lib'], ['taille' => 18, 'gras' => $i <= 3, 'ancre' => 'ctr']);
                pp_barre($d, 530, $y + 9, 500, 30, $c['moy'] / 5 * 100, $c['n'] ? fmt_moy($c['moy']) . ' / 5' : '—', 14);
                $d->texte(1040, $y, 180, 46, $c['n'] ? round($c['fans']) . ' %  ·  ' . $c['n'] . ' avis' : '', ['taille' => 14, 'couleur' => PP_DOUX, 'ancre' => 'ctr', 'align' => 'r']);
                $y += 50;
            }
        };

        // 3. Classement complet sur deux colonnes
        $plan[] = function (Diapo $d, int $num, int $nb) use ($S) {
            pp_cadre($d, 'Classement complet', $num, $nb);
            $liste = array_values($S['classement']);
            $parCol = (int)ceil(count($liste) / 2);
            $h = min(38, 520 / max(1, $parCol));
            foreach ($liste as $i => $c) {
                $col = intdiv($i, $parCol);
                $x = 60 + $col * 590;
                $y = 140 + ($i % $parCol) * $h;
                $d->texte($x, $y, 36, $h, (string)($i + 1), ['taille' => 12, 'couleur' => PP_DOUX, 'ancre' => 'ctr']);
                $d->texte($x + 36, $y, 320, $h, pp_couper($c['lib'], 38), ['taille' => 14, 'ancre' => 'ctr']);
                pp_barre($d, $x + 360, $y + ($h - 24) / 2, 200, 24, $c['moy'] / 5 * 100, $c['n'] ? fmt_moy($c['moy']) : '—', 12);
            }
        };

        // 4. Participation + ambiance
        $plan[] = function (Diapo $d, int $num, int $nb) use ($S) {
            pp_cadre($d, 'Qui a répondu, et pour quelle ambiance ?', $num, $nb);
            pp_bloc($d, 60, 140, 560, TITRES_COURTS['participation'], $S['stats']['participation']);
            pp_bloc($d, 660, 140, 560, TITRES_COURTS['ambiance'], $S['stats']['ambiance']);
        };

        // 5. Où et quand
        $plan[] = function (Diapo $d, int $num, int $nb) use ($S) {
            pp_cadre($d, 'Où et quand ?', $num, $nb);
            pp_bloc($d, 60, 140, 370, TITRES_COURTS['lieux'], $S['stats']['lieux']);
            pp_bloc($d, 455, 140, 370, TITRES_COURTS['moments'], $S['stats']['moments']);
            pp_bloc($d, 850, 140, 370, TITRES_COURTS['saisons'], $S['stats']['saisons']);
        };

        // 6. Prix et public
        $plan[] = function (Diapo $d, int $num, int $nb) use ($S) {
            pp_cadre($d, 'Prix et public', $num, $nb);
            pp_bloc($d, 60, 140, 420, TITRES_COURTS['prix'], $S['stats']['prix']);
            pp_bloc($d, 505, 140, 340, TITRES_COURTS['enfants'], $S['stats']['enfants']);
            pp_bloc($d, 870, 140, 350, TITRES_COURTS['soirees_libres'], $S['stats']['soirees_libres']);
        };

        // 7. Bénévolat (sans coordonnées : la liste nominative reste dans le PDF)
        $plan[] = function (Diapo $d, int $num, int $nb) use ($S) {
            pp_cadre($d, 'Bénévolat', $num, $nb);
            pp_bloc($d, 60, 140, 560, TITRES_COURTS['benevole'], $S['stats']['benevole']);
            $n = count($S['benevoles']);
            $d->rect(660, 140, 560, 392, 'FFFFFF', true);
            $d->texte(700, 200, 480, 120, (string)$n, ['taille' => 80, 'gras' => true, 'couleur' => PP_ACCENT]);
            $d->texte(700, 330, 480, 90, $n > 1 ? 'personnes ont laissé leurs coordonnées pour être recontactées' : 'personne a laissé ses coordonnées pour être recontactée', ['taille' => 22]);
            $d->texte(700, 440, 480, 40, 'Liste détaillée dans le rapport PDF (document interne)', ['taille' => 13, 'italique' => true, 'couleur' => PP_DOUX]);
        };

        // 8+. Artistes suggérés (24 par diapo, 2 colonnes)
        $sugg = $S['textes']['suggestion'];
        foreach (array_chunk($sugg, 24) as $k => $paquet) {
            $plan[] = function (Diapo $d, int $num, int $nb) use ($paquet, $k, $sugg) {
                pp_cadre($d, 'Groupes et artistes suggérés' . ($k ? ' (suite)' : ' (' . count($sugg) . ')'), $num, $nb);
                foreach (array_chunk($paquet, 12) as $col => $items) {
                    $d->texte(60 + $col * 590, 140, 560, 520, array_map(fn($t) => pp_couper($t, 70), $items), ['taille' => 16, 'puces' => true, 'interligne' => 6]);
                }
            };
        }

        // 9+. Remarques (6 cartes par diapo)
        $rem = $S['textes']['remarques'];
        foreach (array_chunk($rem, 6) as $k => $paquet) {
            $plan[] = function (Diapo $d, int $num, int $nb) use ($paquet, $k, $rem) {
                pp_cadre($d, 'Remarques et idées' . ($k ? ' (suite)' : ' (' . count($rem) . ')'), $num, $nb);
                foreach ($paquet as $i => $t) {
                    $x = 60 + ($i % 2) * 590;
                    $y = 140 + intdiv($i, 2) * 175;
                    $d->rect($x, $y, 570, 160, 'FFFFFF', true);
                    $d->rect($x, $y + 16, 5, 128, PP_ACCENT);
                    $d->texte($x + 22, $y + 12, 530, 136, '« ' . pp_couper($t, 300) . ' »', ['taille' => 14, 'ancre' => 'ctr']);
                }
            };
        }
    } else {
        $plan[] = function (Diapo $d, int $num, int $nb) {
            pp_cadre($d, 'Pas encore de réponses', $num, $nb);
            $d->texte(60, 160, 1100, 60, 'Les résultats apparaîtront ici dès les premières réponses.', ['taille' => 22, 'couleur' => PP_DOUX]);
        };
    }

    $nb = count($plan);
    foreach ($plan as $i => $f) {
        $d = $P->ajouter();
        $f($d, $i + 1, $nb);
    }
    $P->enregistrer($chemin);
}
