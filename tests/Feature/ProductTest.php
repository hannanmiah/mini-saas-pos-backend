<?php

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
});

test('can list products for their tenant', function () {
    $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);
    $otherProduct = Product::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson('/api/products');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $product->id);
});

test('can create a product', function () {
    $data = [
        'name' => 'Test Product',
        'sku' => 'SKU-001',
        'price' => 99.99,
        'stock_quantity' => 50,
        'low_stock_threshold' => 10,
    ];

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->postJson('/api/products', $data);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'Test Product');

    $this->assertDatabaseHas('products', [
        'name' => 'Test Product',
        'sku' => 'SKU-001',
        'tenant_id' => $this->tenant->id,
    ]);
});

test('cannot access product from another tenant', function () {
    $otherTenant = Tenant::factory()->create();
    $product = Product::factory()->create(['tenant_id' => $otherTenant->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson("/api/products/{$product->id}");

    $response->assertStatus(404);
});

test('can update a product', function () {
    $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->putJson("/api/products/{$product->id}", [
            'name' => 'Updated Product',
            'sku' => $product->sku,
            'price' => 149.99,
            'stock_quantity' => 75,
            'low_stock_threshold' => 15,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated Product');

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'name' => 'Updated Product',
    ]);
});

test('can delete a product', function () {
    $product = Product::factory()->create(['tenant_id' => $this->tenant->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->deleteJson("/api/products/{$product->id}");

    $response->assertStatus(204);
    $this->assertDatabaseMissing('products', [
        'id' => $product->id,
    ]);
});

test('shows low stock indicator', function () {
    $lowStockProduct = Product::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 5,
        'low_stock_threshold' => 10,
    ]);

    $normalStockProduct = Product::factory()->create([
        'tenant_id' => $this->tenant->id,
        'stock_quantity' => 20,
        'low_stock_threshold' => 10,
    ]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson('/api/products');

    $response->assertStatus(200);
    $products = $response->json('data');

    $lowStock = collect($products)->firstWhere('id', $lowStockProduct->id);
    $normalStock = collect($products)->firstWhere('id', $normalStockProduct->id);

    expect($lowStock['is_low_stock'])->toBeTrue();
    expect($normalStock['is_low_stock'])->toBeFalse();
});
