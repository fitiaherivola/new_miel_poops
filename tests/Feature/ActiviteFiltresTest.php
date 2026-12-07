<?php

namespace Tests\Feature;

use App\Models\Activite;
use App\Models\Exploitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Recherche, filtres, tri et pagination de la liste des activités (cahier des charges §15). */
class ActiviteFiltresTest extends TestCase
{
    use RefreshDatabase;

    private Exploitation $exploitation;

    private User $responsable;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->exploitation = Exploitation::factory()->create();
        $this->responsable = User::factory()->responsable($this->exploitation)->create();
        $this->actingAs($this->responsable);
    }

    private function activite(array $attributs): Activite
    {
        return Activite::factory()->create(['exploitation_id' => $this->exploitation->id, 'user_id' => $this->responsable->id] + $attributs);
    }

    public function test_filtre_par_periode_et_recherche(): void
    {
        $this->activite(['description' => 'Visite printemps', 'date_activite' => '2026-03-10']);
        $this->activite(['description' => 'Visite automne', 'date_activite' => '2026-10-10']);

        $this->get('/activites?du=2026-09-01&au=2026-12-31')->assertSee('Visite automne')->assertDontSee('Visite printemps');
        $this->get('/activites?q=printemps')->assertSee('Visite printemps')->assertDontSee('Visite automne');
    }

    public function test_filtre_par_auteur_et_tri(): void
    {
        $autre = User::factory()->agent($this->exploitation)->create();
        $this->activite(['description' => 'Par le responsable', 'date_activite' => '2026-01-01']);
        Activite::factory()->create(['exploitation_id' => $this->exploitation->id, 'user_id' => $autre->id, 'description' => 'Par l\'agent', 'date_activite' => '2026-02-01']);

        $this->get('/activites?user_id='.$autre->id)->assertSee('Par l&#039;agent', false)->assertDontSee('Par le responsable');

        $ordre = $this->get('/activites?tri=date&sens=asc')->assertOk()->getContent();
        $this->assertSame('01/01/2026', substr($ordre, strpos($ordre, '01/01/2026'), 10));
        $this->assertLessThan(strpos($ordre, '01/02/2026'), strpos($ordre, '01/01/2026'));
    }

    public function test_parametres_invalides_refuses(): void
    {
        $this->get('/activites?tri=password')->assertSessionHasErrors('tri');
        $this->get('/activites?du=2026-05-01&au=2026-04-01')->assertSessionHasErrors('au');
    }

    public function test_pagination(): void
    {
        Activite::factory()->count(20)->create(['exploitation_id' => $this->exploitation->id, 'user_id' => $this->responsable->id]);

        $this->get('/activites')->assertOk()->assertSee('page=2');
    }
}
