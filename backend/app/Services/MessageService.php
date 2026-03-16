<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MessageService
{
    /**
     * Send a message from sender to recipient.
     */
    public function send(User $sender, User $recipient, string $body): Message
    {
        $message = Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'body' => $body,
        ]);

        MessageSent::dispatch($message);

        return $message;
    }

    /**
     * Get paginated messages in the conversation between two users.
     */
    public function getConversation(User $userA, User $userB, int $perPage): LengthAwarePaginator
    {
        return Message::conversationBetween($userA, $userB)
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
