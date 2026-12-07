<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Ruche;
use App\Models\Rucher;
use App\Models\User;
use App\Services\MeteoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Météo du rucher (Open-Meteo simulé) et mesures de température des contrôles. */
class MeteoTest extends TestCase
{
    use RefreshDatabase;

    private Exploitation $exploitation;

    private Rucher $rucher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();

        $this->exploitation = Exploitation::factory()->create();
        $this->actingAs(User::factory()->agent($this->exploitation)->create());
        $this->rucher = Rucher::factory()->create(['exploitation_id' => $this->exploitation->id, 'latitude' => -19.87, 'longitude' => 47.03]);
    }

    private function fauxOpenMeteo(float $temperature = 24.0, float $vent = 8.0, float $pluie = 0.0): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([
            'current' => ['temperature_2m' => $temperature, 'relative_humidity_2m' => 61, 'wind_speed_10m' => $vent, 'precipitation' => $pluie],
            'daily' => ['time' => ['2026-12-07', '2026-12-08'], 'temperature_2m_min' => [14.0, 15.0], 'temperature_2m_max' => [27.0, 28.0]],
        ])]);
    }

    public function test_la_meteo_du_rucher_est_renvoyee_avec_un_conseil(): void
    {
        $this->fauxOpenMeteo(24.0);

        $this->getJson("/ruchers/{$this->rucher->id}/meteo")
            ->assertOk()
            ->assertJsonPath('disponible', true)
            ->assertJsonPath('temperature', 24)
            ->assertJsonPath('conseil.niveau', 'ok')
            ->assertJsonCount(2, 'previsions');
    }

    public function test_la_meteo_est_mise_en_cache(): void
    {
        $this->fauxOpenMeteo();

        $this->getJson("/ruchers/{$this->rucher->id}/meteo")->assertOk();
        $this->getJson("/ruchers/{$this->rucher->id}/meteo")->assertOk();

        Http::assertSentCount(1);
    }

    public function test_une_panne_du_service_meteo_ne_casse_pas_l_application(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response('erreur', 500)]);

        $this->getJson("/ruchers/{$this->rucher->id}/meteo")
            ->assertOk()
            ->assertJsonPath('disponible', false);
    }

    public function test_sans_coordonnees_aucune_requete_externe(): void
    {
        $sans = Rucher::factory()->create(['exploitation_id' => $this->exploitation->id, 'latitude' => null, 'longitude' => null]);

        $this->getJson("/ruchers/{$sans->id}/meteo")->assertJsonPath('disponible', false);
        Http::assertNothingSent();
    }

    public function test_la_meteo_d_une_autre_exploitation_est_interdite(): void
    {
        $autre = Rucher::factory()->create(['exploitation_id' => Exploitation::factory()->create()->id, 'latitude' => 1, 'longitude' => 1]);

        $this->getJson("/ruchers/{$autre->id}/meteo")->assertNotFound();
    }

    public function test_les_conseils_selon_les_conditions(): void
    {
        $service = new MeteoService;

        $this->assertSame('ok', $service->conseil(24, 5, 0)['niveau']);
        $this->assertSame('deconseille', $service->conseil(8, 5, 0)['niveau']);   // grappe
        $this->assertSame('deconseille', $service->conseil(24, 5, 1.2)['niveau']); // pluie
        $this->assertSame('deconseille', $service->conseil(24, 30, 0)['niveau']);  // vent
        $this->assertSame('prudence', $service->conseil(12, 5, 0)['niveau']);
        $this->assertSame('prudence', $service->conseil(36, 5, 0)['niveau']);
    }

    public function test_temperature_dans_la_ruche_interpretee(): void
    {
        $this->assertSame('ok', MeteoService::etatTemperatureRuche(35)['niveau']);
        $this->assertSame('alerte', MeteoService::etatTemperatureRuche(30)['niveau']);
        $this->assertSame('alerte', MeteoService::etatTemperatureRuche(39)['niveau']);
    }

    public function test_un_controle_enregistre_les_temperatures_et_les_valeurs_absurdes_sont_refusees(): void
    {
        $ruche = Ruche::factory()->create(['exploitation_id' => $this->exploitation->id, 'rucher_id' => $this->rucher->id]);

        $this->post('/activites', [
            'type' => 'inspection_ruche', 'date_activite' => now()->toDateString(), 'ruche_id' => $ruche->id,
            'temperature_ruche' => '35.2', 'temperature_exterieure' => '24', 'humidite' => 60,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activites', ['ruche_id' => $ruche->id, 'temperature_ruche' => 35.2, 'humidite' => 60]);

        $this->post('/activites', [
            'type' => 'inspection_ruche', 'date_activite' => now()->toDateString(), 'ruche_id' => $ruche->id,
            'temperature_ruche' => '350', 'humidite' => 140,
        ])->assertSessionHasErrors(['temperature_ruche', 'humidite']);

        $this->get("/ruches/{$ruche->id}")->assertOk()->assertSee('35.2 °C');
    }

    public function test_les_coordonnees_sont_deduites_du_lieu_a_la_creation_du_rucher(): void
    {
        Http::fake(['geocoding-api.open-meteo.com/*' => Http::response(['results' => [['latitude' => -19.86595, 'longitude' => 47.03333]]])]);
        $this->actingAs(User::factory()->responsable($this->exploitation)->create());

        $this->post('/ruchers', [
            'code' => 'NEW-1', 'nom' => 'Nouveau', 'localisation' => 'Antsirabe', 'capacite_max' => 10, 'etat' => 'actif',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ruchers', ['code' => 'NEW-1', 'latitude' => -19.86595]);
    }
}
