<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SINORMATANI - Pemerintah Kabupaten Banyuwangi</title>
    <link rel="shortcut icon" href="/images/logo-banyuwangi.png" type="image/png">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --gov-green-dark: #0f3d22;
            --gov-green-primary: #15803d;
            --gov-green-light: #22c55e;
            --gov-gold: #eab308;
            --gov-bg-soft: #f8fafc;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Top Government Bar */
        .top-gov-bar {
            background-color: #0b2917;
            color: #cbd5e1;
            font-size: 0.76rem;
            letter-spacing: 0.6px;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* Main Navbar */
        .main-header {
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
        }

        .logo-bwi {
            height: 52px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .brand-divider {
            width: 1.5px;
            height: 44px;
            background-color: #e2e8f0;
        }

        .logo-sinorma {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .brand-titles {
            line-height: 1.25;
        }
        .brand-gov {
            font-size: 0.84rem;
            font-weight: 800;
            color: var(--gov-green-primary);
            letter-spacing: 0.6px;
            margin: 0;
        }
        .brand-dept {
            font-size: 0.78rem;
            font-weight: 700;
            color: #334155;
            margin: 0;
            letter-spacing: 0.3px;
        }
        .brand-system {
            font-size: 0.72rem;
            font-weight: 600;
            color: #64748b;
            margin: 0;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, rgba(11, 41, 23, 0.95) 0%, rgba(21, 128, 61, 0.90) 50%, rgba(15, 61, 34, 0.95) 100%),
                        url("/assets/images/bg-sinorma.jpg") center/cover no-repeat;
            color: #ffffff;
            padding: 70px 0 90px 0;
            position: relative;
            overflow: hidden;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(8px);
            color: #f0fdf4;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .hero-title {
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -0.5px;
            margin-bottom: 16px;
        }

        .hero-subtitle {
            font-size: 1.05rem;
            color: #e2e8f0;
            max-width: 720px;
            margin: 0 auto 36px auto;
            line-height: 1.6;
        }

        /* Gateway Cards (Pintu 1 & Pintu 2) */
        .gateway-card {
            background: #ffffff;
            border-radius: 16px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            position: relative;
        }

        .gateway-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12);
        }

        .gateway-card-header {
            padding: 28px 28px 16px 28px;
            border-bottom: 1px solid #f1f5f9;
        }

        .gateway-badge {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 14px;
        }

        .gateway-icon {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin-bottom: 16px;
        }

        .gateway-card-body {
            padding: 24px 28px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .feature-list {
            list-style: none;
            padding: 0;
            margin: 0 0 24px 0;
            flex-grow: 1;
        }

        .feature-list li {
            font-size: 0.88rem;
            color: #475569;
            margin-bottom: 10px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.45;
        }

        .feature-list li i {
            margin-top: 3px;
            font-size: 14px;
            flex-shrink: 0;
        }

        /* Steps Section */
        .steps-section {
            padding: 60px 0;
            background-color: #ffffff;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }

        .step-box {
            text-align: center;
            padding: 20px 15px;
            position: relative;
        }

        .step-number {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #dcfce7;
            color: #15803d;
            font-weight: 800;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px auto;
            border: 2px solid #bbf7d0;
        }

        /* Footer */
        .main-footer {
            background-color: #0b2917;
            color: #94a3b8;
            font-size: 0.84rem;
            padding: 40px 0 24px 0;
            margin-top: auto;
        }

        .footer-title {
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            margin-bottom: 14px;
        }

        .footer-divider {
            border-color: rgba(255, 255, 255, 0.1);
            margin: 28px 0 20px 0;
        }
    </style>
</head>
<body>

    <!-- 1. Top Government Banner -->
    <div class="top-gov-bar d-none d-md-block">
        <div class="container d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-landmark me-1 text-warning"></i>
                <span>PORTAL RESMI PEMERINTAH KABUPATEN BANYUWANGI &bull; JAWA TIMUR</span>
            </div>
            <div>
                <i class="fas fa-shield-alt me-1 text-success"></i>
                <span>Sistem Terintegrasi Pengawasan & Monitoring Bantuan Pertanian</span>
            </div>
        </div>
    </div>

    <!-- 2. Main Header / Navigation -->
    <header class="main-header">
        <div class="container d-flex justify-content-between align-items-center">
            
            <!-- Brand Identity -->
            <a href="{{ url('/') }}" class="header-brand">
                <img src="/images/logo-banyuwangi.png" alt="Logo Pemkab Banyuwangi" class="logo-bwi">
                <div class="brand-divider d-none d-sm-block"></div>
                <img src="/assets/images/logo-sinorma-crop.png" alt="Logo Sinorma Tani" class="logo-sinorma d-none d-md-block">
                <div class="brand-titles">
                    <h6 class="brand-gov">PEMERINTAH KABUPATEN BANYUWANGI</h6>
                    <h5 class="brand-dept">DINAS PERTANIAN DAN PANGAN</h5>
                    <p class="brand-system">Sistem Informasi Monitoring Bantuan Pertanian (SINORMATANI)</p>
                </div>
            </a>

            <!-- Right Nav Action -->
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('alsintan.public.create') }}" class="btn btn-outline-success btn-sm fw-bold d-none d-lg-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill">
                    <i class="fas fa-tractor text-success"></i>
                    <span>Form Alsintan</span>
                </a>
                
                @if(!empty($user))
                    <a href="{{ route('dashboard.index') }}" class="btn btn-success btn-sm fw-bold d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill shadow-sm">
                        <i class="fas fa-columns"></i>
                        <span>Dashboard Saya</span>
                    </a>
                @else
                    <a href="{{ route('auth.login') }}" class="btn btn-dark btn-sm fw-bold d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill shadow-sm" style="background-color: var(--gov-green-dark); border-color: var(--gov-green-dark);">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Login Petugas</span>
                    </a>
                @endif
            </div>

        </div>
    </header>

    <!-- 3. Hero Section with Welcome & Overview -->
    <section class="hero-section text-center">
        <div class="container">
            <div class="hero-badge">
                <i class="fas fa-certificate text-warning"></i>
                <span>Sistem Monitoring Berbasis Geospasial & Audit Bantuan Pertanian</span>
            </div>
            
            <h1 class="hero-title">
                Sistem Informasi Monitoring Bantuan Pertanian<br>
                <span class="text-warning font-monospace">(SINORMATANI)</span>
            </h1>
            
            <p class="hero-subtitle">
                Portal terpadu Pemerintah Kabupaten Banyuwangi untuk monitoring real-time distribusi bantuan pertanian, verifikasi geospasial, audit kemiskinan (DTSEN), serta pelaporan pemanfaatan Alat dan Mesin Pertanian (Alsintan).
            </p>

            <!-- Gateway Portals Grid (2 Pintu Masuk) -->
            <div class="row g-4 text-start justify-content-center mt-2">
                
                <!-- PINTU 1: AKSES PUBLIK (KELOMPOK TANI & PPL) -->
                <div class="col-lg-5 col-md-6">
                    <div class="gateway-card">
                        <div class="gateway-card-header">
                            <span class="gateway-badge" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">
                                <i class="fas fa-globe"></i> AKSES PUBLIK MANDIRI
                            </span>
                            <div class="gateway-icon" style="background: #ecfdf5; color: #059669;">
                                <i class="fas fa-tractor"></i>
                            </div>
                            <h4 class="fw-bold mb-1" style="color: #0f172a;">Laporan Pemanfaatan Alsintan</h4>
                            <p class="text-muted small mb-0">
                                Layanan mandiri bagi Pengelola Kelompok Tani (Poktan) dan PPL Lapangan tanpa autentikasi login.
                            </p>
                        </div>
                        <div class="gateway-card-body">
                            <ul class="feature-list">
                                <li>
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span><strong>Auto EXIF GPS:</strong> Mengambil koordinat lokasi kerja otomatis dari metadata foto HP.</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span><strong>Format Standar DITA Kementan:</strong> Luas garapan (Ha), kondisi unit, biaya sewa, & perawatan.</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle text-success"></i>
                                    <span><strong>Verifikasi Instan:</strong> Terhubung seketika ke dashboard evaluasi Dinas Pertanian.</span>
                                </li>
                            </ul>
                            
                            <a href="{{ route('alsintan.public.create') }}" class="btn btn-success btn-lg fw-bold w-100 py-2 mb-2 shadow-sm" style="border-radius: 10px;">
                                <i class="fas fa-edit me-2"></i> Buka Form Laporan Alsintan
                            </a>
                            
                            <button type="button" class="btn btn-outline-success btn-sm w-100 fw-semibold py-2" style="border-radius: 10px;" data-bs-toggle="modal" data-bs-target="#qrCodeModal">
                                <i class="fas fa-qrcode me-2"></i> Tampilkan QR Code Form (Scan HP)
                            </button>
                        </div>
                    </div>
                </div>

                <!-- PINTU 2: AKSES INTERNAL (APARATUR & VERIFIKATOR DINAS) -->
                <div class="col-lg-5 col-md-6">
                    <div class="gateway-card">
                        <div class="gateway-card-header">
                            <span class="gateway-badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                                <i class="fas fa-shield-alt"></i> PORTAL INTERNAL PEMKAB
                            </span>
                            <div class="gateway-icon" style="background: #eff6ff; color: #2563eb;">
                                <i class="fas fa-laptop-code"></i>
                            </div>
                            <h4 class="fw-bold mb-1" style="color: #0f172a;">Portal Monitoring & Audit</h4>
                            <p class="text-muted small mb-0">
                                Akses khusus aparatur, operator wilayah, dan pimpinan Dinas Pertanian dan Pangan.
                            </p>
                        </div>
                        <div class="gateway-card-body">
                            <ul class="feature-list">
                                <li>
                                    <i class="fas fa-check-circle text-primary"></i>
                                    <span><strong>Peta Spasial GIS:</strong> Visualisasi sebaran penerima bantuan & gap analisis per kecamatan.</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle text-primary"></i>
                                    <span><strong>Verifikasi Alsintan:</strong> Validasi data pemanfaatan unit, foto bukti, dan riwayat garapan.</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle text-primary"></i>
                                    <span><strong>Audit DTSEN Kemiskinan:</strong> Deteksi irisan penerima bantuan terhadap data kemiskinan ekstrem.</span>
                                </li>
                            </ul>

                            @if(!empty($user))
                                <a href="{{ route('dashboard.index') }}" class="btn btn-dark btn-lg fw-bold w-100 py-2 shadow-sm" style="border-radius: 10px; background-color: var(--gov-green-dark); border-color: var(--gov-green-dark);">
                                    <i class="fas fa-columns me-2"></i> Masuk ke Dashboard Saya
                                </a>
                                <p class="text-center small text-success fw-semibold mt-2 mb-0">
                                    <i class="fas fa-user-check me-1"></i> Terautentikasi sebagai: {{ $user->name ?? 'Aparatur' }}
                                </p>
                            @else
                                <a href="{{ route('auth.login') }}" class="btn btn-dark btn-lg fw-bold w-100 py-2 shadow-sm" style="border-radius: 10px; background-color: var(--gov-green-dark); border-color: var(--gov-green-dark);">
                                    <i class="fas fa-lock me-2"></i> Masuk Sistem Monitoring (Login)
                                </a>
                                <p class="text-center small text-muted mt-2 mb-0">
                                    <i class="fas fa-info-circle me-1"></i> Terbatas untuk pegawai & petugas berwenang
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- 4. Panduan Ringkas Alur Pelaporan Alsintan (3 Langkah Mudah) -->
    <section class="steps-section">
        <div class="container">
            <div class="text-center mb-5">
                <span class="badge bg-light text-success border border-success-subtle px-3 py-2 rounded-pill fw-semibold mb-2">
                    <i class="fas fa-info-circle me-1"></i> PANDUAN POKTAN & PPL
                </span>
                <h3 class="fw-bold text-dark">Alur Pelaporan Pemanfaatan Alsintan</h3>
                <p class="text-muted">Tiga langkah mudah melaporkan operasional alat mesin pertanian secara berkala</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-box">
                        <div class="step-number">1</div>
                        <h5 class="fw-bold mb-2">Dokumentasi di Lahan</h5>
                        <p class="text-muted small">
                            Ambil foto fisik unit alsintan saat bekerja di sawah menggunakan kamera smartphone. Pastikan izin lokasi / GPS aktif agar koordinat terekam otomatis.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-box">
                        <div class="step-number">2</div>
                        <h5 class="fw-bold mb-2">Isi Formulir Mandiri</h5>
                        <p class="text-muted small">
                            Buka form pelaporan tanpa login. Pilih kecamatan, desa, nama kelompok tani, masukkan total luasan areal garapan (Ha), kondisi unit, serta biaya peminjaman.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-box">
                        <div class="step-number">3</div>
                        <h5 class="fw-bold mb-2">Verifikasi Dinas</h5>
                        <p class="text-muted small">
                            Laporan langsung masuk ke panel pengawas Dinas Pertanian Kabupaten Banyuwangi untuk diverifikasi dan dijadikan acuan evaluasi pemanfaatan bantuan.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Modal QR Code Scanner -->
    <div class="modal fade" id="qrCodeModal" tabindex="-1" aria-labelledby="qrCodeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold" id="qrCodeModalLabel">
                        <i class="fas fa-qrcode text-success me-2"></i> QR Code Form Laporan Alsintan
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <p class="text-muted small mb-3">
                        Arahkan kamera smartphone atau aplikasi pemindai QR Code untuk langsung membuka form laporan pemanfaatan alsintan:
                    </p>
                    
                    <!-- QR Code Image Generator -->
                    <div class="d-inline-block p-3 bg-white border rounded-3 shadow-sm mb-3">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data={{ urlencode(url('/laporanalsintan')) }}&margin=10" 
                             alt="QR Code Laporan Alsintan" 
                             class="img-fluid" 
                             style="width: 220px; height: 220px;">
                    </div>

                    <div class="input-group mb-2">
                        <input type="text" class="form-control text-center font-monospace small bg-light" id="inputFormUrl" value="{{ url('/laporanalsintan') }}" readonly>
                        <button class="btn btn-success" type="button" id="btnCopyUrl" onclick="copyFormLink()">
                            <i class="fas fa-copy me-1"></i> Salin
                        </button>
                    </div>
                    <small class="text-muted d-block">Cocok diproyeksikan pada layar proyektor saat sosialisasi bersama kelompok tani.</small>
                </div>
                <div class="modal-footer border-top-0 pt-0 justify-content-center">
                    <button type="button" class="btn btn-secondary btn-sm px-4 rounded-pill" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 6. Footer Resmi Pemerintah Daerah -->
    <footer class="main-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="/images/logo-banyuwangi.png" alt="Logo Pemkab Banyuwangi" style="height: 48px; width: auto;">
                        <div>
                            <h6 class="text-white fw-bold mb-0">PEMERINTAH KABUPATEN BANYUWANGI</h6>
                            <span class="text-success small fw-semibold">DINAS PERTANIAN DAN PANGAN</span>
                        </div>
                    </div>
                    <p class="small text-slate-400 mb-2">
                        Jl. Jaksa Agung Suprapto No. 80, Penganjuran, Mojopanggung, Kec. Giri, Kabupaten Banyuwangi, Jawa Timur 68425
                    </p>
                    <p class="small text-slate-400 mb-0">
                        <i class="fas fa-envelope me-2 text-success"></i> dispertabanyuwangi@gmail.com &bull; 
                        <a href="https://www.instagram.com/dispertabwi/" target="_blank" class="text-decoration-none text-light ms-1">
                            <i class="fab fa-instagram me-1 text-danger"></i> @dispertabwi
                        </a>
                    </p>
                </div>

                <div class="col-lg-4">
                    <h6 class="footer-title"><i class="fas fa-shield-alt text-warning me-2"></i> Maklumat Kepatuhan Privasi Data</h6>
                    <p class="small text-slate-400 mb-0" style="line-height: 1.6;">
                        Portal SINORMATANI dikelola sesuai ketentuan <strong>UU No. 27 Tahun 2022 tentang Perlindungan Data Pribadi (UU PDP)</strong>. Data diperuntukkan bagi perumusan kebijakan dinas dan pengawasan internal yang sah.
                    </p>
                </div>

                <div class="col-lg-3">
                    <h6 class="footer-title"><i class="fas fa-link text-success me-2"></i> Tautan Layanan</h6>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-2">
                            <a href="{{ route('alsintan.public.create') }}" class="text-decoration-none text-light">
                                <i class="fas fa-chevron-right text-success me-1"></i> Form Laporan Alsintan
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="{{ route('auth.login') }}" class="text-decoration-none text-light">
                                <i class="fas fa-chevron-right text-success me-1"></i> Login Portal Monitoring
                            </a>
                        </li>
                        <li class="mb-2">
                            <a href="https://www.instagram.com/dispertabwi/" target="_blank" class="text-decoration-none text-light">
                                <i class="fab fa-instagram text-danger me-1"></i> Instagram Disperta Bwi
                            </a>
                        </li>
                        <li>
                            <a href="https://banyuwangikab.go.id" target="_blank" class="text-decoration-none text-light">
                                <i class="fas fa-chevron-right text-success me-1"></i> Portal Banyuwangi Kab
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <hr class="footer-divider">

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-slate-400">
                <div>
                    &copy; {{ date('Y') }} Dinas Pertanian dan Pangan Kabupaten Banyuwangi. Hak Cipta Dilindungi Undang-Undang.
                </div>
                <div class="mt-2 mt-md-0">
                    SINORMATANI &bull; v2.0 Banyuwangi
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        function copyFormLink() {
            const urlInput = document.getElementById('inputFormUrl');
            urlInput.select();
            urlInput.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(urlInput.value).then(function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Tautan Berhasil Disalin!',
                    text: 'Link form laporan alsintan siap dibagikan ke WhatsApp atau media komunikasi Poktan/PPL.',
                    timer: 2500,
                    showConfirmButton: false
                });
            }).catch(function() {
                document.execCommand('copy');
                alert('Tautan form berhasil disalin: ' + urlInput.value);
            });
        }
    </script>
</body>
</html>
