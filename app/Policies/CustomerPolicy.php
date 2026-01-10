<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['owner', 'staff']);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $user->hasRole(['owner', 'staff']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('owner');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->hasRole('owner');
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->hasRole('owner');
    }

    public function restore(User $user, Customer $customer): bool
    {
        return $user->tenant_id === $customer->tenant_id;
    }

    public function forceDelete(User $user, Customer $customer): bool
    {
        return $user->tenant_id === $customer->tenant_id;
    }
}
