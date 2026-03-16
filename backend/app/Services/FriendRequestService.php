<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\FriendRequestAccepted;
use App\Events\FriendRequestSent;
use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class FriendRequestService
{
    /**
     * Create a friend request from sender to recipient.
     *
     * @return array{friend_request: FriendRequest, error: string|null, status: int}
     */
    public function create(User $sender, User $recipient): array
    {
        if ($sender->id === $recipient->id) {
            return [
                'friend_request' => null,
                'error' => 'You cannot send a friend request to yourself.',
                'status' => 422,
            ];
        }

        if (! $recipient->isActive()) {
            return [
                'friend_request' => null,
                'error' => 'The selected user is not active.',
                'status' => 422,
            ];
        }

        if ($sender->hasPendingRequestWith($recipient)) {
            return [
                'friend_request' => null,
                'error' => 'A pending friend request already exists between you and this user.',
                'status' => 409,
            ];
        }

        if ($sender->isFriendWith($recipient)) {
            return [
                'friend_request' => null,
                'error' => 'You are already friends with this user.',
                'status' => 409,
            ];
        }

        $friendRequest = FriendRequest::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
        ]);

        $friendRequest->load('sender', 'recipient');
        FriendRequestSent::dispatch($friendRequest);

        return [
            'friend_request' => $friendRequest,
            'error' => null,
            'status' => 201,
        ];
    }

    /**
     * Get paginated received friend requests for a user.
     */
    public function getReceivedForUser(User $user, int $perPage): LengthAwarePaginator
    {
        return $user->receivedFriendRequests()
            ->with('sender')
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Accept a friend request. Creates friendship and deletes the request.
     *
     * @return array{success: bool, error: string|null, status: int}
     */
    public function accept(FriendRequest $friendRequest): array
    {
        $sender = $friendRequest->sender;
        $recipient = $friendRequest->recipient;

        try {
            DB::transaction(function () use ($friendRequest) {
                Friendship::create([
                    'user_id' => $friendRequest->sender_id,
                    'friend_id' => $friendRequest->recipient_id,
                ]);

                $friendRequest->delete();
            });

            FriendRequestAccepted::dispatch($sender, $recipient);

            return [
                'success' => true,
                'error' => null,
                'status' => 200,
            ];
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || str_contains((string) $e->getMessage(), 'Duplicate entry')) {
                return [
                    'success' => false,
                    'error' => 'Friend request was already accepted.',
                    'status' => 409,
                ];
            }
            throw $e;
        }
    }

    /**
     * Decline a friend request.
     */
    public function decline(FriendRequest $friendRequest): void
    {
        $friendRequest->delete();
    }
}
