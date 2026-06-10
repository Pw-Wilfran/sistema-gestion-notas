<?php

namespace App\DTOs;

use App\Models\Institution;
use App\Models\Enrollment;
use App\Models\Period;
use App\Models\User;
use Illuminate\Support\Collection;

class ReportCardData
{
    public function __construct(
        public Institution $institution,
        public Enrollment $enrollment,
        public ?Period $period,
        public string $reportType,
        public Collection $grades,
        public Collection $observations,
        public ?Collection $signatures,
        public ?float $groupAverage,
    ) {
    }
}
