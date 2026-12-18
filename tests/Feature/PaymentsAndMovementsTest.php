<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentsAndMovementsTest extends TestCase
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

    private function createOrder(User $user): Order
    {
        $client = Client::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'price' => 100]);

        $this->actingAs($user)
            ->post(route('orders.store'), [
                'client_id' => $client->id,
                'status' => Order::STATUS_PENDING,
                'items' => [['product_id' => $product->id, 'quantity' => 2]],
            ]);

        return Order::sole();
    }

    public function test_order_creation_records_reserve_movement(): void
    {
        $user = $this->manager();
        $order = $this->createOrder($user);

        $movement = StockMovement::sole();

        $this->assertSame(StockMovement::TYPE_RESERVE, $movement->type);
        $this->assertSame(-2, $movement->quantity);
        $this->assertSame(8, $movement->stock_after);
        $this->assertSame($order->id, $movement->order_id);
        $this->assertSame($user->id, $movement->user_id);
    }

    public function test_cancelling_order_records_release_movement(): void
    {
        $user = $this->manager();
        $order = $this->createOrder($user);

        $this->actingAs($user)
            ->put(route('orders.update', $order), [
                'status' => Order::STATUS_CANCELLED,
                'notes' => null,
            ]);

        $this->assertSame(1, StockMovement::where('type', StockMovement::TYPE_RELEASE)->count());
        $this->assertSame(10, Product::sole()->stock);
    }

    public function test_payment_can_be_added_and_deleted(): void
    {
        $user = $this->manager();
        $order = $this->createOrder($user);

        $this->actingAs($user)
            ->post(route('orders.payments.store', $order), [
                'amount' => 50.5,
                'method' => 'card',
                'paid_at' => '2026-12-18',
            ])
            ->assertRedirect(route('orders.show', $order));

        $payment = Payment::sole();
        $this->assertEquals(50.5, (float) $payment->amount);
        $this->assertSame('card', $payment->method);

        $this->actingAs($user)
            ->delete(route('payments.destroy', $payment))
            ->assertRedirect(route('orders.show', $order));

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_validation_rejects_invalid_method(): void
    {
        $user = $this->manager();
        $order = $this->createOrder($user);

        $this->actingAs($user)
            ->post(route('orders.payments.store', $order), [
                'amount' => 10,
                'method' => 'crypto',
            ])
            ->assertSessionHasErrors('method');
    }

    public function test_viewer_cannot_add_payment(): void
    {
        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');
        $order = $this->createOrder($this->manager());

        $this->actingAs($viewer)
            ->post(route('orders.payments.store', $order), [
                'amount' => 10,
                'method' => 'cash',
            ])
            ->assertForbidden();
    }

    public function test_reports_page_requires_permission(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get(route('reports.index'))->assertOk();

        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');

        $this->actingAs($viewer)->get(route('reports.index'))->assertForbidden();
    }

    public function test_global_search_finds_products_clients_and_orders(): void
    {
        $user = $this->manager();
        $order = $this->createOrder($user);
        $client = $order->client;
        $product = Product::sole();

        $response = $this->actingAs($user)
            ->getJson(route('search.global', ['q' => $product->name]));

        $response->assertOk();
        $response->assertJsonCount(1, 'products');

        $response = $this->actingAs($user)
            ->getJson(route('search.global', ['q' => $client->name]));

        $response->assertJsonCount(1, 'clients');
        $response->assertJsonCount(1, 'orders');
    }
}
