<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['facture', 'devis', 'bon_commande', 'bon_livraison', 'recu', 'avoir']);
            $table->string('numero');
            $table->date('date');
            $table->date('date_echeance')->nullable();
            $table->enum('statut', ['brouillon', 'envoye', 'paye', 'partiellement_paye', 'annule'])->default('brouillon');
            $table->text('notes')->nullable();
            $table->string('template')->default('classique');
            $table->decimal('total_ht', 12, 2)->default(0);
            $table->decimal('total_tva', 12, 2)->default(0);
            $table->decimal('total_ttc', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'type', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
