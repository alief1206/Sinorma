<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BppCenter;
use App\Models\ServiceFacility;
use App\Models\District;
use App\Models\User;
use ZipArchive;
use SimpleXMLElement;
use Illuminate\Support\Facades\DB;

class ImportBppKmzCommand extends Command
{
    protected $signature = 'sinorma:import-bpp-kmz {path? : Path to KMZ file}';
    protected $description = 'Ekstrak dan import data BPP, Puskeswan, dan RPH dari KMZ ke database SINORMATANI serta auto-link ke Pegawai';

    public function handle()
    {
        $kmzPath = $this->argument('path') ?: '/Users/cloud4rozen/Documents/SINORMATANI/DATA/Peta BPP Kabupaten Banyuwangi.kmz';

        if (!file_exists($kmzPath)) {
            $this->error("Berkas KMZ tidak ditemukan: {$kmzPath}");
            return 1;
        }

        $this->info("Membaca berkas KMZ: {$kmzPath}");

        $zip = new ZipArchive();
        if ($zip->open($kmzPath) !== true) {
            $this->error("Gagal membuka file zip KMZ.");
            return 1;
        }

        $kmlContent = $zip->getFromName('doc.kml');
        $zip->close();

        if (!$kmlContent) {
            $this->error("doc.kml tidak ditemukan di dalam arsip KMZ.");
            return 1;
        }

        // Bersihkan namespace agar parsing SimpleXML mudah dan bebas error
        $cleanXmlStr = preg_replace('/xmlns[^=]*="[^"]*"/', '', $kmlContent);
        $cleanXmlStr = preg_replace('/[a-zA-Z0-9]+:([a-zA-Z0-9]+)/', '$1', $cleanXmlStr);
        $xml = simplexml_load_string($cleanXmlStr);
        if (!$xml) {
            $this->error("Gagal mem-parsing XML dari doc.kml.");
            return 1;
        }

        // Ambil semua master kecamatan untuk pemetaan
        $districts = District::all();
        $districtMap = [];
        foreach ($districts as $d) {
            $cleanName = strtolower(trim($d->name));
            $districtMap[$cleanName] = $d;
        }

        $bppSuccess = 0;
        $facilitySuccess = 0;

        DB::beginTransaction();
        try {
            // =========================================================================
            // 1. PROSES FOLDER "BPP" (Balai Penyuluhan Pertanian)
            // =========================================================================
            $folders = $xml->xpath('//Folder');
            foreach ($folders as $folder) {
                $folderName = trim((string)$folder->name);

                if (stripos($folderName, 'BPP') !== false) {
                    $this->info("\n--- Mengimpor Data Balai Penyuluhan Pertanian (BPP) ---");
                    $placemarks = $folder->xpath('.//Placemark');

                    foreach ($placemarks as $p) {
                        $pName = trim((string)$p->name);
                        $extData = [];
                        if (isset($p->ExtendedData)) {
                            foreach ($p->ExtendedData->Data as $d) {
                                $attrName = trim((string)$d['name']);
                                $val = trim((string)$d->value);
                                $extData[$attrName] = $val;
                            }
                        }

                        // Ekstrak nama kecamatan kantor utama dari nama BPP (misal "BPP GENTENG" -> "Genteng")
                        $primaryKec = trim(preg_replace('/\bBPP\b/i', '', $pName));
                        $distObj = $districtMap[strtolower($primaryKec)] ?? null;

                        if (!$distObj) {
                            $rawKec = $extData['WKBPP Kecamatan'] ?? '';
                            $firstLine = trim(explode("\n", $rawKec)[0] ?? '');
                            $cleanFirst = trim(preg_replace('/^[\s\-]+/', '', $firstLine));
                            $distObj = $districtMap[strtolower($cleanFirst)] ?? null;
                        }

                        $distId = $distObj ? $distObj->id : null;
                        $standardKecName = $distObj ? $distObj->name : $primaryKec;

                        // Ekstrak koordinat
                        $rawGps = $extData['GPS Point'] ?? (string)$p->address;
                        $lat = null;
                        $lng = null;
                        if (!empty($rawGps) && str_contains($rawGps, ',')) {
                            $parts = explode(',', $rawGps);
                            $lat = isset($parts[0]) ? (float)trim($parts[0]) : null;
                            $lng = isset($parts[1]) ? (float)trim($parts[1]) : null;
                        }

                        // Override dengan koordinat presisi hasil verifikasi Google Maps API
                        $verifiedBpp = collect(RefineOfficeCoordinatesCommand::$verifiedCoordinates['bpp'])->first(function($item) use ($pName) {
                            return strcasecmp($item['name'], $pName) === 0;
                        });
                        if ($verifiedBpp) {
                            $lat = $verifiedBpp['lat'];
                            $lng = $verifiedBpp['lng'];
                        }

                        // Nama pimpinan lama di KMZ
                        $pimpinanKmz = $extData['Nama Pimpinan'] ?? null;

                        // Auto-link Pegawai Koordinator BPP
                        // Cari pegawai di kecamatan ini yang bukan dokter hewan
                        $assignedUser = null;
                        if ($distId) {
                            $usersInDist = User::where('id_district', $distId)->get();

                            // Cek jika nama pimpinan KMZ cocok dengan nama pegawai
                            if ($pimpinanKmz) {
                                foreach ($usersInDist as $u) {
                                    if (stripos($u->name, $pimpinanKmz) !== false || stripos($pimpinanKmz, $u->name) !== false) {
                                        $assignedUser = $u;
                                        break;
                                    }
                                }
                            }

                            // Jika belum cocok, pilih pegawai senior di kecamatan ini (prioritas gelar S.P / M.Tr.P bukan Drh)
                            if (!$assignedUser && $usersInDist->count() > 0) {
                                foreach ($usersInDist as $u) {
                                    if (stripos($u->name, 'drh') === false && stripos($u->name, 's.kh') === false) {
                                        $assignedUser = $u;
                                        break;
                                    }
                                }
                                if (!$assignedUser) {
                                    $assignedUser = $usersInDist->first();
                                }
                            }

                            // Update kategori_jabatan pegawai koordinator
                            if ($assignedUser) {
                                $assignedUser->update(['kategori_jabatan' => 'Koordinator BPP']);
                            }

                            // Pegawai lainnya di kecamatan ini dijadikan Penyuluh Pertanian (PPL) jika belum memiliki jabatan
                            foreach ($usersInDist as $u) {
                                if ($assignedUser && $u->id === $assignedUser->id) continue;
                                if (stripos($u->name, 'drh') !== false || stripos($u->name, 's.kh') !== false) {
                                    $u->update(['kategori_jabatan' => 'Dokter Hewan / Medik Veteriner']);
                                } elseif (empty($u->kategori_jabatan) || $u->kategori_jabatan === 'Penyuluh Pertanian (PPL)') {
                                    $u->update(['kategori_jabatan' => 'Penyuluh Pertanian (PPL)']);
                                }
                            }
                        }

                        BppCenter::updateOrCreate(
                            [
                                'name' => $pName,
                            ],
                            [
                                'id_district' => $distId,
                                'district_name' => $standardKecName,
                                'classification' => $extData['Klasifikasi'] ?? 'Madya',
                                'address' => $extData['Alamat'] ?? null,
                                'latitude' => $lat,
                                'longitude' => $lng,
                                'coordinator_user_id' => $assignedUser ? $assignedUser->id : null,
                                'coordinator_name_kmz' => $pimpinanKmz,
                                'phone' => $extData['No HP'] ?? null,
                                'email' => $extData['Email'] ?? null,
                                'building_status' => $extData['Bangunan'] ?? 'milik sendiri',
                                'building_condition' => $extData['Kondisi Bangunan'] ?? 'baik',
                                'pns_count' => (int)($extData['Pns'] ?? 0),
                                'thl_tbpp_count' => (int)($extData['THL-TBPP'] ?? 0),
                                'thl_apbd_count' => (int)($extData['THL-APBD'] ?? 0),
                                'swadaya_count' => (int)($extData['Swadaya'] ?? 0),
                                'swasta_count' => (int)($extData['Swasta'] ?? 0),
                                'poktan_count' => (int)($extData['Poktan'] ?? 0),
                                'gapoktan_count' => (int)($extData['Gapoktan'] ?? 0),
                                'kep_count' => (int)($extData['KEP'] ?? 0),
                                'demplot_bpp_ha' => (float)($extData['Lahan Demplot BPP'] ?? 0),
                                'demplot_farmer_ha' => (float)($extData['Lahan Demplot Petani'] ?? 0),
                                'dominant_commodity' => $extData['Komoditas Dominan'] ?? null,
                                'land_area_ha' => (float)($extData['Luas Lahan(ha)'] ?? 0),
                                'livestock_population' => (float)($extData['Populasi (ekor)'] ?? 0),
                                'photo_url' => $extData['gx_media_links'] ?? null,
                            ]
                        );

                        $coordName = $assignedUser ? "{$assignedUser->name} (User ID {$assignedUser->id})" : "Belum di-link";
                        $this->line("  ✓ {$pName} ({$standardKecName}) -> Koordinator: {$coordName}");
                        $bppSuccess++;
                    }
                }

                // =========================================================================
                // 2. PROSES FOLDER "Kantor Peternakan" (Puskeswan & RPH)
                // =========================================================================
                if (stripos($folderName, 'Peternakan') !== false) {
                    $this->info("\n--- Mengimpor Data Puskeswan & Rumah Potong Hewan (RPH) ---");
                    $placemarks = $folder->xpath('.//Placemark');

                    foreach ($placemarks as $p) {
                        $pName = trim((string)$p->name);
                        $type = stripos($pName, 'RPH') !== false ? 'RPH' : 'PUSKESWAN';

                        $extData = [];
                        if (isset($p->ExtendedData)) {
                            foreach ($p->ExtendedData->Data as $d) {
                                $attrName = trim((string)$d['name']);
                                $val = trim((string)$d->value);
                                $extData[$attrName] = $val;
                            }
                        }

                        $rawKec = $extData['KECAMATAN'] ?? '';
                        if (empty($rawKec)) {
                            // Ambil dari nama misal "RPH WONGSOREJO" -> "Wongsorejo"
                            $rawKec = trim(str_ireplace(['RPH', 'PUSKESWAN'], '', $pName));
                        }

                        $distObj = $districtMap[strtolower($rawKec)] ?? null;
                        $distId = $distObj ? $distObj->id : null;
                        $standardKecName = $distObj ? $distObj->name : $rawKec;

                        // Koordinat
                        $rawGps = $extData['GPS POINT'] ?? (string)$p->address;
                        $lat = null;
                        $lng = null;
                        if (!empty($rawGps) && str_contains($rawGps, ',')) {
                            $parts = explode(',', $rawGps);
                            $lat = isset($parts[0]) ? (float)trim($parts[0]) : null;
                            $lng = isset($parts[1]) ? (float)trim($parts[1]) : null;
                        }

                        // Penanganan khusus Puskeswan Muncar yang koordinat bujurnya terpotong
                        if (stripos($pName, 'Muncar') !== false && (!$lng || $lng == 0)) {
                            $lat = -8.4801022;
                            $lng = 114.3146898; // Koordinat Desa Sumberberas Muncar
                        }

                        // Override dengan koordinat presisi hasil verifikasi Google Maps API
                        $verifiedFac = collect(RefineOfficeCoordinatesCommand::$verifiedCoordinates['facilities'])->first(function($item) use ($pName) {
                            return strcasecmp($item['name'], $pName) === 0;
                        });
                        if ($verifiedFac) {
                            $lat = $verifiedFac['lat'];
                            $lng = $verifiedFac['lng'];
                        }

                        $picKmz = $extData['NAMA PENANGGUNG JAWAB'] ?? null;

                        // Auto-link Dokter Hewan / Pegawai Penanggung Jawab
                        $assignedOfficer = null;

                        // Cek kecocokan nama PIC KMZ terhadap tabel users
                        if ($picKmz) {
                            $cleanPic = trim(preg_replace('/^(drh\.?|dr\.|ir\.)\s*/i', '', $picKmz));
                            $matchedUser = User::where('name', 'LIKE', "%{$cleanPic}%")->first();
                            if ($matchedUser) {
                                $assignedOfficer = $matchedUser;
                            }
                        }

                        // Jika belum cocok, cari dokter hewan di kecamatan ini
                        if (!$assignedOfficer && $distId) {
                            $vetInDist = User::where('id_district', $distId)
                                ->where(function($q) {
                                    $q->where('name', 'LIKE', '%drh%')
                                      ->orWhere('name', 'LIKE', '%s.kh%')
                                      ->orWhere('name', 'LIKE', '%s.pt%');
                                })->first();

                            if ($vetInDist) {
                                $assignedOfficer = $vetInDist;
                            }
                        }

                        if ($assignedOfficer) {
                            $assignedOfficer->update(['kategori_jabatan' => 'Dokter Hewan / Medik Veteriner']);
                        }

                        ServiceFacility::updateOrCreate(
                            [
                                'name' => $pName,
                            ],
                            [
                                'type' => $type,
                                'id_district' => $distId,
                                'district_name' => $standardKecName,
                                'classification' => $extData['KLASIFIKASI (pratama / madya / utama / adhitama)'] ?? null,
                                'address' => $extData['ALAMAT'] ?? null,
                                'latitude' => $lat,
                                'longitude' => $lng,
                                'officer_user_id' => $assignedOfficer ? $assignedOfficer->id : null,
                                'pic_name_kmz' => $picKmz,
                                'phone' => $extData['NO. HP'] ?? null,
                                'email' => $extData['EMAIL'] ?? null,
                                'building_status' => $extData['BANGUNAN (milik sendiri atau sewa / pinjam)'] ?? 'milik sendiri',
                                'building_condition' => $extData['KONDISI BANGUNAN (baik / rusak)'] ?? 'baik',
                            ]
                        );

                        $officerName = $assignedOfficer ? "{$assignedOfficer->name} (User ID {$assignedOfficer->id})" : ($picKmz ?: "Belum di-link");
                        $this->line("  ✓ [{$type}] {$pName} ({$standardKecName}) -> Penanggung Jawab: {$officerName}");
                        $facilitySuccess++;
                    }
                }
            }

            // Pastikan semua user memiliki kategori_jabatan standar
            User::whereNull('kategori_jabatan')->update(['kategori_jabatan' => 'Penyuluh Pertanian (PPL)']);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error("Terjadi kesalahan saat import data: " . $e->getMessage());
            return 1;
        }

        $this->info("\n=======================================================");
        $this->info("IMPORT SELESAI!");
        $this->info("Total BPP Terimpor       : {$bppSuccess} Unit");
        $this->info("Total Fasilitas Keswan   : {$facilitySuccess} Unit (Puskeswan & RPH)");
        $this->info("=======================================================");

        return 0;
    }
}
