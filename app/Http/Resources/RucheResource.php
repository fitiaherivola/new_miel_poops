<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RucheResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'statut' => $this->statut?->value,
            'rucher' => new RucherResource($this->whenLoaded('rucher')),
            'colonie_active' => $this->whenLoaded('colonieActive', fn () => $this->colonieActive ? [
                'id' => $this->colonieActive->id,
                'statut' => $this->colonieActive->statut?->value,
            ] : null),
        ];
    }
}
