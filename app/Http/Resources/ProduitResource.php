<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProduitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'categorie' => $this->categorie?->value,
            'unite' => $this->unite?->value,
            'quantite_disponible' => $this->quantite_disponible,
            'seuil_minimum' => $this->seuil_minimum,
            'stock_critique' => $this->actif && $this->estSousSeuil(),
            'delai_attente_jours' => $this->delai_attente_jours,
            'actif' => $this->actif,
        ];
    }
}
