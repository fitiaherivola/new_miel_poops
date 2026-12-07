<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Traitement sanitaire d'un rucher : imposé par le SanteService, jamais saisi directement. */
class Traitement extends Model
{
    use BelongsToExploitation;

    protected $table = 'traitements';

    protected $fillable = ['motif', 'quantite', 'date_traitement', 'fin_delai'];

    protected function casts(): array
    {
        return ['date_traitement' => 'date', 'fin_delai' => 'date', 'quantite' => 'decimal:3'];
    }

    public function estEnCours(): bool
    {
        return $this->fin_delai->gte(now()->startOfDay());
    }

    public function activite(): BelongsTo
    {
        return $this->belongsTo(Activite::class);
    }

    public function rucher(): BelongsTo
    {
        return $this->belongsTo(Rucher::class)->withTrashed();
    }

    public function ruche(): BelongsTo
    {
        return $this->belongsTo(Ruche::class)->withTrashed();
    }

    public function produit(): BelongsTo
    {
        return $this->belongsTo(Produit::class)->withTrashed();
    }
}
