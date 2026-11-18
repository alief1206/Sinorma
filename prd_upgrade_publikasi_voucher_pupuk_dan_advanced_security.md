# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Upgrade Sistem Publikasi, Modul E-Voucher Bantuan Multimoda (Pupuk & Unit Traktor/Alsintan), & Advanced Cyber Security Defense

* **Aplikasi:** Sistem Informasi Pertanian & Perlindungan Lahan (SILILA / SINORMA TANI)
* **Versi Dokumen:** 2.1.0
* **Tanggal Penyusunan:** 18 November 2026 (Update: Integrasi Bantuan Unit Traktor & Alsintan)
* **Status:** Siap Eksekusi & Diajukan untuk Persetujuan
* **Stack:** Laravel (PHP 8.2+ / MySQL Spatial / Leaflet GIS / Redis Cache)

---

## 1. RINGKASAN EKSEKUTIF & LATAR BELAKANG (EXECUTIVE SUMMARY)

Aplikasi dipersiapkan untuk **dipublikasikan secara luas kepada publik (Go-Public)** agar dapat diakses oleh masyarakat umum, kelompok tani (Poktan), dinas pertanian, mitra kios pupuk, serta Balai Penyuluhan Pertanian (BPP). Transformasi ini memerlukan peningkatan pada tiga pilar fundamental:

1. **Kesiapan Publikasi Skala Besar (Public Readiness & High Performance):**  
   Aplikasi harus tetap **sangat ringan, cepat (< 1 detik load time), dan stabil** ketika diakses ribuan pengguna secara bersamaan melalui perangkat smartphone spesifikasi standar dengan jaringan seluler pedesaan. Fitur dasar (pemetaan spasial lahan sawah LSD/LP2B, verifikasi batas wilayah, pemantauan serangan hama, dan chatbot) harus tetap utuh dan terlindungi dari perlambatan performa.
2. **Modul Baru — Sistem E-Voucher Bantuan Pertanian Multimoda (Pupuk Bersubsidi & Unit Alsintan/Traktor):**  
   Menghadirkan alur digitalisasi penyaluran bantuan pertanian:
   * **Kategori Pupuk Bersubsidi:** Petani penerima manfaat dapat mengecek alokasi (Urea, NPK, Organik), mengunduh/mencetak voucher fisik ber-QR Code anti-pemalsuan, dan menebus pupuk di kios resmi dengan validasi real-time pencegah klaim ganda (*Double-Spending Prevention*).
   * **Kategori Unit Alat & Mesin Pertanian (Alsintan / Traktor):** Kelompok Tani (Poktan) penerima hibah unit traktor (Traktor Roda 2, Traktor Roda 4, Pompa Air, Combine Harvester) memperoleh E-Voucher resmi ber-QR Code untuk serah terima unit di Balai Penyuluhan Pertanian (BPP) / Gudang Dinas, mencatat nomor seri mesin/rangka, serta terintegrasi langsung dengan modul pelaporan pemanfaatan dan pemeliharaan alat (`alsintan_reports`).
3. **Keamanan Siber Tingkat Tinggi (Advanced Cyber Security Defense):**  
   Menerapkan arsitektur pertahanan berlapis (*Defense-in-Depth*) untuk menangkal segala bentuk serangan siber mutakhir, termasuk kerentanan zero-day runtime PHP (PHP2Shell, CVE-2024-4577, CVE-2026-109618+), injeksi data (SQLi, XSS, RCE), pencurian/scraping data identitas massal (kepatuhan UU Perlindungan Data Pribadi / PDP), pemalsuan voucher (*Tamper-Proof HMAC*), dan serangan penolakan layanan (DDoS/Brute Force).

---

## 2. TUJUAN & SASARAN SISTEM (OBJECTIVES & KEY RESULTS)

| Sasaran | Indikator Keberhasilan (Target Metrik) |
| :--- | :--- |
| **Kecepatan & Performa Ringan** | *Time to First Byte (TTFB)* $\le$ 200 ms; Bobot halaman utama $\le$ 1.2 MB; Skoring Google Lighthouse Performance $\ge$ 90 di jaringan 3G/4G. |
| **Akurasi & Integritas Voucher** | 100% voucher terproteksi kriptografi *HMAC-SHA256*; Nol persen (0%) insiden klaim ganda (*zero double-spending*) melalui isolasi transaksi atomik database. |
| **Kemudahan Penggunaan Petani** | Proses cetak/klaim voucher selesai dalam $\le$ 3 klik tanpa registrasi akun rumit; Mendukung cetak langsung via browser mobile (Native Web Print CSS) dan unduh PDF $\le$ 80 KB. |
| **Ketahanan Keamanan Siber** | Zero Vulnerability pada OWASP Top 10 (Injection, Broken Access Control, IDOR); Enkripsi data sensitif (NIK) di database (AES-256); Penutupan seluruh vektor RCE dan upload webshell. |
| **Preservasi Fitur Eksisting** | Modul SIG spasial lahan LSD/LP2B dan chatbot tetap responsif menggunakan teknik *Search-on-Demand* dan *Lazy Loading*. |

---

## 3. ARSITEKTUR BISNIS & ALUR E-VOUCHER PUPUK

```mermaid
sequenceDiagram
    autonumber
    actor Petani as Petani (Publik)
    participant Web as Portal Publik (Mobile/Web)
    participant WAF as WAF & Rate Limiter
    participant API as Backend Laravel & DB
    actor Kios as Petugas Kios Pupuk

    Petani->>Web: Input NIK / No. Registrasi Poktan
    Web->>WAF: Validasi Request (Turnstile / Rate Limit)
    WAF->>API: Cek Hak Alokasi Pupuk
    API-->>Web: Tampilkan Data Alokasi & Kuota Pupuk (NIK Tersamar)
    Petani->>Web: Klik "Cetak Voucher Bantuan"
    Web->>API: Request Generate Signed Voucher
    API->>API: Generate Kode Acak CSPRNG + Signed QR Code (HMAC-SHA256)
    API-->>Petani: Render Voucher Siap Cetak (HTML Print / PDF Ringan)
    Note over Petani,Kios: Petani membawa voucher fisik/digital ke Kios Resmi
    Kios->>API: Scan QR Code via Kamera Web Kios
    API->>API: DB::transaction(lockForUpdate) Validasi Tanda Tangan & Status
    alt Voucher Valid & Belum Diklaim
        API-->>Kios: Tampilkan Rincian Bantuan (Urea, NPK, dll)
        Kios->>API: Konfirmasi Penebusan + Upload Bukti Serah Terima
        API->>API: Update Status: REDEEMED + Catat Timestamp & User Kios
        API-->>Kios: Penebusan Sukses (Voucher Hangus)
    else Voucher Sudah Diklaim / Palsu
        API-->>Kios: Ditolak (Peringatan: Voucher Tidak Valid / Telah Digunakan)
    end
```

---

## 4. PERANCANGAN SKEMA DATABASE (DATABASE SCHEMA)

```mermaid
erDiagram
    FARMER ||--o{ ASSISTANCE_VOUCHER : "memperoleh"
    PROGRAM ||--o{ ASSISTANCE_VOUCHER : "mengalokasikan"
    ASSISTANCE_VOUCHER ||--o| VOUCHER_REDEMPTION : "ditebus / diserahterimakan"
    VOUCHER_REDEMPTION ||--o| ALSINTAN_REPORT : "memicu monitoring pemanfaatan (Jika Alsintan)"

    FARMER {
        bigint id PK
        string nik "Encrypted AES-256"
        string nik_hash "SHA-256 untuk Lookup Index Cepat"
        string nama "Nama Lengkap Petani"
        bigint farmer_group_id FK
        bigint subdistrict_id FK
        decimal luas_lahan "Hektar"
        timestamps created_at_updated_at
    }

    ASSISTANCE_VOUCHER {
        uuid id PK
        string voucher_code "Unique Indexed (CSPRNG 12 Char: PUPUK-XXXX / ALSN-XXXX)"
        bigint farmer_id FK
        bigint program_id FK "Relasi ke programs (Alsintan / Pupuk / Benih)"
        enum category "PUPUK, ALSINTAN_TRAKTOR, BENIH"
        string item_name "Contoh: Urea, Traktor Roda 2 Quick G1000, Pompa Air 3 Inch"
        decimal quantity "Jumlah (kg untuk Pupuk / 1 Unit untuk Alsintan)"
        string unit_satuan "kg, zak, Unit"
        string serial_number "Nomor Rangka / Mesin Traktor (Khusus Alsintan)"
        string location_pickup "Kios Pengecer Resmi / BPP Kantor Pertanian"
        date masa_berlaku "Tanggal Kedaluwarsa Klaim"
        enum status "ACTIVE, REDEEMED, EXPIRED, CANCELLED"
        string signature_hash "HMAC-SHA256 Payload Token"
        integer cetak_count "Frekuensi Pencetakan"
        timestamp printed_at "Waktu Terakhir Dicetak"
        timestamps created_at_updated_at
    }

    VOUCHER_REDEMPTION {
        bigint id PK
        uuid voucher_id FK "Unique - One-Time Redemption"
        bigint verifier_user_id FK "Petugas Kios (Pupuk) / Petugas BPP Dinas (Alsintan)"
        timestamp redeemed_at
        string bukti_foto "Path Bukti Penyerahan Barang / Unit Traktor"
        string catatan_serah_terima "Nomor BAST & Catatan Kondisi Fisik"
        string ip_address "IP Address Penebusan"
        string user_agent
        timestamps created_at_updated_at
    }

    ALSINTAN_REPORT {
        bigint id PK "Tabel Eksisting alsintan_reports"
        bigint bantuan_id FK "Relasi ke data_helps / voucher"
        string alsintan_name "Traktor Roda 2, Pompa Air, Combine Harvester"
        string kelompok_tani
        string kecamatan
        string desa
        decimal total_area "Luas Sawah Diolah (Ha)"
        string condition "Baik, Rusak Ringan, Rusak Berat"
        string maintenance_done "Riwayat Servis & Ganti Oli"
        string coordinate "Titik Spasial Operasional Traktor"
        string status_verifikasi
    }
```

---

## 5. SPESIFIKASI FITUR & ATURAN PENGEMBANGAN

### 5.1. Fitur Pencarian & Cetak Voucher Petani (Sisi Publik)
1. **Pencarian Cepat & Aman (Zero NIK Harvesting):**
   * Form pencarian publik hanya meminta input NIK (16 digit) dan verifikasi Anti-Bot (Cloudflare Turnstile / Math Captcha dinamis).
   * Nilai NIK asli dienkripsi dalam basis data (`$casts = ['nik' => 'encrypted']`). Pencarian dilakukan melalui kolom deterministik `nik_hash = hash('sha256', $nik . config('app.salt'))` sehingga cepat terindeks tanpa mengekspos data NIK asli.
   * Tampilan NIK di layar publik selalu disamarkan (*masked*): `3510**********12`.
2. **Teknologi Cetak Super Ringan (*Zero-Server-Load Print*):**
   * Menggunakan pendekatan **Native Web Print CSS (`@media print`)**: Halaman voucher dirender langsung di browser pengguna dengan CSS print yang memformat tampilan menjadi ukuran pas A5 / A6 atau slip termal.
   * Tidak membebani CPU server untuk merender PDF berat, sehingga ribuan petani yang mencetak bersamaan tidak akan membuat server down.
   * Disediakan tombol cadangan *"Simpan Gambar / PDF Ringan"* menggunakan format vektor SVG/Canvas sisi klien (client-side rendering).
3. **Anatomi Tiket Voucher Fisik:**
   * **Header:** Logo Resmi Kabupaten & Dinas Pertanian.
   * **Kode Voucher Unik:** String acak alfanumerik (misal: `PUPUK-8F42-99AB`).
   * **QR Code Terenkripsi:** Memuat URL ber-signature digital HMAC-SHA256.
   * **Rincian Hak:** Nama Petani (disamarkan), Kelompok Tani (Poktan), Komoditas, Luas Lahan, Jenis & Bobot Pupuk (kg).
   * **Instruksi Penebusan:** Daftar kios resmi yang ditunjuk dan batas waktu pengambilan.
   * **Watermark Keamanan:** Microtext dan serial unik pencegah fotokopi ilegal.

### 5.2. Fitur Scanner & Penebusan Kios (Sisi Petugas Kios)
1. **Web-Camera Scanner PWA:** Petugas kios tidak perlu mengunduh aplikasi terpisah; cukup membuka menu verifikasi di dashboard dan mengarahkan kamera HP/laptop ke QR Code voucher.
2. **Pencegahan Klaim Ganda (Atomic Locking Transaction):**
   ```php
   DB::transaction(function () use ($voucherCode, $kiosUserId, $buktiPath) {
       // Kunci baris data di level database MySQL (Pessimistic Locking)
       $voucher = FertilizerVoucher::where('voucher_code', $voucherCode)
                   ->lockForUpdate()
                   ->firstOrFail();

       if ($voucher->status !== 'ACTIVE') {
           throw new VoucherAlreadyRedeemedException('Voucher tidak valid atau sudah ditebus.');
       }

       if (now()->gt($voucher->masa_berlaku)) {
           throw new VoucherExpiredException('Masa berlaku voucher telah kedaluwarsa.');
       }

       // Update status secara instan
       $voucher->update(['status' => 'REDEEMED']);

       // Catat log penebusan
       VoucherRedemption::create([
           'voucher_id'    => $voucher->id,
           'kios_user_id'  => $kiosUserId,
           'redeemed_at'   => now(),
           'bukti_foto'    => $buktiPath,
           'ip_address'    => request()->ip()
       ]);
   });
   ```

### 5.3. Modul Peminjaman Mandiri Unit Traktor oleh Pengguna Langsung (Self-Service) & Monitoring Pemanfaatan
Sistem memungkinkan **petani atau pengguna unit traktor untuk mengajukan dan mengelola peminjaman unit traktor secara langsung dan mandiri melalui portal aplikasi**, tanpa harus menunggu pencatatan manual:

1. **Alur Peminjaman Mandiri oleh Petani (Self-Service Booking Flow):**
   * **Pengecekan Ketersediaan Unit Real-Time:** Petani membuka menu *"Peminjaman Unit Traktor"* dari smartphone, memilih desa/kelompok tani atau BPP terdekat, dan melihat kalender jadwal ketersediaan unit traktor (status: *Tersedia* atau *Sedang Dipinjam*).
   * **Form Pengajuan Peminjaman Cepat:** 
     * Petani cukup memasukkan NIK; sistem secara otomatis mencocokkan nama petani dan Poktan binaan dari basis data `farmers`.
     * Memilih unit mesin yang ingin dipinjam (misal: *Traktor Roda 2 Quick G1000* atau *Traktor Roda 4*).
     * Menentukan rentang tanggal sewa/pinjam (`start_date` s/d `end_date`).
     * Memasukkan estimasi luas areal sawah yang akan diolah (`total_area` dalam Hektar).
     * Menandai titik koordinat lahan sawah pada peta interaktif Leaflet (`coordinate`).
   * **Penerbitan E-Voucher / Tiket Booking Traktor:** Sistem secara instan menghasilkan tiket **E-Voucher Booking Traktor (`PINJAM-TRK-XXXX`)** ber-QR Code dengan tanda tangan kriptografi HMAC-SHA256 yang memuat detail peminjaman dan estimasi biaya operasional (`rental_fee`). Status awal peminjaman: `BOOKED / MENUNGGU_PENGAMBILAN`.

2. **Alur Pengambilan Unit Traktor (Check-Out / Handover):**
   * Petani mendatangi lokasi unit traktor (di Poktan atau BPP) dan menunjukkan tiket QR Code di layar HP atau cetak fisik.
   * Pengelola / Ketua Poktan / Operator Brigade memindai QR Code menggunakan pemindai kamera web.
   * Sistem memvalidasi keaslian voucher dan melakukan pengecekan kondisi fisik awal mesin traktor.
   * Status traktor berubah menjadi: `IN_USE / SEDANG_DIPINJAM`.

3. **Alur Pengembalian & Pelaporan Pemanfaatan Otomatis (Check-In & Auto-Report):**
   * Setelah kegiatan membajak sawah selesai, petani mengembalikan unit traktor ke titik pangkalan.
   * Pengelola memindai kembali QR Code tiket petani untuk mengonfirmasi pengembalian unit.
   * **Input Realisasi Lapangan:**
     * Luas riil areal sawah yang berhasil diolah (`total_area` Hektar).
     * Kondisi fisik mesin pasca pemakaian (`condition`: Baik, Rusak Ringan, Rusak Berat).
     * Riwayat pemeliharaan berkala jika ada (`maintenance_done`: ganti oli mesin SAE 40, pelumasan rantai traksi).
     * Unggah foto dokumentasi fisik hasil olah tanah dan unit traktor (`evidence_photo`).
     * Pembayaran biaya kas sewa/pemeliharaan Poktan (`rental_fee`).
   * Status traktor kembali menjadi: `AVAILABLE / TERSEDIA`.
   * **Pencatatan Otomatis ke Basis Data:** Seluruh data peminjaman mandiri ini otomatis tersimpan ke tabel eksisting `alsintan_reports`, sehingga Dinas Pertanian dapat memantau produktivitas traktor per wilayah secara geospasial real-time.

---

## 6. ARSITEKTUR PERFORMA TINGGI (LIGHTWEIGHT & SCALABLE)

Agar aplikasi tetap ringan saat dipublikasikan untuk umum:

1. **Strategi Caching Terpadu (Multi-Tier Caching):**
   * **Route & Config Caching:** `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
   * **Query Caching:** Simpan data referensi statis (Kecamatan, Desa, Poktan, Jenis Program) di Redis / Memory Cache dengan TTL 24 jam.
2. **Optimasi Aset Statis & Frontend:**
   * Penggunaan asset bundler modern (Vite) dengan kompresi gzip / brotli.
   * Gambar dan ikon dikonversi ke format WebP / SVG mini.
   * Menghilangkan library JS monolitik yang tidak diperlukan.
3. **Database Indexing & Query Tuning:**
   * Seluruh query pencarian menggunakan kolom terindeks unik (`voucher_code`, `nik_hash`, `status`).
   * Paginasi berbasis server-side (*Cursor Pagination* atau *Indexed Offset*) pada daftar penerima bantuan untuk mencegah konsumsi RAM server akibat `SELECT *`.
4. **Isolasi Spasial GIS (LSD & LP2B):**
   * Pertahankan arsitektur *Search-on-Demand* (sebagaimana dirancang pada PRD LSD): Kanvas Leaflet tidak memuat poligon satu kabupaten di awal; poligon hanya ditarik berdasarkan bounding-box layar aktif (*viewport-bounds*) atau koordinat spesifik permohonan.

---

## 7. SISTEM KEAMANAN SIBER TINGKAT ATAS (ADVANCED CYBER SECURITY DEFENSE)

Untuk menjamin aplikasi **kebal terhadap segala jenis serangan siber mutakhir**, diterapkan arsitektur keamanan berlapis:

```mermaid
flowchart TD
    subgraph Perimeter_Defense["1. PERIMETER & NETWORK DEFENSE"]
        A[Internet Traffic / Public Requests] --> B[Cloudflare WAF & DDoS Shield]
        B --> C[Bot Detection & Turnstile Challenge]
        C --> D[Strict SSL/TLS 1.3 & HSTS]
    end

    subgraph Server_Hardening["2. WEB SERVER & RUNTIME HARDENING"]
        D --> E[Nginx / Apache Reverse Proxy]
        E --> F[Security Headers: CSP, X-Frame, HSTS]
        E --> G[PHP Runtime Hardening: Disable Dangerous Functions]
        G --> H[Upload Directory Lockdown: php_flag engine off]
    end

    subgraph Application_Defense["3. APPLICATION & LOGIC DEFENSE"]
        H --> I[Laravel Middleware: Throttle & Rate Limit]
        I --> J[Encrypted NIK: AES-256 / SHA-256 Index]
        J --> K[Tamper-Proof HMAC-SHA256 Voucher Signatures]
        K --> L[Atomic LockForUpdate: Anti-Double Spending]
        L --> M[Strict File Upload: Magic Bytes & Out-of-Root Storage]
    end
```

### Rincian Mitigasi Ancaman Siber Spesifik:

| Vektor Serangan | Risiko Potensial | Solusi Rekayasa Pertahanan (Technical Countermeasures) |
| :--- | :--- | :--- |
| **PHP Runtime Zero-Day (PHP2Shell, CVE-2024-4577, CVE-2026-109618+)** | RCE via injeksi memori atau CGI argument. | • Nonaktifkan native upload progress: `session.upload_progress.enabled = Off`.<br>• Matikan fungsi bahaya di `php.ini`: `disable_functions = exec,shell_exec,system,passthru,popen,proc_open`.<br>• Gunakan PHP 8.2+ patched version.<br>• Eksekusi skrip dilarang mutlak di folder upload via `.htaccess` & Nginx `location ~ \.php$ { deny all; }`. |
| **Arbitrary File Upload (Webshell Injection)** | Penyerang mengunggah file `.php`, `.phar`, `.phtml` yang disamarkan sebagai bukti penebusan/KTP. | • **Validasi Magic Bytes (MIME Sniffing):** Menggunakan `finfo_file` (bukan sekadar membaca ekstensi file).<br>• **Pembersihan Metadata:** File gambar diproses ulang (*re-encoding*) melalui `Intervention Image` untuk membuang payload PHP di EXIF data.<br>• **Penyimpanan di Luar Document Root:** Berkas disimpan di storage privat atau cloud bucket dengan link bertanda tangan (*temporary signed URL*). |
| **Pencurian & Scraping Data NIK Massal (Pelanggaran UU PDP)** | Bot melakukan enumerasi 16 digit NIK secara otomatis untuk mencuri data warga. | • **Strict Rate Limiting:** Batasi pencarian per IP maksimal 5 request per menit.<br>• **Tantangan Bot:** Pemasangan Cloudflare Turnstile tanpa mengganggu kenyamanan pengguna.<br>• **Enkripsi Data At-Rest:** Kolom NIK dienkripsi AES-256 di database; pencarian menggunakan SHA-256 salt index.<br>• **Data Masking:** Tampilan NIK di layar publik disensor (`3510**********89`). |
| **Pemalsuan Voucher Fisik / QR Code (Forgery & Replay Attack)** | Oknum memalsukan tiket QR Code atau menduplikasi voucher untuk mengambil pupuk ganda. | • **Signed HMAC-SHA256 Token:** Payload QR Code berisi: `voucher_code + timestamp + hash_hmac(secret_key)`. QR Code palsu otomatis ditolak sistem.<br>• **Pessimistic Database Lock (`lockForUpdate`):** Mencegah serangan *Race Condition* di mana dua kios berbeda memvalidasi voucher yang sama dalam milidetik bersamaan. |
| **SQL Injection (SQLi) & Spasial Injection** | Manipulasi input form atau query spasial GIS (`ST_Contains`, `ST_GeomFromGeoJSON`). | • Larangan keras penggabungan string langsung (`DB::raw` concatenations).<br>• Penggunaan parameterized queries Eloquent dan PDO parameter escaping (`DB::getPdo()->quote()`). |
| **Cross-Site Scripting (XSS) & Clickjacking** | Injeksi skrip berbahaya atau pencurian sesi admin. | • Blade template auto-escaping `{{ $data }}`.<br>• Implementasi **Content Security Policy (CSP)** ketat.<br>• Cookie session beratribut `HttpOnly; Secure; SameSite=Strict`.<br>• Header `X-Frame-Options: DENY` untuk mencegah clickjacking. |
| **Insecure Direct Object Reference (IDOR)** | Mengubah parameter ID di URL untuk melihat atau membatalkan voucher petani lain. | • Seluruh entitas transaksi menggunakan identifier **UUID v4** yang tidak dapat ditebak (*non-sequential*).<br>• Kebijakan otorisasi ketat berbasis Laravel Policies / Gates (`authorize('view', $voucher)`). |
| **DDoS & Credential Stuffing** | Penyerang membanjiri server hingga down atau membobol akun kios/admin. | • Cloudflare DDoS mitigation di layer DNS/Edge.<br>• Implementasi Multi-Factor Authentication (2FA/OTP) untuk akun Kios dan Admin.<br>• Auto-block IP mencurigakan via Fail2ban / WAF. |

---

## 8. RENCANA TAHAPAN EKSEKUSI (IMPLEMENTATION ROADMAP)

```mermaid
gantt
    title Roadmap Upgrade Go-Public, E-Voucher & Cyber Security
    dateFormat  YYYY-MM-DD
    section Fase 1: Hardening & Skema
    Migrasi Skema DB & Enkripsi NIK       :2026-11-06, 3d
    Hardening Server & PHP Runtime        :2026-11-08, 2d
    section Fase 2: Modul E-Voucher
    Engine Generate Voucher & HMAC QR     :2026-11-10, 4d
    Antarmuka Web Print Mobile Petani     :2026-11-13, 3d
    section Fase 3: Portal Kios & Validasi
    Scanner Web-Camera & Atomic Locking   :2026-11-16, 4d
    Dashboard Rekap & Audit Serapan Pupuk :2026-11-19, 3d
    section Fase 4: Optimasi & Launching
    Benchmark Performa & Caching          :2026-11-22, 3d
    Penetration Testing & Go-Public       :2026-11-25, 3d
```

| Fase | Kegiatan Utama | Output / Deliverables |
| :---: | :--- | :--- |
| **Fase 1** | **Skema Basis Data & Keamanan Inti** | Migrasi tabel `fertilizer_vouchers` & `voucher_redemptions`, enkripsi AES-256 NIK, hardening `php.ini`, aktivasi Security Headers, dan penguncian folder uploads. |
| **Fase 2** | **Mesin E-Voucher & Antarmuka Petani** | Service class `VoucherGeneratorService` dengan kriptografi HMAC-SHA256, form pencarian anti-scraping (Turnstile), dan template cetak Native Web Print A5/A6 super ringan. |
| **Fase 3** | **Portal Kios & Mekanisme Anti-Double Spending** | Modul kamera scanner HTML5 QR, logika transaksi atomik `lockForUpdate()`, upload bukti penyerahan dengan sanitasi magic bytes, dan otorisasi peran kios (RBAC). |
| **Fase 4** | **Dashboard Manajemen & Laporan Dinas** | Rekapitulasi serapan pupuk per kecamatan/desa, export laporan resmi (Excel/PDF), dan ringkasan riwayat klaim. |
| **Fase 5** | **Optimasi Kecepatan & Pengujian Beban** | Konfigurasi Redis caching, query profiling, kompresi aset, uji coba beban simulasi 1.000 concurrent user (ab / k6). |
| **Fase 6** | **Security Audit & Go-Public Release** | Pengujian celah keamanan (Pentest OWASP Top 10), audit UU PDP, aktivasi Cloudflare WAF, dan peluncuran resmi ke domain publik. |

---

## 9. KESIMPULAN & TANDA TANGAN KONSEPTUAL

PRD ini menjadi standar acuan teknis dan operasional untuk mentransformasikan aplikasi SILILA / SINORMA TANI menjadi platform publik yang **tangguh, ringan, ramah petani, dan berkeamanan siber kelas enterprise**.

* **Pemilik Proyek / Pengembang:** Antigravity & User
* **Status:** Siap Dieksekusi Bertahap Sesuai Roadmap.

