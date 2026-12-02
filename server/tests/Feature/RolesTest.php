<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    private function creerUtilisateur(Company $company, string $role, string $suffixe): User
    {
        return User::create([
            'company_id' => $company->id,
            'name' => ucfirst($role).' '.$suffixe,
            'email' => $role.'-'.$suffixe.'@test.ma',
            'password' => 'password',
            'role' => $role,
        ]);
    }

    public function test_un_utilisateur_lecture_seule_recoit_403_sur_les_ecritures(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $user = $this->creerUtilisateur($company, 'user', 'a');
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);

        $message = 'Votre rôle ne permet pas cette action.';

        $this->actingAs($user, 'sanctum')->postJson('/api/clients', ['nom' => 'Nouveau'])
            ->assertForbidden()->assertJsonPath('message', $message);

        $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture', 'client_id' => $client->id, 'date' => '2026-12-02',
            'lignes' => [['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20]],
        ])->assertForbidden()->assertJsonPath('message', $message);

        $this->actingAs($user, 'sanctum')->postJson('/api/depenses', [
            'categorie' => 'loyer', 'montant' => 100, 'date' => '2026-12-02',
        ])->assertForbidden()->assertJsonPath('message', $message);

        $this->actingAs($user, 'sanctum')->putJson('/api/settings/company', ['raison_sociale' => 'X'])
            ->assertForbidden()->assertJsonPath('message', $message);

        $this->actingAs($user, 'sanctum')->getJson('/api/equipe')
            ->assertForbidden()->assertJsonPath('message', $message);

        $this->actingAs($user, 'sanctum')->postJson('/api/equipe', [
            'name' => 'N', 'email' => 'n@test.ma', 'password' => 'password123', 'role' => 'user',
        ])->assertForbidden()->assertJsonPath('message', $message);

        // Mais la lecture fonctionne.
        $this->actingAs($user, 'sanctum')->getJson('/api/clients')->assertOk();
        $this->actingAs($user, 'sanctum')->getJson('/api/dashboard')->assertOk();
        $this->actingAs($user, 'sanctum')->getJson('/api/depenses')->assertOk();
    }

    public function test_un_assistant_ne_peut_pas_toucher_aux_parametres_ni_a_l_equipe(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $assistant = $this->creerUtilisateur($company, 'assistant', 'a');

        $this->actingAs($assistant, 'sanctum')->putJson('/api/settings/company', ['raison_sociale' => 'X'])
            ->assertForbidden();
        $this->actingAs($assistant, 'sanctum')->putJson('/api/settings/templates', ['facture' => 'azur'])
            ->assertForbidden();
        $this->actingAs($assistant, 'sanctum')->putJson('/api/settings/numerotation', ['facture' => 'F'])
            ->assertForbidden();
        $this->actingAs($assistant, 'sanctum')->getJson('/api/equipe')->assertForbidden();
        $this->actingAs($assistant, 'sanctum')->getJson('/api/settings/company')->assertOk();
    }

    public function test_un_assistant_peut_creer_des_clients_et_des_documents(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $assistant = $this->creerUtilisateur($company, 'assistant', 'a');

        $client = $this->actingAs($assistant, 'sanctum')->postJson('/api/clients', ['nom' => 'Client Assistant']);
        $client->assertCreated();
        $clientId = $client->json('client.id');

        $this->actingAs($assistant, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture', 'client_id' => $clientId, 'date' => '2026-12-02',
            'lignes' => [['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20]],
        ])->assertCreated();
    }

    public function test_un_admin_peut_modifier_les_parametres_et_gerer_l_equipe(): void
    {
        [$admin, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($admin, 'sanctum')->putJson('/api/settings/company', ['raison_sociale' => 'Nouveau Nom'])
            ->assertOk()->assertJsonPath('company.raison_sociale', 'Nouveau Nom');

        $this->actingAs($admin, 'sanctum')->getJson('/api/equipe')->assertOk();
    }
}
