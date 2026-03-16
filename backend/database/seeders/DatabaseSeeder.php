<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\FriendRequest;
use App\Models\Friendship;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // --- Active users with known credentials ---
        $alice = User::factory()->create([
            'name' => 'Alice Johnson',
            'email' => 'test@example.com',
        ]);

        $bob = User::factory()->create([
            'name' => 'Bob Smith',
            'email' => 'bob@example.com',
        ]);

        $charlie = User::factory()->create([
            'name' => 'Charlie Brown',
            'email' => 'charlie@example.com',
        ]);

        $diana = User::factory()->create([
            'name' => 'Diana Prince',
            'email' => 'diana@example.com',
        ]);

        $eve = User::factory()->create([
            'name' => 'Eve Davis',
            'email' => 'eve@example.com',
        ]);

        // Additional random active users
        $randomUsers = User::factory(5)->create();

        // --- Inactive users (unverified) ---
        User::factory()->unverified()->create([
            'name' => 'Frank Unverified',
            'email' => 'frank@example.com',
        ]);

        User::factory()->unverified()->create([
            'name' => 'Grace Unverified',
            'email' => 'grace@example.com',
        ]);

        // --- Friendships ---
        Friendship::create(['user_id' => $alice->id, 'friend_id' => $bob->id]);
        Friendship::create(['user_id' => $alice->id, 'friend_id' => $charlie->id]);
        Friendship::create(['user_id' => $bob->id, 'friend_id' => $diana->id]);
        Friendship::create(['user_id' => $charlie->id, 'friend_id' => $eve->id]);

        // --- Pending friend requests ---
        FriendRequest::create(['sender_id' => $diana->id, 'recipient_id' => $alice->id]);
        FriendRequest::create(['sender_id' => $eve->id, 'recipient_id' => $bob->id]);
        FriendRequest::create(['sender_id' => $randomUsers[0]->id, 'recipient_id' => $alice->id]);

        // --- Messages between friends ---
        $this->seedMessages($alice, $bob, [
            [$alice, 'Hey Bob, how are you?'],
            [$bob, 'Doing great, thanks! How about you?'],
            [$alice, 'Pretty good. Want to grab lunch later?'],
            [$bob, 'Sure, sounds like a plan!'],
            [$alice, 'Cool, see you at noon.'],
        ]);

        $this->seedMessages($alice, $charlie, [
            [$charlie, 'Hi Alice! Welcome to the app.'],
            [$alice, 'Thanks Charlie! Nice to be here.'],
            [$charlie, 'Let me know if you need anything.'],
        ]);

        $this->seedMessages($bob, $diana, [
            [$bob, 'Diana, did you see the latest update?'],
            [$diana, 'Not yet, what changed?'],
            [$bob, 'They added a new messaging feature!'],
            [$diana, 'Oh nice, I will check it out.'],
        ]);

        $this->seedMessages($charlie, $eve, [
            [$eve, 'Hey Charlie!'],
            [$charlie, 'Hi Eve, what\'s up?'],
        ]);
    }

    /**
     * Seed a conversation between two users with sequential timestamps.
     *
     * @param  User  $userA
     * @param  User  $userB
     * @param  array<array{0: User, 1: string}>  $messages
     */
    private function seedMessages(User $userA, User $userB, array $messages): void
    {
        $baseTime = now()->subHours(count($messages));

        foreach ($messages as $i => [$sender, $body]) {
            $recipient = $sender->id === $userA->id ? $userB : $userA;

            Message::create([
                'sender_id' => $sender->id,
                'recipient_id' => $recipient->id,
                'body' => $body,
                'created_at' => $baseTime->copy()->addMinutes($i * 5),
                'updated_at' => $baseTime->copy()->addMinutes($i * 5),
            ]);
        }
    }
}
