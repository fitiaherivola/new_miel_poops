<?php

namespace Tests\Feature;

use App\Jobs\GenererAlertesExploitation;
use App\Models\Exploitation;
use App\Models\OperationFinanciere;
use App\Models\Produit;
use App\Models\Ruche;
use App\Models\Rucher;
use App\Models\User;
use App\Services\RapportService;
use App\Support\CacheExploitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Jobs, cache, API Resources et journalisation. */
class ArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_commande_d_alertes_envoie_un_job_par_exploitation_active(): void
    {
        Queue::fake();
        $actives = Exploitation::factory()->count(2)->create(['statut' => 'active']);
        Exploitation::factory()->create(['statut' => 'suspendue']);

        Artisan::call('alertes:generer');

        Queue::assertPushed(GenererAlertesExploitation::class, 2);
        Queue::assertPushed(GenererAlertesExploitation::class, fn ($job) => $job->exploitationId === $actives->first()->id);
    }

    public function test_le_job_cree_l_alerte_de_stock_critique_pour_son_exploitation_seulement(): void
    {
        $a = Exploitation::factory()->create();
        $b = Exploitation::factory()->create();
        $respA = User::factory()->responsable($a)->create();
        $respB = User::factory()->responsable($b)->create();

        foreach ([$a, $b] as $e) {
            $p = Produit::factory()->create(['exploitation_id' => $e->id, 'seuil_minimum' => 10]);
            $p->forceFill(['quantite_disponible' => 2])->save();
        }

        GenererAlertesExploitation::dispatchSync($a->id);

        $this->assertSame(1, $respA->unreadNotifications()->count());
        $this->assertSame(0, $respB->unreadNotifications()->count());
    }

    public function test_le_cache_est_invalide_quand_une_donnee_change(): void
    {
        $e = Exploitation::factory()->create();
        $this->actingAs(User::factory()->responsable($e)->create());
        $rapports = app(RapportService::class);
        $annee = (int) today()->year;

        $this->assertSame(0.0, (float) $rapports->annuel($e->id, $annee)['depenses']);

        // Nouvelle donnée, via le modèle : le cache doit être invalidé par le trait.
        (new OperationFinanciere)->forceFill([
            'type' => 'depense', 'categorie' => 'autre_depense', 'libelle' => 'test',
            'montant' => 500, 'date_operation' => today(), 'exploitation_id' => $e->id,
        ])->save();

        $this->assertSame(500.0, (float) $rapports->annuel($e->id, $annee)['depenses']);
    }

    public function test_le_cache_d_une_exploitation_n_invalide_pas_celui_d_une_autre(): void
    {
        $versionB = Cache::get('exploitation.2.version', 1);
        CacheExploitation::invalider(1);

        $this->assertSame($versionB, Cache::get('exploitation.2.version', 1));
        $this->assertSame(2, Cache::get('exploitation.1.version'));
    }

    public function test_l_api_renvoie_des_ressources_structurees(): void
    {
        $e = Exploitation::factory()->create();
        $rucher = Rucher::factory()->create(['exploitation_id' => $e->id]);
        Ruche::factory()->create(['rucher_id' => $rucher->id, 'exploitation_id' => $e->id]);
        $user = User::factory()->agent($e)->create();

        $jeton = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->json('token');

        $this->withToken($jeton)->getJson('/api/ruches')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'code', 'statut', 'rucher' => ['id', 'nom']]], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.exploitation_id');
    }
}
