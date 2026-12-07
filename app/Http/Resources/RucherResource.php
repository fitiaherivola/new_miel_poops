<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RucherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'localisation' => $this->localisation,
            'capacite_max' => $this->capacite_max,
            'etat' => $this->etat?->value,
            'nombre_ruches' => $this->whenCounted('ruches'),
        ];
    }
}
