<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Reprimand;
use App\Models\User;

class ReprimandPolicy
{
    /**
     * Admin: any non-admin. Kepala sekolah: non-admins of their own office,
     * never themself. Same rule as the recipient list on the form.
     */
    public function create(User $sender, User $target): bool
    {
        return User::query()->reprimandableBy($sender)->whereKey($target->id)->exists();
    }

    /**
     * Withdraw a reprimand: its sender, or any admin.
     */
    public function delete(User $user, Reprimand $reprimand): bool
    {
        return $user->isAdmin() || ($user->isHeadmaster() && $reprimand->sender_id === $user->id);
    }

    /**
     * Only the person it is addressed to can mark it read.
     */
    public function acknowledge(User $user, Reprimand $reprimand): bool
    {
        return $reprimand->user_id === $user->id;
    }
}
