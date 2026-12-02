<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $companyId = $request->user()->company_id;

        $caMois = Document::where('company_id', $companyId)
            ->where('type', 'facture')
            ->where('statut', 'paye')
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->sum('total_ttc');

        $impayees = Document::where('company_id', $companyId)
            ->where('type', 'facture')
            ->whereIn('statut', ['envoye', 'partiellement_paye']);

        $counts = [];
        foreach (Document::TYPES as $type) {
            $counts[$type] = Document::where('company_id', $companyId)
                ->where('type', $type)
                ->count();
        }

        $recent = Document::where('company_id', $companyId)
            ->with('client:id,nom')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return response()->json([
            'ca_mois' => (float) $caMois,
            'factures_impayees' => [
                'count' => $impayees->count(),
                'montant' => (float) $impayees->sum('total_ttc'),
            ],
            'counts' => $counts,
            'recent' => $recent,
        ]);
    }
}
