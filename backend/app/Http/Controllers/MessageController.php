<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\MessageStoreRequest;
use App\Http\Resources\MessageResource;
use App\Models\User;
use App\Services\MessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MessageController extends Controller
{
    public function __construct(
        private readonly MessageService $messageService
    ) {}

    /**
     * Send a message to a friend.
     */
    public function store(MessageStoreRequest $request, User $user): JsonResponse
    {
        $this->authorize('sendMessageTo', $user);

        $sender = $request->user();
        $message = $this->messageService->send(
            $sender,
            $user,
            $request->validated('body')
        );

        return response()->json([
            'data' => new MessageResource($message),
        ], 201);
    }

    /**
     * List messages in the conversation with a friend.
     */
    public function index(Request $request, User $user): AnonymousResourceCollection
    {
        $this->authorize('viewMessagesWith', $user);

        $authUser = $request->user();
        $perPage = $this->getPerPage($request);
        $messages = $this->messageService->getConversation($authUser, $user, $perPage);

        return MessageResource::collection($messages);
    }
}
