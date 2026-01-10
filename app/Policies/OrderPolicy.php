<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(['owner', 'staff']);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->hasRole(['owner', 'staff']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('owner');
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasRole('owner');
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->hasRole('owner');
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->hasRole('owner') && $order->status === 'pending';
    }

    public function restore(User $user, Order $order): bool
    {
        return $user->tenant_id === $order->tenant_id;
    }

    public function forceDelete(User $user, Order $order): bool
    {
        return $user->tenant_id === $order->tenant_id;
    }
}
