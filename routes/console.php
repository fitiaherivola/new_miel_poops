<?php

use App\Jobs\GenererAlertesExploitation;
use App\Models\Exploitation;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Alertes quotidiennes : un job (file d'attente) par exploitation active.
// Stocks sous le seuil et campagnes en cours arrivant à échéance (7 jours).
Artisan::command('alertes:generer', function () {
    $ids = Exploitation::where('statut', 'active')->pluck('id');

    $ids->each(fn (int $id) => GenererAlertesExploitation::dispatch($id));

    $this->info("{$ids->count()} job(s) d'alertes envoyé(s) à la file d'attente (php artisan queue:work pour les traiter).");
})->purpose('Envoie à la file d\'attente la génération des alertes de chaque exploitation')->dailyAt('06:00');
