<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipeTest extends TestCase
{
    use RefreshDatabase;

    public function test_creer_changer_le_role_et_supprimer_un_membre(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $creation = $this->actingAs($admin, 'sanctum')->postJson('/api/equipe', [
            'name' => 'Assistant Test', 'email' => 'assistant@test.ma',
            'password' => 'password123', 'role' => 'assistant',
        ]);
        $creation->assertCreated()->assertJsonPath('user.role', 'assistant');
        $id = $creation->json('user.id');

        $this->actingAs($admin, 'sanctum')->getJson('/api/equipe')
            ->assertOk()->assertJsonCount(2, 'users');

        $this->actingAs($admin, 'sanctum')->putJson('/api/equipe/'.$id, ['role' => 'user'])
            ->assertOk()->assertJsonPath('user.role', 'user');

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/equipe/'.$id)->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $id]);
    }

    public function test_on_ne_peut_pas_creer_d_admin_via_l_equipe_ni_d_email_en_double(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($admin, 'sanctum')->postJson('/api/equipe', [
            'name' => 'Faux Admin', 'email' => 'faux@test.ma',
            'password' => 'password123', 'role' => 'admin',
        ])->assertStatus(422);

        $this->actingAs($admin, 'sanctum')->postJson('/api/equipe', [
            'name' => 'Double', 'email' => $admin->email,
            'password' => 'password123', 'role' => 'user',
        ])->assertStatus(422);
    }

    public function test_protection_du_dernier_admin(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();

        // Rétrograder le seul admin → 422.
        $this->actingAs($admin, 'sanctum')->putJson('/api/equipe/'.$admin->id, ['role' => 'assistant'])
            ->assertStatus(422)->assertJsonStructure(['message']);

        // Supprimer le seul admin → 422.
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/equipe/'.$admin->id)
            ->assertStatus(422)->assertJsonStructure(['message']);

        // Avec un deuxième admin, la rétrogradation devient possible.
        $second = User::create([
            'company_id' => $company->id, 'name' => 'Admin 2', 'email' => 'admin2@test.ma',
            'password' => 'password', 'role' => 'admin',
        ]);
        $this->actingAs($admin, 'sanctum')->putJson('/api/equipe/'.$admin->id, ['role' => 'assistant'])
            ->assertOk()->assertJsonPath('user.role', 'assistant');
    }

    public function test_l_equipe_est_reservee_a_l_admin(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $assistant = User::create([
            'company_id' => $company->id, 'name' => 'Assistant', 'email' => 'assistant@test.ma',
            'password' => 'password', 'role' => 'assistant',
        ]);

        $this->actingAs($assistant, 'sanctum')->getJson('/api/equipe')->assertForbidden();
        $this->actingAs($assistant, 'sanctum')->postJson('/api/equipe', [
            'name' => 'X', 'email' => 'x@test.ma', 'password' => 'password123', 'role' => 'user',
        ])->assertForbidden();
    }
}
