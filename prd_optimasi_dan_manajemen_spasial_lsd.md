# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Sistem Pengelolaan, Pemecahan Otomatis, dan Optimasi Data Spasial LSD (Lahan Sawah Dilindungi)

**Aplikasi:** SiLiLa (Sistem Informasi Layanan Informasi Lahan)  
**Versi Dokumen:** 1.0.0  
**Tanggal:** 13 Oktober 2026  
**Status:** Siap Eksekusi  

---

## 1. Ringkasan Eksekutif & Latar Belakang (Executive Summary)

Aplikasi **SiLiLa** membutuhkan integrasi data tematik **LSD (Lahan Sawah yang Dilindungi)** dari Kementerian ATR/BPN dalam skala kabupaten (berupa file `.geojson` mentah berukuran ±200 MB dengan 33 atribut lengkap). 

### Permasalahan Saat Ini:
1. **Beban Data Ekstrem (200 MB):** File GeoJSON berukuran 200 MB tidak dapat diproses menggunakan pembacaan memori biasa (`file_get_contents` / `json_decode`) karena memicu `PHP Fatal Error: Allowed memory size exhausted` (membutuhkan RAM 1–2 GB) dan pembekuan browser (*crash/freeze*) pada laptop pengembang maupun server hosting.
2. **Kelemahan Import Saat Ini:** Pada `SpatialImportController`, batasan file masih 50 MB (`max:51200`), dan penentuan data lama masih mencari kolom `geometri_id` yang sebenarnya **tidak ada** pada file mentah GIS dari BPN (yang ada adalah `OBJECTID`/`FID`). Akibatnya, setiap kali upload ulang, poligon terduplikasi.
3. **Penyajian Data Berat:** Memuat seluruh poligon satu kabupaten sekaligus ke kanvas Leaflet membebani RAM pengguna secara berlebihan dan berisiko mengalami *HTTP 504 Gateway Timeout* di lingkungan hosting.
4. **Kehilangan Atribut:** Tabel database `data_lsd` saat ini baru menampung 4 atribut (`hutan`, `luas`, `ba`, `luascea_hm`), sehingga ~29 atribut penting lainnya (seperti status irigasi, indeks pertanaman, pola ruang, tipe hak) hilang saat diimpor.

---

## 2. Tujuan & Sasaran Sistem (Objectives & Goals)

1. **Pemrosesan Tanpa Beban Memori (*Zero-Crash Streaming*):** Mampu mengimpor dan memecah file GeoJSON 200 MB secara otomatis dengan konsumsi memori PHP tetap stabil di **< 30 MB RAM**, tanpa batas waktu (*timeout*).
2. **Kelengkapan Data 100% (*Hybrid Schema*):** Seluruh 33 atribut data mentah tersimpan tanpa ada yang terbuang menggunakan kombinasi kolom relasional terindeks dan kolom fleksibel JSON.
3. **Mekanisme Sinkronisasi Cerdas (*Smart Upsert*):** 
   * **Insert:** Jika data baru belum ada (berdasarkan `OBJECTID`/`FID`).
   * **Update:** Jika data sudah ada namun ada nilai atribut/koordinat yang berubah.
   * **Skip (Abaikan):** Jika data sudah ada dan tidak mengalami perubahan apa pun.
4. **Performa Peta Pengguna Super Cepat (< 1 Detik):** Peta publik dibuka dalam kondisi bersih; poligon hanya ditarik secara spesifik saat pengguna mencari atau mengklik lahannya (*Search-on-Demand*).
5. **Dashboard Admin yang Efisien:** Dilengkapi paginasi server-side (10–25 data per halaman), pratinjau poligon per bidang, filter berjenjang Kecamatan $\rightarrow$ Desa, serta verifikasi permohonan lahan terfokus.

---

## 3. Arsitektur Data & Skema Database

```mermaid
erDiagram
    KECAMATAN ||--o{ DESA : "memiliki"
    DESA ||--o{ GEOMETRI : "memiliki"
    GEOMETRI ||--|| DATA_LSD : "memiliki detail atribut"

    GEOMETRI {
        bigint id PK
        bigint desa_id FK
        geometry koordinat "SRID 4326 (Polygon / MultiPolygon)"
        tinyint tipe "1: LP2B, 2: LSD, 3: LBS"
        string object_id "Indexed, Unique Identifier GIS"
        timestamps created_at_updated_at
    }

    DATA_LSD {
        bigint id PK
        bigint geometri_id FK "Cascade Delete"
        string object_id "Indexed Identifier"
        string status_lsd "Contoh: LSD, Non-LSD"
        double luas "Luas dalam Ha / m2"
        string hutan "Status Kawasan Hutan"
        string irigasi "Klasifikasi Irigasi"
        string irigasi_pr "Irigasi Primer / Detail"
        string kewenangan "Kewenangan Pengelola Irigasi"
        double ip "Indeks Pertanaman"
        double prod "Produktivitas (Ton/Ha)"
        string kondisi_gab "Kondisi Irigasi Gabungan"
        string polru "Pola Ruang RTRW"
        string asal_rtr "Asal Dokumen RTRW"
        string ba "Nomor Berita Acara"
        string tipehak "Jenis Hak Tanah"
        string luascea_hm "Luas Dikecualikan Hak Milik"
        string investasi "Status Izin Investasi / PSN"
        json properties "100% Seluruh Atribut Mentah GIS"
        string data_hash "MD5/SHA1 Hash untuk deteksi perubahan cepat"
        timestamps created_at_updated_at
    }
```

> [!NOTE]
> Kolom `data_hash` (MD5/SHA1 dari JSON properties) digunakan untuk mempercepat proses *diff check*: sistem cukup membandingkan string hash 32 karakter untuk mengetahui apakah ada perubahan data atau tidak, tanpa perlu memeriksa 33 kolom satu per satu.

---

## 4. Alur Kerja Mesin Pemecah & Streaming Importer

Proses penanganan file 200 MB tidak boleh membaca seluruh isi file ke memori sekaligus. Sistem menggunakan **Custom Streaming Feature Parser** berbasis `fopen` dan `fgets` buffer stream.

```mermaid
flowchart TD
    A[Mulai File GeoJSON 200 MB] --> B[Buka File Stream: fopen r]
    B --> C[Baca Baris/Buffer Stream]
    C --> D{Temukan Blok Feature?}
    D -- Tidak --> C
    D -- Ya --> E[Ekstrak 1 Objek Feature JSON]
    E --> F[Ambil Properties & Geometry]
    F --> G[Ekstrak OBJECTID / FID & Nama Kecamatan / Desa]
    G --> H[Cocokkan / Buat Kecamatan & Desa]
    H --> I{Apakah OBJECTID Sudah Ada di DB?}
    
    I -- Sudah Ada --> J{Hitung Hash: Apakah Ada Perubahan?}
    J -- Tidak Berubah --> K[SKIP: Abaikan & Catat Log Lewati]
    J -- Ada Berubah --> L[UPDATE: Perbarui Geometri & Data LSD]
    
    I -- Belum Ada --> M[INSERT: Simpan Geometri Baru & Data LSD Baru]
    
    K --> N{Tercapai Batch 100 Data?}
    L --> N
    M --> N
    
    N -- Ya --> O[DB Commit & Bersihkan Memori / GC]
    N -- Belum --> P{Akhir Berkas EOF?}
    O --> P
    
    P -- Belum --> C
    P -- Ya --> Q[DB Commit Terakhir & Buat Laporan Rekap]
    Q --> R[Selesai]
```

### Karakteristik Teknis Mesin Importer:
1. **Konsumsi RAM Maksimal:** ≤ 25 MB RAM (bebas dari error *Out of Memory*).
2. **Batch Transaction:** Eksekusi `DB::commit()` dilakukan setiap 100 fitur poligon.
3. **Eksekusi:**
   * **Jalur CLI (Rekomendasi Dev & Data Besar):** `php artisan lsd:import-stream {filepath}`
   * **Jalur Web Admin:** Form upload dengan chunking/background job.

---

## 5. Rincian Fitur Antarmuka (UI/UX)

### 5.1. Sisi Pengguna Publik (Pencarian Lahan *Search-on-Demand*)
* **Status Awal:** Peta bersih, hanya menampilkan basemap (OpenStreetMap / Google Satellite). Kecepatan buka halaman < 1 detik.
* **Aksi Pengguna:**
  1. Mengetik nama alamat / desa di kotak pencarian, ATAU
  2. Mengklik langsung lokasi tanahnya di kanvas peta.
* **Respon Sistem:**
  * Backend mengeksekusi query spasial `ST_Contains(geometri.koordinat, ST_PointFromText('POINT(lng lat)', 4326))`.
  * Jika titik berada di dalam LSD: Browser menerima **hanya 1 poligon** (ukuran transfer ~5 KB), peta melakukan *zoom in* otomatis, dan menampilkan kartu rincian terstruktur.
* **Struktur Kartu Informasi (5 Kategori Rapi):**
  * **Tab 1 - Info Pokok:** Status LSD, Luas Lahan, Nomor Berita Acara, Keterangan.
  * **Tab 2 - Pertanian & Irigasi:** Jaringan Irigasi, Kewenangan Pengelolaan (Pusat/Prov/Kab), Indeks Pertanaman (IP), Estimasi Produktivitas.
  * **Tab 3 - Tata Ruang:** Pola Ruang RTRW, Dokumen Asal RTRW, Status Kawasan Hutan, Fungsi Pertanian.
  * **Tab 4 - Pertanahan & Investasi:** Tipe Hak Tanah, Status Izin Investasi, Luas Dikecualikan Hak Milik (CEA HM).
  * **Tab 5 - Data Teknis:** Desa, Kecamatan, Sumber Data Peta, Titik Koordinat Pusat.

### 5.2. Sisi Admin (Kelola Data & Verifikasi Permohonan)
* **Tabel Kelola Data LSD:**
  * Menggunakan *Server-side DataTables* (10 atau 25 data per halaman).
  * Filter dropdown: `Pilih Kecamatan` $\rightarrow$ `Pilih Desa`.
  * Tombol aksi: *"Lihat Peta"* (Membuka modal pop-up yang **hanya merender 1 poligon** bidang tersebut).
* **Peta Monitoring Admin:**
  * Wajib memilih Kecamatan dan Desa terlebih dahulu sebelum data poligon ditarik ke layar.
* **Verifikasi Permohonan Surat:**
  * Peta di halaman telaah permohonan hanya memuat 2 layer:
    1. Poligon tanah yang dimohonkan pemohon.
    2. Poligon LSD yang beririsan / berada dalam radius permohonan.
  * Sistem menampilkan telaah otomatis: *"Tumpang tindih 100% dengan LSD"* atau *"Lahan berada di luar kawasan LSD"*.

---

## 6. Logika Pelaporan Hasil Impor (*Import Reporting*)

Ketika proses impor file 200 MB selesai, sistem menghasilkan rekapitulasi metrik:
* **Total Fitur Dipindai:** `N` baris
* **Data Baru Ditambahkan (Insert):** `X` bidang
* **Data Diperbarui (Update):** `Y` bidang
* **Data Tidak Berubah (Skipped):** `Z` bidang
* **Gagal / Tidak Valid:** `E` bidang (dengan catatan nomor baris/alasan)
* **Waktu Eksekusi:** `... menit ... detik`
* **Puncak Penggunaan Memori:** `... MB`

---

## 7. Rencana Tahapan Eksekusi (Implementation Roadmap)

| Fase | Nama Kegiatan | Deliverables Utama |
| :---: | :--- | :--- |
| **Fase 1** | **Migrasi & Penyesuaian Skema Database** | Migrasi update `geometri` (kolom `object_id`), migrasi update `data_lsd` (kolom kunci + `properties` JSON + `data_hash`). Model Eloquent disesuaikan. |
| **Fase 2** | **Pembangunan Streaming Importer Engine** | Service class `LsdStreamingImporter` dengan memory buffer stream, parser GeoJSON feature-by-feature, dan batch committer. |
| **Fase 3** | **Implementasi Smart Upsert & Command CLI** | Logika pembanding hash/properties (Insert, Update, Skip) dan Artisan command `lsd:import-stream` dengan progress bar. |
| **Fase 4** | **API Search-on-Demand (Sisi Publik)** | Endpoint API `GET /api/geometri/check-location` dengan query `ST_Contains` dan response data terformat 5 kategori. |
| **Fase 5** | **Optimasi Antarmuka Frontend Pengguna** | Peta publik Leaflet bersih, handler klik/search lokasi, dan komponen modal rincian 5 tab. |
| **Fase 6** | **Optimasi Antarmuka Dashboard Admin** | Server-side DataTables untuk tabel LSD, modal preview 1 poligon, dan integrasi layar verifikasi permohonan. |

---

## 8. Persetujuan & Tanda Tangan Konseptual

* **Pemilik Proyek / Pengembang:** Antigravity & User  
* **Kesiapan Eksekusi:** PRD ini menjadi acuan mutlak untuk setiap baris kode yang akan dibangun pada fase eksekusi selanjutnya.
