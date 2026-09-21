<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * DTO detallado para GET /assignments/{id}.
 * Incluye toda la información relevante para una vista de detalle.
 */
class AcademicAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var \App\Models\AcademicAssignment $this */
        $data = [
            'id' => $this->id,

            'teacher' => $this->when($this->relationLoaded('teacher') && $this->teacher, [
                'id'        => $this->teacher->id,
                'full_name' => trim($this->teacher->user->first_name . ' ' . $this->teacher->user->last_name),
                'document'  => $this->teacher->document,
            ]),

            'course' => $this->when($this->relationLoaded('courseSubject') && $this->courseSubject, [
                'id'   => $this->courseSubject->course?->id,
                'name' => $this->courseSubject->course?->name,
            ]),

            'subject' => $this->when($this->relationLoaded('courseSubject') && $this->courseSubject, [
                'id'   => $this->courseSubject->subject?->id,
                'name' => $this->courseSubject->subject?->name,
                'code' => $this->courseSubject->subject?->code,
            ]),

            'weekly_hours' => $this->when($this->relationLoaded('courseSubject') && $this->courseSubject, fn() => $this->courseSubject->weekly_hours),
            'annual_hours' => $this->when($this->relationLoaded('courseSubject') && $this->courseSubject, fn() => $this->courseSubject->annual_hours),

            'section' => $this->when($this->relationLoaded('section') && $this->section, [
                'id'   => $this->section->id,
                'name' => $this->section->name,
            ]),

            'academic_year' => $this->when($this->relationLoaded('academicYear') && $this->academicYear, [
                'id'   => $this->academicYear->id,
                'year' => $this->academicYear->year,
            ]),

            'grading_system' => $this->when(
                $this->relationLoaded('academicYear') && $this->academicYear,
                function () {
                    $gs = $this->academicYear->gradingSystem;

                    if (!$gs) {
                        return null;
                    }

                    return [
                        'id'             => $gs->id,
                        'name'           => $gs->name,
                        'min_score'      => (float) $gs->min_value,
                        'max_score'      => (float) $gs->max_value,
                        'passing_score'  => (float) $gs->passing_score,
                        'decimal_places' => (int) $gs->decimal_places,
                    ];
                }
            ),

            'rotation_group' => $this->when(
                $this->relationLoaded('rotationGroup'),
                $this->rotationGroup ? [
                    'id'   => $this->rotationGroup->id,
                    'name' => $this->rotationGroup->name,
                ] : null
            ),

            'is_active'  => $this->is_active,
        ];

        if ($this->relationLoaded('activities')) {
            $data['activities'] = ActivityResource::collection($this->activities);
        }

        if ($this->relationLoaded('academicYear') && $this->academicYear && $this->academicYear->relationLoaded('periods')) {
            $periods = $this->academicYear->periods;
            $currentPeriod = $periods->firstWhere('status', 'ACTIVE');

            if ($currentPeriod) {
                $data['current_period'] = [
                    'id' => $currentPeriod->id,
                    'name' => $currentPeriod->name,
                    'number' => $currentPeriod->number,
                    'status' => $currentPeriod->status,
                ];
            } else {
                $data['current_period'] = null;
            }

            // Get summary of activities grouped by period
            $activitySummary = \App\Models\Activity::forAssignment($this->id)
                ->active()
                ->selectRaw('period_id, SUM(percentage) as total_percentage, COUNT(*) as total_activities')
                ->groupBy('period_id')
                ->get()
                ->keyBy('period_id');

            $periodsData = [];
            foreach ($periods as $period) {
                $summary = $activitySummary->get($period->id);
                $periodsData[] = [
                    'id' => $period->id,
                    'name' => $period->name,
                    'activities' => $summary ? (int) $summary->total_activities : 0,
                    'percentage' => $summary ? (float) $summary->total_percentage : 0,
                    'status' => $period->status,
                ];
            }
            $data['periods'] = $periodsData;

            // Permissions
            $data['permissions'] = [
                'view'   => true,
                'update' => true,
            ];
        }

        if (isset($this->activities_count)) {
            $studentsCount = $this->getStudentsCount();
            $gradesRegistered = $this->grades_registered ?? 0;
            $gradesPending = ($studentsCount * $this->activities_count) - $gradesRegistered;

            $data['stats'] = [
                'students' => $studentsCount,
                'activities' => $this->activities_count,
                'grades_registered' => (int) $gradesRegistered,
                'grades_pending' => (int) max(0, $gradesPending),
                'average' => null, // O puede calcularse en el futuro
            ];
        }

        return $data;
    }
}
