<?php

namespace App\Support;

use App\Models\Produit;
use App\Models\Rucher;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Support\Facades\Gate;

/**
 * Menu regroupé en 5 entrées au plus (barre latérale sur ordinateur, barre du bas sur téléphone).
 * Les pages d'un même groupe sont reliées par des onglets sous le titre.
 */
class Navigation
{
    /** @return array<int,array{id:string,label:string,icone:string,route:string,actif:bool,enfants:array}> */
    public static function groupes(User $user): array
    {
        $groupes = [self::groupe('accueil', 'Accueil', 'accueil', [['Tableau de bord', 'dashboard', 'dashboard']])];

        if ($user->isAdministrateur()) {
            $groupes[] = self::groupe('admin', 'Exploitations', 'batiment', [['Exploitations', 'admin.exploitations.index', 'admin.exploitations.*']]);
            $groupes[] = self::groupe('utilisateurs', 'Utilisateurs', 'equipe', [['Utilisateurs', 'admin.utilisateurs.index', 'admin.utilisateurs.*']]);

            return self::marquer($groupes);
        }

        if (Gate::forUser($user)->allows('viewAny', Rucher::class)) {
            $groupes[] = self::groupe('elevage', 'Élevage', 'ruche', [
                ['Ruchers', 'ruchers.index', 'ruchers.*'],
                ['Ruches', 'ruches.index', 'ruches.*'],
                ['Santé', 'sante.index', 'sante.*'],
            ]);
            $groupes[] = self::groupe('production', 'Production', 'feuille', [
                ['Campagnes', 'campagnes.index', 'campagnes.*'],
                ['Activités', 'activites.index', 'activites.*'],
                ['Récoltes', 'recoltes.index', 'recoltes.*'],
            ]);
        }

        $commerce = [];
        if (Gate::forUser($user)->allows('viewAny', Produit::class)) {
            $commerce[] = ['Produits', 'produits.index', 'produits.*'];
            $commerce[] = ['Mouvements', 'mouvements.index', 'mouvements.*'];
        }
        if (Gate::forUser($user)->allows('viewAny', Vente::class)) {
            $commerce[] = ['Ventes', 'ventes.index', 'ventes.*'];
            $commerce[] = ['Clients', 'clients.index', 'clients.*'];
        }
        if ($commerce) {
            $groupes[] = self::groupe('commerce', $user->isResponsable() ? 'Commerce' : 'Stock', 'panier', $commerce);
        }

        if ($user->isResponsable()) {
            $groupes[] = self::groupe('pilotage', 'Pilotage', 'graphique', [
                ['Rapports', 'rapports.index', 'rapports.*'],
                ['Mon équipe', 'equipe.index', 'equipe.*'],
            ]);
        }

        return self::marquer($groupes);
    }

    /** @return array{id:string,label:string,icone:string,route:string,enfants:array} */
    private static function groupe(string $id, string $label, string $icone, array $enfants): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'icone' => $icone,
            'route' => $enfants[0][1],
            'enfants' => array_map(fn ($e) => ['label' => $e[0], 'route' => $e[1], 'motif' => $e[2]], $enfants),
        ];
    }

    private static function marquer(array $groupes): array
    {
        foreach ($groupes as &$g) {
            $g['actif'] = collect($g['enfants'])->contains(fn ($e) => request()->routeIs($e['motif']));
        }

        return $groupes;
    }
}
