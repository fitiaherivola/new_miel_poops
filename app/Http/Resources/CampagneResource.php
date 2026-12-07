<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampagneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'type_production' => $this->type_production?->value,
            'statut' => $this->statut?->value,
            'date_debut' => $this->date_debut?->toDateString(),
            'date_fin_prevue' => $this->date_fin_prevue?->toDateString(),
            'rucher' => new RucherResource($this->whenLoaded('rucher')),
        ];
    }
}
