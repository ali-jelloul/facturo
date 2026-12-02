<?php

namespace App\Http\Controllers;

use App\Models\Depense;
use App\Models\Document;
use App\Models\Paiement;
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

        $paiementsRecus = Paiement::whereHas('document', fn ($q) => $q->where('company_id', $companyId))
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->sum('montant');

        $depensesMois = Depense::where('company_id', $companyId)
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->sum('montant');

        return response()->json([
            'ca_mois' => (float) $caMois,
            'factures_impayees' => [
                'count' => $impayees->count(),
                'montant' => (float) $impayees->sum('total_ttc'),
            ],
            'counts' => $counts,
            'recent' => $recent,
            'paiements_recus' => (float) $paiementsRecus,
            'depenses_mois' => (float) $depensesMois,
            'resultat_net' => (float) $caMois - (float) $depensesMois,
            'revenus_mensuels' => $this->revenusMensuels($companyId),
        ]);
    }

    /** Revenus (sommes des paiements) des 6 derniers mois, mois en cours inclus. */
    private function revenusMensuels(int $companyId): array
    {
        $moisFrancais = [
            1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
            7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
        ];

        $resultats = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $montant = Paiement::whereHas('document', fn ($q) => $q->where('company_id', $companyId))
                ->whereMonth('date', $date->month)
                ->whereYear('date', $date->year)
                ->sum('montant');

            $resultats[] = [
                'mois' => $date->format('Y-m'),
                'label' => $moisFrancais[$date->month].' '.$date->year,
                'montant' => (float) $montant,
            ];
        }

        return $resultats;
    }
}
