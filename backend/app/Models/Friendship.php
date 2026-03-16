<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Friendship extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'friend_id',
    ];

    /**
     * Scope to find a friendship between two users (in either direction).
     */
    public function scopeBetweenUsers(Builder $query, User $userA, User $userB): Builder
    {
        return $query->where(function ($q) use ($userA, $userB) {
            $q->where('user_id', $userA->id)->where('friend_id', $userB->id);
        })->orWhere(function ($q) use ($userA, $userB) {
            $q->where('user_id', $userB->id)->where('friend_id', $userA->id);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function friend(): BelongsTo
    {
        return $this->belongsTo(User::class, 'friend_id');
    }
}
