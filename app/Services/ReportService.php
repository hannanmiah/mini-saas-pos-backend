<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Carbon;

class ReportService
{
    public function getDailySales(int $tenantId, string $date)
    {
        $start = Carbon::parse($date)->startOfDay();
        $end = Carbon::parse($date)->endOfDay();

        $data = Order::query()
            ->where('tenant_id', $tenantId) // Explicitly set tenant_id since this might run in a job without global scope context from request
            ->whereBetween('created_at', [$start, $end])
            ->where('status', '!=', 'cancelled')
            ->selectRaw('COUNT(*) as total_orders, SUM(total_amount) as total_sales, SUM(tax_amount) as total_tax')
            ->first();

        return [
            'date' => $date,
            'total_orders' => $data->total_orders ?? 0,
            'total_sales' => (float) ($data->total_sales ?? 0),
            'total_tax' => (float) ($data->total_tax ?? 0),
        ];
    }
}
