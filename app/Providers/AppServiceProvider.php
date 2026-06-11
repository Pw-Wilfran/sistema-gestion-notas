<?php

namespace App\Providers;

use App\Models\PeriodResult;
use App\Models\Recovery;
use App\Observers\PeriodResultObserver;
use App\Observers\RecoveryObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        PeriodResult::observe(PeriodResultObserver::class);
        Recovery::observe(RecoveryObserver::class);
    }
}
