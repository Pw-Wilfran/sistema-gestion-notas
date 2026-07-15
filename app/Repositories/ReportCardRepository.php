<?php

namespace App\Repositories;

use App\Models\ReportCard;
use App\Enums\ReportType;

class ReportCardRepository
{
    public function updateOrCreate(array $criteria, array $data): ReportCard
    {
        return ReportCard::updateOrCreate($criteria, $data);
    }

    public function findByEnrollmentAndPeriod(int $enrollmentId, ?int $periodId, ReportType $type): ?ReportCard
    {
        return ReportCard::where('enrollment_id', $enrollmentId)
            ->where('period_id', $periodId)
            ->where('report_type', $type->value)
            ->first();
    }
}
