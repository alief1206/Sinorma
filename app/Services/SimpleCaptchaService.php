<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SimpleCaptchaService
{
    private const TTL_SECONDS = 600; // 10 menit
    private const LOGIN_FAIL_TTL_SECONDS = 900; // 15 menit
    public const LOGIN_FAIL_THRESHOLD = 3;

    /**
     * Buat soal matematika lokal sederhana (one-time use via token di Cache).
     *
     * @param  string  $scope  'login' atau 'public_alsintan'
     * @return array{token: string, question: string}
     */
    public static function generate(string $scope = 'login'): array
    {
        $scope = in_array($scope, ['login', 'public_alsintan'], true) ? $scope : 'login';

        if ($scope === 'public_alsintan') {
            // Perkalian mudah untuk form publik (2..9 x 2..5)
            $a = random_int(2, 9);
            $b = random_int(2, 5);
            $answer = $a * $b;
            $question = "{$a} × {$b} = ?";
        } else {
            // Soal ringan untuk login (penjumlahan kecil atau perkalian mudah)
            if (random_int(0, 1) === 0) {
                $a = random_int(2, 9);
                $b = random_int(2, 9);
                $answer = $a + $b;
                $question = "{$a} + {$b} = ?";
            } else {
                $a = random_int(2, 6);
                $b = random_int(2, 5);
                $answer = $a * $b;
                $question = "{$a} × {$b} = ?";
            }
        }

        $token = Str::random(40);
        Cache::put(self::cacheKey($token), [
            'scope'  => $scope,
            'answer' => $answer,
        ], self::TTL_SECONDS);

        return [
            'token'    => $token,
            'question' => $question,
        ];
    }

    /**
     * Verifikasi jawaban CAPTCHA (one-time use: langsung dihapus setelah dicek).
     */
    public static function verify(?string $token, $answer, string $scope = 'login'): bool
    {
        if (empty($token) || $answer === null || trim((string) $answer) === '') {
            return false;
        }

        $record = Cache::pull(self::cacheKey($token));
        if (!is_array($record) || ($record['scope'] ?? null) !== $scope) {
            return false;
        }

        $clean = trim((string) $answer);
        if (!preg_match('/^-?\d+$/', $clean)) {
            return false;
        }

        return (int) $clean === (int) $record['answer'];
    }

    public static function getLoginFailCount(string $ip): int
    {
        return (int) Cache::get(self::loginFailKey($ip), 0);
    }

    public static function requiresLoginCaptcha(string $ip): bool
    {
        return self::getLoginFailCount($ip) >= self::LOGIN_FAIL_THRESHOLD;
    }

    public static function incrementLoginFail(string $ip): int
    {
        $key = self::loginFailKey($ip);
        $count = ((int) Cache::get($key, 0)) + 1;
        Cache::put($key, $count, self::LOGIN_FAIL_TTL_SECONDS);

        return $count;
    }

    public static function clearLoginFail(string $ip): void
    {
        Cache::forget(self::loginFailKey($ip));
    }

    private static function cacheKey(string $token): string
    {
        return 'simple_captcha_' . hash('sha256', $token);
    }

    private static function loginFailKey(string $ip): string
    {
        return 'login_fail_count_' . md5($ip);
    }
}
