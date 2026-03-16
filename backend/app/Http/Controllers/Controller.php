<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function getPerPage(Request $request): int
    {
        $default = config('app.api.pagination.default_per_page', 15);
        $max = config('app.api.pagination.max_per_page', 100);
        $perPage = (int) $request->input('per_page', $default);

        return min($max, max(1, $perPage));
    }
}
