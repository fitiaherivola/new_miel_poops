<?php

namespace App\Providers;

use App\Services\AlerteService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mots de passe : 8 caractères minimum, lettres et chiffres ; non compromis (liste publique) en production.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());

        // Traçabilité : échecs de connexion et verrouillages.
        Event::listen(Failed::class, fn (Failed $e) => Log::channel('metier')->warning('Échec de connexion.', [
            'email' => $e->credentials['email'] ?? null,
            'ip' => request()->ip(),
        ]));
        Event::listen(Lockout::class, fn (Lockout $e) => Log::channel('metier')->warning('Compte temporairement verrouillé (trop de tentatives).', [
            'ip' => $e->request->ip(),
        ]));

        // À l'affichage de la cloche, les échéances du responsable sont vérifiées :
        // aucune commande à lancer pour les voir dans l'interface.
        View::composer('components.cloche', function () {
            $user = Auth::user();

            // Au plus une vérification toutes les 15 minutes par exploitation (évite des requêtes à chaque page).
            if ($user?->isResponsable() && $user->exploitation_id
                && Cache::add("alertes.echeances.{$user->exploitation_id}", true, now()->addMinutes(15))) {
                app(AlerteService::class)->echeances($user->exploitation_id);
            }
        });
    }
}
