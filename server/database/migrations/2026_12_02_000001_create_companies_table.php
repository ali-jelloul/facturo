<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('raison_sociale');
            $table->string('ice')->nullable();
            // « if » est un mot-clé SQL : la colonne s'appelle if_fiscal,
            // exposée en JSON sous le nom « if » via un accesseur.
            $table->string('if_fiscal')->nullable();
            $table->string('rc')->nullable();
            $table->string('adresse')->nullable();
            $table->string('ville')->nullable();
            $table->string('telephone')->nullable();
            $table->string('email')->nullable();
            $table->string('devise', 10)->default('MAD');
            $table->decimal('tva_defaut', 5, 2)->default(20);
            $table->string('logo_path')->nullable();
            // Modèle par défaut par type de document, ex. {"facture":"classique"}
            $table->json('templates')->nullable();
            // Préfixes de numérotation par type, ex. {"facture":"FAC"}
            $table->json('prefixes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
