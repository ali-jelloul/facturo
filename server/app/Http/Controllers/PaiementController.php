<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaiementController extends Controller
{
    /** Tous les paiements de l'entreprise, du plus récent au plus ancien. */
    public function index(Request $request)
    {
        $paiements = Paiement::whereHas('document', fn ($q) => $q->where('company_id', $request->user()->company_id))
            ->with('document:id,numero')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'paiements' => $paiements->map(fn (Paiement $p) => $p->toApiArray()),
        ]);
    }

    /** Paiements d'un document, avec le montant payé et le reste à payer. */
    public function indexParDocument(Request $request, int $id)
    {
        $document = $this->trouverDocument($request, $id);

        return response()->json([
            'paiements' => $document->paiements()->orderByDesc('date')->orderByDesc('id')->get()
                ->map(fn (Paiement $p) => $p->toApiArray()),
            'montant_paye' => $document->montant_paye,
            'reste_a_payer' => $document->reste_a_payer,
            'total_ttc' => (float) $document->total_ttc,
        ]);
    }

    public function store(Request $request, int $id)
    {
        $document = $this->trouverDocument($request, $id);

        if ($document->type !== 'facture') {
            return response()->json([
                'message' => 'Seules les factures peuvent recevoir des paiements.',
            ], 422);
        }

        $data = $request->validate([
            'montant' => ['required', 'numeric', 'min:0.01'],
            'methode' => ['required', Rule::in(Paiement::METHODES)],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ]);

        if ((float) $data['montant'] > $document->reste_a_payer) {
            return response()->json([
                'message' => 'Le montant du paiement ne peut pas dépasser le reste à payer ('.number_format($document->reste_a_payer, 2, ',', ' ').' MAD).',
            ], 422);
        }

        $paiement = Paiement::create(array_merge($data, [
            'document_id' => $document->id,
        ]));

        $document->refresh();
        $document->recalculerStatutPaiement();
        $document->refresh();

        return response()->json([
            'paiement' => $paiement->fresh()->toApiArray(),
            'document' => [
                'id' => $document->id,
                'numero' => $document->numero,
                'montant_paye' => $document->montant_paye,
                'reste_a_payer' => $document->reste_a_payer,
                'statut' => $document->statut,
            ],
        ], 201);
    }

    public function destroy(Request $request, int $id, int $pid)
    {
        $document = $this->trouverDocument($request, $id);

        $paiement = Paiement::where('document_id', $document->id)->findOrFail($pid);
        $paiement->delete();

        $document->refresh();
        $document->recalculerStatutPaiement();

        return response()->json(['message' => 'Paiement supprimé.']);
    }

    /** Ne retourne le document que s'il appartient à l'entreprise de l'utilisateur (sinon 404). */
    private function trouverDocument(Request $request, int $id): Document
    {
        return Document::where('company_id', $request->user()->company_id)->findOrFail($id);
    }
}
