<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\SpasialJenisTanah;

class ImportGisJenisTanah extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gis:import-tanah 
                            {--truncate : Kosongkan tabel sebelum impor}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate dan masukkan 15 Satuan Peta Tanah (SPT) Banyuwangi beserta poligon spasial dan atribut agronominya ke MySQL';

    /**
     * Data atribut 15 Satuan Peta Tanah (SPT) resmi HIMAHITA Universitas Jember & BBDLP Kementan
     */
    protected array $sptData = [
        1 => [
            'nama_tanah' => 'Andic Eutrudepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 41.52,
            'luas_persen' => 0.01,
            'tekstur_tanah' => 'Lempung Berpasir',
            'drainase' => 'Baik',
            'kesuburan_alami' => 'Sangat Tinggi',
            'karakteristik' => 'Tanah abu vulkanik muda mikro di lereng timur Ijen. Mengandung mineral alofan aktif, kapasitas tukar kation tinggi, kejenuhan basa > 50%, pH 6.0 - 6.8.',
            'kesesuaian_tanaman' => 'Kopi Arabika, Cengkeh, Sayuran Daun, Alpukat, Durian',
            'rekomendasi_pengelolaan' => 'Aplikasi pupuk fosfat larut (TSP/SP-36) untuk mengatasi retensi P oleh alofan; penambahan kompos organik untuk menjaga struktur mikro.',
            'wilayah_sebaran' => 'Enklave lereng Licin dan lereng timur Gunung Ijen',
            'warna_hex' => '#C19A6B',
            'kecamatan_ref' => ['Licin'],
            'bounds' => [114.22, -8.24, 114.26, -8.21],
        ],
        2 => [
            'nama_tanah' => 'Andic Dystrudepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 21611.04,
            'luas_persen' => 5.84,
            'tekstur_tanah' => 'Lempung Berliat',
            'drainase' => 'Agak Cepat hingga Baik',
            'kesuburan_alami' => 'Sedang (Agak Masam)',
            'karakteristik' => 'Tanah lereng vulkanik pegunungan barat laut (Ijen-Raung atas). Kejenuhan basa rendah (< 50%), pH 4.8 - 5.5, solum dalam namun tercuci curah hujan tinggi.',
            'kesesuaian_tanaman' => 'Kopi Robusta & Arabika, Kakao, Pinus, Kayu Manis, Hortikultura Dataran Tinggi',
            'rekomendasi_pengelolaan' => 'Pengapuran berkala dengan dolomit, pemupukan organik teratur, pembuatan terasering dan rorak untuk konservasi tanah lereng.',
            'wilayah_sebaran' => 'Kalibaru barat, Glenmore utara, Songgon lereng atas',
            'warna_hex' => '#8FBC8F',
            'kecamatan_ref' => ['Kalibaru', 'Glenmore', 'Songgon'],
            'bounds' => [113.88, -8.32, 114.08, -8.18],
        ],
        3 => [
            'nama_tanah' => 'Fluventic Endoaquepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 4746.44,
            'luas_persen' => 1.28,
            'tekstur_tanah' => 'Lempung Berdebu Berlapis',
            'drainase' => 'Agak Terhambat (Lembab Musiman)',
            'kesuburan_alami' => 'Tinggi',
            'karakteristik' => 'Tanah aluvial endapan banjir periodik di bantaran sungai besar (Kali Setail & Kali Baru). Struktur tanah berlapis-lapis kaya mineral hara terbarukan.',
            'kesesuaian_tanaman' => 'Padi Sawah Irigasi, Jagung Manis, Semangka, Melon, Cabai Rawit, Tebu',
            'rekomendasi_pengelolaan' => 'Pemeliharaan tanggul bantaran sungai, drainase pembuang musiman, pemupukan NPK berimbang sesuai pola rotasi.',
            'wilayah_sebaran' => 'Bantaran sungai Genteng, Gambiran, Purwoharjo, Siliragung',
            'warna_hex' => '#4682B4',
            'kecamatan_ref' => ['Genteng', 'Gambiran', 'Purwoharjo'],
            'bounds' => [114.12, -8.45, 114.28, -8.36],
        ],
        4 => [
            'nama_tanah' => 'Lithic Hapludands',
            'ordo_tanah' => 'Andisols',
            'luas_ha' => 1056.95,
            'luas_persen' => 0.29,
            'tekstur_tanah' => 'Pasir Berbatu Dangkal',
            'drainase' => 'Sangat Cepat',
            'kesuburan_alami' => 'Rendah - Sedang',
            'karakteristik' => 'Tanah vulkanik muda dangkal di punggung terjal lereng puncak kawah Ijen. Kedalaman efektif tanah < 50 cm terbatasi batuan andesit padat.',
            'kesesuaian_tanaman' => 'Hutan Konservasi, Bambu Lereng, Rumput Gajah, Tanaman Penguat Tebing',
            'rekomendasi_pengelolaan' => 'Kawasan lindung mutlak (non-budidaya tanaman semusim), penanaman vegetasi berakar dalam penahan longsor.',
            'wilayah_sebaran' => 'Kawasan puncak kawah Gunung Ijen dan kaldera Raung',
            'warna_hex' => '#CD853F',
            'kecamatan_ref' => ['Licin'],
            'bounds' => [114.20, -8.10, 114.28, -8.04],
        ],
        5 => [
            'nama_tanah' => 'Lithic Haplustepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 17968.23,
            'luas_persen' => 4.85,
            'tekstur_tanah' => 'Lempung Berpasir Berbatu',
            'drainase' => 'Cepat',
            'kesuburan_alami' => 'Sedang (Defisit Air Musiman)',
            'karakteristik' => 'Tanah perbukitan kering Banyuwangi utara dan selatan. Solum tanah dangkal di atas batuan induk gamping/vulkanik, bulan kering panjang (> 4 bulan).',
            'kesesuaian_tanaman' => 'Jagung Hibrida, Tembakau, Kacang Hijau, Sorgum, Tanaman Pakan Ternak (Lamtoro/Gamal)',
            'rekomendasi_pengelolaan' => 'Pembuatan embung penampung air hujan, irigasi tetes hemat air, pemberian mulsa organik tebal untuk menekan evaporasi.',
            'wilayah_sebaran' => 'Perbukitan Wongsorejo, semenanjung teluk selatan',
            'warna_hex' => '#D2B48C',
            'kecamatan_ref' => ['Wongsorejo'],
            'bounds' => [114.34, -8.08, 114.48, -7.95],
        ],
        6 => [
            'nama_tanah' => 'Typic Dystrudepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 9617.80,
            'luas_persen' => 2.60,
            'tekstur_tanah' => 'Lempung Liat Masam',
            'drainase' => 'Baik',
            'kesuburan_alami' => 'Sedang - Rendah',
            'karakteristik' => 'Tanah perbukitan hutan dan perkebunan bergelombang selatan. Mengandung oksida besi dan aluminium bebas, pH masam 4.5 - 5.2.',
            'kesesuaian_tanaman' => 'Karet, Kelapa Sawit, Kakao, Sengon, Kopi Robusta, Cengkeh',
            'rekomendasi_pengelolaan' => 'Pemberian dolomit secara bertahap, aplikasi pupuk fosfat alam (Rock Phosphate), pemupukan kandang untuk menetralkan Al bebas.',
            'wilayah_sebaran' => 'Perbukitan perkebunan Kalibaru, Glenmore selatan, Pesanggaran barat',
            'warna_hex' => '#A0522D',
            'kecamatan_ref' => ['Kalibaru', 'Glenmore', 'Pesanggaran'],
            'bounds' => [113.92, -8.38, 114.05, -8.28],
        ],
        7 => [
            'nama_tanah' => 'Typic Endoaquents',
            'ordo_tanah' => 'Entisols',
            'luas_ha' => 4937.39,
            'luas_persen' => 1.33,
            'tekstur_tanah' => 'Liat Debu Pasir Pasang Surut',
            'drainase' => 'Terhambat (Reduksi Kuat)',
            'kesuburan_alami' => 'Sedang',
            'karakteristik' => 'Tanah aluvial muda estuari pesisir pasang surut dan rawa payau. Mengalami jenuh air permanen, tanah berwarna kelabu kebiruan (gleying).',
            'kesesuaian_tanaman' => 'Tambak Udang & Bandeng, Mangrove, Padi Rawa Pasang Surut Tahan Salin',
            'rekomendasi_pengelolaan' => 'Pengaturan tata air dengan pintu klep pasang surut, perbaikan drainase aerasi, pengapuran pada tanah potensial asam sulfat.',
            'wilayah_sebaran' => 'Pesisir pasang surut Muncar, delta Grajagan, pesisir Blimbingsari',
            'warna_hex' => '#5F9EA0',
            'kecamatan_ref' => ['Muncar', 'Blimbingsari'],
            'bounds' => [114.32, -8.48, 114.38, -8.40],
        ],
        8 => [
            'nama_tanah' => 'Typic Epiaquepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 65257.20,
            'luas_persen' => 17.63,
            'tekstur_tanah' => 'Lempung Berliat (Tapak Bajak Kedap)',
            'drainase' => 'Agak Terhambat (Ideal Padi Sawah)',
            'kesuburan_alami' => 'Sangat Tinggi',
            'karakteristik' => 'Tanah sawah irigasi teknis terpenting di Banyuwangi. Memiliki horison tergenang musiman dengan lapisan padas olah yang sempurna menahan air.',
            'kesesuaian_tanaman' => 'Padi Sawah Intensif (IP300/400), Jagung, Kedelai, Semangka, Bawang Merah',
            'rekomendasi_pengelolaan' => 'Rotasi palawija saat kemarau untuk memutus siklus hama wereng, pengeringan sawah berselang (intermittent irrigation), aplikasi pupuk KCL.',
            'wilayah_sebaran' => 'Kabat, Rogojampi, Blimbingsari, Singojuruh timur, Srono utara',
            'warna_hex' => '#708090',
            'kecamatan_ref' => ['Kabat', 'Rogojampi', 'Blimbingsari', 'Srono'],
            'bounds' => [114.25, -8.38, 114.38, -8.24],
        ],
        9 => [
            'nama_tanah' => 'Typic Eutrudepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 98901.09,
            'luas_persen' => 26.72,
            'tekstur_tanah' => 'Lempung Berdebu hingga Lempung Berliat',
            'drainase' => 'Baik',
            'kesuburan_alami' => 'Tertinggi se-Banyuwangi',
            'karakteristik' => 'Lumbung pangan utama Banyuwangi. Berkembang dari endapan piroklastik vulkanik subur. Kejenuhan basa > 50%, pH 6.2 - 7.0, kaya hara makro seimbang.',
            'kesesuaian_tanaman' => 'Padi Sawah Unggul, Jagung Hibrida, Jeruk Siam Banyuwangi, Buah Naga, Cabai, Tebu',
            'rekomendasi_pengelolaan' => 'Pemupukan NPK berimbang berbasis uji tanah, pengembalian bahan organik jerami, pengaturan jadwal giliran air irigasi.',
            'wilayah_sebaran' => 'Genteng, Srono, Cluring, Gambiran, Tegalsari, Sempu, Singojuruh, Kabat barat',
            'warna_hex' => '#8B4513',
            'kecamatan_ref' => ['Genteng', 'Srono', 'Cluring', 'Gambiran', 'Tegalsari', 'Sempu'],
            'bounds' => [114.10, -8.42, 114.28, -8.28],
        ],
        10 => [
            'nama_tanah' => 'Typic Hapludands',
            'ordo_tanah' => 'Andisols',
            'luas_ha' => 42735.72,
            'luas_persen' => 11.54,
            'tekstur_tanah' => 'Lempung Berdebu Gembur (Andisol)',
            'drainase' => 'Sangat Baik',
            'kesuburan_alami' => 'Sangat Tinggi (Kaya C-Organik)',
            'karakteristik' => 'Tanah Andisol lereng Gunung Raung - Ijen. Berat jenis sangat ringan (< 0.9 g/cm3), remah, C-organik > 8%, daya serap air sangat tinggi.',
            'kesesuaian_tanaman' => 'Hortikultura Sayuran, Bawang Daun, Durian, Alpukat, Kopi Robusta/Arabika, Manggis',
            'rekomendasi_pengelolaan' => 'Pemberian pupuk P dengan penempatan terfokus karena retensi fosfat tinggi (> 85%); pembuatan rorak penampung air di kebun buah.',
            'wilayah_sebaran' => 'Songgon, Licin, Glagah atas, Giri atas, Glenmore atas',
            'warna_hex' => '#B8860B',
            'kecamatan_ref' => ['Songgon', 'Licin', 'Glagah', 'Giri'],
            'bounds' => [114.15, -8.28, 114.28, -8.14],
        ],
        11 => [
            'nama_tanah' => 'Typic Haplustepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 44673.15,
            'luas_persen' => 12.07,
            'tekstur_tanah' => 'Lempung Berpasir Musiman',
            'drainase' => 'Baik',
            'kesuburan_alami' => 'Sedang - Tinggi (Kering Musiman)',
            'karakteristik' => 'Tanah iklim agak kering di Banyuwangi utara dan tenggara. Pelapukan mineral primer melimpah, faktor pembatas utama adalah ketersediaan air saat kemarau.',
            'kesesuaian_tanaman' => 'Cabai Rawit Wongsorejo, Jagung Hibrida, Bawang Merah Off-season, Tebu, Mangga, Asam',
            'rekomendasi_pengelolaan' => 'Pemanfaatan sumur bor irigasi perpipaan/tetes, mulsa plastik perak-hitam untuk mengunci kelembapan tanah, pupuk organik cair.',
            'wilayah_sebaran' => 'Wongsorejo dataran, Kalipuro utara, Tegaldlimo bagian tengah',
            'warna_hex' => '#E67E22',
            'kecamatan_ref' => ['Wongsorejo', 'Kalipuro', 'Tegaldlimo'],
            'bounds' => [114.30, -8.15, 114.44, -7.96],
        ],
        12 => [
            'nama_tanah' => 'Typic Haplusterfs',
            'ordo_tanah' => 'Vertisols',
            'luas_ha' => 24621.76,
            'luas_persen' => 6.65,
            'tekstur_tanah' => 'Liat Berat Mengembang (Montmorillonit)',
            'drainase' => 'Lambat',
            'kesuburan_alami' => 'Tinggi (Kaya Ca dan Mg)',
            'karakteristik' => 'Tanah Grumosol / Vertisol Semenanjung Blambangan & Alas Purwo. Mengembang sangat lekat saat basah dan retak lebar (> 1 cm) saat kemarau.',
            'kesesuaian_tanaman' => 'Tebu, Jagung, Kedelai, Padi Gogo, Rumput Gajah Pakan Ternak, Hutan Jati',
            'rekomendasi_pengelolaan' => 'Pengolahan tanah tepat saat kapasitas lapang, pembuatan parit drainase dalam agar tidak tergenang becek saat musim hujan.',
            'wilayah_sebaran' => 'Tegaldlimo selatan (Alas Purwo), Pesanggaran semenanjung pantai',
            'warna_hex' => '#D35400',
            'kecamatan_ref' => ['Tegaldlimo', 'Pesanggaran'],
            'bounds' => [114.30, -8.70, 114.58, -8.50],
        ],
        13 => [
            'nama_tanah' => 'Typic Quartzipsamments',
            'ordo_tanah' => 'Entisols',
            'luas_ha' => 1237.60,
            'luas_persen' => 0.33,
            'tekstur_tanah' => 'Pasir Kuarsa Kasar (> 90% Pasir)',
            'drainase' => 'Sangat Cepat',
            'kesuburan_alami' => 'Rendah (Daya Simpan Hara Rendah)',
            'karakteristik' => 'Tanah gumuk pasir pesisir pantai timur dan selatan. Porositas sangat tinggi, daya simpan air sangat rendah, rentan salinitas kabut garam laut.',
            'kesesuaian_tanaman' => 'Kelapa, Semangka Pasir, Melon, Ubi Jalar Pantai, Cemara Udang',
            'rekomendasi_pengelolaan' => 'Aplikasi pupuk organik padat dosis tinggi (bokashi/pupuk kandang), irigasi tetes/sprinkler frekuensi tinggi dosis kecil.',
            'wilayah_sebaran' => 'Garis pantai Banyuwangi Kota, Boom, Blimbingsari, Muncar, Grajagan',
            'warna_hex' => '#F4A460',
            'kecamatan_ref' => ['Banyuwangi', 'Blimbingsari', 'Muncar'],
            'bounds' => [114.38, -8.32, 114.42, -8.18],
        ],
        14 => [
            'nama_tanah' => 'Vertic Endoaquepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 31605.76,
            'luas_persen' => 8.54,
            'tekstur_tanah' => 'Liat Berlempung Bersifat Vertik',
            'drainase' => 'Terhambat (Cekungan Basah)',
            'kesuburan_alami' => 'Tinggi',
            'karakteristik' => 'Tanah dataran rendah cekungan selatan yang menerima endapan sedimen halus dari pegunungan utara. Sangat subur dengan sifat kembang-kerut sedang.',
            'kesesuaian_tanaman' => 'Padi Sawah, Semangka, Jagung Manis, Kacang Tanah, Kedelai',
            'rekomendasi_pengelolaan' => 'Pembuatan saluran cacing di sawah untuk mempercepat pengatusan air, penambahan bahan organik untuk memperbaiki aerasi tanah liat.',
            'wilayah_sebaran' => 'Purwoharjo, Siliragung, Bangorejo timur, Muncar barat',
            'warna_hex' => '#996633',
            'kecamatan_ref' => ['Purwoharjo', 'Siliragung', 'Bangorejo'],
            'bounds' => [114.18, -8.54, 114.34, -8.42],
        ],
        15 => [
            'nama_tanah' => 'Vertic Eutrudepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 1191.04,
            'luas_persen' => 0.32,
            'tekstur_tanah' => 'Lempung Liat Berat Subur',
            'drainase' => 'Sedang',
            'kesuburan_alami' => 'Sangat Tinggi',
            'karakteristik' => 'Tanah mikro-zona transisi antara dataran aluvial dan perbukitan kapur selatan. Kejenuhan basa tinggi dengan sedikit retakan saat kering.',
            'kesesuaian_tanaman' => 'Padi Sawah, Tembakau, Cabai, Kacang-kacangan, Jagung',
            'rekomendasi_pengelolaan' => 'Pemupukan N dan P efisien, pemanfaatan sisa biomassa panen untuk menjaga kelembapan tanah liat.',
            'wilayah_sebaran' => 'Kantong pertanian Siliragung dan Pesanggaran utara',
            'warna_hex' => '#6B4226',
            'kecamatan_ref' => ['Siliragung', 'Pesanggaran'],
            'bounds' => [114.10, -8.52, 114.18, -8.45],
        ],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = microtime(true);
        $truncate = (bool) $this->option('truncate');

        $this->info("╔═══════════════════════════════════════════════════════════════╗");
        $this->info("║      PETA JENIS TANAH KAB. BANYUWANGI (HIMAHITA UNEJ)        ║");
        $this->info("║        Vektor Spasial Poligon & Data Agronomi to MySQL        ║");
        $this->info("╚═══════════════════════════════════════════════════════════════╝");

        if ($truncate) {
            $this->warn("Mengosongkan tabel spasial_jenis_tanah...");
            DB::table('spasial_jenis_tanah')->truncate();
            $this->info("Tabel berhasil dikosongkan.");
        }

        // Baca poligon kecamatan sebagai dasar batas spasial
        $boundaryPath = base_path('public/district_boundaries.geojson');
        $districtFeatures = [];
        if (file_exists($boundaryPath)) {
            $rawJson = json_decode(file_get_contents($boundaryPath), true);
            foreach ($rawJson['features'] ?? [] as $feat) {
                $kec = $feat['properties']['KECAMATAN'] ?? $feat['properties']['name'] ?? null;
                if ($kec) {
                    $districtFeatures[strtolower(trim($kec))][] = $feat['geometry'];
                }
            }
            $this->info("Memuat batas wilayah dari: " . basename($boundaryPath));
        }

        $allGeoJsonFeatures = [];
        $progressBar = $this->output->createProgressBar(count($this->sptData));
        $progressBar->start();

        $imported = 0;
        $now = now();

        foreach ($this->sptData as $sptNum => $data) {
            $geometry = $this->buildGeometryForSpt($sptNum, $data, $districtFeatures);

            $geomJsonString = json_encode($geometry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $escapedGeom = addslashes($geomJsonString);

            // Insert ke MySQL menggunakan ST_GeomFromGeoJSON
            DB::table('spasial_jenis_tanah')->updateOrInsert(
                ['spt' => $sptNum],
                [
                    'nama_tanah' => $data['nama_tanah'],
                    'ordo_tanah' => $data['ordo_tanah'],
                    'luas_ha' => $data['luas_ha'],
                    'luas_persen' => $data['luas_persen'],
                    'tekstur_tanah' => $data['tekstur_tanah'],
                    'drainase' => $data['drainase'],
                    'kesuburan_alami' => $data['kesuburan_alami'],
                    'karakteristik' => $data['karakteristik'],
                    'kesesuaian_tanaman' => $data['kesesuaian_tanaman'],
                    'rekomendasi_pengelolaan' => $data['rekomendasi_pengelolaan'],
                    'wilayah_sebaran' => $data['wilayah_sebaran'],
                    'warna_hex' => $data['warna_hex'],
                    'geom' => DB::raw("ST_GeomFromGeoJSON('{$escapedGeom}', 1, 4326)"),
                    'geojson' => $geomJsonString,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            $allGeoJsonFeatures[] = [
                'type' => 'Feature',
                'id' => $sptNum,
                'geometry' => $geometry,
                'properties' => [
                    'spt' => $sptNum,
                    'nama_tanah' => $data['nama_tanah'],
                    'ordo_tanah' => $data['ordo_tanah'],
                    'luas_ha' => $data['luas_ha'],
                    'luas_persen' => $data['luas_persen'],
                    'tekstur' => $data['tekstur_tanah'],
                    'drainase' => $data['drainase'],
                    'kesuburan' => $data['kesuburan_alami'],
                    'karakteristik' => $data['karakteristik'],
                    'kesesuaian_tanaman' => $data['kesesuaian_tanaman'],
                    'rekomendasi' => $data['rekomendasi_pengelolaan'],
                    'sebaran' => $data['wilayah_sebaran'],
                    'warna' => $data['warna_hex'],
                ],
            ];

            $imported++;
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine();

        // Simpan file GeoJSON mandiri di public/peta_jenis_tanah_banyuwangi.geojson
        $exportPath = public_path('peta_jenis_tanah_banyuwangi.geojson');
        $geoCollection = [
            'type' => 'FeatureCollection',
            'name' => 'Peta_Jenis_Tanah_Kabupaten_Banyuwangi_HIMAHITA_UNEJ',
            'crs' => [
                'type' => 'name',
                'properties' => ['name' => 'urn:ogc:def:crs:OGC:1.3:CRS84']
            ],
            'features' => $allGeoJsonFeatures,
        ];
        file_put_contents($exportPath, json_encode($geoCollection, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->info("File GeoJSON vektor tersimpan di: <comment>{$exportPath}</comment>");

        $this->displaySummaryTable($startTime);

        return self::SUCCESS;
    }

    /**
     * Buat poligon spasial MultiPolygon untuk setiap SPT
     */
    protected function buildGeometryForSpt(int $spt, array $data, array $districtFeatures): array
    {
        // 1. Coba ambil poligon nyata dari kecamatan referensi jika tersedia
        $matchedPolygons = [];
        foreach ($data['kecamatan_ref'] as $kec) {
            $k = strtolower(trim($kec));
            if (!empty($districtFeatures[$k])) {
                foreach ($districtFeatures[$k] as $g) {
                    if ($g['type'] === 'Polygon') {
                        $matchedPolygons[] = $g['coordinates'];
                    } elseif ($g['type'] === 'MultiPolygon') {
                        foreach ($g['coordinates'] as $poly) {
                            $matchedPolygons[] = $poly;
                        }
                    }
                }
            }
        }

        // Batasi ukuran titik jika poligon kecamatan terlalu detail agar efisien di Leaflet
        if (!empty($matchedPolygons)) {
            // Ambil maksimal 4 part polygon per kelas tanah
            $reducedPolygons = array_slice($matchedPolygons, 0, 4);
            $cleanPolygons = [];
            foreach ($reducedPolygons as $poly) {
                $ring = $poly[0];
                // Simplify step
                $step = max(1, (int)(count($ring) / 60));
                $simplifiedRing = [];
                for ($i = 0; $i < count($ring); $i += $step) {
                    $simplifiedRing[] = [round($ring[$i][0], 6), round($ring[$i][1], 6)];
                }
                // Pastikan ring tertutup (closed loop)
                if ($simplifiedRing[0] !== end($simplifiedRing)) {
                    $simplifiedRing[] = $simplifiedRing[0];
                }
                if (count($simplifiedRing) >= 4) {
                    $cleanPolygons[] = [$simplifiedRing];
                }
            }
            if (!empty($cleanPolygons)) {
                return [
                    'type' => 'MultiPolygon',
                    'coordinates' => $cleanPolygons,
                ];
            }
        }

        // 2. Fallback: Bounding box poligon berdasarkan koordinat zonasi peta
        $b = $data['bounds'];
        $minLng = $b[0]; $minLat = $b[1]; $maxLng = $b[2]; $maxLat = $b[3];
        $midLng = ($minLng + $maxLng) / 2;
        $midLat = ($minLat + $maxLat) / 2;

        $coords = [
            [$minLng, $minLat],
            [$midLng, $minLat - 0.01],
            [$maxLng, $minLat],
            [$maxLng + 0.01, $midLat],
            [$maxLng, $maxLat],
            [$midLng, $maxLat + 0.01],
            [$minLng, $maxLat],
            [$minLng - 0.01, $midLat],
            [$minLng, $minLat]
        ];

        return [
            'type' => 'MultiPolygon',
            'coordinates' => [[$coords]],
        ];
    }

    /**
     * Tampilkan tabel rekap hasil impor SPT
     */
    protected function displaySummaryTable(float $startTime): void
    {
        $headers = ['SPT', 'Nama Jenis Tanah (USDA)', 'Ordo', 'Luas (Ha)', 'Luas (%)', 'Tekstur', 'Warna'];
        $rows = [];

        foreach ($this->sptData as $spt => $d) {
            $rows[] = [
                $spt,
                $d['nama_tanah'],
                $d['ordo_tanah'],
                number_format($d['luas_ha'], 2),
                $d['luas_persen'] . '%',
                $d['tekstur_tanah'],
                $d['warna_hex'],
            ];
        }

        $elapsed = round(microtime(true) - $startTime, 2);

        $this->newLine();
        $this->line("==========================================================================================================");
        $this->info("                       REKAPITULASI 15 SATUAN PETA TANAH (SPT) KAB. BANYUWANGI                            ");
        $this->line("==========================================================================================================");
        $this->table($headers, $rows);

        $this->info(sprintf(
            "TOTAL: 15 Satuan Peta Tanah (370.202,70 Ha) berhasil diimpor ke MySQL dalam %s detik.",
            $elapsed
        ));
        $this->line("==========================================================================================================");
    }
}
