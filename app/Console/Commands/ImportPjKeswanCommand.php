<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ServiceFacility;
use App\Models\District;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportPjKeswanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sinorma:import-pj-keswan 
                            {path? : Path file Excel data PJ Keswan RPH}
                            {--dry-run : Simulasi pembaruan tanpa menyimpan ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import data Penanggung Jawab (PJ), Kontak, dan Alamat Kantor Keswan (Puskeswan) dan RPH dari berkas Excel ke database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->argument('path') ?: '/Volumes/APPLE02/SINORMATANI/DATA/data PJ Keswan RPH.xlsx';
        $isDryRun = (bool) $this->option('dry-run');

        if (!file_exists($filePath)) {
            $this->error("Berkas Excel tidak ditemukan di: {$filePath}");
            return 1;
        }

        $this->info("===============================================================================");
        $this->info("   IMPORT & PEMBARUAN PENANGGUNG JAWAB KESWAN (PUSKESWAN) & RPH                ");
        $this->info("===============================================================================");
        $this->info("Berkas Sumber: {$filePath}");
        if ($isDryRun) {
            $this->warn("MODE: DRY RUN (Hanya simulasi, data tidak disimpan ke database)\n");
        } else {
            $this->info("MODE: LIVE UPDATE (Menerapkan perubahan data ke database)\n");
        }

        try {
            $reader = IOFactory::createReaderForFile($filePath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($filePath);
            $sheet = $spreadsheet->getSheet(0);
            $rows = $sheet->toArray();
        } catch (\Throwable $e) {
            $this->error("Gagal membaca berkas Excel: " . $e->getMessage());
            return 1;
        }

        // Ambil mapping Kecamatan
        $districts = District::all();
        $districtMap = [];
        foreach ($districts as $d) {
            $districtMap[strtolower(trim($d->name))] = $d;
        }

        $currentPj = null;
        $currentPhone = null;

        $excelData = [];
        foreach (array_slice($rows, 1) as $idx => $r) {
            $pj = trim((string)($r[1] ?? ''));
            $unit = trim((string)($r[2] ?? ''));
            $address = trim((string)($r[3] ?? ''));
            $phone = trim((string)($r[4] ?? ''));

            if (!empty($pj)) {
                $currentPj = $pj;
            }
            if (!empty($phone)) {
                $currentPhone = $phone;
            }

            if (empty($unit)) {
                continue;
            }

            $excelData[] = [
                'excel_row' => $idx + 2,
                'pj'        => $currentPj,
                'unit'      => $unit,
                'address'   => $address,
                'phone'     => !empty($phone) ? $phone : $currentPhone,
            ];
        }

        $this->info("Total entri terbaca dari Excel: " . count($excelData) . " unit layanan.\n");

        $updatedCount = 0;
        $createdCount = 0;
        $usersCreated = 0;

        DB::beginTransaction();
        try {
            foreach ($excelData as $item) {
                $unitRaw = $item['unit'];
                $pjName = $item['pj'];
                $phone = $item['phone'];
                $address = $item['address'];

                // Tentukan tipe
                $isRph = (stripos($unitRaw, 'RPH') !== false);
                $type = $isRph ? 'RPH' : 'PUSKESWAN';

                // Ekstrak nama kecamatan
                // Khusus RSH Banyuwangi -> Banyuwangi
                // RPH Purwohajo -> Purwoharjo
                $cleanUnit = $unitRaw;
                if (strcasecmp($cleanUnit, 'RSH BANYUWANGI') === 0) {
                    $cleanUnit = 'PUSKESWAN BANYUWANGI';
                }
                if (stripos($cleanUnit, 'Purwohajo') !== false) {
                    $cleanUnit = str_ireplace('Purwohajo', 'Purwoharjo', $cleanUnit);
                }

                $primaryKec = trim(str_ireplace(['PUSKESWAN', 'RPH'], '', $cleanUnit));
                $distObj = $districtMap[strtolower($primaryKec)] ?? null;

                // Cari berdasarkan alamat jika nama kecamatan belum pas
                if (!$distObj) {
                    foreach ($districtMap as $kecKey => $d) {
                        if (stripos($address, $kecKey) !== false) {
                            $distObj = $d;
                            break;
                        }
                    }
                }

                $distId = $distObj ? $distObj->id : null;
                $standardKecName = $distObj ? $distObj->name : $primaryKec;
                $standardFacName = strtoupper($type . ' ' . $standardKecName);

                // Cari fasilitas yang ada di database
                $fac = ServiceFacility::where('name', 'LIKE', "%{$cleanUnit}%")->first();
                if (!$fac && $distId) {
                    $fac = ServiceFacility::where('type', $type)
                        ->where('id_district', $distId)
                        ->first();
                }

                // Cari atau buat User untuk Dokter / Penanggung Jawab
                $user = null;
                if (!empty($pjName)) {
                    $cleanDoctor = trim(preg_replace('/^(drh\.?|dr\.|ir\.)\s*/i', '', $pjName));
                    $user = User::where('name', 'LIKE', "%{$cleanDoctor}%")->first();

                    if (!$user && !$isDryRun) {
                        $emailSlug = Str::slug($pjName);
                        $email = "{$emailSlug}@sinormatani.banyuwangikab.go.id";

                        // Cek email duplikat
                        if (User::where('email', $email)->exists()) {
                            $email = "{$emailSlug}." . rand(10, 99) . "@sinormatani.banyuwangikab.go.id";
                        }

                        $user = User::create([
                            'name'             => $pjName,
                            'email'            => $email,
                            'password'         => bcrypt('SinormaKeswan2026!'),
                            'role'             => '2',
                            'kategori_jabatan' => 'Dokter Hewan / Medik Veteriner',
                            'id_district'      => $distId,
                        ]);
                        $usersCreated++;
                    } elseif ($user && !$isDryRun) {
                        $user->update([
                            'kategori_jabatan' => 'Dokter Hewan / Medik Veteriner',
                            'id_district'      => $distId ?: $user->id_district,
                        ]);
                    }
                }

                if ($fac) {
                    $this->line(sprintf("  ✓ [UPDATE] %-22s (%s)", $fac->name, $standardKecName));
                    $this->line(sprintf("             PJ Lama : %s", $fac->officer ? $fac->officer->name : ($fac->pic_name_kmz ?: '-')));
                    $this->line(sprintf("             PJ Baru : <fg=cyan>%s</> (Telp: %s)", $pjName, $phone));
                    $this->line(sprintf("             Alamat  : %s", $address));

                    if (!$isDryRun) {
                        $fac->update([
                            'officer_user_id' => $user ? $user->id : $fac->officer_user_id,
                            'pic_name_kmz'    => $pjName,
                            'phone'           => $phone,
                            'address'         => $address,
                        ]);
                    }
                    $updatedCount++;
                } else {
                    // Fasilitas baru (seperti RPH Pesanggaran)
                    $this->line(sprintf("  + [NEW]    %-22s (%s)", $standardFacName, $standardKecName));
                    $this->line(sprintf("             PJ      : <fg=green;options=bold>%s</> (Telp: %s)", $pjName, $phone));
                    $this->line(sprintf("             Alamat  : %s", $address));

                    // Koordinat default untuk RPH Pesanggaran di Sumbermulyo
                    $lat = -8.5648336;
                    $lng = 114.0885839;

                    if (!$isDryRun) {
                        ServiceFacility::create([
                            'type'               => $type,
                            'id_district'        => $distId,
                            'name'               => $standardFacName,
                            'district_name'      => $standardKecName,
                            'classification'     => '-',
                            'address'            => $address,
                            'latitude'           => $lat,
                            'longitude'          => $lng,
                            'officer_user_id'    => $user ? $user->id : null,
                            'pic_name_kmz'       => $pjName,
                            'phone'              => $phone,
                            'building_status'    => 'milik sendiri',
                            'building_condition' => 'baik',
                        ]);
                    }
                    $createdCount++;
                }
            }

            if (!$isDryRun) {
                DB::commit();
            } else {
                DB::rollBack();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("Terjadi kesalahan saat memproses data: " . $e->getMessage());
            return 1;
        }

        $this->info("\n===============================================================================");
        if ($isDryRun) {
            $this->warn("Simulasi selesai. {$updatedCount} fasilitas diperbarui, {$createdCount} fasilitas baru.");
            $this->warn("Jalankan tanpa flag --dry-run untuk menyimpan perubahan ke database.");
        } else {
            $this->info("SELESAI! Berhasil memperbarui {$updatedCount} fasilitas dan menambahkan {$createdCount} fasilitas baru.");
            if ($usersCreated > 0) {
                $this->info("Total Akun Dokter Hewan / Penanggung Jawab baru terdaftar: {$usersCreated} pegawai.");
            }
        }
        $this->info("===============================================================================");

        return 0;
    }
}
