<?php
namespace App\Observers;

use App\Models\PeriodResult;
use Illuminate\Support\Facades\Log;

class PeriodResultObserver
{
    public function updated(PeriodResult $periodResult): void
    {
        Log::info('PeriodResult updated: invalidating dependent results.', ['id' => $periodResult->id]);
        $this->invalidateDependentResults($periodResult, 'update');
    }

    public function deleted(PeriodResult $periodResult): void
    {
        Log::info('PeriodResult deleted: invalidating dependent results.', ['id' => $periodResult->id]);
        $this->invalidateDependentResults($periodResult, 'deletion');
    }

    private function invalidateDependentResults(PeriodResult $periodResult, string $cause): void
    {
        // Invalidate FinalSubjectResult for this enrollment + course subject
        $finalSubjectResult = \App\Models\FinalSubjectResult::where('enrollment_id', $periodResult->enrollment_id)
            ->where('course_subject_id', $periodResult->course_subject_id)
            ->first();

        if ($finalSubjectResult) {
            $finalSubjectResult->delete();
            Log::info("FinalSubjectResult deleted due to PeriodResult {$cause}.", ['id' => $finalSubjectResult->id]);
        }

        // Invalidate FinalResult for this enrollment
        $finalResult = \App\Models\FinalResult::where('enrollment_id', $periodResult->enrollment_id)->first();
        if ($finalResult) {
            $finalResult->delete();
            Log::info("FinalResult deleted due to PeriodResult {$cause}.", ['id' => $finalResult->id]);
        }
    }
}
