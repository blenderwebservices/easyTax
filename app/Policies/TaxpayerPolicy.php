<?php

namespace App\Policies;

use App\Models\Taxpayer;
use App\Models\User;

class TaxpayerPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Taxpayer $taxpayer): bool
    {
        return $taxpayer->owner_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canAddTaxpayer();
    }

    public function update(User $user, Taxpayer $taxpayer): bool
    {
        return $taxpayer->owner_user_id === $user->id;
    }

    public function delete(User $user, Taxpayer $taxpayer): bool
    {
        return $taxpayer->owner_user_id === $user->id;
    }
}
