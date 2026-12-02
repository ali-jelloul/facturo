<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScopingTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_utilisateur_ne_voit_pas_les_clients_d_une_autre_entreprise(): void
    {
        [$userA] = AuthTest::creerEntrepriseAvecAdmin('a');
        [$userB, $companyB] = AuthTest::creerEntrepriseAvecAdmin('b');

        Client::create(['company_id' => $companyB->id, 'nom' => 'Client Secret B']);
        Client::create(['company_id' => $userA->company_id, 'nom' => 'Client Visible A']);

        // Lecture directe : 404
        $clientB = Client::where('company_id', $companyB->id)->first();
        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/clients/'.$clientB->id)
            ->assertNotFound();

        // Liste : les données de B n'apparaissent jamais
        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(1, 'clients')
            ->assertJsonPath('clients.0.nom', 'Client Visible A')
            ->assertJsonMissing(['nom' => 'Client Secret B']);
    }

    public function test_un_utilisateur_ne_voit_pas_les_documents_d_une_autre_entreprise(): void
    {
        [$userA] = AuthTest::creerEntrepriseAvecAdmin('a');
        [$userB, $companyB] = AuthTest::creerEntrepriseAvecAdmin('b');

        $clientB = Client::create(['company_id' => $companyB->id, 'nom' => 'Client B']);
        $documentB = Document::creerAvecLignes($companyB, [
            'client_id' => $clientB->id,
            'type' => 'facture',
            'date' => now()->toDateString(),
            'statut' => 'envoye',
        ], [
            ['designation' => 'Prestation secrète', 'quantite' => 1, 'prix_ht' => 1000, 'taux_tva' => 20],
        ]);

        // Lecture directe : 404
        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/documents/'.$documentB->id)
            ->assertNotFound();

        // PDF : 404 aussi
        $this->actingAs($userA, 'sanctum')
            ->get('/api/documents/'.$documentB->id.'/pdf')
            ->assertNotFound();

        // Liste : vide pour A
        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/documents')
            ->assertOk()
            ->assertJsonCount(0, 'documents');
    }

    public function test_un_utilisateur_ne_peut_pas_creer_de_document_pour_un_client_d_une_autre_entreprise(): void
    {
        [$userA] = AuthTest::creerEntrepriseAvecAdmin('a');
        [$userB, $companyB] = AuthTest::creerEntrepriseAvecAdmin('b');

        $clientB = Client::create(['company_id' => $companyB->id, 'nom' => 'Client B']);

        $this->actingAs($userA, 'sanctum')
            ->postJson('/api/documents', [
                'type' => 'facture',
                'client_id' => $clientB->id,
                'date' => now()->toDateString(),
                'lignes' => [
                    ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
                ],
            ])
            ->assertStatus(422);
    }

    public function test_le_tableau_de_bord_ne_montre_que_les_donnees_de_l_entreprise(): void
    {
        [$userA, $companyA] = AuthTest::creerEntrepriseAvecAdmin('a');
        [$userB, $companyB] = AuthTest::creerEntrepriseAvecAdmin('b');

        $clientB = Client::create(['company_id' => $companyB->id, 'nom' => 'Client B']);
        Document::creerAvecLignes($companyB, [
            'client_id' => $clientB->id,
            'type' => 'facture',
            'date' => now()->toDateString(),
            'statut' => 'paye',
        ], [
            ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 1000, 'taux_tva' => 20],
        ]);

        $this->actingAs($userA, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('ca_mois', 0)
            ->assertJsonPath('counts.facture', 0)
            ->assertJsonCount(0, 'recent');
    }
}
