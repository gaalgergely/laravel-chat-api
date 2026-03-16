<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\FriendRequestStoreRequest;
use App\Http\Resources\FriendRequestResource;
use App\Http\Resources\UserResource;
use App\Models\FriendRequest;
use App\Models\User;
use App\Services\FriendRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FriendRequestController extends Controller
{
    public function __construct(
        private readonly FriendRequestService $friendRequestService
    ) {}

    /**
     * Create a new friend request.
     */
    public function store(FriendRequestStoreRequest $request): JsonResponse
    {
        $sender = $request->user();
        $recipient = User::findOrFail($request->validated('recipient_id'));

        $result = $this->friendRequestService->create($sender, $recipient);

        if ($result['error'] !== null) {
            return response()->json([
                'data' => null,
                'message' => $result['error'],
                'errors' => ['recipient_id' => [$result['error']]],
            ], $result['status']);
        }

        $friendRequest = $result['friend_request'];

        return response()->json([
            'data' => [
                'id' => $friendRequest->id,
                'sender' => new UserResource($friendRequest->sender),
                'recipient' => new UserResource($friendRequest->recipient),
                'created_at' => $friendRequest->created_at,
            ],
        ], 201);
    }

    /**
     * List received friend requests for the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->getPerPage($request);
        $friendRequests = $this->friendRequestService->getReceivedForUser($request->user(), $perPage);

        return FriendRequestResource::collection($friendRequests);
    }

    /**
     * Accept a friend request.
     */
    public function accept(Request $request, FriendRequest $friendRequest): JsonResponse|Response
    {
        $this->authorize('accept', $friendRequest);

        $result = $this->friendRequestService->accept($friendRequest);

        if (! $result['success']) {
            return response()->json([
                'data' => null,
                'message' => $result['error'],
            ], $result['status']);
        }

        return response()->noContent();
    }

    /**
     * Decline a friend request.
     */
    public function decline(Request $request, FriendRequest $friendRequest): Response
    {
        $this->authorize('decline', $friendRequest);

        $this->friendRequestService->decline($friendRequest);

        return response()->noContent();
    }
}
