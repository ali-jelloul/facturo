<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProduitController extends Controller
{
    public function index(Request $request)
    {
        $produits = Produit::where('company_id', $request->user()->company_id)
            ->orderBy('designation')
            ->get();

        return response()->json(['produits' => $produits]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'designation' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'prix_ht' => ['required', 'numeric', 'min:0'],
            'taux_tva' => ['nullable', 'numeric', Rule::in(Produit::TAUX_TVA_AUTORISES)],
        ]);

        $produit = Produit::create(array_merge($data, [
            'company_id' => $request->user()->company_id,
        ]));

        return response()->json(['produit' => $produit], 201);
    }

    public function show(Request $request, int $id)
    {
        $produit = $this->trouver($request, $id);

        return response()->json(['produit' => $produit]);
    }

    public function update(Request $request, int $id)
    {
        $produit = $this->trouver($request, $id);

        $data = $request->validate([
            'designation' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'prix_ht' => ['required', 'numeric', 'min:0'],
            'taux_tva' => ['nullable', 'numeric', Rule::in(Produit::TAUX_TVA_AUTORISES)],
        ]);

        $produit->update($data);

        return response()->json(['produit' => $produit]);
    }

    public function destroy(Request $request, int $id)
    {
        $produit = $this->trouver($request, $id);
        $produit->delete();

        return response()->json(['message' => 'Produit supprimé.']);
    }

    /** Ne retourne le produit que s'il appartient à l'entreprise de l'utilisateur (sinon 404). */
    private function trouver(Request $request, int $id): Produit
    {
        return Produit::where('company_id', $request->user()->company_id)
            ->findOrFail($id);
    }
}
