<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_tableau_de_bord_inclut_paiements_depenses_resultat_et_revenus_mensuels(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);

        // Facture de 1200 TTC ce mois-ci, payée en totalité.
        $facture = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture', 'client_id' => $client->id, 'date' => now()->toDateString(),
            'statut' => 'envoye',
            'lignes' => [['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 1000, 'taux_tva' => 20]],
        ]);
        $factureId = $facture->json('document.id');

        $this->actingAs($user, 'sanctum')->postJson("/api/documents/{$factureId}/paiements", [
            'montant' => 1200, 'methode' => 'virement', 'date' => now()->toDateString(),
        ])->assertCreated();

        // Une dépense ce mois-ci.
        $this->actingAs($user, 'sanctum')->postJson('/api/depenses', [
            'categorie' => 'loyer', 'montant' => 4500, 'date' => now()->toDateString(),
        ])->assertCreated();

        // Un document de chaque nouveau type pour vérifier les compteurs.
        foreach (['facture_proforma', 'bon_reception'] as $type) {
            $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
                'type' => $type, 'client_id' => $client->id, 'date' => now()->toDateString(),
                'lignes' => [['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20]],
            ])->assertCreated();
        }

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/dashboard');
        $response->assertOk()
            ->assertJsonPath('ca_mois', 1200)
            ->assertJsonPath('paiements_recus', 1200)
            ->assertJsonPath('depenses_mois', 4500)
            ->assertJsonPath('resultat_net', -3300)
            ->assertJsonPath('counts.facture', 1)
            ->assertJsonPath('counts.facture_proforma', 1)
            ->assertJsonPath('counts.bon_reception', 1)
            ->assertJsonPath('counts.bon_retour', 0);

        $revenus = $response->json('revenus_mensuels');
        $this->assertCount(6, $revenus);
        $this->assertEquals(now()->format('Y-m'), $revenus[5]['mois']);
        $this->assertEquals(1200, $revenus[5]['montant']);
        $this->assertEquals(0, $revenus[0]['montant']);
        // Libellé français du mois en cours, ex. « déc. 2026 ».
        $this->assertStringContainsString((string) now()->year, $revenus[5]['label']);

        // Les 12 types sont présents dans counts.
        $this->assertCount(12, $response->json('counts'));
    }

    public function test_le_tableau_de_bord_vide_a_des_valeurs_a_zero(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($user, 'sanctum')->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('ca_mois', 0)
            ->assertJsonPath('paiements_recus', 0)
            ->assertJsonPath('depenses_mois', 0)
            ->assertJsonPath('resultat_net', 0)
            ->assertJsonCount(6, 'revenus_mensuels');
    }
}
