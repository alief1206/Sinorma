<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cookie;
use Laravel\Sanctum\PersonalAccessToken;

class FuncController extends Controller
{
    public static function getUser()
    {
        $cookieKey = config('app.api_token', env('API_TOKEN', 'sinorma-access-token'));
        $tokenStr = Cookie::get($cookieKey);
        if (!empty($tokenStr)) {
            $token = PersonalAccessToken::findToken($tokenStr);
            if ($token && $token->tokenable) {
                return $token->tokenable;
            }
        }

        return null;
    }
}
