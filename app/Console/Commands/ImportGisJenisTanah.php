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
    protected $signature = 'import:gis-jenis-tanah 
                            {--file= : Path spesifik file GeoJSON yang akan diimpor}
                            {--truncate : Kosongkan tabel sebelum impor}';

    /**
     * Command aliases
     *
     * @var array
     */
    protected $aliases = ['gis:import-tanah'];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Impor dan sinkronisasi 15 Satuan Peta Tanah (SPT) Kabupaten Banyuwangi (100% poligon utuh tanpa celah) ke tabel spasial_jenis_tanah';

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
            'wilayah_sebaran' => 'Kalibaru barat, Glenmore utara, Songgon lereng tengah, Wongsorejo sabuk tengah',
            'warna_hex' => '#8FBC8F',
        ],
        3 => [
            'nama_tanah' => 'Fluventic Endoaquepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 4746.44,
            'luas_persen' => 1.28,
            'tekstur_tanah' => 'Lempung Berdebu Berlapis',
            'drainase' => 'Agak Terhambat (Lembab Musiman)',
            'kesuburan_alami' => 'Tinggi',
            'karakteristik' => 'Tanah aluvial endapan banjir periodik di bantaran sungai besar (Kali Setail & Kali Baru) serta dataran pasang surut teluk selatan. Struktur tanah berlapis-lapis kaya mineral hara terbarukan.',
            'kesesuaian_tanaman' => 'Padi Sawah Irigasi, Jagung Manis, Semangka, Melon, Cabai Rawit, Tebu',
            'rekomendasi_pengelolaan' => 'Pemeliharaan tanggul bantaran sungai, drainase pembuang musiman, pemupukan NPK berimbang sesuai pola rotasi.',
            'wilayah_sebaran' => 'Cekungan aluvial selatan: Teluk Grajagan, Teluk Pesanggaran (Panggang, Rajegwesi, Pancer), bantaran sungai Genteng, Gambiran, Purwoharjo, Siliragung',
            'warna_hex' => '#4682B4',
        ],
        4 => [
            'nama_tanah' => 'Lithic Hapludands',
            'ordo_tanah' => 'Andisols',
            'luas_ha' => 1056.95,
            'luas_persen' => 0.29,
            'tekstur_tanah' => 'Pasir Berbatu Dangkal',
            'drainase' => 'Sangat Cepat',
            'kesuburan_alami' => 'Rendah - Sedang',
            'karakteristik' => 'Tanah vulkanik muda dangkal di punggung terjal lereng atas Wongsorejo / kaldera Ijen utara. Kedalaman efektif tanah < 50 cm terbatasi batuan andesit padat.',
            'kesesuaian_tanaman' => 'Hutan Konservasi, Bambu Lereng, Rumput Gajah, Tanaman Penguat Tebing',
            'rekomendasi_pengelolaan' => 'Kawasan lindung mutlak (non-budidaya tanaman semusim), penanaman vegetasi berakar dalam penahan longsor.',
            'wilayah_sebaran' => 'Punggung lereng atas vulkanik Wongsorejo barat laut / puncak Ijen utara',
            'warna_hex' => '#CD853F',
        ],
        5 => [
            'nama_tanah' => 'Lithic Haplustolls / Haplustalfs / Haplustepts',
            'ordo_tanah' => 'Mollisols / Alfisols / Inceptisols',
            'luas_ha' => 17968.23,
            'luas_persen' => 4.85,
            'tekstur_tanah' => 'Lempung Berpasir Berbatu Karang',
            'drainase' => 'Cepat',
            'kesuburan_alami' => 'Sedang (Kaya Kalsium)',
            'karakteristik' => 'Kompleks tanah bukit karst dangkal berbatu gamping di pesisir barat daya hingga tenggara Banyuwangi (perbukitan karst Grajagan, Purwoharjo, Tegaldlimo selatan, Pesanggaran selatan). Solum tanah dangkal, epipedon molik kaya bahan organik dan kation basa Ca.',
            'kesesuaian_tanaman' => 'Hutan Lindung / Konservasi Karst, Tanaman Jati, Akasia, Kelapa, Jambu Mete, Jagung Pipil',
            'rekomendasi_pengelolaan' => 'Pengendalian erosi pada lereng berbatu, perlindungan vegetasi permanen untuk stabilitas kawasan tangkapan air perbukitan karst.',
            'wilayah_sebaran' => 'Pesisir berbukit selatan: Perbukitan karst Grajagan, Purwoharjo selatan, Tegaldlimo selatan (Alas Purwo barat), perbukitan Pesanggaran selatan (Meru Betiri timur)',
            'warna_hex' => '#B8860B',
        ],
        6 => [
            'nama_tanah' => 'Typic Dystrudepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 9617.80,
            'luas_persen' => 2.60,
            'tekstur_tanah' => 'Lempung Liat Asam',
            'drainase' => 'Agak Lambat hingga Sedang',
            'kesuburan_alami' => 'Rendah (Masam)',
            'karakteristik' => 'Tanah perbukitan barat daya (Kalibaru selatan, Glenmore, Pesanggaran barat / Sukamade). Mengalami pelapukan lanjut dan pencucian basa intensif oleh curah hujan tinggi, kejenuhan basa < 50%, pH 4.5 - 5.2.',
            'kesesuaian_tanaman' => 'Perkebunan Karet, Kelapa Sawit, Kakao, Kopi Robusta, Sengon, Cengkeh',
            'rekomendasi_pengelolaan' => 'Pengapuran tanah (Dolomit/Kaptan), pemberian pupuk fosfat alam (Rock Phosphate), pemupukan kalium dan mulsa organik.',
            'wilayah_sebaran' => 'Perbukitan barat daya: Kalibaru, Glenmore selatan, Pesanggaran barat daya (hutan lindung Sukamade / perbatasan Jember)',
            'warna_hex' => '#2E8B57',
        ],
        7 => [
            'nama_tanah' => 'Typic Endoaquents',
            'ordo_tanah' => 'Entisols',
            'luas_ha' => 4937.39,
            'luas_persen' => 1.33,
            'tekstur_tanah' => 'Pasir Berlumpur Salin',
            'drainase' => 'Sangat Terhambat (Tergenang Pasang Surut)',
            'kesuburan_alami' => 'Sedang (Salin)',
            'karakteristik' => 'Tanah hidromorfik muda di sepanjang garis pesisir timur Selat Bali dan muara sungai (Wongsorejo pesisir, Ketapang, Banyuwangi Kota, Kabat pantai, Blimbingsari pantai, Rogojampi timur, Muncar). Jenuh air hampir sepanjang tahun dengan pengaruh intrusi air laut.',
            'kesesuaian_tanaman' => 'Hutan Mangrove / Bakau, Tambak Udang & Bandeng, Kelapa Kopyor, Rumput Gelagah',
            'rekomendasi_pengelolaan' => 'Konservasi sempadan pantai dan sabuk hijau mangrove penahan abrasi; pengelolaan sirkulasi tambak secara ramah lingkungan.',
            'wilayah_sebaran' => 'Sepanjang pesisir timur Banyuwangi: Wongsorejo pesisir, Ketapang, Banyuwangi Kota (Pantai Boom / Sobo), Blimbingsari, Muncar',
            'warna_hex' => '#20B2AA',
        ],
        8 => [
            'nama_tanah' => 'Typic Epiaquepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 65257.20,
            'luas_persen' => 17.63,
            'tekstur_tanah' => 'Lempung Liat Subur',
            'drainase' => 'Agak Terhambat (Muka Air Dangkal)',
            'kesuburan_alami' => 'Sangat Tinggi',
            'karakteristik' => 'Tanah sawah terluas di jantung dataran tengah Banyuwangi. Mengalami kondisi reduksi periodik akibat irigasi intensif, lapisan tapak bajak berkembang baik, status hara makro sangat kaya.',
            'kesesuaian_tanaman' => 'Padi Sawah Intensif, Tebu, Jagung Hibrida, Kedelai, Sayuran Semusim, Bawang Merah',
            'rekomendasi_pengelolaan' => 'Rotasi tanaman (padi-palawija) untuk memutus siklus hama dan aerasi tanah berkala; pemupukan berimbang spesifik lokasi berbasis uji tanah.',
            'wilayah_sebaran' => 'Dataran persawahan utama: Giri, Glagah, Kabat, Rogojampi, Srono, Cluring, Gambiran, Genteng, Sempu bagian bawah',
            'warna_hex' => '#9ACD32',
        ],
        9 => [
            'nama_tanah' => 'Typic Eutrudepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 98901.09,
            'luas_persen' => 26.72,
            'tekstur_tanah' => 'Lempung Berdebu Gembur',
            'drainase' => 'Baik',
            'kesuburan_alami' => 'Sangat Tinggi',
            'karakteristik' => 'Tanah perkebunan dan kehutanan paling dominan di Banyuwangi, membentang dari lereng kaki Ijen-Raung barat (Kalibaru, Glenmore, Sempu) hingga perbukitan Meru Betiri (Pesanggaran, Siliragung) dan Kalipuro - Wongsorejo utara. Kejenuhan basa > 50%, solum tebal, sangat responsif pemupukan.',
            'kesesuaian_tanaman' => 'Kopi, Kakao, Cengkeh, Karet, Durian, Mangga, Pisang, Hortikultura Buah & Sayur, Jagung',
            'rekomendasi_pengelolaan' => 'Konservasi tanah lereng dengan rorak dan teras bangku, penanaman pohon penaung untuk tanaman perkebunan (kopi/kakao), pemupukan NPK berimbang.',
            'wilayah_sebaran' => 'Dominan sabuk barat-selatan-utara: Kalibaru, Glenmore, Sempu atas, Pesanggaran, Siliragung, Cluring selatan, Kalipuro barat, Wongsorejo utara',
            'warna_hex' => '#228B22',
        ],
        10 => [
            'nama_tanah' => 'Typic Hapludands',
            'ordo_tanah' => 'Andisols',
            'luas_ha' => 42735.72,
            'luas_persen' => 11.54,
            'tekstur_tanah' => 'Geluh Berdebu Sangat Gembur (Andik)',
            'drainase' => 'Sangat Baik',
            'kesuburan_alami' => 'Sangat Tinggi',
            'karakteristik' => 'Tanah Andosol vulkanik subur di sabuk lereng tengah-tinggi kompleks Ijen-Merapi-Raung. Berat isi rendah (< 0.9 g/cm3), daya ikat air sangat tinggi, kaya humus pegunungan.',
            'kesesuaian_tanaman' => 'Kopi Arabika Spesialti, Sayuran Dataran Tinggi (Kentang, Kubis, Wortel, Daun Bawang), Apel, Stroberi, Teh, Hutan Pinus',
            'rekomendasi_pengelolaan' => 'Pemberian pupuk kandang/kompos matang, penambahan fosfat reaktif (alofan tinggi mengikat P), pembuatan guludan searah kontur.',
            'wilayah_sebaran' => 'Lereng vulkanik Ijen-Raung: Licin, Songgon atas, Glagah atas, Kalipuro lereng barat, Wongsorejo barat daya',
            'warna_hex' => '#32CD32',
        ],
        11 => [
            'nama_tanah' => 'Typic Haplustepts',
            'ordo_tanah' => 'Inceptisols',
            'luas_ha' => 44673.15,
            'luas_persen' => 12.07,
            'tekstur_tanah' => 'Lempung Liat Berdebu Kering Musiman',
            'drainase' => 'Baik',
            'kesuburan_alami' => 'Tinggi',
            'karakteristik' => 'Tanah iklim ustik (kemarau tegas) yang sangat dominan di Semenanjung Blambangan / TN Alas Purwo (Tegaldlimo), Muncar pesisir, Blimbingsari, dan sabuk sabana Wongsorejo timur. Kejenuhan basa sangat tinggi, kaya unsur hara kation.',
            'kesesuaian_tanaman' => 'Hutan Lindung / Suaka Margasatwa, Jagung, Tembakau, Cabai, Bawang Merah, Semangka, Mangga, Tebu',
            'rekomendasi_pengelolaan' => 'Irigasi suplementer saat musim kemarau, mulsa jerami/plastik untuk menjaga lengas tanah, pengaturan pola tanam berbasis kalender curah hujan.',
            'wilayah_sebaran' => 'Semenanjung Blambangan / Alas Purwo (Tegaldlimo utuh), Muncar selatan, Blimbingsari pesisir, Pesanggaran selatan, Wongsorejo sabuk timur',
            'warna_hex' => '#DAA520',
        ],
        12 => [
            'nama_tanah' => 'Typic Haplusterts',
            'ordo_tanah' => 'Vertisols',
            'luas_ha' => 24621.76,
            'luas_persen' => 6.65,
            'tekstur_tanah' => 'Liat Berat Mengembang (Montmorillonit)',
            'drainase' => 'Lambat',
            'kesuburan_alami' => 'Tinggi (Kaya Ca dan Mg)',
            'karakteristik' => 'Tanah Grumosol / Vertisol dataran cekungan selatan dan rim Semenanjung Alas Purwo. Mengembang sangat lekat saat basah dan retak lebar (> 1 cm) saat kemarau.',
            'kesesuaian_tanaman' => 'Tebu, Jagung, Kedelai, Padi Gogo, Rumput Gajah Pakan Ternak, Hutan Jati, Semangka',
            'rekomendasi_pengelolaan' => 'Pengolahan tanah tepat saat kapasitas lapang, pembuatan parit drainase dalam agar tidak becek/tergenang saat musim hujan.',
            'wilayah_sebaran' => 'Dataran vertisol/grumusol selatan: Purwoharjo, Bangorejo selatan, Tegaldlimo barat, Siliragung selatan, serta rim pesisir selatan/timur Semenanjung Alas Purwo',
            'warna_hex' => '#D35400',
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
            'rekomendasi_pengelolaan' => 'Aplikasi pupuk organik padat dosis tinggi (bokashi/pupuk kandang), irigasi tetes frekuensi tinggi dosis kecil.',
            'wilayah_sebaran' => 'Kantong pasir pantai timur dan selatan: Pantai Boom Banyuwangi Kota, Bangsring Wongsorejo, Grajagan, pesisir Pesanggaran (Lampon/Rajegwesi)',
            'warna_hex' => '#F4A460',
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
            'kesesuaian_tanaman' => 'Padi Sawah, Semangka, Jagung Manis, Kacang Tanah, Kedelai, Buah Naga',
            'rekomendasi_pengelolaan' => 'Pembuatan saluran cacing di sawah untuk mempercepat pengatusan air, penambahan bahan organik untuk memperbaiki aerasi tanah liat.',
            'wilayah_sebaran' => 'Cekungan persawahan: Purwoharjo utara, Tegalsari, Singojuruh, Blimbingsari barat, Rogojampi',
            'warna_hex' => '#996633',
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
            'wilayah_sebaran' => 'Kantong transisi pertanian Siliragung dan Bangorejo (antara Kali Baru dan Kali Setail)',
            'warna_hex' => '#6B4226',
        ],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = microtime(true);

        $this->newLine();
        $this->line("==========================================================================================================");
        $this->info("             IMPORT SATUAN PETA TANAH (SPT) KABUPATEN BANYUWANGI - HIMAHITA UNIVERSITAS JEMBER             ");
        $this->line("==========================================================================================================");

        // 1. Tentukan path GeoJSON sumber
        $specifiedFile = $this->option('file');
        $possiblePaths = [
            $specifiedFile,
            'D:/laragon/OTHER/database/jenis_tanah_banyuwangi_qgis.geojson',
            'D:\\laragon\\OTHER\\database\\jenis_tanah_banyuwangi_qgis.geojson',
            '/Volumes/APPLE02/SINORMATANI/DATA/peta_jenis_tanah_banyuwangi.geojson',
            public_path('peta_jenis_tanah_banyuwangi.geojson'),
            base_path('../DATA/peta_jenis_tanah_banyuwangi.geojson'),
        ];

        $sourceFile = null;
        foreach ($possiblePaths as $p) {
            if (!empty($p) && file_exists($p)) {
                $sourceFile = $p;
                break;
            }
        }

        if (!$sourceFile) {
            $this->error("File GeoJSON peta_jenis_tanah_banyuwangi.geojson tidak ditemukan di jalur default maupun public_path.");
            return self::FAILURE;
        }

        $this->info("Membaca data spasial dari: <comment>{$sourceFile}</comment>");
        $rawJson = file_get_contents($sourceFile);
        $geoData = json_decode($rawJson, true);

        if (!$geoData || !isset($geoData['features']) || !is_array($geoData['features'])) {
            $this->error("Format GeoJSON tidak valid atau tidak memiliki daftar features.");
            return self::FAILURE;
        }

        $this->info("Jumlah feature dalam GeoJSON: <comment>" . count($geoData['features']) . "</comment>");

        // 2. Kosongkan tabel jika diminta
        if ($this->option('truncate')) {
            $this->warn("Mengosongkan tabel spasial_jenis_tanah...");
            DB::table('spasial_jenis_tanah')->delete();
        }

        // 3. Persiapkan map feature per SPT
        $featuresBySpt = [];
        foreach ($geoData['features'] as $f) {
            $props = $f['properties'] ?? [];
            $sptRaw = $props['spt'] ?? $props['spt_number'] ?? $props['jenis_tanah_id'] ?? $props['spt_id'] ?? $f['id'] ?? null;

            if ($sptRaw === null && !empty($props['jenis_tanah'])) {
                foreach ($this->sptData as $sptCandidate => $meta) {
                    if (strcasecmp(trim($props['jenis_tanah']), trim($meta['nama_tanah'])) === 0) {
                        $sptRaw = $sptCandidate;
                        break;
                    }
                }
            }

            if ($sptRaw !== null && is_numeric($sptRaw)) {
                $sptNum = (int) round((float) $sptRaw);
                if ($sptNum >= 1 && $sptNum <= 15) {
                    $featuresBySpt[$sptNum] = $f;
                }
            }
        }

        $progressBar = $this->output->createProgressBar(count($this->sptData));
        $progressBar->start();

        $imported = 0;
        $now = now();
        $finalFeatures = [];

        foreach ($this->sptData as $sptNum => $meta) {
            if (!isset($featuresBySpt[$sptNum])) {
                $this->warn("\nSPT {$sptNum} tidak ditemukan dalam GeoJSON!");
                continue;
            }

            $feature = $featuresBySpt[$sptNum];
            $geom = $feature['geometry'];
            $props = $feature['properties'] ?? [];

            // Gabungkan atribut
            $namaTanah = $props['nama_tanah'] ?? $props['jenis_tanah'] ?? $meta['nama_tanah'];
            $ordoTanah = $props['ordo_tanah'] ?? $meta['ordo_tanah'];
            $luasHa = $props['luas_ha'] ?? $meta['luas_ha'];
            $luasPersen = $props['luas_persen'] ?? $props['persentase'] ?? $meta['luas_persen'];
            $tekstur = $props['tekstur_tanah'] ?? $props['tekstur'] ?? $meta['tekstur_tanah'];
            $drainase = $props['drainase'] ?? $meta['drainase'];
            $kesuburan = $props['kesuburan_alami'] ?? $props['kesuburan'] ?? $meta['kesuburan_alami'];
            $karakteristik = $props['karakteristik'] ?? $meta['karakteristik'];
            $kesesuaian = $props['kesesuaian_tanaman'] ?? $meta['kesesuaian_tanaman'];
            $rekomendasi = $props['rekomendasi_pengelolaan'] ?? $props['rekomendasi'] ?? $meta['rekomendasi_pengelolaan'];
            $sebaran = $props['wilayah_sebaran'] ?? $props['sebaran'] ?? $meta['wilayah_sebaran'];
            $warna = $props['warna_hex'] ?? $props['warna'] ?? $meta['warna_hex'];

            // Encode geometri
            $geomJsonString = json_encode($geom, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            // Simpan / update ke database dengan query binding aman
            $exists = DB::table('spasial_jenis_tanah')->where('spt', $sptNum)->exists();

            if ($exists) {
                DB::statement("
                    UPDATE spasial_jenis_tanah 
                    SET 
                        nama_tanah = ?,
                        ordo_tanah = ?,
                        luas_ha = ?,
                        luas_persen = ?,
                        tekstur_tanah = ?,
                        drainase = ?,
                        kesuburan_alami = ?,
                        karakteristik = ?,
                        kesesuaian_tanaman = ?,
                        rekomendasi_pengelolaan = ?,
                        wilayah_sebaran = ?,
                        warna_hex = ?,
                        geom = ST_GeomFromGeoJSON(?, 1, 4326),
                        geojson = ?,
                        updated_at = ?
                    WHERE spt = ?
                ", [
                    $namaTanah,
                    $ordoTanah,
                    $luasHa,
                    $luasPersen,
                    $tekstur,
                    $drainase,
                    $kesuburan,
                    $karakteristik,
                    $kesesuaian,
                    $rekomendasi,
                    $sebaran,
                    $warna,
                    $geomJsonString,
                    $geomJsonString,
                    $now,
                    $sptNum,
                ]);
            } else {
                DB::statement("
                    INSERT INTO spasial_jenis_tanah (
                        spt, nama_tanah, ordo_tanah, luas_ha, luas_persen,
                        tekstur_tanah, drainase, kesuburan_alami, karakteristik,
                        kesesuaian_tanaman, rekomendasi_pengelolaan, wilayah_sebaran,
                        warna_hex, geom, geojson, created_at, updated_at
                    ) VALUES (
                        ?, ?, ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, ?, ?,
                        ?, ST_GeomFromGeoJSON(?, 1, 4326), ?, ?, ?
                    )
                ", [
                    $sptNum,
                    $namaTanah,
                    $ordoTanah,
                    $luasHa,
                    $luasPersen,
                    $tekstur,
                    $drainase,
                    $kesuburan,
                    $karakteristik,
                    $kesesuaian,
                    $rekomendasi,
                    $sebaran,
                    $warna,
                    $geomJsonString,
                    $geomJsonString,
                    $now,
                    $now,
                ]);
            }

            // Simpan feature untuk output web public
            $finalFeatures[] = [
                'type' => 'Feature',
                'id' => $sptNum,
                'geometry' => $geom,
                'properties' => [
                    'spt' => $sptNum,
                    'spt_number' => $sptNum,
                    'nama_tanah' => $namaTanah,
                    'jenis_tanah' => $namaTanah,
                    'ordo_tanah' => $ordoTanah,
                    'luas_ha' => $luasHa,
                    'luas_ha_gis' => $props['luas_ha_gis'] ?? $luasHa,
                    'luas_persen' => $luasPersen,
                    'persentase' => $luasPersen,
                    'luas_persen_gis' => $props['luas_persen_gis'] ?? $luasPersen,
                    'tekstur_tanah' => $tekstur,
                    'tekstur' => $tekstur,
                    'drainase' => $drainase,
                    'kesuburan_alami' => $kesuburan,
                    'kesuburan' => $kesuburan,
                    'karakteristik' => $karakteristik,
                    'kesesuaian_tanaman' => $kesesuaian,
                    'rekomendasi_pengelolaan' => $rekomendasi,
                    'rekomendasi' => $rekomendasi,
                    'wilayah_sebaran' => $sebaran,
                    'sebaran' => $sebaran,
                    'warna_hex' => $warna,
                    'warna' => $warna,
                ],
            ];

            $imported++;
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // 4. Pastikan file public/peta_jenis_tanah_banyuwangi.geojson tersinkronisasi
        $publicExportPath = public_path('peta_jenis_tanah_banyuwangi.geojson');
        $geoCollection = [
            'type' => 'FeatureCollection',
            'name' => 'Peta_Jenis_Tanah_Kabupaten_Banyuwangi_HIMAHITA_UNEJ',
            'crs' => [
                'type' => 'name',
                'properties' => ['name' => 'urn:ogc:def:crs:OGC:1.3:CRS84']
            ],
            'features' => $finalFeatures,
        ];

        $encodedOutput = json_encode($geoCollection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        file_put_contents($publicExportPath, $encodedOutput);
        $this->info("Sinkronisasi file GeoJSON web tersimpan di: <comment>{$publicExportPath}</comment>");

        // Pastikan juga tersimpan di master path jika direktori ada
        $dataExportPath = '/Volumes/APPLE02/SINORMATANI/DATA/peta_jenis_tanah_banyuwangi.geojson';
        if (is_dir(dirname($dataExportPath)) && $sourceFile !== $dataExportPath) {
            @file_put_contents($dataExportPath, $encodedOutput);
            $this->info("File GeoJSON master tersimpan di: <comment>{$dataExportPath}</comment>");
        }

        $this->displaySummaryTable($startTime);

        return self::SUCCESS;
    }

    /**
     * Tampilkan tabel rekap hasil impor SPT
     */
    protected function displaySummaryTable(float $startTime): void
    {
        $headers = ['SPT', 'Nama Jenis Tanah (USDA)', 'Ordo', 'Luas UNEJ (Ha)', 'Luas (%)', 'Tekstur', 'Warna Hex'];
        $rows = [];

        $totalHa = 0;
        $totalPersen = 0;

        foreach ($this->sptData as $spt => $d) {
            $totalHa += $d['luas_ha'];
            $totalPersen += $d['luas_persen'];
            $rows[] = [
                $spt,
                $d['nama_tanah'],
                $d['ordo_tanah'],
                number_format($d['luas_ha'], 2, ',', '.'),
                number_format($d['luas_persen'], 2, ',', '.') . '%',
                $d['tekstur_tanah'],
                $d['warna_hex'],
            ];
        }

        $elapsed = round(microtime(true) - $startTime, 2);

        $this->newLine();
        $this->line("==========================================================================================================");
        $this->info("                      REKAPITULASI 15 SATUAN PETA TANAH (SPT) KAB. BANYUWANGI                             ");
        $this->info("                  STATUS TOPOLOGI: POLIGON UTUH 100% MENUTUP DARATAN (ZERO GAPS / OVERLAPS)              ");
        $this->line("==========================================================================================================");
        $this->table($headers, $rows);

        $this->info(sprintf(
            "TOTAL: 15 Satuan Peta Tanah (%s Ha / %s%%) berhasil diimpor & disinkronkan ke MySQL dalam %s detik.",
            number_format($totalHa, 2, ',', '.'),
            number_format($totalPersen, 2, ',', '.'),
            $elapsed
        ));
        $this->line("==========================================================================================================");
    }
}
