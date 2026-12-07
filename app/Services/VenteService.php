<?php

namespace App\Services;

use App\Enums\CategorieOperation;
use App\Enums\CategorieProduit;
use App\Enums\OrigineMouvement;
use App\Exceptions\RegleMetierException;
use App\Models\Client;
use App\Models\OperationFinanciere;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Une vente est une seule transaction : lignes, sorties de stock et recette.
 * Si un produit manque, rien n'est enregistré.
 */
class VenteService
{
    public function __construct(
        private readonly StockService $stock,
        private readonly FinanceService $finance,
    ) {}

    /**
     * Annule une vente : les quantités retournent en stock et la recette est retirée des finances.
     * La vente reste visible, marquée « annulée » (traçabilité). Irréversible.
     */
    public function annuler(User $user, Vente $vente): Vente
    {
        return DB::transaction(function () use ($user, $vente) {
            $verrouillee = Vente::lockForUpdate()->findOrFail($vente->id);

            if ((int) $verrouillee->exploitation_id !== (int) $user->exploitation_id) {
                throw new RegleMetierException('Vente étrangère à votre exploitation.');
            }

            if ($verrouillee->estAnnulee()) {
                throw new RegleMetierException('Cette vente est déjà annulée.');
            }

            foreach ($verrouillee->lignes as $ligne) {
                $this->stock->entrer(Produit::withTrashed()->findOrFail($ligne->produit_id), $ligne->quantite, OrigineMouvement::Retour, $user, ['vente_id' => $verrouillee->id]);
            }

            OperationFinanciere::where('vente_id', $verrouillee->id)->delete();

            $verrouillee->forceFill(['annulee_at' => now(), 'annulee_par' => $user->id])->save();

            Log::channel('metier')->info('Vente annulée.', ['vente_id' => $verrouillee->id, 'user_id' => $user->id]);

            return $verrouillee;
        });
    }

    /**
     * @param  array<int, array{produit_id: int, quantite: string|int|float, prix_unitaire: string|int|float}>  $lignes
     */
    public function enregistrer(User $user, array $donnees, array $lignes): Vente
    {
        if ($lignes === []) {
            throw new RegleMetierException('Une vente contient au moins un produit.');
        }

        return DB::transaction(function () use ($user, $donnees, $lignes) {
            $client = Client::findOrFail($donnees['client_id']);
            $date = Carbon::parse($donnees['date_vente'])->startOfDay();
            $categorie = CategorieOperation::from($donnees['categorie']);

            if ((int) $client->exploitation_id !== (int) $user->exploitation_id) {
                throw new RegleMetierException('Client étranger à votre exploitation.');
            }

            if ($date->isFuture()) {
                throw new RegleMetierException('La date de vente ne peut pas être dans le futur.');
            }

            $vente = new Vente([
                'client_id' => $client->id,
                'date_vente' => $date->toDateString(),
                'total' => 0,
            ]);
            $vente->exploitation_id = $user->exploitation_id;
            $vente->user_id = $user->id;
            $vente->save();
            $total = BigDecimal::zero()->toScale(2);

            foreach ($lignes as $ligne) {
                $produit = Produit::findOrFail($ligne['produit_id']);

                if ((int) $produit->exploitation_id !== (int) $user->exploitation_id
                    || $produit->categorie !== CategorieProduit::ProduitFini) {
                    throw new RegleMetierException('Seuls les produits finis de votre exploitation peuvent être vendus.');
                }

                $montant = BigDecimal::of((string) $ligne['quantite'])
                    ->multipliedBy((string) $ligne['prix_unitaire'])
                    ->toScale(2, RoundingMode::HALF_UP);

                $vente->lignes()->create([
                    'produit_id' => $produit->id,
                    'quantite' => $ligne['quantite'],
                    'prix_unitaire' => $ligne['prix_unitaire'],
                    'montant' => (string) $montant,
                ]);

                $this->stock->sortir($produit, $ligne['quantite'], OrigineMouvement::Vente, $user, ['vente_id' => $vente->id]);
                $total = $total->plus($montant);
            }

            $vente->update(['total' => (string) $total]);
            $this->finance->enregistrerRecette($user, (string) $total, $categorie, "Vente à {$client->nom}", ['vente_id' => $vente->id], $date);

            return $vente;
        });
    }
}
