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

        /* Styling Slip Tiket Peminjaman */
        .ticket-box {
            border: 2px dashed #28a745;
            background: #ffffff;
            border-radius: 12px;
            position: relative;
        }
        .ticket-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-size: 3.5rem;
            font-weight: 900;
            color: rgba(40, 167, 69, 0.06);
            text-transform: uppercase;
            pointer-events: none;
            white-space: nowrap;
            z-index: 1;
        }

        @media print {
            body * {
                visibility: hidden !important;
            }
            .no-print, .header-brand, .form-card, footer {
                display: none !important;
            }
            #modalTicketSlip, #modalTicketSlip * {
                visibility: visible !important;
            }
            #modalTicketSlip {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .modal-dialog {
                max-width: 100% !important;
                margin: 0 !important;
            }
            .modal-content {
                border: none !important;
                box-shadow: none !important;
            }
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
                <!-- Navigation Tabs: Form Pinjam Traktor vs Form Laporan Alsintan vs Lacak Tiket -->
                <div class="d-flex justify-content-between align-items-center mb-3 no-print">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-success font-weight-bold" id="tabBtnPinjamTraktor">
                            <i class="fas fa-tractor mr-1"></i> Form Pinjam Traktor
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success font-weight-bold" id="tabBtnForm">
                            <i class="fas fa-clipboard-list mr-1"></i> Form Laporan Alsintan
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success font-weight-bold" id="tabBtnLacak">
                            <i class="fas fa-search mr-1"></i> Lacak / Cetak Ulang Tiket
                        </button>
                    </div>
                    <span class="badge badge-light border text-muted px-2 py-1 small">
                        <i class="fas fa-shield-alt text-success mr-1"></i> Enkripsi Kriptografis Aktif
                    </span>
                </div>

                <!-- BOX LACAK TIKET (Hidden by default) -->
                <div class="form-main-card p-4 mb-4 d-none" id="boxLacakTiket">
                    <div class="section-title-wrap mb-3">
                        <span class="section-badge"><i class="fas fa-search"></i></span>
                        <h6 class="section-heading mb-0">Cek Status &amp; Cetak Ulang Tiket Reservasi</h6>
                    </div>
                    <p class="text-muted small mb-3">
                        Masukkan kode booking peminjaman traktor/alsintan Anda (contoh: <code>TRK-A1B2-C3D4</code>) untuk memantau status persetujuan atau mencetak ulang tiket resmi.
                    </p>
                    <div class="input-group mb-3">
                        <input type="text" id="inputKodeLacak" class="form-control text-uppercase font-weight-bold" placeholder="KODE BOOKING (MISAL: TRK-XXXX-XXXX)">
                        <div class="input-group-append">
                            <button class="btn btn-success font-weight-bold" type="button" id="btnCariTiket">
                                <i class="fas fa-search mr-1"></i> Periksa Tiket
                            </button>
                        </div>
                    </div>
                    <div id="lacakResultArea" class="mt-3 d-none">
                        <!-- Disuntik via JavaScript -->
                    </div>
                </div>

                <!-- BOX FORM BARU: KHUSUS PINJAM TRAKTOR (Active by default) -->
                <div class="form-main-card mb-4" id="boxFormPinjamTraktor">
                    <!-- Dismissible Alert Petunjuk Khusus Pinjam Traktor -->
                    <div class="alert alert-soft-emerald alert-dismissible fade show mb-4" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-tractor mr-2" style="color: var(--gov-emerald-primary); font-size: 1.15rem;"></i>
                            <div style="font-size: 0.84rem; line-height: 1.45; color: #1e3a1e;">
                                <strong>Form Pinjam Traktor:</strong> Silakan lengkapi 7 formulir data berikut untuk mengajukan peminjaman traktor secara mandiri. Sistem memvalidasi NIK dan kuota lahan secara terintegrasi dengan basis data e-RDKK.
                            </div>
                        </div>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="padding: 0.6rem 0.85rem;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <form id="formPinjamTraktor">
                        @csrf

                        <!-- 1. NIK -->
                        <div class="form-group mb-3 p-3 rounded-lg border bg-light">
                            <label class="form-label-custom d-flex justify-content-between align-items-center mb-1">
                                <span><i class="fas fa-id-card text-success mr-1"></i> NIK <span class="required-star">*</span></span>
                                <small class="text-muted"><i class="fas fa-bolt text-warning mr-1"></i> Auto-fill e-RDKK</small>
                            </label>
                            <div class="input-group">
                                <input type="number" id="pinjamNik" name="nik" class="form-control form-control-custom font-weight-bold" placeholder="Ketik 16 Digit NIK Anda..." required>
                                <div class="input-group-append">
                                    <button class="btn btn-success font-weight-bold px-3" type="button" id="btnCekPinjamNik">
                                        <i class="fas fa-search mr-1"></i> Verifikasi NIK
                                    </button>
                                </div>
                            </div>
                            <small id="feedbackPinjamNik" class="form-text mt-1 text-muted">
                                Ketik 16 digit NIK untuk verifikasi hak pinjam dan identitas kelompok tani.
                            </small>
                        </div>

                        <!-- Baris: Kelompok Kecamatan & Kelompok Tani -->
                        <div class="form-row">
                            <!-- 2. Kelompok Kecamatan -->
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom" for="pinjamDistrict">Kelompok Kecamatan <span class="required-star">*</span></label>
                                <select id="pinjamDistrict" name="district" class="form-control form-control-custom w-100" required>
                                    <option value="">Pilih Kelompok Kecamatan...</option>
                                    @if(isset($districts) && count($districts) > 0)
                                        @foreach ($districts as $d)
                                            <option value="{{ $d->name }}" data-id="{{ $d->id }}">{{ $d->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>

                            <!-- 3. Kelompok Tani -->
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom" for="pinjamPoktan">Kelompok Tani <span class="required-star">*</span></label>
                                <input type="text" id="pinjamPoktan" name="kelompok_tani" class="form-control form-control-custom w-100" placeholder="Contoh: Poktan Makmur Sejahtera" required>
                            </div>
                        </div>

                        <!-- Baris: Desa & Alat yang Dipinjam -->
                        <div class="form-row">
                            <!-- 4. Desa -->
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom" for="pinjamSubdistrict">Desa <span class="required-star">*</span></label>
                                <select id="pinjamSubdistrict" name="subdistrict" class="form-control form-control-custom w-100" required disabled>
                                    <option value="">Pilih Desa...</option>
                                </select>
                            </div>

                            <!-- 5. Alat yang Dipinjam -->
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom" for="pinjamAlsintan">Alat yang Dipinjam <span class="required-star">*</span></label>
                                <select id="pinjamAlsintan" name="alsintan_name" class="form-control form-control-custom w-100" required>
                                    <option value="">Pilih Alat yang Dipinjam...</option>
                                    <option value="Traktor Roda 4 (TR4) - Quick / Kubota">Traktor Roda 4 (TR4) - Quick / Kubota</option>
                                    <option value="Traktor Roda 2 (TR2) - Hand Tractor">Traktor Roda 2 (TR2) - Hand Tractor</option>
                                    <option value="Cultivator (Mesin Penyiang Tanah)">Cultivator (Mesin Penyiang Tanah)</option>
                                    <option value="Pompa Air Pertanian 3-4 Inch">Pompa Air Pertanian 3-4 Inch</option>
                                    <option value="Combine Harvester (Mesin Pemanen Padi)">Combine Harvester (Mesin Pemanen Padi)</option>
                                    <option value="Rice Transplanter (Mesin Penanam Padi)">Rice Transplanter (Mesin Penanam Padi)</option>
                                    <option value="Unit Traktor Lainnya">Unit Traktor Lainnya</option>
                                </select>
                            </div>
                        </div>

                        <!-- Baris: Luas Lahan & Koordinat -->
                        <div class="form-row">
                            <!-- 6. Luas Lahan -->
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom d-flex justify-content-between align-items-center" for="pinjamTotalArea">
                                    <span>Luas Lahan <span class="required-star">*</span></span>
                                    <span id="badgePinjamMaxLahan" class="badge badge-success px-2 py-1" style="display: none; font-size: 0.72rem;">Maks: - Ha</span>
                                </label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0.01" id="pinjamTotalArea" name="total_area" class="form-control form-control-custom" placeholder="Contoh: 0.50" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text font-weight-bold" style="border-radius: 0 12px 12px 0; background: #f8fafc; border: 1.5px solid #cbd5e1; border-left: 0;">Ha</span>
                                    </div>
                                </div>
                                <small id="feedbackPinjamTotalArea" class="form-text small text-danger font-weight-bold d-none">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> Luas melebihi batas kuota lahan sah terdaftar!
                                </small>
                            </div>

                            <!-- 7. Koordinat -->
                            <div class="form-group col-12 col-md-6 mb-3">
                                <label class="form-label-custom" for="pinjamCoordinate">Koordinat <span class="required-star">*</span></label>
                                <div class="input-group">
                                    <input type="text" id="pinjamCoordinate" name="coordinate" class="form-control form-control-custom" placeholder="Contoh: -8.2192, 114.3692" required>
                                    <div class="input-group-append">
                                        <button class="btn btn-emerald-solid font-weight-bold px-3" type="button" id="btnPinjamGps" title="Ambil Titik Koordinat GPS Saat Ini">
                                            <i class="fas fa-crosshairs mr-1"></i> GPS
                                        </button>
                                    </div>
                                </div>
                                <div id="pinjamKoordinatFeedback" class="small mt-1 text-muted">Klik tombol GPS untuk deteksi titik koordinat otomatis.</div>
                            </div>
                        </div>

                        <!-- Tombol Aksi: Reset & Ajukan Pinjam Traktor -->
                        <div class="d-flex justify-content-end align-items-center mt-4 pt-3 border-top" style="gap: 12px;">
                            <button type="reset" class="btn btn-neutral-light" id="btnResetPinjam">
                                <i class="fas fa-undo mr-1"></i> Reset
                            </button>
                            <button type="submit" id="btnSubmitPinjam" class="btn btn-emerald-primary shadow-sm font-weight-bold">
                                <i class="fas fa-paper-plane mr-1"></i> Ajukan Pinjam Traktor
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Main Form Card Laporan Alsintan Eksisting (Clean White Card - rounded-2xl, Hidden by default) -->
                <div class="form-main-card d-none" id="boxFormPengajuan">

                    <!-- Dismissible Alert Petunjuk di Dalam Kartu -->
                    <div class="alert alert-soft-emerald alert-dismissible fade show mb-4" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle mr-2" style="color: var(--gov-emerald-primary); font-size: 1.05rem;"></i>
                            <div style="font-size: 0.84rem; line-height: 1.45; color: #1e3a1e;">
                                <strong>Petunjuk:</strong> Formulir ini digunakan untuk peminjaman mandiri unit traktor dan pelaporan pemanfaatan alsintan bantuan dinas yang dikelola oleh Kelompok Tani / UPJA di Kabupaten Banyuwangi.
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

                        <!-- Input NIK Pemohon & Auto-Fetch Petani (e-RDKK) -->
                        <div class="form-group mb-3 p-3 rounded-lg border bg-light">
                            <label class="form-label-custom d-flex justify-content-between align-items-center mb-1">
                                <span><i class="fas fa-id-card text-success mr-1"></i> NIK Pemohon (Petani Terdaftar) <span class="required-star">*</span></span>
                                <small class="text-muted"><i class="fas fa-bolt text-warning mr-1"></i> Auto-fill Identitas & Batas Luas Lahan</small>
                            </label>
                            <div class="input-group">
                                <input type="number" id="inputNikPemohon" name="nik" class="form-control form-control-custom font-weight-bold" placeholder="Ketik 16 Digit NIK Anda untuk Cek Hak Pinjam..." required>
                                <div class="input-group-append">
                                    <button class="btn btn-success font-weight-bold" type="button" id="btnCekNikPemohon">
                                        <i class="fas fa-search mr-1"></i> Verifikasi Petani
                                    </button>
                                </div>
                            </div>
                            <small id="feedbackNikPemohon" class="form-text mt-1 text-muted">
                                Masukkan NIK Anda. Sistem akan memverifikasi kepemilikan lahan sah dari database e-RDKK Kabupaten Banyuwangi.
                            </small>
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
                                <label class="form-label-custom d-flex justify-content-between align-items-center">
                                    <span>Total Luas Lahan (Ha) <span class="required-star">*</span></span>
                                    <span id="badgeMaxLahan" class="badge badge-success px-2 py-1" style="display: none; font-size: 0.72rem;">Maks: - Ha</span>
                                </label>
                                <input type="number" step="0.01" id="inputTotalArea" name="total_area" class="form-control form-control-custom w-100" placeholder="Misal: 0.50" required>
                                <small id="feedbackTotalArea" class="form-text small text-danger font-weight-bold d-none">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> Luas melebihi kuota lahan sah terdaftar!
                                </small>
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
                            <textarea id="inputUserAndLocation" name="user_and_location" rows="2" class="form-control form-control-custom w-100" placeholder="Sebutkan blok sawah/wilayah dan anggota petani yang dilayani unit ini..." required></textarea>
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
                            <i class="fas fa-info-circle section-tooltip-icon ml-2" data-toggle="tooltip" data-placement="top" title="Lampirkan foto fisik alsintan saat beroperasi di sawah. Koordinat GPS akan terdeteksi otomatis dari kamera/ponsel Anda."></i>
                        </div>

                        <div class="photo-gps-card mb-4">
                            <div class="row align-items-center">
                                <!-- Kolom Kiri: Tombol Pengambilan Foto -->
                                <div class="col-12 col-md-6 mb-3 mb-md-0 border-right-md pr-md-4">
                                    <label class="form-label-custom mb-2">
                                        Foto Kegiatan / Fisik Alsintan
                                    </label>
                                    
                                    <!-- Pilihan Pengambilan Foto Solid Aksen Hijau -->
                                    <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 10px;">
                                        <button type="button" class="btn btn-emerald-solid font-weight-bold" id="btnBukaKamera">
                                            <i class="fas fa-camera mr-1"></i> Ambil Foto Kamera Langsung
                                        </button>
                                        <button type="button" class="btn btn-dark-accent-solid font-weight-bold" id="btnPilihGaleri">
                                            <i class="fas fa-images mr-1"></i> Pilih dari Galeri
                                        </button>
                                    </div>

                                    <!-- Hidden Inputs untuk File Handling -->
                                    <input type="file" id="inputKameraDirect" accept="image/*" capture="environment" class="d-none">
                                    <input type="file" id="inputGaleriDirect" accept="image/*" class="d-none">
                                    <input type="file" id="inputKegiatan" name="evidence_photo" class="d-none" accept="image/jpeg,image/png,image/jpg,image/webp">

                                    <!-- Box Preview Foto Terpilih -->
                                    <div id="previewBox" class="mt-3 p-2 bg-white rounded border d-none shadow-sm">
                                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                            <span class="small font-weight-bold text-success">
                                                <i class="fas fa-check-circle mr-1"></i> Foto Siap Dilampirkan
                                            </span>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="btnHapusFoto" title="Hapus Foto">
                                                <i class="fas fa-trash-alt mr-1"></i> Hapus
                                            </button>
                                        </div>
                                        <div class="text-center">
                                            <img id="imgPreview" src="" class="img-fluid rounded border" style="max-height: 200px; object-fit: contain;">
                                        </div>
                                    </div>
                                </div>

                                <!-- Kolom Kanan: Input Koordinat GPS & Tombol -->
                                <div class="col-12 col-md-6 pl-md-4">
                                    <label class="form-label-custom mb-2">
                                        Titik Koordinat GPS Lokasi
                                    </label>
                                    <div class="input-group mb-1">
                                        <input type="text" id="inputKoordinat" name="coordinate" class="form-control form-control-custom" placeholder="-8.xxxx, 114.xxxx" style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                        <div class="input-group-append">
                                            <button class="btn btn-emerald-solid font-weight-bold px-3" type="button" id="btnManualGps" title="Ambil Ulang Koordinat GPS Saya" style="border-top-left-radius: 0; border-bottom-left-radius: 0;">
                                                <i class="fas fa-crosshairs mr-1"></i> GPS
                                            </button>
                                        </div>
                                    </div>
                                    <div id="koordinatFeedback" class="small mt-1"></div>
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

    <!-- Scripts: jQuery, Popper, Bootstrap 4 JS, Exif-JS, dan SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/exif-js"></script>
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
        // 2B. AUTO-VERIFIKASI NIK PETANI & VALIDASI BATAS LUAS LAHAN
        // ========================================================
        window.maxRegisteredLandArea = 0;

        function verifikasiNikPetani() {
            let nikVal = $.trim($('#inputNikPemohon').val());
            if (!nikVal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'NIK Kosong',
                    text: 'Silakan ketik 16 digit NIK Anda terlebih dahulu.',
                    confirmButtonColor: '#047857'
                });
                return;
            }

            let btn = $('#btnCekNikPemohon');
            let origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa...');
            $('#feedbackNikPemohon').html('<span class="text-info"><i class="fas fa-spinner fa-spin mr-1"></i> Menghubungkan ke basis data e-RDKK...</span>');

            $.ajax({
                url: "{{ route('layanan-mandiri.cek-petani') }}",
                type: 'POST',
                data: JSON.stringify({ nik: nikVal }),
                contentType: 'application/json',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).html(origHtml);
                    if (res.success) {
                        // 1. Auto-fill data identitas
                        if (res.farmer_group) $('#inputPoktan').val(res.farmer_group);
                        if (res.name) {
                            let locStr = res.name + ' (NIK: ' + (res.masked_nik || nikVal) + ')';
                            if (res.subdistricts) locStr += ' - Lahan Desa ' + res.subdistricts;
                            $('#inputUserAndLocation').val(locStr);
                        }

                        // 2. Auto-select Kecamatan & Desa
                        if (res.districts) {
                            $('#inputDistrict option').filter(function() {
                                return $(this).text().trim().toLowerCase() === res.districts.toLowerCase();
                            }).prop('selected', true);

                            let districtId = $('#inputDistrict').find(':selected').data('id');
                            let params = districtId ? { id_district: districtId } : { district: res.districts };

                            $.ajax({
                                url: "{{ url('/api/subdistric') }}",
                                type: 'GET',
                                data: params,
                                success: function(subRes) {
                                    let subSelect = $('#inputSubdistrict');
                                    subSelect.empty().append('<option value="">Pilih Desa...</option>');
                                    let dataList = subRes.data ? subRes.data : subRes;
                                    $.each(dataList, function(i, item) {
                                        let isSel = (res.subdistricts && item.name.toLowerCase() === res.subdistricts.toLowerCase());
                                        subSelect.append(`<option value="${item.name}" ${isSel ? 'selected' : ''}>${item.name}</option>`);
                                    });
                                    subSelect.prop('disabled', false);
                                }
                            });
                        }

                        // 3. Set batas luas lahan terdaftar
                        let maxArea = parseFloat(res.max_allowed_area || res.total_land_area || res.land_area || 0);
                        window.maxRegisteredLandArea = maxArea;

                        if (maxArea > 0) {
                            $('#badgeMaxLahan').text('Maks e-RDKK: ' + maxArea.toFixed(2) + ' Ha').fadeIn();
                            $('#feedbackNikPemohon').html(
                                `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Petani Terverifikasi: <strong>${res.name}</strong> (${res.masked_nik}) &bull; Poktan: <strong>${res.farmer_group || '-'}</strong> &bull; Kuota Garapan Sah: <strong>${maxArea.toFixed(2)} Ha</strong></span>`
                            );
                        } else {
                            $('#badgeMaxLahan').hide();
                            $('#feedbackNikPemohon').html(
                                `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Petani Terverifikasi: <strong>${res.name}</strong> (${res.masked_nik}) &bull; Poktan: <strong>${res.farmer_group || '-'}</strong></span>`
                            );
                        }

                        // Jalankan validasi luas lahan jika sudah diisi sebelumnya
                        cekBatasLuasLahan();

                        Swal.fire({
                            icon: 'success',
                            title: 'Data Petani Ditemukan!',
                            html: `<strong>${res.name}</strong> terdaftar di Poktan <strong>${res.farmer_group || '-'}</strong>.<br>Batas luas kepemilikan lahan sah Anda: <strong>${maxArea > 0 ? maxArea.toFixed(2) + ' Ha' : 'Sesuai Pengajuan'}</strong>.`,
                            confirmButtonColor: '#047857'
                        });
                    } else {
                        window.maxRegisteredLandArea = 0;
                        $('#badgeMaxLahan').hide();
                        $('#feedbackNikPemohon').html('<span class="text-danger"><i class="fas fa-times-circle"></i> NIK tidak ditemukan dalam pangkalan data e-RDKK Kabupaten Banyuwangi.</span>');
                        Swal.fire({
                            icon: 'error',
                            title: 'Petani Tidak Terdaftar',
                            text: 'NIK Anda belum tercatat dalam data definitif kelompok tani e-RDKK. Silakan hubungi Penyuluh Pertanian Lapangan (PPL) setempat.',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(origHtml);
                    window.maxRegisteredLandArea = 0;
                    $('#badgeMaxLahan').hide();
                    $('#feedbackNikPemohon').html('<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Gagal memverifikasi NIK. Pastikan koneksi internet stabil.</span>');
                }
            });
        }

        // Listener tombol dan auto-check saat 16 digit terketik
        $('#btnCekNikPemohon').on('click', function() {
            verifikasiNikPetani();
        });

        $('#inputNikPemohon').on('input', function() {
            let val = $(this).val();
            if (val.length === 16) {
                verifikasiNikPetani();
            }
        });

        // 2C. REAL-TIME VALIDASI LUAS LAHAN YANG DIAJUKAN TERHADAP KUOTA e-RDKK
        function cekBatasLuasLahan() {
            let areaVal = parseFloat($('#inputTotalArea').val());
            if (isNaN(areaVal) || areaVal <= 0) {
                $('#inputTotalArea').removeClass('is-invalid');
                $('#feedbackTotalArea').addClass('d-none');
                $('#btnSubmitLaporan').prop('disabled', false);
                return;
            }

            if (window.maxRegisteredLandArea > 0) {
                let maxToleransi = parseFloat((window.maxRegisteredLandArea * 1.05).toFixed(2)); // Toleransi 5%
                if (areaVal > maxToleransi) {
                    $('#inputTotalArea').addClass('is-invalid');
                    $('#feedbackTotalArea').removeClass('d-none').html(
                        `<i class="fas fa-exclamation-triangle mr-1"></i> <strong>Pengajuan Ditolak!</strong> Luas yang Anda ajukan (<strong>${areaVal} Ha</strong>) melebihi batas kepemilikan lahan sah Anda di e-RDKK (<strong>${window.maxRegisteredLandArea.toFixed(2)} Ha</strong>)!`
                    );
                    $('#btnSubmitLaporan').prop('disabled', true);
                } else {
                    $('#inputTotalArea').removeClass('is-invalid');
                    $('#feedbackTotalArea').addClass('d-none');
                    $('#btnSubmitLaporan').prop('disabled', false);
                }
            }
        }

        $('#inputTotalArea').on('input change', function() {
            cekBatasLuasLahan();
        });

        // ========================================================
        // 3. FITUR KAMERA LANGSUNG, GALERI & AUTO GPS REKAM
        // ========================================================

        // A. Fungsi Perekam Koordinat GPS Device Real-Time
        function captureDeviceGps(label = 'kamera') {
            if (!navigator.geolocation) {
                $('#koordinatFeedback').html('<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Browser/perangkat tidak mendukung Geolocation GPS.</span>');
                return;
            }

            $('#koordinatFeedback').html('<span class="text-info font-weight-bold"><i class="fas fa-spinner fa-spin mr-1"></i> Mengambil titik koordinat GPS terkini...</span>');

            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lon = pos.coords.longitude.toFixed(6);
                    const acc = Math.round(pos.coords.accuracy);
                    const coordString = `${lat}, ${lon}`;

                    $('#inputKoordinat').val(coordString).removeClass('text-muted');
                    $('#koordinatFeedback').html(
                        `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Koordinat GPS berhasil terekam (${coordString}) [Akurasi &plusmn;${acc}m]</span>`
                    );
                },
                function(err) {
                    let msg = 'Gagal mendeteksi lokasi.';
                    if (err.code === 1) {
                        msg = 'Izin akses lokasi (GPS) belum diaktifkan pada browser/ponsel Anda.';
                    } else if (err.code === 2) {
                        msg = 'Sinyal GPS lokasi tidak tersedia.';
                    } else if (err.code === 3) {
                        msg = 'Waktu permintaan GPS habis.';
                    }
                    $('#koordinatFeedback').html(
                        `<span class="text-warning"><i class="fas fa-exclamation-circle"></i> ${msg} Anda dapat mengetik koordinat manual.</span>`
                    );
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }

        // B. Fungsi Ekstraksi Metadata EXIF GPS dari File Foto
        function extractExifFromPhoto(file, isFromCamera = false) {
            EXIF.getData(file, function() {
                const lat = EXIF.getTag(this, "GPSLatitude");
                const latRef = EXIF.getTag(this, "GPSLatitudeRef");
                const lon = EXIF.getTag(this, "GPSLongitude");
                const lonRef = EXIF.getTag(this, "GPSLongitudeRef");

                if (lat && lon) {
                    const convertToDecimal = (gpsData, ref) => {
                        let d = gpsData[0].numerator / gpsData[0].denominator;
                        let m = gpsData[1].numerator / gpsData[1].denominator;
                        let s = gpsData[2].numerator / gpsData[2].denominator;
                        let dd = d + (m / 60) + (s / 3600);
                        if (ref === "S" || ref === "W") dd = dd * -1;
                        return dd.toFixed(6);
                    };

                    const latitude = convertToDecimal(lat, latRef);
                    const longitude = convertToDecimal(lon, lonRef);
                    const coordStr = `${latitude}, ${longitude}`;

                    $('#inputKoordinat').val(coordStr).removeClass('text-muted');
                    $('#koordinatFeedback').html(
                        `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Koordinat GPS berhasil diekstrak dari geotag foto (${coordStr})!</span>`
                    );
                } else {
                    if (isFromCamera || !$('#inputKoordinat').val()) {
                        captureDeviceGps(isFromCamera ? 'kamera' : 'galeri');
                    }
                }
            });
        }

        // C. Handler Tombol Buka Kamera Langsung
        $('#btnBukaKamera').on('click', function() {
            $('#inputKameraDirect').click();
        });

        // D. Handler Tombol Pilih dari Galeri
        $('#btnPilihGaleri').on('click', function() {
            $('#inputGaleriDirect').click();
        });

        // E. Handler Tombol Dapatkan GPS Manual
        $('#btnManualGps').on('click', function() {
            captureDeviceGps('manual');
        });

        // F. Proses File Foto Saat Terpilih (Kamera atau Galeri)
        function processPhotoSelected(file, isCamera = false) {
            if (!file) return;

            try {
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                document.getElementById('inputKegiatan').files = dataTransfer.files;
            } catch (err) {
                // Fallback
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                $('#imgPreview').attr('src', e.target.result);
                $('#previewBox').removeClass('d-none');
            };
            reader.readAsDataURL(file);

            if (isCamera) {
                captureDeviceGps('kamera');
                extractExifFromPhoto(file, true);
            } else {
                extractExifFromPhoto(file, false);
            }
        }

        $('#inputKameraDirect').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                processPhotoSelected(file, true);
            }
        });

        $('#inputGaleriDirect').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                processPhotoSelected(file, false);
            }
        });

        $('#btnHapusFoto').on('click', function() {
            $('#inputKegiatan').val('');
            $('#inputKameraDirect').val('');
            $('#inputGaleriDirect').val('');
            $('#previewBox').addClass('d-none');
            $('#imgPreview').attr('src', '');
        });

        // ========================================================
        // 4. SUBMIT FORM VIA AJAX + SWEETALERT2 FEEDBACK
        // ========================================================
        $('#formPublicAlsintan').submit(function(e) {
            e.preventDefault();

            let btn = $('#btnSubmitLaporan');
            let originalText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim Laporan...');

            let formData = new FormData(this);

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

                    // Reset form input
                    $('#formPublicAlsintan')[0].reset();
                    $('#inputSubdistrict').empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
                    $('#koordinatFeedback').html('');
                    $('#previewBox').addClass('d-none');
                    $('#imgPreview').attr('src', '');

                    if (res.voucher) {
                        tampilkanModalTiket(res.voucher);
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil Terkirim!',
                            text: res.message || 'Laporan pemanfaatan alsintan Anda berhasil dikirim.',
                            confirmButtonColor: '#047857',
                            confirmButtonText: 'Selesai'
                        });
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalText);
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

        // ========================================================
        // 5. HELPER TAMPILKAN MODAL TIKET & PRINT SLIP
        // ========================================================
        function tampilkanModalTiket(voucher) {
            $('#ticketVoucherCode').text(voucher.voucher_code);
            $('#ticketAlsintanName').text(voucher.item_name);
            $('#ticketPoktanName').text(voucher.kelompok_tani || '-');
            $('#ticketUserLocation').text(voucher.user_and_location || '-');
            $('#ticketDates').text(voucher.start_date + ' s.d. ' + voucher.end_date);
            $('#ticketTotalArea').text(voucher.total_area || '-');
            $('#ticketCreatedAt').text(voucher.created_at || 'Baru saja');
            $('#ticketSignatureHash').text(voucher.signature_hash || '-');

            let qrData = encodeURIComponent(voucher.voucher_code + '|' + (voucher.signature_hash || 'SINORMA'));
            $('#ticketQrImage').attr('src', 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + qrData);

            let statusText = voucher.status_verifikasi || voucher.status || 'Pending';
            let badgeClass = 'badge-warning';
            if (statusText === 'Terverifikasi' || statusText === 'ACTIVE') badgeClass = 'badge-success';
            if (statusText === 'Ditolak' || statusText === 'CANCELLED') badgeClass = 'badge-danger';

            $('#ticketBadgeStatus')
                .removeClass('badge-warning badge-success badge-danger badge-info')
                .addClass(badgeClass)
                .text(statusText.toUpperCase());

            $('#modalTicketSlip').modal('show');
        }

        // Handler Cetak Tiket
        $('#btnCetakTiket').on('click', function() {
            window.print();
        });

        // ========================================================
        // 6. LOGIKA KHUSUS FORM PINJAM TRAKTOR
        // ========================================================
        window.pinjamMaxArea = 0;

        // Fallback memuat kecamatan untuk Form Pinjam Traktor jika opsi kosong
        if ($('#pinjamDistrict option').length <= 1) {
            $.ajax({
                url: "{{ url('/api/distric') }}",
                type: 'GET',
                success: function(res) {
                    let districtSelect = $('#pinjamDistrict');
                    districtSelect.empty().append('<option value="">Pilih Kelompok Kecamatan...</option>');
                    let data = res.data ? res.data : res;
                    $.each(data, function(i, item) {
                        districtSelect.append(`<option value="${item.name}" data-id="${item.id}">${item.name}</option>`);
                    });
                }
            });
        }

        // Cascading Desa untuk Form Pinjam Traktor
        $('#pinjamDistrict').change(function() {
            let selectedOption = $(this).find(':selected');
            let districtId = selectedOption.data('id');
            let districtName = selectedOption.val();
            let subSelect = $('#pinjamSubdistrict');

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

        // Auto-Verifikasi NIK Petani Form Pinjam Traktor
        function verifikasiPinjamNik() {
            let nikVal = $.trim($('#pinjamNik').val());
            if (!nikVal) {
                Swal.fire({
                    icon: 'warning',
                    title: 'NIK Kosong',
                    text: 'Silakan ketik 16 digit NIK Anda terlebih dahulu.',
                    confirmButtonColor: '#047857'
                });
                return;
            }

            let btn = $('#btnCekPinjamNik');
            let origHtml = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa...');
            $('#feedbackPinjamNik').html('<span class="text-info"><i class="fas fa-spinner fa-spin mr-1"></i> Menghubungkan ke basis data e-RDKK...</span>');

            $.ajax({
                url: "{{ route('layanan-mandiri.cek-petani') }}",
                type: 'POST',
                data: JSON.stringify({ nik: nikVal }),
                contentType: 'application/json',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).html(origHtml);
                    if (res.success) {
                        // 1. Auto-fill Kelompok Tani
                        if (res.farmer_group) $('#pinjamPoktan').val(res.farmer_group);

                        // 2. Auto-select Kelompok Kecamatan & Desa
                        if (res.districts) {
                            $('#pinjamDistrict option').filter(function() {
                                return $(this).text().trim().toLowerCase() === res.districts.toLowerCase();
                            }).prop('selected', true);

                            let districtId = $('#pinjamDistrict').find(':selected').data('id');
                            let params = districtId ? { id_district: districtId } : { district: res.districts };

                            $.ajax({
                                url: "{{ url('/api/subdistric') }}",
                                type: 'GET',
                                data: params,
                                success: function(subRes) {
                                    let subSelect = $('#pinjamSubdistrict');
                                    subSelect.empty().append('<option value="">Pilih Desa...</option>');
                                    let dataList = subRes.data ? subRes.data : subRes;
                                    $.each(dataList, function(i, item) {
                                        let isSel = (res.subdistricts && item.name.toLowerCase() === res.subdistricts.toLowerCase());
                                        subSelect.append(`<option value="${item.name}" ${isSel ? 'selected' : ''}>${item.name}</option>`);
                                    });
                                    subSelect.prop('disabled', false);
                                }
                            });
                        }

                        // 3. Batas Luas Lahan Terdaftar
                        let maxArea = parseFloat(res.max_allowed_area || res.total_land_area || res.land_area || 0);
                        window.pinjamMaxArea = maxArea;

                        if (maxArea > 0) {
                            $('#badgePinjamMaxLahan').text('Maks e-RDKK: ' + maxArea.toFixed(2) + ' Ha').fadeIn();
                            $('#feedbackPinjamNik').html(
                                `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Petani Terverifikasi: <strong>${res.name}</strong> (${res.masked_nik}) &bull; Poktan: <strong>${res.farmer_group || '-'}</strong> &bull; Kuota Garapan Sah: <strong>${maxArea.toFixed(2)} Ha</strong></span>`
                            );
                        } else {
                            $('#badgePinjamMaxLahan').hide();
                            $('#feedbackPinjamNik').html(
                                `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Petani Terverifikasi: <strong>${res.name}</strong> (${res.masked_nik}) &bull; Poktan: <strong>${res.farmer_group || '-'}</strong></span>`
                            );
                        }

                        cekBatasLuasLahanPinjam();

                        Swal.fire({
                            icon: 'success',
                            title: 'Data Petani Ditemukan!',
                            html: `<strong>${res.name}</strong> terdaftar di Poktan <strong>${res.farmer_group || '-'}</strong>.<br>Batas kuota kepemilikan lahan sah Anda: <strong>${maxArea > 0 ? maxArea.toFixed(2) + ' Ha' : 'Sesuai Pengajuan'}</strong>.`,
                            confirmButtonColor: '#047857'
                        });
                    } else {
                        window.pinjamMaxArea = 0;
                        $('#badgePinjamMaxLahan').hide();
                        $('#feedbackPinjamNik').html('<span class="text-danger"><i class="fas fa-times-circle"></i> NIK tidak ditemukan dalam pangkalan data e-RDKK Kabupaten Banyuwangi.</span>');
                        Swal.fire({
                            icon: 'error',
                            title: 'Petani Tidak Terdaftar',
                            text: 'NIK Anda belum tercatat dalam data definitif kelompok tani e-RDKK. Silakan hubungi Penyuluh Pertanian Lapangan (PPL) setempat.',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                },
                error: function() {
                    btn.prop('disabled', false).html(origHtml);
                    window.pinjamMaxArea = 0;
                    $('#badgePinjamMaxLahan').hide();
                    $('#feedbackPinjamNik').html('<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Gagal memverifikasi NIK. Pastikan koneksi internet stabil.</span>');
                }
            });
        }

        $('#btnCekPinjamNik').on('click', function() {
            verifikasiPinjamNik();
        });

        $('#pinjamNik').on('input', function() {
            if ($(this).val().length === 16) {
                verifikasiPinjamNik();
            }
        });

        // Validasi Luas Lahan Pinjam Traktor
        function cekBatasLuasLahanPinjam() {
            let areaVal = parseFloat($('#pinjamTotalArea').val());
            if (isNaN(areaVal) || areaVal <= 0) {
                $('#pinjamTotalArea').removeClass('is-invalid');
                $('#feedbackPinjamTotalArea').addClass('d-none');
                $('#btnSubmitPinjam').prop('disabled', false);
                return;
            }

            if (window.pinjamMaxArea > 0) {
                let maxToleransi = parseFloat((window.pinjamMaxArea * 1.05).toFixed(2));
                if (areaVal > maxToleransi) {
                    $('#pinjamTotalArea').addClass('is-invalid');
                    $('#feedbackPinjamTotalArea').removeClass('d-none').html(
                        `<i class="fas fa-exclamation-triangle mr-1"></i> <strong>Pengajuan Ditolak!</strong> Luas yang Anda ajukan (<strong>${areaVal} Ha</strong>) melebihi batas kepemilikan lahan sah Anda di e-RDKK (<strong>${window.pinjamMaxArea.toFixed(2)} Ha</strong>)!`
                    );
                    $('#btnSubmitPinjam').prop('disabled', true);
                } else {
                    $('#pinjamTotalArea').removeClass('is-invalid');
                    $('#feedbackPinjamTotalArea').addClass('d-none');
                    $('#btnSubmitPinjam').prop('disabled', false);
                }
            }
        }

        $('#pinjamTotalArea').on('input change', function() {
            cekBatasLuasLahanPinjam();
        });

        // Deteksi GPS Koordinat Pinjam Traktor
        $('#btnPinjamGps').on('click', function() {
            if (!navigator.geolocation) {
                $('#pinjamKoordinatFeedback').html('<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Browser/perangkat tidak mendukung Geolocation GPS.</span>');
                return;
            }

            $('#pinjamKoordinatFeedback').html('<span class="text-info font-weight-bold"><i class="fas fa-spinner fa-spin mr-1"></i> Mengambil titik koordinat GPS terkini...</span>');

            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lon = pos.coords.longitude.toFixed(6);
                    const acc = Math.round(pos.coords.accuracy);
                    const coordString = `${lat}, ${lon}`;

                    $('#pinjamCoordinate').val(coordString);
                    $('#pinjamKoordinatFeedback').html(
                        `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Koordinat GPS berhasil dideteksi (${coordString}) [Akurasi &plusmn;${acc}m]</span>`
                    );
                },
                function(err) {
                    let msg = 'Izin akses lokasi (GPS) belum diaktifkan.';
                    if (err.code === 2) msg = 'Sinyal GPS lokasi tidak tersedia.';
                    if (err.code === 3) msg = 'Waktu permintaan GPS habis.';
                    $('#pinjamKoordinatFeedback').html(
                        `<span class="text-warning"><i class="fas fa-exclamation-circle"></i> ${msg} Anda dapat mengetik koordinat manual.</span>`
                    );
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        });

        // Submit Form Pinjam Traktor via AJAX
        $('#formPinjamTraktor').submit(function(e) {
            e.preventDefault();

            let btn = $('#btnSubmitPinjam');
            let originalText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses Pengajuan...');

            let formData = new FormData(this);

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

                    // Reset form
                    $('#formPinjamTraktor')[0].reset();
                    $('#pinjamSubdistrict').empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
                    $('#pinjamKoordinatFeedback').html('Klik tombol GPS untuk deteksi titik koordinat otomatis.');
                    $('#badgePinjamMaxLahan').hide();
                    $('#feedbackPinjamNik').html('Ketik 16 digit NIK untuk verifikasi hak pinjam dan identitas kelompok tani.');
                    window.pinjamMaxArea = 0;

                    if (res.voucher) {
                        tampilkanModalTiket(res.voucher);
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'Pengajuan Berhasil!',
                            text: res.message || 'Permohonan pinjam traktor Anda berhasil diajukan.',
                            confirmButtonColor: '#047857',
                            confirmButtonText: 'Selesai'
                        });
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalText);
                    let errMsg = 'Terjadi kesalahan saat memproses permohonan pinjam traktor.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Mengajukan Pinjam',
                        text: errMsg,
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        });

        $('#btnResetPinjam').on('click', function() {
            setTimeout(function() {
                $('#pinjamSubdistrict').empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
                $('#pinjamKoordinatFeedback').html('Klik tombol GPS untuk deteksi titik koordinat otomatis.');
                $('#badgePinjamMaxLahan').hide();
                $('#feedbackPinjamNik').html('Ketik 16 digit NIK untuk verifikasi hak pinjam dan identitas kelompok tani.');
                $('#pinjamTotalArea').removeClass('is-invalid');
                $('#feedbackPinjamTotalArea').addClass('d-none');
                $('#btnSubmitPinjam').prop('disabled', false);
                window.pinjamMaxArea = 0;
            }, 50);
        });

        // ========================================================
        // 7. HANDLER TAB TOGGLE: PINJAM TRAKTOR vs LAPORAN vs LACAK
        // ========================================================
        $('#tabBtnPinjamTraktor').on('click', function() {
            $(this).removeClass('btn-outline-success').addClass('btn-success');
            $('#tabBtnForm, #tabBtnLacak').removeClass('btn-success').addClass('btn-outline-success');
            $('#boxFormPinjamTraktor').removeClass('d-none');
            $('#boxFormPengajuan, #boxLacakTiket').addClass('d-none');
        });

        $('#tabBtnForm').on('click', function() {
            $(this).removeClass('btn-outline-success').addClass('btn-success');
            $('#tabBtnPinjamTraktor, #tabBtnLacak').removeClass('btn-success').addClass('btn-outline-success');
            $('#boxFormPengajuan').removeClass('d-none');
            $('#boxFormPinjamTraktor, #boxLacakTiket').addClass('d-none');
        });

        $('#tabBtnLacak').on('click', function() {
            $(this).removeClass('btn-outline-success').addClass('btn-success');
            $('#tabBtnPinjamTraktor, #tabBtnForm').removeClass('btn-success').addClass('btn-outline-success');
            $('#boxLacakTiket').removeClass('d-none');
            $('#boxFormPinjamTraktor, #boxFormPengajuan').addClass('d-none');
            $('#inputKodeLacak').focus();
        });

        // Handler Periksa Tiket via AJAX
        $('#btnCariTiket').on('click', function() {
            let code = $('#inputKodeLacak').val().trim();
            if (!code) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Kode Kosong',
                    text: 'Silakan masukkan kode booking peminjaman terlebih dahulu.',
                    confirmButtonColor: '#28a745'
                });
                return;
            }

            let btn = $(this);
            let orig = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mencari...');

            $.ajax({
                url: "{{ route('alsintan.public.check-ticket') }}",
                type: 'GET',
                data: { code: code },
                success: function(res) {
                    btn.prop('disabled', false).html(orig);
                    if (res.status && res.voucher) {
                        tampilkanModalTiket(res.voucher);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(orig);
                    let msg = 'Tiket tidak ditemukan dalam pangkalan data resmi.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Tidak Ditemukan',
                        text: msg,
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        });

        // Trigger cari dengan tombol Enter
        $('#inputKodeLacak').on('keypress', function(e) {
            if (e.which === 13) {
                $('#btnCariTiket').click();
            }
        });

    });
    </script>

    <!-- MODAL TIKET PEMINJAMAN ALSINTAN (PRINTABLE SLIP) -->
    <div class="modal fade" id="modalTicketSlip" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md" role="document">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold">
                        <i class="fas fa-ticket-alt mr-2"></i> Tiket Resmi Peminjaman Alsintan
                    </h5>
                    <button type="button" class="close text-white no-print" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4 ticket-box position-relative" id="printableTicketArea">
                    <div class="ticket-watermark">SINORMA TANI</div>

                    <!-- Ticket Header -->
                    <div class="text-center border-bottom pb-3 mb-3">
                        <img src="{{ url('images/logo-banyuwangi.png') }}" style="height: 48px; width: 48px; object-fit: contain;" onerror="this.src='{{ url('assets/images/Banyuwangi.png') }}'; this.onerror=null;">
                        <h6 class="font-weight-bold text-uppercase mt-2 mb-0" style="color: #1e3a1e; letter-spacing: 0.5px;">Dinas Pertanian dan Pangan Kab. Banyuwangi</h6>
                        <small class="text-muted">Bukti Reservasi Layanan Mandiri SILILA / SINORMA TANI</small>
                    </div>

                    <!-- QR Code & Kode Registrasi -->
                    <div class="row align-items-center mb-3">
                        <div class="col-5 text-center">
                            <img id="ticketQrImage" src="" alt="QR Code Tiket" class="img-thumbnail shadow-sm" style="width: 130px; height: 130px;">
                            <div class="mt-2">
                                <span class="badge badge-warning px-2 py-1" id="ticketBadgeStatus">MENUNGGU VERIFIKASI</span>
                            </div>
                        </div>
                        <div class="col-7">
                            <small class="text-muted d-block font-weight-bold">Nomor Registrasi / Kode Tiket:</small>
                            <h5 class="font-weight-bold text-success mb-2" id="ticketVoucherCode">TRK-XXXX-XXXX</h5>
                            <small class="text-muted d-block">Tanggal Pengajuan:</small>
                            <span class="font-weight-semibold text-dark small" id="ticketCreatedAt">-</span>
                        </div>
                    </div>

                    <!-- Detail Peminjaman Table -->
                    <div class="bg-light p-3 rounded mb-3 border">
                        <table class="table table-sm table-borderless m-0 text-secondary" style="font-size: 0.88rem;">
                            <tr>
                                <td style="width: 42%;" class="font-weight-bold text-dark">Nama Alsintan</td>
                                <td style="width: 4%;">:</td>
                                <td id="ticketAlsintanName" class="font-weight-bold text-dark">-</td>
                            </tr>
                            <tr>
                                <td class="font-weight-bold text-dark">Kelompok Tani / UPJA</td>
                                <td>:</td>
                                <td id="ticketPoktanName">-</td>
                            </tr>
                            <tr>
                                <td class="font-weight-bold text-dark">Peminjam / Lokasi</td>
                                <td>:</td>
                                <td id="ticketUserLocation">-</td>
                            </tr>
                            <tr>
                                <td class="font-weight-bold text-dark">Periode Pinjam</td>
                                <td>:</td>
                                <td id="ticketDates" class="text-primary font-weight-bold">-</td>
                            </tr>
                            <tr>
                                <td class="font-weight-bold text-dark">Rencana Luas Olah</td>
                                <td>:</td>
                                <td id="ticketTotalArea">-</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Digital Signature Seal -->
                    <div class="border rounded p-2 text-center bg-white">
                        <small class="text-muted d-block font-italic" style="font-size: 0.72rem;">
                            <i class="fas fa-shield-alt text-success mr-1"></i> Keabsahan Terverifikasi Kriptografis HMAC-SHA256
                        </small>
                        <code class="d-block text-truncate text-muted small mt-1" id="ticketSignatureHash" style="font-size: 0.68rem;">-</code>
                    </div>
                </div>
                <div class="modal-footer bg-light no-print">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Tutup
                    </button>
                    <button type="button" class="btn btn-success" id="btnCetakTiket">
                        <i class="fas fa-print mr-1"></i> Cetak Tiket
                    </button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>