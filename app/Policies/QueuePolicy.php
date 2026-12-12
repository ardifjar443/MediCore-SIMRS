<?php

namespace App\Policies;

use App\Models\Queue;
use App\Models\User;

class QueuePolicy
{
    public function viewAny(User $user): bool
    {
        return ($user->hasRole('Registration Staff') && $user->hasPermission('queue', 'read'))
            || ($user->hasRole('Doctor') && $user->hasPermission('queue', 'read'))
            || ($user->hasRole('Nurse') && $user->hasPermission('queue', 'read'));
    }

    public function view(User $user, Queue $queue): bool
    {
        if ($user->hasRole('Registration Staff') && $user->hasPermission('queue', 'read')) {
            return true;
        }

        if ($user->hasRole('Doctor') && $user->hasPermission('queue', 'read')) {
            $encounter = $queue->registration()->with('encounter')->first()?->encounter;

            return $encounter !== null
                && $encounter->status !== 'COMPLETED'
                && $user->doctorProfile()->whereKey($encounter->doctor_id)->where('is_active', true)->exists();
        }

        if ($user->hasRole('Nurse') && $user->hasPermission('queue', 'read')) {
            $encounter = $queue->registration()->with('encounter')->first()?->encounter;

            return $encounter !== null
                && $encounter->status !== 'COMPLETED'
                && $encounter->nurse_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('queue', 'create');
    }

    public function update(User $user, Queue $queue): bool
    {
        return $user->hasRole('Registration Staff')
            && $user->hasPermission('queue', 'update');
    }

    public function markNoShow(User $user, Queue $queue): bool
    {
        return false;
    }

    public function reactivate(User $user, Queue $queue): bool
    {
        return false;
    }
}
