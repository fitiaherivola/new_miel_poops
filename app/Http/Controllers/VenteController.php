<?php

namespace App\Http\Controllers;

use App\Enums\CategorieProduit;
use App\Exceptions\ProduitArchiveException;
use App\Exceptions\RegleMetierException;
use App\Exceptions\StockInsuffisantException;
use App\Http\Requests\StoreVenteRequest;
use App\Models\Client;
use App\Models\Produit;
use App\Models\Vente;
use App\Services\VenteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class VenteController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Vente::class);

        return view('ventes.index', [
            'ventes' => Vente::with(['client', 'lignes.produit'])
                ->orderByDesc('date_vente')->orderByDesc('id')->paginate(15),
            'clients' => Client::orderBy('nom')->get(),
            'produits' => Produit::where('actif', true)
                ->where('categorie', CategorieProduit::ProduitFini->value)->orderBy('nom')->get(),
        ]);
    }

    public function annuler(Request $request, Vente $vente, VenteService $service): RedirectResponse
    {
        $this->authorize('annuler', $vente);

        try {
            $service->annuler($request->user(), $vente);
        } catch (RegleMetierException|StockInsuffisantException|ProduitArchiveException $e) {
            return back()->with('erreur', $e->getMessage());
        }

        return back()->with('status', 'Vente annulée : stock rétabli et recette retirée.');
    }

    public function store(StoreVenteRequest $request, VenteService $service): RedirectResponse
    {
        try {
            $service->enregistrer($request->user(), $request->safe()->except('lignes'), $request->validated('lignes'));
        } catch (RegleMetierException|StockInsuffisantException|ProduitArchiveException|InvalidArgumentException $e) {
            return back()->withInput()->with('erreur', $e->getMessage());
        }

        return redirect()->route('ventes.index')->with('status', 'Vente enregistrée : stock mis à jour et recette créée.');
    }
}
