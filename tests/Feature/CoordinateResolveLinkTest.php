<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CoordinateResolveLinkTest extends TestCase
{
    public function test_resolves_direct_google_maps_pin_url(): void
    {
        $url = 'https://www.google.com/maps/place/Tegalharjo/@-8.288000,114.025000,17z/data=!3m1!4b1!4m6!3m5!1s0x0:0x0!8m2!3d-8.288056!4d114.025556';

        $response = $this->postJson('/api/coordinate/resolve-link', [
            'url' => $url,
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'lat' => -8.288056,
                'lng' => 114.025556,
                'source' => 'gmaps_pin',
                'in_banyuwangi' => true,
            ]);
    }

    public function test_resolves_whatsapp_shareloc_message_with_text_and_q_param(): void
    {
        $response = $this->postJson('/api/coordinate/resolve-link', [
            'url' => 'Lokasi traktor poktan: https://maps.google.com/?q=-8.36667,114.16667 mohon dicek',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'lat' => -8.36667,
                'lng' => 114.16667,
                'in_banyuwangi' => true,
            ]);
    }

    public function test_resolves_google_maps_dms_path_url(): void
    {
        $response = $this->postJson('/api/coordinate/resolve-link', [
            'url' => 'https://www.google.com/maps/place/8%C2%B017%2717.0%22S+114%C2%B001%2732.0%22E/',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'in_banyuwangi' => true,
            ]);

        $this->assertEqualsWithDelta(-8.2880556, $response->json('lat'), 0.0001);
        $this->assertEqualsWithDelta(114.0255556, $response->json('lng'), 0.0001);
    }

    public function test_rejects_non_google_maps_urls_and_ssrf_targets(): void
    {
        $blockedUrls = [
            'http://127.0.0.1/maps?q=-8.288,114.025',
            'http://169.254.169.254/latest/meta-data/',
            'https://evil.example.com/maps?q=-8.288,114.025',
            'https://goo.gl/not-maps-path',
            'file:///etc/passwd',
        ];

        foreach ($blockedUrls as $badUrl) {
            $this->postJson('/api/coordinate/resolve-link', ['url' => $badUrl])
                ->assertStatus(422)
                ->assertJson(['success' => false]);
        }
    }

    public function test_follows_mocked_shortlink_redirect_safely(): void
    {
        Http::fake([
            'https://maps.app.goo.gl/TestShort123' => Http::response('', 302, [
                'Location' => 'https://www.google.com/maps/place/Test/@-8.288,114.025,17z/data=!3d-8.288056!4d114.025556',
            ]),
        ]);

        $response = $this->postJson('/api/coordinate/resolve-link', [
            'url' => 'https://maps.app.goo.gl/TestShort123',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'lat' => -8.288056,
                'lng' => 114.025556,
                'in_banyuwangi' => true,
            ]);
    }

    public function test_public_alsintan_page_loads_unified_helper_and_allows_ocr_worker_csp(): void
    {
        $response = $this->get('/laporanalsintan');

        $response->assertOk();
        $response->assertSee('sinorma-coordinate-helper.js');
        $response->assertSee('sinorma-coordinate-helper.css');
        $response->assertSee('publicPhotoWidgetContainer');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("worker-src 'self' blob:", $csp);
        $this->assertStringContainsString('https://tessdata.projectnaptha.com', $csp);
    }
}
