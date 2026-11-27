<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiCookie
{
    /**
     * Baca token Sanctum dari cookie HttpOnly (terenkripsi) untuk autentikasi API berbasis browser,
     * tanpa mengekspos token ke JavaScript. Juga memastikan Set-Cookie selalu terenkripsi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cookieKey = config('app.api_token', 'sinorma-access-token');

        if (empty($request->bearerToken())) {
            $rawCookie = $request->cookie($cookieKey) ?? $request->cookie('sinorma-access-token');
            $token = $this->extractToken($rawCookie, $cookieKey);

            if (!empty($token)) {
                $request->headers->set('Authorization', 'Bearer ' . $token);
                $request->attributes->set('authenticated_via_cookie', true);
            }
        }

        /** @var Response $response */
        $response = $next($request);

        // Pastikan cookie auth pada respons selalu terenkripsi tepat 1x.
        // Jika request bersifat stateful Sanctum ($request->attributes->get('sanctum') === true),
        // EncryptCookies milik Sanctum di lapisan luar yang akan mengenkripsinya — jangan enkripsi ganda!
        if (!$request->attributes->get('sanctum')) {
            $cookieNames = array_unique([$cookieKey, 'sinorma-access-token']);
            foreach ($response->headers->getCookies() as $cookie) {
                if (!in_array($cookie->getName(), $cookieNames, true)) {
                    continue;
                }
                $value = $cookie->getValue();
                if ($value !== null && $value !== '' && preg_match('/^\d+\|[A-Za-z0-9]+$/', $value)) {
                    $prefixed = CookieValuePrefix::create($cookie->getName(), Crypt::getKey()) . $value;
                    $encrypted = Crypt::encrypt($prefixed, false);
                    $response->headers->setCookie($cookie->withValue($encrypted));
                }
            }
        }

        return $response;
    }

    private function extractToken(?string $raw, string $cookieKey): ?string
    {
        if (empty($raw)) {
            return null;
        }

        // Sudah didekripsi oleh EncryptCookies (mis. request stateful Sanctum)
        if (preg_match('/^\d+\|[A-Za-z0-9]+$/', $raw)) {
            return $raw;
        }

        // Dekripsi manual apabila request API datang tanpa middleware EncryptCookies
        try {
            $decrypted = Crypt::decrypt($raw, false);
            foreach (array_unique([$cookieKey, 'sinorma-access-token']) as $name) {
                $validated = CookieValuePrefix::validate($name, $decrypted, Crypt::getKey());
                if ($validated !== null && preg_match('/^\d+\|[A-Za-z0-9]+$/', $validated)) {
                    return $validated;
                }
            }
            if (is_string($decrypted) && preg_match('/^\d+\|[A-Za-z0-9]+$/', $decrypted)) {
                return $decrypted;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }
}
