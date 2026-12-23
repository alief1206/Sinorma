<?php

namespace Tests\Unit;

use App\Models\AssistanceVoucher;
use App\Models\Farmer;
use App\Models\FarmerAllocation;
use App\Services\VoucherSecurityService;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class VoucherSecurityServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    public function test_desil_classification_tiers_match_policy_rules(): void
    {
        $d1 = VoucherSecurityService::classifyDesil(1);
        $this->assertTrue($d1['eligible']);
        $this->assertSame('PRIORITAS_UTAMA_DESIL_1_2', $d1['tier']);
        $this->assertNotNull($d1['capital_note']);

        $d4 = VoucherSecurityService::classifyDesil(4);
        $this->assertTrue($d4['eligible']);
        $this->assertSame('PRIORITAS_UTAMA_DESIL_3_4', $d4['tier']);
        $this->assertNull($d4['capital_note']);

        $d6 = VoucherSecurityService::classifyDesil(6);
        $this->assertTrue($d6['eligible']);
        $this->assertSame('AKSES_TERBATAS_DESIL_5_7', $d6['tier']);

        $d8 = VoucherSecurityService::classifyDesil(8);
        $this->assertFalse($d8['eligible']);
        $this->assertSame('EKSKLUSI_NON_SUBSIDI', $d8['tier']);
    }

    public function test_rejects_desil_8_to_10_farmers(): void
    {
        $farmer = (new Farmer())->forceFill([
            'nik' => '3510000000000008',
            'desil' => 8,
            'total_land_area' => 1.0,
        ]);
        $farmer->setRelation('allocations', collect([]));

        $result = VoucherSecurityService::evaluateSubsidyEligibility($farmer);

        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('Desil 8', $result['reason']);
    }

    public function test_rejects_farmers_with_land_area_above_2_hectares(): void
    {
        $farmer = (new Farmer())->forceFill([
            'nik' => '3510000000000003',
            'desil' => 3,
            'total_land_area' => 2.5,
        ]);
        $farmer->setRelation('allocations', collect([
            (new FarmerAllocation())->forceFill([
                'is_subsidized' => true,
                'land_area' => 2.5,
                'year' => 2026,
            ]),
        ]));

        $result = VoucherSecurityService::evaluateSubsidyEligibility($farmer);

        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('maksimal 2,00 Ha', $result['reason']);
    }

    public function test_rejects_non_subsidized_groups_only(): void
    {
        $farmer = (new Farmer())->forceFill([
            'nik' => '3510000000000002',
            'desil' => 2,
            'total_land_area' => 0.5,
        ]);
        $farmer->setRelation('allocations', collect([
            (new FarmerAllocation())->forceFill([
                'is_subsidized' => false,
                'land_area' => 0.5,
                'year' => 2026,
            ]),
        ]));

        $result = VoucherSecurityService::evaluateSubsidyEligibility($farmer);

        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('non-subsidi', $result['reason']);
    }

    public function test_approves_eligible_desil_1_farmer_using_real_allocation_quota(): void
    {
        $farmer = (new Farmer())->forceFill([
            'nik' => '3510000000000001',
            'desil' => 1,
            'total_land_area' => 0.4,
        ]);
        $farmer->setRelation('allocations', collect([
            (new FarmerAllocation())->forceFill([
                'is_subsidized' => true,
                'land_area' => 0.4,
                'year' => 2026,
                'total_urea' => 100,
                'total_npk' => 80,
                'total_organik' => 50,
                'kiosk_code' => 'KIO-001',
                'kiosk_name' => 'Kios Makmur',
            ]),
        ]));

        $result = VoucherSecurityService::evaluateSubsidyEligibility($farmer);

        $this->assertTrue($result['eligible']);
        $this->assertSame(0.4, $result['registered_area']);
        $this->assertSame(230.0, $result['total_kg']);
        $this->assertSame('KIO-001', $result['kiosk_code']);
        $this->assertNotNull($result['desil_info']['capital_note']);
    }

    public function test_hmac_signature_generation_and_verification(): void
    {
        $code = 'PUPUK-ABCD-1234';
        $sig = VoucherSecurityService::generateSignature($code, 10, 'PUPUK_SUBSIDI', 'Kios Test');

        $voucher = new AssistanceVoucher([
            'voucher_code' => $code,
            'farmer_id' => 10,
            'voucher_type' => 'PUPUK_SUBSIDI',
            'target_location' => 'Kios Test',
            'signature_hash' => $sig,
        ]);

        $this->assertTrue(VoucherSecurityService::verify($voucher, $sig));
        $this->assertFalse(VoucherSecurityService::verify($voucher, 'invalid-token'));
    }
}
