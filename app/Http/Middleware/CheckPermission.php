<?php

namespace App\Http\Middleware;

use App\Http\Controllers\FuncController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = FuncController::getUser();

        if (empty($user)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
            }
            return redirect()->route('auth.login');
        }

        if (!in_array($user->role, $roles)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
