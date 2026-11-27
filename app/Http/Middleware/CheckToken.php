<?php

namespace App\Http\Middleware;

use Closure;
use App\Http\Controllers\FuncController;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class CheckToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    protected $guestOnlyRoutes = [
        'auth.login',
        'login',
    ];

    protected $publicRoutes = [
        'home',
        'auth.login',
        'login',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $cookieKey = config('app.api_token', 'sinorma-access-token');
        $token = Cookie::get($cookieKey) ?? Cookie::get('sinorma-access-token');
        $routeName = optional($request->route())->getName() ?? '';

        $hasValidToken = false;
        if (!empty($token)) {
            $hasValidToken = !empty(FuncController::getUser());
        }

        if (!$hasValidToken) {
            if (!$this->routeMatches($routeName, $this->publicRoutes)) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Sesi login telah berakhir. Silakan login kembali.'], 401);
                }
                return redirect()->route('auth.login')
                    ->withCookie(Cookie::forget($cookieKey))
                    ->withCookie(Cookie::forget('sinorma-access-token'));
            }
        } elseif ($this->routeMatches($routeName, $this->guestOnlyRoutes)) {
            return redirect()->route('dashboard.index');
        }

        return $next($request);
    }

    /**
     * Periksa apakah nama rute cocok dengan pola.
     *
     * @param  string  $routeName
     * @param  array<int, string> $patterns
     * @return bool
     */
    protected function routeMatches(string $routeName, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return true;
            }
        }
        return false;
    }
}
