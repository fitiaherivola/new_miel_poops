<?php

namespace App\Http\Controllers;

use App\Enums\StatutCampagne;
use App\Enums\TypeActivite;
use App\Exceptions\ProduitArchiveException;
use App\Exceptions\RegleMetierException;
use App\Exceptions\StockInsuffisantException;
use App\Http\Requests\StoreActiviteRequest;
use App\Models\Activite;
use App\Models\Campagne;
use App\Models\Produit;
use App\Models\Ruche;
use App\Models\Rucher;
use App\Models\User;
use App\Services\ActiviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ActiviteController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Activite::class);

        $filtres = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string'],
            'rucher_id' => ['nullable', 'integer'],
            'campagne_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
            'tri' => ['nullable', 'in:date,type,rucher'],
            'sens' => ['nullable', 'in:asc,desc'],
        ]);

        $type = TypeActivite::tryFrom((string) ($filtres['type'] ?? ''));
        $rucherId = (int) ($filtres['rucher_id'] ?? 0) ?: null;
        $campagneId = (int) ($filtres['campagne_id'] ?? 0) ?: null;
        $userId = (int) ($filtres['user_id'] ?? 0) ?: null;
        $q = trim((string) ($filtres['q'] ?? ''));
        $tri = $filtres['tri'] ?? 'date';
        $sens = $filtres['sens'] ?? 'desc';

        $activites = Activite::query()
            ->with(['rucher', 'ruche', 'campagne', 'user'])
            ->when($type, fn ($qb) => $qb->where('type', $type->value))
            ->when($rucherId, fn ($qb) => $qb->where('rucher_id', $rucherId))
            ->when($campagneId, fn ($qb) => $qb->where('campagne_id', $campagneId))
            ->when($userId, fn ($qb) => $qb->where('user_id', $userId))
            ->when($filtres['du'] ?? null, fn ($qb, $du) => $qb->whereDate('date_activite', '>=', $du))
            ->when($filtres['au'] ?? null, fn ($qb, $au) => $qb->whereDate('date_activite', '<=', $au))
            ->when($q !== '', fn ($qb) => $qb->where(fn ($w) => $w
                ->where('description', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('etat_constate', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->orderBy(['date' => 'date_activite', 'type' => 'type', 'rucher' => 'rucher_id'][$tri], $sens)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('activites.index', [
            'activites' => $activites,
            'ruchers' => Rucher::orderBy('nom')->get(['id', 'nom']),
            'campagnes' => Campagne::orderByDesc('date_debut')->get(['id', 'code', 'nom']),
            'utilisateurs' => User::where('exploitation_id', $request->user()->exploitation_id)->orderBy('name')->get(['id', 'name']),
            'type' => $type, 'rucherId' => $rucherId, 'campagneId' => $campagneId, 'userId' => $userId,
            'q' => $q, 'tri' => $tri, 'sens' => $sens,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Activite::class);

        return view('activites.create', [
            'campagnes' => Campagne::where('statut', '!=', StatutCampagne::Annulee->value)->orderByDesc('date_debut')->get(),
            'ruchers' => Rucher::orderBy('nom')->get(['id', 'nom']),
            'ruches' => Ruche::with('rucher')->orderBy('code')->get(),
            'produits' => Produit::where('actif', true)->orderBy('nom')->get(),
            'campagneId' => $request->integer('campagne_id') ?: null,
        ]);
    }

    public function store(StoreActiviteRequest $request, ActiviteService $service): RedirectResponse
    {
        try {
            $activite = $service->enregistrer(
                $request->user(),
                $request->safe()->except('intrants'),
                $request->validated('intrants') ?? [],
            );
        } catch (RegleMetierException|StockInsuffisantException|ProduitArchiveException|InvalidArgumentException $e) {
            return back()->withInput()->with('erreur', $e->getMessage());
        }

        return redirect()->route('activites.show', $activite)->with('status', 'Activité enregistrée.');
    }

    public function show(Activite $activite): View
    {
        $this->authorize('view', $activite);

        $activite->load(['rucher', 'ruche', 'colonie', 'campagne', 'user', 'mouvements.produit']);

        return view('activites.show', compact('activite'));
    }
}
