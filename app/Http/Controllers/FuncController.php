<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cookie;
use Laravel\Sanctum\PersonalAccessToken;

class FuncController extends Controller
{
    protected static $resolvedUser = null;
    protected static bool $isResolved = false;

    public static function getUser()
    {
        if (static::$isResolved) {
            return static::$resolvedUser;
        }

        $cookieKey = config('app.api_token', 'sinorma-access-token');
        $tokenStr = Cookie::get($cookieKey) ?? Cookie::get('sinorma-access-token');
        if (!empty($tokenStr)) {
            $token = PersonalAccessToken::findToken($tokenStr);
            if ($token && $token->tokenable) {
                static::$resolvedUser = $token->tokenable;
                static::$isResolved = true;
                return static::$resolvedUser;
            }
        }

        static::$resolvedUser = null;
        static::$isResolved = true;
        return null;
    }

    public static function clearUserCache(): void
    {
        static::$resolvedUser = null;
        static::$isResolved = false;
    }
}
