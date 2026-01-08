<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function dailySales(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $date = $request->input('date', now()->toDateString());

        $data = Order::query()
            ->forTenant($tenant->id)
            ->whereDate('created_at', $date)
            ->where('status', '!=', 'cancelled')
            ->selectRaw('COUNT(*) as total_orders, SUM(total_amount) as total_sales, SUM(tax_amount) as total_tax')
            ->first();

        return response()->json([
            'date' => $date,
            'total_orders' => $data->total_orders ?? 0,
            'total_sales' => (float) ($data->total_sales ?? 0),
            'total_tax' => (float) ($data->total_tax ?? 0),
        ]);
    }

    public function topProducts(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());

        $products = Product::query()
            ->forTenant($tenant->id)
            ->withSum('orderItems as total_quantity', 'quantity')
            ->withSum('orderItems as total_revenue', 'total_price')
            ->whereHas('orderItems', function ($query) use ($startDate, $endDate) {
                $query->whereHas('order', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('created_at', [$startDate, $endDate])
                        ->where('status', '!=', 'cancelled');
                });
            })
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        return ProductResource::collection($products);
    }

    public function lowStock(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');

        $products = Product::query()
            ->forTenant($tenant->id)
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->get();

        return ProductResource::collection($products);
    }
}
