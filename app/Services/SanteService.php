<?php

namespace App\Services;

use App\Exceptions\RegleMetierException;
use App\Models\Activite;
use App\Models\Produit;
use App\Models\Traitement;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Suivi sanitaire. Contrainte métier : après un traitement, le rucher est interdit de récolte
 * pendant le délai d'attente du produit (le miel ne doit pas contenir de résidus).
 */
class SanteService
{
    /** Appelé dans la transaction de l'ActiviteService, après la consommation de l'intrant. */
    public function enregistrerTraitement(Activite $activite, Produit $produit, string|int|float $quantite): ?Traitement
    {
        $delai = (int) $produit->delai_attente_jours;

        if ($delai <= 0 || ! $activite->rucher_id) {
            return null;
        }

        $traitement = new Traitement([
            'motif' => $activite->description,
            'quantite' => $quantite,
            'date_traitement' => $activite->date_activite->toDateString(),
            'fin_delai' => $activite->date_activite->copy()->addDays($delai)->toDateString(),
        ]);
        $traitement->exploitation_id = $activite->exploitation_id;
        $traitement->activite_id = $activite->id;
        $traitement->rucher_id = $activite->rucher_id;
        $traitement->ruche_id = $activite->ruche_id;
        $traitement->produit_id = $produit->id;
        $traitement->save();

        return $traitement;
    }

    /** Traitement dont le délai couvre encore la date donnée, pour ce rucher. */
    public function delaiEnCours(int $rucherId, Carbon $date): ?Traitement
    {
        return Traitement::where('rucher_id', $rucherId)
            ->whereDate('date_traitement', '<=', $date->toDateString())
            ->whereDate('fin_delai', '>=', $date->toDateString())
            ->orderByDesc('fin_delai')
            ->first();
    }

    public function verifierRecoltePossible(int $rucherId, Carbon $date): void
    {
        $traitement = $this->delaiEnCours($rucherId, $date);

        if ($traitement) {
            Log::channel('metier')->warning('Récolte refusée : délai d\'attente en cours.', [
                'rucher_id' => $rucherId,
                'fin_delai' => $traitement->fin_delai->toDateString(),
            ]);

            throw new RegleMetierException(sprintf(
                'Récolte interdite : le rucher est en délai d\'attente jusqu\'au %s (traitement « %s » du %s).',
                $traitement->fin_delai->format('d/m/Y'),
                $traitement->produit->nom,
                $traitement->date_traitement->format('d/m/Y'),
            ));
        }
    }

    /** Ruchers actuellement interdits de récolte. */
    public function ruchersBloques(): Collection
    {
        return Traitement::with(['rucher', 'produit'])
            ->whereDate('fin_delai', '>=', now()->toDateString())
            ->orderBy('fin_delai')
            ->get()
            ->unique('rucher_id');
    }
}
