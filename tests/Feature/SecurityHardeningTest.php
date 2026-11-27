<?php

namespace Tests\Feature;

use App\Exports\AlsintanReportExport;
use App\Http\Controllers\FuncController;
use App\Models\AlsintanReport;
use App\Models\BppCenter;
use App\Models\DataHelper;
use App\Models\District;
use App\Models\Farmer;
use App\Models\Program;
use App\Models\Subdistrict;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        FuncController::clearUserCache();
    }

    protected function tearDown(): void
    {
        FuncController::clearUserCache();
        parent::tearDown();
    }

    public function test_security_headers_include_csp_and_hardening_headers(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_leftover_dev_routes_are_removed(): void
    {
        $this->get('/test-login')->assertStatus(404);
        $this->get('/welcome')->assertStatus(404);
    }

    public function test_login_sets_httponly_cookie_and_authenticates_api_requests(): void
    {
        $password = 'S3curePass99!';
        $user = User::create([
            'name' => 'Test Admin Security',
            'email' => 'sec_admin_' . uniqid() . '@example.com',
            'password' => Hash::make($password),
            'role' => 1,
        ]);

        $loginResp = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $loginResp->assertStatus(200)->assertJson(['status' => true]);

        $cookieKey = config('app.api_token', 'sinorma-access-token');
        $authCookie = null;
        foreach ($loginResp->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $cookieKey) {
                $authCookie = $cookie;
                break;
            }
        }

        $this->assertNotNull($authCookie, 'Auth cookie must be set on login.');
        $this->assertTrue($authCookie->isHttpOnly(), 'Auth cookie must be HttpOnly.');
        $this->assertNotEquals($loginResp->json('data.token'), $authCookie->getValue(), 'Auth cookie value must be encrypted.');

        // Authenticate API endpoint using only the HttpOnly encrypted cookie (no Authorization header)
        $apiResp = $this->withCredentials()
            ->withUnencryptedCookie($cookieKey, $authCookie->getValue())
            ->getJson('/api/programs');

        $apiResp->assertStatus(200);
    }

    public function test_expired_sanctum_token_is_rejected_on_web_dashboard(): void
    {
        $user = User::create([
            'name' => 'Expired Token User',
            'email' => 'sec_exp_' . uniqid() . '@example.com',
            'password' => Hash::make('S3curePass99!'),
            'role' => 1,
        ]);

        $plainText = $user->createToken('test')->plainTextToken;
        $tokenModel = PersonalAccessToken::findToken($plainText);
        $tokenModel->forceFill([
            'created_at' => now()->subDays(5),
            'expires_at' => now()->subDays(4),
        ])->save();

        $cookieKey = config('app.api_token', 'sinorma-access-token');

        $response = $this->withCookie($cookieKey, $plainText)
            ->get('/dashboard/profile');

        $response->assertRedirect(route('auth.login'));
    }

    public function test_report_parcel_blocks_get_and_escapes_rotation_pattern_xss(): void
    {
        $user = User::create([
            'name' => 'Admin Report Test',
            'email' => 'sec_rpt_' . uniqid() . '@example.com',
            'password' => Hash::make('S3curePass99!'),
            'role' => 1,
        ]);
        $plainText = $user->createToken('test')->plainTextToken;
        $cookieKey = config('app.api_token', 'sinorma-access-token');

        // GET must be rejected (405 Method Not Allowed)
        $this->withCookie($cookieKey, $plainText)
            ->get('/dashboard/crop-distribution/report-parcel?report_data={}')
            ->assertStatus(405);

        FuncController::clearUserCache();

        // POST with HTML/script inside rotation_pattern must not render raw script tag
        $payload = json_encode(['rotation_pattern' => '<img src=x onerror=alert(1)>Padi']);
        $postResp = $this->withCookie($cookieKey, $plainText)
            ->post('/dashboard/crop-distribution/report-parcel', ['report_data' => $payload]);

        $postResp->assertStatus(200);
        $postResp->assertDontSee('<img src=x onerror=alert(1)>', false);
        $postResp->assertSee('Padi');
    }

    public function test_role2_cannot_escalate_via_service_office_or_admin_sync_endpoints(): void
    {
        $districts = District::orderBy('id')->take(2)->get();
        if ($districts->count() < 2) {
            $this->markTestSkipped('Membutuhkan minimal 2 kecamatan di database.');
        }

        $role2 = User::create([
            'name' => 'Petugas Kec A',
            'email' => 'sec_role2_' . uniqid() . '@example.com',
            'password' => Hash::make('S3curePass99!'),
            'role' => 2,
            'id_district' => $districts[0]->id,
        ]);
        $plainText = $role2->createToken('test')->plainTextToken;
        $cookieKey = config('app.api_token', 'sinorma-access-token');

        $bpp = BppCenter::first();
        if ($bpp) {
            $this->withCredentials()
                ->withCookie($cookieKey, $plainText)
                ->postJson('/dashboard/kantor-pelayanan/update-bpp/' . $bpp->id, [
                    'coordinator_user_id' => $role2->id,
                ])
                ->assertStatus(403);
        }

        FuncController::clearUserCache();
        $this->withCredentials()
            ->withCookie($cookieKey, $plainText)
            ->postJson('/dashboard/opt-reports/trigger-ai')
            ->assertStatus(403);

        FuncController::clearUserCache();
        $this->withCredentials()
            ->withCookie($cookieKey, $plainText)
            ->postJson('/dashboard/commodity-prices/sync')
            ->assertStatus(403);

        // API role:1 import routes must return 403 for Role 2
        $this->withToken($plainText)
            ->postJson('/api/farmers/import')
            ->assertStatus(403);

        $this->withToken($plainText)
            ->postJson('/api/datahelper/import')
            ->assertStatus(403);
    }

    public function test_role2_district_isolation_blocks_cross_district_farmer_and_datahelper_idor(): void
    {
        $districts = District::orderBy('id')->take(2)->get();
        if ($districts->count() < 2) {
            $this->markTestSkipped('Membutuhkan minimal 2 kecamatan di database.');
        }

        $subA = Subdistrict::where('id_district', $districts[0]->id)->first();
        $subB = Subdistrict::where('id_district', $districts[1]->id)->first();
        if (!$subA || !$subB) {
            $this->markTestSkipped('Membutuhkan data desa di kedua kecamatan.');
        }

        $role2 = User::create([
            'name' => 'Petugas Isolasi A',
            'email' => 'sec_iso_' . uniqid() . '@example.com',
            'password' => Hash::make('S3curePass99!'),
            'role' => 2,
            'id_district' => $districts[0]->id,
        ]);
        $plainText = $role2->createToken('test')->plainTextToken;
        $cookieKey = config('app.api_token', 'sinorma-access-token');

        $farmerInB = Farmer::create([
            'name' => 'Petani Wilayah B',
            'nik' => '351099' . str_pad((string) random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT),
            'id_subdistrict' => $subB->id,
            'land_area' => 1.5,
            'address' => 'Jl. Test B',
            'farmer_group' => 'Poktan Test B',
        ]);

        // Web FarmerController IDOR check
        $this->withCredentials()
            ->withCookie($cookieKey, $plainText)
            ->getJson('/dashboard/farmers/' . $farmerInB->id)
            ->assertStatus(403);

        FuncController::clearUserCache();
        $this->withCredentials()
            ->withCookie($cookieKey, $plainText)
            ->deleteJson('/dashboard/farmers/' . $farmerInB->id)
            ->assertStatus(403);

        // API FarmerController store into District B must be blocked
        $this->withToken($plainText)
            ->postJson('/api/farmers', [
                'name' => 'Petani Lintas',
                'nik' => '351088' . str_pad((string) random_int(1000000000, 9999999999), 10, '0', STR_PAD_LEFT),
                'id_subdistrict' => $subB->id,
                'land_area' => 1.0,
                'address' => 'Alamat B',
                'farmer_group' => 'Poktan B',
            ])
            ->assertStatus(403);

        // DataHelper updateLocation & destroy across district must be blocked (and destroy must not throw 500)
        $program = Program::first();
        if ($program) {
            $helperInB = DataHelper::create([
                'farmer_id' => $farmerInB->id,
                'program_id' => $program->id,
                'unit' => '1',
                'year' => 2026,
                'status' => 'Usulan',
                'satuan' => 'Unit',
            ]);

            FuncController::clearUserCache();
            $this->withCredentials()
                ->withCookie($cookieKey, $plainText)
                ->postJson('/dashboard/data-support/update-location/' . $helperInB->id, [
                    'latitude' => -8.21,
                    'longitude' => 114.36,
                ])
                ->assertStatus(403);

            $this->withToken($plainText)
                ->deleteJson('/api/datahelper/' . $helperInB->id)
                ->assertStatus(403);
        }

        // Alsintan destroy must be blocked for Role 2
        $alsintan = AlsintanReport::create([
            'alsintan_name' => '=CMD("calc")',
            'kelompok_tani' => 'Poktan Uji',
            'kecamatan' => $districts[1]->name,
            'desa' => $subB->name,
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-02',
            'total_area' => 2.5,
            'condition' => 'Baik',
            'maintenance_done' => 'Ganti oli',
            'report_date' => '2026-01-03',
            'user_and_location' => 'Lokasi B',
            'status_verifikasi' => 'Pending',
        ]);

        $this->withToken($plainText)
            ->deleteJson('/api/alsintan-reports/' . $alsintan->id)
            ->assertStatus(403);

        // Formula injection neutralization in AlsintanReportExport
        $exportRows = (new AlsintanReportExport(['search' => '=CMD("calc")']))->collection();
        $matched = $exportRows->firstWhere('kelompok_tani', 'Poktan Uji');
        $this->assertNotNull($matched);
        $this->assertSame("'=CMD(\"calc\")", $matched['alsintan_name']);
    }

    public function test_change_profile_requires_current_password(): void
    {
        $user = User::create([
            'name' => 'Profile Guard User',
            'email' => 'sec_prof_' . uniqid() . '@example.com',
            'password' => Hash::make('OldPass123!'),
            'role' => 2,
        ]);
        $token = $user->createToken('test')->plainTextToken;

        // Missing current_password -> 422
        $this->withToken($token)
            ->postJson('/api/change-profile', [
                'name' => 'Updated Name',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertStatus(422);

        // Wrong current_password -> 422
        $this->withToken($token)
            ->postJson('/api/change-profile', [
                'name' => 'Updated Name',
                'current_password' => 'WrongPass123!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertStatus(422);

        // Correct current_password -> 200
        $this->withToken($token)
            ->postJson('/api/change-profile', [
                'name' => 'Updated Name',
                'current_password' => 'OldPass123!',
                'password' => 'NewPass123!',
                'password_confirmation' => 'NewPass123!',
            ])
            ->assertStatus(200);
    }

    public function test_stateful_browser_login_cookie_is_not_double_encrypted_and_opens_dashboard(): void
    {
        $password = 'S3curePass99!';
        $user = User::create([
            'name' => 'Browser Login Admin',
            'email' => 'sec_browser_' . uniqid() . '@example.com',
            'password' => Hash::make($password),
            'role' => 1,
        ]);

        // Simulasikan browser nyata dengan header Referer (memicu EnsureFrontendRequestsAreStateful)
        $appUrl = rtrim((string) config('app.url', 'http://localhost'), '/');
        $loginResp = $this->withHeader('Referer', $appUrl . '/auth/login')
            ->postJson('/api/auth/login', [
                'email' => $user->email,
                'password' => $password,
            ]);

        $loginResp->assertStatus(200)->assertJson(['status' => true]);

        $cookieKey = config('app.api_token', 'sinorma-access-token');
        $authCookie = null;
        foreach ($loginResp->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $cookieKey) {
                $authCookie = $cookie;
                break;
            }
        }
        $this->assertNotNull($authCookie);

        // Gunakan cookie persis seperti yang dikirim browser (sudah terenkripsi 1x) untuk membuka /dashboard/profile
        FuncController::clearUserCache();
        $dashResp = $this->withUnencryptedCookie($cookieKey, $authCookie->getValue())
            ->get('/dashboard/profile');

        $dashResp->assertStatus(200);
        $dashResp->assertSee($user->name);
    }

    public function test_login_captcha_appears_after_3_failed_attempts_and_blocks_until_solved(): void
    {
        $password = 'S3curePass99!';
        $user = User::create([
            'name' => 'Captcha Login User',
            'email' => 'sec_cap_' . uniqid() . '@example.com',
            'password' => Hash::make($password),
            'role' => 1,
        ]);

        \App\Services\SimpleCaptchaService::clearLoginFail('127.0.0.1');

        // Gagal ke-1 dan ke-2: belum wajib CAPTCHA
        $r1 = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong1']);
        $r1->assertStatus(422)->assertJson(['captcha_required' => false]);

        $r2 = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong2']);
        $r2->assertStatus(422)->assertJson(['captcha_required' => false]);

        // Gagal ke-3: CAPTCHA mulai wajib dan soal dikirim
        $r3 = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong3']);
        $r3->assertStatus(422)->assertJson(['captcha_required' => true]);
        $captcha = $r3->json('captcha');
        $this->assertNotEmpty($captcha['token']);
        $this->assertNotEmpty($captcha['question']);

        // Percobaan ke-4 dengan password benar tapi tanpa CAPTCHA -> harus ditolak 422
        $r4 = $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => $password]);
        $r4->assertStatus(422)->assertJson(['captcha_required' => true]);

        // Hitung jawaban dari soal baru pada $r4
        $freshCaptcha = $r4->json('captcha');
        preg_match('/(\d+)\s*([+×])\s*(\d+)/u', $freshCaptcha['question'], $m);
        $expected = $m[2] === '+' ? ((int) $m[1] + (int) $m[3]) : ((int) $m[1] * (int) $m[3]);

        // Login dengan jawaban CAPTCHA benar -> 200 OK
        $r5 = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => $password,
            'captcha_token' => $freshCaptcha['token'],
            'captcha_answer' => (string) $expected,
        ]);
        $r5->assertStatus(200)->assertJson(['status' => true]);
    }

    public function test_public_alsintan_form_requires_valid_multiplication_captcha(): void
    {
        $page = $this->get('/laporanalsintan');
        $page->assertStatus(200);
        $page->assertSee('Verifikasi Keamanan (Hitung Perkalian)');

        // Submit tanpa CAPTCHA -> 422
        $failResp = $this->postJson('/laporanalsintan', [
            'alsintan_name' => 'Traktor Uji',
            'kecamatan' => 'Rogojampi',
            'desa' => 'Rogojampi',
            'kelompok_tani' => 'Poktan Uji',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-02',
            'total_area' => 1.5,
            'condition' => 'Baik',
            'maintenance_done' => 'Servis rutin',
            'user_and_location' => 'Sawah Barat',
        ]);
        $failResp->assertStatus(422);

        $captcha = $failResp->json('captcha');
        $this->assertMatchesRegularExpression('/^\d+\s×\s\d+\s=\s\?$/u', $captcha['question']);
        preg_match('/(\d+)\s×\s(\d+)/u', $captcha['question'], $m);
        $answer = (int) $m[1] * (int) $m[2];

        // Submit dengan jawaban perkalian benar -> 200 OK
        $okResp = $this->postJson('/laporanalsintan', [
            'alsintan_name' => 'Traktor Uji',
            'kecamatan' => 'Rogojampi',
            'desa' => 'Rogojampi',
            'kelompok_tani' => 'Poktan Uji',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-02',
            'total_area' => 1.5,
            'condition' => 'Baik',
            'maintenance_done' => 'Servis rutin',
            'user_and_location' => 'Sawah Barat',
            'captcha_token' => $captcha['token'],
            'captcha_answer' => (string) $answer,
        ]);
        $okResp->assertStatus(200)->assertJson(['status' => true]);
    }
}
