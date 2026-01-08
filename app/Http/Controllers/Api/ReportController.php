<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReportController extends Controller
{
    public function dailySales(Request $request): JsonResponse
    {
        $date = $request->input('date', now()->toDateString());
        $start = \Illuminate\Support\Carbon::parse($date)->startOfDay();
        $end = \Illuminate\Support\Carbon::parse($date)->endOfDay();

        $data = Order::query()
            ->whereBetween('created_at', [$start, $end])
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

    public function topProducts(Request $request): AnonymousResourceCollection
    {
        $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', now()->toDateString());
        $start = \Illuminate\Support\Carbon::parse($startDate)->startOfDay();
        $end = \Illuminate\Support\Carbon::parse($endDate)->endOfDay();

        $products = Product::query()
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

        return ProductResource::collection($products);
    }

    public function lowStock(Request $request): AnonymousResourceCollection
    {
        $products = Product::query()
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->orderBy('stock_quantity')
            ->get();

        return ProductResource::collection($products);
    }
}