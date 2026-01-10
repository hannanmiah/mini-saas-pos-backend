<?php

use App\Models\Customer;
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

describe('index', function () {
    test('can list customers for their tenant', function () {
        $customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);
        Customer::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->getJson('/api/customers');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $customer->id);

        // assert data is paginated
        $response->assertJsonStructure([
            'data',
            'links',
            'meta',
        ]);
    });

    test('data integrity - customers belong to tenant', function () {
        $customers = Customer::factory(3)->create(['tenant_id' => $this->tenant->id]);
        Customer::factory(5)->create();

        $response = actingAs($this->user)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->getJson('/api/customers');

        $response->assertStatus(200);
        // assert three customers are returned
        $this->assertCount(3, $response->json('data'));
        // assert all returned customers belong to the tenant
        foreach ($response->json('data') as $customerData) {
            $this->assertTrue($customers->pluck('id')->contains($customerData['id']));
        }
    });

    test('inactive tenants cannot access customers', function () {
        $inactiveTenant = Tenant::factory()->create(['activated_at' => null]);
        $inactiveUser = User::factory()->create([
            'tenant_id' => $inactiveTenant->id,
            'role' => 'owner',
        ]);

        $response = actingAs($inactiveUser)
            ->withHeader('X-Tenant-ID', $inactiveTenant->id)
            ->getJson('/api/customers');

        $response->assertStatus(403);
    });

});

describe('create', function () {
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

    test('staff can not create a customer', function () {
        $staffUser = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'role' => 'staff',
        ]);

        $data = [
            'name' => 'Jane Doe',
            'email' => 'john@email.com',
            'phone' => '0987654321',
            'address' => '456 Main St',
        ];
        $response = actingAs($staffUser)
            ->withHeader('X-Tenant-ID', $this->tenant->id)
            ->postJson('/api/customers', $data);
        $response->assertStatus(403);
    });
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