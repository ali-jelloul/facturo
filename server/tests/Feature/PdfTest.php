<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_pdf_d_une_facture_est_un_vrai_pdf(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create([
            'company_id' => $company->id,
            'nom' => 'Client Test',
            'adresse' => '1, Rue Test',
            'ville' => 'Casablanca',
        ]);

        $creation = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
            'type' => 'facture',
            'client_id' => $client->id,
            'date' => '2026-12-02',
            'lignes' => [
                ['designation' => 'Consultation', 'quantite' => 2, 'prix_ht' => 850, 'taux_tva' => 20],
            ],
        ]);
        $id = $creation->json('document.id');

        $response = $this->actingAs($user, 'sanctum')->get('/api/documents/'.$id.'/pdf');

        $response->assertOk();
        $this->assertEquals('application/pdf', $response->headers->get('Content-Type'));
        $contenu = $response->getContent();
        $this->assertNotEmpty($contenu);
        $this->assertStringStartsWith('%PDF', $contenu);
    }

    public function test_le_pdf_fonctionne_pour_les_sept_modeles(): void
    {
        [$user, $company] = AuthTest::creerEntrepriseAvecAdmin();
        $client = Client::create(['company_id' => $company->id, 'nom' => 'Client Test']);

        foreach (['classique', 'moderne', 'minimal', 'elegant', 'corporate', 'azur', 'terracotta'] as $template) {
            $creation = $this->actingAs($user, 'sanctum')->postJson('/api/documents', [
                'type' => 'devis',
                'client_id' => $client->id,
                'date' => '2026-12-02',
                'template' => $template,
                'lignes' => [
                    ['designation' => 'Prestation', 'quantite' => 1, 'prix_ht' => 100, 'taux_tva' => 20],
                ],
            ]);
            $id = $creation->json('document.id');

            $response = $this->actingAs($user, 'sanctum')->get('/api/documents/'.$id.'/pdf');
            $response->assertOk();
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_le_pdf_d_un_document_inexistant_retourne_404(): void
    {
        [$user] = AuthTest::creerEntrepriseAvecAdmin();

        $this->actingAs($user, 'sanctum')->get('/api/documents/999999/pdf')->assertNotFound();
    }
}
