<?php

use App\Jobs\SendDailySalesReports;
use App\Mail\DailySalesReport;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Support\Facades\Mail;

test('it sends daily sales reports to tenant owners', function () {
    Mail::fake();

    $tenant = Tenant::factory()->create(['is_active' => true]);
    $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'owner']);
    $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff']);

    // Create an order for the specific date
    Order::factory()->create([
        'tenant_id' => $tenant->id,
        'total_amount' => 100,
    ]);

    // Mock time to be the next day so 'yesterday' is our target date
    $this->travelTo(now()->addDay()->setHour(8));

    (new SendDailySalesReports)->handle(app(ReportService::class));

    Mail::assertSent(DailySalesReport::class, function ($mail) use ($owner) {
        return $mail->hasTo($owner->email) &&
               $mail->reportData['total_sales'] == 100;
    });

    Mail::assertNotSent(DailySalesReport::class, function ($mail) use ($staff) {
        return $mail->hasTo($staff->email);
    });
});
