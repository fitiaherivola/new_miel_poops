<?php

namespace Tests\Feature;

use App\Enums\CategorieProduit;
use App\Models\Campagne;
use App\Models\Exploitation;
use App\Models\Produit;
use App\Models\Rucher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SanteTest extends TestCase
{
    use RefreshDatabase;

    private Exploitation $exploitation;

    private Rucher $rucher;

    private Campagne $campagne;

    private Produit $miel;

    private Produit $traitement;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->exploitation = Exploitation::factory()->create();
        $this->actingAs(User::factory()->responsable($this->exploitation)->create());
        $this->rucher = Rucher::factory()->create(['exploitation_id' => $this->exploitation->id]);
        $this->campagne = Campagne::factory()->create(['rucher_id' => $this->rucher->id]);
        $this->miel = Produit::factory()->create(['exploitation_id' => $this->exploitation->id, 'categorie' => CategorieProduit::ProduitFini]);
        $this->traitement = Produit::factory()->create([
            'exploitation_id' => $this->exploitation->id,
            'categorie' => CategorieProduit::EntretienTraitement,
            'delai_attente_jours' => 10,
        ]);
        $this->traitement->forceFill(['quantite_disponible' => 5])->save();
    }

    private function traiter(string $date)
    {
        return $this->post('/activites', [
            'type' => 'intervention_sanitaire',
            'date_activite' => $date,
            'description' => 'Varroa',
            'rucher_id' => $this->rucher->id,
            'intrants' => [['produit_id' => $this->traitement->id, 'quantite' => '1']],
        ]);
    }

    private function recolter()
    {
        return $this->post('/recoltes', [
            'campagne_id' => $this->campagne->id,
            'produit_id' => $this->miel->id,
            'date_recolte' => now()->toDateString(),
            'quantite' => '4',
        ]);
    }

    public function test_un_traitement_cree_un_delai_et_interdit_la_recolte(): void
    {
        $this->traiter(now()->subDays(3)->toDateString())->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('traitements', [
            'rucher_id' => $this->rucher->id,
            'fin_delai' => now()->subDays(3)->addDays(10)->toDateString().' 00:00:00',
        ]);

        $this->recolter()->assertSessionHas('erreur');
        $this->assertDatabaseCount('recoltes', 0);
        $this->get('/sante')->assertOk()->assertSee('Récolte interdite');
    }

    public function test_la_recolte_redevient_possible_apres_le_delai(): void
    {
        $this->traiter(now()->subDays(20)->toDateString());

        $this->recolter()->assertSessionHas('status');
        $this->assertDatabaseCount('recoltes', 1);
    }

    public function test_un_produit_sans_delai_ne_bloque_pas(): void
    {
        $this->traitement->forceFill(['delai_attente_jours' => null])->save();
        $this->traiter(now()->toDateString());

        $this->assertDatabaseCount('traitements', 0);
        $this->recolter()->assertSessionHas('status');
    }

    public function test_le_delai_d_une_autre_exploitation_n_est_pas_visible(): void
    {
        $this->traiter(now()->toDateString());

        $autre = Exploitation::factory()->create();
        $this->actingAs(User::factory()->responsable($autre)->create());

        $this->get('/sante')->assertOk()->assertDontSee('Varroa')->assertSee('Aucun rucher en délai');
    }
}
