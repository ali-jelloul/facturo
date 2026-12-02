<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rôles admin / assistant / user (remplace « membre ») et 12 types de
 * documents. Les colonnes ENUM sont modifiées par SQL brut (MariaDB/MySQL)
 * pour éviter la dépendance doctrine/dbal.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Anciens « membre » deviennent « assistant ».
        DB::statement("UPDATE users SET role = 'assistant' WHERE role = 'membre'");

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'assistant', 'user') NOT NULL DEFAULT 'assistant'");

        DB::statement("ALTER TABLE documents MODIFY type ENUM('facture', 'devis', 'bon_commande', 'bon_livraison', 'recu', 'avoir', 'facture_proforma', 'facture_acompte', 'bon_reception', 'bon_entree', 'bon_sortie', 'bon_retour') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE users SET role = 'membre' WHERE role IN ('assistant', 'user')");

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'membre') NOT NULL DEFAULT 'membre'");

        DB::statement("ALTER TABLE documents MODIFY type ENUM('facture', 'devis', 'bon_commande', 'bon_livraison', 'recu', 'avoir') NOT NULL");
    }
};
