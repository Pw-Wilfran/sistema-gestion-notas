<?php

namespace App\DTOs;

use App\Models\Institution;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\FinalResult;
use App\Models\AcademicYear;
use App\Models\GradingSystem;
use Illuminate\Support\Collection;

class ReportCardData
{
    public function __construct(
        public Institution $institution,
        public Enrollment $enrollment,
        public ?Period $period,
        public string $reportType,
        public Collection $grades, // PeriodResult or FinalSubjectResult
        public Collection $observations,
        public ?Collection $signatures,
        public ?float $groupAverage,
        public array $attendance,
        public ?FinalResult $finalResult,
        public ?AcademicYear $academicYear,
        public Collection $recoveries,
        public array $subjectAttendance,
        public ?GradingSystem $gradingSystem,
        public Collection $academicAssignments,
        public int $totalStudentsInSection,
    ) {
    }
}
