<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CoordinateHelperController extends Controller
{
    /**
     * Bounding box indikatif Kabupaten Banyuwangi (dengan margin aman di perbatasan).
     */
    private const BWI_LAT_MIN = -8.95;
    private const BWI_LAT_MAX = -7.65;
    private const BWI_LNG_MIN = 113.60;
    private const BWI_LNG_MAX = 114.70;

    /**
     * Allowlist host Google Maps / Shareloc untuk mencegah SSRF.
     */
    private const ALLOWED_HOSTS = [
        'maps.app.goo.gl',
        'goo.gl',
        'maps.google.com',
        'maps.google.co.id',
        'www.google.com',
        'google.com',
        'www.google.co.id',
        'google.co.id',
        'g.page',
        'share.google',
    ];

    /**
     * Resolve link Shareloc WhatsApp / Google Maps (termasuk shortlink maps.app.goo.gl)
     * menjadi koordinat WGS84 (lat, lng).
     */
    public function resolveLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        $rawUrl = trim($validated['url']);

        // Ambil URL pertama jika user menempel seluruh pesan WA berisi teks + link
        if (preg_match('/https?:\/\/[^\s<>"\']+/i', $rawUrl, $urlMatch)) {
            $rawUrl = rtrim($urlMatch[0], '.,;)]}');
        }

        if (!$this->isAllowedMapsUrl($rawUrl)) {
            return response()->json([
                'success' => false,
                'message' => 'Tautan tidak dikenali sebagai tautan Google Maps / Shareloc yang valid.',
            ], 422);
        }

        // 1. Coba ekstrak langsung dari URL tanpa melakukan request keluar
        $direct = $this->extractCoordinatesFromUrl($rawUrl);
        if ($direct !== null) {
            return $this->successCoordinateResponse($direct['lat'], $direct['lng'], $rawUrl, $direct['source']);
        }

        // 2. Ikuti redirect shortlink secara aman (maks 5 hop, anti-SSRF tiap hop)
        $currentUrl = $rawUrl;
        $maxHops = 5;

        try {
            for ($hop = 0; $hop < $maxHops; $hop++) {
                if (!$this->isAllowedMapsUrl($currentUrl) || !$this->resolvesToPublicIp($currentUrl)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tautan tujuan tidak diizinkan atau tidak aman.',
                    ], 422);
                }

                $response = Http::withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; SINORMATANI-Banyuwangi/1.0)',
                    'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
                ])->withOptions([
                    'allow_redirects' => false,
                    'timeout' => 6,
                    'connect_timeout' => 4,
                ])->get($currentUrl);

                $status = $response->status();

                if ($status >= 300 && $status < 400) {
                    $location = $response->header('Location');
                    if (empty($location)) {
                        break;
                    }

                    $nextUrl = $this->resolveRelativeUrl($currentUrl, $location);
                    if ($nextUrl === null) {
                        break;
                    }

                    $extracted = $this->extractCoordinatesFromUrl($nextUrl);
                    if ($extracted !== null) {
                        return $this->successCoordinateResponse(
                            $extracted['lat'],
                            $extracted['lng'],
                            $nextUrl,
                            $extracted['source']
                        );
                    }

                    $currentUrl = $nextUrl;
                    continue;
                }

                // Status 200 OK: coba ekstrak dari potongan HTML (canonical, og:image, atau data pin)
                if ($status >= 200 && $status < 300) {
                    $body = substr((string) $response->body(), 0, 131072);
                    $fromHtml = $this->extractCoordinatesFromHtml($body);
                    if ($fromHtml !== null) {
                        return $this->successCoordinateResponse(
                            $fromHtml['lat'],
                            $fromHtml['lng'],
                            $currentUrl,
                            $fromHtml['source']
                        );
                    }
                }

                break;
            }
        } catch (\Throwable $e) {
            Log::warning('CoordinateHelper resolveLink failed', [
                'url' => $rawUrl,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuka tautan Google Maps. Periksa koneksi internet server atau salin langsung angka koordinatnya.',
            ], 502);
        }

        return response()->json([
            'success' => false,
            'message' => 'Koordinat tidak ditemukan di dalam tautan tersebut. Pastikan tautan mengarah ke titik lokasi spesifik di Google Maps.',
        ], 422);
    }

    /**
     * Format respons standar hasil ekstraksi koordinat.
     */
    private function successCoordinateResponse(float $lat, float $lng, string $resolvedUrl, string $source): JsonResponse
    {
        $inBanyuwangi = (
            $lat >= self::BWI_LAT_MIN && $lat <= self::BWI_LAT_MAX &&
            $lng >= self::BWI_LNG_MIN && $lng <= self::BWI_LNG_MAX
        );

        return response()->json([
            'success' => true,
            'lat' => round($lat, 7),
            'lng' => round($lng, 7),
            'resolved_url' => $resolvedUrl,
            'source' => $source,
            'in_banyuwangi' => $inBanyuwangi,
        ]);
    }

    /**
     * Validasi URL harus HTTPS/HTTP dan termasuk allowlist domain Google Maps.
     */
    public function isAllowedMapsUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if (!empty($parts['user']) || !empty($parts['pass'])) {
            return false;
        }

        $host = strtolower($parts['host']);
        if (!in_array($host, self::ALLOWED_HOSTS, true)) {
            return false;
        }

        $path = $parts['path'] ?? '/';
        if ($host === 'goo.gl' && !str_starts_with($path, '/maps')) {
            return false;
        }

        if (in_array($host, ['www.google.com', 'google.com', 'www.google.co.id', 'google.co.id'], true)) {
            if (!str_starts_with($path, '/maps') && !str_starts_with($path, '/url')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Pastikan DNS host resolve ke IP publik (bukan localhost/LAN/metadata cloud).
     */
    private function resolvesToPublicIp(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return false;
        }

        $ips = @gethostbynamel($host);
        if (!$ips || count($ips) === 0) {
            return false;
        }

        foreach ($ips as $ip) {
            $validPublic = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if ($validPublic === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Gabungkan URL redirect relatif terhadap URL dasar.
     */
    private function resolveRelativeUrl(string $baseUrl, string $location): ?string
    {
        $location = trim($location);
        if (preg_match('/^https?:\/\//i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        if (!$base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }

        $origin = $base['scheme'] . '://' . $base['host'];
        if (str_starts_with($location, '//')) {
            return $base['scheme'] . ':' . $location;
        }
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        return $origin . '/' . ltrim($location, '/');
    }

    /**
     * Ekstrak koordinat (lat, lng) dari berbagai pola URL Google Maps.
     *
     * @return array{lat: float, lng: float, source: string}|null
     */
    public function extractCoordinatesFromUrl(string $url): ?array
    {
        $decoded = urldecode($url);

        // Prioritas 1: Pin aktual Google Maps (!3d<lat>!4d<lng>)
        if (preg_match('/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/', $decoded, $m)) {
            return $this->validatePair((float) $m[1], (float) $m[2], 'gmaps_pin');
        }

        // Prioritas 2: Query parameter q=, query=, ll=, center=, destination=, daddr=, sll=, viewpoint=
        $queryString = parse_url($url, PHP_URL_QUERY);
        if ($queryString) {
            parse_str($queryString, $params);
            $candidateKeys = ['q', 'query', 'll', 'center', 'sll', 'destination', 'daddr', 'viewpoint'];
            foreach ($candidateKeys as $key) {
                if (empty($params[$key]) || !is_string($params[$key])) {
                    continue;
                }
                $val = trim($params[$key]);
                $pair = $this->extractPairFromText($val);
                if ($pair !== null) {
                    $pair['source'] = 'gmaps_query_' . $key;
                    return $pair;
                }
            }
        }

        // Prioritas 3: DMS atau DD di path /maps/place/... atau /maps/search/...
        $path = parse_url($url, PHP_URL_PATH);
        if ($path) {
            $decodedPath = urldecode(str_replace('+', ' ', $path));
            $pair = $this->extractPairFromText($decodedPath);
            if ($pair !== null) {
                $pair['source'] = 'gmaps_path';
                return $pair;
            }
        }

        // Prioritas 4: Viewport center (@lat,lng,zoom)
        if (preg_match('/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/', $decoded, $m)) {
            return $this->validatePair((float) $m[1], (float) $m[2], 'gmaps_viewport');
        }

        return null;
    }

    /**
     * Ekstrak koordinat dari konten HTML Google Maps (og:image center=, canonical URL, atau pin !3d!4d).
     *
     * @return array{lat: float, lng: float, source: string}|null
     */
    private function extractCoordinatesFromHtml(string $html): ?array
    {
        $unescaped = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (preg_match('/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/', $unescaped, $m)) {
            return $this->validatePair((float) $m[1], (float) $m[2], 'gmaps_html_pin');
        }

        if (preg_match('/center=(-?\d{1,2}\.\d+)(?:%2C|,)(-?\d{1,3}\.\d+)/i', $unescaped, $m)) {
            return $this->validatePair((float) $m[1], (float) $m[2], 'gmaps_og_image');
        }

        if (preg_match('/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/', $unescaped, $m)) {
            return $this->validatePair((float) $m[1], (float) $m[2], 'gmaps_html_viewport');
        }

        return null;
    }

    /**
     * Ekstrak pasangan koordinat DD atau DMS dari potongan teks URL.
     *
     * @return array{lat: float, lng: float, source: string}|null
     */
    private function extractPairFromText(string $text): ?array
    {
        $dmsDir = '/(\d{1,2})\s*[°º]\s*(\d{1,2})\s*[\'’′]\s*(\d{1,2}(?:[.,]\d+)?)\s*(?:"|”|″|\'\')?\s*([NS]|LS|LU)[\s,;+]+(\d{1,3})\s*[°º]\s*(\d{1,2})\s*[\'’′]\s*(\d{1,2}(?:[.,]\d+)?)\s*(?:"|”|″|\'\')?\s*([EW]|BT|BB)/iu';
        if (preg_match($dmsDir, $text, $m)) {
            $lat = (float) $m[1] + ((float) $m[2] / 60) + ((float) str_replace(',', '.', $m[3]) / 3600);
            if (in_array(strtoupper($m[4]), ['S', 'LS'], true)) {
                $lat = -$lat;
            }
            $lng = (float) $m[5] + ((float) $m[6] / 60) + ((float) str_replace(',', '.', $m[7]) / 3600);
            if (in_array(strtoupper($m[8]), ['W', 'BB'], true)) {
                $lng = -$lng;
            }
            return $this->validatePair($lat, $lng, 'gmaps_dms');
        }

        if (preg_match('/(-?\d{1,2}\.\d{3,})\s*[,+\s]\s*(-?\d{1,3}\.\d{3,})/', $text, $m)) {
            return $this->validatePair((float) $m[1], (float) $m[2], 'gmaps_dd');
        }

        return null;
    }

    /**
     * Validasi rentang koordinat WGS84.
     *
     * @return array{lat: float, lng: float, source: string}|null
     */
    private function validatePair(float $lat, float $lng, string $source): ?array
    {
        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return null;
        }
        if ($lat === 0.0 && $lng === 0.0) {
            return null;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'source' => $source,
        ];
    }
}
