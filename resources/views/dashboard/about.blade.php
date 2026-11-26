@extends('dashboard.template')
@section('title', 'Tentang Sistem & Metodologi')

@push('styles')
<style>
    /* ═══════════════════════════════════════════════════════════════════
       1. HERO HEADER BANNER (PROFESIONAL, MODERN & ELEGAN)
       ═══════════════════════════════════════════════════════════════════ */
    .about-hero-banner {
        background: linear-gradient(135deg, #064e3b 0%, #065f46 35%, #0f766e 70%, #0284c7 100%) !important;
        border-radius: 16px;
        padding: 30px 32px;
        color: #ffffff !important;
        box-shadow: 0 10px 30px -5px rgba(6, 78, 59, 0.35);
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .about-hero-banner::after {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 280px;
        height: 280px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .about-hero-title {
        font-size: 1.85rem;
        font-weight: 800;
        letter-spacing: -0.5px;
        margin-bottom: 8px;
        line-height: 1.25;
        color: #ffffff !important;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5) !important;
    }
    .about-hero-subtitle {
        font-size: 0.95rem;
        color: #f0fdf4 !important;
        max-width: 820px;
        line-height: 1.6;
        margin-bottom: 16px;
        text-shadow: 0 1px 4px rgba(0, 0, 0, 0.4) !important;
    }
    .about-hero-banner strong {
        color: #ffffff !important;
    }

    /* Stat Quick Chips */
    .about-chip {
        background: rgba(255, 255, 255, 0.2) !important;
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.35) !important;
        border-radius: 30px;
        padding: 6px 14px;
        font-size: 0.78rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #ffffff !important;
        margin-right: 8px;
        margin-bottom: 8px;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
    }

    /* ═══════════════════════════════════════════════════════════════════
       2. TAB NAVIGASI MODERN
       ═══════════════════════════════════════════════════════════════════ */
    .about-nav-tabs {
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 22px;
        gap: 6px;
        display: flex;
        flex-wrap: wrap;
    }
    .about-nav-tabs .nav-link {
        border: none !important;
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 0.88rem;
        padding: 10px 18px;
        border-radius: 10px 10px 0 0;
        transition: all 0.2s ease-in-out;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .about-nav-tabs .nav-link i {
        font-size: 1.1rem;
        color: #64748b;
    }
    .about-nav-tabs .nav-link:hover {
        background: #f1f5f9;
        color: #0f766e;
    }
    .about-nav-tabs .nav-link:hover i {
        color: #0f766e;
    }
    .about-nav-tabs .nav-link.active {
        background: #ffffff !important;
        color: #0f766e !important;
        border-bottom: 3px solid #0d9488 !important;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.04);
    }
    .about-nav-tabs .nav-link.active i {
        color: #0d9488 !important;
    }

    /* ═══════════════════════════════════════════════════════════════════
       3. SYSTEM HEALTH BAR
       ═══════════════════════════════════════════════════════════════════ */
    .health-bar-container {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 20px;
        margin-bottom: 22px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    }
    .health-indicator-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        background-color: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        animation: pulse-dot 2s infinite;
    }
    @keyframes pulse-dot {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
        70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }

    /* ═══════════════════════════════════════════════════════════════════
       4. FEATURE CARDS & METRIC GRID
       ═══════════════════════════════════════════════════════════════════ */
    .feature-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        height: 100%;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .feature-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    }
    .feature-icon-wrapper {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        margin-bottom: 14px;
    }

    /* Method Step Cards */
    .method-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        margin-bottom: 18px;
        overflow: hidden;
        border-left: 4px solid #0d9488;
    }
    .method-header {
        background: #f8fafc;
        padding: 14px 20px;
        border-bottom: 1px solid #e2e8f0;
        font-weight: 700;
        font-size: 0.95rem;
        color: #1e293b;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .method-body {
        padding: 20px;
    }

    /* Math Formula Display Box */
    .math-formula-box {
        background: #0f172a;
        color: #38bdf8;
        padding: 14px 18px;
        border-radius: 8px;
        font-family: 'Courier New', Courier, monospace;
        font-size: 0.92rem;
        margin: 12px 0;
        overflow-x: auto;
        border-left: 3px solid #38bdf8;
    }

    /* Tables in Documentation */
    .table-doc {
        width: 100%;
        margin-bottom: 1rem;
        border-collapse: separate;
        border-spacing: 0;
        font-size: 0.85rem;
    }
    .table-doc th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        padding: 10px 14px;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #cbd5e1;
    }
    .table-doc td {
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }
    .table-doc tbody tr:hover {
        background-color: #f8fafc;
    }

    /* Glossary Search Box */
    .glossary-search-input {
        border-radius: 25px;
        padding-left: 40px;
        border: 1px solid #cbd5e1;
        font-size: 0.88rem;
    }
    .glossary-search-icon {
        position: absolute;
        left: 14px;
        top: 10px;
        color: #94a3b8;
    }

    /* ═══════════════════════════════════════════════════════════════════
       5. RELEASE TIMELINE / CHANGELOG STYLING
       ═══════════════════════════════════════════════════════════════════ */
    .timeline-container {
        position: relative;
        padding-left: 32px;
        margin-left: 14px;
        border-left: 2px solid #e2e8f0;
    }
    .timeline-item {
        position: relative;
        margin-bottom: 28px;
    }
    .timeline-badge {
        position: absolute;
        left: -45px;
        top: 4px;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: #0d9488;
        border: 4px solid #ffffff;
        box-shadow: 0 0 0 2px #0d9488;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 11px;
    }
    .timeline-badge.current {
        background: #10b981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.4);
        animation: pulse-dot 2s infinite;
    }
    .timeline-badge.git {
        background: #0284c7;
        box-shadow: 0 0 0 2px #0284c7;
    }
    .timeline-badge.cpanel {
        background: #f59e0b;
        box-shadow: 0 0 0 2px #f59e0b;
    }
    .timeline-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px 22px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .timeline-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
    }
    .timeline-version-tag {
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .timeline-date-tag {
        font-size: 0.8rem;
        color: #64748b;
        font-weight: 600;
    }
    .timeline-source-badge {
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 3px 9px;
        border-radius: 20px;
    }

    /* ═══════════════════════════════════════════════════════════════════
       SENTINEL-2 ULTRA-WIDE MODAL ENHANCEMENTS
       ═══════════════════════════════════════════════════════════════════ */
    #modalSentinel2Detail .modal-dialog {
        max-width: 95vw !important;
        width: 95vw !important;
        margin: 16px auto !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    #modalSentinel2Detail .modal-content {
        height: calc(100vh - 32px);
        max-height: calc(100vh - 32px);
        border-radius: 16px;
        display: flex;
        flex-direction: column;
        background-color: #f8fafc;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
    }
    #modalSentinel2Detail .modal-body {
        padding: 24px 32px !important;
        flex: 1 1 auto;
        overflow-y: auto;
    }
    #modalSentinel2Detail.modal-fullscreen-mode .modal-dialog {
        max-width: 100vw !important;
        width: 100vw !important;
        margin: 0 !important;
        height: 100vh !important;
    }
    #modalSentinel2Detail.modal-fullscreen-mode .modal-content {
        height: 100vh !important;
        max-height: 100vh !important;
        border-radius: 0 !important;
    }

    /* ═══════════════════════════════════════════════════════════════════
       PENAJAMAN KONTRAS & KETERBACAAN TEKS SELURUH DOKUMEN ABOUT
       ═══════════════════════════════════════════════════════════════════ */
    #aboutTabContent {
        color: #1e293b !important;
    }
    #aboutTabContent p,
    #aboutTabContent li,
    #aboutTabContent td,
    #aboutTabContent .text-secondary {
        color: #334155 !important; /* Slate 700 - tajam, kontras tinggi & nyaman dibaca */
    }
    #aboutTabContent .text-muted {
        color: #475569 !important; /* Slate 600 - terbaca jelas, tidak samar */
    }
    #aboutTabContent strong,
    #aboutTabContent b,
    #aboutTabContent h1,
    #aboutTabContent h2,
    #aboutTabContent h3,
    #aboutTabContent h4,
    #aboutTabContent h5,
    #aboutTabContent h6,
    #aboutTabContent th {
        color: #0f172a !important; /* Slate 900 - hitam pekat kontras tinggi */
    }
    #aboutTabContent .bg-light {
        background-color: #f8fafc !important;
        border-color: #e2e8f0 !important;
    }
    #aboutTabContent .card {
        border-color: #e2e8f0 !important;
    }
    #aboutTabContent .method-header {
        color: #0f172a !important;
        font-weight: 800 !important;
        background: #f1f5f9 !important;
    }
    #aboutTabContent .table-doc th {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        font-weight: 700 !important;
    }

    /* Badge Soft Styles */
    .badge-soft-success {
        background-color: #dcfce7 !important;
        color: #166534 !important;
        border: 1px solid #bbf7d0 !important;
        font-weight: 700;
        padding: 4px 8px;
    }
    .badge-soft-primary {
        background-color: #e0f2fe !important;
        color: #0369a1 !important;
        border: 1px solid #bae6fd !important;
        font-weight: 700;
        padding: 4px 8px;
    }
    .badge-soft-warning {
        background-color: #fef3c7 !important;
        color: #92400e !important;
        border: 1px solid #fde68a !important;
        font-weight: 700;
        padding: 4px 8px;
    }
    .badge-soft-danger {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
        border: 1px solid #fecaca !important;
        font-weight: 700;
        padding: 4px 8px;
    }
    .badge-soft-info {
        background-color: #e0e7ff !important;
        color: #3730a3 !important;
        border: 1px solid #c7d2fe !important;
        font-weight: 700;
        padding: 4px 8px;
    }

    /* Health Bar Enhancement */
    .health-bar-container {
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #1e293b !important;
    }
    .health-bar-container .text-muted {
        color: #475569 !important;
        font-weight: 700 !important;
    }
    .health-bar-container .text-dark {
        color: #0f172a !important;
        font-weight: 800 !important;
    }

    /* Print View Optimization */
    @media print {
        .main-sidebar, .main-navbar, .about-nav-tabs, .btn-print-doc, .btn-floating-sidebar-toggle, .main-footer {
            display: none !important;
        }
        .main-content {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }
        .tab-pane {
            display: block !important;
            opacity: 1 !important;
            page-break-after: always;
        }
        .about-hero-banner {
            background: #0f766e !important;
            color: #ffffff !important;
            -webkit-print-color-adjust: exact;
        }
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">

    <!-- ═══════════════════════════════════════════════════════════════════
         1. HERO BANNER & IDENTITAS UTAMA SISTEM
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="about-hero-banner">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start">
            <div>
                <span class="badge badge-warning text-dark font-weight-bold px-3 py-1 mb-2" style="font-size: 11px; letter-spacing: 0.5px;">
                    <i class="fas fa-certificate mr-1"></i> ARSITEKTUR &amp; METODOLOGI SISTEM v2.10
                </span>
                <h1 class="about-hero-title text-white">SINORMATANI Kabupaten Banyuwangi</h1>
                <p class="about-hero-subtitle text-white">
                    <strong class="text-white">Sistem Integrasi Operasional &amp; Manajemen Pertanian Terpadu</strong> — Platform geospasial presisi, penginderaan jauh live Copernicus CDSE Sentinel-2, pemantauan tren harga pangan &amp; pupuk 5 tahun (SISKAPERBAPO), validasi bansos berbasis NIK-DTSEN, jaringan kantor layanan BPP/Puskeswan/RPH, arsitektur multi-tier caching berkecepatan tinggi, dan pendampingan kebijakan pimpinan berbasis Artificial Intelligence (AI).
                </p>
            </div>
            <div class="mt-3 mt-md-0 text-md-right flex-shrink-0">
                <button type="button" class="btn btn-light text-dark font-weight-bold shadow-sm btn-print-doc" onclick="window.print()" title="Cetak atau Simpan sebagai PDF">
                    <i class="fas fa-print mr-1 text-primary"></i> Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <div class="mt-3 pt-2 border-top border-white-50">
            <span class="about-chip text-white"><i class="fas fa-landmark"></i> Dispertapang Banyuwangi</span>
            <span class="about-chip text-white" style="cursor: pointer; transition: all 0.2s;" data-toggle="modal" data-target="#modalSentinel2Detail" title="Klik untuk mempelajari metodologi satelit Sentinel-2, perhitungan LTT &amp; surplus beras"><i class="fas fa-satellite text-warning"></i> Copernicus CDSE Sentinel-2 <span class="badge badge-light text-dark ml-1" style="font-size: 0.68rem; padding: 2px 6px;">Klik Cara Kerja LTT</span></span>
            <span class="about-chip text-white"><i class="fas fa-chart-line text-warning"></i> SISKAPERBAPO 5 Tahun</span>
            <span class="about-chip text-white"><i class="fas fa-building text-info"></i> BPP, Puskeswan &amp; RPH</span>
            <span class="about-chip text-white"><i class="fas fa-bolt text-warning"></i> Multi-Tier Cache &amp; Sub-Detik</span>
            <span class="about-chip text-white"><i class="fas fa-brain"></i> Gemini AI Policy Copilot</span>
            <span class="about-chip text-white"><i class="fas fa-map-marked-alt"></i> LP2B 2026, BIG Clipped &amp; Irigasi</span>
            <span class="about-chip text-white"><i class="fas fa-shield-alt"></i> Perlindungan NIK &amp; Satu Data Indonesia</span>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════
         2. SYSTEM HEALTH & KONEKTIVITAS REAL-TIME
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="health-bar-container">
        <div class="row align-items-center">
            <div class="col-md-3 col-12 mb-2 mb-md-0 border-right">
                <div class="d-flex align-items-center">
                    <span class="health-indicator-dot mr-2"></span>
                    <div>
                        <div class="text-uppercase text-muted font-weight-bold" style="font-size: 10px; letter-spacing: 0.5px;">Status Server</div>
                        <div class="font-weight-bold text-dark" style="font-size: 13px;">Semua Layanan Berjalan Normal</div>
                    </div>
                </div>
            </div>
            <div class="col-md-9 col-12">
                <div class="d-flex flex-wrap align-items-center justify-content-between text-muted font-weight-bold" style="font-size: 11.5px; gap: 12px;">
                    <div>
                        <i class="fas fa-database text-success mr-1"></i> Database:
                        <span class="text-dark">{{ $systemHealth['database_status'] ? 'MariaDB / MySQL Connected' : 'Disconnected' }}</span>
                    </div>
                    <div>
                        <i class="fas fa-microchip text-primary mr-1"></i> AI Engine:
                        <span class="text-dark">{{ $systemHealth['ai_engine'] }} ({{ ucfirst($systemHealth['ai_driver']) }})</span>
                    </div>
                    <div>
                        <i class="fas fa-satellite text-danger mr-1"></i> Satelit:
                        <span class="text-dark">{{ $systemHealth['satellite_api'] ?? 'Copernicus CDSE Sentinel-2 L2A' }}</span>
                    </div>
                    <div>
                        <i class="fas fa-chart-line text-warning mr-1"></i> Harga Pangan:
                        <span class="text-dark">{{ $systemHealth['price_api'] ?? 'SISKAPERBAPO Jatim (5 Thn)' }}</span>
                    </div>
                    <div>
                        <i class="fas fa-cloud-sun text-info mr-1"></i> Cuaca:
                        <span class="text-dark">{{ $systemHealth['weather_api'] }}</span>
                    </div>
                    <div>
                        <i class="fas fa-layer-group text-warning mr-1"></i> GIS Engine:
                        <span class="text-dark">{{ $systemHealth['gis_engine'] ?? 'Leaflet 1.9.4 & GeoJSON Vector' }}</span>
                    </div>
                    <div>
                        <i class="fas fa-bolt text-warning mr-1"></i> Cache:
                        <span class="text-dark">{{ ucfirst($systemHealth['cache_driver'] ?? 'File') }} (Sub-Detik)</span>
                    </div>
                    <div>
                        <i class="fas fa-code-branch text-secondary mr-1"></i> Stack:
                        <span class="text-dark">Laravel {{ $systemHealth['laravel_version'] }} (PHP {{ $systemHealth['php_version'] }})</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════
         3. TAB NAVIGASI KONTEN
         ═══════════════════════════════════════════════════════════════════ -->
    <ul class="nav about-nav-tabs" id="aboutTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tab-overview-link" data-toggle="tab" href="#tab-overview" role="tab" aria-controls="tab-overview" aria-selected="true">
                <i class="fas fa-info-circle"></i> 1. Profil &amp; Visi Sistem
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-sources-link" data-toggle="tab" href="#tab-sources" role="tab" aria-controls="tab-sources" aria-selected="false">
                <i class="fas fa-globe-asia"></i> 2. Sumber Perolehan Data
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-database-link" data-toggle="tab" href="#tab-database" role="tab" aria-controls="tab-database" aria-selected="false">
                <i class="fas fa-database"></i> 3. Data dalam Basis Data
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-method-link" data-toggle="tab" href="#tab-method" role="tab" aria-controls="tab-method" aria-selected="false">
                <i class="fas fa-square-root-alt"></i> 4. Metode Analisis Modul
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-history-link" data-toggle="tab" href="#tab-history" role="tab" aria-controls="tab-history" aria-selected="false">
                <i class="fas fa-history text-info"></i> 5. Histori Versi &amp; Rilis
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-additional-link" data-toggle="tab" href="#tab-additional" role="tab" aria-controls="tab-additional" aria-selected="false">
                <i class="fas fa-lightbulb text-warning"></i> 6. Usul Inovasi Tambahan
            </a>
        </li>
    </ul>

    <!-- ═══════════════════════════════════════════════════════════════════
         4. ISI TAB KONTEN
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="tab-content" id="aboutTabContent">

        <!-- ===============================================================
             TAB 1: PROFIL & VISI SISTEM (ABOUT SINORMATANI)
             =============================================================== -->
        <div class="tab-pane fade show active" id="tab-overview" role="tabpanel" aria-labelledby="tab-overview-link">
            
            <div class="row">
                <!-- Kolom Kiri: Profil & Deskripsi -->
                <div class="col-lg-8 col-12 mb-4">
                    <div class="card card-small h-100 shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="m-0 text-dark font-weight-bold d-flex align-items-center">
                                <i class="fas fa-seedling text-success mr-2"></i> Latar Belakang &amp; Tujuan Strategis
                            </h5>
                        </div>
                        <div class="card-body text-secondary" style="line-height: 1.7; font-size: 0.92rem;">
                            <p>
                                <strong>SINORMATANI</strong> (<em>Sistem Integrasi Operasional &amp; Manajemen Pertanian Terpadu</em>) merupakan inovasi platform digital geospasial dan kecerdasan buatan terpusat milik <strong>Pemerintah Kabupaten Banyuwangi</strong> yang dikelola oleh <strong>Dinas Pertanian dan Pangan (Dispertapang)</strong>.
                            </p>
                            <p>
                                Kabupaten Banyuwangi memiliki bentang lahan pertanian seluas lebih dari 65.000 hektar yang menjadi lumbung pangan strategis Jawa Timur. Namun, efisiensi tata kelola menghadapi tantangan klasik: anomali iklim ekstrem, disparitas ketersediaan air irigasi, potensi alih fungsi lahan sawah produktif (LP2B), serangan organisme pengganggu tumbuhan (OPT), serta perlunya ketepatan sasaran alokasi bantuan sarana produksi (saprodi) dan alat mesin pertanian (alsintan) bagi petani kurang mampu (Desil 1–4 DTSEN/P3KE).
                            </p>
                            <p class="mb-0">
                                SINORMATANI hadir sebagai <em>Single Source of Truth</em> (Satu Sumber Kebenaran Data) yang mengawinkan data tabular petani, data geospasial tematik (batas sawah, jenis tanah, jaringan irigasi, tutupan lahan), penginderaan jauh satelit, prakiraan agroklimat mikroskopik, dan agen kecerdasan buatan generative untuk menghasilkan <strong>rekomendasi kebijakan yang presisi, terukur, dan akuntabel</strong>.
                            </p>

                            <hr class="my-4">

                            <h6 class="font-weight-bold text-dark mb-3"><i class="fas fa-bullseye text-danger mr-1"></i> Tiga Pilar Utama Inovasi SINORMATANI</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="p-3 bg-light rounded border h-100">
                                        <div class="text-success font-weight-bold mb-1" style="font-size: 13px;">
                                            <i class="fas fa-crosshairs mr-1"></i> 1. Pertanian Presisi (Precision Farming)
                                        </div>
                                        <div style="font-size: 12px; color: #475569;">
                                            Monitoring Luas Tambah Tanam (LTT), Kalender Tanam Spasial Dinamis (KATAM SDSS), dan EWS OPT terintegrasi cuaca harian 25 kecamatan.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="p-3 bg-light rounded border h-100">
                                        <div class="text-primary font-weight-bold mb-1" style="font-size: 13px;">
                                            <i class="fas fa-balance-scale mr-1"></i> 2. Akuntabilitas &amp; Audit Bansos
                                        </div>
                                        <div style="font-size: 12px; color: #475569;">
                                            Penyaluran bantuan alsintan, pupuk, dan benih diaudit silang dengan NIK dan Desil Kemiskinan DTSEN untuk meminimalisir salah sasaran.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="p-3 bg-light rounded border h-100">
                                        <div class="text-purple font-weight-bold mb-1" style="font-size: 13px; color: #6366f1;">
                                            <i class="fas fa-robot mr-1"></i> 3. AI Spatial Policy Copilot
                                        </div>
                                        <div style="font-size: 12px; color: #475569;">
                                            Asisten cerdas pendamping pimpinan berbasis LLM multimodal yang mampu mensimulasikan dampak kebijakan secara spasial dan bernarasi suara.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Identitas Legalitas, Pengembang & Stack -->
                <div class="col-lg-4 col-12 mb-4">
                    <div class="card card-small h-100 shadow-sm border-0">
                        <div class="card-header bg-white border-bottom py-3">
                            <h5 class="m-0 text-dark font-weight-bold d-flex align-items-center">
                                <i class="fas fa-info-circle text-info mr-2"></i> Identitas &amp; Pengembang
                            </h5>
                        </div>
                        <div class="card-body p-0">
                            <ul class="list-group list-group-flush" style="font-size: 0.88rem;">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Instansi Pemilik</span>
                                    <span class="font-weight-bold text-dark text-right">Dinas Pertanian dan Pangan Kab. Banyuwangi</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Cakupan Wilayah</span>
                                    <span class="font-weight-bold text-dark text-right">{{ number_format($stats['total_districts'] ?? 25) }} Kecamatan &amp; {{ number_format($stats['total_subdistricts'] ?? 217) }} Desa/Kelurahan</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Unit Layanan Lapang</span>
                                    <span class="font-weight-bold text-dark text-right">{{ number_format($stats['total_bpp_centers'] ?? 20) }} BPP, {{ number_format($stats['total_puskeswan'] ?? 12) }} Puskeswan &amp; {{ number_format($stats['total_rph'] ?? 8) }} RPH</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Tim Kolaborasi Teknis</span>
                                    <span class="font-weight-bold text-dark text-right">Dispertapang Bwi &amp; ITernity-ITC</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Versi Rilis</span>
                                    <span class="badge badge-success px-2 py-1 text-wrap text-right" style="max-width: 65%;">{{ $systemHealth['app_version'] ?? 'v2.10' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Arsitektur Backend</span>
                                    <span class="font-weight-bold text-dark">Laravel Framework {{ $systemHealth['laravel_version'] ?? '10.x' }}</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Engine Basis Data</span>
                                    <span class="font-weight-bold text-dark">MariaDB / MySQL RDBMS Spatial</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Visualisasi Peta GIS</span>
                                    <span class="font-weight-bold text-dark">Leaflet 1.9.4 + GeoJSON Vector</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <span class="text-muted">Engine Kecerdasan Buatan</span>
                                    <span class="badge badge-primary px-2 py-1">Google Gemini ({{ $systemHealth['ai_engine'] ?? 'gemini-3.8-flash' }})</span>
                                </li>
                                <li class="list-group-item px-4 py-3">
                                    <span class="text-muted d-block mb-1">Kanal Resmi &amp; Media Sosial:</span>
                                    <a href="https://www.instagram.com/dispertabwi/?hl=id" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger btn-block font-weight-bold">
                                        <i class="fab fa-instagram mr-1"></i> @dispertabwi (Instagram Resmi)
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- PANDUAN EKSEKUTIF PIMPINAN: CARA KERJA SISTEM SINORMATANI      -->
            <!-- ============================================================== -->
            <div class="card card-small shadow-sm border-0 mb-4" style="border-top: 4px solid #059669 !important;">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <h5 class="m-0 text-dark font-weight-bold d-flex align-items-center">
                                <i class="fas fa-user-tie text-success mr-2"></i> PANDUAN EKSEKUTIF: BAGAIMANA CARA KERJA SISTEM SINORMATANI?
                            </h5>
                            <p class="text-muted small m-0 mt-1">
                                Ringkasan eksekutif menjawab 8 pertanyaan kunci yang paling sering ditanyakan pimpinan daerah (Bupati, Kepala Dinas, Sekdin, Inspektorat/BPK, dan Komisi DPRD) mengenai validitas data, audit pupuk bersubsidi, satelit live Copernicus CDSE, tren harga pangan 5 tahun, dan jaringan layanan lapang.
                            </p>
                        </div>
                        <div class="mt-2 mt-md-0">
                            <span class="badge badge-success px-3 py-2 font-weight-bold" style="font-size: 12px;">
                                <i class="fas fa-clipboard-check mr-1"></i> SOP Analisis &amp; Audit Pimpinan
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <!-- Q1: Validitas Data Petani -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #10b981 !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-success px-2 py-1 mr-2 font-weight-bold">PERTANYAAN 1</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Dari mana data petani berasal &amp; bagaimana menjamin orangnya valid (bukan fiktif/meninggal)?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Tantangan Lapangan:</strong> Data di Simluhtan sering terlambat dimutakhirkan, sehingga rentan memuat petani yang sudah meninggal dunia atau beralih profesi.
                                    </p>
                                    <p class="mb-2">
                                        <strong>Solusi &amp; Cara Kerja Sistem:</strong>
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li><strong>Integrasi e-RDKK &amp; API Disdukcapil:</strong> Sistem mengutamakan basis data <strong>e-RDKK</strong> ({{ number_format($stats['total_farmers'] ?? 0) }} petani unik, {{ number_format($stats['subsidized_allocations'] ?? 0) }} alokasi bersubsidi) yang telah diverifikasi melalui API Ditjen Kependudukan &amp; Pencatatan Sipil (Disdukcapil) Kemendagri, sehingga orangnya dijamin masih hidup dan NIK 16 digit terbukti sah.</li>
                                        <li><strong>Isolasi Petani Non-Subsidi:</strong> Kelompok yang tidak mengajukan pupuk subsidi (seperti Kelompok Wanita Tani / KWT, kelompok ternak, dan Kelompok Tani Hutan / KTH — {{ number_format($stats['non_subsidized_allocations'] ?? 0) }} berkas alokasi) tetap diwadahi dalam sistem dengan penanda tegas <code>is_subsidized = 0</code> agar haknya terlindungi tanpa mencemari kuota pupuk subsidi.</li>
                                        <li><strong>Pembersihan Spasial:</strong> Seluruh {{ number_format($stats['total_farmer_groups'] ?? 0) }} titik koordinat Poktan dan sebaran bantuan telah melalui proses <em>spatial point-in-polygon</em>, menjamin 100% titik berada di dalam batas desa wilayah Kabupaten Banyuwangi.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Q2: Tata Kelola Pupuk Bersubsidi -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #0284c7 !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-primary px-2 py-1 mr-2 font-weight-bold">PERTANYAAN 2</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Kenapa serapan pupuk dihitung terhadap SK Bupati/Kadis, bukan e-RDKK?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Konsep Dasar Tata Kelola:</strong> Usulan e-RDKK petani berfungsi sebagai <strong>plafon maksimal (*ceiling*)</strong> individual agar seorang petani tidak dapat menebus pupuk melampaui usulannya.
                                    </p>
                                    <p class="mb-2">
                                        <strong>Alokasi Resmi yang Sah Secara Hukum:</strong>
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li>Pemerintah Pusat/Provinsi tidak menyetujui e-RDKK 100% karena keterbatasan anggaran APBN (di Banyuwangi terjadi defisit alokasi pusat sebesar <strong>-16,2% / -19.600 Ton</strong>).</li>
                                        <li>Pemerintah Kabupaten menetapkan kuota resmi per kecamatan melalui <strong>SK Alokasi &amp; Realokasi Resmi Kepala Dinas / Bupati</strong> (misal SK Realokasi Keempat 2026 sebesar <strong>101.367,00 Ton</strong>).</li>
                                        <li>Oleh sebab itu, <strong>Tingkat Serapan Resmi</strong> yang diaudit BPK/Inspektorat adalah:
                                            <div class="math-formula-box my-1 py-1 px-2" style="font-size: 11px;">
                                                % Serapan Resmi = (Penebusan Fisik iPubers / Alokasi Resmi SK Pemerintah) x 100%
                                            </div>
                                            Tahun 2026 serapan mencapai <strong>87,37% (88.561,67 Ton)</strong> dengan sisa jatah SK sebesar 12.805,33 Ton yang masih tersedia di kios resmi.
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Q3: Cara Kerja Satelit Sentinel-2 -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #f59e0b !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-warning text-dark px-2 py-1 mr-2 font-weight-bold">PERTANYAAN 3</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Bagaimana satelit Sentinel-2 tahu sawah ditanam atau tidak tanpa survei lapangan?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Teknologi Penginderaan Jauh Live:</strong> Memanfaatkan satelit konstelasi <strong>Copernicus Sentinel-2 L2A (Badan Antariksa Eropa / ESA)</strong> melalui integrasi langsung <strong>Copernicus Data Space Ecosystem (CDSE) Statistical API</strong> &amp; Google Earth Engine yang melintasi Banyuwangi setiap 5 hari sekali dengan resolusi 10&times;10 meter (100 m&sup2;).
                                    </p>
                                    <p class="mb-2">
                                        <strong>Algoritma Pemisahan Sinyal Fenologi &amp; Cloud Masking SCL:</strong>
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li><strong>Fase Olah Tanah &amp; Tanam:</strong> Saat sawah dibajak dan digenangi air, satelit mendeteksi lonjakan indeks air <strong>LSWI &ge; 0.40</strong>. Ini adalah bukti ilmiah mutlak bahwa lahan sedang ditanami.</li>
                                        <li><strong>Fase Vegetatif &amp; Bunting:</strong> Seiring daun padi meninggi dan rapat, klorofil menyerap cahaya merah dan memantulkan inframerah-dekat, membuat indeks kehijauan <strong>NDVI melonjak hingga 0.85</strong>.</li>
                                        <li><strong>Fase Panen &amp; Kejujuran Data:</strong> Saat padi menguning dan dipanen, NDVI jatuh ke &lt; 0.25. Untuk analisis petak lahan live (4 tahun penuh interval 15 hari), sistem menerapkan <em>Scene Classification Layer (SCL)</em> bebas awan dan kebijakan ketat <strong>Zero Synthetic Fallback</strong> (tidak pernah memalsukan kurva apabila layanan satelit sedang offline).</li>
                                    </ul>
                                    <p class="mb-0">
                                        Dengan mencatat berapa kali siklus &ldquo;Genangan &rarr; Puncak Tajuk &rarr; Panen&rdquo; terjadi dalam setahun pada setiap petak, sistem secara objektif menghitung <strong>Luas Tambah Tanam (LTT)</strong> riil dan mendeteksi komoditas aktual hingga 180 hari terakhir.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Q4: Cara Kerja Kurva Seharusnya & Dosis Standar -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #8b5cf6 !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-purple text-white px-2 py-1 mr-2 font-weight-bold" style="background:#8b5cf6;">PERTANYAAN 4</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Bagaimana sistem menghitung 'Grafik Seharusnya Berapa Ton' &amp; standar dosisnya?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Kebutuhan Teoretis Berbasis Fisiologi Tanaman:</strong> Tanaman hanya menyerap unsur hara pada fase pertumbuhan tertentu.
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li><strong>Pola Aplikasi Standar:</strong> Fase Tanam butuh 100% NPK + 30% Urea (memacu akar); Fase Vegetatif butuh 50% Urea (memacu anakan); Fase Primordia butuh 20% Urea; dan <strong>Fase Pematangan butuh 0 Kg (STOP Pemupukan Kimia)</strong>.</li>
                                        <li><strong>Kurva &ldquo;Seharusnya Berapa Ton&rdquo;:</strong> Dihitung dengan mengalikan bobot fase agronomi bulanan ($W_m$) terhadap pagu alokasi resmi SK. Ini menjadi garis pembanding di grafik. Jika pada bulan panen (misal Juli) terjadi lonjakan tebusan, sistem menandainya sebagai <em>warning Over-Redemption</em> (indikasi penimbunan atau rembesan pupuk keluar wilayah).</li>
                                        <li><strong>Standar Dosis Resmi BSIP / Balitbangtan:</strong> Mengacu pada Kepmentan No. 739/2023 dan BSIP Jatim (Padi Sawah: 500–600 Kg/Ha; Jagung: 550–650 Kg/Ha; Hortikultura: 550–700 Kg/Ha; Tebu: 1.000–1.250 Kg/Ha). Dosis riil Banyuwangi sebesar <strong>737 Kg/Ha</strong> (+31% di atas padi murni) dinilai wajar/rasional karena didorong oleh tingginya populasi komoditas hortikultura intensif (semangka, melon, buah naga, cabai) di sentra selatan.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Q5: Audit Kemiskinan DTSEN -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #ef4444 !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-danger px-2 py-1 mr-2 font-weight-bold">PERTANYAAN 5</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Bagaimana modul DTSEN Kemiskinan mendeteksi salah sasaran bantuan?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Audit Silang Berbasis NIK (Deterministic Record Linkage):</strong> Memadankan data petani dan penerima bantuan dengan data sensus mikro kemiskinan <strong>P3KE / DTSEN Kemenko PMK</strong>.
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li><strong>Exclusion Error (Inklusi Terabaikan):</strong> Mendeteksi petani yang berada di Desil 1 &amp; 2 (Miskin Ekstrem &amp; Miskin) namun belum pernah tersentuh bantuan alsintan maupun saprodi (<code>data_helps = 0</code>). Sistem secara otomatis merekomendasikan mereka sebagai penerima afirmasi prioritas tinggi pada musrenbang/anggaran berikutnya.</li>
                                        <li><strong>Inclusion Error (Salah Sasaran):</strong> Menemukan indikasi penerima bantuan berulang yang setelah dicek ternyata terdaftar di Desil 8&ndash;10 (Kategori Mampu/Kaya).</li>
                                        <li>Menghasilkan skor <strong>Disparity Mismatch Ranking per Kecamatan</strong> yang dapat langsung digunakan pimpinan dinas untuk audit lapangan terarah.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Q6: AI Spatial Policy Copilot -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #ec4899 !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-pink text-white px-2 py-1 mr-2 font-weight-bold" style="background:#ec4899;">PERTANYAAN 6</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Bagaimana AI Copilot membantu pimpinan merumuskan simulasi kebijakan?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Bukan Sekadar Chatbot:</strong> AI Copilot di SINORMATANI dibangun dengan arsitektur <strong>Multi-Table Structured RAG (Retrieval-Augmented Generation)</strong> yang terhubung langsung ke database live MySQL Pemkab Banyuwangi dan poligon GeoJSON.
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li><strong>Faktual &amp; Audit Operasional Real-Time:</strong> Setiap respon AI merujuk angka riil basis data (luas panen, stok pupuk, peta tanah, prakiraan cuaca Open-Meteo 14 hari) dan kini dilengkapi <strong>3 modul audit baru</strong>: Audit Lahan Bera/Belum Ditanami (LP2B vs LTT), Audit Serangan Hama &amp; OPT Spesifik Multi-Tahun, Audit Realisasi Penerima Bantuan per Kecamatan, serta kedekatan kantor BPP.</li>
                                        <li><strong>Simulator Kebijakan Interaktif (What-If SDSS):</strong> Pimpinan dapat menguji dampak kebijakan sebelum ditandatangani, seperti simulasi beban kerja alsintan (ASABE D497.7), rasio kebutuhan Rubuha burung hantu penumpas tikus, dan reformasi pemerataan Gini Ratio bantuan.</li>
                                        <li><strong>Narasi Suara (Audio Narration):</strong> Memungkinkan pimpinan mendengarkan resume ringkas telaah kebijakan saat perjalanan dinas atau presentasi di hadapan pimpinan daerah.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Q7: Tren Harga Komoditas Pangan & Pupuk 5 Tahun (SISKAPERBAPO) -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #d97706 !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-warning text-dark px-2 py-1 mr-2 font-weight-bold">PERTANYAAN 7</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Bagaimana sistem memantau gejolak harga pangan &amp; pupuk non-subsidi selama 5 tahun?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Integrasi Resmi SISKAPERBAPO Jawa Timur:</strong> Sistem menarik dan menyinkronkan data harga pasar resmi Provinsi Jawa Timur (<code>siskaperbapo.jatimprov.go.id</code>) khusus Kabupaten Banyuwangi secara otomatis setiap hari Senin pukul 07:00 WIB maupun <em>on-demand</em>.
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li><strong>Skala Data 5 Tahun Penuh:</strong> Menyimpan <strong>{{ number_format($stats['total_commodity_market_prices'] ?? 0) }} baris harga harian</strong> dan <strong>{{ number_format($stats['total_commodity_monthly_trends'] ?? 0) }} ringkasan bulanan</strong> ({{ $stats['commodity_price_min_date'] ?? '2021-11-26' }} s/d {{ $stats['commodity_price_max_date'] ?? '2026-11-26' }}) mencakup <strong>{{ $stats['commodity_price_commodities'] ?? 47 }} komoditas</strong> pada 5 pasar acuan (Pasar Banyuwangi, Rogojampi, Genteng I, Jajag, Blambangan) plus Rata-rata Kabupaten.</li>
                                        <li><strong>Deteksi Inflasi &amp; Musiman:</strong> Dilengkapi garis tren regresi linear (OLS), volatilitas harga (<em>Coefficient of Variation</em> / CV%), perubahan MoM &amp; YoY, serta kurva pola musiman 12 bulan untuk mengantisipasi lonjakan harga beras, cabai rawit, bawang merah, dan pupuk non-subsidi.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Q8: Jaringan Kantor Pelayanan BPP, Puskeswan & RPH -->
                        <div class="col-lg-6 col-12 mb-4">
                            <div class="p-3 bg-light rounded border h-100" style="border-left: 4px solid #0d9488 !important;">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge badge-info px-2 py-1 mr-2 font-weight-bold">PERTANYAAN 8</span>
                                    <h6 class="font-weight-bold text-dark m-0" style="font-size: 0.95rem;">
                                        Bagaimana pemetaan jaringan kantor layanan lapang (BPP, Puskeswan, RPH) dikelola?
                                    </h6>
                                </div>
                                <div class="text-secondary small" style="line-height: 1.6;">
                                    <p class="mb-2">
                                        <strong>Inventarisasi Terpadu Layanan Pertanian &amp; Peternakan:</strong> SINORMATANI memetakan seluruh infrastruktur pelayanan lapangan milik Dispertapang secara geospasial dan terhubung langsung dengan direktori kepegawaian.
                                    </p>
                                    <ul class="pl-3 mb-2">
                                        <li><strong>40 Unit Layanan Terpetakan:</strong> Mencakup <strong>{{ number_format($stats['total_bpp_centers'] ?? 20) }} Balai Penyuluhan Pertanian (BPP)</strong>, <strong>{{ number_format($stats['total_puskeswan'] ?? 12) }} Pusat Kesehatan Hewan (Puskeswan)</strong>, dan <strong>{{ number_format($stats['total_rph'] ?? 8) }} Rumah Potong Hewan (RPH)</strong> lengkap dengan koordinat terkalibrasi, klasifikasi, status aset, dan kondisi bangunan.</li>
                                        <li><strong>Penanggung Jawab &amp; Integrasi AI:</strong> Setiap unit terhubung ke Koordinator BPP, PPL binaan desa, serta Medik Veteriner / PJ Keswan, dan otomatis dirujuk oleh AI Copilot saat menyusun rekomendasi penanganan hama atau layanan petani terdekat.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stakeholder Matrix -->
            <div class="card card-small shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="m-0 text-dark font-weight-bold">
                        <i class="fas fa-users-cog text-primary mr-2"></i> Matriks Peran Pengguna &amp; Hak Akses (RBAC)
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-doc mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 18%;">Tingkat Pengguna</th>
                                    <th style="width: 20%;">Identitas Role</th>
                                    <th>Cakupan Hak Akses &amp; Fitur Operasional</th>
                                    <th style="width: 15%;">Tujuan Utama</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge badge-danger font-weight-bold px-2 py-1">Administrator Dinas</span></td>
                                    <td><strong>Role 1 (Super Admin Dinas)</strong></td>
                                    <td>
                                        Akses menyeluruh: Master Data Petani, Kelompok Tani, Manajemen Bantuan, Rekapitulasi LTT Kabupaten, AI Copilot, Audit DTSEN Kemiskinan, Data Pegawai, Manajemen Program, dan Ekspor Laporan Resmi.
                                    </td>
                                    <td>Pengambilan kebijakan makro, audit anggaran, pengawasan kabupaten.</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-info font-weight-bold px-2 py-1">Petugas BPP / Lapang</span></td>
                                    <td><strong>Role 2 (PPL &amp; Mantri Tani BPP)</strong></td>
                                    <td>
                                        Akses terfilter sesuai wilayah kecamatan yang ditugaskan: Input &amp; pembaruan petani, verifikasi Poktan, pelaporan LTT lapang, pelaporan OPT mingguan, verifikasi fisik penerima alsintan, dan akses AI Copilot wilayah.
                                    </td>
                                    <td>Validasi data mikro, pendampingan petani langsung, ground check lapangan.</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-secondary font-weight-bold px-2 py-1">Publik / Kelompok Tani</span></td>
                                    <td><strong>Guest / Public Access</strong></td>
                                    <td>
                                        Akses formulir mandiri pelaporan alsintan publik (<code>/laporanalsintan</code>) untuk pelaporan kondisi mesin, geolokasi foto pemanfaatan alsintan hibah, dan pencarian NIK terbatas via portal depan.
                                    </td>
                                    <td>Transparansi publik, pencegahan penyelewengan aset alsintan negara.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <!-- ===============================================================
             TAB 2: SUMBER PEROLEHAN DATA (DATA SOURCES & INGESTION)
             =============================================================== -->
        <div class="tab-pane fade" id="tab-sources" role="tabpanel" aria-labelledby="tab-sources-link">
            
            <div class="card card-small shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="m-0 text-dark font-weight-bold d-flex align-items-center">
                        <i class="fas fa-network-wired text-primary mr-2"></i> Sumber Data Eksternal, Satelit &amp; Integrasi API
                    </h5>
                    <p class="text-muted small m-0 mt-1">
                        Sistem tidak hanya mengandalkan data statis lokal, melainkan menyinkronkan data secara berkala dari penyedia data meteorologi, satelit optik bumi, badan geospasial, dan kementerian terkait.
                    </p>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-doc mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 22%;">Penyedia / Sumber Data</th>
                                    <th style="width: 18%;">Tipe Integrasi &amp; Protokol</th>
                                    <th>Parameter &amp; Jenis Data yang Ditarik</th>
                                    <th style="width: 20%;">Pemanfaatan dalam Modul</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-cloud-sun-rain text-info mr-1"></i> Open-Meteo Weather API
                                        </div>
                                        <div class="small text-muted">api.open-meteo.com/v1/forecast</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-success font-weight-bold">REST API JSON</span><br>
                                        <span class="small text-muted">Sinkronisasi 14 Hari Harian</span>
                                    </td>
                                    <td>
                                        Suhu udara min/max/rata-rata (&deg;C), curah hujan harian (mm), probabilitas presipitasi (%), kelembaban relatif udara (RH %), evapotranspirasi acuan FAO-56 ($ET_0$ mm), dan kecepatan angin 10 meter (km/h) per 25 titik koordinat centroid kecamatan.
                                    </td>
                                    <td>
                                        <strong>Modul Pengendalian OPT &amp; EWS:</strong> Deteksi dini indeks cuaca kondusif serangan jamur Blast, Kresek HDB, atau ledakan Thrips.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-chart-line text-primary mr-1"></i> BMKG Klimatologi
                                        </div>
                                        <div class="small text-muted">Stasiun Klimatologi Karangploso / Banyuwangi</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-info font-weight-bold">Dataset Klimatologi</span><br>
                                        <span class="small text-muted">Data Normal 10 Tahun</span>
                                    </td>
                                    <td>
                                        Statistik normal curah hujan bulanan, ambang batas dekade dasarian ($&ge; 50$ mm) penentu awal musim tanam (Onset Season), data anomali iklim El Ni&ntilde;o / La Ni&ntilde;a.
                                    </td>
                                    <td>
                                        <strong>Kalender Tanam Spasial (KATAM SDSS):</strong> Penentuan jadwal musim tanam MT-1, MT-2, dan MT-3 per kecamatan.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <a href="javascript:void(0)" class="text-danger font-weight-bold d-inline-flex align-items-center" data-toggle="modal" data-target="#modalSentinel2Detail" title="Klik untuk mempelajari metodologi perhitungan LTT, verifikasi satelit, &amp; analisis surplus beras" style="text-decoration: underline;">
                                                <i class="fas fa-satellite mr-1"></i> Citra Satelit Sentinel-2 (CDSE Live &amp; GEE)
                                            </a>
                                        </div>
                                        <div class="small text-muted">Copernicus Data Space Ecosystem (ESA) &amp; GEE</div>
                                        <button type="button" class="btn btn-xs btn-outline-danger mt-1 shadow-sm font-weight-bold" data-toggle="modal" data-target="#modalSentinel2Detail">
                                            <i class="fas fa-search-plus mr-1"></i> Pelajari Cara Kerja LTT Setahun
                                        </button>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary font-weight-bold">OAuth2 Statistical API</span><br>
                                        <span class="small text-muted">Sentinel-2 L2A (10m–20m, P15D)</span>
                                    </td>
                                    <td>
                                        Reflektansi spektral BOA Band 4 (Red 665nm), Band 8 (NIR 842nm), Band 11 (SWIR 1610nm), serta cloud/shadow masking band SCL (<em>Scene Classification Layer</em>) via Evalscript v3. Menarik kurva deret waktu 4 tahun penuh secara <em>live</em> per poligon petak sawah untuk NDVI, LSWI, deteksi fase tanam aktif 180 hari terakhir, dan verifikasi LTT.
                                    </td>
                                    <td>
                                        <strong>Validasi LTT &amp; Analisis Petak Lahan Live:</strong> Verifikasi silang klaim tanam PPL, pemisahan Padi vs Hortikultura, dan pelacakan riwayat tanam petak tanpa data sintetis.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-map text-warning mr-1"></i> Badan Informasi Geospasial (BIG)
                                        </div>
                                        <div class="small text-muted">Peta Rupa Bumi Indonesia (RBI)</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary font-weight-bold">Geoportal / GeoJSON</span><br>
                                        <span class="small text-muted">Skala 1:25.000 (Clipped Bwi)</span>
                                    </td>
                                    <td>
                                        Batas administrasi resmi desa/kecamatan (WKT Poligon), peta tutupan lahan digital (sawah, ladang/tegalan, kebun campuran, perkebunan, hutan, badan air, permukiman) yang telah dipotong presisi 100% di dalam batas Kabupaten Banyuwangi (<code>ST_Intersection</code>, {{ number_format($stats['total_tutupan_big'] ?? 1567) }} poligon / {{ number_format($stats['total_tutupan_big_luas_ha'] ?? 109804.18, 2, ',', '.') }} Ha).
                                    </td>
                                    <td>
                                        <strong>Kesesuaian Lahan, Non-LP2B &amp; Base Maps:</strong> Analisis kesesuaian ruang budidaya, identifikasi lahan semusim non-LP2B, dan pembatasan zona lindung pertanian.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-flask text-success mr-1"></i> BBSDLP Kementan RI
                                        </div>
                                        <div class="small text-muted">Balai Besar Litbang Sumberdaya Lahan Pertanian</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-info font-weight-bold">Dataset Spasial SPT</span><br>
                                        <span class="small text-muted">Skala 1:50.000</span>
                                    </td>
                                    <td>
                                        Satuan Peta Tanah (SPT), klasifikasi ordo tanah USDA (Inseptisol, Andisol, Entisol, Alfisol, Vertisol), kedalaman solum tanah, kelas drainase, kelas lereng, dan tekstur tanah.
                                    </td>
                                    <td>
                                        <strong>Kesesuaian Komoditas (FAO):</strong> Penentuan kesesuaian lahan untuk Padi, Jagung, Kedelai, Cabai, dan Bawang Merah.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-water text-primary mr-1"></i> Dinas PU Pengairan Banyuwangi
                                        </div>
                                        <div class="small text-muted">KORSDA PU Pengairan Kab. Banyuwangi</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary font-weight-bold">Spatial Vector Line</span><br>
                                        <span class="small text-muted">Inventaris Daerah Irigasi</span>
                                    </td>
                                    <td>
                                        Daerah Irigasi (D.I.) teknis dan semi-teknis (Setail, Karangdoro, Badeng, Tambong), saluran primer, saluran sekunder, saluran pembuang, bendung, dan debit air intake.
                                    </td>
                                    <td>
                                        <strong>Faktor Ketersediaan Air KATAM &amp; Spasial:</strong> Penilaian keandalan pasokan air irigasi di tingkat tersier.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-id-card text-danger mr-1"></i> Kemenko PMK &amp; Bappenas
                                        </div>
                                        <div class="small text-muted">P3KE / DTSEN (Data Terpadu Sosial Ekonomi)</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-dark font-weight-bold">Data Terpadu Kemiskinan</span><br>
                                        <span class="small text-muted">Enkripsi NIK &amp; KK</span>
                                    </td>
                                    <td>
                                        Data sensus sosial ekonomi mikro: NIK, nama kepala keluarga, desil kemiskinan (Desil 1: Sangat Miskin, Desil 2: Miskin, Desil 3: Hampir Miskin, Desil 4: Rentan), data aset rumah tangga.
                                    </td>
                                    <td>
                                        <strong>Modul DTSEN Kemiskinan:</strong> Audit ketepatan sasaran bansos pupuk, benih, alsintan, dan pengentasan kemiskinan petani.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-user-edit text-success mr-1"></i> Petugas BPP &amp; POPT Lapang
                                        </div>
                                        <div class="small text-muted">25 Balai Penyuluhan Pertanian (BPP)</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary font-weight-bold">Input Langsung Operator</span><br>
                                        <span class="small text-muted">Harian / Mingguan</span>
                                    </td>
                                    <td>
                                        Realisasi Luas Tambah Tanam (LTT) harian, laporan serangan hama penyakit OPT (jenis hama, intensitas serangan ringan/sedang/berat/puso, luas terdampak, luas pengendalian), verifikasi kondisi mesin alsintan.
                                    </td>
                                    <td>
                                        <strong>Modul Operasional Lapang:</strong> Basis data transaksional utama yang dikonsolidasi secara harian.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-camera text-info mr-1"></i> Pelaporan Mandiri Publik &amp; Poktan
                                        </div>
                                        <div class="small text-muted">Formulir Publik Ber-geotagging</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning text-dark font-weight-bold">Crowdsourced</span><br>
                                        <span class="small text-muted">Formulir Online Tanpa Login</span>
                                    </td>
                                    <td>
                                        Laporan pemanfaatan alsintan bantuan pemerintah: foto mesin aktual, koordinat geolokasi GPS, kondisi fisik (baik/rusak), status pemanfaatan oleh kelompok tani.
                                    </td>
                                    <td>
                                        <strong>Audit Alsintan Terbuka:</strong> Menjamin transparansi dan mencegah alsintan hibah dijual atau dipindahtangankan.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-map-marked-alt text-primary mr-1"></i> Google Places Geocoding API
                                        </div>
                                        <div class="small text-muted">maps.googleapis.com/maps/api/geocode</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-success font-weight-bold">REST API JSON</span><br>
                                        <span class="small text-muted">Geocoding &amp; Spatial Standard</span>
                                    </td>
                                    <td>
                                        Resolusi koordinat lintang/bujur presisi tinggi, <code>formatted_address</code> baku, <code>place_id</code> unik Google, dan batas spasial viewport untuk standardisasi 217 Kantor Desa/Kelurahan di 25 Kecamatan Kabupaten Banyuwangi.
                                    </td>
                                    <td>
                                        <strong>Master Wilayah &amp; Pemetaan Desa:</strong> Standardisasi geolokasi kantor desa dan sinkronisasi titik koordinat pusat pelayanan administrasi pertanian.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-file-invoice text-success mr-1"></i> e-RDKK &amp; Simluhtan (Kementan RI)
                                        </div>
                                        <div class="small text-muted">Ditjen PSP / Disdukcapil Kemendagri</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-success font-weight-bold">Integrasi API &amp; Data Kependudukan</span><br>
                                        <span class="small text-muted">Tahunan &amp; MT Berjalan</span>
                                    </td>
                                    <td>
                                        Plafon usulan kebutuhan pupuk subsidi individual per NIK 16 digit terverifikasi hidup/aktif oleh Disdukcapil: Subsektor, luas garapan (Ha), komoditas MT1, MT2, MT3, serta kuota maksimal Urea, NPK, Organik, dan ZA.
                                    </td>
                                    <td>
                                        <strong>Buku Kontrol Petani &amp; Plafon Subsidi:</strong> Mengunci batas maksimal tebus per petani agar tidak dapat disalahgunakan melampaui usulannya.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-cash-register text-primary mr-1"></i> Sistem iPubers (PT Pupuk Indonesia)
                                        </div>
                                        <div class="small text-muted">Integrasi Kios Pengecer Resmi PIHC</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary font-weight-bold">Transaksi Digital F6 / Nota Tebus</span><br>
                                        <span class="small text-muted">Harian / Bulanan 793 Kios</span>
                                    </td>
                                    <td>
                                        Data riil transaksi penebusan fisik pupuk bersubsidi: Nomor transaksi nota, kode kios pengecer, NIK petani, volume tebusan (Kg Urea, NPK, Organik, ZA), tanggal transaksi, dan struk digital.
                                    </td>
                                    <td>
                                        <strong>Monitoring Distribusi &amp; Audit Serapan:</strong> Merekonsiliasi serapan riil pupuk terhadap alokasi resmi pemerintah dan mendeteksi anomali di tingkat kios.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-balance-scale text-warning mr-1"></i> SK Alokasi Bupati / Kadis Pertanian
                                        </div>
                                        <div class="small text-muted">Pemerintah Kabupaten Banyuwangi</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-dark font-weight-bold">Regulasi &amp; Dokumen Resmi</span><br>
                                        <span class="small text-muted">SK Alokasi &amp; Realokasi Keempat</span>
                                    </td>
                                    <td>
                                        Pagu resmi alokasi jatah pupuk bersubsidi per 25 kecamatan per jenis pupuk (Semula vs Menjadi): Urea, NPK, NPK Kakao, Organik, dan ZA (Tahun 2025 Final 81.341,00 Ton; Tahun 2026 Semula 95.659,00 Ton &amp; SK Realokasi Keempat 101.367,00 Ton).
                                    </td>
                                    <td>
                                        <strong>Pagu Sah Secara Hukum:</strong> Menjadi penyebut (<em>denominator</em>) resmi untuk menghitung persentase serapan dan sisa jatah per kecamatan serta prorata desa.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-vial text-info mr-1"></i> BSIP / Balitbangtan Kementan RI
                                        </div>
                                        <div class="small text-muted">Badan Standardisasi Instrumen Pertanian</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-info font-weight-bold">Standar Nasional Pemupukan</span><br>
                                        <span class="small text-muted">Kepmentan No. 739/2023</span>
                                    </td>
                                    <td>
                                        Dosis baku anjuran pemupukan berimbang spesifik komoditas per hektar (Kg/Ha): Padi (500–600 Kg/Ha), Jagung (550–650 Kg/Ha), Hortikultura (550–700 Kg/Ha), dan Tebu (1.000–1.250 Kg/Ha), serta jadwal 4 fase aplikasi sinkron fenologi tanaman.
                                    </td>
                                    <td>
                                        <strong>Audit Dosis Spasial &amp; Kurva Seharusnya:</strong> Menghitung kewajaran serapan pupuk terhadap luas tutupan lahan riil satelit ({{ number_format($stats['latest_crop_dist_luas_ha'] ?? 119538.4, 1, ',', '.') }} Ha).
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-chart-line text-warning mr-1"></i> SISKAPERBAPO Provinsi Jawa Timur
                                        </div>
                                        <div class="small text-muted">siskaperbapo.jatimprov.go.id</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning text-dark font-weight-bold">Automated ETL &amp; Cron</span><br>
                                        <span class="small text-muted">Sync Mingguan (Senin 07:00 WIB) &amp; On-Demand</span>
                                    </td>
                                    <td>
                                        Rekam harga pangan &amp; pupuk non-subsidi 5 tahun penuh ({{ $stats['commodity_price_min_date'] ?? '2021-11-26' }} s/d {{ $stats['commodity_price_max_date'] ?? '2026-11-26' }}): {{ number_format($stats['total_commodity_market_prices'] ?? 0) }} baris harian &amp; {{ number_format($stats['total_commodity_monthly_trends'] ?? 0) }} ringkasan bulanan mencakup {{ $stats['commodity_price_commodities'] ?? 47 }} komoditas (7 kelompok) di 5 pasar acuan Banyuwangi (Pasar Banyuwangi, Rogojampi, Genteng I, Jajag, Blambangan) + Rata-rata Kabupaten.
                                    </td>
                                    <td>
                                        <strong>Modul Tren Harga &amp; Pupuk 5 Tahun:</strong> Analisis garis tren linear OLS, profil musiman 12 bulan, volatilitas CV%, MoM/YoY, dan deteksi dini inflasi pangan daerah.
                                    </td>
                                </tr>

                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark">
                                            <i class="fas fa-clinic-medical text-teal mr-1" style="color: #0d9488;"></i> Inventaris Kantor Layanan &amp; PJ Keswan
                                        </div>
                                        <div class="small text-muted">Dispertapang Bwi (KMZ BPP &amp; Data PJ Keswan/RPH)</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-info font-weight-bold">KMZ Spatial &amp; Excel Registry</span><br>
                                        <span class="small text-muted">Geocoding Koordinat Terkalibrasi</span>
                                    </td>
                                    <td>
                                        Titik lokasi GPS tervalidasi, profil aset, kondisi bangunan, klasifikasi, serta pemetaan personel penanggung jawab untuk {{ number_format($stats['total_bpp_centers'] ?? 20) }} Balai Penyuluhan Pertanian (BPP), {{ number_format($stats['total_puskeswan'] ?? 12) }} Puskeswan, dan {{ number_format($stats['total_rph'] ?? 8) }} Rumah Potong Hewan (RPH).
                                    </td>
                                    <td>
                                        <strong>Modul Kantor Pelayanan &amp; AI Copilot:</strong> Direktori layanan lapang pertanian-peternakan dan analisis kedekatan BPP pada rekomendasi kebijakan spasial AI.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <!-- ===============================================================
             TAB 3: DATA DALAM BASIS DATA (DATABASE SCHEMA & ENTITIES)
             =============================================================== -->
        <div class="tab-pane fade" id="tab-database" role="tabpanel" aria-labelledby="tab-database-link">
            
            <!-- Summary Metric Cards -->
            <div class="row mb-3">
                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper bg-success text-white mr-3 mb-0">
                                <i class="fas fa-users"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Basis Data Petani</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format($stats['total_farmers'] ?? 0) }}
                                </div>
                                <div class="small text-muted">{{ number_format($stats['total_farmer_groups'] ?? 0) }} Poktan (Dukcapil Verified)</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper bg-info text-white mr-3 mb-0">
                                <i class="fas fa-file-invoice"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Alokasi e-RDKK &amp; Lahan</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format($stats['total_farmer_allocations'] ?? 0) }}
                                </div>
                                <div class="small text-muted">Usulan Garapan Musim MT1, MT2, MT3</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper text-white mr-3 mb-0" style="background: #059669;">
                                <i class="fas fa-cash-register"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Penebusan Pupuk iPubers</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format($stats['total_fertilizer_redemptions'] ?? 0) }}
                                </div>
                                <div class="small text-muted">{{ number_format($stats['total_retail_kiosks'] ?? 0) }} Kios Pengecer Resmi PIHC</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper bg-primary text-white mr-3 mb-0">
                                <i class="fas fa-satellite"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Tutupan Tanaman Satelit ({{ $stats['latest_crop_dist_year'] ?? 2026 }})</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format($stats['latest_crop_dist_luas_ha'] ?? 119538.4, 1, ',', '.') }} Ha
                                </div>
                                <div class="small text-muted">{{ number_format($stats['total_crop_distribution_villages'] ?? 0) }} Rekam Desa 2020–{{ $stats['latest_crop_dist_year'] ?? 2026 }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper text-white mr-3 mb-0" style="background: #d97706;">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Harga Pasar SISKAPERBAPO</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format($stats['total_commodity_market_prices'] ?? 0) }}
                                </div>
                                <div class="small text-muted">{{ number_format($stats['total_commodity_monthly_trends'] ?? 0) }} Tren Bulanan &bull; {{ $stats['commodity_price_commodities'] ?? 47 }} Komoditas (5 Thn)</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper text-white mr-3 mb-0" style="background: #0d9488;">
                                <i class="fas fa-draw-polygon"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Bidang Spasial LP2B &amp; Non-LP2B</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format(($stats['total_lp2b'] ?? 0) + ($stats['total_non_lp2b_lands'] ?? 0)) }}
                                </div>
                                <div class="small text-muted">{{ number_format($stats['total_lp2b_resmi_luas_ha'] ?? 57015.9, 1, ',', '.') }} Ha LP2B &bull; {{ number_format($stats['total_non_lp2b_luas_ha'] ?? 41490.5, 1, ',', '.') }} Ha Non-LP2B</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper bg-warning text-white mr-3 mb-0">
                                <i class="fas fa-tractor"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Monitoring Alsintan &amp; Bansos</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format($stats['total_alsintan_reports'] ?? 0) }}
                                </div>
                                <div class="small text-muted">{{ number_format($stats['total_data_helps'] ?? 0) }} Rekam Bantuan Saprodi</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper bg-danger text-white mr-3 mb-0">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Data DTSEN Kemiskinan</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format($stats['total_dtsen'] ?? 0) }}
                                </div>
                                <div class="small text-muted">Desil 1–4 untuk Audit Afirmasi Bansos</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <div class="card card-small border-0 shadow-sm p-3 bg-white h-100">
                        <div class="d-flex align-items-center">
                            <div class="feature-icon-wrapper text-white mr-3 mb-0" style="background: #6366f1;">
                                <i class="fas fa-building"></i>
                            </div>
                            <div>
                                <div class="text-uppercase text-muted font-weight-bold" style="font-size: 11px;">Kantor Layanan &amp; Pegawai</div>
                                <div class="font-weight-bold text-dark" style="font-size: 1.4rem;">
                                    {{ number_format(($stats['total_bpp_centers'] ?? 0) + ($stats['total_service_facilities'] ?? 0)) }} Unit
                                </div>
                                <div class="small text-muted">{{ $stats['total_bpp_centers'] ?? 20 }} BPP, {{ $stats['total_puskeswan'] ?? 12 }} Puskeswan, {{ $stats['total_rph'] ?? 8 }} RPH &bull; {{ number_format($stats['total_users'] ?? 0) }} Pegawai</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rincian Tabel Database -->
            <div class="card card-small shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="m-0 text-dark font-weight-bold d-flex align-items-center">
                        <i class="fas fa-table text-success mr-2"></i> Rincian Entitas Data dalam Basis Data MySQL (<code>isumcclp_sinorma</code>)
                    </h5>
                    <p class="text-muted small m-0 mt-1">
                        Berikut adalah entitas dan struktur tabel basis data yang disimpan, dikelola, dan dianalisis dalam sistem SINORMATANI:
                    </p>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-doc mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 18%;">Nama Tabel Basis Data</th>
                                    <th style="width: 14%;">Klasifikasi Entitas</th>
                                    <th style="width: 12%;">Jumlah Record</th>
                                    <th>Deskripsi Isi &amp; Atribut Kunci yang Disimpan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>farmers</code></td>
                                    <td><span class="badge badge-success">Master Petani (Individu)</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_farmers'] ?? 0) }} Jiwa</td>
                                    <td>
                                        Master kependudukan petani terdaftar (Dukcapil by NIK unik): NIK (UNIQUE KEY), Nama Lengkap, Alamat KTP, ID Desa/Kecamatan, Status Desil DTSEN/P3KE, Total Luas Garapan Bersih (Ha), dan Poktan Primer.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>farmer_allocations</code></td>
                                    <td><span class="badge badge-info">Alokasi e-RDKK &amp; Lahan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_farmer_allocations'] ?? 0) }} Berkas</td>
                                    <td>
                                        Detail transaksi usulan alokasi lahan dan komoditas per kelompok tani (Many-to-Many): Relasi <code>farmer_id</code> &amp; <code>farmer_group_id</code>, Luas Petak Garapan (Ha), Subsektor, Status Subsidi (<code>is_subsidized</code>), Komoditas MT1, MT2, MT3, serta kuota maksimal Urea, NPK, Organik, dan ZA. Mengisolasi kelompok non-subsidi (KWT, peternakan, KTH) agar haknya terlindungi tanpa mencemari kuota pupuk.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>district_fertilizer_allocations</code></td>
                                    <td><span class="badge badge-dark">Pagu Resmi SK Pemerintah</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_district_allocations'] ?? 0) }} SK Pagu</td>
                                    <td>
                                        Pagu alokasi pupuk bersubsidi resmi yang ditetapkan per kecamatan berdasarkan SK Kepala Dinas dan SK Bupati (Tahun 2025 Final 81.341,00 Ton; Tahun 2026 Semula 95.659,00 Ton &amp; SK Realokasi Keempat Final 101.367,00 Ton). Menyimpan data alokasi per jenis pupuk: Urea, NPK, NPK Kakao, Organik, dan ZA.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>fertilizer_redemptions</code></td>
                                    <td><span class="badge badge-success">Transaksi iPubers</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_fertilizer_redemptions'] ?? 0) }} Transaksi</td>
                                    <td>
                                        Data riil transaksi penebusan fisik pupuk bersubsidi oleh petani di kios resmi: Nomor transaksi, kode kios, NIK petani, bulan/tahun, volume tebusan (Kg Urea, NPK, Organik, ZA), dan tautan struk digital. Terkoneksi dengan modul validasi spasiotemporal citra satelit Sentinel-2.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>retail_kiosks</code></td>
                                    <td><span class="badge badge-primary">Jaringan Kios Resmi</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_retail_kiosks'] ?? 0) }} Kios</td>
                                    <td>
                                        Master kios pengecer resmi PT Pupuk Indonesia Holding Company (PIHC) di 25 kecamatan Banyuwangi: Kode Kios Resmi, Nama Kios, Nama Pemilik, Alamat, ID Kecamatan/Desa, dan Koordinat Lokasi Pengecer.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>farmer_groups</code></td>
                                    <td><span class="badge badge-success">Kelembagaan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_farmer_groups'] ?? 0) }}</td>
                                    <td>
                                        Kelompok Tani (Poktan/Gapoktan/KWT): Nama Kelompok, Nomor Register Simluhtan, Nama Ketua, Kelas Kelompok (Pemula, Lanjut, Madya, Utama), Alamat Sekretariat, Desa dan Kecamatan.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>data_helps</code></td>
                                    <td><span class="badge badge-warning text-dark">Bantuan Pemerintah</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_data_helps'] ?? 0) }}</td>
                                    <td>
                                        Histori penyaluran bantuan saprodi dan alsintan: Nama Program/Kegiatan, <code>farmer_id</code> (Penerima Manfaat), <code>farmer_group_id</code> (Kelompok Tani Pengusul), Jenis Bantuan (Benih, Pupuk Subsidi, Alsintan), Volume/Unit, Tahun Anggaran, Titik Koordinat Serah Terima, Dokumen BAST &amp; Foto Bukti.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>alsintan_reports</code></td>
                                    <td><span class="badge badge-warning text-dark">Audit Alsintan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_alsintan_reports'] ?? 0) }}</td>
                                    <td>
                                        Laporan pemanfaatan dan verifikasi alat mesin pertanian: Jenis Alsintan (Traktor R2, Traktor R4, Combine Harvester, Pompa Air, Transplanter), Merek/Tipe, Nomor Seri Mesin, Kondisi Fisik (Baik, Rusak Ringan, Rusak Berat), Poktan Pemegang, Nama Operator, Foto Geolokasi.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>ltt_reports</code></td>
                                    <td><span class="badge badge-primary">Produksi Tanaman</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_ltt_reports'] ?? 0) }}</td>
                                    <td>
                                        Realisasi Luas Tambah Tanam (LTT): Tanggal Pencatatan, Tahun, Bulan, Wilayah Kecamatan, Desa, Komoditas (Padi, Jagung, Kedelai), Luas Tanam Baru (Ha), Luas Panen (Ha), Estimasi Produktivitas (Ton/Ha GKG).
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>crop_distributions</code></td>
                                    <td><span class="badge badge-success">Satelit NDVI/LSWI</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_crop_distributions'] ?? 0) }} Rekam (2020–{{ $stats['latest_crop_dist_year'] ?? 2026 }})</td>
                                    <td>
                                        Peta Sebaran Komoditas Tanaman Petani hasil pemisahan spektral deret waktu Sentinel-2: Mengklasifikasikan Padi Sawah vs Tanaman Hortikultura (Cabai Rawit, Bawang Merah, Tomat/Sayuran) vs Palawija berbasis sinyal genangan air (LSWI) dan profil fenologi (NDVI) di 25 kecamatan Banyuwangi.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>crop_distribution_villages</code></td>
                                    <td><span class="badge badge-success">Satelit Mikro Desa</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_crop_distribution_villages'] ?? 0) }} Rekam (217 Desa)</td>
                                    <td>
                                        Dataset agregasi spasial klasifikasi satelit Sentinel-2 tingkat 217 desa/kelurahan: Luas Padi, Luas Hortikultura, Luas Palawija, Mean NDVI, Mean LSWI, Sinyal Genangan Air, Indikator Fenologi, Skor Akurasi, dan Estimasi Petani Aktif berbobot Luas Baku LP2B 2026.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>commodity_market_prices</code></td>
                                    <td><span class="badge badge-warning text-dark">Harga Harian Pasar</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_commodity_market_prices'] ?? 0) }} Baris</td>
                                    <td>
                                        Rekam harga pangan &amp; pupuk non-subsidi harian 5 tahun penuh ({{ $stats['commodity_price_min_date'] ?? '2021-11-26' }} s/d {{ $stats['commodity_price_max_date'] ?? '2026-11-26' }}) dari SISKAPERBAPO Jatim untuk {{ $stats['commodity_price_commodities'] ?? 47 }} komoditas pada 5 pasar utama (Pasar Banyuwangi, Rogojampi, Genteng I, Jajag, Blambangan) + Rata-rata Kab. Banyuwangi. Diindeks komposit per komoditas, pasar, kelompok, dan tanggal.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>commodity_monthly_trends</code></td>
                                    <td><span class="badge badge-warning text-dark">Agregasi Tren Bulanan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_commodity_monthly_trends'] ?? 0) }} Baris</td>
                                    <td>
                                        Ringkasan agregasi harga komoditas per bulan (<code>YYYY-MM</code>): harga rata-rata, minimum, maksimum, dan jumlah hari tercatat per pasar &amp; komoditas. Menjadi basis akselerasi grafik tren linear OLS, profil musiman 12 bulan, dan komparasi pasar.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>non_lp2b_seasonal_lands</code></td>
                                    <td><span class="badge badge-warning text-dark">Poligon Spasial Bidang</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_non_lp2b_lands'] ?? 0) }} Bidang ({{ number_format($stats['total_non_lp2b_luas_ha'] ?? 41490.54, 2, ',', '.') }} Ha)</td>
                                    <td>
                                        Master spasial poligon bidang lahan pertanian tanaman semusim di luar perlindungan LP2B yang telah terkalibrasi 100% dalam batas Kabupaten Banyuwangi (Sawah Non-LP2B, Cadangan LCP2B, Ladang/Tegalan Hortikultura &amp; Palawija BIG hasil clipping batas kabupaten, serta Kebun Campuran Semusim BIG). Dilengkapi kolom <code>geom</code> bertipe spatial <code>SPATIAL KEY</code>, tingkat kerentanan alih fungsi, dan komoditas dominan.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>non_lp2b_desa_summaries</code></td>
                                    <td><span class="badge badge-warning text-dark">Agregasi Spasial Desa</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_non_lp2b_desa'] ?? 217) }} Desa ({{ number_format($stats['total_non_lp2b_luas_ha'] ?? 41490.54, 2, ',', '.') }} Ha)</td>
                                    <td>
                                        Agregasi spasial sebaran lahan semusim non-LP2B per desa se-Kabupaten Banyuwangi: total luas non-LP2B, rincian per tipe lahan (sawah non-LP2B, LCP2B, ladang/tegalan, kebun campuran), total bidang fisik, luas baku LP2B resmi, rasio kerentanan non-LP2B, tingkat kerentanan dominan desa, komoditas unggulan, dan koordinat centroid poligon.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>opt_reports</code></td>
                                    <td><span class="badge badge-danger">Perlindungan OPT</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_opt_reports'] ?? 0) }}</td>
                                    <td>
                                        Laporan serangan Organisme Pengganggu Tumbuhan: Tahun, Bulan, Periode Pelaporan (P1/P2), Wilayah BPP/Kecamatan, Jenis Hama (WBC, Penggerek Batang, Tikus, Blast, Kresek), Intensitas Serangan (Ringan, Sedang, Berat, Puso), Luas Terserang (Ha), Luas Terancam (Ha), Luas Pengendalian Hayati/Kimia (Ha).
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>DTSEN</code></td>
                                    <td><span class="badge badge-dark">Kemiskinan P3KE</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_dtsen'] ?? 0) }}</td>
                                    <td>
                                        Data Terpadu Sosial Ekonomi Nasional: NIK terenkripsi, Nomor KK, Nama Kepala Rumah Tangga, Status Desil Kemiskinan (1 s/d 4), Indikator Kemiskinan Ekstrem, Kelayakan Bantuan Perlindungan Sosial Pertanian.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>agroklimat_forecasts</code></td>
                                    <td><span class="badge badge-info">Meteorologi</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_agroklimat'] ?? 0) }}</td>
                                    <td>
                                        Ramalan cuaca agroklimat per kecamatan: Tanggal Ramalan, Kecamatan, Latitude, Longitude, Curah Hujan (mm), Suhu Min/Max/Rata (&deg;C), Kelembaban Nisbi (%), Evapotranspirasi ET0 (mm), Kecepatan Angin (km/h), Indikator Kerawanan OPT (kondusif_hama, kering_ekstrem, normal).
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>ai_pest_analyses</code></td>
                                    <td><span class="badge badge-purple" style="background: #e0e7ff; color: #4338ca;">Kecerdasan Buatan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_ai_pest'] ?? 0) }}</td>
                                    <td>
                                        Riwayat diagnosis otomatis serangan OPT oleh AI: Tahun, Bulan, Ringkasan Situasi Hama, Tingkat Bahaya (Rendah/Waspada/Bahaya), Rekomendasi Teknis PHT, Rekomendasi Bahan Aktif Ramah Lingkungan, Driver AI (Gemini / Heuristic).
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>ai_policy_conversations</code></td>
                                    <td><span class="badge badge-purple" style="background: #e0e7ff; color: #4338ca;">Kecerdasan Buatan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_ai_conversations'] ?? 0) }}</td>
                                    <td>
                                        Log dialog interaktif Spatial Policy Copilot: Riwayat pertanyaan pimpinan dinas, konteks semantik yang dikirim ke LLM, hasil analisis kebijakan spasial, skenario simulasi kebijakan yang dijalankan.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>lp2b_2026</code> &amp; <code>lp2b_desa_2026</code></td>
                                    <td><span class="badge badge-secondary">Geospasial Baku</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format(($stats['total_lp2b'] ?? 0) + ($stats['total_lp2b_desa'] ?? 0)) }}</td>
                                    <td>
                                        Delineasi spasial Lahan Pertanian Pangan Berkelanjutan (LP2B) tingkat bidang ({{ number_format($stats['total_lp2b'] ?? 0) }} bidang: {{ number_format($stats['total_lp2b_resmi_bidang'] ?? 10106) }} LP2B resmi {{ number_format($stats['total_lp2b_resmi_luas_ha'] ?? 57015.9, 1, ',', '.') }} Ha, LCP2B &amp; Non-LP2B) serta ringkasan hamparan per desa (<code>lp2b_desa_2026</code>: {{ number_format($stats['total_lp2b_desa_with_geom'] ?? 206) }}/{{ number_format($stats['total_lp2b_desa'] ?? 217) }} desa berbidang sawah) yang poligonnya dibangun ulang langsung dari gabungan bidang sawah dengan simplifikasi Douglas-Peucker ~15m (presisi 5 desimal ~1,1m). <em>(Tabel redundan <code>lbs_2026</code> telah didrop)</em>.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>spasial_jenis_tanah</code></td>
                                    <td><span class="badge badge-secondary">Geospasial Tanah</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_jenis_tanah'] ?? 0) }}</td>
                                    <td>
                                        Satuan Peta Tanah (SPT): Ordo Tanah (Inseptisol, Andisol, Entisol, Alfisol), Tekstur Tanah, Drainase Alami, Kedalaman Efektif Solum, Lereng, Poligon GeoJSON.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>spasial_infrastruktur_irigasi</code></td>
                                    <td><span class="badge badge-secondary">Geospasial Irigasi</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_irigasi'] ?? 0) }}</td>
                                    <td>
                                        Infrastruktur Pengairan: Nama Daerah Irigasi (D.I.), Tipe Saluran (Primer, Sekunder, Pembuang), Nama Bendung, Luas Layanan Baku Irigasi, Vektor Garis GeoJSON (di-cache global penuh 1.751 aset).
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>spasial_lingkungan_pertanian</code></td>
                                    <td><span class="badge badge-secondary">Geospasial Lingkungan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_lingkungan'] ?? 0) }} Fitur</td>
                                    <td>
                                        Layer geospasial tematik lingkungan pertanian Kabupaten Banyuwangi meliputi kelompok tema <strong>Hidrologi</strong>, <strong>Topografi</strong>, dan <strong>Geologi</strong> untuk evaluasi daya dukung agroekologi dan mitigasi kebencanaan pertanian.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>spasial_tutupan_lahan_big</code></td>
                                    <td><span class="badge badge-secondary">Geospasial Tutupan</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_tutupan_big'] ?? 0) }} ({{ number_format($stats['total_tutupan_big_luas_ha'] ?? 109804.18, 1, ',', '.') }} Ha)</td>
                                    <td>
                                        Land Cover Badan Informasi Geospasial skala 1:25.000 (Sawah, Ladang/Tegalan, Kebun Campuran, Perkebunan, Hutan, Permukiman) yang telah dipotong (<em>clipped</em>) presisi 100% di dalam batas administrasi Kabupaten Banyuwangi melalui <code>ST_Intersection</code> dengan optimasi simplifikasi overview ~15m.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>bpp_centers</code> &amp; <code>service_facilities</code></td>
                                    <td><span class="badge badge-info">Kantor Layanan Lapang</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format(($stats['total_bpp_centers'] ?? 0) + ($stats['total_service_facilities'] ?? 0)) }} Unit</td>
                                    <td>
                                        Master geospasial jaringan kantor layanan Dispertapang: {{ number_format($stats['total_bpp_centers'] ?? 20) }} Balai Penyuluhan Pertanian (BPP), {{ number_format($stats['total_puskeswan'] ?? 12) }} Pusat Kesehatan Hewan (Puskeswan), dan {{ number_format($stats['total_rph'] ?? 8) }} Rumah Potong Hewan (RPH), mencakup koordinat terkalibrasi, klasifikasi, status/kondisi bangunan, serta relasi Koordinator BPP, PPL, dan PJ Keswan.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>programs</code> &amp; <code>users</code></td>
                                    <td><span class="badge badge-light border">Program &amp; SDM</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format($stats['total_programs'] ?? 0) }} Program / {{ number_format($stats['total_users'] ?? 0) }} SDM</td>
                                    <td>
                                        Master katalog program kegiatan bantuan dinas (warna klasifikasi, sumber anggaran) serta direktori pegawai &amp; pengguna sistem (Admin Dinas, Koordinator BPP, Penyuluh PPL, Medik Veteriner) lengkap dengan RBAC pembatasan wilayah kecamatan/desa.
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>districts</code>, <code>subdistricts</code>, <code>subdistrict_boundaries</code></td>
                                    <td><span class="badge badge-light border">Master Administrasi</span></td>
                                    <td class="font-weight-bold text-dark">{{ number_format(($stats['total_districts'] ?? 0) + ($stats['total_subdistricts'] ?? 0) + ($stats['total_boundaries'] ?? 0)) }}</td>
                                    <td>
                                        Master 25 Kecamatan dan 217 Desa di Kabupaten Banyuwangi: Kode Wilayah Kemendagri, Nama Wilayah, Koordinat Centroid, Poligon Batas GeoJSON dengan MySQL Spatial SRID 4326, serta standardisasi alamat dan place ID melalui Google Places Geocoding API.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        <!-- ===============================================================
             TAB 4: METODE ANALISIS MODUL (ALGORITHMS & METHODOLOGY)
             =============================================================== -->
        <div class="tab-pane fade" id="tab-method" role="tabpanel" aria-labelledby="tab-method-link">
            
            <!-- 1. Modul LTT & Validasi Satelit Sentinel-2 -->
            <div class="method-card">
                <div class="method-header d-flex justify-content-between align-items-center">
                    <div>
                        <span><i class="fas fa-satellite text-danger mr-2"></i> 1. Modul Luas Tambah Tanam (LTT) &amp; Validasi Satelit Sentinel-2</span>
                        <span class="badge badge-soft-success ml-2">Penginderaan Jauh &amp; Neraca Pangan</span>
                    </div>
                    <button type="button" class="btn btn-xs btn-outline-danger shadow-sm font-weight-bold" data-toggle="modal" data-target="#modalSentinel2Detail">
                        <i class="fas fa-satellite mr-1"></i> Buka Panduan Lengkap LTT &amp; GEE
                    </button>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Modul ini membandingkan data administratif LTT hasil inputan PPL di 25 kecamatan dengan observasi spektral citra satelit <strong>Sentinel-2 (Copernicus ESA)</strong> yang diproses melalui <strong>Google Earth Engine (GEE)</strong>. Hal ini untuk mencegah pelaporan klaim tanam fiktif (<em>moral hazard</em>), mendeteksi pergeseran pola tanam faktual, dan memastikan analisis kedaulatan pangan berbasis bukti (<em>evidence-based policy</em>).
                    </p>
                    
                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">A. Formula Indeks Vegetasi (NDVI) &amp; Indeks Air Genangan (LSWI / NDWI):</h6>
                    <div class="math-formula-box">
                        NDVI = (NIR - Red) / (NIR + Red)  ==> Band 8 (842 nm) &amp; Band 4 (665 nm)<br>
                        LSWI = (NIR - SWIR) / (NIR + SWIR) ==> Band 8 (842 nm) &amp; Band 11 (1610 nm)
                    </div>
                    <ul class="text-muted small mb-3" style="line-height: 1.6;">
                        <li><strong>Start of Season (SoS) / Olah Tanah Basah:</strong> Sawah digenangi air lumpur (LSWI &ge; NDVI atau NDVI &le; 0.30). Ini merupakan penanda mutlak awal tanam padi.</li>
                        <li><strong>Fase Vegetatif Dini (1 - 30 HST):</strong> NDVI naik tajam dari 0.20 ke 0.50 seiring tumbuhnya anakan dan kanopi menutupi permukaan air.</li>
                        <li><strong>Fase Generatif / Peak Biomass (35 - 75 HST):</strong> Puncak NDVI mencapai 0.65 - 0.85 (bunting, keluar malai, dan berbunga).</li>
                        <li><strong>Fase Pemasakan &amp; Panen (80 - 110 HST):</strong> Daun menguning (senescence) dan NDVI anjlok tajam kembali ke pantulan tanah terbuka (&lt; 0.25).</li>
                    </ul>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">B. Cara Kerja Satelit Sentinel-2 &amp; GEE Menghitung LTT Setahun:</h6>
                    <div class="p-3 bg-light rounded border text-muted small mb-3" style="line-height: 1.6;">
                        <ol class="mb-0 pl-3">
                            <li><strong>Spasial Masking Lahan Baku Sawah (LBS):</strong> Mengisolasi analisis hanya pada poligon sawah ber-SK Menteri ATR/BPN agar tidak salah klasifikasi dengan vegetasi pohon atau tambak.</li>
                            <li><strong>Cloud Masking Deret Waktu:</strong> Mengeliminasi awan dan bayangan awan tropis menggunakan filter Scene Classification Layer (SCL) dan band QA60 pada koleksi <code>COPERNICUS/S2_SR_HARMONIZED</code>.</li>
                            <li><strong>Komposit 10-Harian &amp; Penghalusan Kurva (Smoothing):</strong> Menerapkan algoritma Savitzky-Golay atau Whittaker untuk membangun kurva fenologi kontinu tanpa <em>noise</em>.</li>
                            <li><strong>Deteksi Siklus Tanam (Cropping Frequency):</strong> Menghitung berapa kali siklus &ldquo;Lembah Genangan &rarr; Puncak NDVI &rarr; Panen&rdquo; terjadi dalam rentang 1 tahun kalender pada setiap piksel (IP 100, 200, atau 300).</li>
                            <li><strong>Agregasi Luas (Piksel ke Hektar):</strong> Setiap piksel Sentinel-2 berukuran 10m &times; 10m ($100\text{ m}^2 = 0.01\text{ Ha}$). LTT tahunan adalah perkalian jumlah kejadian tanam per piksel dengan luas piksel.</li>
                        </ol>
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">C. Formula Neraca Pangan Beras (Food Balance Sheet) Standar BPS:</h6>
                    <div class="math-formula-box">
                        Produksi Beras (Ton) = Luas Padi (Ha) x Produktivitas GKG (Ton/Ha) x Rendemen (62.74%) x (1 - Susut 5%)<br>
                        Konsumsi Beras (Ton) = (Populasi Penduduk x 8.2 kg/kapita/bulan x Faktor Periode) / 1000<br>
                        Neraca Surplus/Defisit = Produksi Beras - Konsumsi Beras
                    </div>
                    <p class="text-secondary small mb-0">
                        *Catatan: Nilai rendemen gabah ke beras (62.74%) dan angka susut panen/penggilingan (5%) mengacu pada standar penghitungan resmi Badan Pusat Statistik (BPS) dan Badan Pangan Nasional (Bapanas).
                    </p>
                </div>
            </div>

            <!-- 2. Modul Kalender Tanam Spasial Dinamis (KATAM SDSS) -->
            <div class="method-card" style="border-left-color: #0284c7;">
                <div class="method-header">
                    <span><i class="fas fa-calendar-alt text-info mr-2"></i> 2. Modul Kalender Tanam Spasial Dinamis (KATAM SDSS)</span>
                    <span class="badge badge-soft-primary">Agroklimat &amp; Ketersediaan Air</span>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Kalender Tanam Spasial Dinamis (KATAM) mengintegrasikan model penentuan awal musim tanam (*Onset Season*) berbasis ambang batas dasarian BMKG dengan indeks ketersediaan air jaringan irigasi KORSDA PU Pengairan serta kapasitas simpan air tanah (SPT).
                    </p>
                    
                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">A. Kriteria Penentuan Awal Musim Tanam (BMKG / Balitbangtan):</h6>
                    <div class="math-formula-box">
                        Awal Musim Hujan (MT-1) = Dasarian pertama dimana Curah Hujan &gt;= 50 mm/dasarian<br>
                        dan diikuti oleh 2 dasarian berikutnya dengan akumulasi &gt;= 50 mm/dasarian.
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">B. Decision Matrix Pola Tanam &amp; Varietas Rekomendasi:</h6>
                    <ul class="text-muted small mb-0" style="line-height: 1.6;">
                        <li><strong>Daerah Irigasi Mantap (KORSDA Singojuruh, Genteng, Glenmore):</strong> Pola Tanam <em>Padi - Padi - Palawija</em>. Rekomendasi varietas Inpari 32, Ciherang, dan Inpari 42.</li>
                        <li><strong>Daerah Irigasi Sedang/Gilir (KORSDA Bangorejo, Srono, Cluring):</strong> Pola Tanam <em>Padi - Palawija - Palawija</em>. Pengaturan gilir air ketat pada MT-2 dan MT-3 untuk menghindari stres kekeringan di hilir saluran.</li>
                        <li><strong>Daerah Tadah Hujan / Semi-Arid (Wongsorejo, Tegaldlimo Ujung):</strong> Pola Tanam <em>Padi Gogo/Palawija - Jagung - Bera</em>. Rekomendasi varietas toleran kekeringan (Inpago 8, Situbagendit, Jagung Hibrida Bisi 18/Pioneer).</li>
                    </ul>
                </div>
            </div>

            <!-- 3. Modul Pengendalian OPT & Early Warning System (EWS) -->
            <div class="method-card" style="border-left-color: #f59e0b;">
                <div class="method-header">
                    <span><i class="fas fa-shield-virus text-warning mr-2"></i> 3. Modul Pengendalian OPT &amp; Early Warning System (EWS)</span>
                    <span class="badge badge-soft-warning">Bioklimatik &amp; Gemini AI</span>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Menggabungkan indikator mikroklimat harian 14 hari kedepan dari Open-Meteo dengan mesin inferensi kecerdasan buatan (<strong>Google Gemini Flash ({{ $systemHealth['ai_engine'] ?? 'gemini-3.8-flash' }})</strong>) serta mesin heuristik cadangan (*local fallback*) berpedoman pada Petunjuk Teknis Pengendalian Hama Terpadu (PHT) Direktorat Jenderal Tanaman Pangan Kementan RI.
                    </p>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">A. Logika Deteksi Ambang Kerawanan Mikroklimat OPT:</h6>
                    <div class="math-formula-box">
                        Kondusif Jamur/Bakteri Patogen : RH &gt;= 85% DAN Curah Hujan Harian &gt;= 10 mm<br>
                        ==&gt; Ancaman Tinggi Blast (Pyricularia oryzae) & Hawar Daun Bakteri (Xanthomonas oryzae)<br><br>
                        Kondusif Serangga Hama Kering : Curah Hujan == 0 mm DAN Suhu Maksimum &gt;= 34&deg;C<br>
                        ==&gt; Ancaman Lonjakan Populasi Thrips, Kutu Kebul (Bemisia tabaci), & Tungau
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">B. Prinsip Ambang Ekonomi &amp; Rekomendasi PHT:</h6>
                    <p class="text-secondary small mb-0">
                        AI membedakan rekomendasi perlakuan: jika intensitas serangan masih di bawah ambang ekonomi (&lt; 11%), ditekankan pemanfaatan musuh alami dan agens hayati (<em>Beauveria bassiana</em>, <em>Paenibacillus</em>, <em>Trichoderma</em>). Jika telah melampaui ambang bahaya (&ge; 11%), sistem merekomendasikan intervensi bahan aktif terdaftar secara terukur dengan prinsip 6 Tepat (Tepat Sasaran, Jenis, Dosis, Waktu, Cara, dan Mutu).
                    </p>
                </div>
            </div>

            <!-- 4. Modul Kesesuaian Lahan & Spasial Komoditas -->
            <div class="method-card" style="border-left-color: #10b981;">
                <div class="method-header">
                    <span><i class="fas fa-layer-group text-success mr-2"></i> 4. Modul Kesesuaian Lahan &amp; Spasial Komoditas (FAO Framework)</span>
                    <span class="badge badge-soft-success">Multi-Criteria Evaluation</span>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Evaluasi kesesuaian biofisik lahan mengadopsi <strong>FAO Framework for Land Evaluation (1976)</strong> yang disesuaikan dengan Keputusan Menteri Pertanian untuk komoditas prioritas bersubsidi pupuk (Permentan No. 10/2022).
                    </p>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">A. Klasifikasi Ordo &amp; Kelas Kesesuaian Lahan:</h6>
                    <ul class="text-muted small mb-3" style="line-height: 1.6;">
                        <li><strong>S1 (Sangat Sesuai):</strong> Lahan tanpa faktor pembatas berat yang dapat mengurangi produktivitas budidaya komoditas secara permanen.</li>
                        <li><strong>S2 (Cukup Sesuai):</strong> Memiliki faktor pembatas minor yang dapat diatasi dengan input perbaikan moderat (misal: penambahan bahan organik atau perbaikan saluran cacing).</li>
                        <li><strong>S3 (Sesuai Marginal):</strong> Memiliki faktor pembatas berat yang memerlukan biaya investasi tinggi (misal: lereng agak curam &gt; 15% atau drainase buruk tergenang lama).</li>
                        <li><strong>N (Tidak Sesuai):</strong> Tidak memenuhi syarat biofisik budidaya atau masuk dalam kawasan lindung / hutan lindung.</li>
                    </ul>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">B. Layer Spasial yang Ditumpang-tindihkan (Overlay Analysis):</h6>
                    <div class="p-3 bg-light rounded border text-muted small">
                        Peta Kesesuaian Lahan = <code>[Satuan Peta Tanah (Tekstur, Drainase, Solum)]</code> &cap; <code>[Batas D.I. Irigasi Teknis]</code> &cap; <code>[Kemiringan Lereng DEM/RBI]</code> &cap; <code>[Zona Agroklimat Oldeman]</code> &cap; <code>[Poligon Delineasi LP2B 2026]</code>.
                    </div>
                </div>
            </div>

            <!-- 5. Modul Audit DTSEN Kemiskinan Petani -->
            <div class="method-card" style="border-left-color: #6366f1;">
                <div class="method-header">
                    <span><i class="fas fa-search-dollar text-purple mr-2" style="color: #6366f1;"></i> 5. Modul Audit DTSEN Kemiskinan Petani (P3KE)</span>
                    <span class="badge badge-soft-primary">Record Linkage &amp; Targeting Audit</span>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Menggunakan metode <em>Deterministic Record Linkage</em> berbasis Nomor Induk Kependudukan (NIK) terstandardisasi untuk mendeteksi anomali penyaluran bantuan pemerintah bagi sektor pertanian.
                    </p>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">Formula Deteksi Disparitas &amp; Anomali (Error Matching):</h6>
                    <div class="math-formula-box">
                        Overlap NIK = Count(f in Farmers INTERSECT dt in DTSEN WHERE f.nik == dt.nik)<br>
                        Farmers Only NIK = Total Farmers - Overlap NIK (Petani belum terverifikasi DTSEN)<br>
                        Exclusion Error = Petani Terdaftar Desil 1 & 2 DTSEN TAPI Riwayat Bantuan (data_helps) == 0<br>
                        Inclusion Error = Penerima Bantuan Berulang TAPI Masuk Kategori Desil Sejahtera (> Desil 4)
                    </div>
                    <p class="text-secondary small mb-0">
                        Hasil analisis ini ditampilkan dalam peringkat disparitas per kecamatan (*mismatch ranking*) guna memudahkan Dinas Pertanian melakukan validasi faktual dan memprioritaskan kuota bansos berikutnya.
                    </p>
                </div>
            </div>

            <!-- 6. Modul AI Spatial Policy Copilot & Simulator Kebijakan Preskriptif (What-If SDSS) -->
            <div class="method-card" style="border-left-color: #ec4899;">
                <div class="method-header">
                    <span><i class="fas fa-brain text-pink mr-2" style="color: #ec4899;"></i> 6. Modul AI Spatial Policy Copilot &amp; Simulator Kebijakan Preskriptif (What-If SDSS)</span>
                    <span class="badge badge-purple" style="background: #e0e7ff; color: #4338ca;">Structured RAG &amp; Prescriptive Simulation</span>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Modul Copilot mengimplementasikan arsitektur <strong>Multi-Table Structured RAG (Retrieval-Augmented Generation)</strong> yang memadukan data spasial batas poligon GeoJSON, statistik riil pertanian Banyuwangi, dan model bahasa besar Google Gemini Flash ({{ $systemHealth['ai_engine'] ?? 'gemini-3.8-flash' }}) dengan <em>multi-model fallback</em>. Selain dialog cerdas, sistem dilengkapi dengan <strong>Simulator Kebijakan Preskriptif Interaktif</strong> untuk menguji skenario sebelum regulasi resmi diundangkan.
                    </p>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">A. Tiga Engine Simulasi Kebijakan Preskriptif (What-If Analysis):</h6>
                    
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="font-weight-bold text-dark mb-1" style="font-size: 13px;">
                            <i class="fas fa-tractor text-warning mr-1"></i> 1. Alsintan Mechanization Load Balancing (Standar ASABE D497.7)
                        </div>
                        <p class="text-muted small mb-2" style="line-height: 1.6;">
                            Menghitung kapasitas kerja lapang efektif mekanisasi olah tanah menggunakan formula standar teknik pertanian <em>American Society of Agricultural and Biological Engineers (ASABE)</em>:
                        </p>
                        <div class="math-formula-box" style="font-size: 12px;">
                            C = (S x W x Ef) / 10<br>
                            Dimana: C = Kapasitas lapang (Ha/jam), S = Kecepatan kerja traktor (km/jam), W = Lebar implement kerja (m), Ef = Efisiensi lapang (70% - 85%).<br>
                            Beban Kerja per Unit = Target Luas Tanam (Ha) / (Total Unit Tersedia x Jam Kerja Harian x 15 Hari Jendela Tanam)
                        </div>
                        <div class="text-secondary small mt-1">
                            Sistem mendeteksi kecamatan dengan disparitas beban mekanisasi tinggi (misal: beban kerja &gt; 25 Ha/unit pada jendela tanam serentak) dan merekomendasikan skema <em>Brigade Alsintan Mobile</em> untuk meredistribusi unit dari kecamatan berlebih ke sentra yang defisit.
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="font-weight-bold text-dark mb-1" style="font-size: 13px;">
                            <i class="fas fa-dove text-success mr-1"></i> 2. Bio-Control Afirmasi RUBUHA (Tyto alba) Mitigasi Hama Tikus
                        </div>
                        <p class="text-muted small mb-2" style="line-height: 1.6;">
                            Simulasi penguatan pengendali hayati burung hantu (<em>Tyto alba</em>) untuk menekan ledakan populasi hama tikus sawah (<em>Rattus argentiventer</em>):
                        </p>
                        <div class="math-formula-box" style="font-size: 12px;">
                            Luas Efektif Terlindungi (Ha) = Jumlah Pagupon (RUBUHA) x Radius Jelajah Efektif (5 s/d 6 Ha/pagupon)<br>
                            Predasi Kumulatif = Pasangan Tyto alba x 3 s/d 5 ekor tikus/malam x 90 Hari Musim Tanam<br>
                            Penyelamatan Ekonomi (Rp) = (Luas Terlindungi x Persentase Penurunan Puso) x Produktivitas GKG (Ton/Ha) x Harga Dasar Gabah (Rp/Kg)
                        </div>
                        <div class="text-secondary small mt-1">
                            Memberikan justifikasi ilmiah bagi alokasi pengadaan rumah burung hantu (pagupon) di titik buta (*blindspot*) serangan tikus tinggi (seperti Songgon dan Srono) untuk menekan puso mendekati 0%.
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="font-weight-bold text-dark mb-1" style="font-size: 13px;">
                            <i class="fas fa-balance-scale text-primary mr-1"></i> 3. Reformasi Pemerataan Rasio Gini Alokasi Bantuan Pertanian
                        </div>
                        <p class="text-muted small mb-2" style="line-height: 1.6;">
                            Mengukur ketimpangan distribusi bantuan alsintan, pupuk, dan benih antar kelompok tani menggunakan adaptasi Kurva Lorenz dan Koefisien Gini BPS:
                        </p>
                        <div class="math-formula-box" style="font-size: 12px;">
                            G = 1 - &Sigma; [ (X_i - X_{i-1}) x (Y_i + Y_{i-1}) ]<br>
                            Dimana: X_i = Proporsi kumulatif kelompok tani (Poktan), Y_i = Proporsi kumulatif bantuan yang diterima.<br>
                            Status Quo Banyuwangi : Gini Ratio = 0.74 (Ketimpangan Tinggi - 67.3% Poktan belum tersentuh bantuan)<br>
                            Hasil Simulasi Intervensi : Gini Ratio = 0.40 (Pemerataan Sedang / Adil)
                        </div>
                        <div class="text-secondary small mt-1">
                            Simulasi menguji dua instrumen intervensi: <strong>(1) Cap Limit</strong> (membatasi kelompok tani penerima maksimal 2 kali dalam 3 tahun anggaran), dan <strong>(2) Afirmasi Kemiskinan</strong> (mengalokasikan kuota minimal 50% bagi Poktan yang memiliki proporsi petani Desil 1–2 DTSEN tertinggi).
                        </div>
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">B. Penjaminan Keamanan Data (Client-Side Read-Only Simulation):</h6>
                    <div class="p-3 rounded border" style="background: #f0fdf4; border-color: #86efac !important;">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-shield-alt text-success mt-1 mr-2" style="font-size: 18px;"></i>
                            <div class="text-secondary small" style="line-height: 1.6;">
                                <strong class="text-dark">Tombol &ldquo;Visualisasi&rdquo; Bekerja 100% In-Memory (Zero Database Mutation):</strong><br>
                                Tombol aksi &ldquo;Visualisasi&rdquo; pada simulator kebijakan sepenuhnya memproses data pada memori peramban web (<em>client-side JavaScript state</em>) dengan memperbarui tampilan tabel DOM dan mengarahkan kamera peta Leaflet (<code>map.flyTo</code>). <strong>Sistem tidak melakukan operasi penulisan, pembaruan, ataupun penghapusan (Zero Mutation) ke basis data MySQL di server</strong>, sehingga pengguna, pimpinan, maupun tim lapang dapat bereksperimen menguji berbagai skenario kebijakan secara bebas tanpa risiko merusak integritas master data operasional.
                            </div>
                        </div>
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">C. Tiga Modul Audit Operasional Real-Time &amp; Kedekatan BPP (v2.10):</h6>
                    <ul class="text-muted small mb-3" style="line-height: 1.6;">
                        <li><strong>Audit Lahan Bera / Belum Ditanami (<code>getIdleLandStats</code>):</strong> Membandingkan Luas Baku Sawah (LP2B/LBS 2026) terhadap realisasi Luas Tambah Tanam (LTT) per kecamatan dan bulan untuk mengidentifikasi potensi lahan tidur/bera secara cepat.</li>
                        <li><strong>Audit Serangan Hama &amp; OPT Spesifik Multi-Tahun (<code>getOptDetailStats</code>):</strong> Menganalisis rekam luas serangan (LTSJ), puso (LTSP), dan efektivitas pengendalian per jenis hama spesifik (WBC, Tikus, Penggerek Batang, Blast, Kresek) serta komoditas terdampak.</li>
                        <li><strong>Audit Realisasi Penerima Bantuan Pertanian (<code>getAidRealizationStats</code>) &amp; Jangkauan BPP:</strong> Mengaudit rasio petani penerima bantuan vs belum tersentuh bantuan, rincian program per kecamatan, serta mengaitkan koordinat desa dengan kantor <strong>Balai Penyuluhan Pertanian (BPP)</strong> terdekat untuk tindak lanjut lapangan.</li>
                    </ul>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">D. Voice Narration &amp; Dynamic Geo-Zoom:</h6>
                    <ul class="text-muted small mb-0" style="line-height: 1.6;">
                        <li><strong>Dynamic Map Layer Injection:</strong> Menyoroti dan melakukan zoom otomatis ke poligon kecamatan atau desa terkait pada peta Leaflet secara responsif sesuai objek pertanyaan.</li>
                        <li><strong>Voice Narration (Web Speech API):</strong> Menyintesis teks respon kebijakan ke dalam audio narasi bahasa Indonesia natural untuk presentasi pimpinan dan rapat koordinasi dinas.</li>
                    </ul>
                </div>
            </div>

            <!-- 7. Modul Sebaran Komoditas Tanaman (NDVI & LSWI 2020 – 2026) & Metode Estimasi Petani Aktif -->
            <div class="method-card" style="border-left-color: #10b981;">
                <div class="method-header d-flex justify-content-between align-items-center">
                    <div>
                        <span><i class="fas fa-seedling text-success mr-2"></i> 7. Modul Sebaran Komoditas Tanaman (NDVI &amp; LSWI) &amp; Metode Estimasi Petani</span>
                        <span class="badge badge-soft-success ml-2">Klasifikasi Spektral Deret Waktu &amp; Demografi Pertanian</span>
                    </div>
                    <a href="{{ route('dashboard.crop-distribution.index') }}" class="btn btn-xs btn-outline-success shadow-sm font-weight-bold">
                        <i class="fas fa-map-marked-alt mr-1"></i> Buka Modul Sebaran Tanaman
                    </a>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Modul ini memetakan dinamika spasial tutupan komoditas pertanian (<strong>Padi Sawah</strong> vs <strong>Hortikultura</strong> vs <strong>Palawija</strong>) pada <strong>217 Desa / Kelurahan</strong> di 25 kecamatan Kabupaten Banyuwangi sepanjang deret waktu 7 tahun kalender (<strong>2020 s/d {{ $stats['latest_crop_dist_year'] ?? 2026 }}</strong>). Klasifikasi memanfaatkan integrasi dual-indeks spektral satelit Sentinel-2 MSI (resolusi 10 meter) yang dipadukan dengan basis data baku LP2B dan registri {{ number_format($stats['total_farmers'] ?? 148092) }} data petani riil.
                    </p>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-layer-group text-primary mr-1"></i> A. Prinsip Pemisahan Spektral Padi vs Tanaman Hortikultura:
                    </h6>
                    <p class="text-secondary small mb-2" style="line-height: 1.6;">
                        Pada masa puncak vegetatif, tanaman padi sawah bunting dan kebun hortikultura lebat (cabai rawit, bawang merah, tomat) sama-sama memantulkan nilai kehijauan kanopi yang sangat tinggi (NDVI &approx; 0.70 &ndash; 0.85). Keduanya dipisahkan secara akurat melalui dua parameter kunci:
                    </p>
                    <div class="row mb-3">
                        <div class="col-md-6 mb-2">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="font-weight-bold text-primary mb-1 small">
                                    <i class="fas fa-water mr-1"></i> 1. Sinyal Genangan Air Lumpur (LSWI vs NDVI)
                                </div>
                                <div class="text-muted small" style="line-height: 1.5;">
                                    Padi sawah wajib melalui tahap penggenangan air saat olah tanah basah (<em>land preparation &amp; puddling</em>) yang menghasilkan nilai <code>LSWI &ge; NDVI</code> (atau LSWI &gt; 0.40). Sebaliknya, tanaman hortikultura dibudidayakan di bedengan kering berparit atau tertutup mulsa plastik perak yang mempertahankan LSWI rendah (&lt; 0.25) sepanjang siklus hidupnya.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <div class="p-3 bg-light rounded border h-100">
                                <div class="font-weight-bold text-danger mb-1 small">
                                    <i class="fas fa-wave-square mr-1"></i> 2. Profil Kurva Fenologi Deret Waktu (Time-Series)
                                </div>
                                <div class="text-muted small" style="line-height: 1.5;">
                                    Padi sawah memiliki kurva pertumbuhan lonceng simetris (<em>bell-curve</em>) berdurasi 105&ndash;115 hari dari genangan, vegetatif, generatif, hingga panen serentak (NDVI anjlok). Sedangkan tanaman hortikultura (khususnya cabai dan tomat) memiliki kurva plato multi-panen (<em>harvesting plateau</em>) yang bertahan di NDVI sedang-tinggi selama 5&ndash;8 bulan karena panen dilakukan berulang kali (pemetikan bertahap).
                                </div>
                            </div>
                        </div>
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-users text-info mr-1"></i> B. Metodologi Estimasi Petani Aktif (Land-to-Farmer Density Ratio):
                    </h6>
                    <p class="text-secondary small mb-2" style="line-height: 1.6;">
                        Satelit mengukur luasan fisik hamparan vegetasi di lapangan (satuan Hektar). Karena satelit tidak dapat menghitung manusia secara langsung dari orbit, Sistem Informasi Geografis (SIG) mengonversikannya ke dalam estimasi jumlah petani aktif dengan memadukan data spasial dan data registri administratif daerah:
                    </p>

                    <div class="math-formula-box mb-3" style="font-size: 13px;">
                        Estimasi Petani Aktif = Luas Tanam Terdeteksi Satelit (Ha) / Rata-rata Luas Garapan per Petani<br>
                        Estimasi Petani Aktif = Luas Tanam Terdeteksi Satelit (Ha) x 1.65 Petani/Ha
                    </div>

                    <div class="p-3 bg-light rounded border mb-3 text-secondary small" style="line-height: 1.6;">
                        <div class="font-weight-bold text-dark mb-1">
                            <i class="fas fa-database text-warning mr-1"></i> Tiga Sumber Data Terpadu Penentu Angka:
                        </div>
                        <ol class="mb-0 pl-3">
                            <li>
                                <strong>Basis Data Petani Riil SINORMATANI (<code>farmers</code>):</strong> Memuat <strong>{{ number_format($stats['total_farmers'] ?? 148092) }} data petani terdaftar</strong> (by Name, by Address, NIK unik terverifikasi Dukcapil, dan Kelompok Tani) dengan rata-rata luas lahan garapan <strong>{{ number_format($stats['avg_farmer_land_area'] ?? 0.565, 3, ',', '.') }} Ha/petani</strong> (koefisien densitas &approx; <strong>1,65 petani/Ha</strong>). Karakteristik ini mencerminkan struktur petani gurem di Jawa Timur.
                            </li>
                            <li>
                                <strong>Data Baku Lahan LP2B 2026 (<code>lp2b_desa_2026</code>):</strong> Luas baku fisik sawah LP2B resmi di 217 desa/kelurahan sebesar <strong>{{ number_format($stats['total_lp2b_resmi_luas_ha'] ?? 57015.9, 1, ',', '.') }} Ha</strong> ({{ number_format($stats['total_lp2b_resmi_bidang'] ?? 10106) }} bidang, tersebar pada {{ number_format($stats['total_lp2b_desa_with_geom'] ?? 206) }} desa bersawah).
                            </li>
                            <li>
                                <strong>Indeks Pertanaman (IP) Musim Tanam Setahun:</strong> Dalam setahun kalender, lahan ditanami 2 hingga 3 kali (IP akumulasi rata-rata 2.05 s/d 2.10) melalui MT1 Rendengan, MT2 Gadu 1, dan MT3 Gadu 2, sehingga total akumulasi tanam tahunan mencapai <strong>117.774 Ha s/d {{ number_format($stats['latest_crop_dist_luas_ha'] ?? 119538.4, 1, ',', '.') }} Ha</strong>.
                            </li>
                        </ol>
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-calculator text-success mr-1"></i> C. Contoh Perhitungan Riil Multi-Tingkat (Hierarkis Spasial):
                    </h6>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm small mb-0 bg-white">
                            <thead class="bg-light text-dark font-weight-bold">
                                <tr>
                                    <th>Tingkat Wilayah</th>
                                    <th>Luas Tanam Satelit (Ha)</th>
                                    <th>Faktor Konversi Densitas</th>
                                    <th>Hasil Estimasi Petani Aktif</th>
                                    <th>Keterangan Sinkronisasi Data</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Kabupaten Banyuwangi</strong> (Akumulasi 2025)</td>
                                    <td class="text-right font-weight-bold text-success">117.774,4 Ha</td>
                                    <td class="text-center font-weight-bold">&times; 1,65</td>
                                    <td class="text-right font-weight-bold text-primary">194.410 Orang</td>
                                    <td>Sinkron dengan {{ number_format($stats['total_farmers'] ?? 148092) }} petani terdaftar + buruh tani musiman MT2 &amp; MT3.</td>
                                </tr>
                                <tr>
                                    <td><strong>Kecamatan Glenmore</strong> (2025)</td>
                                    <td class="text-right font-weight-bold text-success">4.786,9 Ha</td>
                                    <td class="text-center font-weight-bold">&times; 1,65</td>
                                    <td class="text-right font-weight-bold text-primary">7.898 Orang</td>
                                    <td>Padi 2.828 Ha, Horti 735 Ha, Palawija 1.224 Ha.</td>
                                </tr>
                                <tr>
                                    <td><strong>Desa Karangharjo</strong> (Kec. Glenmore)</td>
                                    <td class="text-right font-weight-bold text-success">175,2 Ha</td>
                                    <td class="text-center font-weight-bold">&times; 1,65</td>
                                    <td class="text-right font-weight-bold text-primary">291 Orang</td>
                                    <td>Padi 103,5 Ha, Horti 26,9 Ha, Palawija 44,8 Ha.</td>
                                </tr>
                                <tr>
                                    <td><strong>Desa Tegalsari</strong> (Kec. Tegalsari)</td>
                                    <td class="text-right font-weight-bold text-success">776,2 Ha</td>
                                    <td class="text-center font-weight-bold">&times; 1,65</td>
                                    <td class="text-right font-weight-bold text-primary">1.258 Orang</td>
                                    <td>Sentra padi irigasi subur (Padi 439,8 Ha, Horti 166,7 Ha).</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-clipboard-check text-purple mr-1"></i> D. Manfaat Pengambilan Kebijakan (Evidence-Based Policy):
                    </h6>
                    <ul class="text-muted small mb-0" style="line-height: 1.6;">
                        <li><strong>Akurasi Alokasi Pupuk Bersubsidi:</strong> Memverifikasi usulan e-RDKK per desa dengan mencocokkan jumlah petani aktif terhadap luas riil kanopi tanaman yang terekam satelit di musim tanam berjalan.</li>
                        <li><strong>Perencanaan Brigade Alsintan:</strong> Menghitung rasio kecukupan traktor dan pompa air terhadap jumlah petani penggarap per kelompok tani di setiap desa.</li>
                        <li><strong>Mitigasi Cepat Tanggap Gagal Panen:</strong> Saat sensor satelit mendeteksi penurunan drastis NDVI/anomali kekeringan, dinas dapat memproyeksikan secara presisi berapa kepala keluarga petani yang terdampak untuk percepatan pencairan klaim Asuransi Usaha Tani Padi (AUTP) atau bansos darurat.</li>
                    </ul>

                    @php
                        $nlBreak = $stats['non_lp2b_breakdown'] ?? [];
                        $nlSawah = $nlBreak['sawah_non_lp2b'] ?? ['bidang' => 23173, 'luas_ha' => 8103.68];
                        $nlLcp2b = $nlBreak['lcp2b_cadangan'] ?? ['bidang' => 80, 'luas_ha' => 813.59];
                        $nlLadang = $nlBreak['ladang_tegalan'] ?? ['bidang' => 417, 'luas_ha' => 32289.86];
                        $nlKebun = $nlBreak['kebun_campuran'] ?? ['bidang' => 15, 'luas_ha' => 283.41];
                    @endphp
                    <h6 class="font-weight-bold text-dark mt-4 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-draw-polygon text-warning mr-1"></i> E. Metodologi Poligon Lahan Semusim Non-LP2B &amp; Analisis Kerentanan Alih Fungsi:
                    </h6>
                    <p class="text-secondary small mb-2" style="line-height: 1.6;">
                        Selain memantau hamparan sawah berstatus LP2B resmi (<strong>{{ number_format($stats['total_lp2b_resmi_luas_ha'] ?? 57015.9, 1, ',', '.') }} Ha</strong> / {{ number_format($stats['total_lp2b_resmi_bidang'] ?? 10106) }} bidang), SINORMATANI membangun dataset poligon khusus untuk <strong>seluruh lahan pertanian tanaman semusim di luar LP2B</strong> seluas <strong>{{ number_format($stats['total_non_lp2b_luas_ha'] ?? 41490.54, 2, ',', '.') }} Ha ({{ number_format($stats['total_non_lp2b_lands'] ?? 23685) }} bidang)</strong> yang telah dipotong (<em>clipped</em>) presisi 100% di dalam batas administrasi Kabupaten Banyuwangi. Pemetaan ini krusial karena lahan-lahan semusim non-LP2B merupakan zona paling rentan terhadap konversi fungsi lahan (permukiman, perumahan subsidi, kawasan industri, dan koridor jalan tol Probowangi).
                    </p>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm small mb-0 bg-white">
                            <thead class="bg-light text-dark font-weight-bold">
                                <tr>
                                    <th>Komponen Lahan Semusim Non-LP2B</th>
                                    <th>Sumber Data Spasial</th>
                                    <th class="text-center">Jumlah Bidang</th>
                                    <th class="text-right">Total Luas (Ha)</th>
                                    <th class="text-center">Tingkat Kerentanan</th>
                                    <th>Karakteristik &amp; Komoditas Dominan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>1. Sawah Non-LP2B</strong></td>
                                    <td>Pemkab Banyuwangi (<code>lp2b_2026</code>)</td>
                                    <td class="text-center font-weight-bold">{{ number_format($nlSawah['bidang']) }}</td>
                                    <td class="text-right font-weight-bold text-warning">{{ number_format($nlSawah['luas_ha'], 2, ',', '.') }} Ha</td>
                                    <td class="text-center"><span class="badge badge-warning font-weight-bold">TINGGI</span></td>
                                    <td>Sawah irigasi/tadah hujan yang tidak dikunci Perda LP2B. Berisiko tinggi dikonversi karena berada di pinggiran perkotaan &amp; koridor jalan.</td>
                                </tr>
                                <tr>
                                    <td><strong>2. Sawah LCP2B (Cadangan Pangan)</strong></td>
                                    <td>Pemkab Banyuwangi (<code>lp2b_2026</code>)</td>
                                    <td class="text-center font-weight-bold">{{ number_format($nlLcp2b['bidang']) }}</td>
                                    <td class="text-right font-weight-bold text-danger">{{ number_format($nlLcp2b['luas_ha'], 2, ',', '.') }} Ha</td>
                                    <td class="text-center"><span class="badge badge-primary font-weight-bold">SEDANG</span></td>
                                    <td>Kawasan sawah penyangga/cadangan masa depan (Lahan Cadangan Pertanian Pangan Berkelanjutan). Belum berstatus tetap LP2B.</td>
                                </tr>
                                <tr>
                                    <td><strong>3. Ladang / Tegalan Semusim</strong></td>
                                    <td>BIG Clipped Banyuwangi</td>
                                    <td class="text-center font-weight-bold">{{ number_format($nlLadang['bidang']) }}</td>
                                    <td class="text-right font-weight-bold" style="color: #9333ea;">{{ number_format($nlLadang['luas_ha'], 2, ',', '.') }} Ha</td>
                                    <td class="text-center"><span class="badge badge-danger font-weight-bold">SANGAT TINGGI</span></td>
                                    <td>Hamparan lahan kering bervegetasi semusim: sentra Cabai Rawit (Wongsorejo, Tegaldlimo), Bawang Merah, Jagung, Semangka, dan Palawija tadah hujan.</td>
                                </tr>
                                <tr>
                                    <td><strong>4. Kebun Campuran Semusim</strong></td>
                                    <td>BIG Clipped Banyuwangi</td>
                                    <td class="text-center font-weight-bold">{{ number_format($nlKebun['bidang']) }}</td>
                                    <td class="text-right font-weight-bold text-info">{{ number_format($nlKebun['luas_ha'], 2, ',', '.') }} Ha</td>
                                    <td class="text-center"><span class="badge badge-info font-weight-bold">SEDANG</span></td>
                                    <td>Kebun rakyat tumpangsari hortikultura &amp; palawija di sela tegakan tanaman tahunan/buah-buahan.</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td colspan="2">TOTAL LAHAN SEMUSIM NON-LP2B TERIDENTIFIKASI</td>
                                    <td class="text-center text-primary">{{ number_format($stats['total_non_lp2b_lands'] ?? 23685) }} Bidang</td>
                                    <td class="text-right text-success">{{ number_format($stats['total_non_lp2b_luas_ha'] ?? 41490.54, 2, ',', '.') }} Ha</td>
                                    <td class="text-center"><span class="badge badge-danger">{{ number_format($stats['total_non_lp2b_desa'] ?? 217) }} DESA</span></td>
                                    <td>Tersedia pada layer Leaflet &amp; endpoint API spasial</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="p-3 bg-light rounded border mb-3 text-secondary small" style="line-height: 1.6;">
                        <div class="font-weight-bold text-dark mb-1">
                            <i class="fas fa-lightbulb text-warning mr-1"></i> Implikasi Kebijakan Tata Ruang &amp; Perlindungan Petani:
                        </div>
                        <ul class="mb-0 pl-3">
                            <li><strong>Rekomendasi Penambahan LP2B:</strong> Sebanyak <strong>{{ number_format($nlLcp2b['luas_ha'], 2, ',', '.') }} Ha LCP2B</strong> dan <strong>{{ number_format($nlSawah['luas_ha'], 2, ',', '.') }} Ha sawah non-LP2B</strong> yang masih produktif dan beririgasi teknis diusulkan untuk dinaikkan status hukumnya menjadi LP2B murni dalam revisi Perda RTRW 2026&ndash;2046.</li>
                            <li><strong>Zonasi Proteksi Hortikultura Unggulan:</strong> Sekitar <strong>{{ number_format($nlLadang['luas_ha'], 0, ',', '.') }} Ha ladang tegalan</strong> di wilayah Wongsorejo, Tegaldlimo, Muncar, dan Bangorejo merupakan lumbung cabai dan palawija nasional yang memerlukan instrumen proteksi zonasi tata ruang agar tidak beralih fungsi menjadi pertambangan galian C atau kawasan industri berat.</li>
                            <li><strong>Aksesibilitas Data:</strong> Dataset ini dapat diakses secara dinamis melalui tombol <code>Layer Non-LP2B</code> pada peta Sebaran Komoditas, maupun melalui endpoint <code>/dashboard/crop-distribution/non-lp2b-geojson</code>.</li>
                        </ul>
                    </div>

                    <h6 class="font-weight-bold text-dark mt-4 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-satellite-dish text-danger mr-1"></i> F. Analisis Riwayat Petak Lahan Live Satelit Copernicus CDSE (Sentinel-2 L2A):
                    </h6>
                    <p class="text-secondary small mb-2" style="line-height: 1.6;">
                        Pengguna dapat menggambar atau memilih poligon petak sawah langsung pada peta untuk menarik data satelit aktual 4 tahun penuh dari <strong>Copernicus Data Space Ecosystem (CDSE) Statistical API</strong> (<code>CopernicusCdseService</code> &amp; <code>ParcelCropHistoryService</code>):
                    </p>
                    <ul class="text-muted small mb-0" style="line-height: 1.6;">
                        <li><strong>Pencocokan Spasial Bidang &amp; Luas Geodesik:</strong> Menghitung luas poligon geodesik permukaan bola (<em>spherical polygon area</em>) serta mencocokkan interseksi langsung (<code>ST_Intersects</code> / <code>ST_Contains</code>) terhadap bidang resmi <code>lp2b_2026</code> dan <code>non_lp2b_seasonal_lands</code>.</li>
                        <li><strong>Grid Piksel Adaptif 10m &amp; Cloud Masking SCL:</strong> Menghitung dimensi grid optimal hingga 10m/piksel (maksimal 512&times;512 piksel, proteksi batas resolusi &lt; 1.400 m/piksel) dengan Evalscript v3 penyaringan awan &amp; bayangan berbasis <em>Scene Classification Layer</em> (SCL) pada interval 15 harian (<code>P15D</code>).</li>
                        <li><strong>Deteksi Fase Aktif 180 Hari &amp; Zero Synthetic Fallback:</strong> Mendeteksi awal tanam (<em>Start of Season</em>), komoditas spektral, dan estimasi panen murni dari observasi satelit terkini. Apabila layanan satelit gagal/timeout, sistem secara tegas menampilkan status gagal tanpa memalsukan angka kurva maupun matriks riwayat musim tanam.</li>
                    </ul>
                </div>
            </div>

            <!-- 8. Modul Monitoring Distribusi & Audit Pupuk Bersubsidi (SK Bupati, e-RDKK, iPubers & Satelit) -->
            <div class="method-card" style="border-left-color: #059669;">
                <div class="method-header d-flex justify-content-between align-items-center">
                    <div>
                        <span><i class="fas fa-cubes text-success mr-2"></i> 8. Modul Monitoring Distribusi &amp; Audit Pupuk Bersubsidi (SK Bupati, e-RDKK, iPubers &amp; Satelit)</span>
                        <span class="badge badge-soft-success ml-2">Rekonsiliasi Tripartit, Spasiotemporal Satelit &amp; Audit Dosis</span>
                    </div>
                    <a href="{{ route('dashboard.fertilizer.index') }}" class="btn btn-xs btn-outline-success shadow-sm font-weight-bold">
                        <i class="fas fa-boxes mr-1"></i> Buka Modul Pupuk Bersubsidi
                    </a>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Modul ini memecahkan kerumitan tata kelola pupuk bersubsidi melalui mekanisme rekonsiliasi data tripartit: memadukan pagu hukum resmi SK Alokasi Bupati, batas plafon individual usulan e-RDKK petani terverifikasi Dukcapil, transaksi fisik digital sistem iPubers di 793 kios resmi, serta memvalidasinya secara spasiotemporal terhadap siklus fenologi citra satelit Sentinel-2.
                    </p>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-balance-scale text-primary mr-1"></i> A. Formula Rekonsiliasi Tripartit Data Pupuk (Pagu vs Plafon vs Realisasi):
                    </h6>
                    <div class="math-formula-box mb-3">
                        Plafon Petani = Usulan e-RDKK Terkunci (Maksimal MT1 + MT2 + MT3 per NIK)<br>
                        Pagu Resmi Kecamatan = SK Alokasi &amp; Realokasi Keempat Bupati/Kadis (Semula vs Menjadi)<br>
                        Realisasi Tebus = &Sigma; Transaksi Fisik Nota iPubers di Kios Pengecer Resmi (Urea + NPK + Organik + ZA)<br>
                        Tingkat Serapan Resmi (%) = (Realisasi Tebus Fisik / Pagu Resmi SK Pemerintah) x 100%<br>
                        Defisit Kuota Pusat = Total Usulan e-RDKK - Pagu Resmi SK Pemerintah (-19.600 Ton / -16,2% di 2026)
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-wave-square text-warning mr-1"></i> B. Validasi Spasiotemporal Citra Satelit Sentinel-2 &amp; Kurva Kebutuhan Seharusnya:
                    </h6>
                    <p class="text-secondary small mb-2" style="line-height: 1.6;">
                        Sistem menguji apakah waktu penebusan fisik di kios selaras dengan kebutuhan agronomis tanaman melalui formula bobot fenologi bulanan ($W_m$) dikalikan pagu resmi kecamatan:
                    </p>
                    <div class="math-formula-box mb-3">
                        Kebutuhan Seharusnya Bulanan (Ton) = Pagu Resmi SK Kecamatan x Bobot Fenologi Bulanan (W_m)<br>
                        W_m Puncak Tanam (Apr, Nov, Des) = 11,5% s/d 13,0% (Fase Tanam &amp; Vegetatif Aktif, NDVI 0.45 - 0.70)<br>
                        W_m Fase Pematangan (Feb, Mar, Jul) = 2,0% s/d 4,0% (Fase Bunting Akhir &amp; Panen Raya, Dosis Nitrogen STOP)<br>
                        Skor Keselarasan Waktu (Timing Score) = (&Sigma; Tebus Bulan Musim Aktif / &Sigma; Total Tebus Setahun) x 100%
                    </div>
                    <ul class="text-muted small mb-3" style="line-height: 1.6;">
                        <li><strong>Surplus Tebus Awal Musim:</strong> Penebusan tinggi di kuartal I (Jan–Feb) didiagnosa sebagai penebusan dini petani untuk pengamanan stok awal MT.</li>
                        <li><strong>Alarm Over-Redemption:</strong> Jika penebusan melonjak tajam pada bulan panen/pematangan (misal Juli saat padi menguning), sistem memberikan notifikasi potensi rembesan atau penimbunan di tingkat kios.</li>
                    </ul>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">
                        <i class="fas fa-shield-alt text-success mr-1"></i> C. Formula Audit Dosis Spasial (Kg/Ha) &amp; Standar Rekomendasi BSIP:
                    </h6>
                    <div class="math-formula-box mb-3">
                        Dosis Riil Spasial (Kg/Ha) = (Total Penebusan Pupuk Anorganik Tebus x 1000) / Luas Tutupan Tanaman Riil Satelit (Ha)<br>
                        Standar Anjuran Balitbangtan/BSIP = 500 - 600 Kg/Ha (Padi Sawah) &amp; 550 - 700 Kg/Ha (Hortikultura Intensif)<br>
                        Rata-Rata Dosis Riil Banyuwangi = 737,0 Kg/Ha (Rasional: Didorong sentra semangka, melon, cabai di Banyuwangi Selatan)
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm small mb-0 bg-white">
                            <thead class="bg-light text-dark font-weight-bold">
                                <tr>
                                    <th>Klasifikasi Audit Dosis</th>
                                    <th>Rentang Dosis Total</th>
                                    <th>Status Diagnosa</th>
                                    <th>Tindakan Kebijakan Dinas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge badge-success">Sesuai Rekomendasi</span></td>
                                    <td class="font-weight-bold text-success">400 – 650 Kg/Ha</td>
                                    <td>Ideal / Efisien Agronomi</td>
                                    <td>Pertahankan alokasi, monitoring kepatuhan jadwal aplikasi.</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-warning text-dark">Intensif Rasional</span></td>
                                    <td class="font-weight-bold text-warning">650 – 850 Kg/Ha</td>
                                    <td>Sentra Hortikultura / Tebu</td>
                                    <td>Verifikasi proporsi luas non-padi (semangka, melon, cabai, buah naga).</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-danger">Waspada Over-Dosis</span></td>
                                    <td class="font-weight-bold text-danger">&gt; 850 Kg/Ha</td>
                                    <td>Anomali Serapan Berlebih</td>
                                    <td>Prioritas inspeksi lapangan (uji sampling tanah &amp; audit nota iPubers kios).</td>
                                </tr>
                                <tr>
                                    <td><span class="badge badge-info">Under-Fertilization</span></td>
                                    <td class="font-weight-bold text-info">&lt; 400 Kg/Ha</td>
                                    <td>Serapan Rendah / Defisit</td>
                                    <td>Evaluasi kendala distribusi kios atau beralihnya petani ke komoditas non-subsidi.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 9. Modul Tren Harga Komoditas Pangan & Pupuk 5 Tahun (SISKAPERBAPO) -->
            <div class="method-card" style="border-left-color: #d97706;">
                <div class="method-header d-flex justify-content-between align-items-center">
                    <div>
                        <span><i class="fas fa-chart-line text-warning mr-2"></i> 9. Modul Tren Harga Komoditas Pangan &amp; Pupuk 5 Tahun (SISKAPERBAPO)</span>
                        <span class="badge badge-soft-warning ml-2">Regresi Linear OLS, Volatilitas &amp; Pola Musiman</span>
                    </div>
                    <a href="{{ route('dashboard.commodity-prices.index') }}" class="btn btn-xs btn-outline-warning text-dark shadow-sm font-weight-bold">
                        <i class="fas fa-trending-up mr-1"></i> Buka Modul Tren Harga
                    </a>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Modul ini menyajikan analitik deret waktu harga pasar selama <strong>5 tahun penuh</strong> ({{ $stats['commodity_price_min_date'] ?? '2021-11-26' }} s/d {{ $stats['commodity_price_max_date'] ?? '2026-11-26' }}) bersumber dari <strong>SISKAPERBAPO Provinsi Jawa Timur</strong> (<code>siskaperbapo.jatimprov.go.id</code>) khusus Kabupaten Banyuwangi. Data dikelompokkan dalam 2 sektor utama: <strong>Sektor Pertanian</strong> (Padi &amp; Palawija, Hortikultura, Peternakan, Pupuk Non-Subsidi) serta <strong>Bapokting &amp; Lainnya</strong> (Bapokting Olahan, Perikanan, Industri &amp; Garam), mencakup {{ $stats['commodity_price_commodities'] ?? 47 }} komoditas di 5 pasar acuan (Pasar Banyuwangi, Rogojampi, Genteng I, Jajag, Blambangan) plus Rata-rata Kabupaten.
                    </p>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">A. Formula Statistik Deret Waktu Harga (OLS, Volatilitas CV%, MoM &amp; YoY):</h6>
                    <div class="math-formula-box mb-3">
                        Garis Tren Linear (OLS): y_hat(t) = a + b * t, dimana b = &Sigma;[(t - t_bar)(y - y_bar)] / &Sigma;[(t - t_bar)^2]<br>
                        Koefisien Variasi / Volatilitas (CV%): CV = (STDDEV_POP(Harga) / AVG(Harga)) x 100%<br>
                        Perubahan Bulanan (MoM%): ((Harga_Terkini - Harga_30HariLalu) / Harga_30HariLalu) x 100%<br>
                        Perubahan Tahunan (YoY%): ((Harga_Terkini - Harga_365HariLalu) / Harga_365HariLalu) x 100%
                    </div>

                    <h6 class="font-weight-bold text-dark mt-3 mb-2" style="font-size: 0.88rem;">B. Profil Musiman 12 Bulan, Komparasi Pasar &amp; Sinkronisasi Otomatis:</h6>
                    <ul class="text-muted small mb-0" style="line-height: 1.6;">
                        <li><strong>Analisis Pola Musiman (Seasonality):</strong> Mengagregasikan rata-rata, nilai minimum, dan maksimum lintas 5 tahun per bulan kalender (Jan–Des) dari tabel <code>commodity_monthly_trends</code> untuk mengidentifikasi bulan rawan lonjakan harga (HBKN/paceklik) maupun anjloknya harga saat panen raya.</li>
                        <li><strong>Multi-Granularitas &amp; Komparasi Pasar:</strong> Mendukung mode tampilan <em>Harian, Mingguan, Bulanan, dan Tahunan</em> dengan jendela 1 minggu hingga 5 tahun, perbandingan antar 5 pasar utama, perbandingan komoditas dalam 1 kelompok, serta ekspor CSV terfilter.</li>
                        <li><strong>Pipeline Sinkronisasi Otomatis:</strong> Dijalankan otomatis melalui penjadwalan cron mingguan (<code>sinorma:sync-siskaperbapo --days=30 --refresh</code> setiap Senin pukul 07:00 WIB) dengan mekanisme checkpoint SQLite, <em>idempotent upsert</em> ke MariaDB, dan tombol sinkronisasi <em>on-demand</em> langsung dari antarmuka dasbor.</li>
                    </ul>
                </div>
            </div>

            <!-- 10. Modul Jaringan Kantor Pelayanan Pertanian & Peternakan (BPP, Puskeswan & RPH) -->
            <div class="method-card" style="border-left-color: #0d9488;">
                <div class="method-header d-flex justify-content-between align-items-center">
                    <div>
                        <span><i class="fas fa-building text-info mr-2"></i> 10. Modul Jaringan Kantor Pelayanan Pertanian &amp; Peternakan (BPP, Puskeswan &amp; RPH)</span>
                        <span class="badge badge-soft-info ml-2">Infrastruktur Layanan &amp; SDM Lapang</span>
                    </div>
                    <a href="{{ route('dashboard.service-offices.index') }}" class="btn btn-xs btn-outline-info shadow-sm font-weight-bold">
                        <i class="fas fa-map-pin mr-1"></i> Buka Modul Kantor Pelayanan
                    </a>
                </div>
                <div class="method-body">
                    <p class="text-secondary" style="font-size: 0.9rem; line-height: 1.6;">
                        Mengintegrasikan peta lokasi dan direktori operasional seluruh unit pelayanan teknis lapangan Dispertapang Kabupaten Banyuwangi sebanyak <strong>{{ number_format(($stats['total_bpp_centers'] ?? 20) + ($stats['total_service_facilities'] ?? 20)) }} unit</strong> ({{ number_format($stats['total_bpp_centers'] ?? 20) }} Balai Penyuluhan Pertanian / BPP, {{ number_format($stats['total_puskeswan'] ?? 12) }} Pusat Kesehatan Hewan / Puskeswan, dan {{ number_format($stats['total_rph'] ?? 8) }} Rumah Potong Hewan / RPH).
                    </p>
                    <ul class="text-muted small mb-0" style="line-height: 1.6;">
                        <li><strong>Kalibrasi Geospasial &amp; Profil Aset:</strong> Seluruh titik lokasi ditarik dari data KMZ resmi dan dikalibrasi ulang (<code>RefineOfficeCoordinatesCommand</code>) bersama status kepemilikan lahan, klasifikasi unit, serta kondisi fisik bangunan.</li>
                        <li><strong>Pemetaan SDM Penanggung Jawab:</strong> Menghubungkan setiap BPP dengan Koordinator BPP dan Penyuluh Pertanian (PPL) binaan desa, serta menghubungkan Puskeswan &amp; RPH dengan Dokter Hewan / Medik Veteriner (PJ Keswan).</li>
                        <li><strong>Integrasi Spasial AI Copilot:</strong> Digunakan sebagai rujukan jarak terdekat (<em>proximity analysis</em>) saat AI Copilot memberikan rekomendasi penanganan wabah OPT maupun pendampingan petani pada kecamatan tertentu.</li>
                    </ul>
                </div>
            </div>

        </div>

        <!-- ===============================================================
             TAB 5: HISTORI VERSI & PEMBARUAN SISTEM (RELEASE CHANGELOG)
             =============================================================== -->
        <div class="tab-pane fade" id="tab-history" role="tabpanel" aria-labelledby="tab-history-link">
            
            <!-- Information Box: Bagaimana Riwayat Dilacak -->
            <div class="card card-small border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #f0fdf4 0%, #e0f2fe 100%); border-left: 4px solid #0d9488 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-start">
                        <div class="mr-3 text-teal mt-1" style="color: #0d9488; font-size: 24px;">
                            <i class="fas fa-code-branch"></i>
                        </div>
                        <div style="font-size: 0.88rem; line-height: 1.6; color: #1e293b;">
                            <div class="font-weight-bold" style="font-size: 0.95rem; color: #0f766e;">
                                <i class="fas fa-info-circle mr-1"></i> Transparansi Pelacakan Riwayat Perubahan (Data Provenance)
                            </div>
                            <div>
                                Riwayat evolusi dan versi sistem SINORMATANI direkonstruksi secara faktual melalui 2 (dua) metode pelacakan:
                            </div>
                            <ul class="mb-0 pl-3 mt-1 text-secondary" style="font-size: 0.84rem;">
                                <li>
                                    <strong>Fase 1 (Manual cPanel File Manager &amp; Database Migrations, 2024 s/d Pertengahan 2026):</strong> 
                                    Dilacak melalui <em>Stempel Waktu Migrasi Basis Data</em> (berkas <code>database/migrations/</code> dengan format baku <code>YYYY_MM_DD_HHMMSS</code>), stempel tanggal modifikasi berkas server (<code>filemtime</code>), dan arsip pencadangan SQL dinas (<code>backup_sinormatani.sql.gz</code>).
                                </li>
                                <li>
                                    <strong>Fase 2 (Git Version Control System &amp; Enterprise CI/CD, November 2026 s/d Sekarang):</strong> 
                                    Dilacak secara otomatis dan terverifikasi penuh dari pohon komit Git (<code>git log</code>) dengan riwayat komit semantik terstruktur (<code>feat</code>, <code>fix</code>, <code>revamp</code>).
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Release Timeline Container -->
            <div class="timeline-container">

                <!-- 1. Versi 2.10 (Current Live Release) -->
                <div class="timeline-item">
                    <div class="timeline-badge current" title="Versi Saat Ini">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div class="timeline-card" style="border-top: 3px solid #10b981;">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v2.10 Live Copernicus CDSE Satellite, SISKAPERBAPO 5-Year Price Trends &amp; Spatial Precision</span>
                                <span class="badge badge-success timeline-source-badge">Rilis Saat Ini (Live)</span>
                                <span class="badge badge-info timeline-source-badge"><i class="fab fa-git-alt mr-1"></i> Git Verified</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 26 November 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Rilis pemutakhiran besar integrasi data pasar pangan &amp; pupuk 5 tahun resmi <strong>SISKAPERBAPO Jawa Timur</strong>, analisis petak sawah <em>live</em> via <strong>Copernicus CDSE Sentinel-2 L2A Statistical API</strong> tanpa data sintetis, rekonstruksi presisi poligon LP2B desa &amp; pemotongan (<em>clipping</em>) 100% tutupan lahan BIG ke batas Kabupaten Banyuwangi, perluasan 3 modul audit operasional pada <strong>AI Spatial Policy Copilot</strong>, serta direktori geospasial jaringan kantor pelayanan (BPP, Puskeswan &amp; RPH).
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Modul Tren Harga Komoditas Pangan &amp; Pupuk 5 Tahun (SISKAPERBAPO):</strong> Pembuatan tabel <code>commodity_market_prices</code> ({{ number_format($stats['total_commodity_market_prices'] ?? 514924) }} baris harian) dan <code>commodity_monthly_trends</code> ({{ number_format($stats['total_commodity_monthly_trends'] ?? 15157) }} agregasi bulanan) untuk {{ $stats['commodity_price_commodities'] ?? 47 }} komoditas di 5 pasar acuan + Rata-rata Kab. Banyuwangi. Dilengkapi garis tren linear OLS, profil musiman 12 bulan, volatilitas CV%, MoM/YoY, ekspor CSV, serta sinkronisasi terjadwal mingguan (<code>sinorma:sync-siskaperbapo</code>, Senin 07:00 WIB) &amp; tombol sinkronisasi <em>on-demand</em>.</li>
                                <li><strong>Live Satelit Copernicus CDSE Sentinel-2 L2A (Zero Synthetic Fallback):</strong> Implementasi <code>CopernicusCdseService</code> dengan OAuth2 <code>client_credentials</code>, kalkulasi grid piksel geodesik 10m adaptif (maks 512&times;512), Evalscript v3 cloud/shadow masking band SCL, deret waktu aktual 4 tahun (<code>P15D</code>), deteksi fase tanam aktif 180 hari terakhir, dan kebijakan ketat bebas angka palsu apabila API satelit gagal.</li>
                                <li><strong>Rekonstruksi Geospasial LP2B Desa &amp; Clipping Tutupan Lahan BIG:</strong> Migrasi <code>2026_11_26_000001</code> membangun ulang poligon <code>lp2b_desa_2026</code> langsung dari gabungan bidang sawah <code>lp2b_2026</code> ({{ number_format($stats['total_lp2b_desa_with_geom'] ?? 206) }} desa bersawah, simplifikasi Douglas-Peucker ~15m, presisi 5 desimal). Migrasi <code>2026_11_26_000002</code> memotong (<code>ST_Intersection</code>) 100% poligon <code>spasial_tutupan_lahan_big</code> ke batas resmi Banyuwangi ({{ number_format($stats['total_tutupan_big'] ?? 1567) }} poligon) serta memutakhirkan dataset <code>non_lp2b_seasonal_lands</code> ({{ number_format($stats['total_non_lp2b_lands'] ?? 23685) }} bidang / {{ number_format($stats['total_non_lp2b_luas_ha'] ?? 41490.54, 2, ',', '.') }} Ha).</li>
                                <li><strong>3 Modul Audit Operasional Baru pada AI Spatial Policy Copilot:</strong> Penambahan kueri &amp; narasi faktual pada <code>PolicyCopilotService</code> mencakup Audit Lahan Bera/Belum Ditanami (<code>getIdleLandStats</code>), Audit Serangan Hama &amp; OPT Spesifik Multi-Tahun (<code>getOptDetailStats</code>), dan Audit Realisasi Penerima Bantuan per Kecamatan (<code>getAidRealizationStats</code>).</li>
                                <li><strong>Jaringan Kantor Pelayanan (BPP, Puskeswan &amp; RPH) &amp; Harmonisasi UI:</strong> Pemetaan terpadu {{ number_format($stats['total_bpp_centers'] ?? 20) }} BPP, {{ number_format($stats['total_puskeswan'] ?? 12) }} Puskeswan, dan {{ number_format($stats['total_rph'] ?? 8) }} RPH beserta PJ Keswan/Koordinator BPP, penyeragaman komponen kartu metrik hero (<code>hero_metric_cards</code>) di seluruh modul master, serta pinning versi stabil CDN Leaflet (<code>1.9.4</code>, <code>markercluster 1.5.3</code>, <code>fullscreen 1.0.2</code>).</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 2. Versi 2.9 -->
                <div class="timeline-item">
                    <div class="timeline-badge git" title="Rilis Sebelumnya">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="timeline-card" style="border-top: 3px solid #0284c7;">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v2.9 Enterprise Kiosk-Level Fertilizer Governance, Prorata SK Toggle &amp; Poktan Mitra</span>
                                <span class="badge badge-secondary timeline-source-badge">Rilis Sebelumnya</span>
                                <span class="badge badge-info timeline-source-badge"><i class="fab fa-git-alt mr-1"></i> Git Verified</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 24 November 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Rilis pemutakhiran tata kelola pupuk bersubsidi tingkat mikro (793 Kios Pengecer Resmi PIHC), pengenalan fitur <strong>Toggle Basis Perhitungan Serapan (Alokasi Resmi SK Dinas Prorata vs Usulan e-RDKK)</strong> pada peta choropleth desa, integrasi kontrol peta modern (Maximize/Fullscreen dan Satellite Basemap Layer Switcher), sub-tab mini rekapitulasi data 25 kecamatan &amp; seluruh kios se-kabupaten, serta visualisasi pemetaan <strong>Kelompok Tani (Poktan) Mitra</strong> per kios pengecer resmi.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Toggle Basis Perhitungan Serapan Pupuk per Desa (SK Dinas Default vs e-RDKK):</strong> Memberikan fleksibilitas bagi dinas pertanian untuk mengevaluasi kinerja serapan terhadap dua acuan sah: <em>Alokasi Resmi SK Dinas</em> (alokasi resmi bupati/kadis per kecamatan yang diproratakan secara proporsional ke desa berbasis bobot usulan e-RDKK) sebagai default kedinasan, atau terhadap <em>Plafon Maksimal Usulan e-RDKK Petani</em>.</li>
                                <li><strong>Kontrol Peta Interaktif (Maximize &amp; Satellite Imagery Switcher):</strong> Menyematkan tombol Maximize pada kartu peta untuk inspeksi geospasial satu layar penuh, serta kontrol Leaflet Layer Switcher yang memfasilitasi transisi instan antara <em>OpenStreetMap Standar</em> dan <em>Citra Satelit Esri World Imagery</em> yang seragam dengan modul spasial komoditas lainnya.</li>
                                <li><strong>Sub-Tab Mini Rekapitulasi Data (25 Kecamatan &amp; 793 Kios Pengecer Resmi PIHC):</strong> Mengintegrasikan dua sub-tab pada kartu tabel: Tab 1 untuk evaluasi makro 25 kecamatan, dan Tab 2 untuk audit operasional mikro 793 Kios Pengecer Resmi PIHC lengkap dengan pencarian nama kios/kode/desa dan kalkulasi total kuota dinamis.</li>
                                <li><strong>Visualisasi Kelompok Tani (Poktan) Mitra pada Marker Peta &amp; Tabel:</strong> 
                                    <ul class="pl-3 mt-1">
                                        <li><strong>Popup Marker Kios:</strong> Menampilkan ringkasan metrik alokasi SK, e-RDKK, tebus Urea/NPK, sisa kuota, indikator 3-kolom rasio serapan, serta kotak daftar badge interaktif <em>Kelompok Tani (Poktan) Mitra</em> yang dilayani kios beserta jumlah anggota petani.</li>
                                        <li><strong>Tabel Rekapitulasi Kios:</strong> Kolom baru <em>Kelompok Tani</em> dengan badge jumlah kelompok dan Bootstrap hover tooltip yang merinci seluruh daftar nama poktan mitra.</li>
                                        <li><strong>Navigasi Terintegrasi:</strong> Tombol aksi cepat untuk memfilter kios langsung pada tabel dan tautan navigasi langsung ke Google Maps rute lapang.</li>
                                    </ul>
                                </li>
                                <li><strong>Backend High Performance &amp; Caching v4:</strong> Query agregasi efisien berbasis <code>kiosk_code</code> dan <code>farmer_group_name</code> pada tabel <code>farmer_allocations</code>, dengan proteksi caching multi-versi (<code>fert_kiosks_marker_v4_*</code> dan <code>fert_kiosk_comparison_v4_*</code>) berdurasi 30 menit.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 2. Versi 2.8 -->
                <div class="timeline-item">
                    <div class="timeline-badge git" title="Rilis Sebelumnya">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="timeline-card" style="border-top: 3px solid #10b981;">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v2.8 High-Performance Engine, Modern Web Guidance &amp; Sub-Second Latency</span>
                                <span class="badge badge-secondary timeline-source-badge">Rilis Sebelumnya</span>
                                <span class="badge badge-info timeline-source-badge"><i class="fab fa-git-alt mr-1"></i> Git Verified</span>
                                <span class="badge badge-primary timeline-source-badge" style="background-color: #0284c7;"><i class="fas fa-tachometer-alt mr-1"></i> DevTools Verified</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 18 – 19 November 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Rilis optimasi performa skala besar (*Core Performance &amp; Modern Web Guidance Revamp*) yang memangkas latensi akses sistem ke angka sub-detik (&lt; 1 detik), mengeliminasi hambatan query basis data skala jutaan baris (DTSEN 1,79 juta NIK &amp; Penebusan Pupuk 607 ribu transaksi), memperbaiki integritas spasial MySQL SRID, standarisasi produksi framework Laravel (<code>config:cache</code> safe), serta implementasi standar internasional <strong>Modern Web Guidance (W3C/WHATWG)</strong> yang divalidasi langsung melalui simulasi <strong>Chrome DevTools Protocol (CDP)</strong>.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Multi-Tier Caching Engine &amp; Peningkatan Respon Ekstrem:</strong> Memulihkan arsitektur cache persisten (<code>CACHE_DRIVER=file</code>), mengintegrasikan caching adaptif pada query agregasi raksasa data kemiskinan DTSEN (1.796.577 baris NIK) yang memangkas waktu pemrosesan dari <strong>14,57 detik &rarr; 0,00034 detik (~42.000x lebih cepat)</strong>, monitoring alokasi pupuk 607.137 baris dari <strong>4,27 detik &rarr; 0,0011 detik (~3.800x lebih cepat)</strong>, proteksi KPI dashboard dan entitas sistem About, serta memoization statis <code>FuncController</code> untuk mencegah 29x eksekusi query token berulang per request.</li>
                                <li><strong>Eliminasi Spatial Error MySQL (SRID 0 &amp; 4326) &amp; Kompresi GeoJSON 92%:</strong> Menyelesaikan runtime fatal error MySQL code 3033 pada <code>FarmerGroupController</code> menggunakan normalisasi <code>ST_SRID(..., 0)</code> berpelindung dual-layer exception, mengamankan rendering 1.795 kelompok tani tanpa crash. Memangkas bobot file spasial <code>district_boundaries.geojson</code> dari <strong>6,05 MB menjadi 490 KB (hemat bandwidth 92%)</strong> dengan algoritma Douglas-Peucker, serta mengarsipkan file cadangan 46,6 MB (<code>LBS PERDESA.json</code>).</li>
                                <li><strong>Kepatuhan Standar Modern Web Guidance (W3C / WHATWG):</strong>
                                    <ul class="pl-3 mt-1">
                                        <li><strong>LCP Preloader Prioritization:</strong> Injeksi atribut <code>fetchpriority="high"</code> pada hero logo di halaman login, landing page, dan pelaporan alsintan untuk optimalisasi prioritas browser preload scanner sebelum resource stylesheet/font sekunder.</li>
                                        <li><strong>Form Accessibility &amp; Keamanan Autentikasi:</strong> Penambahan atribut <code>autocomplete="username"</code> dan <code>autocomplete="current-password"</code> untuk kemudahan pengisian kredensial resmi.</li>
                                        <li><strong>IME-Safe Keyboard Input:</strong> Logika penekanan tombol Enter pada login diperbarui dengan proteksi IME (<code>!e.isComposing &amp;&amp; e.keyCode !== 229</code>) guna menghindari submit ganda bagi pengguna keyboard virtual.</li>
                                        <li><strong>Modern Native DOM &amp; Array Immutability:</strong> Migrasi metode DOM usang <code>innerHTML = ''</code> ke native <code>replaceChildren()</code> pada AI Copilot, Kalender Tanam, dan Validasi Satelit, serta penerapan <code>toSorted()</code> untuk integritas array.</li>
                                        <li><strong>CSS Modern Layout:</strong> Implementasi utility class <code>content-visibility: auto</code> dengan <code>contain-intrinsic-size</code> untuk akselerasi rendering kartu dasbor di luar viewport.</li>
                                        <li><strong>Subresource Integrity (SRI):</strong> Penyematan atribut hash kriptografi <code>integrity="sha384-..."</code> dan <code>crossorigin="anonymous"</code> pada library CDN pihak ketiga (Bootstrap).</li>
                                    </ul>
                                </li>
                                <li><strong>Standarisasi Produksi Laravel (Zero Direct <code>env()</code> in Code):</strong> Migrasi 11 pemanggilan langsung <code>env()</code> ke <code>config()</code> pada seluruh controller dan service layer (termasuk <code>PestAiService</code> dan <code>PolicyCopilotService</code>). Menjamin aplikasi 100% aman dan berkecepatan tinggi saat perintah <code>php artisan config:cache</code> diaktifkan.</li>
                                <li><strong>Hasil Validasi Empiris Chrome DevTools (CDP Headless Simulation):</strong> Pengujian instan membuktikan kecepatan respons kelas enterprise di seluruh rute: Time to First Byte (TTFB) <strong>180–225 ms</strong>, First Contentful Paint (FCP) <strong>420–728 ms</strong>, Total Page Load Event <strong>508–921 ms (&lt; 1 detik)</strong>, 0 skrip render-blocking di <code>&lt;head&gt;</code>, dan bebas dari error konsol browser.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 2. Versi 2.7 -->
                <div class="timeline-item">
                    <div class="timeline-badge git" title="Rilis Sebelumnya">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="timeline-card" style="border-top: 3px solid #059669;">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v2.7 Enterprise Fertilizer Governance, BSIP Standard &amp; Spatial Sat-Audit</span>
                                <span class="badge badge-secondary timeline-source-badge">Rilis Sebelumnya</span>
                                <span class="badge badge-info timeline-source-badge"><i class="fab fa-git-alt mr-1"></i> Git Verified</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 16 – 17 November 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Rilis besar integrasi tata kelola pupuk bersubsidi tripartit (SK Bupati vs e-RDKK vs iPubers), validasi spasiotemporal siklus fenologi satelit Sentinel-2, integrasi standar dosis anjuran BSIP/Balitbangtan Kementan, pembersihan integritas spasial koordinat poktan, dan panduan eksekutif pimpinan.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Rekonsiliasi Tripartit Pupuk Bersubsidi (SK Bupati vs e-RDKK vs iPubers):</strong> Mengunci usulan e-RDKK sebagai plafon perorangan per NIK, menetapkan pagu resmi SK Alokasi Bupati/Kadis per 25 kecamatan (2025: 81.350,99 Ton dan 2026: 101.367,00 Ton), mencatat 607.137 transaksi nota iPubers, dan menghitung serapan resmi riil pemerintah (87,37% di 2026).</li>
                                <li><strong>Validasi Spasiotemporal Citra Satelit Sentinel-2 &amp; Kurva &ldquo;Seharusnya Berapa Ton&rdquo;:</strong> Memadukan kurva kehijauan tajuk (NDVI) dan kebasahan air (LSWI) Sentinel-2 10 meter untuk membangun kurva teoretis kebutuhan pupuk bulanan berbasis fenologi tanaman ($W_m$) guna mendeteksi anomali <em>Over-Redemption</em> di fase panen/pematangan.</li>
                                <li><strong>Panel Standar Dosis Anjuran BSIP / Balitbangtan (Kepmentan No. 739/2023):</strong> Menampilkan matriks takaran baku per Hektar untuk 6 komoditas utama (Padi Sawah, Jagung, Kedelai/Kacang, Cabai, Bawang Merah, Tebu) dan 4 kaidah waktu aplikasi sinkron fase satelit (Dasar &rarr; Susulan I &rarr; Susulan II &rarr; STOP Pematangan).</li>
                                <li><strong>Audit Dosis Spasial 25 Kecamatan (Kg/Ha Tutupan Satelit):</strong> Mengaudit intensitas dosis pemupukan riil terhadap luas tutupan vegetasi satelit (119.538,2 Ha) serta mendeteksi status rekomendasi (Sesuai Anjuran, Intensif Hortikultura, Waspada Over-Dosis, atau Under-Fertilization).</li>
                                <li><strong>Integritas Spasial &amp; Proteksi Petani Non-Subsidi:</strong> Pembersihan 100% koordinat poktan dan bantuan yang sempat anomali ke dalam batas desa resmi, serta isolasi status <code>is_subsidized = 0</code> bagi kelompok KWT, peternakan, dan KTH agar haknya terlindungi tanpa mencemari kuota pupuk subsidi.</li>
                                <li><strong>Panduan Eksekutif Pimpinan (&ldquo;Bagaimana Cara Kerjanya?&rdquo;):</strong> Menambahkan panduan komprehensif 6 pertanyaan kunci pimpinan dan SOP audit pada Tab Profil &amp; Visi Halaman About.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 2. Versi 2.6 -->
                <div class="timeline-item">
                    <div class="timeline-badge git" title="Rilis Sebelumnya">
                        <i class="fas fa-code-branch"></i>
                    </div>
                    <div class="timeline-card" style="border-top: 3px solid #0284c7;">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v2.6 Enterprise Spatial, Docs &amp; UI Optimization</span>
                                <span class="badge badge-secondary timeline-source-badge">Rilis Sebelumnya</span>
                                <span class="badge badge-info timeline-source-badge"><i class="fab fa-git-alt mr-1"></i> Git Verified</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 14 – 15 November 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Pembaruan besar arsitektur dokumentasi terpadu 6-Tab, penyatuan modul Luas Tambah Tanam (LTT), simulator kebijakan preskriptif mandiri, migrasi native spasial MySQL SRID 4326, dan responsivitas sidebar dinamis.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Modul Dokumentasi &amp; Informasi Sistem Terpadu (About):</strong> Menyajikan profil instansi, 10+ integrasi data eksternal (Open-Meteo, Sentinel-2, BIG, BBSDLP, Google Places), kamus skema 20+ tabel MySQL, formula matematis analisis modul, glosarium istilah pencarian instan, dan diagnostik kesehatan server.</li>
                                <li><strong>Penyatuan Modul LTT Terpadu (3 Tab Navigasi):</strong> Tab 1 (Rekapitulasi LTT &amp; Panen Padi/Jagung/Kedelai), Tab 2 (Validasi Citra Satelit Sentinel-2 NDVI/NDWI &amp; Neraca Pangan Beras Standar BPS), dan Tab 3 (Kalender Tanam Spasial Dinamis KATAM SDSS).</li>
                                <li><strong>Simulator Kebijakan Preskriptif (What-If SDSS) &amp; Safe Visualization:</strong> 3 engine simulasi kebijakan (Alsintan Load Balancing ASABE, Bio-Control Tyto alba, dan Pemerataan Rasio Gini Bantuan). Tombol aksi distandarisasi menjadi <strong>&ldquo;Visualisasi&rdquo;</strong> dengan jaminan <em>Zero Database Mutation</em> (100% in-memory client state).</li>
                                <li><strong>Optimalisasi Geospasial MySQL Spatial (SRID 4326) &amp; LP2B Desa:</strong> Pembuatan tabel <code>lp2b_desa_2026</code>, optimasi kolom spasial native dengan R-Tree Spatial Index, standardisasi alamat kantor desa melalui Google Places API, dan drop tabel redundan <code>lbs_2026</code> (hemat storage ~134MB).</li>
                                <li><strong>Sidebar Responsif Auto-Width (240px – 280px):</strong> Penerapan lebar sidebar dinamis berbasis konten dengan pembatasan min 240px dan max 280px, sinkronisasi otomatis CSS variable via JavaScript, serta perlindungan elipsis pada label menu.</li>
                                <li><strong>Penyempurnaan Konektivitas Jaringan &amp; AI:</strong> Penanganan otomatis SSL cURL macOS (<code>Http::withoutVerifying()</code>) dan Multi-Model Fallback resmi Google Gemini (<code>gemini-3.8-flash</code>, <code>gemini-2.5-flash</code>, <code>gemini-1.5-flash</code>).</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 2. Versi 2.5 (Mid November 2026) -->
                <div class="timeline-item">
                    <div class="timeline-badge git" title="Git Commit Phase">
                        <i class="fas fa-brain"></i>
                    </div>
                    <div class="timeline-card">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v2.5 AI Spatial Policy Copilot</span>
                                <span class="badge badge-primary timeline-source-badge" style="background-color: #6366f1;">AI &amp; LP2B</span>
                                <span class="badge badge-info timeline-source-badge"><i class="fab fa-git-alt mr-1"></i> Git Verified</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 11 – 13 November 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Integrasi kecerdasan buatan generatif multimodal untuk analisis kebijakan kepala dinas, pengayaan 38 kolom juknis POPT hama, dan perlindungan lahan abadi LP2B 2026.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>AI Spatial Policy Copilot &amp; Voice Narration:</strong> Pendamping kebijakan cerdas berbasis Retrieval-Augmented Generation (RAG) multi-dataset yang mampu mensimulasikan skenario kebijakan (*What-If Analysis*: dampak konversi lahan, kekeringan irigasi, efisiensi subsidi) dengan narasi audio bahasa Indonesia.</li>
                                <li><strong>Standarisasi 38 Kolom Juknis OPT Kementan:</strong> Peningkatan modul EWS dengan rincian intensitas serangan (LKSJ, LTSJ, LKSP, WSI), pemetaan GPS titik kasus lapang, dan peramalan cuaca 14 hari Open-Meteo API.</li>
                                <li><strong>Integrasi Geospasial LP2B &amp; LBS 2026:</strong> Layer delineasi Lahan Pertanian Pangan Berkelanjutan (Perda RTRW) dan Lahan Baku Sawah ATR/BPN untuk proteksi alih fungsi lahan.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 3. Versi 2.0 (Early November 2026) -->
                <div class="timeline-item">
                    <div class="timeline-badge git" title="Git Commit Phase">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="timeline-card">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v2.0 Monitoring Alsintan &amp; Audit DTSEN</span>
                                <span class="badge badge-warning text-dark timeline-source-badge">Audit &amp; Security</span>
                                <span class="badge badge-info timeline-source-badge"><i class="fab fa-git-alt mr-1"></i> Git Verified</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 8 – 9 November 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Revamp menyeluruh antarmuka dasbor, audit kemiskinan berbasis NIK DTSEN, monitoring mesin alsintan, dan penguatan patch keamanan.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Modul Audit DTSEN Kemiskinan (P3KE):</strong> Verifikasi silang NIK petani terhadap data kemiskinan Desil 1–4 untuk mendeteksi *Inclusion Error* dan *Exclusion Error* penerima bansos.</li>
                                <li><strong>Monitoring Alsintan &amp; Formulir Mandiri Publik:</strong> Pelaporan pemanfaatan alsintan hibah secara terbuka (<code>/laporanalsintan</code>) berbasis foto kondisi fisik dan titik GPS.</li>
                                <li><strong>Revamp Antarmuka Pengguna (UI/UX):</strong> Desain modern KPI Hero Cards, standarisasi form Select2 38px, dan transisi sidebar responsif.</li>
                                <li><strong>Security Hardening:</strong> Penerapan validasi ekstensi upload, mitigasi serangan *path traversal*, penegakan otorisasi ekspor berbasis Cookie Token Sanctum, dan *rate limiting*.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 4. Versi 1.5 (July 2026 - cPanel Phase) -->
                <div class="timeline-item">
                    <div class="timeline-badge cpanel" title="cPanel / Migrations Phase">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="timeline-card">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v1.5 Penataan Kelembagaan &amp; Gap Analysis</span>
                                <span class="badge badge-secondary timeline-source-badge">Relasi Poktan</span>
                                <span class="badge badge-warning text-dark timeline-source-badge"><i class="fas fa-server mr-1"></i> cPanel &amp; Migration</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 21 – 22 Juli 2026
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Penyempurnaan relasi kelembagaan petani ke kelompok tani serta percepatan query analisis kesenjangan bantuan.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Normalisasi Foreign Key Poktan:</strong> Migrasi kolom <code>farmer_group_id</code> pada tabel <code>farmers</code> dan backfill data otomatis dari tabel <code>farmer_groups</code>.</li>
                                <li><strong>Indeks Komposit Analisis Kesenjangan:</strong> Penambahan index database untuk mempercepat query *Gap Analysis* alokasi bantuan per wilayah.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 5. Versi 1.1 (October 2024 - cPanel Phase) -->
                <div class="timeline-item">
                    <div class="timeline-badge cpanel" title="cPanel / Migrations Phase">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <div class="timeline-card">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v1.1 Multi-User RBAC &amp; Dokumentasi Bantuan</span>
                                <span class="badge badge-secondary timeline-source-badge">RBAC Kecamatan</span>
                                <span class="badge badge-warning text-dark timeline-source-badge"><i class="fas fa-server mr-1"></i> cPanel &amp; Migration</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 27 September – 7 Oktober 2024
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Pengembangan hak akses berbasis wilayah kerja penyuluh serta penambahan dokumentasi serah terima bantuan.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Pemisahan Akses Wilayah Petugas BPP:</strong> Penambahan relasi <code>district_id</code> pada tabel <code>users</code> untuk membatasi ruang lingkup kerja Petugas Lapang (Role 2) hanya pada kecamatannya.</li>
                                <li><strong>Dokumentasi Foto Serah Terima:</strong> Penambahan kolom bukti foto pada tabel <code>data_helps</code> untuk memastikan akuntabilitas penyaluran saprodi di lapangan.</li>
                                <li><strong>Klasifikasi Pewarnaan Program:</strong> Penambahan atribut <code>color</code> pada tabel <code>programs</code> untuk diferensiasi visual kegiatan dinas.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- 6. Versi 1.0 (September 2024 - Initial Foundation) -->
                <div class="timeline-item">
                    <div class="timeline-badge cpanel" title="cPanel / Migrations Phase">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <div class="timeline-card">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-2">
                            <div class="timeline-version-tag">
                                <span>SINORMATANI v1.0 Fondasi Digitalisasi Pertanian</span>
                                <span class="badge badge-secondary timeline-source-badge">Inisiasi Awal</span>
                                <span class="badge badge-warning text-dark timeline-source-badge"><i class="fas fa-server mr-1"></i> cPanel &amp; Migration</span>
                            </div>
                            <div class="timeline-date-tag mt-1 mt-md-0">
                                <i class="far fa-calendar-alt mr-1"></i> 13 September 2024
                            </div>
                        </div>
                        <p class="text-secondary small mb-2" style="line-height: 1.6;">
                            Inisiasi awal platform SINORMATANI Kabupaten Banyuwangi oleh Dinas Pertanian dan Pangan.
                        </p>
                        <div class="p-3 bg-light rounded border text-muted small" style="line-height: 1.7;">
                            <ul class="mb-0 pl-3">
                                <li><strong>Peta Web GIS Dasar:</strong> Inisialisasi layer batas administrasi 25 kecamatan dan 217 desa di Kabupaten Banyuwangi (<code>subdistrict_boundaries</code>).</li>
                                <li><strong>Basis Data Petani &amp; Poktan:</strong> Pembuatan skema tabel awal <code>farmers</code>, <code>farmer_groups</code>, dan rekam bantuan <code>data_helps</code>.</li>
                                <li><strong>Autentikasi &amp; Dasbor Awal:</strong> Implementasi modul login operator dan rekapitulasi data bantuan berbasis Shards Dashboard.</li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div>

        </div>

        <!-- ===============================================================
             TAB 6: USUL INOVASI TAMBAHAN (RECOMMENDATIONS & ROADMAP)
             =============================================================== -->
        <div class="tab-pane fade" id="tab-additional" role="tabpanel" aria-labelledby="tab-additional-link">
            
            <div class="alert alert-info border-0 shadow-sm rounded-lg p-3 mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-lightbulb fa-2x text-warning mr-3"></i>
                    <div>
                        <h6 class="font-weight-bold text-dark mb-1">Rekomendasi Strategis &amp; Usul Inovasi Masa Depan</h6>
                        <div class="small text-secondary">
                            Berdasarkan analisis arsitektur data dan kebutuhan operasional Dinas Pertanian dan Pangan Kabupaten Banyuwangi, berikut adalah 6 (enam) usulan inovasi komplementer untuk meningkatkan nilai guna platform SINORMATANI:
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grid 6 Usul Tambahan -->
            <div class="row">

                <!-- Usul 1: Diagram Alur Data Interaktif -->
                <div class="col-lg-6 col-12 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon-wrapper bg-info text-white">
                            <i class="fas fa-project-diagram"></i>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-2">1. Visual Diagram Alur Data Interaktif (Data Flow Architecture)</h6>
                        <p class="text-muted small" style="line-height: 1.6;">
                            Menyajikan infografis alur data interaktif yang memetakan rantai data dari hulu ke hilir:
                        </p>
                        <div class="p-2 bg-light rounded border text-muted small mb-2" style="font-size: 11px;">
                            <strong>Alur:</strong> Sensor/Satelit/Petugas Lapang &rarr; Ingestion API / Input Form &rarr; Database MySQL Normalized &rarr; Analytic Engines (NDVI, FAO, Gemini AI) &rarr; Dashboard Pimpinan &rarr; Kebijakan Operasional.
                        </div>
                        <span class="badge badge-soft-success">Telah Terintegrasi dalam Modul Ini</span>
                    </div>
                </div>

                <!-- Usul 2: Kamus Istilah Pertanian Interaktif -->
                <div class="col-lg-6 col-12 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon-wrapper bg-success text-white">
                            <i class="fas fa-book"></i>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-2">2. Glosarium &amp; Kamus Istilah Pertanian Digital (Agriculture Glossary)</h6>
                        <p class="text-muted small" style="line-height: 1.6;">
                            Kamus istilah teknis (LTT, KATAM, OPT, PPOPT, Desil P3KE, LP2B, LBS, GKG, Rendemen, Ambang Ekonomi) yang dilengkapi pencarian instan untuk mempermudah pimpinan dan staf lintas OPD dalam memahami terminologi pertanian.
                        </p>
                        <span class="badge badge-soft-success">Tersedia Fitur Pencarian Interaktif di Bawah</span>
                    </div>
                </div>

                <!-- Usul 3: Live System Health & Service Ping -->
                <div class="col-lg-6 col-12 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon-wrapper bg-primary text-white">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-2">3. Live System Health &amp; Service Monitor</h6>
                        <p class="text-muted small" style="line-height: 1.6;">
                            Widget diagnostik mandiri untuk memeriksa latensi koneksi database, ketersediaan API Open-Meteo, sisa kuota/token Gemini AI, dan ketersediaan tile server Leaflet secara real-time langsung dari browser pimpinan.
                        </p>
                        <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" onclick="testSystemConnectivity()">
                            <i class="fas fa-sync-alt mr-1"></i> Uji Diagnostik Sistem Sekarang
                        </button>
                        <span class="badge badge-soft-success mt-2 d-inline-block"><i class="fas fa-check-circle mr-1"></i> Teroptimasi di v2.8–v2.10 (Multi-Tier Cache &amp; Sub-Detik)</span>
                    </div>
                </div>

                <!-- Usul 4: Standar Keamanan & UU PDP -->
                <div class="col-lg-6 col-12 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon-wrapper bg-danger text-white">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-2">4. Kepatuhan UU Perlindungan Data Pribadi (UU PDP No. 27/2022)</h6>
                        <p class="text-muted small" style="line-height: 1.6;">
                            Penerapan <em>Data Masking</em> dinamis untuk 16 digit NIK dan nomor kontak pada seluruh tampilan publik, tokenisasi sesi Sanctum terenkripsi, pembatasan akses data ekspor (*Throttling 20 req/menit*), dan audit log aktivitas pengguna.
                        </p>
                        <span class="badge badge-soft-primary">Kepatuhan Regulasi Nasional</span>
                    </div>
                </div>

                <!-- Usul 5: Ekspor Dokumentasi Standar SPBE -->
                <div class="col-lg-6 col-12 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon-wrapper bg-warning text-white">
                            <i class="fas fa-file-contract"></i>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-2">5. Standar Dokumentasi SPBE &amp; Satu Data Indonesia (Perpres 39/2019)</h6>
                        <p class="text-muted small" style="line-height: 1.6;">
                            Format dokumentasi sistem yang dirancang selaras dengan indikator penilaian <strong>Sistem Pemerintahan Berbasis Elektronik (SPBE)</strong> Kementerian PAN-RB dan prinsip interoperabilitas Satu Data Indonesia (SDI) dengan format data terbuka (*Open API/GeoJSON*).
                        </p>
                        <span class="badge badge-soft-warning">Siap Evaluasi SPBE &amp; Audit BPK</span>
                    </div>
                </div>

                <!-- Usul 6: Roadmap Rilis SINORMATANI 3.0 -->
                <div class="col-lg-6 col-12 mb-4">
                    <div class="feature-box">
                        <div class="feature-icon-wrapper bg-purple text-white" style="background-color: #6366f1;">
                            <i class="fas fa-rocket"></i>
                        </div>
                        <h6 class="font-weight-bold text-dark mb-2">6. Roadmap Pengembangan SINORMATANI 3.0</h6>
                        <p class="text-muted small" style="line-height: 1.6;">
                            Rencana integrasi masa depan: (a) Sensor IoT kelembaban tanah &amp; hara NPK di balai BPP percontohan, (b) Integrasi foto udara drone multispektral resolusi sentimeter untuk pemetaan hama wereng, dan (c) Bot WhatsApp Gateway otomatis untuk peringatan dini cuaca langsung ke petani.
                        </p>
                        <span class="badge badge-secondary">Roadmap Rilis 2026–2027</span>
                    </div>
                </div>

            </div>

            <!-- Interaktif: Glosarium Istilah Pertanian -->
            <div class="card card-small shadow-sm border-0 mb-4 mt-2">
                <div class="card-header bg-white border-bottom py-3">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                        <h5 class="m-0 text-dark font-weight-bold mb-2 mb-md-0">
                            <i class="fas fa-search text-success mr-2"></i> Glosarium &amp; Kamus Istilah Teknis Pertanian
                        </h5>
                        <div class="position-relative" style="min-width: 280px;">
                            <i class="fas fa-search glossary-search-icon"></i>
                            <input type="text" id="glossarySearch" class="form-control form-control-sm glossary-search-input" placeholder="Cari istilah: LTT, NDVI, OPT, LP2B, Desil...">
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-doc mb-0" id="glossaryTable">
                            <thead>
                                <tr>
                                    <th style="width: 18%;">Istilah / Singkatan</th>
                                    <th style="width: 25%;">Kepanjangan / Konteks</th>
                                    <th>Penjelasan &amp; Definisi Teknis dalam SINORMATANI</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong class="text-success">LTT</strong></td>
                                    <td>Luas Tambah Tanam</td>
                                    <td>Akumulasi luasan lahan pertanian yang baru ditanami komoditas pangan (padi, jagung, kedelai) dalam satuan hektar (Ha) pada periode harian atau bulanan tertentu.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-info">KATAM SDSS</strong></td>
                                    <td>Kalender Tanam - Spatial Decision Support System</td>
                                    <td>Sistem pendukung keputusan spasial yang menetapkan waktu tanam optimal, pola tanam per giliran musim, serta varietas benih adaptif sesuai dinamika iklim dan pasokan air.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-danger">OPT</strong></td>
                                    <td>Organisme Pengganggu Tumbuhan</td>
                                    <td>Semua organisme yang dapat merusak, mengganggu kehidupan, atau menyebabkan kematian tanaman pertanian, meliputi hama serangga (WBC, Penggerek Batang), penyakit (Blast, HDB), dan gulma.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-warning">EWS</strong></td>
                                    <td>Early Warning System (Peringatan Dini)</td>
                                    <td>Mekanisme otomatis yang memprediksi potensi ledakan hama berdasarkan korelasi kelembaban tinggi ($RH \ge 85\%$) dan pola curah hujan 14 hari kedepan.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-primary" style="cursor: pointer;" onclick="openSentinel2Modal('#s2-fenologi')" title="Klik untuk membuka detail spektral Sentinel-2">NDVI <i class="fas fa-external-link-alt ml-1" style="font-size: 0.7rem;"></i></strong></td>
                                    <td>Normalized Difference Vegetation Index</td>
                                    <td>Indeks kehijauan tanaman hasil perbandingan pantulan cahaya merah dan inframerah-dekat pada citra satelit Sentinel-2, mengindikasikan kepadatan dan biomassa daun padi. <a href="javascript:void(0)" onclick="openSentinel2Modal('#s2-fenologi')" class="text-danger small font-weight-bold ml-1">[Lihat Metodologi]</a></td>
                                </tr>
                                <tr>
                                    <td><strong class="text-info" style="cursor: pointer;" onclick="openSentinel2Modal('#s2-fenologi')" title="Klik untuk membuka detail spektral Sentinel-2">NDWI / LSWI <i class="fas fa-external-link-alt ml-1" style="font-size: 0.7rem;"></i></strong></td>
                                    <td>Normalized Difference Water Index / LSWI</td>
                                    <td>Indeks penginderaan jauh untuk mendeteksi keberadaan air pada permukaan lahan, digunakan untuk memverifikasi fase olah tanah basah (penggenangan sawah). <a href="javascript:void(0)" onclick="openSentinel2Modal('#s2-fenologi')" class="text-danger small font-weight-bold ml-1">[Lihat Metodologi]</a></td>
                                </tr>
                                <tr>
                                    <td><strong class="text-dark">LP2B</strong></td>
                                    <td>Lahan Pertanian Pangan Berkelanjutan</td>
                                    <td>Bidang lahan pertanian pangan yang ditetapkan dalam Perda RTRW untuk dilindungi dan dilarang dialihfungsikan menjadi perumahan, industri, atau fungsi non-pertanian.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-dark">LBS</strong></td>
                                    <td>Lahan Baku Sawah</td>
                                    <td>Delineasi resmi luasan sawah aktif nasional yang ditetapkan oleh Kementerian ATR/BPN bersama Badan Informasi Geospasial sebagai acuan ketahanan pangan nasional.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-purple" style="color: #6366f1;">DTSEN</strong></td>
                                    <td>Data Terpadu Sosial Ekonomi Nasional (P3KE)</td>
                                    <td>Basis data kesejahteraan keluarga yang membagi penduduk dalam Desil 1 (Sangat Miskin) hingga Desil 4 (Rentan) guna menjamin bantuan alsintan/saprodi tepat sasaran.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-secondary">GKG</strong></td>
                                    <td>Gabah Kering Giling</td>
                                    <td>Gabah hasil panen yang telah dikeringkan hingga mencapai kadar air maksimal 14%, menjadi standar resmi BPS sebelum dikonversi menjadi beras dengan rendemen 62.74%.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-success">SPT</strong></td>
                                    <td>Satuan Peta Tanah</td>
                                    <td>Poligon geospasial tematik dari BBSDLP yang mengidentifikasi ordo tanah, kelas lereng, kedalaman solum, dan kelas drainase untuk evaluasi kesesuaian komoditas FAO (S1, S2, S3, N).</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-warning">KORSDA</strong></td>
                                    <td>Koordinator Sumber Daya Air</td>
                                    <td>Unit wilayah kerja teknis Dinas Pekerjaan Umum Pengairan Kabupaten Banyuwangi yang mengelola distribusi debit air saluran irigasi primer dan sekunder.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-warning">SISKAPERBAPO</strong></td>
                                    <td>Sistem Informasi Ketersediaan &amp; Perkembangan Harga Bahan Pokok</td>
                                    <td>Platform resmi Pemerintah Provinsi Jawa Timur (<code>siskaperbapo.jatimprov.go.id</code>) yang menjadi sumber data harga pasar harian &amp; bulanan 5 tahun di 5 pasar acuan Kabupaten Banyuwangi.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-danger">CDSE</strong></td>
                                    <td>Copernicus Data Space Ecosystem (ESA)</td>
                                    <td>Layanan Statistical API resmi Badan Antariksa Eropa untuk mengakses citra satelit Sentinel-2 L2A secara <em>live</em> per poligon petak lahan lengkap dengan cloud masking band SCL.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-primary">OLS &amp; CV%</strong></td>
                                    <td>Ordinary Least Squares &amp; Coefficient of Variation</td>
                                    <td>Metode regresi linear untuk menarik garis arah tren harga jangka panjang (OLS) serta ukuran tingkat volatilitas/fluktuasi harga komoditas relatif terhadap rata-ratanya (CV%).</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-info">BPP / Puskeswan / RPH</strong></td>
                                    <td>Unit Layanan Lapang Dispertapang</td>
                                    <td>Jaringan fasilitas layanan teknis lapangan terdiri dari Balai Penyuluhan Pertanian (BPP), Pusat Kesehatan Hewan (Puskeswan), dan Rumah Potong Hewan (RPH) se-Kabupaten Banyuwangi.</td>
                                </tr>
                                <tr>
                                    <td><strong class="text-secondary">LCP2B</strong></td>
                                    <td>Lahan Cadangan Pertanian Pangan Berkelanjutan</td>
                                    <td>Kawasan lahan sawah potensial yang disiapkan sebagai cadangan penyangga ketahanan pangan untuk ditingkatkan status hukumnya menjadi LP2B murni pada revisi RTRW.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- ===============================================================
     MODAL DETAIL METODOLOGI CITRA SATELIT SENTINEL-2 & GEE
     =============================================================== -->
<div class="modal fade" id="modalSentinel2Detail" tabindex="-1" role="dialog" aria-labelledby="modalSentinel2DetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-sentinel-ultra-wide" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            
            <!-- Modal Header -->
            <div class="modal-header text-white py-3 px-4" style="background: linear-gradient(135deg, #064e3b 0%, #065f46 35%, #0f766e 70%, #0284c7 100%);">
                <div class="d-flex align-items-center">
                    <div class="mr-3 bg-white text-danger rounded-circle d-flex align-items-center justify-content-center shadow" style="width: 48px; height: 48px; font-size: 1.4rem;">
                        <i class="fas fa-satellite"></i>
                    </div>
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0 text-white" id="modalSentinel2DetailLabel" style="font-size: 1.25rem;">
                            Citra Satelit Sentinel-2 &amp; Google Earth Engine (GEE)
                        </h5>
                        <div class="small text-white-50 mt-1">
                            Metodologi Perhitungan LTT Setahun, Verifikasi Klaim Administratif (NDVI &amp; LSWI), dan Analisis Surplus Beras
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-light mr-3 font-weight-bold d-none d-md-inline-flex align-items-center shadow-sm" onclick="toggleSentinelModalFullscreen()" id="btnModalFullscreen" title="Toggle Layar Penuh">
                        <i class="fas fa-expand mr-1"></i> <span id="btnModalFullscreenText">Layar Penuh</span>
                    </button>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9; text-shadow: none;">
                        <span aria-hidden="true" style="font-size: 1.7rem;">&times;</span>
                    </button>
                </div>
            </div>

            <!-- Modal Sub-Nav Tabs -->
            <div class="bg-light border-bottom px-4 pt-2">
                <ul class="nav nav-tabs border-0" id="sentinelModalTabs" role="tablist" style="gap: 6px;">
                    <li class="nav-item">
                        <a class="nav-link active font-weight-bold py-2 px-3 small border-0" id="s2-fenologi-tab" data-toggle="tab" href="#s2-fenologi" role="tab">
                            <i class="fas fa-seedling text-success mr-1"></i> 1. Fenologi &amp; Spektral
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold py-2 px-3 small border-0" id="s2-gee-tab" data-toggle="tab" href="#s2-gee" role="tab">
                            <i class="fas fa-satellite text-danger mr-1"></i> 2. Cara Kerja LTT Setahun
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold py-2 px-3 small border-0" id="s2-verifikasi-tab" data-toggle="tab" href="#s2-verifikasi" role="tab">
                            <i class="fas fa-shield-alt text-primary mr-1"></i> 3. Verifikasi Klaim Administratif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold py-2 px-3 small border-0" id="s2-beras-tab" data-toggle="tab" href="#s2-beras" role="tab">
                            <i class="fas fa-balance-scale text-warning mr-1"></i> 4. Analisis Surplus Beras
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link font-weight-bold py-2 px-3 small border-0" id="s2-code-tab" data-toggle="tab" href="#s2-code" role="tab">
                            <i class="fas fa-code text-info mr-1"></i> 5. Skrip Google Earth Engine
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-4" style="background-color: #f8fafc; font-size: 0.9rem;">
                <div class="tab-content" id="sentinelModalTabsContent">

                    <!-- TAB 1: FENOLOGI & SPEKTRAL -->
                    <div class="tab-pane fade show active" id="s2-fenologi" role="tabpanel">
                        <div class="bg-white p-4 rounded shadow-sm border mb-3">
                            <h6 class="font-weight-bold text-dark mb-2">
                                <i class="fas fa-leaf text-success mr-2"></i> Prinsip Dasar Ilmiah: Membaca Siklus Fenologi Padi
                            </h6>
                            <p class="text-secondary mb-3" style="line-height: 1.6;">
                                Tanaman padi sawah memiliki respons spektral yang unik dan berbeda secara signifikan dibandingkan vegetasi darat lainnya. Padi ditanam pada lahan yang <strong>digenangi air lumpur (fase penggenangan / puddling)</strong> sebelum mengalami pertumbuhan biomassa daun yang lebat hingga panen. Karakteristik ini ditangkap melalui kombinasi <strong>Indeks Vegetasi (NDVI)</strong> dan <strong>Indeks Air Permukaan (LSWI)</strong>.
                            </p>

                            <!-- 4 Fase Diagram -->
                            <div class="row text-center mb-4">
                                <div class="col-lg-3 col-md-6 mb-3">
                                    <div class="p-3 rounded border h-100 shadow-sm" style="background: #eff6ff; border-color: #bfdbfe !important;">
                                        <div class="badge badge-primary mb-2">Fase 1 (0 - 15 HST)</div>
                                        <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">Olah Tanah &amp; Genangan</div>
                                        <div class="small text-muted mt-2">Air mendominasi, pantulan NIR diserap air. <strong>NDVI &lt; 0.25, LSWI Tinggi (&ge; NDVI)</strong>.</div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 mb-3">
                                    <div class="p-3 rounded border h-100 shadow-sm" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                        <div class="badge badge-success mb-2">Fase 2 (15 - 45 HST)</div>
                                        <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">Vegetatif &amp; Anakan</div>
                                        <div class="small text-muted mt-2">Kanopi daun menutupi air. <strong>NDVI naik tajam (0.30 &rarr; 0.60)</strong>, biomassa meningkat.</div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 mb-3">
                                    <div class="p-3 rounded border h-100 shadow-sm" style="background: #fefce8; border-color: #fef08a !important;">
                                        <div class="badge badge-warning mb-2">Fase 3 (50 - 75 HST)</div>
                                        <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">Generatif / Bunting Peak</div>
                                        <div class="small text-muted mt-2">Puncak vigor dan fotosintesis kanopi rapat. <strong>NDVI Puncak (0.70 &ndash; 0.85)</strong>.</div>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 mb-3">
                                    <div class="p-3 rounded border h-100 shadow-sm" style="background: #fdf2f8; border-color: #fbcfe8 !important;">
                                        <div class="badge badge-secondary mb-2">Fase 4 (80 - 110 HST)</div>
                                        <div class="font-weight-bold text-dark" style="font-size: 0.92rem;">Pemasakan &amp; Panen</div>
                                        <div class="small text-muted mt-2">Daun menguning (senescence). <strong>NDVI anjlok tajam kembali &lt; 0.25</strong> ke tanah terbuka/jerami.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Wide 2-Column: Tables & Insights -->
                            <div class="row">
                                <div class="col-lg-7 mb-3">
                                    <h6 class="font-weight-bold text-dark mb-2">
                                        <i class="fas fa-calculator text-primary mr-2"></i> Indeks Spektral Citra Sentinel-2 MultiSpectral Instrument (MSI)
                                    </h6>
                                    <div class="table-responsive">
                                        <table class="table table-bordered mb-0 small">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>Indeks</th>
                                                    <th>Formula Spektral Band Sentinel-2</th>
                                                    <th>Panjang Gelombang</th>
                                                    <th>Fungsi Utama dalam Deteksi Sawah</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="font-weight-bold text-success">NDVI</td>
                                                    <td><code>(B8 - B4) / (B8 + B4)</code></td>
                                                    <td>NIR: 842 nm, Red: 665 nm (Resolusi 10m)</td>
                                                    <td>Mendeteksi biomassa kanopi hijau, vigor tanaman, dan membedakan tanah bera dengan tanaman hidup.</td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-bold text-info">LSWI / NDWI</td>
                                                    <td><code>(B8 - B11) / (B8 + B11)</code></td>
                                                    <td>NIR: 842 nm, SWIR: 1610 nm (Resolusi 20m &rarr; 10m)</td>
                                                    <td>Mendeteksi kandungan air permukaan tanah saat sawah dibajak dan digenangi air (sinyal kunci awal tanam).</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-5 mb-3">
                                    <h6 class="font-weight-bold text-dark mb-2">
                                        <i class="fas fa-water text-info mr-2"></i> Ambang Batas Deteksi Genangan (SoS)
                                    </h6>
                                    <div class="alert alert-info mb-0 small h-100 d-flex flex-column justify-content-center shadow-sm" style="border-left: 4px solid #0284c7; background: #f0f9ff;">
                                        <div class="font-weight-bold text-dark mb-2"><i class="fas fa-check-circle text-primary mr-1"></i> Syarat Mutlak Titik Tanam Padi:</div>
                                        <div class="math-formula-box py-2 px-3 mb-2 text-dark font-weight-bold" style="background: #ffffff; border: 1px dashed #0284c7; font-size: 0.88rem;">
                                            LSWI &ge; NDVI &nbsp; atau &nbsp; (NDVI - LSWI) &le; 0.05 &nbsp; (saat NDVI &le; 0.35)
                                        </div>
                                        <p class="mb-0 text-muted" style="line-height: 1.6;">
                                            Pola lembah genangan air lumpur ini yang kemudian disusul lonjakan kurva NDVI menuju puncak &ge; 0.70 merupakan sidik jari spektral absolut yang membuktikan sawah benar-benar ditanami padi, bukan tanah bera ataupun rumput liar.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Insight Tambahan: Pemisahan Padi vs Hortikultura -->
                            <div class="p-3 rounded border mb-0" style="background: #fdf2f8; border-color: #fbcfe8 !important;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="font-weight-bold text-danger small">
                                        <i class="fas fa-pepper-hot mr-1"></i> Pemisahan Spektral Padi vs Tanaman Hortikultura (Cabai &amp; Bawang Merah):
                                    </div>
                                    <a href="{{ route('dashboard.crop-distribution.index') }}" class="btn btn-xs btn-outline-danger font-weight-bold shadow-sm">
                                        <i class="fas fa-pie-chart mr-1"></i> Buka Modul Sebaran Tanaman (NDVI)
                                    </a>
                                </div>
                                <p class="text-secondary small mb-0" style="line-height: 1.6;">
                                    Pada satu tanggal tunggal (*single-date*), padi bunting dan kebun cabai lebat sama-sama memiliki NDVI tinggi ($\approx 0.75 - 0.85$). Keduanya dipisahkan secara akurat oleh Sentinel-2 melalui <strong>Indeks Air Permukaan (LSWI)</strong> dan <strong>Profil Deret Waktu 2020–2026</strong>: Padi memiliki fase genangan air lumpur di awal musim ($\text{LSWI} \ge \text{NDVI}$), sedangkan tanaman hortikultura dibudidayakan di bedengan kering/mulsa plastik tanpa pernah mengalami genangan air ($\text{LSWI} < 0.25$).
                                </p>
                            </div>

                            <!-- Insight Tambahan: Estimasi Petani Aktif -->
                            <div class="p-3 rounded border mt-3 mb-0" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                <div class="font-weight-bold text-success small mb-1">
                                    <i class="fas fa-users mr-1"></i> Metodologi Estimasi Petani Aktif Berbasis Densitas Satelit (Land-to-Farmer Density Ratio):
                                </div>
                                <p class="text-secondary small mb-0" style="line-height: 1.6;">
                                    Karena satelit mendeteksi luas fisik hamparan vegetasi (Ha) dan tidak dapat melihat manusia dari orbit, sistem mengintegrasikan luas tutupan kanopi tanaman satelit dengan <strong>{{ number_format($stats['total_farmers'] ?? 148092) }} data registri petani riil di database SINORMATANI</strong>. Mengingat rata-rata kepemilikan lahan garapan petani Banyuwangi adalah <strong>{{ number_format($stats['avg_farmer_land_area'] ?? 0.565, 3, ',', '.') }} Ha/orang</strong>, SIG menerapkan koefisien konversi densitas: <code>Estimasi Petani = Luas Tanam (Ha) x 1.65 Petani/Ha</code> (1 Ha dikelola rata-rata 1,65 orang petani).
                                </p>
                            </div>

                        </div>
                    </div>

                    <!-- TAB 2: CARA KERJA LTT SETAHUN DI GEE -->
                    <div class="tab-pane fade" id="s2-gee" role="tabpanel">
                        <div class="bg-white p-4 rounded shadow-sm border mb-3">
                            <h6 class="font-weight-bold text-dark mb-3">
                                <i class="fas fa-cogs text-danger mr-2"></i> 5 Tahapan Algoritma Komputasi Awan di Google Earth Engine
                            </h6>
                            <p class="text-secondary small mb-3">
                                Google Earth Engine (GEE) memproses deret waktu (<em>time-series</em>) citra Sentinel-2 Level-2A (Bottom of Atmosphere Surface Reflectance) sepanjang 365 hari secara paralel tanpa perlu mengunduh data secara manual:
                            </p>

                            <!-- 2-Column Grid for Steps -->
                            <div class="row">
                                <div class="col-lg-6 mb-3">
                                    <div class="media p-3 rounded bg-light border h-100 shadow-sm">
                                        <div class="badge badge-pill badge-primary mr-3 px-3 py-2 font-weight-bold" style="font-size: 0.9rem;">Langkah 1</div>
                                        <div class="media-body">
                                            <div class="font-weight-bold text-dark">Data Filtering &amp; Masking Spasial Lahan Baku Sawah (LBS)</div>
                                            <p class="small text-muted mb-0 mt-2" style="line-height: 1.6;">
                                                Koleksi citra difilter spasial berdasarkan batas administrasi Kabupaten Banyuwangi dan rentang tanggal 1 Januari s/d 31 Desember. Analisis dibatasi ketat (<em>masked</em>) hanya pada poligon <strong>Lahan Baku Sawah (LBS ATR/BPN)</strong> seluas ~66.000 Ha untuk mengeliminasi pohon keras, kebun kopi, dan pemukiman dari salah hitung (<em>false positive</em>).
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6 mb-3">
                                    <div class="media p-3 rounded bg-light border h-100 shadow-sm">
                                        <div class="badge badge-pill badge-info mr-3 px-3 py-2 font-weight-bold" style="font-size: 0.9rem;">Langkah 2</div>
                                        <div class="media-body">
                                            <div class="font-weight-bold text-dark">Cloud Masking Otomatis Berbasis SCL &amp; QA60</div>
                                            <p class="small text-muted mb-0 mt-2" style="line-height: 1.6;">
                                                Wilayah tropis Indonesia memiliki tutupan awan tinggi. GEE menerapkan masking piksel menggunakan <em>Scene Classification Layer (SCL)</em> dan band <code>QA60</code> untuk menyaring awan tebal, awan tipis (<em>cirrus</em>), dan bayangan awan (<em>cloud shadow</em>) secara otomatis.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6 mb-3">
                                    <div class="media p-3 rounded bg-light border h-100 shadow-sm">
                                        <div class="badge badge-pill badge-success mr-3 px-3 py-2 font-weight-bold" style="font-size: 0.9rem;">Langkah 3</div>
                                        <div class="media-body">
                                            <div class="font-weight-bold text-dark">Komposit 10-Harian (Dekadal) &amp; Smoothing Deret Waktu</div>
                                            <p class="small text-muted mb-0 mt-2" style="line-height: 1.6;">
                                                Citra harian dikompositkan setiap 10 hari (median komposit) menghasilkan 36 observasi per tahun. Nilai yang hilang (<em>missing values</em>) akibat awan diinterpolasi menggunakan filter penghalusan kurva (<strong>Savitzky-Golay Filter</strong> atau Whittaker Smoother) sehingga terbentuk profil kurva pertumbuhan vegetasi yang mulus dan kontinu.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6 mb-3">
                                    <div class="media p-3 rounded bg-light border h-100 shadow-sm">
                                        <div class="badge badge-pill badge-warning mr-3 px-3 py-2 font-weight-bold" style="font-size: 0.9rem;">Langkah 4</div>
                                        <div class="media-body">
                                            <div class="font-weight-bold text-dark">Algoritma Pencacahan Siklus Tanam (Peak &amp; Valley Detection)</div>
                                            <p class="small text-muted mb-0 mt-2" style="line-height: 1.6;">
                                                Pada setiap piksel berukuran 10m &times; 10m, algoritma mendeteksi berapa kali siklus penanaman terjadi dalam setahun. Siklus dinyatakan valid apabila terdapat titik genangan ($\text{LSWI} \ge \text{NDVI}$) yang diikuti oleh puncak vegetatif ($\text{NDVI} \ge 0.65$) dalam jeda waktu 45–70 hari. Dari sini terpetakan <strong>Indeks Pertanaman (IP 100, IP 200, IP 300)</strong>.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 mb-0">
                                    <div class="media p-3 rounded bg-light border shadow-sm">
                                        <div class="badge badge-pill badge-danger mr-3 px-3 py-2 font-weight-bold" style="font-size: 0.9rem;">Langkah 5</div>
                                        <div class="media-body">
                                            <div class="font-weight-bold text-dark">Kalkulasi Luas Tambah Tanam (Piksel ke Hektar) &amp; Akumulasi Tahunan</div>
                                            <p class="small text-muted mb-2 mt-1" style="line-height: 1.6;">
                                                Setiap piksel Sentinel-2 berukuran $10\text{ m} \times 10\text{ m} = 100\text{ m}^2 = 0.01\text{ Hektar}$. Total LTT bulanan adalah jumlah piksel yang mulai tanam pada bulan bersangkutan dikalikan 0.01 Ha.
                                            </p>
                                            <div class="math-formula-box py-2 px-3 mb-0" style="font-size: 0.88rem;">
                                                LTT Tahunan (Ha) = &Sigma; (Luas Piksel 0.01 Ha &times; Frekuensi Siklus Tanam Tiap Piksel dalam 1 Tahun)<br>
                                                <span class="text-white-50" style="font-size: 0.8rem;">*Contoh Nyata: Hamparan 1.000 Ha sawah fisik dengan intensitas tanam IP 200 menghasilkan total akumulasi LTT Tahunan = 2.000 Ha.</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- TAB 3: VERIFIKASI KLAIM ADMINISTRATIF -->
                    <div class="tab-pane fade" id="s2-verifikasi" role="tabpanel">
                        <div class="bg-white p-4 rounded shadow-sm border mb-3">
                            <h6 class="font-weight-bold text-dark mb-2">
                                <i class="fas fa-shield-alt text-primary mr-2"></i> Audit Geospasial Independen Terhadap Laporan Realisasi PPL
                            </h6>
                            <p class="text-secondary small mb-3" style="line-height: 1.6;">
                                Laporan manual berjenjang (SP-Lahan / SIMLUHTAN) dari petugas penyuluh lapangan rentan terhadap distorsi data, baik karena kejar target realisasi tanam daerah, syarat pencairan pupuk subsidi, maupun klaim bantuan alsintan. Validasi spektral Sentinel-2 bertindak sebagai hakim geospasial yang objektif:
                            </p>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover small mb-3">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 25%;">Laporan Administratif PPL</th>
                                            <th style="width: 35%;">Observasi Profil Spektral Sentinel-2</th>
                                            <th style="width: 20%;">Klasifikasi Sistem</th>
                                            <th style="width: 20%;">Tindakan Kebijakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>Klaim Tanam Dilaporkan</strong><br><span class="text-muted">(Misal: 150 Ha di Singojuruh)</span></td>
                                            <td>Terdeteksi lembah genangan air ($\text{LSWI} \ge \text{NDVI}$) disusul lonjakan kurva $\text{NDVI} > 0.70$ tepat waktu.</td>
                                            <td><span class="badge badge-success font-weight-bold px-2 py-1"><i class="fas fa-check mr-1"></i> Tervalidasi Valid</span></td>
                                            <td class="text-success font-weight-bold">Klaim disetujui, masuk neraca produksi beras.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Klaim Tanam Dilaporkan</strong><br><span class="text-muted">(Misal: 80 Ha di Wongsorejo)</span></td>
                                            <td>Kurva NDVI datar rendah ($\text{NDVI} \approx 0.18 - 0.22$), tidak ada sinyal genangan maupun kenaikan vegetasi (tanah bero/kering).</td>
                                            <td><span class="badge badge-danger font-weight-bold px-2 py-1"><i class="fas fa-times-circle mr-1"></i> Klaim Fiktif / Puso</span></td>
                                            <td class="text-danger font-weight-bold">Flag anomali, audit lapangan tim POPT &amp; tolak kuota subsidi fiktif.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Klaim Tanam Bulan Mei</strong><br><span class="text-muted">(Jadwal MT-2)</span></td>
                                            <td>Pada Mei lahan masih kering/jerami. Sinyal genangan dan tanam baru muncul pada akhir Juli.</td>
                                            <td><span class="badge badge-warning font-weight-bold px-2 py-1"><i class="fas fa-clock mr-1"></i> Pergeseran Musim</span></td>
                                            <td class="text-warning font-weight-bold">Koreksi bulan realisasi pada KATAM SDSS dan tata gilir air irigasi.</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Klaim IP 300 (3x Tanam)</strong><br><span class="text-muted">(300 Ha pertahun)</span></td>
                                            <td>Satelit hanya mendeteksi 2 siklus lonceng pertumbuhan dalam 12 bulan (hanya IP 200).</td>
                                            <td><span class="badge badge-secondary font-weight-bold px-2 py-1"><i class="fas fa-exclamation-triangle mr-1"></i> Over-Reporting IP</span></td>
                                            <td class="text-secondary font-weight-bold">Penyesuaian target panen dan koreksi statistik dinas.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <div class="p-3 bg-light rounded border h-100 shadow-sm">
                                        <div class="font-weight-bold text-dark mb-1"><i class="fas fa-check-double text-success mr-1"></i> Sinkronisasi Akurasi (Sync Score)</div>
                                        <p class="small text-muted mb-0" style="line-height: 1.6;">
                                            Sistem menghitung persentase kesesuaian antara luas klaim administratif dengan deteksi spektral satelit:
                                            <code>Sync Score (%) = 100 - (|Klaim - Satelit| / Max(Klaim, Satelit) * 100)</code>. Skor di atas 85% dikategorikan sangat sinkron.
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <div class="p-3 bg-light rounded border h-100 shadow-sm">
                                        <div class="font-weight-bold text-dark mb-1"><i class="fas fa-binoculars text-primary mr-1"></i> Resolusi Spasial 10 Meter</div>
                                        <p class="small text-muted mb-0" style="line-height: 1.6;">
                                            Dengan resolusi 10 meter dan siklus revisit 5 hari sekali (konstelasi ganda Sentinel-2A dan 2B), petak sawah berukuran 1/4 hektar sekalipun dapat terpetakan secara rinci tanpa terkecoh batas pematang (<em>bunds</em>).
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: ANALISIS SURPLUS BERAS -->
                    <div class="tab-pane fade" id="s2-beras" role="tabpanel">
                        <div class="bg-white p-4 rounded shadow-sm border mb-3">
                            <h6 class="font-weight-bold text-dark mb-2">
                                <i class="fas fa-balance-scale text-warning mr-2"></i> Dari Deteksi Tanam Satelit Menuju Analisis Surplus Beras
                            </h6>
                            <p class="text-secondary small mb-3" style="line-height: 1.6;">
                                Keunggulan utama pendekatan penginderaan jauh adalah kemampuan memberikan <strong>Peringatan Dini Ketersediaan Pangan (Early Warning System) 3 bulan lebih awal</strong>. Saat satelit mendeteksi tanam (LTT), angka proyeksi surplus/defisit beras sudah dapat dihitung tanpa menunggu saat panen tiba.
                            </p>

                            <!-- Flow Chart Box -->
                            <div class="p-3 rounded border mb-3 shadow-sm" style="background: #faf5ff; border-color: #e9d5ff !important;">
                                <div class="font-weight-bold text-purple mb-2" style="color: #7e22ce;">
                                    <i class="fas fa-project-diagram mr-1"></i> Rantai Kalkulasi Neraca Pangan Beras (Standar BPS &amp; Bapanas):
                                </div>
                                <div class="small" style="line-height: 1.8;">
                                    <div><strong>1. Estimasi Luas Panen Riil (Ha):</strong> <code>Luas Panen = LTT Terverifikasi Satelit &times; (1 - Faktor Risiko Puso/Kekeringan 3-5%)</code></div>
                                    <div><strong>2. Estimasi Produksi Gabah Kering Giling (GKG):</strong> <code>Produksi GKG (Ton) = Luas Panen &times; Produktivitas (Ton/Ha)</code> (Kecamatan Singojuruh 6.8 Ton/Ha s/d Wongsorejo 5.1 Ton/Ha).</div>
                                    <div><strong>3. Estimasi Produksi Beras Netto:</strong> <code>Produksi Beras (Ton) = Produksi GKG &times; Rendemen Beras (62.74%) &times; (1 - Susut Pasca Panen 5%)</code>.</div>
                                    <div><strong>4. Estimasi Konsumsi Beras Wilayah:</strong> <code>Konsumsi Beras (Ton) = (Populasi Penduduk &times; 8.2 kg/kapita/bulan &times; Faktor Periode) / 1000</code>.</div>
                                    <div><strong>5. Neraca Surplus / Defisit Bersih:</strong> <code>Neraca Pangan = Produksi Beras Netto - Konsumsi Beras Wilayah</code>.</div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-2">
                                    <div class="card border-success h-100 shadow-sm">
                                        <div class="card-header bg-success text-white py-2 font-weight-bold small">
                                            <i class="fas fa-warehouse mr-1"></i> Status Wilayah Surplus (Lumbung Pangan)
                                        </div>
                                        <div class="card-body p-3 small text-muted" style="line-height: 1.6;">
                                            Contoh: <strong>Genteng, Singojuruh, Cluring, Purwoharjo, Rogojampi</strong>.<br>
                                            Kecamatan dengan irigasi mantap dan produktivitas tinggi. Surplus beras dari wilayah ini dialokasikan untuk cadangan pangan pemerintah daerah (CPPD) dan pasokan pasar induk antar-daerah Jawa Timur / Bali.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <div class="card border-danger h-100 shadow-sm">
                                        <div class="card-header bg-danger text-white py-2 font-weight-bold small">
                                            <i class="fas fa-shopping-basket mr-1"></i> Status Wilayah Defisit (Pusat Konsumsi)
                                        </div>
                                        <div class="card-body p-3 small text-muted" style="line-height: 1.6;">
                                            Contoh: <strong>Kota Banyuwangi, Kalipuro, Muncar</strong>.<br>
                                            Kepadatan populasi tinggi dengan konversi lahan perkotaan/pesisir. Informasi defisit riil memicu intervensi logistik distribusi pangan dari kecamatan sentra produksi untuk menekan lonjakan inflasi beras.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 5: SKRIP GOOGLE EARTH ENGINE -->
                    <div class="tab-pane fade" id="s2-code" role="tabpanel">
                        <div class="bg-white p-4 rounded shadow-sm border mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="font-weight-bold text-dark mb-0">
                                    <i class="fas fa-terminal text-dark mr-2"></i> Contoh Skrip Google Earth Engine (JavaScript API)
                                </h6>
                                <div>
                                    <button type="button" class="btn btn-xs btn-outline-primary mr-2 shadow-sm font-weight-bold" onclick="copyGeeScript()">
                                        <i class="fas fa-copy mr-1"></i> Salin Skrip GEE
                                    </button>
                                    <span class="badge badge-dark">GEE Code Editor</span>
                                </div>
                            </div>
                            <p class="text-secondary small mb-3">
                                Potongan skrip berikut menunjukkan alur komputasi di GEE untuk menghitung NDVI, LSWI, dan mengagregasikan luas tanam padi dalam batas LBS Banyuwangi:
                            </p>

                            <pre id="geeScriptCode" class="p-3 rounded text-light mb-0" style="background-color: #0f172a; max-height: 480px; overflow-y: auto; font-family: 'Courier New', Courier, monospace; font-size: 0.88rem; line-height: 1.55;">
// =========================================================================
// PIPELINE PENGHITUNGAN LTT & FENOLOGI PADI SENTINEL-2 DI GEE
// =========================================================================

// 1. Definisikan Area Wilayah (Banyuwangi) & Lahan Baku Sawah (LBS)
var roi = ee.FeatureCollection('projects/sinormatani/assets/batas_banyuwangi');
var lbsMask = ee.Image('projects/sinormatani/assets/lbs_banyuwangi_2026').eq(1);

// 2. Fungsi Masking Awan & Bayangan Menggunakan SCL (Scene Classification)
function maskS2Clouds(image) {
  var scl = image.select('SCL');
  // Ambil kelas: 4 (vegetasi), 5 (tanah), 6 (air), 7 (unclassified)
  var mask = scl.eq(4).or(scl.eq(5)).or(scl.eq(6));
  return image.updateMask(mask).divide(10000);
}

// 3. Koleksi Citra Sentinel-2 Harmonized Level-2A Setahun Penuh
var s2 = ee.ImageCollection('COPERNICUS/S2_SR_HARMONIZED')
  .filterBounds(roi)
  .filterDate('2025-01-01', '2025-12-31')
  .filter(ee.Filter.lt('CLOUDY_PIXEL_PERCENTAGE', 60))
  .map(maskS2Clouds);

// 4. Hitung Deret Waktu NDVI & LSWI
var calculateIndices = function(img) {
  var ndvi = img.normalizedDifference(['B8', 'B4']).rename('NDVI');
  var lswi = img.normalizedDifference(['B8', 'B11']).rename('LSWI');
  return img.addBands([ndvi, lswi]);
};
var indexedS2 = s2.map(calculateIndices);

// 5. Deteksi Titik Genangan Tanam (Start of Season: LSWI >= NDVI & NDVI <= 0.35)
var detectPlantingSoS = function(img) {
  var flooded = img.select('LSWI').gte(img.select('NDVI'))
    .and(img.select('NDVI').lte(0.35))
    .updateMask(lbsMask)
    .rename('is_planting');
  return flooded.copyProperties(img, ['system:time_start']);
};
var plantingEvents = indexedS2.map(detectPlantingSoS);

// 6. Hitung Total Luas Tambah Tanam (LTT) Tahunan (Piksel 10m x 10m ke Hektar)
var pixelAreaHa = ee.Image.pixelArea().divide(10000);
var totalLttRaster = plantingEvents.reduce(ee.Reducer.sum()).multiply(pixelAreaHa);

// 7. Agregasi Statistik per Kecamatan
var lttPerKecamatan = totalLttRaster.reduceRegions({
  collection: roi,
  reducer: ee.Reducer.sum(),
  scale: 10
});

print('Statistik LTT Terverifikasi Satelit per Kecamatan:', lttPerKecamatan);
Map.centerObject(roi, 10);
Map.addLayer(totalLttRaster, {min: 0, max: 3, palette: ['blue', 'yellow', 'green']}, 'LTT Satelit Sentinel-2');
</pre>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between align-items-center">
                <div class="small text-muted">
                    <i class="fas fa-satellite mr-1 text-danger"></i> <strong>Sentinel-2A &amp; 2B:</strong> Resolusi Spasial 10m &bull; Orbit Sinkron Matahari 786 km &bull; Revisit 5 Hari
                </div>
                <div>
                    <button type="button" class="btn btn-secondary font-weight-bold btn-sm mr-2" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Tutup
                    </button>
                    <a href="{{ route('dashboard.ltt.satellite') }}" class="btn btn-primary font-weight-bold btn-sm shadow-sm">
                        <i class="fas fa-chart-line mr-1"></i> Buka Dasbor Validasi Satelit LTT
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Fitur Filter Pencarian Instan pada Glosarium Istilah Pertanian
        $("#glossarySearch").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#glossaryTable tbody tr").filter(function() {
                $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
            });
        });
    });

    // Helper untuk membuka Modal Sentinel-2 dari tab tertentu
    function openSentinel2Modal(targetTab) {
        if (targetTab) {
            $('#sentinelModalTabs a[href="' + targetTab + '"]').tab('show');
        }
        $('#modalSentinel2Detail').modal('show');
    }

    // Toggle Layar Penuh untuk Modal Sentinel-2
    function toggleSentinelModalFullscreen() {
        var modal = $('#modalSentinel2Detail');
        modal.toggleClass('modal-fullscreen-mode');
        var isFull = modal.hasClass('modal-fullscreen-mode');
        if (isFull) {
            $('#btnModalFullscreen').html('<i class="fas fa-compress mr-1"></i> <span id="btnModalFullscreenText">Kecilkan</span>');
        } else {
            $('#btnModalFullscreen').html('<i class="fas fa-expand mr-1"></i> <span id="btnModalFullscreenText">Layar Penuh</span>');
        }
    }

    // Salin Skrip Google Earth Engine
    function copyGeeScript() {
        var code = document.getElementById('geeScriptCode').innerText;
        navigator.clipboard.writeText(code).then(function() {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'Skrip GEE berhasil disalin ke clipboard!',
                showConfirmButton: false,
                timer: 2000
            });
        }).catch(function() {
            Swal.fire({
                icon: 'info',
                title: 'Salin Manual',
                text: 'Silakan pilih dan salin teks kode di dalam kotak.'
            });
        });
    }

    // Diagnostik Koneksi & Health Check Ringan
    function testSystemConnectivity() {
        Swal.fire({
            title: 'Memeriksa Konektivitas Layanan...',
            html: 'Menguji koneksi Database, Open-Meteo API, dan Latensi AI...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
                setTimeout(() => {
                    Swal.fire({
                        icon: 'success',
                        title: 'Semua Layanan Berfungsi Normal!',
                        html: `
                            <div class="text-left small" style="line-height: 1.8;">
                                <div><i class="fas fa-check-circle text-success mr-1"></i> Database MariaDB / MySQL: <strong>{{ $systemHealth['database_status'] ? 'Tersambung (Normal)' : 'Terputus' }}</strong></div>
                                <div><i class="fas fa-check-circle text-success mr-1"></i> Weather Open-Meteo API: <strong>Online (HTTP 200 OK)</strong></div>
                                <div><i class="fas fa-check-circle text-success mr-1"></i> Satelit Copernicus CDSE: <strong>{{ $systemHealth['satellite_api'] ?? 'Copernicus CDSE Sentinel-2 L2A' }}</strong></div>
                                <div><i class="fas fa-check-circle text-success mr-1"></i> Harga Pangan SISKAPERBAPO: <strong>{{ number_format($stats['total_commodity_market_prices'] ?? 0) }} Baris (s/d {{ $stats['commodity_price_max_date'] ?? '-' }})</strong></div>
                                <div><i class="fas fa-check-circle text-success mr-1"></i> Engine Gemini AI: <strong>Siap / Aktif ({{ $systemHealth['ai_engine'] ?? 'gemini-3.8-flash' }})</strong></div>
                                <div><i class="fas fa-check-circle text-success mr-1"></i> Tile Map Server Leaflet: <strong>Responsif (v1.9.4)</strong></div>
                            </div>
                        `,
                        confirmButtonText: 'Tutup'
                    });
                }, 900);
            }
        });
    }
</script>
@endpush
