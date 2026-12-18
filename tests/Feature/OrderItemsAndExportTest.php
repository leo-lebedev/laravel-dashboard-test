<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderItemsAndExportTest extends TestCase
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

    private function createOrder(User $user, Product $product, int $quantity = 2): Order
    {
        $client = Client::factory()->create();

        $this->actingAs($user)
            ->post(route('orders.store'), [
                'client_id' => $client->id,
                'status' => Order::STATUS_PENDING,
                'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
            ]);

        return Order::latest('id')->firstOrFail();
    }

    public function test_items_can_be_updated_with_stock_recalculation(): void
    {
        $user = $this->manager();
        $productA = Product::factory()->create(['stock' => 10, 'price' => 100]);
        $productB = Product::factory()->create(['stock' => 5, 'price' => 50]);
        $order = $this->createOrder($user, $productA, 2);

        $this->actingAs($user)
            ->put(route('orders.items.update', $order), [
                'items' => [
                    ['product_id' => $productA->id, 'quantity' => 1],
                    ['product_id' => $productB->id, 'quantity' => 3],
                ],
            ])
            ->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertEquals(250.0, (float) $order->total);
        $this->assertSame(2, $order->items()->count());

        // A: 10 - 2 (reserve) + 2 (release) - 1 (reserve) = 9
        $this->assertSame(9, $productA->fresh()->stock);
        // B: 5 - 3 = 2
        $this->assertSame(2, $productB->fresh()->stock);

        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_RELEASE)->count());
        $this->assertSame(3, StockMovement::where('type', StockMovement::TYPE_RESERVE)->count());
    }

    public function test_items_update_rejects_terminal_order(): void
    {
        $user = $this->manager();
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->createOrder($user, $product);

        $this->actingAs($user)
            ->put(route('orders.update', $order), [
                'status' => Order::STATUS_COMPLETED,
                'notes' => null,
            ]);

        $this->actingAs($user)
            ->put(route('orders.items.update', $order), [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertRedirect();

        $this->assertSame(1, $order->items()->count());
    }

    public function test_viewer_cannot_update_items(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->createOrder($this->manager(), $product);

        $this->actingAs($viewer)
            ->put(route('orders.items.update', $order), [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
            ])
            ->assertForbidden();
    }

    public function test_orders_can_be_sorted_by_total(): void
    {
        $user = $this->manager();
        $cheap = Product::factory()->create(['stock' => 10, 'price' => 10]);
        $expensive = Product::factory()->create(['stock' => 10, 'price' => 1000]);

        $this->createOrder($user, $cheap, 1);
        $this->createOrder($user, $expensive, 1);

        $response = $this->actingAs($user)
            ->get(route('orders.index', ['sort' => 'total']));

        $response->assertOk();
        $orders = $response->viewData('page')['props']['orders']['data'];
        $this->assertEquals(1000.0, (float) $orders[0]['total']);
        $this->assertEquals(10.0, (float) $orders[1]['total']);
    }

    public function test_orders_can_be_filtered_by_date_range(): void
    {
        $user = $this->manager();
        $product = Product::factory()->create(['stock' => 10]);
        $order = $this->createOrder($user, $product);
        $order->created_at = now()->subDays(10);
        $order->save();

        $response = $this->actingAs($user)
            ->get(route('orders.index', [
                'date_from' => now()->subDay()->toDateString(),
                'date_to' => now()->toDateString(),
            ]));

        $response->assertOk();
        $this->assertCount(0, $response->viewData('page')['props']['orders']['data']);
    }

    public function test_csv_exports_return_download(): void
    {
        $user = $this->manager();
        $product = Product::factory()->create(['stock' => 10]);
        $this->createOrder($user, $product);
        Client::factory()->count(2)->create();

        foreach (['export.orders', 'export.clients', 'export.products'] as $route) {
            $response = $this->actingAs($user)->get(route($route));
            $response->assertOk();
            $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        }
    }
}
