<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        if (in_array($order->status, Order::TERMINAL_STATUSES, true)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Нельзя добавить платёж к завершённому или отменённому заказу.',
            ]);

            return back();
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $order->payments()->create([
            'amount' => $data['amount'],
            'method' => $data['method'],
            'paid_at' => $data['paid_at'] ?? now(),
            'note' => $data['note'] ?? null,
            'status' => 'paid',
        ]);

        User::permission('orders.edit')->get()->each->notify(new PaymentReceived($payment));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Платёж добавлен.']);

        return to_route('orders.show', $order);
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $order = $payment->order;

        if (in_array($order->status, Order::TERMINAL_STATUSES, true)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Нельзя удалить платёж у завершённого или отменённого заказа.',
            ]);

            return back();
        }

        $payment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Платёж удалён.']);

        return to_route('orders.show', $order);
    }
}
