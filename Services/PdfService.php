<?php

declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfService
{
    public function telecharger(string $document, string $reference): void
    {
        // Composer charge Dompdf. Le document utilise uniquement du HTML et du CSS locaux.
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $styles = file_get_contents(dirname(__DIR__) . '/Public/css/document.css');
        $pdf->loadHtml('<!doctype html><html lang="fr"><head><meta charset="utf-8"><style>'
            . $styles . '</style></head><body>' . $document . '</body></html>', 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();
        $pdf->addInfo('Title', "Devis proforma $reference");
        $content = $pdf->output();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="Devis-' . $reference . '.pdf"');
        header('Content-Length: ' . strlen($content));
        echo $content;
    }
}
