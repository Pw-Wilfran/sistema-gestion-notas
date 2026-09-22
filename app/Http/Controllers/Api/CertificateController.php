<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Services\CertificateService;

class CertificateController extends Controller
{
    /**
     * Descarga o muestra el certificado de matrícula.
     */
    public function enrollment(Enrollment $enrollment, CertificateService $certificateService)
    {
        $this->authorize('viewCertificate', $enrollment);

        $pdf = $certificateService->generateEnrollmentCertificate($enrollment);

        // Puedes usar stream() para que se abra en el navegador
        // o download() para forzar la descarga.
        return $pdf->stream('certificado-matricula-' . $enrollment->id . '.pdf');
    }

    /**
     * Descarga o muestra el certificado de notas.
     */
    public function grades(Enrollment $enrollment, CertificateService $certificateService)
    {
        $this->authorize('viewCertificate', $enrollment);

        $pdf = $certificateService->generateGradesCertificate($enrollment);
        return $pdf->stream('certificado-notas-' . $enrollment->id . '.pdf');
    }
}
