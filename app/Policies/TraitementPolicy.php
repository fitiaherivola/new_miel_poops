<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Consultation seule : les traitements naissent des interventions sanitaires. */
class TraitementPolicy extends BasePolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $ressource): bool
    {
        return false;
    }

    public function delete(User $user, Model $ressource): bool
    {
        return false;
    }
}
