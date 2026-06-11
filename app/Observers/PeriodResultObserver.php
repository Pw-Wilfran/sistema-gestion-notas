<?php
namespace App\Observers;

use App\Models\PeriodResult;
use Illuminate\Support\Facades\Log;

class PeriodResultObserver
{
    public function updated(PeriodResult $periodResult)
    {
        Log::info('PeriodResult updated: invalidating dependent results.', ['id' => $periodResult->id]);

        // Invalidate FinalSubjectResult for this enrollment + course subject
        $finalSubjectResult = \App\Models\FinalSubjectResult::where('enrollment_id', $periodResult->enrollment_id)
            ->where('course_subject_id', $periodResult->course_subject_id)
            ->first();

        if ($finalSubjectResult) {
            $finalSubjectResult->delete();
            Log::info('FinalSubjectResult deleted due to PeriodResult update.', ['id' => $finalSubjectResult->id]);
        }

        // Invalidate FinalResult for this enrollment
        $finalResult = \App\Models\FinalResult::where('enrollment_id', $periodResult->enrollment_id)->first();
        if ($finalResult) {
            $finalResult->delete();
            Log::info('FinalResult deleted due to PeriodResult update.', ['id' => $finalResult->id]);
        }
    }
}
