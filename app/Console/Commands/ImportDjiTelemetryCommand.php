<?php

namespace App\Console\Commands;

use App\Models\AlsintanReport;
use App\Models\AlsintanUnit;
use App\Models\AlsintanUnitAssignment;
use App\Models\District;
use App\Models\DroneFlight;
use App\Models\DroneMission;
use App\Models\FarmerGroup;
use App\Models\Subdistrict;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportDjiTelemetryCommand extends Command
{
    protected $signature = 'import:dji-telemetry
                            {--dir=* : Folder ekspor DJI SmartFarm (default: djiag_export & djiag_export_cloud4rozen)}
                            {--skip-tracks : Lewati pembacaan file playback CSV untuk impor cepat}
                            {--fresh-missions : Hitung ulang agregasi drone_missions dari drone_flights}';

    protected $description = 'Seed 7 unit drone pertanian Banyuwangi beserta histori penguasaan/pilot dan impor telemetri penerbangan DJI SmartFarm ke database';

    protected array $spatialPolygons = [];
    protected array $districtByName = [];
    protected array $subdistrictByKey = [];

    public function handle(): int
    {
        $this->info('====================================================================');
        $this->info('  SINORMATANI - IMPOR ARMADA DRONE & TELEMETRI DJI SMARTFARM        ');
        $this->info('====================================================================');

        $this->loadMasterGeography();
        $this->loadSpatialBoundaries();

        // 1. Seed / Upsert 7 Unit Drone + Histori Assignment
        [$unitsBySn, $assignmentsByUnit] = $this->seedUnitsAndAssignments();
        $this->info('Master 7 unit drone & histori penguasaan (cut-off tanggal) tersinkronisasi.');

        // 2. Kumpulkan direktori sumber ekspor DJI
        $dirs = $this->option('dir');
        if (empty($dirs)) {
            $dirs = [
                '/Volumes/APPLE02/SINORMATANI/djiag_export',
                '/Volumes/APPLE02/SINORMATANI/djiag_export_cloud4rozen',
            ];
        }

        $skipTracks = (bool) $this->option('skip-tracks');
        $imported = 0;
        $skipped = 0;

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                $this->warn("Direktori tidak ditemukan, dilewati: {$dir}");
                continue;
            }
            $this->info("Memproses ekspor DJI: {$dir}");
            [$inc, $skp] = $this->importDirectory($dir, $unitsBySn, $assignmentsByUnit, $skipTracks);
            $imported += $inc;
            $skipped += $skp;
        }

        $this->info("Total penerbangan diproses: {$imported} (dilewati: {$skipped}).");

        // 3. Agregasi drone_flights -> drone_missions
        $missionCount = $this->rebuildMissions((bool) $this->option('fresh-missions'));
        $this->info("Total misi harian (drone_missions) tersinkronisasi: {$missionCount}.");

        $this->info('====================================================================');
        $this->info('  SELESAI! Total flights di DB: ' . DroneFlight::count() . ' | Total misi: ' . DroneMission::count());
        $this->info('====================================================================');

        return Command::SUCCESS;
    }

    protected function loadMasterGeography(): void
    {
        foreach (District::all() as $d) {
            $this->districtByName[$this->normName($d->name)] = $d;
        }

        foreach (Subdistrict::with('district')->get() as $s) {
            if ($s->district) {
                $key = $this->normName($s->district->name) . '|' . $this->normName($s->name);
                $this->subdistrictByKey[$key] = $s;
            }
        }
    }

    protected function loadSpatialBoundaries(): void
    {
        $geojsonPath = '/Volumes/APPLE02/SINORMATANI/DATA/banyuwangi_subdistricts.geojson';
        if (file_exists($geojsonPath)) {
            $decoded = json_decode(file_get_contents($geojsonPath), true);
            foreach ($decoded['features'] ?? [] as $feature) {
                $props = $feature['properties'] ?? [];
                $geom = $feature['geometry'] ?? null;
                if (!$geom) {
                    continue;
                }
                $kec = (string) ($props['district_name'] ?? $props['KECAMATAN'] ?? $props['WADMKC'] ?? '');
                $desa = (string) ($props['village_name'] ?? $props['DESA'] ?? $props['NAMOBJ'] ?? '');
                $this->addSpatialPolygon($kec, $desa, $geom);
            }
            $this->info('Boundary spasial desa dimuat dari GeoJSON: ' . count($this->spatialPolygons) . ' poligon.');
            return;
        }

        // Fallback ke tabel subdistrict_boundaries
        $rows = DB::table('subdistrict_boundaries')->get(['district_name', 'village_name', 'geojson']);
        foreach ($rows as $row) {
            $geom = is_string($row->geojson) ? json_decode($row->geojson, true) : null;
            if ($geom) {
                $this->addSpatialPolygon((string) $row->district_name, (string) $row->village_name, $geom);
            }
        }
        $this->info('Boundary spasial desa dimuat dari database: ' . count($this->spatialPolygons) . ' poligon.');
    }

    protected function addSpatialPolygon(string $kec, string $desa, array $geom): void
    {
        $type = $geom['type'] ?? '';
        $coords = $geom['coordinates'] ?? [];
        $rings = [];

        if ($type === 'Polygon' && !empty($coords[0])) {
            $rings[] = $coords[0];
        } elseif ($type === 'MultiPolygon') {
            foreach ($coords as $poly) {
                if (!empty($poly[0])) {
                    $rings[] = $poly[0];
                }
            }
        }

        if (empty($rings)) {
            return;
        }

        $minX = INF;
        $maxX = -INF;
        $minY = INF;
        $maxY = -INF;
        foreach ($rings as $ring) {
            foreach ($ring as $pt) {
                $x = (float) $pt[0];
                $y = (float) $pt[1];
                if ($x < $minX) $minX = $x;
                if ($x > $maxX) $maxX = $x;
                if ($y < $minY) $minY = $y;
                if ($y > $maxY) $maxY = $y;
            }
        }

        $this->spatialPolygons[] = [
            'kec' => $kec,
            'desa' => $desa,
            'minX' => $minX,
            'maxX' => $maxX,
            'minY' => $minY,
            'maxY' => $maxY,
            'rings' => $rings,
        ];
    }

    protected function resolveLocation(?float $lat, ?float $lng): array
    {
        if ($lat === null || $lng === null || ($lat == 0.0 && $lng == 0.0)) {
            return ['district_id' => null, 'subdistrict_id' => null, 'kecamatan' => null, 'desa' => null];
        }

        foreach ($this->spatialPolygons as $poly) {
            if ($lng < $poly['minX'] || $lng > $poly['maxX'] || $lat < $poly['minY'] || $lat > $poly['maxY']) {
                continue;
            }
            foreach ($poly['rings'] as $ring) {
                if ($this->pointInRing($lng, $lat, $ring)) {
                    $dist = $this->districtByName[$this->normName($poly['kec'])] ?? null;
                    $subKey = $this->normName($poly['kec']) . '|' . $this->normName($poly['desa']);
                    $sub = $this->subdistrictByKey[$subKey] ?? null;

                    return [
                        'district_id' => $dist?->id,
                        'subdistrict_id' => $sub?->id,
                        'kecamatan' => $dist ? $dist->name : ucwords(strtolower($poly['kec'])),
                        'desa' => $sub ? $sub->name : strtoupper($poly['desa']),
                    ];
                }
            }
        }

        return ['district_id' => null, 'subdistrict_id' => null, 'kecamatan' => null, 'desa' => null];
    }

    protected function pointInRing(float $x, float $y, array $ring): bool
    {
        $inside = false;
        $n = count($ring);
        $j = $n - 1;
        for ($i = 0; $i < $n; $i++) {
            $xi = (float) $ring[$i][0];
            $yi = (float) $ring[$i][1];
            $xj = (float) $ring[$j][0];
            $yj = (float) $ring[$j][1];

            $intersect = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-15) + $xi);
            if ($intersect) {
                $inside = !$inside;
            }
            $j = $i;
        }
        return $inside;
    }

    protected function seedUnitsAndAssignments(): array
    {
        $yanmarReport = AlsintanReport::where('alsintan_name', 'LIKE', '%Drone Yanmar%')->first();

        $unitDefs = [
            [
                'unit_code' => 'DRN-T25-BI-01',
                'alsintan_report_id' => null,
                'unit_name' => 'T25-Tani Makmur',
                'category' => 'Drone Pertanian',
                'brand' => 'DJI Agras',
                'model_type' => 'T25',
                'hardware_sn' => '1581F6BUB24B20018P10',
                'tank_capacity_liter' => 20,
                'funding_source' => 'Bank Indonesia',
                'acquisition_year' => 2025,
                'telemetry_source' => 'dji_smartfarm',
                'asset_status' => 'Aktif Beroperasi',
                'condition' => 'Baik',
                'current_manager_type' => 'UPJA',
                'current_manager_name' => 'UPJA Tani Makmur',
                'current_pilot_name' => 'Gilang',
                'homebase_kecamatan' => 'Rogojampi',
                'homebase_desa' => 'GLADAG',
                'homebase_lat' => -8.3180100,
                'homebase_lng' => 114.3090100,
                'service_radius_km' => 15.00,
                'notes' => 'Drone 20L Bantuan Bank Indonesia dikelola UPJA Tani Makmur (Rogojampi). Aktif spraying & spreading lintas 12 kecamatan.',
                'assignments' => [
                    [
                        'manager_type' => 'UPJA',
                        'manager_name' => 'UPJA Tani Makmur',
                        'pilot_name' => 'Gilang',
                        'kecamatan' => 'Rogojampi',
                        'desa' => 'GLADAG',
                        'assigned_from' => '2025-07-01',
                        'assigned_to' => null,
                        'is_current' => true,
                        'status' => 'Aktif',
                        'notes' => 'Pengelola aktif sejak awal operasional Bantuan Bank Indonesia.',
                    ],
                ],
            ],
            [
                'unit_code' => 'DRN-T25A-APBD-01',
                'alsintan_report_id' => null,
                'unit_name' => 'Agras T25A',
                'category' => 'Drone Pertanian',
                'brand' => 'DJI Agras',
                'model_type' => 'T25P',
                'hardware_sn' => '1581F836W256H0012474',
                'tank_capacity_liter' => 20,
                'funding_source' => 'APBD',
                'acquisition_year' => 2025,
                'telemetry_source' => 'dji_smartfarm',
                'asset_status' => 'Aktif Beroperasi',
                'condition' => 'Baik',
                'current_manager_type' => 'UPJA',
                'current_manager_name' => 'UPJA Tunas Harapan Tegalsari',
                'current_pilot_name' => 'Imam Mubarok',
                'homebase_kecamatan' => 'Tegalsari',
                'homebase_desa' => 'TEGALSARI',
                'homebase_lat' => -8.3810200,
                'homebase_lng' => 114.1610200,
                'service_radius_km' => 10.00,
                'notes' => 'Sebelum 1 Oktober 2026 dioperasikan Brigade Dinas (nickname Agras T25), sejak Oktober 2026 dialihkan ke UPJA Tunas Harapan Tegalsari.',
                'assignments' => [
                    [
                        'manager_type' => 'Brigade Dinas',
                        'manager_name' => 'Brigade Alsintan Dinas',
                        'pilot_name' => 'Tim Brigade Dinas',
                        'kecamatan' => 'Giri',
                        'desa' => 'MOJOPANGGUNG',
                        'assigned_from' => '2025-12-01',
                        'assigned_to' => '2026-09-30',
                        'is_current' => false,
                        'status' => 'Selesai',
                        'notes' => 'Fase operasional di bawah Brigade Dinas sebelum serah terima ke Tegalsari.',
                    ],
                    [
                        'manager_type' => 'UPJA',
                        'manager_name' => 'UPJA Tunas Harapan Tegalsari',
                        'pilot_name' => 'Imam Mubarok',
                        'kecamatan' => 'Tegalsari',
                        'desa' => 'TEGALSARI',
                        'assigned_from' => '2026-10-01',
                        'assigned_to' => null,
                        'is_current' => true,
                        'status' => 'Aktif',
                        'notes' => 'Penempatan aktif mulai Oktober 2026 di UPJA Tunas Harapan Tegalsari.',
                    ],
                ],
            ],
            [
                'unit_code' => 'DRN-T10-APBD-01',
                'alsintan_report_id' => null,
                'unit_name' => 'Agras T10',
                'category' => 'Drone Pertanian',
                'brand' => 'DJI Agras',
                'model_type' => 'T10',
                'hardware_sn' => '3TNDJ6Q002F07Q',
                'tank_capacity_liter' => 10,
                'funding_source' => 'APBD',
                'acquisition_year' => 2023,
                'telemetry_source' => 'dji_smartfarm',
                'asset_status' => 'Aktif Beroperasi',
                'condition' => 'Baik',
                'current_manager_type' => 'Brigade Pangan',
                'current_manager_name' => 'Brigade Pangan Ketapangsari',
                'current_pilot_name' => 'Firhan Hafids',
                'homebase_kecamatan' => 'Srono',
                'homebase_desa' => 'KEBAMAN',
                'homebase_lat' => -8.3810200,
                'homebase_lng' => 114.2601200,
                'service_radius_km' => 10.00,
                'notes' => 'Sebelum 6 April 2026 dioperasikan Brigade Dinas, sejak 6 April 2026 dikelola Brigade Pangan Ketapangsari Srono.',
                'assignments' => [
                    [
                        'manager_type' => 'Brigade Dinas',
                        'manager_name' => 'Brigade Alsintan Dinas',
                        'pilot_name' => 'Tim Brigade Dinas',
                        'kecamatan' => 'Giri',
                        'desa' => 'MOJOPANGGUNG',
                        'assigned_from' => '2023-06-01',
                        'assigned_to' => '2026-04-05',
                        'is_current' => false,
                        'status' => 'Selesai',
                        'notes' => 'Fase operasional mobile Brigade Dinas lintas kecamatan.',
                    ],
                    [
                        'manager_type' => 'Brigade Pangan',
                        'manager_name' => 'Brigade Pangan Ketapangsari',
                        'pilot_name' => 'Firhan Hafids',
                        'kecamatan' => 'Srono',
                        'desa' => 'KEBAMAN',
                        'assigned_from' => '2026-04-06',
                        'assigned_to' => null,
                        'is_current' => true,
                        'status' => 'Aktif',
                        'notes' => 'Penempatan aktif mulai 6 April 2026 di Brigade Pangan Ketapangsari Srono.',
                    ],
                ],
            ],
            [
                'unit_code' => 'DRN-YM20-APBN-01',
                'alsintan_report_id' => $yanmarReport?->id,
                'unit_name' => 'Drone Yanmar G20',
                'category' => 'Drone Pertanian',
                'brand' => 'Yanmar',
                'model_type' => 'G20',
                'hardware_sn' => 'YANMAR-G20-BWI-01',
                'tank_capacity_liter' => 20,
                'funding_source' => 'APBN',
                'acquisition_year' => 2025,
                'telemetry_source' => 'manual',
                'asset_status' => 'Aktif Beroperasi',
                'condition' => 'Baik',
                'current_manager_type' => 'Kelompok Tani',
                'current_manager_name' => 'Kelompok Tani Temusari Kembiritan',
                'current_pilot_name' => 'Ferdian Firdaus',
                'homebase_kecamatan' => 'Genteng',
                'homebase_desa' => 'KEMBIRITAN',
                'homebase_lat' => -8.3584200,
                'homebase_lng' => 114.1654100,
                'service_radius_km' => 10.00,
                'notes' => 'Unit Non-DJI (Yanmar G20 APBN). Sebelumnya tercatat di Brigade Dinas (alsintan_reports), kini beroperasi di Poktan Temusari Kembiritan, Genteng.',
                'assignments' => [
                    [
                        'manager_type' => 'Brigade Dinas',
                        'manager_name' => 'Brigade Alsintan Dinas',
                        'pilot_name' => 'Ilham Agung Aribowo',
                        'kecamatan' => 'Giri',
                        'desa' => 'MOJOPANGGUNG',
                        'assigned_from' => '2025-01-01',
                        'assigned_to' => '2025-12-31',
                        'is_current' => false,
                        'status' => 'Selesai',
                        'notes' => 'Pencatatan awal BAST APBN di Brigade Dinas.',
                    ],
                    [
                        'manager_type' => 'Kelompok Tani',
                        'manager_name' => 'Kelompok Tani Temusari Kembiritan',
                        'pilot_name' => 'Ferdian Firdaus',
                        'kecamatan' => 'Genteng',
                        'desa' => 'KEMBIRITAN',
                        'assigned_from' => '2026-01-01',
                        'assigned_to' => null,
                        'is_current' => true,
                        'status' => 'Aktif',
                        'notes' => 'Penempatan aktif di Poktan Temusari Kembiritan, Kec. Genteng (pelaporan manual non-DJI).',
                    ],
                ],
            ],
            [
                'unit_code' => 'DRN-T25B-APBD-02',
                'alsintan_report_id' => null,
                'unit_name' => 'Agras T25B',
                'category' => 'Drone Pertanian',
                'brand' => 'DJI Agras',
                'model_type' => 'T25P',
                'hardware_sn' => null,
                'tank_capacity_liter' => 20,
                'funding_source' => 'APBD',
                'acquisition_year' => 2026,
                'telemetry_source' => 'dji_smartfarm',
                'asset_status' => 'Rencana Penempatan',
                'condition' => 'Baik',
                'current_manager_type' => 'Brigade Dinas',
                'current_manager_name' => 'Brigade Alsintan Dinas',
                'current_pilot_name' => 'Toha Muchtar',
                'homebase_kecamatan' => 'Giri',
                'homebase_desa' => 'MOJOPANGGUNG',
                'homebase_lat' => -8.2156000,
                'homebase_lng' => 114.3552000,
                'service_radius_km' => 15.00,
                'notes' => 'Rencana penempatan 1 unit baru APBD di Brigade Dinas sebagai armada mobile cepat untuk wilayah hotspot & 5 kecamatan belum terlayani.',
                'assignments' => [
                    [
                        'manager_type' => 'Brigade Dinas',
                        'manager_name' => 'Brigade Alsintan Dinas',
                        'pilot_name' => 'Toha Muchtar',
                        'kecamatan' => 'Giri',
                        'desa' => 'MOJOPANGGUNG',
                        'assigned_from' => '2026-12-01',
                        'assigned_to' => null,
                        'is_current' => true,
                        'status' => 'Rencana',
                        'notes' => 'Rencana penempatan Brigade Dinas.',
                    ],
                ],
            ],
            [
                'unit_code' => 'DRN-T25C-APBD-03',
                'alsintan_report_id' => null,
                'unit_name' => 'Agras T25C',
                'category' => 'Drone Pertanian',
                'brand' => 'DJI Agras',
                'model_type' => 'T25P',
                'hardware_sn' => null,
                'tank_capacity_liter' => 20,
                'funding_source' => 'APBD',
                'acquisition_year' => 2026,
                'telemetry_source' => 'dji_smartfarm',
                'asset_status' => 'Rencana Penempatan',
                'condition' => 'Baik',
                'current_manager_type' => 'UPJA',
                'current_manager_name' => 'UPJA Glagah',
                'current_pilot_name' => null,
                'homebase_kecamatan' => 'Glagah',
                'homebase_desa' => 'GLAGAH',
                'homebase_lat' => -8.2167694,
                'homebase_lng' => 114.3318948,
                'service_radius_km' => 10.00,
                'notes' => 'Rencana penempatan 1 unit baru APBD di UPJA Glagah.',
                'assignments' => [
                    [
                        'manager_type' => 'UPJA',
                        'manager_name' => 'UPJA Glagah',
                        'pilot_name' => null,
                        'kecamatan' => 'Glagah',
                        'desa' => 'GLAGAH',
                        'assigned_from' => '2026-12-01',
                        'assigned_to' => null,
                        'is_current' => true,
                        'status' => 'Rencana',
                        'notes' => 'Rencana penempatan UPJA Glagah.',
                    ],
                ],
            ],
            [
                'unit_code' => 'DRN-T25D-APBD-04',
                'alsintan_report_id' => null,
                'unit_name' => 'Agras T25D',
                'category' => 'Drone Pertanian',
                'brand' => 'DJI Agras',
                'model_type' => 'T25P',
                'hardware_sn' => null,
                'tank_capacity_liter' => 20,
                'funding_source' => 'APBD',
                'acquisition_year' => 2026,
                'telemetry_source' => 'dji_smartfarm',
                'asset_status' => 'Rencana Penempatan',
                'condition' => 'Baik',
                'current_manager_type' => 'UPJA',
                'current_manager_name' => 'UPJA Purwoharjo',
                'current_pilot_name' => null,
                'homebase_kecamatan' => 'Purwoharjo',
                'homebase_desa' => 'PURWOHARJO',
                'homebase_lat' => -8.5488533,
                'homebase_lng' => 114.2623786,
                'service_radius_km' => 10.00,
                'notes' => 'Rencana penempatan 1 unit baru APBD di UPJA Purwoharjo (sentra LP2B 4.682 Ha).',
                'assignments' => [
                    [
                        'manager_type' => 'UPJA',
                        'manager_name' => 'UPJA Purwoharjo',
                        'pilot_name' => null,
                        'kecamatan' => 'Purwoharjo',
                        'desa' => 'PURWOHARJO',
                        'assigned_from' => '2026-12-01',
                        'assigned_to' => null,
                        'is_current' => true,
                        'status' => 'Rencana',
                        'notes' => 'Rencana penempatan UPJA Purwoharjo.',
                    ],
                ],
            ],
        ];

        $unitsBySn = [];
        $assignmentsByUnit = [];

        foreach ($unitDefs as $def) {
            $assignments = $def['assignments'];
            unset($def['assignments']);

            $dist = $this->districtByName[$this->normName($def['homebase_kecamatan'])] ?? null;
            $subKey = $this->normName($def['homebase_kecamatan']) . '|' . $this->normName((string) $def['homebase_desa']);
            $sub = $this->subdistrictByKey[$subKey] ?? null;

            $def['district_id'] = $dist?->id;
            $def['subdistrict_id'] = $sub?->id;

            $unit = AlsintanUnit::updateOrCreate(
                ['unit_code' => $def['unit_code']],
                $def
            );

            if (!empty($unit->hardware_sn)) {
                $unitsBySn[$unit->hardware_sn] = $unit;
            }

            $unitAssignments = [];
            foreach ($assignments as $a) {
                $aDist = $this->districtByName[$this->normName($a['kecamatan'])] ?? null;
                $aSubKey = $this->normName($a['kecamatan']) . '|' . $this->normName((string) $a['desa']);
                $aSub = $this->subdistrictByKey[$aSubKey] ?? null;

                $fgId = $this->findMatchingFarmerGroup($a['manager_name'], $aSub?->id);

                $assign = AlsintanUnitAssignment::updateOrCreate(
                    [
                        'unit_id' => $unit->id,
                        'assigned_from' => $a['assigned_from'],
                        'manager_name' => $a['manager_name'],
                    ],
                    [
                        'manager_type' => $a['manager_type'],
                        'farmer_group_id' => $fgId,
                        'pilot_name' => $a['pilot_name'],
                        'district_id' => $aDist?->id,
                        'subdistrict_id' => $aSub?->id,
                        'kecamatan' => $a['kecamatan'],
                        'desa' => $a['desa'],
                        'assigned_to' => $a['assigned_to'],
                        'is_current' => $a['is_current'],
                        'status' => $a['status'],
                        'notes' => $a['notes'],
                    ]
                );
                $unitAssignments[] = $assign;
            }

            $assignmentsByUnit[$unit->id] = $unitAssignments;
        }

        return [$unitsBySn, $assignmentsByUnit];
    }

    protected function findMatchingFarmerGroup(string $managerName, ?int $subdistrictId): ?int
    {
        $clean = trim(preg_replace('/^(upja|poktan|kelompok tani|brigade pangan)\s+/i', '', $managerName));
        if (empty($clean)) {
            return null;
        }

        $q = FarmerGroup::query();
        if ($subdistrictId) {
            $q->where('id_subdistrict', $subdistrictId);
        }
        $fg = $q->where('name', 'LIKE', "%{$clean}%")->first();
        return $fg?->id;
    }

    protected function resolveAssignmentForDate(array $assignments, string $dateStr): ?AlsintanUnitAssignment
    {
        foreach ($assignments as $assign) {
            $from = $assign->assigned_from?->format('Y-m-d') ?? '1900-01-01';
            $to = $assign->assigned_to?->format('Y-m-d') ?? '2999-12-31';
            if ($dateStr >= $from && $dateStr <= $to) {
                return $assign;
            }
        }
        return $assignments[count($assignments) - 1] ?? null;
    }

    protected function importDirectory(string $dir, array $unitsBySn, array $assignmentsByUnit, bool $skipTracks): array
    {
        $listPath = rtrim($dir, '/') . '/_cache/flight_records_all.json';
        if (!file_exists($listPath)) {
            $this->error("File tidak ditemukan: {$listPath}");
            return [0, 0];
        }

        $records = json_decode(file_get_contents($listPath), true);
        if (!is_array($records)) {
            $this->error("JSON tidak valid: {$listPath}");
            return [0, 0];
        }

        $detailsDir = rtrim($dir, '/') . '/_cache/details';
        $playbackDir = rtrim($dir, '/') . '/playback_per_flight';
        $dirBaseName = basename(rtrim($dir, '/'));

        $bar = $this->output->createProgressBar(count($records));
        $bar->start();

        $imported = 0;
        $skipped = 0;

        foreach ($records as $rec) {
            $bar->advance();
            $rid = $rec['id'] ?? null;
            if (!$rid) {
                $skipped++;
                continue;
            }

            $detPath = "{$detailsDir}/{$rid}.json";
            $det = file_exists($detPath) ? (json_decode(file_get_contents($detPath), true) ?: []) : [];

            $hardwareSn = trim((string) ($det['hardware_id'] ?? ''));
            $unit = $unitsBySn[$hardwareSn] ?? null;
            if (!$unit) {
                $skipped++;
                continue;
            }

            $takeoffAt = $this->parseTimestampWib($rec['start_timestamp'] ?? null);
            $landingAt = $this->parseTimestampWib($rec['end_timestamp'] ?? null);
            $flightDate = $takeoffAt
                ? $takeoffAt->format('Y-m-d')
                : ($this->parseCreateDate($rec['create_date'] ?? null) ?? date('Y-m-d'));

            $assign = $this->resolveAssignmentForDate($assignmentsByUnit[$unit->id] ?? [], $flightDate);

            $lat = isset($rec['lat']) && is_numeric($rec['lat']) ? round((float) $rec['lat'], 7) : null;
            $lng = isset($rec['lng']) && is_numeric($rec['lng']) ? round((float) $rec['lng'], 7) : null;
            $loc = $this->resolveLocation($lat, $lng);

            $usageType = $rec['usage_type'] ?? null;
            $taskType = $usageType === 0 ? 'Spray' : ($usageType === 1 ? 'Spread' : 'Other');
            $flightMode = !empty($rec['manual_mode']) ? 'Manual' : 'Auto';

            $csvPath = "{$playbackDir}/{$rid}.csv";
            $csvRel = file_exists($csvPath) ? "{$dirBaseName}/playback_per_flight/{$rid}.csv" : null;

            $trackMeta = (!$skipTracks && file_exists($csvPath))
                ? $this->parsePlaybackCsv($csvPath)
                : [
                    'points' => 0,
                    'bat_start' => null,
                    'bat_end' => null,
                    'rtk_status' => ((int) ($det['use_rtk_flag'] ?? 0)) === 1 ? 'RTK' : 'SINGLE_POINT',
                    'obstacle_hits' => 0,
                    'track_geojson' => null,
                ];

            DroneFlight::updateOrCreate(
                ['external_record_id' => (int) $rid],
                [
                    'unit_id' => $unit->id,
                    'assignment_id' => $assign?->id,
                    'district_id' => $loc['district_id'],
                    'subdistrict_id' => $loc['subdistrict_id'],
                    'kecamatan' => $loc['kecamatan'],
                    'desa' => $loc['desa'],
                    'serial_number' => $rec['serial_number'] ?? null,
                    'device_nickname' => $rec['nickname'] ?? null,
                    'drone_type' => $det['drone_type'] ?? ($rec['drone_type'] ?? null),
                    'hardware_sn' => $hardwareSn ?: null,
                    'flight_date' => $flightDate,
                    'takeoff_at' => $takeoffAt?->format('Y-m-d H:i:s'),
                    'landing_at' => $landingAt?->format('Y-m-d H:i:s'),
                    'duration_seconds' => (int) ($rec['work_time_seconds'] ?? 0),
                    'task_type' => $taskType,
                    'flight_mode' => $flightMode,
                    'area_ha' => $this->boundFloat(((float) ($rec['new_work_area'] ?? 0)) / 10000.0, 0, 500, 4) ?? 0,
                    'spray_l' => $this->boundFloat(((float) ($rec['spray_usage'] ?? 0)) / 1000.0, 0, 5000, 3) ?? 0,
                    'spread_kg' => $this->boundFloat(((float) ($rec['sow_usage'] ?? 0)) / 1000.0, 0, 5000, 3) ?? 0,
                    'flow_rate' => $this->boundFloat($det['min_flow_speed_per_mu'] ?? null, 0, 50000, 2),
                    'max_speed_ms' => $this->boundFloat($det['max_flight_speed'] ?? $rec['work_speed'] ?? null, 0, 50, 2),
                    'radar_height_m' => $this->boundFloat($det['max_radar_height'] ?? $rec['radar_height'] ?? null, 0, 100, 2),
                    'spray_width_m' => $this->boundFloat($rec['spray_width'] ?? null, 0, 50, 2),
                    'batteries_sn' => !empty($det['batteries_sn']) ? substr((string) $det['batteries_sn'], 0, 180) : null,
                    'battery_start_pct' => $trackMeta['bat_start'],
                    'battery_end_pct' => $trackMeta['bat_end'],
                    'use_rtk' => ((int) ($det['use_rtk_flag'] ?? 0)) === 1 || in_array(strtoupper((string) $trackMeta['rtk_status']), ['FIX', 'RTK_FIX', 'RTK'], true),
                    'rtk_status' => $trackMeta['rtk_status'],
                    'obstacle_hits' => $trackMeta['obstacle_hits'],
                    'telemetry_points' => $trackMeta['points'],
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'location_text' => !empty($rec['location']) ? substr((string) $rec['location'], 0, 255) : null,
                    'dji_flyer_name' => $rec['flyer_name'] ?? null,
                    'dji_team_name' => $rec['team_name'] ?? null,
                    'playback_url' => "https://www.djiag.com/record/{$rid}",
                    'playback_csv_rel' => $csvRel,
                    'track_geojson' => $trackMeta['track_geojson'],
                ]
            );

            $imported++;
        }

        $bar->finish();
        $this->newLine();

        return [$imported, $skipped];
    }

    protected function parsePlaybackCsv(string $csvPath): array
    {
        $handle = fopen($csvPath, 'r');
        if (!$handle) {
            return ['points' => 0, 'bat_start' => null, 'bat_end' => null, 'rtk_status' => null, 'obstacle_hits' => 0, 'track_geojson' => null];
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return ['points' => 0, 'bat_start' => null, 'bat_end' => null, 'rtk_status' => null, 'obstacle_hits' => 0, 'track_geojson' => null];
        }

        $idx = array_flip($header);
        $iLat = $idx['latitude'] ?? null;
        $iLng = $idx['longitude'] ?? null;
        $iBat = $idx['battery_pct'] ?? null;
        $iRtk = $idx['rtk_status'] ?? null;
        $iObs = $idx['obstacle_avoidance'] ?? null;

        $points = 0;
        $batStart = null;
        $batEnd = null;
        $rtkStatus = null;
        $obstacleHits = 0;
        $rawCoords = [];

        while (($row = fgetcsv($handle)) !== false) {
            $points++;
            if ($iBat !== null && isset($row[$iBat]) && is_numeric($row[$iBat])) {
                $b = (int) $row[$iBat];
                if ($b > 0 && $b <= 100) {
                    if ($batStart === null) {
                        $batStart = $b;
                    }
                    $batEnd = $b;
                }
            }
            if ($iRtk !== null && !empty($row[$iRtk])) {
                $rtkStatus = substr(trim((string) $row[$iRtk]), 0, 60);
            }
            if ($iObs !== null && isset($row[$iObs]) && strtolower(trim((string) $row[$iObs])) === 'true') {
                $obstacleHits++;
            }
            if ($iLat !== null && $iLng !== null && isset($row[$iLat], $row[$iLng])) {
                $lat = (float) $row[$iLat];
                $lng = (float) $row[$iLng];
                if ($lat !== 0.0 && $lng !== 0.0 && abs($lat) <= 90 && abs($lng) <= 180) {
                    $rawCoords[] = [round($lng, 6), round($lat, 6)];
                }
            }
        }
        fclose($handle);

        $trackJson = null;
        $coordCount = count($rawCoords);
        if ($coordCount >= 2) {
            $maxPts = 36;
            $sampled = [];
            if ($coordCount <= $maxPts) {
                $sampled = $rawCoords;
            } else {
                $step = ($coordCount - 1) / ($maxPts - 1);
                for ($k = 0; $k < $maxPts; $k++) {
                    $pos = (int) round($k * $step);
                    $sampled[] = $rawCoords[min($pos, $coordCount - 1)];
                }
            }
            $trackJson = json_encode([
                'type' => 'LineString',
                'coordinates' => $sampled,
            ]);
        }

        return [
            'points' => $points,
            'bat_start' => $batStart,
            'bat_end' => $batEnd,
            'rtk_status' => $rtkStatus,
            'obstacle_hits' => $obstacleHits,
            'track_geojson' => $trackJson,
        ];
    }

    protected function rebuildMissions(bool $fresh): int
    {
        if ($fresh) {
            DB::table('drone_flights')->update(['mission_id' => null]);
            DB::table('drone_missions')->where('source', 'dji_telemetry')->delete();
        }

        $groups = DB::table('drone_flights')
            ->select(
                'unit_id',
                DB::raw('COALESCE(assignment_id, 0) as assign_key'),
                'flight_date',
                DB::raw('COALESCE(district_id, 0) as dist_key'),
                DB::raw('COALESCE(subdistrict_id, 0) as sub_key'),
                DB::raw('MAX(kecamatan) as kecamatan'),
                DB::raw('MAX(desa) as desa'),
                DB::raw('COUNT(*) as flight_count'),
                DB::raw('SUM(area_ha) as total_area_ha'),
                DB::raw('SUM(spray_l) as total_spray_l'),
                DB::raw('SUM(spread_kg) as total_spread_kg'),
                DB::raw('SUM(duration_seconds) as total_duration_s'),
                DB::raw("SUM(CASE WHEN flight_mode = 'Auto' THEN 1 ELSE 0 END) as auto_flights"),
                DB::raw("SUM(CASE WHEN flight_mode = 'Manual' THEN 1 ELSE 0 END) as manual_flights"),
                DB::raw("SUM(CASE WHEN task_type = 'Spray' THEN 1 ELSE 0 END) as spray_flights"),
                DB::raw("SUM(CASE WHEN task_type = 'Spread' THEN 1 ELSE 0 END) as spread_flights"),
                DB::raw('AVG(latitude) as centroid_lat'),
                DB::raw('AVG(longitude) as centroid_lng')
            )
            ->groupBy('unit_id', 'assign_key', 'flight_date', 'dist_key', 'sub_key')
            ->get();

        $assignPilots = AlsintanUnitAssignment::pluck('pilot_name', 'id')->toArray();
        $count = 0;

        foreach ($groups as $g) {
            $assignId = ((int) $g->assign_key) > 0 ? (int) $g->assign_key : null;
            $distId = ((int) $g->dist_key) > 0 ? (int) $g->dist_key : null;
            $subId = ((int) $g->sub_key) > 0 ? (int) $g->sub_key : null;

            $category = 'Spray';
            if ((int) $g->spray_flights > 0 && (int) $g->spread_flights > 0) {
                $category = 'Mixed';
            } elseif ((int) $g->spread_flights > 0) {
                $category = 'Spread';
            }

            $code = sprintf('MSN-U%d-A%d-%s-S%d', $g->unit_id, (int) $g->assign_key, str_replace('-', '', $g->flight_date), (int) $g->sub_key);

            $mission = DroneMission::updateOrCreate(
                ['mission_code' => $code],
                [
                    'unit_id' => $g->unit_id,
                    'assignment_id' => $assignId,
                    'district_id' => $distId,
                    'subdistrict_id' => $subId,
                    'kecamatan' => $g->kecamatan,
                    'desa' => $g->desa,
                    'mission_date' => $g->flight_date,
                    'task_category' => $category,
                    'flight_count' => (int) $g->flight_count,
                    'total_area_ha' => round((float) $g->total_area_ha, 4),
                    'total_spray_l' => round((float) $g->total_spray_l, 3),
                    'total_spread_kg' => round((float) $g->total_spread_kg, 3),
                    'total_duration_s' => (int) $g->total_duration_s,
                    'auto_flights' => (int) $g->auto_flights,
                    'manual_flights' => (int) $g->manual_flights,
                    'centroid_lat' => $g->centroid_lat ? round((float) $g->centroid_lat, 7) : null,
                    'centroid_lng' => $g->centroid_lng ? round((float) $g->centroid_lng, 7) : null,
                    'pilot_name_reported' => $assignId ? ($assignPilots[$assignId] ?? null) : null,
                    'source' => 'dji_telemetry',
                ]
            );

            DB::table('drone_flights')
                ->where('unit_id', $g->unit_id)
                ->where('flight_date', $g->flight_date)
                ->when($assignId, fn($q) => $q->where('assignment_id', $assignId), fn($q) => $q->whereNull('assignment_id'))
                ->when($subId, fn($q) => $q->where('subdistrict_id', $subId), fn($q) => $q->whereNull('subdistrict_id'))
                ->update(['mission_id' => $mission->id]);

            $count++;
        }

        return $count;
    }

    protected function parseTimestampWib($ts): ?Carbon
    {
        if (empty($ts) || !is_numeric($ts)) {
            return null;
        }
        $val = (float) $ts;
        if ($val > 1e12) {
            $val /= 1000.0;
        }
        return Carbon::createFromTimestamp((int) round($val), 'Asia/Jakarta');
    }

    protected function parseCreateDate($raw): ?string
    {
        $s = preg_replace('/\D/', '', (string) $raw);
        if (strlen($s) === 8) {
            return substr($s, 0, 4) . '-' . substr($s, 4, 2) . '-' . substr($s, 6, 2);
        }
        return null;
    }

    protected function normName(string $str): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim($str)));
    }

    protected function boundFloat($val, float $min, float $max, int $precision = 2): ?float
    {
        if ($val === null || $val === '' || !is_numeric($val)) {
            return null;
        }
        $f = (float) $val;
        if (!is_finite($f) || $f < $min || $f > $max) {
            return null;
        }
        return round($f, $precision);
    }
}
