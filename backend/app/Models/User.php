<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function sentFriendRequests(): HasMany
    {
        return $this->hasMany(FriendRequest::class, 'sender_id');
    }

    public function receivedFriendRequests(): HasMany
    {
        return $this->hasMany(FriendRequest::class, 'recipient_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'recipient_id');
    }

    /**
     * Get a query builder for the user's friends via the friendships table.
     * Uses a subquery with UNION to find users linked in either direction.
     */
    public function friends(): Builder
    {
        $userId = $this->id;

        return self::whereIn('id', function ($query) use ($userId) {
            $query->select('friend_id')
                ->from('friendships')
                ->where('user_id', $userId)
                ->union(
                    Friendship::select('user_id')
                        ->where('friend_id', $userId)
                );
        });
    }

    /**
     * Check if this user is friends with the given user.
     */
    public function isFriendWith(User $user): bool
    {
        return Friendship::betweenUsers($this, $user)->exists();
    }

    /**
     * Check if there is a pending friend request between this user and the given user.
     */
    public function hasPendingRequestWith(User $user): bool
    {
        return FriendRequest::betweenUsers($this, $user)->exists();
    }

    public function isActive(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Scope to filter users with verified email.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotNull('email_verified_at');
    }
}
