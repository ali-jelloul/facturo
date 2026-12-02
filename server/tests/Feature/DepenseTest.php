<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_depense_et_totaux_par_categorie(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $loyer = $this->actingAs($user, 'sanctum')->postJson('/api/depenses', [
            'categorie' => 'loyer', 'montant' => 4500, 'date' => now()->toDateString(), 'note' => 'Loyer',
        ]);
        $loyer->assertCreated()->assertJsonPath('depense.categorie', 'loyer');
        $loyerId = $loyer->json('depense.id');

        $fournitures = $this->actingAs($user, 'sanctum')->postJson('/api/depenses', [
            'categorie' => 'fournitures', 'montant' => 320, 'date' => now()->toDateString(),
        ]);
        $fournitures->assertCreated();
        $fournituresId = $fournitures->json('depense.id');

        $this->actingAs($user, 'sanctum')->getJson('/api/depenses')
            ->assertOk()
            ->assertJsonCount(2, 'depenses')
            ->assertJsonPath('totaux_par_categorie.loyer', 4500)
            ->assertJsonPath('totaux_par_categorie.fournitures', 320)
            ->assertJsonPath('totaux_par_categorie.transport', 0)
            ->assertJsonPath('total', 4820);

        $this->actingAs($user, 'sanctum')->putJson('/api/depenses/'.$fournituresId, [
            'categorie' => 'fournitures', 'montant' => 500, 'date' => now()->toDateString(),
        ])->assertOk()->assertJsonPath('depense.montant', '500.00');

        $this->actingAs($user, 'sanctum')->deleteJson('/api/depenses/'.$loyerId)->assertOk();
        $this->actingAs($user, 'sanctum')->getJson('/api/depenses')
            ->assertOk()->assertJsonPath('total', 500);

        // Catégorie inconnue → 422.
        $this->actingAs($user, 'sanctum')->postJson('/api/depenses', [
            'categorie' => 'inconnue', 'montant' => 10, 'date' => now()->toDateString(),
        ])->assertStatus(422);
    }

    public function test_un_utilisateur_lecture_seule_ne_peut_pas_gerer_les_depenses(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $user = User::create([
            'company_id' => $company->id, 'name' => 'Lecteur', 'email' => 'lecteur@test.ma',
            'password' => 'password', 'role' => 'user',
        ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/depenses', [
            'categorie' => 'loyer', 'montant' => 100, 'date' => now()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($user, 'sanctum')->getJson('/api/depenses')->assertOk();
    }

    public function test_les_depenses_d_une_autre_entreprise_retournent_404(): void
    {
        [$userA] = AuthTest::creerEntrepriseAvecAdmin('a');
        [$userB, $companyB] = AuthTest::creerEntrepriseAvecAdmin('b');

        $depense = $this->actingAs($userB, 'sanctum')->postJson('/api/depenses', [
            'categorie' => 'transport', 'montant' => 200, 'date' => now()->toDateString(),
        ]);
        $id = $depense->json('depense.id');

        $this->actingAs($userA, 'sanctum')->putJson('/api/depenses/'.$id, [
            'categorie' => 'transport', 'montant' => 1, 'date' => now()->toDateString(),
        ])->assertNotFound();
        $this->actingAs($userA, 'sanctum')->deleteJson('/api/depenses/'.$id)->assertNotFound();
        $this->actingAs($userA, 'sanctum')->getJson('/api/depenses')
            ->assertOk()->assertJsonCount(0, 'depenses');
    }
}
