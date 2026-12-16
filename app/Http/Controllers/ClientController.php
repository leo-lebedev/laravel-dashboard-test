<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search');

        $clients = Client::query()
            ->when($search->isNotEmpty(), fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('company', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))
            ->withCount('orders')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => $request->only('search'),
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
