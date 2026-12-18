<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SearchController extends Controller
{
    public function global(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['products' => [], 'clients' => [], 'orders' => []]);
        }

        $like = '%'.$q.'%';

        $results = Cache::remember('search.'.$q, 60, function () use ($q, $like) {
            $products = Product::query()
                ->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('sku', 'like', $like))
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'sku', 'price', 'stock']);

            $clients = Client::query()
                ->where(fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('company', 'like', $like))
                ->orderBy('name')
                ->limit(5)
                ->get(['id', 'name', 'company', 'email']);

            $orders = Order::query()
                ->with('client:id,name')
                ->where(fn ($query) => $query
                    ->where('id', $q)
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', $like)))
                ->latest()
                ->limit(5)
                ->get(['id', 'client_id', 'status', 'total', 'created_at']);

            return [
                'products' => $products,
                'clients' => $clients,
                'orders' => $orders,
            ];
        });

        return response()->json($results);
    }
}
