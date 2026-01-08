<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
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



            $tenant = $request->attributes->get('tenant');



            $startDate = $request->input('start_date', now()->subDays(30)->toDateString());



            $endDate = $request->input('end_date', now()->toDateString());



    



            $products = $this->reportService->getTopProducts($tenant->id, $startDate, $endDate);



    



            return ProductResource::collection($products);



        }



    



        public function lowStock(Request $request): AnonymousResourceCollection



        {



            $tenant = $request->attributes->get('tenant');



    



            $products = $this->reportService->getLowStockProducts($tenant->id);



    



            return ProductResource::collection($products);



        }



    }



    