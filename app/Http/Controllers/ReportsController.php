<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class ReportsController extends Controller
{
    public function index(): Response
    {
        $data = Cache::remember('reports.index', 600, fn () => [
            'revenueByMonth' => $this->revenueByMonth(),
            'topProducts' => $this->topProducts(),
            'topClients' => $this->topClients(),
        ]);

        return Inertia::render('Reports/Index', $data);
    }

    /** @return array<int, array{month: string, label: string, total: float}> */
    private function revenueByMonth(): array
    {
        $orders = Order::query()
            ->where('status', Order::STATUS_COMPLETED)
            ->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
            ->get(['total', 'created_at']);

        $buckets = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i)->startOfMonth();
            $buckets[$month->format('Y-m')] = [
                'month' => $month->format('Y-m'),
                'label' => $month->translatedFormat('M Y'),
                'total' => 0.0,
            ];
        }

        foreach ($orders as $order) {
            $key = Carbon::parse($order->created_at)->format('Y-m');
            if (isset($buckets[$key])) {
                $buckets[$key]['total'] += (float) $order->total;
            }
        }

        return array_values($buckets);
    }

    /** @return Collection<int, Product> */
    private function topProducts()
    {
        return Product::query()
            ->join('order_items', 'order_items.product_id', '=', 'products.id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.id, products.name, SUM(order_items.quantity) as qty, SUM(order_items.quantity * order_items.price) as revenue')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();
    }

    /** @return Collection<int, Client> */
    private function topClients()
    {
        return Client::query()
            ->join('orders', 'orders.client_id', '=', 'clients.id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->groupBy('clients.id', 'clients.name')
            ->selectRaw('clients.id, clients.name, COUNT(orders.id) as orders_count, SUM(orders.total) as revenue')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();
    }
}
