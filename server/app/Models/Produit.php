<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produit extends Model
{
    public const TAUX_TVA_AUTORISES = [0, 7, 10, 14, 20];

    protected $fillable = [
        'company_id',
        'designation',
        'description',
        'prix_ht',
        'taux_tva',
    ];

    protected $casts = [
        'prix_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
