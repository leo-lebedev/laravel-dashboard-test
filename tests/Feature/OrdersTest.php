<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function manager(): User
    {
        $user = User::factory()->create();
        $user->assignRole('manager');

        return $user;
    }

    /** @return array<string, mixed> */
    private function orderPayload(Client $client, Product $product, int $quantity = 2): array
    {
        return [
            'client_id' => $client->id,
            'status' => Order::STATUS_PENDING,
            'items' => [
                ['product_id' => $product->id, 'quantity' => $quantity],
            ],
        ];
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_create_order(): void
    {
        $user = User::factory()->create();
        $user->assignRole('viewer');

        $client = Client::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)
            ->post(route('orders.store'), $this->orderPayload($client, $product))
            ->assertForbidden();
    }

    public function test_store_creates_order_and_decrements_stock(): void
    {
        $user = $this->manager();
        $client = Client::factory()->create();
        $product = Product::factory()->create(['price' => 100, 'stock' => 10]);

        $response = $this->actingAs($user)
            ->post(route('orders.store'), $this->orderPayload($client, $product, 3));

        $order = Order::sole();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertSame('300.00', $order->total);
        $this->assertSame($user->id, $order->user_id);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_store_fails_when_stock_is_insufficient(): void
    {
        $user = $this->manager();
        $client = Client::factory()->create();
        $product = Product::factory()->create(['stock' => 2]);

        $this->actingAs($user)
            ->post(route('orders.store'), $this->orderPayload($client, $product, 5))
            ->assertSessionHasErrors('items');

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_store_rejects_inactive_product(): void
    {
        $user = $this->manager();
        $client = Client::factory()->create();
        $product = Product::factory()->create(['is_active' => false, 'stock' => 10]);

        $this->actingAs($user)
            ->post(route('orders.store'), $this->orderPayload($client, $product))
            ->assertSessionHasErrors('items.0.product_id');

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_destroy_restores_stock(): void
    {
        $user = $this->manager();
        $user->givePermissionTo('orders.delete');
        $client = Client::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)
            ->post(route('orders.store'), $this->orderPayload($client, $product, 4));

        $order = Order::sole();
        $this->assertSame(6, $product->fresh()->stock);

        $this->actingAs($user)->delete(route('orders.destroy', $order));

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cancelling_order_restores_stock_and_blocks_further_edits(): void
    {
        $user = $this->manager();
        $user->givePermissionTo('orders.delete');
        $client = Client::factory()->create();
        $product = Product::factory()->create(['stock' => 10]);

        $this->actingAs($user)
            ->post(route('orders.store'), $this->orderPayload($client, $product, 4));

        $order = Order::sole();
        $this->assertSame(6, $product->fresh()->stock);

        $this->actingAs($user)
            ->put(route('orders.update', $order), [
                'status' => Order::STATUS_CANCELLED,
                'notes' => null,
            ])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);

        // Deleting a cancelled order must not restore stock twice.
        $this->actingAs($user)->delete(route('orders.destroy', $order));
        $this->assertSame(10, $product->fresh()->stock);

        // Terminal orders cannot be edited back.
        $completedOrder = Order::factory()->create([
            'client_id' => $client->id,
            'user_id' => $user->id,
            'status' => Order::STATUS_COMPLETED,
        ]);

        $this->actingAs($user)
            ->put(route('orders.update', $completedOrder), [
                'status' => Order::STATUS_PENDING,
                'notes' => null,
            ]);

        $this->assertSame(Order::STATUS_COMPLETED, $completedOrder->fresh()->status);
    }
}
