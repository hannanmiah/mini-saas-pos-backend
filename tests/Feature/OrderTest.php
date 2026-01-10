<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create(['activated_at' => now()]);
    $this->user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'owner',
    ]);
    $this->customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
});


describe('index',function (){
    test('can list orders for their tenant', function () {
        $order = Order::factory()->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
        ]);
        Order::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $order->id);

        // assert data is paginated
        $response->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
    });

    test('data integrity - orders belong to tenant', function () {
        $orders = Order::factory(3)->create(['tenant_id' => $this->tenant->id]);
        Order::factory(5)->create();

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->getJson('/api/orders');

        $response->assertStatus(200);
        // assert three orders are returned
        $this->assertCount(3, $response->json('data'));
        // assert all returned orders belong to the tenant
        foreach ($response->json('data') as $orderData) {
            $this->assertTrue($orders->pluck('id')->contains($orderData['id']));
        }
    });

    test('inactive tenants cannot access orders', function () {
        $inactiveTenant = Tenant::factory()->create(['activated_at' => null]);
        $inactiveUser = User::factory()->create([
            'tenant_id' => $inactiveTenant->id,
            'role' => 'owner',
        ]);

        $response = actingAs($inactiveUser)
            ->withHeader('X-Tenant-ID', $inactiveTenant->id)
            ->getJson('/api/orders');

        $response->assertStatus(403);
    });
});


describe('create', function () {
    test('can create an order with stock deduction', function () {
        $product1 = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price' => 50.00,
            'stock_quantity' => 20,
        ]);

        $product2 = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price' => 30.00,
            'stock_quantity' => 15,
        ]);

        $orderData = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $product1->id, 'quantity' => 3],
                ['product_id' => $product2->id, 'quantity' => 2],
            ],
        ];

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.total_amount', 210);

        $this->assertDatabaseHas('orders', [
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'total_amount' => 210.0,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product1->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product1->id,
            'stock_quantity' => 17, // 20 - 3
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product2->id,
            'stock_quantity' => 13, // 15 - 2
        ]);
    });

    test('staff can not create an order', function () {
        $staffUser = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'staff',
        ]);

        $product = Product::factory()->for($this->tenant)->create();

        $orderData = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ];

        $response = actingAs($staffUser)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(403);
    });

    test('cannot create order for customer from another tenant', function () {
        $otherTenant = Tenant::factory()->create();
        $otherCustomer = Customer::factory()->create(['tenant_id' => $otherTenant->id]);
        $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);

        $orderData = [
            'customer_id' => $otherCustomer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ];

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422);
    });

    test('can not create order with other tenant product', function () {
        $otherTenant = Tenant::factory()->create();
        $otherProduct = Product::factory()->create(['tenant_id' => $otherTenant->id]);

        $orderData = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $otherProduct->id, 'quantity' => 1],
            ],
        ];

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422);
    });

    test('cannot create order with insufficient stock', function () {
        $product = Product::factory()->create([
            'tenant_id' => $this->tenant->id,
            'price' => 50.00,
            'stock_quantity' => 5,
        ]);

        $orderData = [
            'customer_id' => $this->customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 10], // More than available
            ],
        ];

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(500);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 5, // Should remain unchanged
        ]);
    });

});

test('can cancel an order and restore stock', function () {
    $product = Product::factory()->create([
        'tenant_id' => $this->tenant->id,
        'price' => 50.00,
        'stock_quantity' => 20,
    ]);

    $order = Order::factory()->create([
        'tenant_id' => $this->tenant->id,
        'customer_id' => $this->customer->id,
        'user_id' => $this->user->id,
        'status' => 'pending',
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => 5,
        'unit_price' => $product->price,
        'total_price' => 250.00,
    ]);

    $product->update(['stock_quantity' => 15]); // Simulate stock deduction

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->postJson("/api/orders/{$order->id}/cancel");

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Order cancelled successfully');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'cancelled',
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'stock_quantity' => 20, // Restored: 15 + 5
    ]);
});

test('cannot cancel a non-pending order', function () {
    $order = Order::factory()->create([
        'tenant_id' => $this->tenant->id,
        'customer_id' => $this->customer->id,
        'status' => 'paid',
    ]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->postJson("/api/orders/{$order->id}/cancel");

    $response->assertStatus(403);
});

test('can mark order as paid', function () {
    $order = Order::factory()->create([
        'tenant_id' => $this->tenant->id,
        'customer_id' => $this->customer->id,
        'status' => 'pending',
    ]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->postJson("/api/orders/{$order->id}/mark-as-paid");

    $response->assertStatus(200)
        ->assertJsonPath('message', 'Order marked as paid');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => 'paid',
    ]);
});

test('uses transaction to prevent partial stock deduction', function () {
    $product1 = Product::factory()->create([
        'tenant_id' => $this->tenant->id,
        'price' => 50.00,
        'stock_quantity' => 10,
    ]);

    $product2 = Product::factory()->create([
        'tenant_id' => $this->tenant->id,
        'price' => 30.00,
        'stock_quantity' => 5,
    ]);

    $orderData = [
        'customer_id' => $this->customer->id,
        'items' => [
            ['product_id' => $product1->id, 'quantity' => 5],
            ['product_id' => $product2->id, 'quantity' => 10], // More than available
        ],
    ];

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->postJson('/api/orders', $orderData);

    $response->assertStatus(500);

    $this->assertDatabaseHas('products', [
        'id' => $product1->id,
        'stock_quantity' => 10, // Should remain unchanged due to transaction rollback
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $product2->id,
        'stock_quantity' => 5, // Should also remain unchanged
    ]);

    $this->assertDatabaseMissing('order_items', [
        'product_id' => $product1->id,
    ]);
});
