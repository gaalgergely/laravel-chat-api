<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\FriendshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FriendController extends Controller
{
    public function __construct(
        private readonly FriendshipService $friendshipService
    ) {}

    /**
     * List friends for the authenticated user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->getPerPage($request);
        $friends = $this->friendshipService->getFriendsForUser($request->user(), $perPage);

        return UserResource::collection($friends);
    }

    /**
     * Remove a friendship.
     */
    public function destroy(Request $request, User $user): JsonResponse|Response
    {
        $this->authorize('removeFriendship', $user);

        $removed = $this->friendshipService->remove($request->user(), $user);

        if (! $removed) {
            return response()->json([
                'data' => null,
                'message' => 'Friendship not found.',
            ], 404);
        }

        return response()->noContent();
    }
}
