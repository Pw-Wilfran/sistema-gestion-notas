<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Enrollment;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    /**
     * Genera el certificado de matrícula para un estudiante.
     *
     * @param Enrollment $enrollment
     * @return \Barryvdh\DomPDF\PDF
     */
    public function generateEnrollmentCertificate(Enrollment $enrollment)
    {
        // Cargamos todas las relaciones necesarias para el certificado
        $enrollment->load([
            'student.user',
            'section.course',
            'academicYear.institution',
        ]);

        $institution = $enrollment->academicYear->institution;
        $logoBase64 = $this->getLogoBase64($institution);

        $data = [
            'enrollment'  => $enrollment,
            'student'     => $enrollment->student,
            'course'      => $enrollment->section->course,
            'section'     => $enrollment->section,
            'year'        => $enrollment->academicYear,
            'institution' => $institution,
            'logoBase64'  => $logoBase64,
            'date'        => now(),
        ];

        return Pdf::loadView('certificates.student-enrollment', $data)
                  ->setPaper('letter', 'portrait');
    }

    /**
     * Genera el certificado de notas (calificaciones finales) para un estudiante.
     *
     * @param Enrollment $enrollment
     * @return \Barryvdh\DomPDF\PDF
     */
    public function generateGradesCertificate(Enrollment $enrollment)
    {
        // Cargamos todas las relaciones necesarias para el certificado de notas
        $enrollment->load([
            'student.user',
            'section.course',
            'academicYear.institution',
            'academicYear.gradingSystem.gradingScales',
            'finalSubjectResults.courseSubject.subject.area',
            'finalSubjectResults.gradingScale',
            'finalResult.gradingScale'
        ]);

        $institution = $enrollment->academicYear->institution;
        $logoBase64 = $this->getLogoBase64($institution);

        if (!$enrollment->finalResult) {
            throw ValidationException::withMessages([
                'enrollment_id' => 'No se puede emitir el certificado de calificaciones finales porque el estudiante aún no cuenta con un resultado final consolidado.',
            ]);
        }

        // Agrupar los resultados por área
        $results = $enrollment->finalSubjectResults;
        $gradingScales = $enrollment->academicYear->gradingSystem ? $enrollment->academicYear->gradingSystem->gradingScales : collect();
        
        $areas = [];
        foreach ($results as $result) {
            $courseSubject = $result->courseSubject;
            if (!$courseSubject || !$courseSubject->subject) {
                continue;
            }
            
            // Asignar escala dinámicamente si falta
            if (!$result->gradingScale && $result->final_average !== null && $gradingScales->isNotEmpty()) {
                // Redondear a 1 decimal para que coincida con los rangos definidos (ej. 3.90 a 4.00)
                $rounded_average = round((float) $result->final_average, 1);
                $result->gradingScale = $gradingScales->first(function($scale) use ($rounded_average) {
                    return $rounded_average >= (float) $scale->min_score && $rounded_average <= (float) $scale->max_score;
                });
            }

            $subject = $courseSubject->subject;
            $area = $subject->area;
            $areaId = $area ? $area->id : 0;
            
            if (!isset($areas[$areaId])) {
                $areas[$areaId] = [
                    'area' => $area,
                    'subjects' => []
                ];
            }
            
            $areas[$areaId]['subjects'][] = [
                'subject' => $subject,
                'courseSubject' => $courseSubject,
                'result' => $result
            ];
        }

        $data = [
            'enrollment'  => $enrollment,
            'student'     => $enrollment->student,
            'course'      => $enrollment->section->course,
            'section'     => $enrollment->section,
            'year'        => $enrollment->academicYear,
            'institution' => $institution,
            'logoBase64'  => $logoBase64,
            'areas'       => $areas,
            'finalResult' => $enrollment->finalResult,
            'date'        => now(),
        ];

        return Pdf::loadView('certificates.student-grades', $data)
                  ->setPaper('letter', 'portrait');
    }

    /**
     * Obtiene la imagen del logo en base64 para embeberla en el PDF.
     */
    private function getLogoBase64($institution)
    {
        if (empty($institution) || empty($institution->logo_url)) {
            return null;
        }

        $cacheKey = 'institution_logo_base64_' . md5($institution->logo_url);
        
        return \Illuminate\Support\Facades\Cache::remember($cacheKey, now()->addHours(24), function () use ($institution) {
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(5)->get($institution->logo_url);
                if ($response->successful()) {
                    $mimeType = $response->header('Content-Type') ?? 'image/jpeg';
                    return 'data:' . $mimeType . ';base64,' . base64_encode($response->body());
                }
            } catch (\Exception $e) {
                // Si falla la descarga, retorna null
            }
            return null;
        });
    }
}
