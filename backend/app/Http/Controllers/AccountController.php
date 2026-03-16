<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DeleteAccountRequest;
use App\Models\FriendRequest;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    /**
     * Export the authenticated user's data (GDPR data portability).
     */
    public function export(Request $request): JsonResponse
    {
        $user = $request->user();

        $friends = $user->friends()->get()->map(fn (User $friend) => [
            'id' => $friend->id,
            'name' => $friend->name,
            'email' => $friend->email,
        ]);

        $sentMessages = Message::where('sender_id', $user->id)
            ->with('recipient:id,name,email')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'recipient_id' => $m->recipient_id,
                'recipient_name' => $m->recipient->name,
                'body' => $m->body,
                'created_at' => $m->created_at->toIso8601String(),
            ]);

        $receivedMessages = Message::where('recipient_id', $user->id)
            ->with('sender:id,name,email')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender->name,
                'body' => $m->body,
                'created_at' => $m->created_at->toIso8601String(),
            ]);

        $sentFriendRequests = FriendRequest::where('sender_id', $user->id)
            ->with('recipient:id,name,email')
            ->get()
            ->map(fn (FriendRequest $r) => [
                'id' => $r->id,
                'recipient_id' => $r->recipient_id,
                'recipient_name' => $r->recipient->name,
                'created_at' => $r->created_at->toIso8601String(),
            ]);

        $receivedFriendRequests = FriendRequest::where('recipient_id', $user->id)
            ->with('sender:id,name,email')
            ->get()
            ->map(fn (FriendRequest $r) => [
                'id' => $r->id,
                'sender_id' => $r->sender_id,
                'sender_name' => $r->sender->name,
                'created_at' => $r->created_at->toIso8601String(),
            ]);

        $data = [
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at->toIso8601String(),
            ],
            'friends' => $friends,
            'sent_messages' => $sentMessages,
            'received_messages' => $receivedMessages,
            'sent_friend_requests' => $sentFriendRequests,
            'received_friend_requests' => $receivedFriendRequests,
        ];

        return response()->json(['data' => $data]);
    }

    /**
     * Delete the authenticated user's account and all associated data (GDPR right to erasure).
     */
    public function destroy(DeleteAccountRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! Hash::check($request->validated('password'), $user->password)) {
            return response()->json([
                'message' => 'The provided password is incorrect.',
            ], 422);
        }

        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->delete();

        return response()->json([
            'message' => 'Your account has been permanently deleted.',
        ]);
    }
}
