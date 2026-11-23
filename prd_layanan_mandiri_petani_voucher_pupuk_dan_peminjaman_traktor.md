# PRODUCT REQUIREMENTS DOCUMENT (PRD)
## Portal Layanan Mandiri Petani: Penerbitan E-Voucher Pupuk Bersubsidi Instan & Peminjaman Unit Traktor/Alsintan Berbasis Validasi Luas Lahan Terintegrasi e-RDKK

* **Aplikasi:** Sistem Informasi Pertanian & Perlindungan Lahan (SINORMA TANI / SILILA)
* **Versi Dokumen:** 2.4.0 (Farmer Self-Service & Land Validation Edition)
* **Tanggal Penyusunan:** 23 November 2026
* **Status:** Siap Direview & Dieksekusi (*Awaiting User Approval*)
* **Lingkup Branch:** `akademik` (Terintegrasi penuh dengan struktur data terbaru dari `main`)
* **Stack Teknologi:** Laravel 10+ (PHP 8.2+) / MySQL Spatial / Leaflet GIS / Barcode Code128 & QR Code / Kriptografi HMAC-SHA256 / SweetAlert2

---

## 1. RINGKASAN EKSEKUTIF & LATAR BELAKANG BISNIS

Selama ini, proses penginputan data bantuan alsintan dan pemantauan pupuk di lapangan didominasi oleh operator dinas atau penyuluh pertanian (PPL/Admin). Hal ini menimbulkan kendala:
1. **Birokrasi & Waktu Tunggu:** Petani harus menunggu petugas untuk mencatat permohonan peminjaman traktor atau mengecek jatah pupuk subsidi.
2. **Potensi Manipulasi Luas Lahan:** Ada risiko peminjam mengajukan peminjaman traktor untuk luasan yang jauh lebih besar daripada luas sawah garapannya yang sah, sehingga memonopoli jam operasional unit traktor kelompok tani.
3. **Risiko Klaim Ganda (*Double-Spending*) di Kios:** Petani dan kios pupuk membutuhkan mekanisme penukaran yang praktis dengan **kode batang (barcode/QR code)** yang sah dan tidak dapat dipalsukan.

**Solusi yang Dikembangkan:**
Membangun **Portal Layanan Mandiri Petani (*Farmer Self-Service Portal*)**, di mana petani secara mandiri:
* Mengetikkan **NIK & Nama** untuk memeriksa kuota pupuk subsidi dan langsung memperoleh **E-Voucher ber-Barcode/QR Code instan** untuk ditebus di kios pengecer pupuk.
* Mengajukan **peminjaman unit traktor secara mandiri** dengan memasukkan luas lahan dan koordinat GPS, di mana sistem secara otomatis **memvalidasi luas lahan yang diajukan terhadap batas luas lahan sah di database e-RDKK** (menolak jika luas melebihi kuota terdaftar) dan memeriksa ketiadaan bentrok jadwal unit.

---

## 2. PRINSIP PENGEMBANGAN (STRICT RULE: ZERO DUPLICATE FUNCTIONS)

> [!IMPORTANT]
> **PRINSIP ZERO DUPLICATE FUNCTIONS / ZERO CODE BLOAT:**
> Seluruh alur layanan mandiri diimplementasikan dengan **memperluas dan memanfaatkan controller, rute, dan view eksisting** yang telah digabungkan dari branch `main` dan `akademik`. Dilarang membuat file controller atau method redundan baru.
> * Modul Peminjaman Traktor memanfaatkan `AlsintanReportController.php` & `public/laporan_alsintan.blade.php`.
> * Modul Pengecekan NIK & Pupuk memanfaatkan `SearchController.php`, `DataHelpController.php`, dan `landingPage.blade.php`.
> * Keamanan & Kriptografi memanfaatkan `VoucherSecurityService.php` dan model `AssistanceVoucher.php`.

---

## 3. ARSITEKTUR ALUR PENGGUNA (USER JOURNEY)

```mermaid
flowchart TD
    Start([Petani Mengakses Portal Publik SINORMA TANI]) --> ChooseMenu{Pilih Menu Layanan Mandiri}

    %% PILAR 1: E-VOUCHER PUPUK
    ChooseMenu -->|Layanan E-Voucher Pupuk| FormPupuk[Input NIK & Nama Petani]
    FormPupuk --> CheckPupuk{Cek Basis Data e-RDKK\nfarmer_allocations & farmers}
    CheckPupuk -->|NIK Tidak Terdaftar| RejectPupuk1[Tampilkan: NIK Tidak Terdaftar dalam Alokasi Pupuk]
    CheckPupuk -->|Kuota Telah Ditebus| RejectPupuk2[Tampilkan: Kuota Pupuk Telah Selesai Ditebus]
    CheckPupuk -->|Memiliki Kuota Aktif| GenVoucher[Sistem Menerbitkan E-Voucher\nKode PUPUK-XXXX-XXXX + Signature HMAC]
    GenVoucher --> ShowBarcode[Tampilkan E-Voucher Digital\nBarcode Code128 & QR Code + Tombol Simpan]
    ShowBarcode --> KioskScan[Petani Membawa Ponsel ke Kios\nPemilik Kios Scan Barcode\nAtomic LockForUpdate Transaksi Selesai]

    %% PILAR 2: PINJAM TRAKTOR
    ChooseMenu -->|Layanan Peminjaman Traktor| FormTraktor[Petani Input: NIK Pemohon]
    FormTraktor --> AutoFill[Sistem Auto-Fill dari DB:\nNama, Poktan, Desa, & Batas Luas Lahan Sah]
    AutoFill --> InputPinjam[Petani Memilih:\nUnit Traktor, Tanggal, Luas Diajukan Ha, & GPS Sawah]
    InputPinjam --> ValidateLand{Validasi Luas Lahan:\nLuas Diajukan <= Luas Terdaftar?}
    ValidateLand -->|Luas Diajukan Melebihi Kuota| RejectLand[Ditolak: Luas Diajukan Melebihi Batas Sah Terdaftar]
    ValidateLand -->|Luas Sesuai| ValidateSchedule{Validasi Jadwal Traktor:\nAda Bentrok Tanggal?}
    ValidateSchedule -->|Bentrok dengan Peminjam Lain| RejectSched[Ditolak: Unit Traktor Sedang Digunakan pada Tanggal Tersebut]
    ValidateSchedule -->|Jadwal Tersedia| GenTicket[Sistem Terbitkan Tiket Resmi\nKode TRK-XXXX-XXXX + QR Code]
    GenTicket --> ShowTicketModal[Muncul Modal Slip Tiket Resmi\nPetani Cetak / Simpan Tiket untuk Operator Traktor]
```

---

## 4. SPESIFIKASI DETAIL FITUR

### A. Pilar 1: Layanan Mandiri E-Voucher Pupuk Bersubsidi

#### 1. Input Petani
* **NIK:** 16 digit angka nomor induk kependudukan.
* **Nama Petani:** Nama lengkap sesuai KTP.

#### 2. Logika Verifikasi Sistem (*Backend Logic*)
* Mencocokkan kombinasi NIK & kecocokan nama pada tabel `farmers` dan relasi `allocations` (`FarmerAllocation`).
* Mengambil data alokasi aktif:
  * Subsektor: `TANAMAN PANGAN`, `HORTIKULTURA`, atau `PERKEBUNAN`.
  * Rincian Komoditas: Musim Tanam 1, 2, dan 3.
  * Estimasi jatah pupuk bersubsidi (Urea, NPK, Organik) berdasarkan luas lahan terdaftar.
* Memeriksa apakah untuk musim tanam/tahun berjalan sudah terdapat record di `assistance_vouchers` dengan status `ACTIVE` atau `REDEEMED`.
  * Jika sudah `REDEEMED`: tampilkan riwayat penebusan beserta nama kios dan tanggal tebus.
  * Jika sudah `ACTIVE`: tampilkan kembali voucher aktif tersebut tanpa membuat voucher duplikat.
  * Jika belum ada voucher: lakukan penerbitan voucher baru secara otomatis.

#### 3. Output Antarmuka Petani
* Menampilkan kartu E-Voucher modern bertema *Emerald Green* berisi:
  * **Header:** Dinas Pertanian dan Pangan Kabupaten Banyuwangi.
  * **Barcode 1D (Code128):** Menggunakan library JsBarcode / SVG Barcode sehingga mudah dipindai oleh *barcode scanner laser* maupun kamera HP kios.
  * **QR Code 2D:** Menggunakan API QR lokal/vektor ber-HMAC signature.
  * **Data Petani:** Nama Petani & NIK yang disensor (`3510**********03` sesuai UU No. 27/2022 tentang Perlindungan Data Pribadi).
  * **Kelompok Tani & Wilayah:** Nama Poktan, Desa, dan Kecamatan.
  * **Daftar Jatah Pupuk:** Tabel kuota pupuk (kg) yang berhak diambil.
  * **Action Button:** Tombol "Unduh Gambar Barcode" dan "Cetak E-Voucher".

#### 4. Penebusan oleh Pemilik Kios Pengecer
* Menggunakan endpoint yang sudah disiapkan: `POST /api/vouchers/redeem` (atau antarmuka web scanner `/kios/scan-voucher`).
* Menggunakan transaksi basis data *atomic* dengan klausa `lockForUpdate()` untuk mencegah *race condition* atau klaim ganda (*zero double-spending*).

---

### B. Pilar 2: Layanan Mandiri Peminjaman Traktor & Validasi Luas Lahan

#### 1. Input Petani & Fitur Auto-Fill Cerdas
* Petani mengakses formulir publik di `/laporanalsintan`.
* Pada baris pertama identitas pemohon, disediakan input **NIK Pemohon** dengan tombol **"Periksa Data Petani"** (atau *auto-fetch on blur/typing* 16 digit).
* **Auto-Fill Data:**
  * Nama Petani otomatis terisi.
  * Kecamatan & Desa otomatis terpilih (*cascading dropdown auto-select*).
  * Kelompok Tani otomatis terisi.
  * **Batas Maksimal Luas Lahan Terdaftar** otomatis dimuat dan dikunci di memori sistem (misal: `Maksimal 0.75 Ha sesuai e-RDKK`).

#### 2. Input Parameter Peminjaman
* **Jenis Alsintan:** Memilih unit traktor (Traktor Roda 2, Traktor Roda 4, Cultivator, Pompa Air).
* **Tanggal Peminjaman:** Tanggal Mulai dan Tanggal Selesai peminjaman.
* **Luas Lahan yang Hendak Diolah (Ha):** Angka desimal (misal: `0.50` Ha).
* **Titik Koordinat Lahan (GPS):** Latitude dan Longitude lahan sawah (tersedia tombol GPS langsung "Gunakan Lokasi Saat Ini").
* **Foto Bukti Lapangan:** Unggah foto kondisi traktor / lahan (opsional saat pengajuan awal, wajib saat selesai olah tanah).

#### 3. Aturan Validasi Ketat Luas Lahan & Jadwal (*Validation Rules*)
* **Aturan 1 (Validasi Luas Lahan):**
  $$\text{Luas Diajukan (request)} \le \text{Luas Terdaftar (database)} \times 1.05 \quad (\text{toleransi margin } 5\%)$$
  * Jika luas diajukan melebihi luas sah terdaftar:  
    $\rightarrow$ **Validasi Gagal (HTTP 422):**  
    `"Pengajuan peminjaman ditolak! Luas lahan yang diajukan (:area Ha) melebihi batas luas kepemilikan lahan sah Anda yang terdaftar pada sistem (:max Ha). Harap sesuaikan permohonan dengan luas lahan garapan Anda."`
* **Aturan 2 (Validasi Jadwal Unit Traktor):**
  * Memeriksa apakah traktor bersangkutan pada kelompok tani yang sama sudah memiliki status `Pending` atau `Terverifikasi` yang tanggalnya bertabrakan (*overlapping date*):
    `start_date <= request->end_date AND end_date >= request->start_date`
  * Jika bertabrakan:  
    $\rightarrow$ **Validasi Gagal (HTTP 422):**  
    `"Jadwal unit traktor tersebut pada tanggal yang dipilih sudah terisi oleh peminjam lain. Silakan pilih rentang tanggal lain."`
* **Aturan 3 (Validasi Koordinat Spasial):**
  * Koordinat harus valid dan berada dalam cakupan wilayah Kabupaten Banyuwangi (Latitude: `-8.90` s.d. `-7.80`, Longitude: `113.80` s.d. `114.50`).

#### 4. Output Tiket Peminjaman Traktor
* Jika seluruh validasi lolos:
  * Data otomatis tersimpan ke tabel `alsintan_reports` dengan status `Pending`.
  * Sistem otomatis menerbitkan record di `assistance_vouchers` ber-tipe `PEMINJAMAN_TRAKTOR` dengan kode `TRK-XXXX-XXXX`.
  * Muncul modal popup **Tiket Resmi Peminjaman Alsintan** lengkap dengan QR Code, detail nama alat, tanggal pinjam, luas lahan, dan tanda tangan digital HMAC. Petani dapat mencetaknya langsung.

---

## 5. SKEMA INTEGRASI BASIS DATA & RELASI MODEL

```
┌─────────────────────────┐               ┌───────────────────────────────┐
│         farmers         │1             *│      farmer_allocations       │
├─────────────────────────┤───────────────├───────────────────────────────┤
│ id (PK)                 │               │ id (PK)                       │
│ nik (Unique)            │               │ farmer_id (FK -> farmers)     │
│ name                    │               │ farmer_group_id               │
│ land_area               │               │ land_area (Luas Sah e-RDKK)   │
│ total_land_area         │               │ subsektor                     │
└─────────────────────────┘               └───────────────────────────────┘
             │ 1                                          │ 1
             │                                            │
             │ *                                          │ *
┌─────────────────────────┐               ┌───────────────────────────────┐
│   assistance_vouchers   │*             1│        alsintan_reports       │
├─────────────────────────┤───────────────├───────────────────────────────┤
│ id (UUID PK)            │               │ id (PK)                       │
│ voucher_code (Unique)   │               │ alsintan_name                 │
│ farmer_id (FK)          │               │ kelompok_tani                 │
│ voucher_type (PUPUK/TRK)│               │ start_date / end_date         │
│ reference_id            │               │ total_area (Luas Diajukan)    │
│ signature_hash (HMAC)   │               │ coordinate (GPS Lahan)        │
│ status (ACTIVE/REDEEMED)│               │ status_verifikasi             │
└─────────────────────────┘               └───────────────────────────────┘
```

---

## 6. RENCANA KERJA IMPLEMENTASI TEKNIS (ROADMAP)

### Langkah 1: Backend API Validasi Petani & Alokasi Pupuk
* Menambahkan endpoint `POST /layanan-mandiri/cek-petani` pada controller publik untuk mengembalikan data profil petani (nama, kelompok tani, desa, kecamatan, batas luas lahan garapan, dan daftar komoditas) berdasarkan input NIK.
* Menambahkan endpoint `POST /layanan-mandiri/generate-voucher-pupuk` untuk validasi jatah e-RDKK dan penerbitan instan E-Voucher Pupuk ber-HMAC.

### Langkah 2: Peningkatan Form Peminjaman Alsintan di `AlsintanReportController`
* Mengintegrasikan verifikasi luas lahan pada method `publicStore`:
  * Mengambil NIK pemohon.
  * Membandingkan `total_area` yang diinput terhadap `total_land_area` / `land_area` petani di database.
  * Menolak pengajuan jika luas lahan melebihi kuota terdaftar.

### Langkah 3: Penyelarasan Antarmuka Pengguna (UI) di Frontend
* Pada `landingPage.blade.php`: Menyematkan banner/tombol cepat **"Cek E-Voucher Pupuk Mandiri"** yang langsung memunculkan modal input NIK & menampilkan kartu barcode pupuk digital.
* Pada `resources/views/public/laporan_alsintan.blade.php`:
  * Menambahkan input NIK dengan auto-fetch data petani.
  * Memberikan indikator batas maksimal luas lahan di samping input luas lahan (misal: badge info *"Maks. 0.85 Ha"*).
  * Menampilkan pesan alert interaktif jika luas lahan yang diketik melampaui batas.
  * Mengintegrasikan barcode/QR Code viewer untuk slip tiket.

### Langkah 4: Pengujian & Validasi Sistem (Testing Suite)
* Uji Kasus 1: Petani memasukkan luas lahan $\le$ luas terdaftar $\rightarrow$ Berhasil terbit tiket.
* Uji Kasus 2: Petani memasukkan luas lahan $>$ luas terdaftar $\rightarrow$ Ditolak dengan pesan kesalahan spesifik.
* Uji Kasus 3: Petani berhak pupuk memasukkan NIK $\rightarrow$ Muncul barcode digital pupuk.
* Uji Kasus 4: Petani yang sudah menebus pupuk mencoba generate lagi $\rightarrow$ Menampilkan status "Sudah Pernah Ditebus".
* Uji Kasus 5: Pengecer pupuk men-scan barcode $\rightarrow$ Status berubah menjadi `REDEEMED` tanpa bisa diulang (*anti-double spending*).

---

## 7. KRITERIA PENERIMAAN (ACCEPTANCE CRITERIA)

| ID | Skenario | Kriteria Sukses |
| :-: | :--- | :--- |
| **AC-01** | Input NIK pada Form Peminjaman Traktor | Begitu petani mengetik 16 digit NIK, sistem otomatis mengisi Nama, Poktan, Desa, dan memuat batas maksimal luas lahan sah. |
| **AC-02** | Validasi Luas Lahan Traktor Melebihi Batas | Jika petani mengajukan 2.0 Ha padahal lahan terdaftar 0.5 Ha, tombol submit menolak transaksi dengan pesan error 422 yang jelas. |
| **AC-03** | Validasi Luas Lahan Traktor Sesuai | Jika luas lahan diajukan $\le$ luas terdaftar, permohonan berhasil dan langsung memunculkan slip tiket ber-QR Code `TRK-XXXX-XXXX`. |
| **AC-04** | Cek Kuota Pupuk Mandiri | Petani memasukkan NIK & Nama pada portal mandiri, sistem langsung menampilkan rincian jatah pupuk dari tabel `farmer_allocations`. |
| **AC-05** | Terbit Barcode Pupuk Instan | Petani yang berhak langsung melihat Barcode Code128 dan QR Code E-Voucher di layar ponsel tanpa campur tangan admin. |
| **AC-06** | Scan Barcode oleh Pemilik Kios | Kios pengecer dapat memindai barcode petani dan mengonfirmasi penebusan secara aman dengan *atomic database locking*. |
| **AC-07** | Kepatuhan UU PDP | Seluruh nomor NIK yang ditampilkan di layar tiket atau barcode publik disensor dengan format `3510**********03`. |
