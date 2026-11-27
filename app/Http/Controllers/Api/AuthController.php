<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\SimpleCaptchaService;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $ip = (string) $request->ip();
        $requiresCaptcha = SimpleCaptchaService::requiresLoginCaptcha($ip);

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            $resp = [
                'status' => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data' => null,
                'captcha_required' => $requiresCaptcha,
            ];
            if ($requiresCaptcha) {
                $resp['captcha'] = SimpleCaptchaService::generate('login');
            }
            return response()->json($resp, 422);
        }

        // Jika sudah gagal login >= 3x, wajib lolos CAPTCHA lokal sebelum cek kredensial
        if ($requiresCaptcha) {
            $captchaOk = SimpleCaptchaService::verify(
                $request->input('captcha_token'),
                $request->input('captcha_answer'),
                'login'
            );

            if (!$captchaOk) {
                return response()->json([
                    'status' => false,
                    'message' => 'Jawaban verifikasi keamanan (CAPTCHA) salah atau kedaluwarsa. Silakan hitung ulang.',
                    'data' => null,
                    'captcha_required' => true,
                    'captcha' => SimpleCaptchaService::generate('login'),
                ], 422);
            }
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            $failCount = SimpleCaptchaService::incrementLoginFail($ip);
            $nowRequiresCaptcha = $failCount >= SimpleCaptchaService::LOGIN_FAIL_THRESHOLD;

            $resp = [
                'status' => false,
                'message' => 'Pastikan email dan password benar.',
                'data' => null,
                'captcha_required' => $nowRequiresCaptcha,
            ];
            if ($nowRequiresCaptcha) {
                $resp['captcha'] = SimpleCaptchaService::generate('login');
            }

            return response()->json($resp, 422);
        }

        // Reset hitungan gagal login setelah berhasil
        SimpleCaptchaService::clearLoginFail($ip);

        // Bersihkan token lama untuk IP/klien yang sama guna mencegah penumpukan token basi
        try {
            $user->tokens()->where('name', $request->ip())->delete();
        } catch (\Throwable $e) {}

        $expirationMinutes = (int) config('sanctum.expiration', 1440);
        $token = $user->createToken($request->ip(), ['*'], now()->addMinutes($expirationMinutes))->plainTextToken;

        $cookieKey = config('app.api_token', 'sinorma-access-token');
        $isSecure = $request->isSecure() || (bool) config('session.secure', false);

        $response = response()->json([
            'status' => true,
            'message' => 'Berhasil login.',
            'data' => [
                'token' => $token,
                'user' => $user,
                'role' => $user->role,
                'id_district' => $user->id_district,
            ]
        ], 200);

        $response->withCookie(cookie($cookieKey, $token, $expirationMinutes, '/', null, $isSecure, true, false, 'lax'));
        if ($cookieKey !== 'sinorma-access-token') {
            $response->withCookie(cookie('sinorma-access-token', $token, $expirationMinutes, '/', null, $isSecure, true, false, 'lax'));
        }

        return $response;
    }

    public function logout(Request $request)
    {
        try {
            $currentToken = $request->user()?->currentAccessToken();
            if ($currentToken && method_exists($currentToken, 'delete')) {
                $currentToken->delete();
            } else {
                $accessToken = $request->bearerToken();
                if ($accessToken) {
                    $token = PersonalAccessToken::findToken($accessToken);
                    if ($token) {
                        $token->delete();
                    }
                }
            }

            $cookieKey = config('app.api_token', 'sinorma-access-token');

            return response()->json([
                'status' => true,
                'message' => 'Berhasil logout.',
                'data' => null
            ], 200)
                ->withCookie(Cookie::forget($cookieKey))
                ->withCookie(Cookie::forget('sinorma-access-token'));
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Galat.',
                'data' => null
            ], 500);
        }
    }

    public function changeProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'current_password' => 'required_with:password|nullable|string',
            'password' => 'nullable|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/|confirmed',
        ], [
            'current_password.required_with' => 'Kata sandi saat ini wajib diisi untuk mengganti kata sandi.',
            'password.regex' => 'Kata sandi baru minimal 8 karakter dan wajib mengandung huruf besar, huruf kecil, serta angka.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'data' => null
            ], 422);
        }

        if ($request->filled('password') && !Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Kata sandi saat ini tidak sesuai.',
                'data' => null
            ], 422);
        }

        $user->name = $request->name;

        $passwordChanged = false;
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
            $passwordChanged = true;
        }

        $user->save();

        if ($passwordChanged) {
            $currentTokenId = $user->currentAccessToken()?->id;
            $user->tokens()->when($currentTokenId, fn ($q) => $q->where('id', '!=', $currentTokenId))->delete();
        }

        return response()->json([
            'status' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => null
        ], 200);
    }
}
