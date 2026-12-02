<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Depense extends Model
{
    public const CATEGORIES = ['loyer', 'fournitures', 'transport', 'salaires', 'autre'];

    protected $fillable = [
        'company_id',
        'categorie',
        'montant',
        'date',
        'note',
    ];

    protected $casts = [
        'montant' => 'decimal:2',
        'date' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
