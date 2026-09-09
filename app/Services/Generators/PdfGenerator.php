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
        // Deshabilitar llamadas remotas salientes para mitigar SSRF; los logos se embeben en Base64
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $html = view('reports.report-card', ['data' => $data])->render();
        
        $dompdf->loadHtml($html);
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Genera y guarda el PDF en el disco privado del storage.
     * Los boletínes son documentos sensibles: se guardan en el disco 'local'
     * (storage/app/private) para que NO sean accesibles por URL directa.
     * El único acceso es a través del endpoint autenticado de descarga.
     */
    public function generateAndStore(ReportCardData $data, string $path): string
    {
        $content = $this->render($data);
        Storage::disk('local')->put($path, $content);
        return $path;
    }
}
