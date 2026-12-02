<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Company;
use App\Models\Depense;
use App\Models\Document;
use App\Models\Paiement;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration uniquement (Société Démo SARL, clients et
 * produits fictifs) pour découvrir Facturo en local.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::create([
            'raison_sociale' => 'Société Démo SARL',
            'ice' => '001234567000001',
            'if_fiscal' => '12345678',
            'rc' => '123456',
            'adresse' => '12, Boulevard Mohammed V',
            'ville' => 'Casablanca',
            'telephone' => '+212 5 22 00 00 00',
            'email' => 'contact@societe-demo.ma',
            'devise' => 'MAD',
            'tva_defaut' => 20,
        ]);

        User::create([
            'company_id' => $company->id,
            'name' => 'Demo Admin',
            'email' => 'demo@facturo.ma',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $clients = [
            ['nom' => 'Atlas Distribution SARL', 'ice' => '001111111000001', 'email' => 'contact@atlas-distribution.ma', 'telephone' => '+212 5 22 11 11 11', 'adresse' => '45, Rue Moussa Bnou Noussair', 'ville' => 'Casablanca'],
            ['nom' => 'Café Marhaba', 'ice' => '002222222000002', 'email' => 'bonjour@cafe-marhaba.ma', 'telephone' => '+212 5 22 22 22 22', 'adresse' => '8, Avenue des FAR', 'ville' => 'Casablanca'],
            ['nom' => 'Boutique Yasmine', 'ice' => null, 'email' => 'boutique.yasmine@gmail.com', 'telephone' => '+212 6 61 33 33 33', 'adresse' => '21, Rue El Fida', 'ville' => 'Casablanca'],
        ];

        $clientsCrees = [];
        foreach ($clients as $data) {
            $clientsCrees[] = Client::create(array_merge($data, ['company_id' => $company->id]));
        }

        $produits = [
            ['designation' => 'Consultation informatique', 'description' => 'Prestation de conseil informatique.', 'prix_ht' => 850, 'taux_tva' => 20],
            ['designation' => 'Hébergement web annuel', 'description' => 'Hébergement web pour une année.', 'prix_ht' => 1200, 'taux_tva' => 20],
            ['designation' => 'Formation Excel', 'description' => 'Formation bureautique Excel (1 journée).', 'prix_ht' => 1500, 'taux_tva' => 20],
            ['designation' => 'Maintenance mensuelle', 'description' => 'Contrat de maintenance mensuel.', 'prix_ht' => 600, 'taux_tva' => 20],
        ];

        foreach ($produits as $data) {
            Produit::create(array_merge($data, ['company_id' => $company->id]));
        }

        // Un document de démonstration par type, avec les totaux calculés
        // par la logique applicative (pas de totaux codés en dur).
        $exemples = [
            [
                'type' => 'facture', 'client' => 0, 'statut' => 'paye',
                'lignes' => [
                    ['designation' => 'Consultation informatique', 'quantite' => 2, 'prix_ht' => 850, 'taux_tva' => 20],
                    ['designation' => 'Hébergement web annuel', 'quantite' => 1, 'prix_ht' => 1200, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'devis', 'client' => 1, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Formation Excel', 'quantite' => 1, 'prix_ht' => 1500, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'bon_commande', 'client' => 2, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Maintenance mensuelle', 'quantite' => 3, 'prix_ht' => 600, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'bon_livraison', 'client' => 0, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Hébergement web annuel', 'quantite' => 1, 'prix_ht' => 1200, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'recu', 'client' => 1, 'statut' => 'paye',
                'lignes' => [
                    ['designation' => 'Consultation informatique', 'quantite' => 1, 'prix_ht' => 850, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'avoir', 'client' => 0, 'statut' => 'paye',
                'lignes' => [
                    ['designation' => 'Maintenance mensuelle', 'quantite' => 1, 'prix_ht' => 600, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'facture_proforma', 'client' => 1, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Consultation informatique', 'quantite' => 2, 'prix_ht' => 850, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'facture_acompte', 'client' => 2, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Formation Excel', 'quantite' => 1, 'prix_ht' => 1500, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'bon_reception', 'client' => 0, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Hébergement web annuel', 'quantite' => 1, 'prix_ht' => 1200, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'bon_entree', 'client' => 1, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Maintenance mensuelle', 'quantite' => 2, 'prix_ht' => 600, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'bon_sortie', 'client' => 2, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Consultation informatique', 'quantite' => 1, 'prix_ht' => 850, 'taux_tva' => 20],
                ],
            ],
            [
                'type' => 'bon_retour', 'client' => 0, 'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Formation Excel', 'quantite' => 1, 'prix_ht' => 1500, 'taux_tva' => 10],
                ],
            ],
        ];

        foreach ($exemples as $exemple) {
            Document::creerAvecLignes($company, [
                'client_id' => $clientsCrees[$exemple['client']]->id,
                'type' => $exemple['type'],
                'date' => now()->toDateString(),
                'statut' => $exemple['statut'],
                'notes' => 'Document de démonstration.',
            ], $exemple['lignes']);
        }

        // Une facture envoyée avec un paiement partiel d'exemple
        // (1 × 1200 HT à 20 % = 1440 TTC, payé 500 MAD).
        $facturePartielle = Document::creerAvecLignes($company, [
            'client_id' => $clientsCrees[0]->id,
            'type' => 'facture',
            'date' => now()->toDateString(),
            'statut' => 'envoye',
            'notes' => 'Facture de démonstration avec paiement partiel.',
        ], [
            ['designation' => 'Hébergement web annuel', 'quantite' => 1, 'prix_ht' => 1200, 'taux_tva' => 20],
        ]);

        Paiement::create([
            'document_id' => $facturePartielle->id,
            'montant' => 500,
            'methode' => 'virement',
            'date' => now()->toDateString(),
            'note' => 'Paiement partiel de démonstration.',
        ]);
        $facturePartielle->refresh();
        $facturePartielle->recalculerStatutPaiement();

        // Deux dépenses d'exemple.
        Depense::create([
            'company_id' => $company->id,
            'categorie' => 'loyer',
            'montant' => 4500,
            'date' => now()->toDateString(),
            'note' => 'Loyer mensuel du bureau.',
        ]);
        Depense::create([
            'company_id' => $company->id,
            'categorie' => 'fournitures',
            'montant' => 320,
            'date' => now()->toDateString(),
            'note' => 'Fournitures de bureau.',
        ]);
    }
}
