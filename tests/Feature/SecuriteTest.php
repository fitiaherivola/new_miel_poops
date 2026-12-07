<?php

namespace Tests\Feature;

use App\Models\Exploitation;
use App\Models\Rucher;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

/** Validation et sécurité (cahier des charges §26) : XSS, mass assignment, authentification, autorisations, en-têtes. */
class SecuriteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_toutes_les_routes_metier_exigent_une_connexion(): void
    {
        $publiques = ['/', 'login', 'register', 'forgot-password', 'up', 'reset-password/{token}', 'verify-email/{id}/{hash}', 'api/login'];

        $verifiees = 0;
        collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $r) => in_array('GET', $r->methods()) && ! in_array($r->uri(), $publiques) && ! str_starts_with($r->uri(), 'storage') && ! str_starts_with($r->uri(), 'sanctum'))
            ->each(function (LaravelRoute $route) use (&$verifiees) {
                $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
                $reponse = $this->get('/'.ltrim($uri, '/'));
                $this->assertContains($reponse->getStatusCode(), [302, 401], "La route {$route->uri()} est accessible sans connexion.");
                $verifiees++;
            });

        $this->assertGreaterThan(15, $verifiees);
    }

    public function test_les_donnees_saisies_sont_echappees_contre_le_xss(): void
    {
        $e = Exploitation::factory()->create();
        $this->actingAs(User::factory()->responsable($e)->create());
        Rucher::factory()->create(['exploitation_id' => $e->id, 'nom' => '<script>alert(1)</script>']);

        $this->get('/ruchers')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_l_inscription_ignore_le_role_et_l_exploitation_envoyes_par_le_client(): void
    {
        $this->post('/register', [
            'name' => 'Pirate', 'email' => 'pirate@example.com',
            'password' => 'Motdepasse2026', 'password_confirmation' => 'Motdepasse2026',
            'exploitation_nom' => 'Ferme', 'localisation' => 'Tana', 'type' => 'familiale',
            'role' => 'administrateur', 'exploitation_id' => 999, 'actif' => 0,
        ]);

        $u = User::where('email', 'pirate@example.com')->firstOrFail();
        $this->assertTrue($u->isResponsable());
        $this->assertNotSame(999, $u->exploitation_id);
    }

    public function test_les_modeles_sensibles_refusent_l_assignation_en_masse(): void
    {
        foreach ([\App\Models\OperationFinanciere::class, \App\Models\MouvementStock::class] as $classe) {
            $this->assertSame([], (new $classe)->getFillable());
        }

        $this->assertNotContains('exploitation_id', (new Vente)->getFillable());
        $this->assertNotContains('user_id', (new Vente)->getFillable());
        $this->assertNotContains('role', (new User)->getFillable());
        $this->assertNotContains('exploitation_id', (new User)->getFillable());
    }

    public function test_les_en_tetes_de_securite_sont_presents(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_les_mots_de_passe_faibles_sont_refuses(): void
    {
        foreach (['court1', 'seulementdeslettres', '1234567890'] as $faible) {
            $this->assertTrue(Validator::make(['p' => $faible], ['p' => Password::defaults()])->fails(), $faible);
        }
        $this->assertFalse(Validator::make(['p' => 'Motdepasse2026'], ['p' => Password::defaults()])->fails());
    }

    public function test_un_agent_ne_peut_pas_atteindre_les_pages_du_responsable_ni_de_l_admin(): void
    {
        $this->actingAs(User::factory()->agent(Exploitation::factory()->create())->create());

        foreach (['/rapports', '/equipe', '/ventes', '/clients', '/admin/utilisateurs', '/admin/exploitations'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_les_echecs_de_connexion_sont_journalises(): void
    {
        Log::shouldReceive('channel')->with('metier')->once()->andReturnSelf();
        Log::shouldReceive('warning')->once()->withArgs(fn (string $message) => str_contains($message, 'Échec de connexion'));

        $this->post('/login', ['email' => 'inconnu@example.com', 'password' => 'mauvais']);
    }
}
