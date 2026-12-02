<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Document extends Model
{
    public const TYPES = ['facture', 'devis', 'bon_commande', 'bon_livraison', 'recu', 'avoir', 'facture_proforma', 'facture_acompte', 'bon_reception', 'bon_entree', 'bon_sortie', 'bon_retour'];

    public const STATUTS = ['brouillon', 'envoye', 'paye', 'partiellement_paye', 'annule'];

    public const TITRES = [
        'facture' => 'Facture',
        'devis' => 'Devis',
        'bon_commande' => 'Bon de commande',
        'bon_livraison' => 'Bon de livraison',
        'recu' => 'Reçu',
        'avoir' => 'Avoir',
        'facture_proforma' => 'Facture proforma',
        'facture_acompte' => "Facture d'acompte",
        'bon_reception' => 'Bon de réception',
        'bon_entree' => "Bon d'entrée",
        'bon_sortie' => 'Bon de sortie',
        'bon_retour' => 'Bon de retour',
    ];

    /** Montants payés / restants (factures uniquement, 0 sinon) exposés en JSON. */
    protected $appends = ['montant_paye', 'reste_a_payer'];

    protected $fillable = [
        'company_id',
        'client_id',
        'type',
        'numero',
        'date',
        'date_echeance',
        'statut',
        'notes',
        'template',
        'total_ht',
        'total_tva',
        'total_ttc',
    ];

    protected $casts = [
        'date' => 'date',
        'date_echeance' => 'date',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function lignes()
    {
        return $this->hasMany(DocumentLigne::class);
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class);
    }

    /** Montant total déjà payé (factures uniquement, 0 sinon). */
    public function getMontantPayeAttribute(): float
    {
        if ($this->type !== 'facture') {
            return 0.0;
        }

        return (float) $this->paiements()->sum('montant');
    }

    /** Reste à payer (factures uniquement, 0 sinon, jamais négatif). */
    public function getResteAPayerAttribute(): float
    {
        if ($this->type !== 'facture') {
            return 0.0;
        }

        return max(0.0, round((float) $this->total_ttc - $this->montant_paye, 2));
    }

    /**
     * Recalcule le statut d'une facture selon les paiements reçus :
     * payé en totalité → « paye », partiel → « partiellement_paye »,
     * plus aucun paiement → retour à « envoye ».
     */
    public function recalculerStatutPaiement(): void
    {
        if ($this->type !== 'facture') {
            return;
        }

        $paye = $this->montant_paye;
        $total = (float) $this->total_ttc;

        if ($paye >= $total && $total > 0) {
            $nouveau = 'paye';
        } elseif ($paye > 0) {
            $nouveau = 'partiellement_paye';
        } elseif (in_array($this->statut, ['paye', 'partiellement_paye'], true)) {
            $nouveau = 'envoye';
        } else {
            return;
        }

        if ($nouveau !== $this->statut) {
            $this->update(['statut' => $nouveau]);
        }
    }

    public function titre(): string
    {
        return self::TITRES[$this->type] ?? 'Document';
    }

    /** Modèle effectif : celui du document, sinon celui de l'entreprise, sinon « classique ». */
    public function templateEffectif(): string
    {
        if (! empty($this->template)) {
            return $this->template;
        }

        return $this->company ? $this->company->templatePour($this->type) : 'classique';
    }

    /**
     * Génère le prochain numéro séquentiel pour une entreprise, un type et une année.
     * Format : PREFIXE-AAAA-0001 (ex. FAC-2026-0001).
     * À appeler dans une transaction (la contrainte unique sert de garde-fou).
     */
    public static function prochainNumero(Company $company, string $type, ?int $annee = null): string
    {
        $annee = $annee ?? (int) now()->format('Y');
        $prefixe = $company->prefixePour($type);

        $dernier = static::where('company_id', $company->id)
            ->where('type', $type)
            ->where('numero', 'like', $prefixe.'-'.$annee.'-%')
            ->orderBy('numero', 'desc')
            ->value('numero');

        $suivant = 1;
        if ($dernier) {
            $parties = explode('-', $dernier);
            $suivant = ((int) end($parties)) + 1;
        }

        return sprintf('%s-%d-%04d', $prefixe, $annee, $suivant);
    }

    /**
     * Crée un document avec ses lignes : numéro auto, totaux calculés côté serveur.
     * Les totaux envoyés par le client sont ignorés.
     */
    public static function creerAvecLignes(Company $company, array $attributs, array $lignes): self
    {
        return DB::transaction(function () use ($company, $attributs, $lignes) {
            $attributs['company_id'] = $company->id;
            $attributs['numero'] = $attributs['numero'] ?? static::prochainNumero(
                $company,
                $attributs['type'],
                (int) date('Y', strtotime($attributs['date'] ?? now()->toDateString()))
            );
            unset($attributs['total_ht'], $attributs['total_tva'], $attributs['total_ttc']);
            if (empty($attributs['template'])) {
                unset($attributs['template']);
            }

            $document = static::create($attributs);
            $document->remplacerLignes($lignes);

            return $document->fresh(['client', 'lignes']);
        });
    }

    /** Remplace les lignes du document et recalcule ses totaux. */
    public function remplacerLignes(array $lignes): void
    {
        DB::transaction(function () use ($lignes) {
            $this->lignes()->delete();

            $totalHt = 0;
            $totalTva = 0;
            $totalTtc = 0;

            foreach ($lignes as $ligne) {
                $totaux = DocumentLigne::calculerTotaux(
                    (float) $ligne['quantite'],
                    (float) $ligne['prix_ht'],
                    (float) $ligne['taux_tva']
                );

                $this->lignes()->create(array_merge($ligne, $totaux));

                $totalHt += $totaux['total_ht'];
                $totalTva += $totaux['total_tva'];
                $totalTtc += $totaux['total_ttc'];
            }

            $this->update([
                'total_ht' => round($totalHt, 2),
                'total_tva' => round($totalTva, 2),
                'total_ttc' => round($totalTtc, 2),
            ]);
        });
    }
}
