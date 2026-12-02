<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewDocumentTypesTest extends TestCase
{
    use RefreshDatabase;

    private function lignes(): array
    {
        return [['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20]];
    }

    public function test_on_peut_creer_un_document_de_chaque_nouveau_type_avec_la_bonne_numerotation(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);
        $annee = now()->format('Y');

        $attendus = [
            'facture_proforma' => 'PRO',
            'facture_acompte' => 'ACP',
            'bon_reception' => 'BR',
            'bon_entree' => 'BE',
            'bon_sortie' => 'BS',
            'bon_retour' => 'BRT',
        ];

        foreach ($attendus as $type => $prefixe) {
            $response = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
                'type' => $type,
                'client_id' => $client->id,
                'date' => $annee.'-12-02',
                'lignes' => $this->lignes(),
            ]);

            $response->assertCreated()
                ->assertJsonPath('document.numero', $prefixe.'-'.$annee.'-0001')
                ->assertJsonPath('document.total_ht', '100.00')
                ->assertJsonPath('document.total_tva', '20.00')
                ->assertJsonPath('document.total_ttc', '120.00')
                // Pas de paiements pour les autres types que « facture ».
                ->assertJsonPath('document.montant_paye', 0)
                ->assertJsonPath('document.reste_a_payer', 0);
        }
    }

    public function test_les_sept_modeles_sont_acceptes_et_un_modele_inconnu_est_rejete(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);

        foreach (['classique', 'moderne', 'minimal', 'elegant', 'corporate', 'azur', 'terracotta'] as $template) {
            $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
                'type' => 'devis',
                'client_id' => $client->id,
                'date' => '2026-12-02',
                'template' => $template,
                'lignes' => $this->lignes(),
            ])->assertCreated()->assertJsonPath('document.template', $template);
        }

        $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'devis',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'template' => 'inconnu',
            'lignes' => $this->lignes(),
        ])->assertStatus(422);
    }

    public function test_les_parametres_de_modeles_couvrent_les_douze_types(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($user, 'sanctum')->putJson('/api/settings/templates', [
            'facture_proforma' => 'elegant',
            'bon_reception' => 'azur',
            'bon_retour' => 'terracotta',
        ])->assertOk()
            ->assertJsonPath('templates.facture_proforma', 'elegant')
            ->assertJsonPath('templates.bon_reception', 'azur')
            ->assertJsonPath('templates.bon_retour', 'terracotta')
            ->assertJsonPath('templates.facture', 'classique');

        $this->actingAs($user, 'sanctum')->putJson('/api/settings/numerotation', [
            'facture_proforma' => 'PF',
        ])->assertOk()->assertJsonPath('prefixes.facture_proforma', 'PF');
    }
}
