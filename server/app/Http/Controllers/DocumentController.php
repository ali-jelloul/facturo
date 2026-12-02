<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Document;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $query = Document::where('company_id', $request->user()->company_id)
            ->with('client:id,nom')
            ->orderByDesc('date')
            ->orderByDesc('id');

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->query('statut'));
        }

        if ($request->filled('search')) {
            $search = $request->query('search');
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($c) => $c->where('nom', 'like', "%{$search}%"));
            });
        }

        return response()->json(['documents' => $query->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validerDocument($request);
        $company = $request->user()->company;

        $document = Document::creerAvecLignes($company, $data, $data['lignes']);

        return response()->json(['document' => $document], 201);
    }

    public function show(Request $request, int $id)
    {
        $document = $this->trouver($request, $id);

        return response()->json(['document' => $document]);
    }

    public function update(Request $request, int $id)
    {
        $document = $this->trouver($request, $id);
        $data = $this->validerDocument($request);

        $document->update([
            'client_id' => $data['client_id'],
            'type' => $data['type'],
            'date' => $data['date'],
            'date_echeance' => $data['date_echeance'] ?? null,
            'statut' => $data['statut'] ?? $document->statut,
            'notes' => $data['notes'] ?? null,
            'template' => $data['template'] ?? $document->template,
        ]);
        $document->remplacerLignes($data['lignes']);

        return response()->json(['document' => $document->fresh(['client', 'lignes'])]);
    }

    public function destroy(Request $request, int $id)
    {
        $document = $this->trouver($request, $id);
        $document->delete();

        return response()->json(['message' => 'Document supprimé.']);
    }

    public function pdf(Request $request, int $id)
    {
        $document = $this->trouver($request, $id);
        $document->load(['client', 'lignes', 'company']);

        $template = in_array($document->templateEffectif(), ['classique', 'moderne', 'minimal'])
            ? $document->templateEffectif()
            : 'classique';

        $pdf = Pdf::loadView('pdf.'.$template, ['document' => $document]);

        return $pdf->download($document->numero.'.pdf');
    }

    /** Ne retourne le document que s'il appartient à l'entreprise de l'utilisateur (sinon 404). */
    private function trouver(Request $request, int $id): Document
    {
        return Document::where('company_id', $request->user()->company_id)
            ->with(['client', 'lignes'])
            ->findOrFail($id);
    }

    private function validerDocument(Request $request): array
    {
        $companyId = $request->user()->company_id;

        return $request->validate([
            'type' => ['required', Rule::in(Document::TYPES)],
            'client_id' => [
                'required', 'integer',
                Rule::exists('clients', 'id')->where('company_id', $companyId),
            ],
            'date' => ['required', 'date'],
            'date_echeance' => ['nullable', 'date'],
            'statut' => ['nullable', Rule::in(Document::STATUTS)],
            'notes' => ['nullable', 'string'],
            'template' => ['nullable', Rule::in(['classique', 'moderne', 'minimal'])],
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*.designation' => ['required', 'string', 'max:255'],
            'lignes.*.quantite' => ['required', 'numeric', 'min:0'],
            'lignes.*.prix_ht' => ['required', 'numeric', 'min:0'],
            'lignes.*.taux_tva' => ['required', 'numeric', Rule::in([0, 7, 10, 14, 20])],
            // Les totaux et le numéro envoyés par le client sont ignorés :
            // ils sont calculés / générés côté serveur.
        ]);
    }
}
