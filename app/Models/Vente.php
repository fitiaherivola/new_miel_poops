<?php

namespace App\Models;

use App\Models\Concerns\BelongsToExploitation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Créée uniquement par le VenteService (stock et recette cohérents). */
class Vente extends Model
{
    use BelongsToExploitation;

    /** exploitation_id et user_id ne sont jamais assignables en masse. */
    protected $fillable = ['client_id', 'date_vente', 'total'];

    protected function casts(): array
    {
        return ['date_vente' => 'date', 'total' => 'decimal:2', 'annulee_at' => 'datetime'];
    }

    public function estAnnulee(): bool
    {
        return $this->annulee_at !== null;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneVente::class);
    }
}
