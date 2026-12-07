<?php

namespace App\Http\Controllers;

use App\Models\Rucher;
use App\Services\MeteoService;
use Illuminate\Http\JsonResponse;

/** Météo d'un rucher, chargée à la demande par la page (ne ralentit pas l'affichage). */
class MeteoController extends Controller
{
    public function __invoke(Rucher $rucher, MeteoService $meteo): JsonResponse
    {
        $this->authorize('view', $rucher);

        if ($rucher->latitude === null || $rucher->longitude === null) {
            return response()->json(['disponible' => false, 'raison' => 'Renseignez les coordonnées du rucher pour voir la météo.']);
        }

        $donnees = $meteo->pourRucher($rucher);

        return response()->json($donnees
            ? ['disponible' => true] + $donnees
            : ['disponible' => false, 'raison' => 'Service météo momentanément indisponible.']);
    }
}
