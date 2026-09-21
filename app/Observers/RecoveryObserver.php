<?php
namespace App\Observers;

use App\Models\Recovery;
use Illuminate\Support\Facades\Log;

class RecoveryObserver
{
    public function updated(Recovery $recovery)
    {
        Log::info('Recovery updated: invalidating dependent results.', ['id' => $recovery->id]);

        $courseSubjectId = $recovery->assignment?->course_subject_id;
        if (!$courseSubjectId) {
            return;
        }

        // Recovery affects PeriodResult, which invalidates FinalSubjectResult and FinalResult
        // So first get the PeriodResult it's linked to, then invalidate
        $periodResult = \App\Models\PeriodResult::where('enrollment_id', $recovery->enrollment_id)
            ->where('period_id', $recovery->period_id)
            ->where('course_subject_id', $courseSubjectId)
            ->first();

        if ($periodResult) {
            // Reuse the same invalidation as PeriodResult updated
            $finalSubjectResult = \App\Models\FinalSubjectResult::where('enrollment_id', $recovery->enrollment_id)
                ->where('course_subject_id', $courseSubjectId)
                ->first();
            if ($finalSubjectResult) {
                $finalSubjectResult->delete();
                Log::info('FinalSubjectResult deleted due to Recovery update.', ['id' => $finalSubjectResult->id]);
            }

            $finalResult = \App\Models\FinalResult::where('enrollment_id', $recovery->enrollment_id)->first();
            if ($finalResult) {
                $finalResult->delete();
                Log::info('FinalResult deleted due to Recovery update.', ['id' => $finalResult->id]);
            }
        }
    }
}
