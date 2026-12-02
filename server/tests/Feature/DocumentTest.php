<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private function preparer(): array
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);

        return [$user, $company, $client];
    }

    private function lignesExemple(): array
    {
        return [
            ['designation' => 'Consultation', 'quantite' => 2, 'prix_ht' => 850, 'taux_tva' => 20],
            ['designation' => 'Formation', 'quantite' => 1, 'prix_ht' => 1500, 'taux_tva' => 10],
        ];
    }

    public function test_creer_une_facture_calcule_les_bons_totaux(): void
    {
        [$user, $company, $client] = $this->preparer();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/documents', [
                'type' => 'facture',
                'client_id' => $client->id,
                'date' => '2026-12-02',
                'lignes' => $this->lignesExemple(),
            ]);

        // Ligne 1 : 2 × 850 = 1700 HT, TVA 20 % = 340, TTC 2040
        // Ligne 2 : 1 × 1500 = 1500 HT, TVA 10 % = 150, TTC 1650
        // Totaux : HT 3200, TVA 490, TTC 3690
        $response->assertCreated()
            ->assertJsonPath('document.total_ht', '3200.00')
            ->assertJsonPath('document.total_tva', '490.00')
            ->assertJsonPath('document.total_ttc', '3690.00')
            ->assertJsonPath('document.lignes.0.total_ht', '1700.00')
            ->assertJsonPath('document.lignes.0.total_tva', '340.00')
            ->assertJsonPath('document.lignes.1.total_tva', '150.00');

        $this->assertDatabaseHas('documents', [
            'numero' => $response->json('document.numero'),
            'total_ttc' => 3690,
        ]);
    }

    public function test_les_totaux_envoyes_par_le_client_sont_ignores(): void
    {
        [$user, $company, $client] = $this->preparer();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/documents', [
                'type' => 'facture',
                'client_id' => $client->id,
                'date' => '2026-12-02',
                'total_ht' => 1,
                'total_tva' => 1,
                'total_ttc' => 999999,
                'lignes' => [
                    ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('document.total_ht', '100.00')
            ->assertJsonPath('document.total_tva', '20.00')
            ->assertJsonPath('document.total_ttc', '120.00');
    }

    public function test_la_numerotation_est_sequentielle_par_entreprise_type_et_annee(): void
    {
        [$user, $company, $client] = $this->preparer();
        $annee = now()->format('Y');

        $payload = [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => $annee.'-12-02',
            'lignes' => [
                ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
            ],
        ];

        $r1 = $this->actingAs($user, 'sanctum')->postJson('/api/documents', $payload);
        $r2 = $this->actingAs($user, 'sanctum')->postJson('/api/documents', $payload);

        $r1->assertCreated()->assertJsonPath('document.numero', 'FAC-'.$annee.'-0001');
        $r2->assertCreated()->assertJsonPath('document.numero', 'FAC-'.$annee.'-0002');

        // Un autre type repart de 0001.
        $devis = $this->actingAs($user, 'sanctum')->postJson('/api/documents', array_merge($payload, ['type' => 'devis']));
        $devis->assertCreated()->assertJsonPath('document.numero', 'DEV-'.$annee.'-0001');
    }

    public function test_on_peut_creer_un_document_de_chaque_type(): void
    {
        [$user, $company, $client] = $this->preparer();
        $annee = now()->format('Y');

        $attendus = [
            'facture' => 'FAC',
            'devis' => 'DEV',
            'bon_commande' => 'BC',
            'bon_livraison' => 'BL',
            'recu' => 'REC',
            'avoir' => 'AV',
        ];

        foreach ($attendus as $type => $prefixe) {
            $response = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
                'type' => $type,
                'client_id' => $client->id,
                'date' => $annee.'-12-02',
                'lignes' => [
                    ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
                ],
            ]);

            $response->assertCreated()
                ->assertJsonPath('document.type', $type)
                ->assertJsonPath('document.numero', $prefixe.'-'.$annee.'-0001');
        }
    }

    public function test_modifier_les_lignes_recalcule_les_totaux(): void
    {
        [$user, $company, $client] = $this->preparer();

        $creation = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'lignes' => [
                ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
            ],
        ]);
        $id = $creation->json('document.id');

        $miseAJour = $this->actingAs($user, 'sanctum')->putJson('/api/documents/'.$id, [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'statut' => 'envoye',
            'lignes' => [
                ['designation' => 'Prestation', 'quantite' => 3, 'prix_ht' => 200, 'taux_tva' => 7],
            ],
        ]);

        // 3 × 200 = 600 HT, TVA 7 % = 42, TTC 642
        $miseAJour->assertOk()
            ->assertJsonPath('document.total_ht', '600.00')
            ->assertJsonPath('document.total_tva', '42.00')
            ->assertJsonPath('document.total_ttc', '642.00')
            ->assertJsonPath('document.statut', 'envoye')
            ->assertJsonCount(1, 'document.lignes');
    }

    public function test_la_liste_filtre_par_type_et_statut_et_recherche(): void
    {
        [$user, $company, $client] = $this->preparer();

        foreach (['facture', 'devis'] as $type) {
            $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
                'type' => $type,
                'client_id' => $client->id,
                'date' => '2026-12-02',
                'statut' => 'envoye',
                'lignes' => [
                    ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
                ],
            ]);
        }

        $this->actingAs($user, 'sanctum')->getJson('/api/documents?type=facture')
            ->assertOk()->assertJsonCount(1, 'documents');
        $this->actingAs($user, 'sanctum')->getJson('/api/documents?statut=brouillon')
            ->assertOk()->assertJsonCount(0, 'documents');
        $this->actingAs($user, 'sanctum')->getJson('/api/documents?search=Client%20Test')
            ->assertOk()->assertJsonCount(2, 'documents');
    }

    public function test_les_erreurs_de_validation_retournent_422(): void
    {
        [$user, $company, $client] = $this->preparer();

        // Type invalide
        $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facturette',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'lignes' => [['designation' => 'X', 'quantite' => 1, 'prix_ht' => 1, 'taux_tva' => 20]],
        ])->assertStatus(422)->assertJsonStructure(['message', 'errors']);

        // Lignes vides
        $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'lignes' => [],
        ])->assertStatus(422);

        // TVA non autorisée
        $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'lignes' => [['designation' => 'X', 'quantite' => 1, 'prix_ht' => 1, 'taux_tva' => 15]],
        ])->assertStatus(422);

        // Client inexistant
        $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture',
            'client_id' => 999999,
            'date' => '2026-12-02',
            'lignes' => [['designation' => 'X', 'quantite' => 1, 'prix_ht' => 1, 'taux_tva' => 20]],
        ])->assertStatus(422);
    }

    public function test_supprimer_un_document(): void
    {
        [$user, $company, $client] = $this->preparer();

        $creation = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'lignes' => [
                ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
            ],
        ]);
        $id = $creation->json('document.id');

        $this->actingAs($user, 'sanctum')->deleteJson('/api/documents/'.$id)
            ->assertOk()->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('documents', ['id' => $id]);
        $this->assertDatabaseCount('document_lignes', 0);
    }
}
