<?php

namespace App\Http\Controllers;

use App\Models\Rucher;
use App\Models\Traitement;
use App\Services\SanteService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Suivi sanitaire : traitements réalisés et ruchers en délai d'attente (récolte interdite). */
class SanteController extends Controller
{
    public function index(Request $request, SanteService $sante): View
    {
        $this->authorize('viewAny', Traitement::class);

        $rucherId = $request->integer('rucher_id') ?: null;
        $enCours = $request->boolean('en_cours');

        $traitements = Traitement::with(['rucher', 'ruche', 'produit', 'activite.user'])
            ->when($rucherId, fn ($q) => $q->where('rucher_id', $rucherId))
            ->when($enCours, fn ($q) => $q->whereDate('fin_delai', '>=', now()->toDateString()))
            ->orderByDesc('date_traitement')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('sante.index', [
            'traitements' => $traitements,
            'bloques' => $sante->ruchersBloques(),
            'ruchers' => Rucher::orderBy('nom')->get(['id', 'nom']),
            'rucherId' => $rucherId,
            'enCours' => $enCours,
        ]);
    }
}
