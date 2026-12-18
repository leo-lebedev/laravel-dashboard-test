<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

    Route::middleware('permission:products.view')->group(function () {
        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::get('products/create', [ProductController::class, 'create'])->middleware('permission:products.create')->name('products.create');
        Route::post('products', [ProductController::class, 'store'])->middleware('permission:products.create')->name('products.store');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.edit')->name('products.edit');
        Route::put('products/{product}', [ProductController::class, 'update'])->middleware('permission:products.edit')->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('permission:products.delete')->name('products.destroy');
        Route::get('export/products', [ExportController::class, 'products'])->name('export.products');
    });

    Route::middleware('permission:clients.view')->group(function () {
        Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
        Route::get('clients/create', [ClientController::class, 'create'])->middleware('permission:clients.create')->name('clients.create');
        Route::post('clients', [ClientController::class, 'store'])->middleware('permission:clients.create')->name('clients.store');
        Route::get('clients/{client}/edit', [ClientController::class, 'edit'])->middleware('permission:clients.edit')->name('clients.edit');
        Route::put('clients/{client}', [ClientController::class, 'update'])->middleware('permission:clients.edit')->name('clients.update');
        Route::delete('clients/{client}', [ClientController::class, 'destroy'])->middleware('permission:clients.delete')->name('clients.destroy');
        Route::get('export/clients', [ExportController::class, 'clients'])->name('export.clients');
    });

    Route::middleware('permission:orders.view')->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [OrderController::class, 'create'])->middleware('permission:orders.create')->name('orders.create');
        Route::post('orders', [OrderController::class, 'store'])->middleware('permission:orders.create')->name('orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->middleware('permission:orders.edit')->name('orders.edit');
        Route::put('orders/{order}/items', [OrderController::class, 'updateItems'])->middleware('permission:orders.edit')->name('orders.items.update');
        Route::put('orders/{order}', [OrderController::class, 'update'])->middleware('permission:orders.edit')->name('orders.update');
        Route::delete('orders/{order}', [OrderController::class, 'destroy'])->middleware('permission:orders.delete')->name('orders.destroy');
        Route::post('orders/{order}/payments', [PaymentController::class, 'store'])->middleware('permission:orders.edit')->name('orders.payments.store');
        Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->middleware('permission:orders.edit')->name('payments.destroy');
        Route::get('export/orders', [ExportController::class, 'orders'])->name('export.orders');
    });

    Route::middleware('permission:users.view')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::put('users/{user}', [UserController::class, 'update'])->middleware('permission:users.edit')->name('users.update');
    });

    Route::get('reports', [ReportsController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');

    Route::get('search', [SearchController::class, 'global'])->middleware('permission:dashboard.view')->name('search.global');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
});

require __DIR__.'/settings.php';
