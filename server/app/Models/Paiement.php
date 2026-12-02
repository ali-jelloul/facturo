<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    public const METHODES = ['especes', 'virement', 'cheque', 'carte'];

    protected $fillable = [
        'document_id',
        'montant',
        'methode',
        'date',
        'note',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date' => 'date',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /** Représentation API, avec le numéro du document concerné. */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'document_id' => $this->document_id,
            'document_numero' => $this->document->numero ?? null,
            'montant' => (float) $this->montant,
            'methode' => $this->methode,
            'date' => $this->date?->toDateString(),
            'note' => $this->note,
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
