<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SortsQueries;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    use SortsQueries;

    public function index(Request $request): Response
    {
        $search = $request->string('search');
        [$sortField, $sortDir] = $this->parseSort($request->string('sort')->toString(), [
            'name' => 'asc',
            'price' => 'desc',
            'stock' => 'asc',
            'created_at' => 'desc',
        ], 'created_at');

        $products = Product::query()
            ->when($search->isNotEmpty(), fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%');
            }))
            ->when($request->string('active')->isNotEmpty(), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->when($request->integer('min_stock') > 0, fn ($q) => $q->where('stock', '>=', $request->integer('min_stock')))
            ->orderBy($sortField, $sortDir)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'filters' => $request->only('search', 'sort', 'active', 'min_stock'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Form', ['product' => null]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->validated());

        if ($product->stock > 0) {
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => StockMovement::TYPE_IN,
                'quantity' => $product->stock,
                'stock_after' => $product->stock,
                'note' => 'Начальный остаток',
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Товар создан.']);

        return to_route('products.index');
    }

    public function edit(Product $product): Response
    {
        $product->load([
            'stockMovements' => fn ($q) => $q->with(['user:id,name', 'order:id'])->latest()->limit(20),
        ]);

        return Inertia::render('Products/Form', [
            'product' => $product,
            'movements' => $product->stockMovements,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $oldStock = $product->stock;
        $product->update($request->validated());

        $delta = $product->stock - $oldStock;
        if ($delta !== 0) {
            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => StockMovement::TYPE_ADJUST,
                'quantity' => $delta,
                'stock_after' => $product->stock,
                'note' => 'Ручная корректировка остатка',
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Товар обновлён.']);

        return to_route('products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Нельзя удалить товар, участвующий в заказах.',
            ]);

            return back();
        }

        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Товар удалён.']);

        return to_route('products.index');
    }
}
