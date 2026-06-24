<?php

namespace App\Services;

use App\DTOs\ReportCardData;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

class PdfReportService
{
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
