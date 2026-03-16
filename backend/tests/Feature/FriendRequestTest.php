<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FriendRequestTest extends TestCase
{
    use RefreshDatabase;

    private const API_FRIEND_REQUESTS = '/api/v1/friend-requests';

    private const API_FRIENDS = '/api/v1/friends';

    /**
     * FRD-001: Successful add friend (send request, recipient accepts).
     */
    public function test_successful_add_friend_flow(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $response = $this->actingAs($userA)->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $userB->id,
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['data' => ['id', 'sender', 'recipient', 'created_at']]);
        $response->assertJsonPath('data.recipient.id', $userB->id);

        $friendRequest = FriendRequest::where('sender_id', $userA->id)
            ->where('recipient_id', $userB->id)
            ->first();
        $this->assertNotNull($friendRequest);

        $acceptResponse = $this->actingAs($userB)->putJson(
            self::API_FRIEND_REQUESTS.'/'.$friendRequest->id.'/accept'
        );

        $acceptResponse->assertStatus(204);

        $this->assertTrue($userA->fresh()->isFriendWith($userB->fresh()));
        $this->assertDatabaseMissing('friend_requests', ['id' => $friendRequest->id]);
    }

    /**
     * FRD-002: Cannot send friend request to self.
     */
    public function test_cannot_send_friend_request_to_self(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $user->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'You cannot send a friend request to yourself.');
        $this->assertDatabaseCount('friend_requests', 0);
    }

    /**
     * FRD-003: Cannot send friend request when already friends.
     */
    public function test_cannot_send_friend_request_when_already_friends(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        Friendship::create([
            'user_id' => $userA->id,
            'friend_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA)->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $userB->id,
        ]);

        $response->assertStatus(409);
        $response->assertJsonPath('message', 'You are already friends with this user.');
        $this->assertDatabaseCount('friend_requests', 0);
    }

    /**
     * FRD-004: Cannot send friend request to non-existent user ID.
     */
    public function test_cannot_send_friend_request_to_nonexistent_user(): void
    {
        $user = User::factory()->create();
        $nonexistentId = 99999;

        $response = $this->actingAs($user)->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $nonexistentId,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['recipient_id']);
        $this->assertDatabaseCount('friend_requests', 0);
    }

    /**
     * FRD-005: Cannot send friend request when pending request already exists.
     */
    public function test_cannot_send_friend_request_when_pending_exists(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        FriendRequest::create([
            'sender_id' => $userA->id,
            'recipient_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA)->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $userB->id,
        ]);

        $response->assertStatus(409);
        $response->assertJsonPath('message', 'A pending friend request already exists between you and this user.');
        $this->assertDatabaseCount('friend_requests', 1);
    }

    /**
     * FRD-006: Cannot send friend request to inactive (unverified) user.
     */
    public function test_cannot_send_friend_request_to_inactive_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->unverified()->create();

        $response = $this->actingAs($userA)->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $userB->id,
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'The selected user is not active.');
        $this->assertDatabaseCount('friend_requests', 0);
    }

    /**
     * FRD-007: Remove friend (unmark).
     */
    public function test_remove_friend_successfully(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        Friendship::create([
            'user_id' => $userA->id,
            'friend_id' => $userB->id,
        ]);

        $response = $this->actingAs($userA)->deleteJson(self::API_FRIENDS.'/'.$userB->id);

        $response->assertStatus(204);
        $this->assertFalse($userA->fresh()->isFriendWith($userB->fresh()));
        $this->assertDatabaseMissing('friendships', [
            'user_id' => $userA->id,
            'friend_id' => $userB->id,
        ]);
    }

    /**
     * FRD-008: Unauthenticated user cannot send friend request.
     */
    public function test_unauthenticated_user_cannot_send_friend_request(): void
    {
        $userB = User::factory()->create();

        $response = $this->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $userB->id,
        ]);

        $response->assertStatus(401);
        $response->assertJsonPath('message', 'Unauthenticated.');
        $this->assertDatabaseCount('friend_requests', 0);
    }

    /**
     * FRD-009: Unverified user cannot send friend request.
     */
    public function test_unverified_user_cannot_send_friend_request(): void
    {
        $userA = User::factory()->unverified()->create();
        $userB = User::factory()->create();

        $response = $this->actingAs($userA)->postJson(self::API_FRIEND_REQUESTS, [
            'recipient_id' => $userB->id,
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('friend_requests', 0);
    }
}
