<?php

namespace App\Services;

use App\DTOs\ReportCardData;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

class PdfReportService
{
    /**
     * Genera un PDF a partir de un arreglo de datos.
     */
    public function generatePdfFromArray(array $data): string
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);

        // Usamos el arreglo de datos directamente
        $html = view('reports.report-card', ['data' => (object)$data])->render();
        $dompdf->loadHtml($html);

        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        $enrollment = $data['enrollment'];
        $yearId = $enrollment->academic_year_id;
        $reportType = strtolower($data['reportType']);
        
        // El nombre del archivo depende de si es periodo o final
        $periodId = $data['reportType'] === 'PERIOD' ? $data['periods']->first()['id'] : 'final';
        
        $fileName = sprintf(
            'boletin-%s-%s-%s.pdf',
            $enrollment->student->user->username ?? $enrollment->id,
            $reportType,
            $periodId
        );
        
        $filePath = sprintf('report-cards/%s/%s/%s', $yearId, $periodId, $fileName);

        Storage::put($filePath, $dompdf->output());

        return $filePath;
    }

    public function generatePdf(ReportCardData $data): string
    {
        // Create options
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        // Create dompdf instance
        $dompdf = new Dompdf($options);

        // Load HTML content
        $html = view('reports.report-card', ['data' => $data])->render();
        $dompdf->loadHtml($html);

        // Set paper size and orientation (landscape as requested)
        $dompdf->setPaper('letter', 'portrait');

        // Render the HTML as PDF
        $dompdf->render();

        // Generate file name and path
        $year = $data->enrollment->academic_year_id;
        $periodNumber = $data->period?->number ?? 'final';
        $fileName = sprintf(
            'boletin-%s-%s-%s.pdf',
            $data->enrollment->student->document,
            strtolower($data->reportType),
            $periodNumber
        );
        $filePath = sprintf('report-cards/%s/%s/%s', $year, $periodNumber, $fileName);

        // Store the PDF
        Storage::put($filePath, $dompdf->output());

        return $filePath;
    }
}
