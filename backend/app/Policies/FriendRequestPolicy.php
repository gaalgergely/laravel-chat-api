<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FriendRequest;
use App\Models\User;

class FriendRequestPolicy
{
    /**
     * Determine whether the user can accept the friend request.
     */
    public function accept(User $user, FriendRequest $friendRequest): bool
    {
        return $friendRequest->recipient_id === $user->id;
    }

    /**
     * Determine whether the user can decline the friend request.
     */
    public function decline(User $user, FriendRequest $friendRequest): bool
    {
        return $friendRequest->recipient_id === $user->id;
    }
}
