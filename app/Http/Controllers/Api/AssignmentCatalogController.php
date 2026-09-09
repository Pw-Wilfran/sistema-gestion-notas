<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\CourseSubject;
use App\Models\RotationGroup;
use App\Models\Section;
use App\Models\Teacher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Endpoint único de catálogos pre-filtrados por año académico.
 * Reemplaza 4 peticiones HTTP independientes desde Angular por 1 sola llamada.
 *
 * GET /academic-years/{yearId}/assignment-catalogs
 */
class AssignmentCatalogController extends Controller
{
    public function index(Request $request, int $yearId): JsonResponse
    {
        $user = $request->user();
        $academicYear = AcademicYear::find($yearId);

        if (!$academicYear || ($user && $user->institution_id !== null && $academicYear->institution_id !== $user->institution_id)) {
            abort(404, 'Año académico no encontrado.');
        }

        // ── Secciones activas del año ─────────────────────────────────────────
        $sections = Section::where('academic_year_id', $yearId)
            ->where('is_active', true)
            ->with('course:id,name')
            ->select('id', 'name', 'course_id', 'shift', 'academic_program')
            ->orderBy('name')
            ->get()
            ->map(fn ($s) => [
                'id'               => $s->id,
                'name'             => $s->name,
                'course_id'        => $s->course_id,
                'course_name'      => $s->course?->name,
                'shift'            => $s->shift,
                'academic_program' => $s->academic_program,
            ]);

        // ── Docentes activos ──────────────────────────────────────────────────
        $teachers = Teacher::where('is_active', true)
            ->with('user:id,first_name,last_name')
            ->select('id', 'user_id', 'document')
            ->get()
            ->map(fn ($t) => [
                'id'       => $t->id,
                'name'     => $t->user
                    ? trim($t->user->first_name . ' ' . $t->user->last_name)
                    : 'Sin nombre',
                'document' => $t->document,
            ])
            ->sortBy('name')
            ->values();

        // ── Materias de grado activas — todas las del sistema ─────────────────
        // Angular filtra localmente por course_id con computed()
        $courseSubjects = CourseSubject::where('is_active', true)
            ->with([
                'subject:id,name,code',
                'course:id,name',
            ])
            ->select('id', 'course_id', 'subject_id', 'weekly_hours', 'annual_hours', 'passing_score')
            ->get()
            ->map(fn ($cs) => [
                'id'           => $cs->id,
                'course_id'    => $cs->course_id,
                'course_name'  => $cs->course?->name,
                'subject_id'   => $cs->subject_id,
                'subject_name' => $cs->subject?->name,
                'subject_code' => $cs->subject?->code,
                'weekly_hours' => $cs->weekly_hours,
                'annual_hours' => $cs->annual_hours,
                'passing_score'=> $cs->passing_score,
            ])
            ->sortBy('subject_name')
            ->values();

        // ── Grupos de rotación del año ────────────────────────────────────────
        $rotationGroups = RotationGroup::whereHas('section', function ($query) use ($yearId) {
                $query->where('academic_year_id', $yearId);
            })
            ->where('is_active', true)
            ->select('id', 'section_id', 'name', 'description')
            ->orderBy('name')
            ->get()
            ->map(fn ($rg) => [
                'id'          => $rg->id,
                'section_id'  => $rg->section_id,
                'name'        => $rg->name,
                'description' => $rg->description,]);
        return response()->json([
            'academic_year_id' => $yearId,
            'sections'         => $sections,
            'teachers'         => $teachers,
            'course_subjects'  => $courseSubjects,
            'rotation_groups'  => $rotationGroups,
        ]);
    }
}
