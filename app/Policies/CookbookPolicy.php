<?php

namespace App\Policies;

use App\Models\Cookbook;
use App\Models\User;

class CookbookPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Cookbook $cookbook): bool
    {
        return $user->is($cookbook->user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Cookbook $cookbook): bool
    {
        return $user->is($cookbook->user);
    }

    public function delete(User $user, Cookbook $cookbook): bool
    {
        return $user->is($cookbook->user);
    }

    public function restore(User $user, Cookbook $cookbook): bool
    {
        return false;
    }

    public function forceDelete(User $user, Cookbook $cookbook): bool
    {
        return false;
    }
}
