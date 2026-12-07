<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActiviteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type?->value,
            'type_libelle' => $this->type?->label(),
            'date_activite' => $this->date_activite?->toDateString(),
            'description' => $this->description,
            'etat_constate' => $this->etat_constate,
            'cout' => $this->cout,
            'temperature_ruche' => $this->temperature_ruche,
            'temperature_exterieure' => $this->temperature_exterieure,
            'humidite' => $this->humidite,
            'campagne_id' => $this->campagne_id,
            'rucher_id' => $this->rucher_id,
            'ruche_id' => $this->ruche_id,
            'mouvements' => $this->whenLoaded('mouvements', fn () => $this->mouvements->map(fn ($m) => [
                'produit_id' => $m->produit_id,
                'type' => $m->type?->value,
                'quantite' => $m->quantite,
            ])),
        ];
    }
}
