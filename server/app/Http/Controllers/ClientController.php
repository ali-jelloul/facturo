<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::where('company_id', $request->user()->company_id)
            ->orderBy('nom')
            ->get();

        return response()->json(['clients' => $clients]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'ice' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:100'],
        ]);

        $client = Client::create(array_merge($data, [
            'company_id' => $request->user()->company_id,
        ]));

        return response()->json(['client' => $client], 201);
    }

    public function show(Request $request, int $id)
    {
        $client = $this->trouver($request, $id);

        return response()->json(['client' => $client]);
    }

    public function update(Request $request, int $id)
    {
        $client = $this->trouver($request, $id);

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'ice' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],
            'adresse' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:100'],
        ]);

        $client->update($data);

        return response()->json(['client' => $client]);
    }

    public function destroy(Request $request, int $id)
    {
        $client = $this->trouver($request, $id);
        $client->delete();

        return response()->json(['message' => 'Client supprimé.']);
    }

    /** Ne retourne le client que s'il appartient à l'entreprise de l'utilisateur (sinon 404). */
    private function trouver(Request $request, int $id): Client
    {
        return Client::where('company_id', $request->user()->company_id)
            ->findOrFail($id);
    }
}
