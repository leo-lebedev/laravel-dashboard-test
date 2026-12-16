<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::factory()->count(15)->create();
        $clients = Client::factory()->count(10)->create();
        $manager = User::where('email', 'admin@example.com')->first() ?? User::factory()->create();

        foreach (range(1, 20) as $i) {
            $order = Order::create([
                'client_id' => $clients->random()->id,
                'user_id' => $manager->id,
                'status' => fake()->randomElement(Order::STATUSES),
                'total' => 0,
                'notes' => fake()->optional()->sentence(),
            ]);

            $total = 0;
            foreach ($products->random(fake()->numberBetween(1, 4)) as $product) {
                $qty = fake()->numberBetween(1, 5);
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $product->price,
                ]);
                $total += (float) $product->price * $qty;
            }
            $order->update(['total' => $total]);
        }
    }
}
