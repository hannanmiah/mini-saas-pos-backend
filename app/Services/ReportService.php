<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function getDailySales(int $tenantId, string $date): array
    {
        $start = Carbon::parse($date)->startOfDay();
        $end = Carbon::parse($date)->endOfDay();

        $data = Order::query()
            ->where('tenant_id', $tenantId)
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

    public function getTopProducts(int $tenantId, string $startDate, string $endDate): Collection
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        return Product::query()
            ->where('tenant_id', $tenantId)
            ->withSum(['orderItems as total_quantity' => function ($query) use ($start, $end) {
                $query->whereHas('order', function ($q) use ($start, $end) {
                    $q->whereBetween('created_at', [$start, $end])
                        ->where('status', '!=', 'cancelled');
                });
            }], 'quantity')
            ->withSum(['orderItems as total_revenue' => function ($query) use ($start, $end) {
                $query->whereHas('order', function ($q) use ($start, $end) {
                    $q->whereBetween('created_at', [$start, $end])
                        ->where('status', '!=', 'cancelled');
                });
            }], 'total_price')
            ->whereHas('orderItems', function ($query) use ($start, $end) {
                $query->whereHas('order', function ($q) use ($start, $end) {
                    $q->whereBetween('created_at', [$start, $end])
                        ->where('status', '!=', 'cancelled');
                });
            })
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();
    }

    public function getLowStockProducts(int $tenantId): Collection
    {
        return Product::query()
            ->where('tenant_id', $tenantId)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->get();
    }
}
