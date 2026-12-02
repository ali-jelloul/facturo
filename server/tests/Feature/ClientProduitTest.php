<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Produit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientProduitTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_client(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $creation = $this->actingAs($user, 'sanctum')->postJson('/api/clients', [
            'nom' => 'Atlas Distribution SARL',
            'email' => 'contact@atlas.ma',
            'ville' => 'Casablanca',
        ]);
        $creation->assertCreated()->assertJsonPath('client.nom', 'Atlas Distribution SARL');
        $id = $creation->json('client.id');

        $this->actingAs($user, 'sanctum')->getJson('/api/clients')
            ->assertOk()->assertJsonCount(1, 'clients');

        $this->actingAs($user, 'sanctum')->putJson('/api/clients/'.$id, [
            'nom' => 'Atlas Distribution',
            'email' => 'contact@atlas.ma',
        ])->assertOk()->assertJsonPath('client.nom', 'Atlas Distribution');

        $this->actingAs($user, 'sanctum')->deleteJson('/api/clients/'.$id)
            ->assertOk()->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('clients', ['id' => $id]);
    }

    public function test_creer_client_sans_nom_retourne_422(): void
    {
        [$user] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($user, 'sanctum')->postJson('/api/clients', ['email' => 'x@y.ma'])
            ->assertStatus(422)->assertJsonStructure(['message', 'errors']);
    }

    public function test_crud_produit_et_tva_validee(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $creation = $this->actingAs($user, 'sanctum')->postJson('/api/produits', [
            'designation' => 'Consultation informatique',
            'prix_ht' => 850,
            'taux_tva' => 20,
        ]);
        $creation->assertCreated()->assertJsonPath('produit.designation', 'Consultation informatique');
        $id = $creation->json('produit.id');

        // TVA 15 % non autorisée
        $this->actingAs($user, 'sanctum')->postJson('/api/produits', [
            'designation' => 'Produit invalide',
            'prix_ht' => 100,
            'taux_tva' => 15,
        ])->assertStatus(422);

        // Prix négatif refusé
        $this->actingAs($user, 'sanctum')->postJson('/api/produits', [
            'designation' => 'Produit invalide',
            'prix_ht' => -5,
            'taux_tva' => 20,
        ])->assertStatus(422);

        $this->actingAs($user, 'sanctum')->deleteJson('/api/produits/'.$id)->assertOk();
    }

    public function test_parametres_entreprise_modeles_et_numerotation(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($user, 'sanctum')->getJson('/api/settings/company')
            ->assertOk()->assertJsonPath('company.raison_sociale', 'Entreprise Test a');

        $this->actingAs($user, 'sanctum')->putJson('/api/settings/company', [
            'raison_sociale' => 'Nouvelle Raison SARL',
            'ville' => 'Rabat',
        ])->assertOk()->assertJsonPath('company.raison_sociale', 'Nouvelle Raison SARL');

        $this->actingAs($user, 'sanctum')->putJson('/api/settings/templates', [
            'facture' => 'moderne',
            'devis' => 'minimal',
        ])->assertOk()
            ->assertJsonPath('templates.facture', 'moderne')
            ->assertJsonPath('templates.devis', 'minimal')
            ->assertJsonPath('templates.avoir', 'classique');

        $this->actingAs($user, 'sanctum')->putJson('/api/settings/numerotation', [
            'facture' => 'FCT',
        ])->assertOk()
            ->assertJsonPath('prefixes.facture', 'FCT')
            ->assertJsonPath('prefixes.devis', 'DEV');
    }
}
