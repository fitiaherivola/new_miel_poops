<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ProduitArchiveException;
use App\Exceptions\RegleMetierException;
use App\Exceptions\StockInsuffisantException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActiviteRequest;
use App\Http\Resources\ActiviteResource;
use App\Http\Resources\CampagneResource;
use App\Http\Resources\ProduitResource;
use App\Http\Resources\RucheResource;
use App\Http\Resources\RucherResource;
use App\Models\Activite;
use App\Models\Campagne;
use App\Models\Produit;
use App\Models\Ruche;
use App\Models\Rucher;
use App\Services\ActiviteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

/** Le filtrage par exploitation est assuré par le scope global des modèles. */
class DonneesController extends Controller
{
    public function ruchers(): AnonymousResourceCollection
    {
        return RucherResource::collection(Rucher::withCount('ruches')->orderBy('nom')->paginate(20));
    }

    public function ruches(): AnonymousResourceCollection
    {
        return RucheResource::collection(Ruche::with(['colonieActive', 'rucher'])->orderBy('code')->paginate(20));
    }

    public function ruche(Ruche $ruche): RucheResource
    {
        $this->authorize('view', $ruche);

        return new RucheResource($ruche->load(['rucher', 'colonieActive']));
    }

    public function campagnes(): AnonymousResourceCollection
    {
        return CampagneResource::collection(Campagne::with('rucher')->orderByDesc('date_debut')->paginate(20));
    }

    public function produits(): AnonymousResourceCollection
    {
        return ProduitResource::collection(Produit::orderBy('nom')->paginate(20));
    }

    public function activites(): AnonymousResourceCollection
    {
        return ActiviteResource::collection(Activite::orderByDesc('date_activite')->orderByDesc('id')->paginate(20));
    }

    public function enregistrerActivite(StoreActiviteRequest $request, ActiviteService $service): JsonResponse
    {
        try {
            $activite = $service->enregistrer(
                $request->user(),
                $request->safe()->except('intrants'),
                $request->validated('intrants') ?? [],
            );
        } catch (RegleMetierException|StockInsuffisantException|ProduitArchiveException|InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new ActiviteResource($activite->load('mouvements')))->response()->setStatusCode(201);
    }
}
