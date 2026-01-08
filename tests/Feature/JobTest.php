<?php

use App\Jobs\SendDailySalesReports;
use App\Mail\DailySalesReport;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('it sends daily sales reports to tenant owners', function () {
    Mail::fake();

    $tenant = Tenant::factory()->create(['is_active' => true]);
    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'owner']);
    $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff']);

    $date = '2026-01-07';
    // Create an order for the specific date
    Order::factory()->create([
        'tenant_id' => $tenant->id,
        'created_at' => $date . ' 12:00:00',
        'total_amount' => 100,
    ]);

    // Mock time to be the next day so 'yesterday' is our target date
    $this->travelTo(\Illuminate\Support\Carbon::parse($date)->addDay()->setHour(8));

    (new SendDailySalesReports)->handle(app(\App\Services\ReportService::class));

    Mail::assertSent(DailySalesReport::class, function ($mail) use ($owner) {
        return $mail->hasTo($owner->email) &&
               $mail->reportData['total_sales'] == 100;
    });

    Mail::assertNotSent(DailySalesReport::class, function ($mail) use ($staff) {
        return $mail->hasTo($staff->email);
    });
});
