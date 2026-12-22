<?php

namespace App\Policies;

use App\Models\Mandate;
use App\Models\User;

class MandatePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('governance:manage');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Mandate $mandate): bool
    {
        return $user->hasPermission('governance:manage');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('governance:manage');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Mandate $mandate): bool
    {
        return $user->hasPermission('governance:manage');
    }

    /**
     * Determine whether the user can reorder models.
     */
    public function reorder(User $user): bool
    {
        return $user->hasPermission('governance:manage');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Mandate $mandate): bool
    {
        return $user->hasPermission('governance:manage');
    }
}
