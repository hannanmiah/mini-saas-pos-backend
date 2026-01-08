<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');

        $orders = Order::query()
            ->forTenant($tenant->id)
            ->with(['customer', 'items.product'])
            ->paginate(15);

        return OrderResource::collection($orders)->response();
    }

    public function store(OrderRequest $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');

        $this->authorize('create', Order::class);

        return DB::transaction(function () use ($request, $tenant) {
            $order = Order::query()->create([
                'tenant_id' => $tenant->id,
                'customer_id' => $request->validated('customer_id'),
                'user_id' => $request->user()->id,
                'order_number' => 'ORD-'.time().rand(1000, 9999),
                'status' => 'pending',
                'tax_amount' => $request->validated('tax_amount', 0),
                'discount_amount' => $request->validated('discount_amount', 0),
                'notes' => $request->validated('notes'),
            ]);

            $totalAmount = 0;

            foreach ($request->validated('items') as $item) {
                $product = Product::query()
                    ->forTenant($tenant->id)
                    ->findOrFail($item['product_id']);

                if ($product->stock_quantity < $item['quantity']) {
                    throw new \Exception("Insufficient stock for product: {$product->name}. Available: {$product->stock_quantity}, Required: {$item['quantity']}");
                }

                $product->decrement('stock_quantity', $item['quantity']);

                $totalPrice = $item['quantity'] * $product->price;

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                    'total_price' => $totalPrice,
                ]);

                $totalAmount += $totalPrice;
            }

            $order->update([
                'total_amount' => $totalAmount,
            ]);

            return (new OrderResource($order->load('items.product', 'customer')))
                ->response()
                ->setStatusCode(201);
        });
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->authorize('view', $order);

        $order->load(['items.product', 'customer', 'user']);

        return new OrderResource($order);
    }

    public function update(OrderRequest $request, Order $order): OrderResource
    {
        $this->authorize('update', $order);

        $order->update($request->validated());

        return new OrderResource($order->load('items.product', 'customer'));
    }

    public function destroy(Order $order): JsonResponse
    {
        $this->authorize('delete', $order);

        $order->delete();

        return response()->json(null, 204);
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Only pending orders can be cancelled'], 422);
        }

        return DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $item->product->increment('stock_quantity', $item->quantity);
            }

            $order->update(['status' => 'cancelled']);

            return response()->json(['message' => 'Order cancelled successfully']);
        });
    }

    public function markAsPaid(Request $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order);

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Only pending orders can be marked as paid'], 422);
        }

        $order->update(['status' => 'paid']);

        return response()->json(['message' => 'Order marked as paid']);
    }
}
