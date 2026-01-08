<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

use App\Services\ReportService;



class ReportController extends Controller

{

    public function __construct(protected ReportService $reportService) {}



    public function dailySales(Request $request): JsonResponse

    {

        $tenant = $request->attributes->get('tenant'); // Get tenant from middleware

        $date = $request->input('date', now()->toDateString());



        $data = $this->reportService->getDailySales($tenant->id, $date);



        return response()->json($data);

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