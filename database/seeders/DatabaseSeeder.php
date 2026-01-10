<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme Corporation',
            'slug' => 'acme-corp',
            'email' => 'contact@acme.com',
            'phone' => '+1234567890',
            'address' => '123 Business St, City, Country',
            'activated_at' => now(),
        ]);

        $owner = User::query()->create([
            'name' => 'John Owner',
            'email' => 'owner@acme.com',
            'password' => bcrypt('password'),
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);

        $staff = User::query()->create([
            'name' => 'Jane Staff',
            'email' => 'staff@acme.com',
            'password' => bcrypt('password'),
            'tenant_id' => $tenant->id,
            'role' => 'staff',
        ]);

        Customer::factory(5)->create(['tenant_id' => $tenant->id]);

        Product::factory(10)->create(['tenant_id' => $tenant->id]);

        $customers = Customer::query()->where('tenant_id', $tenant->id)->get();
        $products = Product::query()->where('tenant_id', $tenant->id)->get();

        foreach (range(1, 5) as $i) {
            $order = Order::query()->create([
                'tenant_id' => $tenant->id,
                'customer_id' => $customers->random()->id,
                'user_id' => $owner->id,
                'order_number' => 'ORD-'.time().rand(1000, 9999),
                'status' => ['pending', 'paid', 'cancelled'][array_rand(['pending', 'paid', 'cancelled'])],
                'total_amount' => 0,
                'tax_amount' => 0,
                'discount_amount' => 0,
            ]);

            $totalAmount = 0;
            $selectedProducts = $products->random(rand(1, 3));

            foreach ($selectedProducts as $product) {
                $quantity = rand(1, 5);
                $totalPrice = $quantity * $product->price;

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'total_price' => $totalPrice,
                ]);

                $totalAmount += $totalPrice;
            }

            $order->update(['total_amount' => $totalAmount]);
        }
    }
}
