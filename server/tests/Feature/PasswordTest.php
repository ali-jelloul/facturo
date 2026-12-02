<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_changer_son_mot_de_passe_puis_se_connecter_avec_le_nouveau(): void
    {
        [$user] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($user, 'sanctum')->putJson('/api/auth/password', [
            'current_password' => 'password',
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ])->assertOk()->assertJsonStructure(['message']);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'nouveau-mot-de-passe',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertStatus(401);
    }

    public function test_un_mauvais_mot_de_passe_actuel_retourne_422(): void
    {
        [$user] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($user, 'sanctum')->putJson('/api/auth/password', [
            'current_password' => 'mauvais-mot-de-passe',
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ])->assertStatus(422)->assertJsonPath('message', 'Le mot de passe actuel est incorrect.');
    }

    public function test_un_utilisateur_lecture_seule_peut_changer_son_propre_mot_de_passe(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $user = User::create([
            'company_id' => $company->id, 'name' => 'Lecteur', 'email' => 'lecteur@test.ma',
            'password' => 'password', 'role' => 'user',
        ]);

        $this->actingAs($user, 'sanctum')->putJson('/api/auth/password', [
            'current_password' => 'password',
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ])->assertOk();
    }
}
