<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    public const TYPES_DOCUMENTS = ['facture', 'devis', 'bon_commande', 'bon_livraison', 'recu', 'avoir', 'facture_proforma', 'facture_acompte', 'bon_reception', 'bon_entree', 'bon_sortie', 'bon_retour'];

    public const TEMPLATES = ['classique', 'moderne', 'minimal', 'elegant', 'corporate', 'azur', 'terracotta'];

    public const PREFIXES_DEFAUT = [
        'facture' => 'FAC',
        'devis' => 'DEV',
        'bon_commande' => 'BC',
        'bon_livraison' => 'BL',
        'recu' => 'REC',
        'avoir' => 'AV',
        'facture_proforma' => 'PRO',
        'facture_acompte' => 'ACP',
        'bon_reception' => 'BR',
        'bon_entree' => 'BE',
        'bon_sortie' => 'BS',
        'bon_retour' => 'BRT',
    ];

    protected $fillable = [
        'raison_sociale',
        'ice',
        'if_fiscal',
        'rc',
        'adresse',
        'ville',
        'telephone',
        'email',
        'devise',
        'tva_defaut',
        'logo_path',
        'templates',
        'prefixes',
    ];

    protected $casts = [
        'templates' => 'array',
        'prefixes' => 'array',
        'tva_defaut' => 'decimal:2',
    ];

    // La colonne s'appelle if_fiscal mais l'API expose « if ».
    protected $appends = ['if'];

    public function getIfAttribute(): ?string
    {
        return $this->attributes['if_fiscal'] ?? null;
    }

    public function setIfAttribute(?string $value): void
    {
        $this->attributes['if_fiscal'] = $value;
    }

    public function toArray()
    {
        $array = parent::toArray();
        // Ne pas exposer le nom interne de la colonne.
        unset($array['if_fiscal']);

        return $array;
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function clients()
    {
        return $this->hasMany(Client::class);
    }

    public function produits()
    {
        return $this->hasMany(Produit::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }

    /** Modèle par défaut pour un type de document (ou « classique »). */
    public function templatePour(string $type): string
    {
        $templates = $this->templates ?? [];

        return $templates[$type] ?? 'classique';
    }

    /** Préfixe de numérotation pour un type de document. */
    public function prefixePour(string $type): string
    {
        $prefixes = $this->prefixes ?? [];

        return $prefixes[$type] ?? self::PREFIXES_DEFAUT[$type] ?? strtoupper($type);
    }

    /** Modèles par défaut pour les 12 types (toujours complets). */
    public function templatesComplets(): array
    {
        $result = [];
        foreach (self::TYPES_DOCUMENTS as $type) {
            $result[$type] = $this->templatePour($type);
        }

        return $result;
    }

    /** Préfixes pour les 12 types (toujours complets). */
    public function prefixesComplets(): array
    {
        $result = [];
        foreach (self::TYPES_DOCUMENTS as $type) {
            $result[$type] = $this->prefixePour($type);
        }

        return $result;
    }
}
