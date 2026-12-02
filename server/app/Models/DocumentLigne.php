<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentLigne extends Model
{
    protected $fillable = [
        'document_id',
        'designation',
        'quantite',
        'prix_ht',
        'taux_tva',
        'total_ht',
        'total_tva',
        'total_ttc',
    ];

    protected $casts = [
        'quantite' => 'decimal:2',
        'prix_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'total_ht' => 'decimal:2',
        'total_tva' => 'decimal:2',
        'total_ttc' => 'decimal:2',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /** Calcule les totaux d'une ligne à partir de quantité / prix HT / TVA. */
    public static function calculerTotaux(float $quantite, float $prixHt, float $tauxTva): array
    {
        $totalHt = round($quantite * $prixHt, 2);
        $totalTva = round($totalHt * $tauxTva / 100, 2);

        return [
            'total_ht' => $totalHt,
            'total_tva' => $totalTva,
            'total_ttc' => round($totalHt + $totalTva, 2),
        ];
    }
}
