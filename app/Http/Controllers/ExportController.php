<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function orders(Request $request): StreamedResponse
    {
        return $this->csv('orders.csv', ['ID', 'Клиент', 'Менеджер', 'Статус', 'Сумма', 'Дата'], function ($out) use ($request) {
            Order::with(['client:id,name', 'user:id,name'])
                ->when($request->string('status')->isNotEmpty(), fn ($q) => $q->where('status', $request->string('status')))
                ->when($request->string('search')->isNotEmpty(), fn ($q) => $q->whereHas('client', fn ($c) => $c->where('name', 'like', '%'.$request->string('search').'%')))
                ->when($request->integer('user_id') > 0, fn ($q) => $q->where('user_id', $request->integer('user_id')))
                ->when($request->date('date_from'), fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                ->when($request->date('date_to'), fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
                ->latest()
                ->chunk(200, function ($orders) use ($out) {
                    foreach ($orders as $order) {
                        fputcsv($out, [
                            $order->id,
                            $order->client?->name,
                            $order->user?->name,
                            $order->status,
                            $order->total,
                            $order->created_at->format('d.m.Y H:i'),
                        ], ';');
                    }
                });
        });
    }

    public function clients(Request $request): StreamedResponse
    {
        $search = $request->string('search');

        return $this->csv('clients.csv', ['ID', 'Имя', 'Компания', 'Email', 'Телефон', 'Создан'], function ($out) use ($request, $search) {
            Client::query()
                ->when($search->isNotEmpty(), fn ($q) => $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%')
                        ->orWhere('company', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                }))
                ->when($request->string('has_orders')->isNotEmpty(), fn ($q) => $request->boolean('has_orders')
                    ? $q->whereHas('orders')
                    : $q->whereDoesntHave('orders'))
                ->latest()
                ->chunk(200, function ($clients) use ($out) {
                    foreach ($clients as $client) {
                        fputcsv($out, [
                            $client->id,
                            $client->name,
                            $client->company,
                            $client->email,
                            $client->phone,
                            $client->created_at->format('d.m.Y'),
                        ], ';');
                    }
                });
        });
    }

    public function products(Request $request): StreamedResponse
    {
        $search = $request->string('search');

        return $this->csv('products.csv', ['ID', 'Название', 'SKU', 'Цена', 'Остаток', 'Активен'], function ($out) use ($request, $search) {
            Product::query()
                ->when($search->isNotEmpty(), fn ($q) => $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%')
                        ->orWhere('sku', 'like', '%'.$search.'%');
                }))
                ->when($request->string('active')->isNotEmpty(), fn ($q) => $q->where('is_active', $request->boolean('active')))
                ->when($request->integer('min_stock') > 0, fn ($q) => $q->where('stock', '>=', $request->integer('min_stock')))
                ->latest()
                ->chunk(200, function ($products) use ($out) {
                    foreach ($products as $product) {
                        fputcsv($out, [
                            $product->id,
                            $product->name,
                            $product->sku,
                            $product->price,
                            $product->stock,
                            $product->is_active ? 'да' : 'нет',
                        ], ';');
                    }
                });
        });
    }

    /**
     * @param  array<int, string>  $header
     * @param  callable(resource): void  $writer
     */
    private function csv(string $filename, array $header, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $writer) {
            $out = fopen('php://output', 'w');

            if (! is_resource($out)) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');
            $writer($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
