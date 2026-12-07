<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Une vente enregistrée (stock et recette) ne se modifie ni ne se supprime. */
class VentePolicy extends ClientPolicy
{
    public function annuler(User $user, Model $ressource): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Model $ressource): bool
    {
        return false;
    }
}
