<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\FriendshipRemoved;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FriendshipService
{
    /**
     * Check if a friendship exists between two users.
     */
    public function exists(User $userA, User $userB): bool
    {
        return Friendship::betweenUsers($userA, $userB)->exists();
    }

    /**
     * Get paginated friends for a user.
     */
    public function getFriendsForUser(User $user, int $perPage): LengthAwarePaginator
    {
        return $user->friends()->paginate($perPage);
    }

    /**
     * Remove the friendship between two users.
     *
     * @return bool True if a friendship was found and removed.
     */
    public function remove(User $userA, User $userB): bool
    {
        $friendship = Friendship::betweenUsers($userA, $userB)->first();

        if ($friendship === null) {
            return false;
        }

        $friendship->delete();
        FriendshipRemoved::dispatch($userA, $userB);

        return true;
    }
}
