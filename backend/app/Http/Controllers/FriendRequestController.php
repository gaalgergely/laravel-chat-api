<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FriendRequestStoreRequest;
use App\Http\Resources\FriendRequestResource;
use App\Http\Resources\UserResource;
use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class FriendRequestController extends Controller
{
    public function store(FriendRequestStoreRequest $request): JsonResponse
    {
        $sender = $request->user();
        $recipientId = (int) $request->validated('recipient_id');

        $recipient = User::find($recipientId);

        if ($sender->id === $recipient->id) {
            return response()->json([
                'message' => 'You cannot send a friend request to yourself.',
                'errors' => ['recipient_id' => ['You cannot send a friend request to yourself.']],
            ], 422);
        }

        if (! $recipient->isActive()) {
            return response()->json([
                'message' => 'The selected user is not active.',
                'errors' => ['recipient_id' => ['The selected user is not active.']],
            ], 422);
        }

        $existingRequest = FriendRequest::where(function ($query) use ($sender, $recipient) {
            $query->where('sender_id', $sender->id)
                ->where('recipient_id', $recipient->id);
        })->orWhere(function ($query) use ($sender, $recipient) {
            $query->where('sender_id', $recipient->id)
                ->where('recipient_id', $sender->id);
        })->exists();

        if ($existingRequest) {
            return response()->json([
                'message' => 'A pending friend request already exists between you and this user.',
                'errors' => ['recipient_id' => ['A pending friend request already exists between you and this user.']],
            ], 409);
        }

        $existingFriendship = Friendship::where(function ($query) use ($sender, $recipient) {
            $query->where('user_id', $sender->id)
                ->where('friend_id', $recipient->id);
        })->orWhere(function ($query) use ($sender, $recipient) {
            $query->where('user_id', $recipient->id)
                ->where('friend_id', $sender->id);
        })->exists();

        if ($existingFriendship) {
            return response()->json([
                'message' => 'You are already friends with this user.',
                'errors' => ['recipient_id' => ['You are already friends with this user.']],
            ], 409);
        }

        $friendRequest = FriendRequest::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
        ]);

        $friendRequest->load('sender', 'recipient');

        return response()->json([
            'data' => [
                'id' => $friendRequest->id,
                'sender' => new UserResource($friendRequest->sender),
                'recipient' => new UserResource($friendRequest->recipient),
                'created_at' => $friendRequest->created_at,
            ],
        ], 201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->getPerPage($request);

        $friendRequests = $request->user()
            ->receivedFriendRequests()
            ->with('sender')
            ->latest()
            ->paginate($perPage);

        return FriendRequestResource::collection($friendRequests);
    }

    public function accept(Request $request, FriendRequest $friendRequest): JsonResponse
    {
        $this->authorize('accept', $friendRequest);

        try {
            DB::transaction(function () use ($friendRequest) {
                Friendship::create([
                    'user_id' => $friendRequest->sender_id,
                    'friend_id' => $friendRequest->recipient_id,
                ]);

                $friendRequest->delete();
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || str_contains((string) $e->getMessage(), 'Duplicate entry')) {
                return response()->json([
                    'data' => null,
                    'message' => 'Friend request was already accepted.',
                ], 409);
            }
            throw $e;
        }

        return response()->json([
            'data' => null,
            'message' => 'Friend request accepted.',
        ]);
    }

    public function decline(Request $request, FriendRequest $friendRequest): JsonResponse
    {
        $this->authorize('decline', $friendRequest);

        $friendRequest->delete();

        return response()->json([
            'data' => null,
            'message' => 'Friend request declined.',
        ]);
    }
}
