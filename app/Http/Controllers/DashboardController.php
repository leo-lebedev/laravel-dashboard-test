<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Dashboard', [
            'stats' => [
                'products' => Product::count(),
                'clients' => Client::count(),
                'orders' => Order::count(),
                'users' => User::count(),
                'revenue' => (float) Order::where('status', Order::STATUS_COMPLETED)->sum('total'),
                'low_stock' => Product::where('stock', '<=', 5)->count(),
            ],
            'recentOrders' => Order::with('client:id,name')->latest()->limit(5)->get(),
            'ordersByStatus' => Order::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status'),
            'lowStockProducts' => Product::query()
                ->where('stock', '<=', 5)
                ->orderBy('stock')
                ->limit(5)
                ->get(['id', 'name', 'sku', 'stock']),
        ]);
    }
}
