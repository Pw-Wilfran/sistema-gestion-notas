<?php

namespace App\DTOs;

class SubjectReportRow
{
    public function __construct(
        public int $subjectId,
        public string $subjectName,
        public string $teacherName,
        public array $scores, // [period_id => score]
        public ?float $finalScore = null,
        public int $absences = 0,
        public string $observation = '',
        public ?string $performanceLevel = null
    ) {}
}
