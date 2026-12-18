<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SortsQueries;
use App\Mail\OrderStatusChanged;
use App\Models\Client;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\LowStockAlert;
use App\Notifications\OrderCreated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    use SortsQueries;

    public function index(Request $request): Response
    {
        [$sortField, $sortDir] = $this->parseSort($request->string('sort')->toString(), [
            'created_at' => 'desc',
            'total' => 'desc',
            'id' => 'desc',
        ]);

        $orders = Order::query()
            ->with(['client:id,name,company', 'user:id,name'])
            ->when($request->string('status')->isNotEmpty(), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->string('search')->isNotEmpty(), fn ($q) => $q->whereHas('client', fn ($c) => $c->where('name', 'like', '%'.$request->string('search').'%')))
            ->when($request->integer('user_id') > 0, fn ($q) => $q->where('user_id', $request->integer('user_id')))
            ->when($request->date('date_from'), fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($request->date('date_to'), fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->orderBy($sortField, $sortDir)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
            'statuses' => Order::STATUSES,
            'managers' => User::orderBy('name')->get(['id', 'name']),
            'filters' => $request->only('search', 'status', 'user_id', 'date_from', 'date_to', 'sort'),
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

        [$order, $lowStock] = DB::transaction(function () use ($data, $request) {
            $order = Order::create([
                'client_id' => $data['client_id'],
                'user_id' => $request->user()->id,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'total' => 0,
            ]);

            [$total, $lowStock] = $this->syncItems($order, $data['items'], $request->user());
            $order->update(['total' => $total]);

            return [$order, $lowStock];
        });

        $this->notifyUsers('orders.edit', new OrderCreated($order));
        $this->notifyLowStock($lowStock);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Заказ создан.']);

        return to_route('orders.show', $order);
    }

    public function edit(Order $order): Response|RedirectResponse
    {
        if (in_array($order->status, Order::TERMINAL_STATUSES, true)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Завершённый или отменённый заказ нельзя изменить.',
            ]);

            return to_route('orders.show', $order);
        }

        $order->load('items');

        $orderProductIds = $order->items->pluck('product_id');

        return Inertia::render('Orders/Form', [
            'order' => $order,
            'clients' => Client::orderBy('name')->get(['id', 'name', 'company']),
            'products' => Product::where('is_active', true)
                ->where(fn ($q) => $q->where('stock', '>', 0)->orWhereIn('id', $orderProductIds))
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'price', 'stock']),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function updateItems(Request $request, Order $order): RedirectResponse
    {
        if (in_array($order->status, Order::TERMINAL_STATUSES, true)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Завершённый или отменённый заказ нельзя изменить.',
            ]);

            return back();
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $lowStock = DB::transaction(function () use ($order, $data, $request) {
            foreach ($order->items()->with('product')->get() as $item) {
                $product = $item->product;

                if (! $product) {
                    continue;
                }

                $product->increment('stock', $item->quantity);
                $product->refresh();

                StockMovement::create([
                    'product_id' => $product->id,
                    'order_id' => $order->id,
                    'user_id' => $request->user()->id,
                    'type' => StockMovement::TYPE_RELEASE,
                    'quantity' => $item->quantity,
                    'stock_after' => $product->stock,
                    'note' => "Замена позиций заказа #{$order->id}",
                ]);
            }

            $order->items()->delete();

            [$total, $lowStock] = $this->syncItems($order, $data['items'], $request->user());
            $order->update(['total' => $total]);

            return $lowStock;
        });

        $this->notifyLowStock($lowStock);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Позиции заказа обновлены.']);

        return to_route('orders.show', $order);
    }

    public function invoice(Order $order): Response
    {
        $order->load(['client', 'items.product:id,name,sku', 'payments' => fn ($q) => $q->latest(), 'user:id,name']);

        return Inertia::render('Orders/Invoice', ['order' => $order]);
    }

    public function show(Order $order): Response
    {
        $order->load(['client', 'user:id,name', 'items.product:id,name,sku', 'payments' => fn ($q) => $q->latest()]);

        return Inertia::render('Orders/Show', [
            'order' => $order,
            'statuses' => Order::STATUSES,
            'paymentMethods' => Payment::METHODS,
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        if (in_array($order->status, Order::TERMINAL_STATUSES, true)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Завершённый или отменённый заказ нельзя изменить.',
            ]);

            return back();
        }

        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', Order::STATUSES)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($order, $data, $request) {
            if ($data['status'] === Order::STATUS_CANCELLED) {
                $order->restoreStock($request->user());
            }

            $oldStatus = $order->status;
            $order->update($data);

            if ($data['status'] !== $oldStatus && $order->client?->email) {
                Mail::to($order->client->email)->queue(new OrderStatusChanged($order, $oldStatus));
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Заказ обновлён.']);

        return to_route('orders.show', $order);
    }

    public function destroy(Request $request, Order $order): RedirectResponse
    {
        DB::transaction(function () use ($order, $request) {
            if ($order->status !== Order::STATUS_CANCELLED) {
                $order->restoreStock($request->user());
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
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return array{0: float, 1: array<int, Product>}
     */
    private function syncItems(Order $order, array $items, User $user): array
    {
        $total = 0.0;
        $lowStock = [];

        foreach ($items as $item) {
            $product = Product::query()->whereKey($item['product_id'])->lockForUpdate()->firstOrFail();

            if ($product->stock < $item['quantity']) {
                throw ValidationException::withMessages([
                    'items' => "Недостаточно товара «{$product->name}» на складе (доступно: {$product->stock}).",
                ]);
            }

            $product->decrement('stock', $item['quantity']);
            $product->refresh();

            if ($product->stock <= 5 && $product->stock + $item['quantity'] > 5) {
                $lowStock[] = $product;
            }

            StockMovement::create([
                'product_id' => $product->id,
                'order_id' => $order->id,
                'user_id' => $user->id,
                'type' => StockMovement::TYPE_RESERVE,
                'quantity' => -$item['quantity'],
                'stock_after' => $product->stock,
                'note' => "Резерв по заказу #{$order->id}",
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $item['quantity'],
                'price' => $product->price,
            ]);

            $total += (float) $product->price * $item['quantity'];
        }

        return [$total, $lowStock];
    }

    /** @param array<int, Product> $products */
    private function notifyLowStock(array $products): void
    {
        foreach ($products as $product) {
            $this->notifyUsers('products.edit', new LowStockAlert($product));
        }
    }

    private function notifyUsers(string $permission, object $notification): void
    {
        User::permission($permission)->get()->each->notify($notification);
    }
}
