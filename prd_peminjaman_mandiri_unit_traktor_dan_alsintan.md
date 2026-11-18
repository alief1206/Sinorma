# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Sistem Terpadu E-Voucher Bantuan Pertanian: Penebusan Pupuk Bersubsidi & Peminjaman Mandiri Unit Traktor/Alsintan Berbasis Optimalisasi Komponen Eksisting

* **Aplikasi:** Sistem Informasi Pertanian & Perlindungan Lahan (SINORMA TANI / SILILA)
* **Versi Dokumen:** 2.3.0 (Zero-Redundancy & Existing Function Reuse Edition)
* **Tanggal Pembaruan:** 18 November 2026
* **Status:** SELESAI DIEKSEKUSI & TERUJI (PRODUCTION READY)
* **Stack:** Laravel 10+ (PHP 8.2+) / MySQL Spatial / Leaflet GIS / Redis Cache / HTML5 QR Scanner

---

## 1. PRINSIP UTAMA PENGEMBANGAN (STRICT RULE)

> [!IMPORTANT]
> **STRICT RULE: TIDAK MEMBUAT FUNGSI BARU JIKA SUDAH ADA (ZERO FUNCTION DUPLICATION)**  
> Seluruh pengembangan sistem dilakukan dengan **memanfaatkan, memperluas, dan mengoptimalkan fungsi (*method*), rute (*route*), dan tampilan (*view*) yang saat ini sudah berjalan di dalam kode proyek**. Dilarang keras membuat controller baru, method baru, atau view terpisah jika fungsinya serupa dengan komponen yang sudah tersedia.

---

## 2. MATRIKS PEMANFAATAN FUNGSI EKSISTING VS TINDAKAN PENGEMBANGAN

Berdasarkan audit menyeluruh terhadap kode basis data dan controller yang ada, berikut adalah peta pemanfaatan fungsi eksisting agar tidak terjadi duplikasi kode:

| No | Modul / File Eksisting | Fungsi / Komponen Eksisting | Status | Tindakan Rekayasa & Optimalisasi (Tanpa Buat Fungsi Ganda) |
| :-: | :--- | :--- | :---: | :--- |
| 1 | `AlsintanReportController.php` | `publicCreate()` (Rute: `GET /laporanalsintan`) | **Eksisting** | Mempertahankan tampilan form publik mandiri eksisting di `resources/views/public/laporan_alsintan.blade.php`. Mengoptimalkan form agar berfungsi ganda: sebagai **Form Peminjaman Mandiri Traktor oleh Petani** sekaligus form laporan pasca olah tanah. |
| 2 | `AlsintanReportController.php` | `publicStore(Request $request)` (Rute: `POST /laporanalsintan`) | **Eksisting** | Memperkaya method ini dengan logika **validasi anti-bentrok tanggal peminjaman** dan **penerbitan token E-Voucher QR Code (HMAC-SHA256)** pada response JSON, tanpa membuat endpoint simpan baru. |
| 3 | `AlsintanReportController.php` | `handleUploadPhoto($photoFile)` | **Eksisting** | Memperketat fungsi upload eksisting dengan verifikasi MIME *Magic-Bytes* (`finfo_file`) untuk mencegah celah *Arbitrary File Upload / Webshell*. |
| 4 | `AlsintanReportController.php` | `getPublicSubdistricts(Request $request)` | **Eksisting** | Digunakan langsung untuk *cascading dropdown* wilayah desa pada form peminjaman mandiri petani. |
| 5 | `AlsintanReportController.php` | `apiIndex()` & `index()` (Rute: `GET /dashboard/laporan-alsintan`) | **Eksisting** | Digunakan langsung pada Dashboard Admin/Poktan untuk memantau status traktor yang sedang dipinjam vs yang sudah selesai dilaporkan. |
| 6 | `FertilizerMonitoringController.php` | `getFarmerLedger()` & `getStats()` (Rute: `/dashboard/fertilizer/...`) | **Eksisting** | Mengoptimalkan kueri data alokasi pupuk per petani (`farmer_allocations`) untuk menghasilkan kuota resmi sebelum diterbitkan menjadi E-Voucher Penebusan Pupuk. |
| 7 | `Api\DataHelpController.php` | `updateLocation(Request $request, $id)` | **Eksisting** | Memanfaatkan validasi koordinat spasial latitude/longitude yang sudah ada untuk menandai petak sawah yang dipinjamkan traktor atau menerima pupuk. |
| 8 | `public/uploads/.htaccess` | Konfigurasi Web Server Apache | **Eksisting** | Mempertahankan proteksi blokir skrip dan `php_flag engine off` untuk melindungi seluruh foto bukti serah terima traktor dan pupuk. |

---

## 3. RINGKASAN EKSEKUTIF & ARSITEKTUR BISNIS DUA PILAR

Sistem mengintegrasikan dua pilar bantuan pertanian ke dalam alur kerja layanan mandiri:

1. **Pilar 1 — Penebusan Pupuk Bersubsidi di Kios Resmi:**  
   Petani mengecek kuota pupuk (Urea, NPK, Organik) berdasarkan NIK dari data `farmer_allocations`, mencetak E-Voucher Pupuk ber-QR Code dengan tanda tangan digital HMAC-SHA256, dan menebusnya di kios resmi dengan mekanisme **Pessimistic Locking (`lockForUpdate`)** untuk menjamin **0% Klaim Ganda (*Zero Double-Spending*)**. Transaksi otomatis tercatat di tabel eksisting `fertilizer_redemptions`.
2. **Pilar 2 — Peminjaman Mandiri Unit Traktor oleh Petani Langsung:**  
   Petani mengakses form mandiri eksisting di `/laporanalsintan`, memilih unit traktor yang tersedia, menentukan rentang tanggal olah tanah, memasukkan luas sawah (`total_area`), dan menandai titik GPS sawahnya. Sistem memvalidasi ketersediaan jadwal, menerbitkan tiket E-Voucher Peminjaman Traktor (`PINJAM-TRK-XXXX`), dan saat traktor dikembalikan data otomatis tersimpan rapi ke tabel eksisting `alsintan_reports`.

---

## 4. PERANCANGAN BASIS DATA TERPADU

Sistem memanfaatkan tabel master eksisting (`farmers`, `farmer_groups`, `programs`, `farmer_allocations`, `fertilizer_redemptions`, `alsintan_reports`) dan hanya menambahkan satu tabel jembatan transaksi E-Voucher:

```mermaid
erDiagram
    FARMERS ||--o{ FERTILIZER_ALLOCATIONS : "memiliki alokasi pupuk"
    FARMERS ||--o{ ASSISTANCE_VOUCHERS : "memiliki voucher bantuan"
    ASSISTANCE_VOUCHERS ||--o| FERTILIZER_REDEMPTIONS : "sinkron realisasi pupuk"
    ASSISTANCE_VOUCHERS ||--o| ALSINTAN_REPORTS : "sinkron laporan traktor"

    FARMERS {
        bigint id PK "Eksisting"
        string nik "Encrypted AES-256"
        string name "Nama Lengkap Petani"
        bigint farmer_group_id FK
        double land_area "Luas Total Lahan"
    }

    FERTILIZER_ALLOCATIONS {
        bigint id PK "Tabel Eksisting"
        bigint farmer_id FK
        unsignedSmallInteger year
        string kiosk_code
        double urea_mt1
        double npk_mt1
        double organik_mt1
        double total_urea
        double total_npk
    }

    ASSISTANCE_VOUCHERS {
        uuid id PK "Jembatan Transaksi (Baru)"
        string voucher_code "Unique Indexed (PUPUK-XXXX / TRK-XXXX)"
        bigint farmer_id FK
        enum voucher_type "PUPUK_SUBSIDI, PEMINJAMAN_TRAKTOR"
        unsignedBigInteger reference_id "ID farmer_allocations ATAU alsintan_reports"
        string item_name "Nama Pupuk / Traktor Roda 2 Quick G1000"
        date start_date "Tanggal Pinjam (Khusus Traktor)"
        date end_date "Tanggal Selesai (Khusus Traktor)"
        decimal quantity "Jumlah Kg / Luas Olah Tanah Ha"
        string target_location "Kode Kios Resmi / Nama Poktan BPP"
        string coordinate "Titik Spasial Sawah (-8.xxxx, 114.xxxx)"
        enum status "ACTIVE, IN_USE, REDEEMED, COMPLETED, CANCELLED"
        string signature_hash "HMAC-SHA256 Token Anti-Pemalsuan"
        integer printed_count "Frekuensi Cetak"
        timestamps created_at_updated_at
    }

    FERTILIZER_REDEMPTIONS {
        bigint id PK "Tabel Eksisting"
        string transaction_id UK
        string nik
        string kiosk_code
        double urea
        double npk
        string proof_url
        string status
    }

    ALSINTAN_REPORTS {
        bigint id PK "Tabel Eksisting"
        unsignedBigInteger bantuan_id FK "Relasi ke voucher"
        string alsintan_name "Traktor Roda 2, Pompa Air, Combine"
        string kelompok_tani
        string kecamatan
        string desa
        date start_date
        date end_date
        decimal total_area "Luas Riil Sawah Dibajak (Ha)"
        enum condition "Baik, Rusak Ringan, Rusak Berat"
        text maintenance_done
        decimal rental_fee
        string evidence_photo
        string coordinate
        enum status_verifikasi "Terverifikasi"
    }
```

---

## 5. SPESIFIKASI TEKNIS PENGEMBANGAN PADA METHOD EKSISTING

### 5.1. Alur Peminjaman Mandiri Traktor pada `AlsintanReportController::publicStore`
Untuk mencegah pembuatan controller ganda, method `publicStore(Request $request)` di [`app/Http/Controllers/AlsintanReportController.php`](file:///c:/alief/home%20backup%20sinorma/backup-sinormatani.web.id-10-29-2026/laravel/app/Http/Controllers/AlsintanReportController.php) diperkaya dengan:

1. **Pemeriksaan Bentrok Jadwal Traktor (*Overlap Schedule Prevention*):**
   ```php
   // Cek apakah traktor yang sama sudah dipinjam di kelompok tani tersebut pada rentang tanggal yang dipilih
   $isConflict = AlsintanReport::where('alsintan_name', $request->alsintan_name)
       ->where('kelompok_tani', $request->kelompok_tani)
       ->whereIn('status_verifikasi', ['Pending', 'Terverifikasi'])
       ->where(function ($query) use ($request) {
           $query->whereBetween('start_date', [$request->start_date, $request->end_date])
                 ->orWhereBetween('end_date', [$request->start_date, $request->end_date]);
       })->exists();

   if ($isConflict) {
       return response()->json([
           'status'  => false,
           'message' => 'Maaf, unit traktor ini sudah dijadwalkan oleh petani lain pada rentang tanggal tersebut.'
       ], 422);
   }
   ```
2. **Penerbitan Kode E-Voucher Kriptografi HMAC-SHA256:**
   Saat form peminjaman dikirimkan oleh petani, method `publicStore` secara otomatis menghasilkan token voucher:
   ```php
   $voucherCode = 'TRK-' . strtoupper(Str::random(4) . '-' . Str::random(4));
   $signature = hash_hmac('sha256', "{$voucherCode}|{$report->id}|{$request->start_date}", config('app.key'));
   ```
3. **Response Balikan ke Form Eksisting:**
   Response JSON balikan menyertakan data voucher (`voucher_code`, `signature`, dan link cetak voucher), sehingga modal SweetAlert2 di `resources/views/public/laporan_alsintan.blade.php` langsung memunculkan tombol **"Cetak Tiket Peminjaman Traktor"**.

---

### 5.2. Alur Penebusan Pupuk di Kios pada `FertilizerMonitoringController`
Pada menu pengecekan kuota petani, digunakan method yang sudah ada untuk memeriksa jatah pupuk subsidi dari tabel `farmer_allocations`.  
Saat penebusan fisik di Kios Resmi:
1. Dilakukan verifikasi QR Code via scanner kamera web browser.
2. Dijalankan transaksi atomik `DB::transaction()` dengan `lockForUpdate()` untuk mengunci voucher di level database MySQL, mencegah penebusan ganda.
3. Rekaman serah terima langsung disimpan ke tabel eksisting `fertilizer_redemptions`.

---

## 6. ASPEK KEAMANAN SIBER TINGKAT TINGGI (CYBER SECURITY DEFENSE)

1. **Perlindungan Data Pribadi NIK Petani (UU PDP No. 27/2022):**
   * NIK disamarkan pada tampilan layar publik (`3510**********12`).
   * Akses form pencarian dilindungi pembatasan laju kueri (*Rate Limiter* `throttle:10,1`).
2. **Kriptografi Token QR Code (Anti-Pemalsuan Tiket):**
   * Payload QR Code diverifikasi menggunakan `hash_equals()`. Jika token HMAC diubah atau tiket difotokopi secara tidak sah, sistem otomatis menolaknya.
3. **Pengamanan Upload Foto Bukti Serah Terima:**
   * Method eksisting `handleUploadPhoto` diperkuat dengan validasi *Magic-Bytes* (`finfo_file`), membatasi file hanya pada format gambar asli (`image/jpeg`, `image/png`, `image/webp`).
   * Folder upload dilindungi berkas eksisting `public/uploads/.htaccess` (`php_flag engine off`).

---

## 7. RENCANA TAHAPAN EKSEKUSI (ROADMAP IMPLEMENTASI)

| Fase | Nama Kegiatan | Fokus Komponen (Berdasarkan Kode Eksisting) |
| :---: | :--- | :--- |
| **Fase 1** | **Migrasi Skema Basis Data Jembatan Voucher** | Membuat 1 tabel transaksi `assistance_vouchers` yang berelasi dengan tabel eksisting `farmers`, `farmer_allocations`, dan `alsintan_reports`. |
| **Fase 2** | **Optimalisasi Method `publicStore` Alsintan** | Menambahkan logika anti-bentrok tanggal dan generator token HMAC-SHA256 ke dalam method eksisting `publicStore` di `AlsintanReportController.php`. |
| **Fase 3** | **Penyempurnaan Tampilan Form Mandiri Petani** | Menambahkan tombol "Cetak E-Voucher Booking" pada modal SweetAlert2 di form eksisting `resources/views/public/laporan_alsintan.blade.php`. |
| **Fase 4** | **Transaksi Penebusan Pupuk Atomik di Kios** | Menerapkan transaksi `lockForUpdate()` pada verifikasi voucher pupuk dan sinkronisasi ke tabel `fertilizer_redemptions`. |
| **Fase 5** | **Pengujian Fungsional & Go-Public** | Verifikasi nol duplikasi fungsi, uji coba anti-klaim ganda, dan peluncuran produksi. |

---

## 8. KESIMPULAN

Dokumen PRD ini menjamin bahwa seluruh fitur peminjaman mandiri unit traktor dan penebusan pupuk bersubsidi dapat diwujudkan **secara elegan, berkinerja tinggi, berkeamanan kelas atas, dan 100% patuh pada aturan tanpa menduplikasi fungsi yang sudah ada di dalam kode proyek**.
