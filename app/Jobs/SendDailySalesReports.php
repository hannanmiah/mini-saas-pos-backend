<?php

namespace App\Jobs;

use App\Mail\DailySalesReport;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendDailySalesReports implements ShouldQueue
{
    use Queueable;

    public function handle(ReportService $reportService): void
    {
        $tenants = Tenant::where('is_active', true)->get();
        $date = now()->subDay()->toDateString(); // Report for yesterday

        foreach ($tenants as $tenant) {
            $reportData = $reportService->getDailySales($tenant->id, $date);

            // Find owners
            $owners = User::where('tenant_id', $tenant->id)
                ->where('role', 'owner')
                ->get();

            foreach ($owners as $owner) {
                Mail::to($owner->email)->send(new DailySalesReport($reportData));
            }
        }
    }
}