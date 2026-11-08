<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissionApi
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Pengguna tidak terautentikasi.',
                'data' => null
            ], 401);
        }

        if (in_array($user->role, $roles)) {
            return $next($request);
        }

        return response()->json([
            'status' => false,
            'message' => 'Anda tidak memiliki akses untuk tindakan ini.',
            'data' => null
        ], 403);
    }
}
