<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->tenant_id === $tenant->id;
    }

    public function create(User $user): bool
    {
        return $user->is_owner;
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->is_owner && $user->tenant_id === $tenant->id;
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->is_owner && $user->tenant_id === $tenant->id;
    }

    public function restore(User $user, Tenant $tenant): bool
    {
        return $user->is_owner && $user->tenant_id === $tenant->id;
    }

    public function forceDelete(User $user, Tenant $tenant): bool
    {
        return $user->is_owner && $user->tenant_id === $tenant->id;
    }
}
