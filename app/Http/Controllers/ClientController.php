<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SortsQueries;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    use SortsQueries;

    public function index(Request $request): Response
    {
        $search = $request->string('search');
        [$sortField, $sortDir] = $this->parseSort($request->string('sort')->toString(), [
            'name' => 'asc',
            'created_at' => 'desc',
            'orders_count' => 'desc',
        ], 'created_at');

        $clients = Client::query()
            ->when($search->isNotEmpty(), fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('company', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))
            ->when($request->string('has_orders')->isNotEmpty(), fn ($q) => $request->boolean('has_orders')
                ? $q->whereHas('orders')
                : $q->whereDoesntHave('orders'))
            ->withCount('orders')
            ->orderBy($sortField, $sortDir)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => $request->only('search', 'sort', 'has_orders'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Clients/Form', ['client' => null]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Client::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Клиент создан.']);

        return to_route('clients.index');
    }

    public function edit(Client $client): Response
    {
        return Inertia::render('Clients/Form', ['client' => $client]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Клиент обновлён.']);

        return to_route('clients.index');
    }

    public function destroy(Client $client): RedirectResponse
    {
        if ($client->orders()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Нельзя удалить клиента с существующими заказами.',
            ]);

            return back();
        }

        $client->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Клиент удалён.']);

        return to_route('clients.index');
    }
}
