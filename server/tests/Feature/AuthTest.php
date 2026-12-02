<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_cree_une_entreprise_et_un_admin_et_retourne_un_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'company' => [
                'raison_sociale' => 'Test SARL',
                'ice' => '001234567000009',
                'if' => '87654321',
                'rc' => '654321',
                'adresse' => '1, Rue Test',
                'ville' => 'Casablanca',
                'telephone' => '+212 5 22 00 00 01',
                'email' => 'contact@test.ma',
            ],
            'user' => [
                'name' => 'Admin Test',
                'email' => 'admin@test.ma',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ],
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role'], 'company' => ['id', 'raison_sociale', 'if']]);

        $this->assertDatabaseHas('companies', ['raison_sociale' => 'Test SARL', 'if_fiscal' => '87654321']);
        $this->assertDatabaseHas('users', ['email' => 'admin@test.ma', 'role' => 'admin']);
        $this->assertEquals('87654321', $response->json('company.if'));
    }

    public function test_register_retourne_422_si_donnees_invalides(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'company' => [],
            'user' => ['email' => 'pas-un-email', 'password' => 'court'],
        ]);

        $response->assertStatus(422)->assertJsonStructure(['message', 'errors']);
    }

    public function test_login_fonctionne_et_mauvais_mot_de_passe_retourne_401(): void
    {
        [$user] = $this->creerEntrepriseAvecAdmin();

        $ok = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $ok->assertOk()->assertJsonStructure(['token', 'user', 'company']);

        $ko = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'mauvais-mot-de-passe',
        ]);
        $ko->assertStatus(401)->assertJsonStructure(['message']);
    }

    public function test_une_requete_non_authentifiee_retourne_401(): void
    {
        $this->getJson('/api/clients')->assertStatus(401);
        $this->getJson('/api/dashboard')->assertStatus(401);
        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_me_et_logout(): void
    {
        [$user] = $this->creerEntrepriseAvecAdmin();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', $user->email);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonStructure(['message']);

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->id]);

        // En test, l'application est partagée entre requêtes : on oublie les
        // guards mis en cache pour que la requête suivante se ré-authentifie.
        Auth::forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    /** Crée une entreprise + un admin et retourne [$user, $company]. */
    public static function creerEntrepriseAvecAdmin(string $suffixe = 'a'): array
    {
        $company = Company::create([
            'raison_sociale' => 'Entreprise Test '.$suffixe,
            'ville' => 'Casablanca',
        ]);

        $user = User::create([
            'company_id' => $company->id,
            'name' => 'Admin '.$suffixe,
            'email' => 'admin-'.$suffixe.'@test.ma',
            'password' => 'password',
            'role' => 'admin',
        ]);

        return [$user, $company];
    }
}
