<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Form Laporan Pemanfaatan Alsintan - SINORMA TANI</title>
    <link rel="shortcut icon" href="/images/logo-banyuwangi.png" type="image/png">
    
    <!-- CSS Bootstrap 4 & FontAwesome & SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="{{ url('assets/styles/sinorma-coordinate-helper.css') }}?v={{ file_exists(public_path('assets/styles/sinorma-coordinate-helper.css')) ? filemtime(public_path('assets/styles/sinorma-coordinate-helper.css')) : time() }}">
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --gov-emerald-dark: #064e3b;
            --gov-emerald-primary: #047857;
            --gov-emerald-hover: #065f46;
            --gov-forest-deep: #14532d;
            --gov-forest-dark: #0f3d22;
            --bg-soft-sage: #EDF2EE;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-soft-sage);
            background-image: 
                radial-gradient(circle at 10% 12%, rgba(187, 247, 208, 0.45) 0%, transparent 45%),
                radial-gradient(circle at 90% 88%, rgba(167, 243, 208, 0.35) 0%, transparent 45%),
                linear-gradient(135deg, rgba(246, 249, 246, 0.96) 0%, rgba(237, 242, 238, 0.92) 50%, rgba(225, 238, 228, 0.96) 100%);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1e293b;
            min-height: 100vh;
            padding-bottom: 50px;
            -webkit-font-smoothing: antialiased;
        }

        /* Header Navbar: Bersih & Selaras dengan Tata Letak Global */
        .top-nav-bar {
            background: #ffffff;
            border-bottom: 1.5px solid rgba(226, 232, 240, 0.9);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .header-logo {
            height: 42px;
            width: 42px;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.06));
        }

        .header-logo-sinorma {
            height: 34px;
            width: auto;
            object-fit: contain;
        }

        .logo-divider {
            width: 1.5px;
            height: 30px;
            background-color: #cbd5e1;
        }

        .header-title {
            font-size: 1.05rem;
            letter-spacing: 0.2px;
            color: #064e3b;
            line-height: 1.25;
        }

        .header-subtitle {
            font-size: 0.76rem;
            color: #64748b;
            display: block;
            margin-top: 1px;
        }

        .header-nav-btn {
            border-radius: 20px;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 6px 14px;
            transition: all 0.2s ease;
        }

        /* Kartu Formulir Putih Bersih (Elevated Clean White Card - rounded-2xl) */
        .form-main-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 30px -5px rgba(15, 61, 34, 0.08), 0 4px 12px -2px rgba(15, 61, 34, 0.03);
            border: 1px solid rgba(226, 232, 240, 0.9);
            padding: 42px 48px;
            transition: all 0.3s ease;
        }

        @media (max-width: 768px) {
            .form-main-card {
                padding: 24px 20px;
                border-radius: 16px;
            }
        }

        /* Alert Soft Emerald */
        .alert-soft-emerald {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 12px 16px;
        }

        /* Section Titles with Number Badges & Info Tooltips */
        .section-title-wrap {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 12px;
            margin-bottom: 22px;
        }

        .section-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            background-color: #ecfdf5;
            color: var(--gov-emerald-primary);
            border: 1.5px solid #a7f3d0;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 800;
            margin-right: 10px;
            flex-shrink: 0;
        }

        .section-heading {
            font-size: 1.02rem;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: 0.1px;
        }

        .section-tooltip-icon {
            font-size: 0.92rem;
            color: #94a3b8;
            cursor: pointer;
            transition: color 0.15s ease, transform 0.15s ease;
        }

        .section-tooltip-icon:hover {
            color: var(--gov-emerald-primary);
            transform: scale(1.1);
        }

        /* Typography & Custom Inputs */
        .form-label-custom {
            font-size: 0.88rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
            display: block;
        }

        .form-control-custom {
            height: auto;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 0.90rem;
            color: #1e293b;
            background-color: #ffffff;
            transition: all 0.2s ease;
            width: 100%;
        }

        .form-control-custom:focus {
            border-color: var(--gov-emerald-primary);
            box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.16);
            background-color: #ffffff;
            outline: none;
        }

        .form-control-custom::placeholder {
            color: #94a3b8;
            font-size: 0.86rem;
        }

        select.form-control-custom {
            cursor: pointer;
        }

        .required-star {
            color: #e11d48;
            font-weight: 700;
            margin-left: 2px;
        }

        /* Section 3: Photo & GPS Sub-Card */
        .photo-gps-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 22px 24px;
        }

        @media (min-width: 768px) {
            .border-right-md {
                border-right: 1px solid #e2e8f0;
            }
        }

        /* Action Buttons: Solid Dark Accent Greens */
        .btn-emerald-solid {
            background-color: var(--gov-emerald-primary);
            border: 1px solid var(--gov-emerald-primary);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.86rem;
            border-radius: 10px;
            padding: 10px 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(4, 120, 87, 0.2);
        }

        .btn-emerald-solid:hover {
            background-color: var(--gov-emerald-hover);
            border-color: var(--gov-emerald-hover);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(4, 120, 87, 0.3);
        }

        .btn-dark-accent-solid {
            background-color: var(--gov-forest-deep);
            border: 1px solid var(--gov-forest-deep);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.86rem;
            border-radius: 10px;
            padding: 10px 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(20, 83, 45, 0.2);
        }

        .btn-dark-accent-solid:hover {
            background-color: var(--gov-forest-dark);
            border-color: var(--gov-forest-dark);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(20, 83, 45, 0.3);
        }

        /* Bottom Submit & Reset Buttons */
        .btn-neutral-light {
            background-color: #f8fafc;
            border: 1.5px solid #cbd5e1;
            color: #475569;
            font-weight: 700;
            font-size: 0.90rem;
            border-radius: 12px;
            padding: 11px 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .btn-neutral-light:hover {
            background-color: #f1f5f9;
            border-color: #94a3b8;
            color: #1e293b;
        }

        .btn-emerald-primary {
            background-color: var(--gov-emerald-primary);
            border: 1px solid var(--gov-emerald-primary);
            color: #ffffff;
            font-weight: 800;
            font-size: 0.92rem;
            border-radius: 12px;
            padding: 11px 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            box-shadow: 0 4px 14px rgba(4, 120, 87, 0.32);
            cursor: pointer;
        }

        .btn-emerald-primary:hover {
            background-color: var(--gov-emerald-hover);
            border-color: var(--gov-emerald-hover);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(4, 120, 87, 0.42);
        }

        .btn-emerald-primary:disabled {
            opacity: 0.75;
            cursor: not-allowed;
            transform: none;
        }
    </style>
</head>
<body>

    <!-- Header Navbar: Sederhana, Logo & Judul di Kiri Atas Selaras Tata Letak Global -->
    <header class="top-nav-bar py-3 mb-4">
        <div class="container d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <img src="{{ url('images/logo-banyuwangi.png') }}" alt="Logo Banyuwangi" class="header-logo mr-3" onerror="this.src='{{ url('assets/images/Banyuwangi.png') }}'; this.onerror=null;">
                <div class="logo-divider mr-3 d-none d-sm-block"></div>
                <img src="{{ url('assets/images/logo-sinorma-crop.png') }}" alt="Logo SINORMATANI" class="header-logo-sinorma mr-3 d-none d-sm-block" onerror="this.style.display='none'">
                <div>
                    <h5 class="m-0 font-weight-bold header-title">SINORMA TANI BANYUWANGI</h5>
                    <small class="header-subtitle">Laporan Pemanfaatan Bantuan Alat dan Mesin Pertanian (Alsintan)</small>
                </div>
            </div>
            <div class="d-flex align-items-center" style="gap: 8px;">
                <a href="{{ url('/') }}" class="btn btn-sm btn-outline-secondary header-nav-btn font-weight-bold" title="Kembali ke Beranda">
                    <i class="fas fa-home mr-1"></i> Beranda
                </a>
                <a href="{{ url('/login') }}" class="btn btn-sm btn-outline-success header-nav-btn font-weight-bold" title="Masuk Petugas">
                    <i class="fas fa-sign-in-alt mr-1"></i> Masuk Petugas
                </a>
            </div>
        </div>
    </header>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-9">
                
                <!-- Main Form Card (Clean White Card - rounded-2xl) -->
                <div class="form-main-card">

                    <!-- Dismissible Alert Petunjuk di Dalam Kartu -->
                    <div class="alert alert-soft-emerald alert-dismissible fade show mb-4" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle mr-2" style="color: var(--gov-emerald-primary); font-size: 1.05rem;"></i>
                            <div style="font-size: 0.84rem; line-height: 1.45; color: #1e3a1e;">
                                <strong>Petunjuk:</strong> Formulir ini digunakan untuk mencatat pelaporan berkala pemanfaatan unit alsintan bantuan dinas yang dikelola oleh Kelompok Tani / UPJA di Kabupaten Banyuwangi.
                            </div>
                        </div>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="padding: 0.6rem 0.85rem;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form id="formPublicAlsintan" enctype="multipart/form-data">
                        @csrf

                        <!-- SECTION 1: IDENTITAS WILAYAH & KELOMPOK TANI -->
                        <div class="section-title-wrap">
                            <span class="section-badge">1</span>
                            <h6 class="section-heading mb-0">Identitas Wilayah &amp; Kelompok Tani</h6>
                            <i class="fas fa-info-circle section-tooltip-icon ml-2" data-toggle="tooltip" data-placement="top" title="Pilih kecamatan, desa, dan masukkan nama kelompok tani pemanfaat sesuai lokasi unit alsintan"></i>
                        </div>

                        <!-- Baris 1: 3 Kolom Sama Lebar (Kecamatan, Desa, Kelompok Tani) -->
                        <div class="form-row">
                            <div class="form-group col-12 col-md-4 mb-3">
                                <label class="form-label-custom">Kecamatan <span class="required-star">*</span></label>
                                <select id="inputDistrict" name="district" class="form-control form-control-custom w-100" required>
                                    <option value="">Pilih Kecamatan...</option>
                                    @if(isset($districts) && count($districts) > 0)
                                        @foreach ($districts as $d)
                                            <option value="{{ $d->name }}" data-id="{{ $d->id }}">{{ $d->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-4 mb-3">
                                <label class="form-label-custom">Desa <span class="required-star">*</span></label>
                                <select id="inputSubdistrict" name="subdistrict" class="form-control form-control-custom w-100" required disabled>
                                    <option value="">Pilih Desa...</option>
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-4 mb-3">
                                <label class="form-label-custom">Kelompok Tani / UPJA <span class="required-star">*</span></label>
                                <input type="text" id="inputPoktan" name="kelompok_tani" class="form-control form-control-custom w-100" placeholder="Nama Poktan / Pengelola" required>
                            </div>
                        </div>

                        <!-- Nama / Jenis Alsintan (Lebar Penuh) -->
                        <div class="form-group mb-4">
                            <label class="form-label-custom">Nama / Jenis Alsintan <span class="required-star">*</span></label>
                            <input type="text" name="alsintan_name" class="form-control form-control-custom w-100" placeholder="Contoh: Traktor Roda 4 Kubota, Pompa Air 3 Dim, Cultivator..." required>
                        </div>

                        <!-- SECTION 2: OPERASIONAL & PEMANFAATAN -->
                        <div class="section-title-wrap mt-4 pt-2">
                            <span class="section-badge">2</span>
                            <h6 class="section-heading mb-0">Data Operasional &amp; Pemanfaatan</h6>
                            <i class="fas fa-info-circle section-tooltip-icon ml-2" data-toggle="tooltip" data-placement="top" title="Rincian rentang tanggal operasi, total luasan lahan (Ha), kondisi fisik unit, dan biaya sewa yang berlaku"></i>
                        </div>

                        <!-- Baris 1: 2 Kolom Sama Besar (Tanggal Awal & Tanggal Akhir) -->
                        <div class="form-row">
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom">Tanggal Awal Penggunaan <span class="required-star">*</span></label>
                                <input type="date" name="start_date" class="form-control form-control-custom w-100" required>
                            </div>
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom">Tanggal Akhir Penggunaan <span class="required-star">*</span></label>
                                <input type="date" name="end_date" class="form-control form-control-custom w-100" required>
                            </div>
                        </div>

                        <!-- Baris 2: 3 Kolom Sama Lebar (Total Area, Kondisi Fisik, Biaya Sewa) -->
                        <div class="form-row">
                            <div class="form-group col-12 col-md-4 mb-3">
                                <label class="form-label-custom">Total Area Dikerjakan (Ha) <span class="required-star">*</span></label>
                                <input type="number" step="0.01" name="total_area" class="form-control form-control-custom w-100" placeholder="Misal: 12.5" required>
                            </div>
                            <div class="form-group col-12 col-md-4 mb-3">
                                <label class="form-label-custom">Kondisi Fisik Alsintan <span class="required-star">*</span></label>
                                <select name="condition" class="form-control form-control-custom w-100" required>
                                    <option value="Baik">Baik (Berfungsi Normal)</option>
                                    <option value="Rusak Ringan">Rusak Ringan</option>
                                    <option value="Rusak Berat">Rusak Berat (Tidak Bisa Kerja)</option>
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-4 mb-3">
                                <label class="form-label-custom">Biaya Sewa / Peminjaman (Rp/Ha)</label>
                                <input type="number" name="rental_fee" class="form-control form-control-custom w-100" placeholder="Contoh: 150000">
                            </div>
                        </div>

                        <!-- Pengguna dan Lokasi Kerja -->
                        <div class="form-group mb-3">
                            <label class="form-label-custom">Pengguna dan Lokasi Kerja <span class="required-star">*</span></label>
                            <textarea name="user_and_location" rows="2" class="form-control form-control-custom w-100" placeholder="Sebutkan blok sawah/wilayah dan anggota petani yang dilayani unit ini..." required></textarea>
                        </div>

                        <!-- Perawatan / Servis -->
                        <div class="form-group mb-3">
                            <label class="form-label-custom">Perawatan / Servis yang Telah Dilakukan <span class="required-star">*</span></label>
                            <textarea name="maintenance_done" rows="2" class="form-control form-control-custom w-100" placeholder="Contoh: Ganti oli mesin, servis v-belt, pelumasan bearing, pembersihan filter..." required></textarea>
                        </div>

                        <!-- Keterangan Tambahan -->
                        <div class="form-group mb-4">
                            <label class="form-label-custom">Keterangan Tambahan (Opsional)</label>
                            <textarea name="description" rows="2" class="form-control form-control-custom w-100" placeholder="Catatan kendala di lapangan, kebutuhan suku cadang, dll..."></textarea>
                        </div>

                        <!-- SECTION 3: FOTO DOKUMENTASI & KOORDINAT LOKASI -->
                        <div class="section-title-wrap mt-4 pt-2">
                            <span class="section-badge">3</span>
                            <h6 class="section-heading mb-0">Foto Dokumentasi &amp; Koordinat Lokasi</h6>
                            <i class="fas fa-info-circle section-tooltip-icon ml-2" data-toggle="tooltip" data-placement="top" title="Lampirkan foto fisik alsintan (kamera, galeri, drag & drop, atau Ctrl+V WA Web). Koordinat dibaca otomatis dari EXIF GPS, watermark OpenCamera (OCR), link Shareloc WA, atau GPS perangkat."></i>
                        </div>

                        <div class="photo-gps-card mb-4">
                            <div class="row align-items-start">
                                <!-- Kolom Kiri: Pengambilan & Unggah Foto (Terpadu) -->
                                <div class="col-12 col-md-6 mb-3 mb-md-0 border-right-md pr-md-4">
                                    <label class="form-label-custom mb-2">
                                        Foto Kegiatan / Fisik Alsintan
                                    </label>

                                    <input type="file" id="inputKegiatan" name="evidence_photo" class="scw-visually-hidden" tabindex="-1" accept="image/jpeg,image/png,image/jpg,image/webp">
                                    <div id="publicPhotoWidgetContainer"></div>
                                </div>

                                <!-- Kolom Kanan: Input Koordinat Pintar & Tombol GPS -->
                                <div class="col-12 col-md-6 pl-md-4">
                                    <label for="inputKoordinat" class="form-label-custom mb-2">
                                        Titik Koordinat GPS Lokasi
                                    </label>
                                    <div class="input-group mb-1">
                                        <input type="text" id="inputKoordinat" name="coordinate" class="form-control form-control-custom" placeholder="-8.xxxx, 114.xxxx atau tempel link Shareloc WA" style="border-top-right-radius: 0; border-bottom-right-radius: 0;" autocorrect="off" autocapitalize="none" spellcheck="false">
                                        <div class="input-group-append">
                                            <button class="btn btn-emerald-solid font-weight-bold px-3" type="button" id="btnManualGps" title="Ambil Koordinat GPS Perangkat Saya" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                                                <i class="fas fa-crosshairs mr-1"></i> GPS
                                            </button>
                                        </div>
                                    </div>
                                    <div id="publicCoordWidgetContainer"></div>
                                </div>
                            </div>
                        </div>

                        <!-- VERIFIKASI KEAMANAN SEDERHANA (PERKALIAN MUDAH) -->
                        <div class="p-3 mb-3 rounded" style="background-color: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: 12px;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                                <label for="publicCaptchaAnswer" class="form-label-custom mb-0" style="color: #14532d;">
                                    <i class="fas fa-shield-alt text-success mr-1"></i> Verifikasi Keamanan (Hitung Perkalian) <span class="required-star">*</span>
                                </label>
                                <button type="button" id="btnRefreshPublicCaptcha" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.78rem; border-radius: 8px;">
                                    <i class="fas fa-sync-alt mr-1"></i> Ganti Soal
                                </button>
                            </div>
                            <div class="d-flex flex-wrap align-items-center" style="gap: 12px;">
                                <div id="publicCaptchaQuestion" class="font-weight-bold text-center px-3 py-2" style="background: #14532d; color: #ffffff; border-radius: 10px; font-size: 1.05rem; letter-spacing: 1px; min-width: 125px; user-select: none;">
                                    {{ $captcha['question'] ?? '' }}
                                </div>
                                <input type="hidden" id="publicCaptchaToken" name="captcha_token" value="{{ $captcha['token'] ?? '' }}">
                                <div style="max-width: 220px; flex: 1;">
                                    <input type="number" inputmode="numeric" id="publicCaptchaAnswer" name="captcha_answer" class="form-control form-control-custom" placeholder="Masukkan hasil..." required autocomplete="off">
                                </div>
                            </div>
                        </div>

                        <!-- TOMBOL AKSI: Reset & Kirim Laporan di Kanan Bawah Kartu -->
                        <div class="d-flex justify-content-end align-items-center mt-4 pt-3 border-top" style="gap: 12px;">
                            <button type="reset" class="btn btn-neutral-light">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                            <button type="submit" id="btnSubmitLaporan" class="btn btn-emerald-primary shadow-sm">
                                <i class="fas fa-paper-plane mr-1"></i> Kirim Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts: jQuery, Popper, Bootstrap 4 JS, Proj4, SinormaCoordHelper, dan SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js"></script>
    <script src="{{ url('assets/scripts/proj4.min.js') }}"></script>
    <script src="{{ url('assets/scripts/sinorma-coordinate-helper.js') }}?v={{ file_exists(public_path('assets/scripts/sinorma-coordinate-helper.js')) ? filemtime(public_path('assets/scripts/sinorma-coordinate-helper.js')) : time() }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    $(document).ready(function() {

        // Inisialisasi Tooltips Bootstrap
        $('[data-toggle="tooltip"]').tooltip();

        // 1. Load Data Kecamatan (Fallback jika server-side kosong)
        if ($('#inputDistrict option').length <= 1) {
            $.ajax({
                url: "{{ url('/api/distric') }}",
                type: 'GET',
                success: function(res) {
                    let districtSelect = $('#inputDistrict');
                    districtSelect.empty().append('<option value="">Pilih Kecamatan...</option>');
                    let data = res.data ? res.data : res;
                    $.each(data, function(i, item) {
                        districtSelect.append(`<option value="${item.name}" data-id="${item.id}">${item.name}</option>`);
                    });
                }
            });
        }

        // 2. Cascading Desa Berdasarkan Kecamatan Terpilih
        $('#inputDistrict').change(function() {
            let selectedOption = $(this).find(':selected');
            let districtId = selectedOption.data('id');
            let districtName = selectedOption.val();
            let subSelect = $('#inputSubdistrict');

            subSelect.empty().append('<option value="">Memuat data desa...</option>').prop('disabled', true);

            if (districtId || districtName) {
                let url = "{{ route('alsintan.public.subdistricts') }}";
                let params = districtId ? { id_district: districtId } : { name: districtName };

                $.ajax({
                    url: url,
                    type: 'GET',
                    data: params,
                    success: function(res) {
                        subSelect.empty().append('<option value="">Pilih Desa...</option>');
                        let data = res.data ? res.data : res;
                        $.each(data, function(i, item) {
                            subSelect.append(`<option value="${item.name}">${item.name}</option>`);
                        });
                        subSelect.prop('disabled', false);
                    },
                    error: function() {
                        $.ajax({
                            url: "{{ url('/api/subdistric') }}?id_district=" + (districtId || ''),
                            type: 'GET',
                            success: function(res) {
                                subSelect.empty().append('<option value="">Pilih Desa...</option>');
                                let data = res.data ? res.data : res;
                                $.each(data, function(i, item) {
                                    subSelect.append(`<option value="${item.name}">${item.name}</option>`);
                                });
                                subSelect.prop('disabled', false);
                            },
                            error: function() {
                                subSelect.empty().append('<option value="">Gagal memuat desa</option>');
                            }
                        });
                    }
                });
            } else {
                subSelect.empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
            }
        });

        // ========================================================
        // 3. MODUL TERPADU FOTO DOKUMENTASI & KOORDINAT PINTAR
        //    (EXIF -> OCR Watermark -> Kompresi Otomatis -> Shareloc/DMS/UTM -> GPS)
        // ========================================================
        const publicPhotoCoordWidget = (typeof SinormaCoordHelper !== 'undefined')
            ? SinormaCoordHelper.mountPhotoCoordWidget({
                photoContainer: '#publicPhotoWidgetContainer',
                coordContainer: '#publicCoordWidgetContainer',
                coordInput: '#inputKoordinat',
                fileInput: '#inputKegiatan',
                externalGpsButton: '#btnManualGps',
                hideInlineGpsButton: true,
                enableGlobalPaste: true,
                compressUpload: true,
                autoGpsOnCameraFallback: true,
                apiEndpoint: "{{ url('/api/coordinate/resolve-link') }}"
            })
            : null;

        $('#formPublicAlsintan').on('reset', function() {
            setTimeout(function() {
                $('#inputSubdistrict').empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
                if (publicPhotoCoordWidget) publicPhotoCoordWidget.reset();
            }, 10);
        });

        function applyPublicCaptcha(captcha) {
            if (!captcha || !captcha.token || !captcha.question) return;
            $('#publicCaptchaToken').val(captcha.token);
            $('#publicCaptchaQuestion').text(captcha.question);
            $('#publicCaptchaAnswer').val('');
        }

        $('#btnRefreshPublicCaptcha').on('click', function() {
            $.get("{{ route('captcha.refresh', ['scope' => 'public_alsintan']) }}", function(res) {
                if (res && res.captcha) {
                    applyPublicCaptcha(res.captcha);
                    $('#publicCaptchaAnswer').focus();
                }
            });
        });

        // ========================================================
        // 4. SUBMIT FORM VIA AJAX + SWEETALERT2 FEEDBACK
        // ========================================================
        $('#formPublicAlsintan').submit(async function(e) {
            e.preventDefault();

            let btn = $('#btnSubmitLaporan');
            let originalText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim Laporan...');

            // Konversi otomatis jika user menempel Shareloc/DMS lalu langsung klik Kirim
            const rawCoord = ($('#inputKoordinat').val() || '').trim();
            if (rawCoord && publicPhotoCoordWidget && !/^[-+]?\d{1,2}\.\d+,\s*[-+]?\d{1,3}\.\d+$/.test(rawCoord)) {
                await publicPhotoCoordWidget.parseCurrentCoordinate();
            }

            let formData = new FormData(this);
            const selectedPhoto = publicPhotoCoordWidget ? publicPhotoCoordWidget.getFile() : null;
            if (selectedPhoto) {
                formData.set('evidence_photo', selectedPhoto);
            }

            $.ajax({
                url: "{{ route('alsintan.public.store') }}",
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).html(originalText);
                    if (res && res.captcha) {
                        applyPublicCaptcha(res.captcha);
                    }
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Terkirim!',
                        text: res.message || 'Laporan pemanfaatan alsintan Anda berhasil dikirim.',
                        confirmButtonColor: '#047857',
                        confirmButtonText: 'Selesai'
                    }).then(() => {
                        const savedToken = $('#publicCaptchaToken').val();
                        $('#formPublicAlsintan')[0].reset();
                        $('#publicCaptchaToken').val(savedToken);
                        $('#inputSubdistrict').empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
                        if (publicPhotoCoordWidget) publicPhotoCoordWidget.reset();
                    });
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalText);
                    if (xhr.responseJSON && xhr.responseJSON.captcha) {
                        applyPublicCaptcha(xhr.responseJSON.captcha);
                    }
                    let errMsg = 'Terjadi kesalahan saat menyimpan data.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Mengirim Laporan',
                        text: errMsg,
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        });

    });
    </script>
</body>
</html>