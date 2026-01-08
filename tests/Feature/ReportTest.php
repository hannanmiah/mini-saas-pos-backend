<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create();
    $this->user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'owner',
    ]);
});

test('daily sales report is accurate', function () {
    $date = '2026-01-01';
    // Create an order for the specific date
    $order = Order::factory()->create([
        'tenant_id' => $this->tenant->id,
        'created_at' => $date . ' 12:00:00',
        'total_amount' => 100,
        'tax_amount' => 10,
    ]);

    // Create an order for another day (should be excluded)
    Order::factory()->create([
        'tenant_id' => $this->tenant->id,
        'created_at' => '2026-01-02 12:00:00',
        'total_amount' => 50,
    ]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson('/api/reports/daily-sales?date=' . $date);

    $response->assertStatus(200)
        ->assertJson([
            'total_orders' => 1,
            'total_sales' => 100,
            'total_tax' => 10,
        ]);
});

test('top products report returns best sellers', function () {
    $date = '2026-01-01';
    $product1 = Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Top 1']);
    $product2 = Product::factory()->create(['tenant_id' => $this->tenant->id, 'name' => 'Top 2']);

    // Order with 10 of Product 1
    $order1 = Order::factory()->create(['tenant_id' => $this->tenant->id, 'created_at' => $date . ' 10:00:00']);
    OrderItem::factory()->create(['order_id' => $order1->id, 'product_id' => $product1->id, 'quantity' => 10, 'unit_price' => 10, 'total_price' => 100]);

    // Order with 5 of Product 2
    $order2 = Order::factory()->create(['tenant_id' => $this->tenant->id, 'created_at' => $date . ' 11:00:00']);
    OrderItem::factory()->create(['order_id' => $order2->id, 'product_id' => $product2->id, 'quantity' => 5, 'unit_price' => 10, 'total_price' => 50]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson("/api/reports/top-products?start_date={$date}&end_date={$date}");

    $response->assertStatus(200)
        ->assertJsonPath('data.0.id', $product1->id)
        ->assertJsonPath('data.1.id', $product2->id);
});

test('low stock report lists products correctly', function () {
    $lowStock = Product::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 2,
        'low_stock_threshold' => 5,
    ]);

    $normalStock = Product::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 10,
        'low_stock_threshold' => 5,
    ]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson('/api/reports/low-stock');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $lowStock->id);
});