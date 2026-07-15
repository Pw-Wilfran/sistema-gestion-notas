<?php

namespace App\Services\Generators;

use App\DTOs\ReportCardData;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

class PdfGenerator
{
    /**
     * Genera el contenido binario del PDF.
     */
    public function render(ReportCardData $data): string
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $html = view('reports.report-card', ['data' => $data])->render();
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Genera y guarda el PDF en el storage.
     */
    public function generateAndStore(ReportCardData $data, string $path): string
    {
        $content = $this->render($data);
        Storage::put($path, $content);
        return $path;
    }
}
