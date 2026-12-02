<?php

namespace App\Http\Controllers;

use App\Models\Depense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepenseController extends Controller
{
    public function index(Request $request)
    {
        $depenses = Depense::where('company_id', $request->user()->company_id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $totaux = [];
        foreach (Depense::CATEGORIES as $categorie) {
            $totaux[$categorie] = (float) $depenses->where('categorie', $categorie)->sum('montant');
        }

        return response()->json([
            'depenses' => $depenses,
            'totaux_par_categorie' => $totaux,
            'total' => (float) $depenses->sum('montant'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);

        $depense = Depense::create(array_merge($data, [
            'company_id' => $request->user()->company_id,
        ]));

        return response()->json(['depense' => $depense], 201);
    }

    public function update(Request $request, int $id)
    {
        $depense = $this->trouver($request, $id);
        $data = $this->valider($request);
        $depense->update($data);

        return response()->json(['depense' => $depense]);
    }

    public function destroy(Request $request, int $id)
    {
        $depense = $this->trouver($request, $id);
        $depense->delete();

        return response()->json(['message' => 'Dépense supprimée.']);
    }

    /** Ne retourne la dépense que si elle appartient à l'entreprise de l'utilisateur (sinon 404). */
    private function trouver(Request $request, int $id): Depense
    {
        return Depense::where('company_id', $request->user()->company_id)->findOrFail($id);
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'categorie' => ['required', Rule::in(Depense::CATEGORIES)],
            'montant' => ['required', 'numeric', 'min:0.01'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ]);
    }
}
