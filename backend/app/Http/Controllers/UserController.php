<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    /**
     * List active users (excluding self), optionally filtered by name.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = $this->getPerPage($request);

        $query = User::active()
            ->where('id', '!=', $request->user()->id);

        if ($request->filled('name')) {
            $query->where('name', 'LIKE', '%'.$request->input('name').'%');
        }

        return UserResource::collection($query->paginate($perPage));
    }
}
