<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaiementTest extends TestCase
{
    use RefreshDatabase;

    private function creerFacture($user, $company, $client): Document
    {
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => now()->toDateString(),
            'statut' => 'envoye',
            'lignes' => [['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 1000, 'taux_tva' => 20]],
        ]);
        $response->assertCreated();

        return Document::find($response->json('document.id'));
    }

    public function test_paiement_partiel_puis_complet_avec_statut_recalcule(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);
        $facture = $this->creerFacture($user, $company, $client);
        // TTC = 1200 MAD.

        $partiel = $this->actingAs($user, 'sanctum')->postJson("/api/documents/{$facture->id}/paiements", [
            'montant' => 400, 'methode' => 'virement', 'date' => now()->toDateString(), 'note' => 'Acompte',
        ]);
        $partiel->assertCreated()
            ->assertJsonPath('paiement.montant', 400)
            ->assertJsonPath('paiement.document_numero', $facture->numero)
            ->assertJsonPath('document.montant_paye', 400)
            ->assertJsonPath('document.reste_a_payer', 800)
            ->assertJsonPath('document.statut', 'partiellement_paye');

        $complet = $this->actingAs($user, 'sanctum')->postJson("/api/documents/{$facture->id}/paiements", [
            'montant' => 800, 'methode' => 'especes', 'date' => now()->toDateString(),
        ]);
        $complet->assertCreated()
            ->assertJsonPath('document.montant_paye', 1200)
            ->assertJsonPath('document.reste_a_payer', 0)
            ->assertJsonPath('document.statut', 'paye');

        $this->actingAs($user, 'sanctum')->getJson("/api/documents/{$facture->id}/paiements")
            ->assertOk()
            ->assertJsonPath('montant_paye', 1200)
            ->assertJsonPath('reste_a_payer', 0)
            ->assertJsonPath('total_ttc', 1200)
            ->assertJsonCount(2, 'paiements');

        $this->actingAs($user, 'sanctum')->getJson('/api/paiements')
            ->assertOk()->assertJsonCount(2, 'paiements');

        $this->actingAs($user, 'sanctum')->getJson("/api/documents/{$facture->id}")
            ->assertOk()
            ->assertJsonPath('document.montant_paye', 1200)
            ->assertJsonPath('document.reste_a_payer', 0);
    }

    public function test_un_paiement_superieur_au_reste_est_rejete(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);
        $facture = $this->creerFacture($user, $company, $client);

        $this->actingAs($user, 'sanctum')->postJson("/api/documents/{$facture->id}/paiements", [
            'montant' => 1200.01, 'methode' => 'virement', 'date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonStructure(['message']);
    }

    public function test_un_paiement_sur_un_document_non_facture_est_rejete(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);

        $devis = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'devis', 'client_id' => $client->id, 'date' => now()->toDateString(),
            'lignes' => [['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20]],
        ]);
        $devisId = $devis->json('document.id');

        $this->actingAs($user, 'sanctum')->postJson("/api/documents/{$devisId}/paiements", [
            'montant' => 10, 'methode' => 'especes', 'date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonPath('message', 'Seules les factures peuvent recevoir des paiements.');
    }

    public function test_supprimer_un_paiement_recalcule_le_statut(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);
        $facture = $this->creerFacture($user, $company, $client);

        $paiement = $this->actingAs($user, 'sanctum')->postJson("/api/documents/{$facture->id}/paiements", [
            'montant' => 1200, 'methode' => 'carte', 'date' => now()->toDateString(),
        ]);
        $paiement->assertCreated()->assertJsonPath('document.statut', 'paye');
        $pid = $paiement->json('paiement.id');

        $this->actingAs($user, 'sanctum')->deleteJson("/api/documents/{$facture->id}/paiements/{$pid}")
            ->assertOk();

        $this->assertEquals('envoye', Document::find($facture->id)->statut);
        $this->assertEquals(0.0, Document::find($facture->id)->montant_paye);
        $this->assertEquals(1200.0, Document::find($facture->id)->reste_a_payer);
    }

    public function test_un_utilisateur_lecture_seule_ne_peut_pas_payer(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $user = User::create([
            'company_id' => $company->id, 'name' => 'Lecteur', 'email' => 'lecteur@test.ma',
            'password' => 'password', 'role' => 'user',
        ]);
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);
        $facture = $this->creerFacture($admin, $company, $client);

        $this->actingAs($user, 'sanctum')->postJson("/api/documents/{$facture->id}/paiements", [
            'montant' => 10, 'methode' => 'especes', 'date' => now()->toDateString(),
        ])->assertForbidden();

        // Mais il peut consulter les paiements.
        $this->actingAs($user, 'sanctum')->getJson("/api/documents/{$facture->id}/paiements")->assertOk();
    }

    public function test_les_paiements_d_une_autre_entreprise_retournent_404(): void
    {
        [$userA] = AuthTest::creerEntrepriseAvecAdmin('a');
        [$userB, $companyB] = AuthTest::creerEntrepriseAvecAdmin('b');
        $clientB = Client::create(['company_id' => $companyB->id, 'nom' => 'Client B']);
        $factureB = $this->creerFacture($userB, $companyB, $clientB);

        $this->actingAs($userA, 'sanctum')->getJson("/api/documents/{$factureB->id}/paiements")->assertNotFound();
        $this->actingAs($userA, 'sanctum')->postJson("/api/documents/{$factureB->id}/paiements", [
            'montant' => 10, 'methode' => 'especes', 'date' => now()->toDateString(),
        ])->assertNotFound();
    }
}
