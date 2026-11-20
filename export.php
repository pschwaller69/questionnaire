<?php
declare(strict_types=1);
require __DIR__ . '/questions.php';
require __DIR__ . '/config.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/donnees.php';

if (!est_connecte()) {
    header('Location: resultats.php');
    exit;
}

$format = (string)($_GET['format'] ?? '');
$base = 'resultats-questionnaire-2027-' . date('Y-m-d');
header('Cache-Control: private, no-store');

switch ($format) {
    case 'pdf':
        require __DIR__ . '/lib/export_pdf.php';
        $pdf = generer_pdf(synthese());
        header('Content-Type: application/pdf');
        // inline : s'ouvre dans le navigateur, prêt à imprimer ; téléchargeable depuis la visionneuse.
        header('Content-Disposition: ' . (isset($_GET['telecharger']) ? 'attachment' : 'inline') . '; filename="' . $base . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        break;

    case 'pptx':
        require __DIR__ . '/lib/export_pptx.php';
        $tmp = tempnam(sys_get_temp_dir(), 'bc');
        try {
            generer_pptx(synthese(), $tmp);
            header('Content-Type: application/vnd.openxmlformats-officedocument.presentationml.presentation');
            header('Content-Disposition: attachment; filename="' . $base . '.pptx"');
            header('Content-Length: ' . filesize($tmp));
            readfile($tmp);
        } finally {
            @unlink($tmp);
        }
        break;

    case 'csv':
        if (!is_file(FICHIER_CSV)) { http_response_code(404); exit('Aucune réponse pour le moment.'); }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $base . '.csv"');
        readfile(FICHIER_CSV);
        break;

    default:
        http_response_code(400);
        echo 'Format inconnu.';
}
