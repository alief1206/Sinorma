<!-- Main Sidebar -->
<aside class="main-sidebar col-12 col-md-3 col-lg-2 px-0 sidebar-sinorma-dark">
    <!-- Brand Wrapper Tanpa Kotak Terpisah (Seamless di Atas Background Hijau Tua) -->
    <div class="sidebar-brand-wrapper py-3 px-3 d-flex align-items-center justify-content-between position-relative">
        <a class="navbar-brand m-0 p-0 d-flex align-items-center" href="{{ url('dashboard') }}" style="text-decoration: none;">
            <img id="main-logo" class="d-inline-block align-top" style="max-width: 142px; height: auto;" src="{{ url('assets/images/logo-sinorma.png') }}" alt="Sinorma Tani">
        </a>
        <!-- Tombol Tutup Sidebar ke Samping Kiri -->
        <button type="button" class="btn btn-sm btn-close-custom p-1 btn-toggle-sidebar" id="btn-close-sidebar" title="Tutup Menu Samping">
            <i class="fas fa-chevron-left"></i>
        </button>
    </div>

    <style>
        /* ════════════════════════════════════════════════════
           SIDEBAR THEME: HIJAU TUA / GELAP (LEBAR 280px BERSIH & PROPORSIONAL)
           ════════════════════════════════════════════════════ */
        .main-sidebar,
        aside.main-sidebar,
        .sidebar-sinorma-dark {
            background-color: #064e3b !important;
            background: #064e3b !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
            box-shadow: 2px 0 16px rgba(0, 0, 0, 0.2) !important;
        }

        @media (min-width: 768px) {
            .main-sidebar,
            aside.main-sidebar,
            .sidebar-sinorma-dark {
                width: 280px !important;
                min-width: 280px !important;
                max-width: 280px !important;
                flex: 0 0 280px !important;
            }
        }

        /* Hilangkan kotak/card putih pada logo - Seamless di atas background hijau tua */
        .sidebar-brand-wrapper {
            background-color: transparent !important;
            background: transparent !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
            min-height: 65px;
            padding: 16px 20px !important;
        }
        .sidebar-brand-wrapper .navbar-brand {
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .btn-close-custom {
            background: rgba(255, 255, 255, 0.12) !important;
            border: 1px solid rgba(255, 255, 255, 0.18) !important;
            color: #ffffff !important;
            line-height: 1;
            border-radius: 6px;
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .btn-close-custom:hover {
            background: rgba(255, 255, 255, 0.25) !important;
            color: #facc15 !important;
            border-color: rgba(255, 255, 255, 0.3) !important;
        }

        /* TIPOGRAFI BAGIAN MENU (UPPERCASE TRACKING BERSIH & RAPI) */
        .main-sidebar .nav-section-header {
            font-size: 10px !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 1.2px !important;
            color: #6ee7b7 !important; /* Soft mint green */
            padding: 18px 16px 6px !important;
            margin: 0 !important;
            list-style: none !important;
            background: transparent !important;
            border: none !important;
            opacity: 0.88 !important;
            white-space: nowrap !important;
        }

        /* OVERRIDE SHARDS DASHBOARD: Hilangkan kotak putih pada li / nav-item */
        .main-sidebar .nav,
        .main-sidebar .nav .nav-item,
        .main-sidebar .nav-item {
            background: transparent !important;
            background-color: transparent !important;
            box-shadow: none !important;
            border: none !important;
        }
        .main-sidebar .nav .nav-item:hover,
        .main-sidebar .nav-item:hover,
        .main-sidebar .nav .nav-item.active,
        .main-sidebar .nav-item.active {
            background: transparent !important;
            background-color: transparent !important;
            box-shadow: none !important;
        }

        /* ════════════════════════════════════════════════════
           SIDEBAR NAV WRAPPER: BEBAS SCROLL HORIZONTAL
           ════════════════════════════════════════════════════ */
        .main-sidebar .nav-wrapper,
        .sidebar-nav-scroll-wrapper {
            overflow-x: hidden !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch !important;
            height: calc(100vh - 65px) !important;
            max-height: calc(100vh - 65px) !important;
            padding-bottom: 1.2rem !important;
            scrollbar-width: thin !important;
            scrollbar-color: rgba(52, 211, 153, 0.45) rgba(0, 0, 0, 0.2) !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
            width: 100% !important;
        }

        .main-sidebar .nav-wrapper::-webkit-scrollbar,
        .sidebar-nav-scroll-wrapper::-webkit-scrollbar {
            width: 5px !important;
            height: 5px !important;
        }

        .main-sidebar .nav-wrapper::-webkit-scrollbar-track,
        .sidebar-nav-scroll-wrapper::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.18) !important;
            border-radius: 4px !important;
        }

        .main-sidebar .nav-wrapper::-webkit-scrollbar-thumb,
        .sidebar-nav-scroll-wrapper::-webkit-scrollbar-thumb {
            background: rgba(52, 211, 153, 0.4) !important;
            border-radius: 4px !important;
        }

        .main-sidebar .nav-wrapper::-webkit-scrollbar-thumb:hover,
        .sidebar-nav-scroll-wrapper::-webkit-scrollbar-thumb:hover {
            background: rgba(52, 211, 153, 0.8) !important;
        }

        /* Pastikan ul.nav memenuhi lebar 280px secara rapi */
        .main-sidebar .nav {
            width: 100% !important;
            min-width: 100% !important;
            display: flex !important;
            flex-direction: column !important;
            padding: 0 8px !important;
        }

        .main-sidebar .nav .nav-item {
            width: 100% !important;
            min-width: 100% !important;
        }

        /* ════════════════════════════════════════════════════
           NAV LINK ITEM: ROUNDED PILL CONTAINER (1 BARIS PENUH TANPA POTONG)
           ════════════════════════════════════════════════════ */
        .main-sidebar .nav .nav-item .nav-link,
        .main-sidebar .nav-item .nav-link {
            padding: 8px 10px !important;
            margin: 2px 0 !important;
            font-size: 0.815rem !important;
            color: #e2e8f0 !important;
            font-weight: 500;
            border-radius: 12px !important; /* rounded-xl */
            border: 1px solid transparent !important;
            background: transparent !important;
            background-color: transparent !important;
            box-shadow: none !important;
            transition: all 0.2s ease-in-out;
            display: flex !important;
            align-items: center !important;
            white-space: nowrap !important;
            width: 100% !important;
            min-width: 100% !important;
            outline: none !important;
        }
        .main-sidebar .nav .nav-item .nav-link span,
        .main-sidebar .nav-item .nav-link span {
            white-space: nowrap !important;
            flex-shrink: 0 !important;
        }
        .main-sidebar .nav .nav-item .nav-link i,
        .main-sidebar .nav-item .nav-link i {
            font-size: 18px;
            margin-right: 8px;
            color: #a7f3d0 !important;
            transition: all 0.2s ease;
            flex-shrink: 0 !important;
        }

        /* Hover Link - Latar transparan putih tipis */
        .main-sidebar .nav .nav-item .nav-link:hover,
        .main-sidebar .nav-item .nav-link:hover {
            color: #ffffff !important;
            background-color: rgba(255, 255, 255, 0.1) !important;
            background: rgba(255, 255, 255, 0.1) !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
            border-radius: 12px !important;
        }
        .main-sidebar .nav .nav-item .nav-link:hover i,
        .main-sidebar .nav-item .nav-link:hover i {
            color: #34d399 !important;
        }

        /* Active / Click State: Kontainer Tombol Rounded Pill (rounded-xl / rounded-2xl) Aksen Hijau Kontras & Elegan */
        .main-sidebar .nav .nav-item .nav-link.active,
        .main-sidebar .nav-item .nav-link.active,
        .main-sidebar .nav .nav-item .nav-link:active,
        .main-sidebar .nav-item .nav-link:active,
        .main-sidebar .nav .nav-item .nav-link:focus,
        .main-sidebar .nav-item .nav-link:focus,
        .main-sidebar .nav .nav-item.active > .nav-link,
        .main-sidebar .nav-item.active > .nav-link {
            color: #ffffff !important;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
            background-color: #10b981 !important;
            font-weight: 700 !important;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.42), 0 2px 6px rgba(0, 0, 0, 0.15) !important;
            border-radius: 14px !important; /* rounded-xl pill container */
            border: 1px solid rgba(255, 255, 255, 0.22) !important;
            transform: translateY(-1px);
        }
        .main-sidebar .nav .nav-item .nav-link.active i,
        .main-sidebar .nav-item .nav-link.active i,
        .main-sidebar .nav .nav-item .nav-link:active i,
        .main-sidebar .nav-item .nav-link:active i,
        .main-sidebar .nav .nav-item .nav-link:focus i,
        .main-sidebar .nav-item .nav-link:focus i,
        .main-sidebar .nav .nav-item.active > .nav-link i,
        .main-sidebar .nav-item.active > .nav-link i {
            color: #ffffff !important;
        }

        /* Badge Pills Samping (Rata Kanan Rapi di Ujung Tombol Pill) */
        .sidebar-badge-pill {
            font-size: 8.5px !important;
            font-weight: 800 !important;
            padding: 2px 6px !important;
            border-radius: 6px !important;
            margin-left: auto !important;
            text-transform: uppercase !important;
            letter-spacing: 0.3px !important;
            flex-shrink: 0 !important;
            line-height: 1.25 !important;
        }
        .sidebar-badge-gold {
            background-color: #f59e0b !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
        }
        .sidebar-badge-emerald {
            background-color: #10b981 !important;
            color: #ffffff !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
        }

        /* ════════════════════════════════════════════════════
           KARTU BANTUAN DI BAGIAN BAWAH SIDEBAR (BOTTOM SUPPORT CARD)
           ════════════════════════════════════════════════════ */
        .sidebar-support-container {
            margin-top: auto !important;
            padding: 12px 10px 18px !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        .sidebar-support-card {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.14) !important;
            border-radius: 14px !important; /* rounded-xl */
            padding: 12px 14px !important;
            display: flex !important;
            align-items: center !important;
            transition: all 0.22s ease-in-out !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.16) !important;
            cursor: pointer;
            text-decoration: none !important;
            width: 100% !important;
        }
        .sidebar-support-card:hover {
            background: rgba(255, 255, 255, 0.14) !important;
            border-color: rgba(52, 211, 153, 0.4) !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22) !important;
        }
        .support-icon-bubble {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.35);
            flex-shrink: 0;
            margin-right: 11px;
        }
        .support-icon-bubble i {
            font-size: 19px;
            color: #ffffff !important;
        }
        .support-text-content {
            line-height: 1.25;
            overflow: hidden;
            text-align: left;
        }
        .support-title {
            font-size: 12px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.2px;
            white-space: nowrap;
        }
        .support-subtitle {
            font-size: 10.5px;
            color: #a7f3d0 !important; /* Soft mint green */
            font-weight: 500;

            white-space: nowrap;
        }
    </style>

    <div class="nav-wrapper sidebar-nav-scroll-wrapper">
        @if (isset($user) && $user && ($user->role ?? null) == '1')
        <ul class="nav flex-column mb-4">
            <!-- GROUP 1: UTAMA -->
            <li class="nav-section-header">Utama</li>
            <li class="nav-item">
                <a class="nav-link {{ (request()->segment(2) == 'index' || empty(request()->segment(2))) ? 'active' : '' }}" href="{{ url('dashboard') }}">
                    <i class="material-icons">space_dashboard</i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/ai-spatial-copilot*') ? 'active' : '' }}" href="{{ route('dashboard.ai-copilot.index') }}" title="Analisis Kebijakan Spasial AI">
                    <i class="material-icons" style="color: #6ee7b7;">psychology</i>
                    <span>Analisis Kebijakan</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">AI</span>
                </a>
            </li>

            <!-- GROUP 2: BASIS DATA PETANI -->
            <li class="nav-section-header">Basis Data Petani</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'farmers' ? 'active' : '' }}" href="{{ route('dashboard.farmers') }}">
                    <i class="material-icons">people_alt</i>
                    <span>Data Petani</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'farmer-groups' ? 'active' : '' }}" href="{{ route('dashboard.farmer_groups') }}">
                    <i class="material-icons">group_work</i>
                    <span>Kelompok Tani</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'data-support' ? 'active' : '' }}" href="{{ route('dashboard.data-support') }}">
                    <i class="material-icons">volunteer_activism</i>
                    <span>Data Bantuan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/kantor-pelayanan*') ? 'active' : '' }}" href="{{ route('dashboard.service-offices.index') }}" title="Kantor Pelayanan: Balai Penyuluhan Pertanian (BPP), Puskeswan & RPH">
                    <i class="material-icons">corporate_fare</i>
                    <span>Kantor Pelayanan</span>
                    <span class="sidebar-badge-pill" style="background: #e0e7ff; color: #3730a3;">BPP</span>
                </a>
            </li>

            <!-- GROUP 3: PRODUKSI & KOMODITAS -->
            <li class="nav-section-header">Produksi &amp; Komoditas</li>
            <li class="nav-item">
                <a class="nav-link {{ (Request::is('dashboard/ltt*') || Request::is('dashboard/kalender-tanam*')) ? 'active' : '' }}" href="{{ route('dashboard.ltt.index') }}">
                    <i class="material-icons">grass</i>
                    <span>Luas Tambah Tanam (LTT)</span>

                    <span class="sidebar-badge-pill sidebar-badge-emerald">LTT</span>

                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/crop-distribution*') ? 'active' : '' }}" href="{{ route('dashboard.crop-distribution.index') }}" title="Sebaran Komoditas Padi vs Hortikultura (NDVI &amp; LSWI 2020-2026)">
                    <i class="material-icons" style="color: #10b981;">pie_chart</i>
                    <span>Sebaran Tanaman (NDVI)</span>
                    <span class="sidebar-badge-pill" style="background: #d1fae5; color: #047857;">Satelit</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/opt-reports*') ? 'active' : '' }}" href="{{ route('dashboard.opt.index') }}">
                    <i class="material-icons">health_and_safety</i>
                    <span>Pengendalian OPT &amp; EWS</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">EWS</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/spatial-suitability*') ? 'active' : '' }}" href="{{ route('dashboard.spatial-suitability.index') }}">
                    <i class="material-icons">terrain</i>
                    <span>Kesesuaian Lahan &amp; Spasial</span>
                    <span class="sidebar-badge-pill badge-soft-info">GIS</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/commodity-prices*') ? 'active' : '' }}" href="{{ route('dashboard.commodity-prices.index') }}" title="Tren Harga Komoditas Pangan & Pupuk 5 Tahun (SISKAPERBAPO)">
                    <i class="material-icons" style="color: #fbbf24;">trending_up</i>
                    <span>Tren Harga &amp; Pupuk</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">5 Thn</span>
                </a>
            </li>

            <!-- GROUP 4: MONITORING & AUDIT -->
            <li class="nav-section-header">Monitoring &amp; Audit</li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/laporan-alsintan*') ? 'active' : '' }}" href="{{ url('dashboard/laporan-alsintan') }}">
                    <i class="material-icons">build_circle</i>
                    <span>Laporan Alsintan</span>
                    <span class="sidebar-badge-pill sidebar-badge-emerald">Form</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/drone-alsintan*') ? 'active' : '' }}" href="{{ url('dashboard/drone-alsintan') }}">
                    <i class="material-icons">flight_takeoff</i>
                    <span>Armada Drone &amp; Peta</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">Drone</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/fertilizer*') ? 'active' : '' }}" href="{{ route('dashboard.fertilizer.index') }}" title="Monitoring Usulan e-RDKK & Realisasi Penebusan Pupuk Subsidi">
                    <i class="material-icons" style="color: #059669;">inventory_2</i>
                    <span>Pupuk Bersubsidi</span>
                    <span class="sidebar-badge-pill" style="background: #d1fae5; color: #065f46;">e-RDKK</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'dtsen-kemiskinan' ? 'active' : '' }}" href="{{ route('dashboard.dtsen-kemiskinan') }}">
                    <i class="material-icons">verified_user</i>
                    <span>DTSEN Kemiskinan</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">Audit</span>
                </a>
            </li>

            <!-- GROUP 5: PENGATURAN -->
            <li class="nav-section-header">Pengaturan</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'data-programs' ? 'active' : '' }}" href="{{ route('dashboard.data-programs') }}">
                    <i class="material-icons">category</i>
                    <span>Data Program</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'data-employee' ? 'active' : '' }}" href="{{ route('dashboard.data-employee') }}">
                    <i class="material-icons">badge</i>
                    <span>Data Pegawai</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'profile' ? 'active' : '' }}" href="{{ route('dashboard.profile') }}">
                    <i class="material-icons">account_circle</i>
                    <span>Profil Saya</span>
                </a>
            </li>

            <!-- GROUP 5: INFORMASI & DOKUMENTASI SISTEM -->
            <li class="nav-section-header">Dokumentasi &amp; Sistem</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'about' ? 'active' : '' }}" href="{{ route('dashboard.about') }}" title="Tentang Sistem, Sumber Data, Basis Data &amp; Metodologi">
                    <i class="material-icons" style="color: #0284c7;">info</i>
                    <span>Tentang Sistem</span>
                    <span class="sidebar-badge-pill" style="background: #e0f2fe; color: #0369a1;">About</span>
                </a>
            </li>
        </ul>
        @else
        <!-- MENU UNTUK PETUGAS KECAMATAN (ROLE 2) -->
        <ul class="nav flex-column mb-4">
            <!-- GROUP 1: UTAMA -->
            <li class="nav-section-header">Utama</li>
            <li class="nav-item">
                <a class="nav-link {{ (request()->segment(2) == 'index' || empty(request()->segment(2))) ? 'active' : '' }}" href="{{ url('dashboard') }}">
                    <i class="material-icons">space_dashboard</i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/ai-spatial-copilot*') ? 'active' : '' }}" href="{{ route('dashboard.ai-copilot.index') }}" title="Analisis Kebijakan Spasial AI">
                    <i class="material-icons" style="color: #6ee7b7;">psychology</i>
                    <span>Analisis Kebijakan</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">AI</span>
                </a>
            </li>

            <!-- GROUP 2: BASIS DATA PETANI -->
            <li class="nav-section-header">Basis Data Petani</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'farmers' ? 'active' : '' }}" href="{{ route('dashboard.farmers') }}">
                    <i class="material-icons">people_alt</i>
                    <span>Data Petani</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'farmer-groups' ? 'active' : '' }}" href="{{ route('dashboard.farmer_groups') }}">
                    <i class="material-icons">group_work</i>
                    <span>Kelompok Tani</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'data-support' ? 'active' : '' }}" href="{{ route('dashboard.data-support') }}">
                    <i class="material-icons">volunteer_activism</i>
                    <span>Data Bantuan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/kantor-pelayanan*') ? 'active' : '' }}" href="{{ route('dashboard.service-offices.index') }}" title="Kantor Pelayanan: Balai Penyuluhan Pertanian (BPP), Puskeswan & RPH">
                    <i class="material-icons">corporate_fare</i>
                    <span>Kantor Pelayanan</span>
                    <span class="sidebar-badge-pill" style="background: #e0e7ff; color: #3730a3;">BPP</span>
                </a>
            </li>

            <!-- GROUP 3: PRODUKSI & KOMODITAS -->
            <li class="nav-section-header">Produksi &amp; Komoditas</li>
            <li class="nav-item">
                <a class="nav-link {{ (Request::is('dashboard/ltt*') || Request::is('dashboard/kalender-tanam*')) ? 'active' : '' }}" href="{{ route('dashboard.ltt.index') }}">
                    <i class="material-icons">grass</i>
                    <span>Luas Tambah Tanam (LTT)</span>

                    <span class="sidebar-badge-pill sidebar-badge-emerald">LTT</span>

                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/crop-distribution*') ? 'active' : '' }}" href="{{ route('dashboard.crop-distribution.index') }}" title="Sebaran Komoditas Padi vs Hortikultura (NDVI &amp; LSWI 2020-2026)">
                    <i class="material-icons" style="color: #10b981;">pie_chart</i>
                    <span>Sebaran Tanaman (NDVI)</span>
                    <span class="sidebar-badge-pill" style="background: #d1fae5; color: #047857;">Satelit</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/opt-reports*') ? 'active' : '' }}" href="{{ route('dashboard.opt.index') }}">
                    <i class="material-icons">health_and_safety</i>
                    <span>Pengendalian OPT &amp; EWS</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">EWS</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/spatial-suitability*') ? 'active' : '' }}" href="{{ route('dashboard.spatial-suitability.index') }}">
                    <i class="material-icons">terrain</i>
                    <span>Kesesuaian Lahan &amp; Spasial</span>
                    <span class="sidebar-badge-pill badge-soft-info">GIS</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/commodity-prices*') ? 'active' : '' }}" href="{{ route('dashboard.commodity-prices.index') }}" title="Tren Harga Komoditas Pangan & Pupuk 5 Tahun (SISKAPERBAPO)">
                    <i class="material-icons" style="color: #fbbf24;">trending_up</i>
                    <span>Tren Harga &amp; Pupuk</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">5 Thn</span>
                </a>
            </li>

            <!-- GROUP 4: MONITORING & AUDIT -->
            <li class="nav-section-header">Monitoring &amp; Audit</li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/laporan-alsintan*') ? 'active' : '' }}" href="{{ url('dashboard/laporan-alsintan') }}">
                    <i class="material-icons">build_circle</i>
                    <span>Laporan Alsintan</span>
                    <span class="sidebar-badge-pill sidebar-badge-emerald">Form</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/drone-alsintan*') ? 'active' : '' }}" href="{{ url('dashboard/drone-alsintan') }}">
                    <i class="material-icons">flight_takeoff</i>
                    <span>Armada Drone &amp; Peta</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">Drone</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/fertilizer*') ? 'active' : '' }}" href="{{ route('dashboard.fertilizer.index') }}" title="Monitoring Usulan e-RDKK & Realisasi Penebusan Pupuk Subsidi">
                    <i class="material-icons" style="color: #059669;">inventory_2</i>
                    <span>Pupuk Bersubsidi</span>
                    <span class="sidebar-badge-pill" style="background: #d1fae5; color: #065f46;">e-RDKK</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'dtsen-kemiskinan' ? 'active' : '' }}" href="{{ route('dashboard.dtsen-kemiskinan') }}">
                    <i class="material-icons">verified_user</i>
                    <span>DTSEN Kemiskinan</span>
                    <span class="sidebar-badge-pill sidebar-badge-gold">Audit</span>
                </a>
            </li>

            <!-- GROUP 5: PENGATURAN -->
            <li class="nav-section-header">Pengaturan</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'profile' ? 'active' : '' }}" href="{{ route('dashboard.profile') }}">
                    <i class="material-icons">account_circle</i>
                    <span>Profil Saya</span>
                </a>
            </li>

            <!-- GROUP 5: INFORMASI & DOKUMENTASI SISTEM -->
            <li class="nav-section-header">Dokumentasi &amp; Sistem</li>
            <li class="nav-item">
                <a class="nav-link {{ request()->segment(2) == 'about' ? 'active' : '' }}" href="{{ route('dashboard.about') }}" title="Tentang Sistem, Sumber Data, Basis Data &amp; Metodologi">
                    <i class="material-icons" style="color: #0284c7;">info</i>
                    <span>Tentang Sistem</span>
                    <span class="sidebar-badge-pill" style="background: #e0f2fe; color: #0369a1;">About</span>
                </a>
            </li>
        </ul>
        @endif

        <!-- Boks Kartu Bantuan di Bagian Paling Bawah (Bottom Support Card) -->
        <div class="sidebar-support-container">
            <div class="sidebar-support-card d-flex align-items-center" onclick="if(typeof Swal !== 'undefined'){ Swal.fire({ title: 'Bantuan Teknis SINORMATANI', text: 'Untuk bantuan teknis & super admin, hubungi Dinas Pertanian Banyuwangi di email: admin@sinorma.banyuwangikab.go.id', icon: 'info', confirmButtonColor: '#059669' }); } else { alert('Hubungi Super Admin di admin@sinorma.banyuwangikab.go.id'); }" title="Bantuan Teknis & Super Admin">
                <div class="support-icon-bubble">
                    <i class="material-icons">headset_mic</i>
                </div>
                <div class="support-text-content">
                    <div class="support-title">Butuh Bantuan?</div>
                    <div class="support-subtitle">Hubungi Super Admin</div>
                </div>
            </div>
        </div>
    </div>
</aside>
