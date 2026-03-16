<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\FriendRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FriendRequestSent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public FriendRequest $friendRequest
    ) {}
}
