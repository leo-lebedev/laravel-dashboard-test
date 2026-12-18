<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use App\Models\Product;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function orders(): StreamedResponse
    {
        return $this->csv('orders.csv', ['ID', 'Клиент', 'Менеджер', 'Статус', 'Сумма', 'Дата'], function ($out) {
            Order::with(['client:id,name', 'user:id,name'])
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

    public function clients(): StreamedResponse
    {
        return $this->csv('clients.csv', ['ID', 'Имя', 'Компания', 'Email', 'Телефон', 'Создан'], function ($out) {
            Client::latest()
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

    public function products(): StreamedResponse
    {
        return $this->csv('products.csv', ['ID', 'Название', 'SKU', 'Цена', 'Остаток', 'Активен'], function ($out) {
            Product::latest()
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
