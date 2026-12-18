<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $cached = Cache::remember('dashboard.stats', 300, fn () => [
            'stats' => [
                'products' => Product::count(),
                'clients' => Client::count(),
                'orders' => Order::count(),
                'users' => User::count(),
                'revenue' => (float) Order::where('status', Order::STATUS_COMPLETED)->sum('total'),
                'low_stock' => Product::where('stock', '<=', 5)->count(),
            ],
            'ordersByStatus' => Order::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status')->all(),
            'lowStockProducts' => Product::query()
                ->where('stock', '<=', 5)
                ->orderBy('stock')
                ->limit(5)
                ->get(['id', 'name', 'sku', 'stock'])
                ->map->only(['id', 'name', 'sku', 'stock'])
                ->all(),
        ]);

        return Inertia::render('Dashboard', [
            ...$cached,
            'recentOrders' => Order::with('client:id,name')->latest()->limit(5)->get(),
        ]);
    }
}
