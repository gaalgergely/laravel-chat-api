<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\MessageStoreRequest;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MessageController extends Controller
{
    public function store(MessageStoreRequest $request, User $user): JsonResponse
    {
        $sender = $request->user();

        if (! $sender->isFriendWith($user)) {
            return response()->json([
                'message' => 'You can only send messages to friends.',
            ], 403);
        }

        $message = Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $user->id,
            'body' => $request->validated('body'),
        ]);

        return response()->json([
            'data' => new MessageResource($message),
        ], 201);
    }

    public function index(Request $request, User $user): AnonymousResourceCollection|JsonResponse
    {
        $authUser = $request->user();

        if (! $authUser->isFriendWith($user)) {
            return response()->json([
                'message' => 'You can only view messages with friends.',
            ], 403);
        }

        $perPage = (int) $request->input('per_page', 15);

        $messages = Message::where(function ($query) use ($authUser, $user) {
            $query->where('sender_id', $authUser->id)
                ->where('recipient_id', $user->id);
        })->orWhere(function ($query) use ($authUser, $user) {
            $query->where('sender_id', $user->id)
                ->where('recipient_id', $authUser->id);
        })->orderByDesc('created_at')
            ->paginate($perPage);

        return MessageResource::collection($messages);
    }
}
