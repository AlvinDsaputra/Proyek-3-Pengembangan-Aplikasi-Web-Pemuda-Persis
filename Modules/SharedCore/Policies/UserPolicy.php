<?php

namespace Modules\SharedCore\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_active !== false && $actor->hasPermission('shared.users.view');
    }

    public function create(User $actor): bool
    {
        return $actor->is_active !== false && $actor->hasPermission('shared.users.create');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->is_active !== false && $actor->hasPermission('shared.users.edit');
    }

    public function toggleActive(User $actor, User $target): bool
    {
        return $actor->is_active !== false
            && $actor->hasPermission('shared.users.toggle-active')
            && $actor->id !== $target->id;
    }
}
