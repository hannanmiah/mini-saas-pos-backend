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

    // Create an order for yesterday
    Order::factory()->create([
        'tenant_id' => $tenant->id,
        'created_at' => now()->subDay()->startOfDay()->addHour(),
        'total_amount' => 100,
    ]);

    (new SendDailySalesReports)->handle(app(\App\Services\ReportService::class));

    Mail::assertSent(DailySalesReport::class, function ($mail) use ($owner) {
        return $mail->hasTo($owner->email) &&
               $mail->reportData['total_sales'] == 100;
    });

    Mail::assertNotSent(DailySalesReport::class, function ($mail) use ($staff) {
        return $mail->hasTo($staff->email);
    });
});
