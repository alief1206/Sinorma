<!-- Main Sidebar -->
<aside class="main-sidebar col-12 col-md-3 col-lg-2 px-0 bg-white">
    <div class="sidebar-brand-wrapper border-bottom bg-white py-2 px-3 d-flex align-items-center justify-content-between position-relative">
        <a class="navbar-brand m-0" href="{{ url('dashboard') }}" style="display: flex; align-items: center;">
            <img id="main-logo" class="d-inline-block align-top" style="max-width: 130px; height: auto;" src="{{ url('assets/images/logo-sinorma.png') }}" alt="Sinorma Tani">
        </a>
        <!-- Tombol Tutup Sidebar ke Samping Kiri -->
        <button type="button" class="btn btn-sm btn-light border text-muted p-1 btn-toggle-sidebar" id="btn-close-sidebar" title="Tutup Menu Samping" style="line-height: 1; border-radius: 6px; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;">
            <i class="fas fa-chevron-left" style="font-size: 13px;"></i>
        </button>
    </div>

    <style>
        .main-sidebar .nav-section-header {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #94a3b8;
            padding: 14px 16px 4px;
            margin: 0;
            list-style: none;
        }
        .main-sidebar .nav-item .nav-link {
            padding: 9px 16px !important;
            font-size: 0.84rem !important;
            color: #475569 !important;
            font-weight: 600;
            border-left: 3px solid transparent;
            transition: all 0.15s ease-in-out;
            display: flex;
            align-items: center;
        }
        .main-sidebar .nav-item .nav-link > span:not(.sidebar-badge-pill) {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 1 1 auto;
            min-width: 0;
        }
        .main-sidebar .nav-item .nav-link i {
            font-size: 19px;
            margin-right: 10px;
            color: #64748b;
            transition: color 0.15s ease;
            flex-shrink: 0;
        }
        .main-sidebar .nav-item .nav-link:hover {
            color: #0d9488 !important;
            background-color: #f8fafc;
        }
        .main-sidebar .nav-item .nav-link:hover i {
            color: #0d9488;
        }
        .main-sidebar .nav-item .nav-link.active {
            color: #0d9488 !important;
            background: linear-gradient(90deg, #f0fdfa 0%, #ffffff 100%) !important;
            border-left-color: #0d9488 !important;
            font-weight: 700 !important;
        }
        .main-sidebar .nav-item .nav-link.active i {
            color: #0d9488 !important;
        }
        .sidebar-badge-pill {
            font-size: 9px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
            margin-left: 8px;
            text-transform: uppercase;
            flex-shrink: 0;
            white-space: nowrap;
        }
    </style>

    <div class="nav-wrapper">
        @if (isset($user) && $user && ($user->role ?? null) == '1')
        <ul class="nav flex-column mb-4">
            <!-- GROUP 1: OVERVIEW -->
            <li class="nav-section-header">Utama</li>
            <li class="nav-item">
                <a class="nav-link {{ (request()->segment(2) == 'index' || empty(request()->segment(2))) ? 'active' : '' }}" href="{{ url('dashboard') }}">
                    <i class="material-icons">space_dashboard</i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/ai-spatial-copilot*') ? 'active' : '' }}" href="{{ route('dashboard.ai-copilot.index') }}" title="Analisis Kebijakan Spasial AI">
                    <i class="material-icons" style="color: #6366f1;">psychology</i>
                    <span>Analisis Kebijakan</span>
                    <span class="sidebar-badge-pill" style="background: #e0e7ff; color: #4338ca;">AI</span>
                </a>
            </li>

            <!-- GROUP 2: DATA & KELEMBAGAAN PERTANIAN -->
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

            <!-- GROUP: PRODUKSI & KOMODITAS PERTANIAN -->
            <li class="nav-section-header">Produksi &amp; Komoditas Pertanian</li>
            <li class="nav-item">
                <a class="nav-link {{ (Request::is('dashboard/ltt*') || Request::is('dashboard/kalender-tanam*')) ? 'active' : '' }}" href="{{ route('dashboard.ltt.index') }}">
                    <i class="material-icons">grass</i>
                    <span>Luas Tambah Tanam (LTT)</span>
                    <span class="sidebar-badge-pill badge-soft-success">3 Tab</span>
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
                    <span class="sidebar-badge-pill badge-soft-warning">EWS</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/spatial-suitability*') ? 'active' : '' }}" href="{{ route('dashboard.spatial-suitability.index') }}">
                    <i class="material-icons">terrain</i>
                    <span>Kesesuaian Lahan &amp; Spasial</span>
                    <span class="sidebar-badge-pill badge-soft-info">GIS</span>
                </a>
            </li>

            <!-- GROUP 3: MONITORING & EVALUASI -->
            <li class="nav-section-header">Monitoring &amp; Audit</li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/laporan-alsintan*') ? 'active' : '' }}" href="{{ url('dashboard/laporan-alsintan') }}">
                    <i class="material-icons">build_circle</i>
                    <span>Laporan Alsintan</span>
                    <span class="sidebar-badge-pill badge-soft-success">Form</span>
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
                    <span class="sidebar-badge-pill badge-soft-warning">Audit</span>
                </a>
            </li>

            <!-- GROUP 4: SISTEM & MASTER -->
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
            <li class="nav-section-header">Utama &amp; Kebijakan</li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/ai-spatial-copilot*') ? 'active' : '' }}" href="{{ route('dashboard.ai-copilot.index') }}" title="Analisis Kebijakan Spasial AI">
                    <i class="material-icons" style="color: #6366f1;">psychology</i>
                    <span>Analisis Kebijakan</span>
                    <span class="sidebar-badge-pill" style="background: #e0e7ff; color: #4338ca;">AI</span>
                </a>
            </li>
            <li class="nav-section-header">Basis Data Wilayah</li>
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

            <!-- GROUP: PRODUKSI & KOMODITAS PERTANIAN -->
            <li class="nav-section-header">Produksi &amp; Komoditas Pertanian</li>
            <li class="nav-item">
                <a class="nav-link {{ (Request::is('dashboard/ltt*') || Request::is('dashboard/kalender-tanam*')) ? 'active' : '' }}" href="{{ route('dashboard.ltt.index') }}">
                    <i class="material-icons">grass</i>
                    <span>Luas Tambah Tanam (LTT)</span>
                    <span class="sidebar-badge-pill badge-soft-success">3 Tab</span>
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
                    <span class="sidebar-badge-pill badge-soft-warning">EWS</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/spatial-suitability*') ? 'active' : '' }}" href="{{ route('dashboard.spatial-suitability.index') }}">
                    <i class="material-icons">terrain</i>
                    <span>Kesesuaian Lahan &amp; Spasial</span>
                    <span class="sidebar-badge-pill badge-soft-info">GIS</span>
                </a>
            </li>

            <li class="nav-section-header">Monitoring Lapang</li>
            <li class="nav-item">
                <a class="nav-link {{ Request::is('dashboard/laporan-alsintan*') ? 'active' : '' }}" href="{{ url('dashboard/laporan-alsintan') }}">
                    <i class="material-icons">build_circle</i>
                    <span>Laporan Alsintan</span>
                    <span class="sidebar-badge-pill badge-soft-success">Form</span>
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
                    <span class="sidebar-badge-pill badge-soft-warning">Audit</span>
                </a>
            </li>

            <li class="nav-section-header">Akun</li>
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
    </div>
</aside>
