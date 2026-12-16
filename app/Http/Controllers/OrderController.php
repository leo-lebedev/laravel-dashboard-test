<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = Order::query()
            ->with(['client:id,name,company', 'user:id,name'])
            ->when($request->string('status')->isNotEmpty(), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->string('search')->isNotEmpty(), fn ($q) => $q->whereHas('client', fn ($c) => $c->where('name', 'like', '%'.$request->string('search').'%')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'statuses' => Order::STATUSES,
            'filters' => $request->only('search', 'status'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Orders/Form', [
            'order' => null,
            'clients' => Client::orderBy('name')->get(['id', 'name', 'company']),
            'products' => Product::where('is_active', true)->where('stock', '>', 0)->orderBy('name')->get(['id', 'name', 'sku', 'price', 'stock']),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateOrder($request);

        $order = DB::transaction(function () use ($data, $request) {
            $order = Order::create([
                'client_id' => $data['client_id'],
                'user_id' => $request->user()->id,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'total' => 0,
            ]);

            $total = $this->syncItems($order, $data['items']);
            $order->update(['total' => $total]);

            return $order;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Заказ создан.']);

        return to_route('orders.show', $order);
    }

    public function show(Order $order): Response
    {
        $order->load(['client', 'user:id,name', 'items.product:id,name,sku']);

        return Inertia::render('Orders/Show', [
            'order' => $order,
            'statuses' => Order::STATUSES,
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
            'notes' => ['nullable', 'string'],
        ]);

        $order->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Заказ обновлён.']);

        return to_route('orders.show', $order);
    }

    public function destroy(Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $item->product()->increment('stock', $item->quantity);
            }
            $order->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Заказ удалён.']);

        return to_route('orders.index');
    }

    /** @return array<string, mixed> */
    private function validateOrder(Request $request): array
    {
        return $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
    }

    /** @param array<int, array{product_id: int, quantity: int}> $items */
    private function syncItems(Order $order, array $items): float
    {
        $total = 0.0;

        foreach ($items as $item) {
            $product = Product::query()->whereKey($item['product_id'])->lockForUpdate()->firstOrFail();

            if ($product->stock < $item['quantity']) {
                throw ValidationException::withMessages([
                    'items' => "Недостаточно товара «{$product->name}» на складе (доступно: {$product->stock}).",
                ]);
            }

            $product->decrement('stock', $item['quantity']);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'price' => $product->price,
            ]);

            $total += (float) $product->price * $item['quantity'];
        }

        return $total;
    }
}
