<?php

namespace App\DTOs;

use App\Enums\ReportType;
use Illuminate\Support\Collection;

class ReportCardData
{
    public function __construct(
        public ReportType $reportType,
        public object $institution,
        public object $student,
        public object $section,
        public object $academicYear,
        public Collection $periods, // Collection of ['id' => int, 'name' => string]
        public Collection $subjects, // Collection of SubjectReportRow
        public object $summary,
        public Collection $gradingScales,
        public string $generalObservation = '',
        public ?string $logoBase64 = null,
        public array $signatures = [],
        public ?object $discipline = null
    ) {}
}
