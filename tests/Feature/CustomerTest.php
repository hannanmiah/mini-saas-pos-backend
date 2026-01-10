<?php

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->tenant = Tenant::factory()->create(['activated_at' => now()]);
    $this->user = User::factory()->create([
        'tenant_id' => $this->tenant->id,
        'role' => 'staff',
    ]);
});

test('can list customers for their tenant', function () {
    $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
    Customer::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson('/api/customers');

    $response->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $customer->id);
});

test('can create a customer', function () {
    $data = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '1234567890',
        'address' => '123 Main St',
    ];

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->postJson('/api/customers', $data);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'John Doe');

    $this->assertDatabaseHas('customers', [
        'email' => 'john@example.com',
        'tenant_id' => $this->tenant->id,
    ]);
});

test('cannot access customer from another tenant', function () {
    $otherTenant = Tenant::factory()->create();
    $customer = Customer::factory()->create(['tenant_id' => $otherTenant->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->getJson("/api/customers/{$customer->id}");

    $response->assertStatus(404);
});

test('can update a customer', function () {
    $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->putJson("/api/customers/{$customer->id}", [
            'name' => 'Jane Doe',
            'email' => $customer->email,
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Jane Doe');
});

test('can delete a customer', function () {
    $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);

    $response = actingAs($this->user)
        ->withHeader('X-Tenant-ID', $this->tenant->id)
        ->deleteJson("/api/customers/{$customer->id}");

    $response->assertStatus(204);
    $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
});