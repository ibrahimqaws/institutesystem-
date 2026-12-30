<?php

namespace App\Providers;

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Payroll;
use App\Observers\FinancialAuditObserver;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        // تدقيق العمليات المالية
        Payment::observe(FinancialAuditObserver::class);
        Payroll::observe(FinancialAuditObserver::class);
        Expense::observe(FinancialAuditObserver::class);
    }
}
