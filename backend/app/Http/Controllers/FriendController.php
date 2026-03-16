<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\Friendship;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FriendController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->input('per_page', 15);

        $friends = $request->user()->friends()->paginate($perPage);

        return UserResource::collection($friends);
    }

    public function destroy(Request $request, int $user): JsonResponse
    {
        $authId = $request->user()->id;

        $friendship = Friendship::where(function ($query) use ($authId, $user) {
            $query->where('user_id', $authId)->where('friend_id', $user);
        })->orWhere(function ($query) use ($authId, $user) {
            $query->where('user_id', $user)->where('friend_id', $authId);
        })->first();

        if (!$friendship) {
            return response()->json(['message' => 'Friendship not found.'], 404);
        }

        $friendship->delete();

        return response()->json(['message' => 'Friendship removed successfully.']);
    }
}
