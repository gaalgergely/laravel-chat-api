<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FriendController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->getPerPage($request);

        $friends = $request->user()->friends()->paginate($perPage);

        return UserResource::collection($friends);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('removeFriendship', $user);

        $authId = $request->user()->id;
        $friendship = Friendship::where(function ($query) use ($authId, $user) {
            $query->where('user_id', $authId)->where('friend_id', $user->id);
        })->orWhere(function ($query) use ($authId, $user) {
            $query->where('user_id', $user->id)->where('friend_id', $authId);
        })->first();

        $friendship?->delete();

        return response()->json([
            'data' => null,
            'message' => 'Friendship removed successfully.',
        ]);
    }
}
