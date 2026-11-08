<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        // Jika permintaan mengharapkan JSON, kembalikan respon JSON dengan status 401
        if ($request->expectsJson()) {
            return response()->json([
                'status' => false,
                'message' => 'Kredensial tidak valid.',
                'data' => null
            ], 401);
        }

        // Jika permintaan tidak mengharapkan JSON, arahkan ke halaman login
        return route('auth.login');
    }
}
