@extends('dashboard.template')
@section('title', 'Dashboard')

@push('styles')
<!-- GAYA CSS KHUSUS DASHBOARD REVAMP: MODERN, BERSIH, INDAH & ELEGAN -->
<style>
    /* 0. Latar Belakang Area Konten Utama: Soft Sage / Earthy Mint Green Lembut */
    body,
    .main-content,
    .main-content-container {
        background-color: #EDF2EE !important;
    }

    /* 0.1 Kontainer Kartu Modern Berlatar Putih Bersih (rounded-2xl) */
    .card-modern {
        background: #ffffff !important;
        border: 1px solid #e2e8f0;
        border-radius: 16px !important; /* rounded-2xl */
        box-shadow: 0 4px 18px -2px rgba(11, 41, 23, 0.05);
        overflow: hidden;
    }

    /* 1. Header Sambutan Modern: Emerald Forest Green Mewah & Bersih */
    .dashboard-welcome-banner {
        background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #047857 100%) !important;
        border-radius: 1.25rem !important; /* rounded-2xl */
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(4, 120, 87, 0.28);
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.15);
    }
    .dashboard-welcome-banner::after {
        content: '';
        position: absolute;
        top: -40px;
        right: -40px;
        width: 240px;
        height: 240px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.12) 0%, rgba(255, 255, 255, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    /* 2. Top 4 KPI Hero Metric Cards: Bersih, Rapi & Elegan (Seragam & Tidak Berantakan) */
    .hero-metric-card {
        background: #ffffff;
        border: 1px solid #e2e8f0 !important;
        border-radius: 14px !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04) !important;
        transition: all 0.22s ease-in-out !important;
    }
    .hero-metric-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px -3px rgba(0, 0, 0, 0.08) !important;
        border-color: #cbd5e1 !important;
    }
    .hero-metric-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .hero-metric-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 2px;
    }
    .hero-metric-value {
        font-size: 1.65rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .hero-metric-badge {
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .badge-soft-blue {
        background-color: #eff6ff !important;
        color: #1d4ed8 !important;
        border: 1px solid #dbeafe !important;
    }
    .badge-soft-purple {
        background-color: #f5f3ff !important;
        color: #6d28d9 !important;
        border: 1px solid #ede9fe !important;
    }
    .badge-soft-success {
        background-color: #ecfdf5 !important;
        color: #047857 !important;
        border: 1px solid #d1fae5 !important;
    }
    .badge-soft-warning {
        background-color: #fffbeb !important;
        color: #b45309 !important;
        border: 1px solid #fef3c7 !important;
    }

    /* 3. Modern Program Chip Cards: Grid 2 Baris (Grid 2x2) Rapi & Compact */
    .program-grid-2x2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    @media (max-width: 767.98px) {
        .program-grid-2x2 {
            grid-template-columns: 1fr;
        }
    }

    .program-stat-card-item {
        cursor: pointer;
        min-width: 0;
    }
    .stat-card,
    .program-card-chip {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 11px 16px;
        transition: all 0.2s ease-in-out;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.03);
        position: relative;
        user-select: none;
    }
    .stat-card:hover,
    .program-card-chip:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px -3px rgba(16, 185, 129, 0.16) !important;
        border-color: #10b981 !important;
    }
    .stat-circle,
    .program-circle-badge {
        min-width: 42px;
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 4px;
        flex-shrink: 0;
        color: #ffffff;
        font-weight: 800;
        font-size: 15px;
        line-height: 1;
        text-align: center;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
    }
    .stat-text-wrap,
    .program-text-wrap {
        display: flex;
        flex-direction: column;
        min-width: 0;
        flex: 1 1 auto;
    }
    .stat-program-title,
    .program-title-text {
        font-weight: 700;
        font-size: 13.5px;
        color: #1e293b;
        line-height: 1.35;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .stat-program-label,
    .program-sub-label {
        font-size: 11.5px;
        color: #64748b;
        font-weight: 500;
        margin-top: 2px;
    }

    .program-stat-card-item.selected-card .program-card-chip,
    .program-stat-card-item.selected-card .stat-card {
        border-color: #059669 !important;
        background: #f0fdf4 !important;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.22) !important;
    }
    .program-stat-card-item.selected-card .program-title-text,
    .program-stat-card-item.selected-card .stat-program-title {
        color: #065f46 !important;
    }
    .program-active-badge {
        position: absolute;
        top: -7px;
        right: -7px;
        width: 22px;
        height: 22px;
        border-radius: 50%;
        background: #059669;
        color: #ffffff;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
        border: 2px solid #ffffff;
        z-index: 4;
    }
    .program-stat-card-item.selected-card .program-active-badge {
        display: flex !important;
    }

    /* 4. Filter & Form Control Styling */
    .filter-peta-bersih {
        height: 38px !important;
        padding: 6px 12px !important;
        font-size: 13.5px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        background-color: #fff !important;
        width: 100% !important;
        color: #334155 !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .filter-peta-bersih:focus {
        border-color: #10b981 !important;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2) !important;
        outline: none !important;
    }
    .filter-peta-bersih[multiple] {
        overflow-y: auto !important;
    }

    /* Tab Pills Mode Interaktif */
    .tab-pills-mode .nav-link {
        font-weight: 700;
        padding: 8px 18px !important;
        font-size: 13px;
        border-radius: 8px !important;
        color: #475569;
        transition: all 0.2s ease;
    }
    .tab-pills-mode .nav-link#tab-bantuan.active {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
    }
    .tab-pills-mode .nav-link#tab-gap.active {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);
    }

    /* 5. Legenda Peta Mode Analisis Kesenjangan (Gap Legend) */
    #gap-legend {
        position: absolute;
        bottom: 24px;
        right: 14px;
        z-index: 500;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(4px);
        padding: 12px 16px;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.12);
        font-size: 12px;
        line-height: 1.6;
        max-width: 290px;
        border: 1px solid rgba(0,0,0,0.06);
    }
    #gap-legend h6 {
        margin: 0 0 8px 0;
        font-size: 12px;
        font-weight: 700;
        color: #0f172a;
    }
    .legend-row {
        display: flex;
        align-items: center;
        margin: 3px 0;
        font-size: 11.5px;
        color: #334155;
    }
    .legend-swatch {
        width: 16px;
        height: 16px;
        border-radius: 4px;
        margin-right: 8px;
        flex-shrink: 0;
    }

    /* Banner info mode gap */
    #gap-info-banner {
        background-color: #fffbeb;
        border-left: 4px solid #f59e0b;
        padding: 10px 14px;
        border-radius: 6px;
        font-size: 12.5px;
        margin-bottom: 14px;
        color: #92400e;
    }
</style>
@endpush

@include('dashboard.js.main')

@section('content')
<div class="main-content-container container-fluid px-4 py-3">

    <!-- 1. BANNER SAMBUTAN DASHBOARD -->
    <div class="dashboard-welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between position-relative">
        <div class="position-relative" style="z-index: 2;">
            <div class="d-flex align-items-center mb-1">
                <span class="d-inline-flex align-items-center justify-content-center rounded mr-2" style="width: 32px; height: 32px; background: rgba(255, 255, 255, 0.2);">
                    <i class="fas fa-seedling text-white" style="font-size: 15px;"></i>
                </span>
                <h3 class="font-weight-bold text-white mb-0" style="letter-spacing: 0.5px; font-size: 1.55rem;">
                    SINORMATANI BANYUWANGI
                </h3>
            </div>
            <p class="mb-3 text-white-50" style="font-size: 13px;">
                Sistem Informasi Monitoring Bantuan Pertanian &bull; Pemerintah Kabupaten Banyuwangi
            </p>
            <div class="d-inline-flex align-items-center px-3 py-1.5 text-white rounded-pill shadow-sm" style="background: rgba(255, 255, 255, 0.16); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.28); font-size: 12.5px; font-weight: 500;">
                <span class="mr-1.5">👋</span> Selamat Datang kembali, <strong class="ml-1 text-white font-weight-bold">{{ $user->name ?? 'Admin' }}</strong>!
            </div>
        </div>
        <div class="mt-3 mt-md-0 text-md-right shrink-0 position-relative" style="z-index: 2;">
            <div class="bg-white text-dark px-3 py-2 shadow-sm d-inline-flex align-items-center" style="border-radius: 12px; border: 1px solid #e2e8f0;">
                <div class="rounded mr-2.5 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #ecfdf5; color: #059669; font-size: 16px;">
                    <i class="far fa-calendar-alt"></i>
                </div>
                <div class="text-left leading-tight">
                    <div class="text-muted text-uppercase font-weight-bold" style="font-size: 10px; letter-spacing: 0.5px; color: #64748b !important;">Tanggal Sistem</div>
                    <div class="font-weight-bold" style="font-size: 12.5px; color: #0f172a;">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. 5 METRIK UTAMA DASHBOARD: ELEVATED WHITE CARDS (GRID 2 BARIS: 3 ATAS, 2 BAWAH) -->
    <!-- BARIS 1: 3 KARTU ATAS -->
    <div class="row mb-2">
        <!-- Card 1: Total Kelompok Tani (Poktan) -->
        <div class="col-12 col-md-4 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: #f5f3ff; color: #7c3aed;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Total Poktan</div>
                        <div class="hero-metric-value">{{ number_format($totalPoktan ?? $jumlahPoktan ?? 0) }}</div>
                        <span class="hero-metric-badge badge-soft-purple mt-1">
                            <i class="fas fa-id-badge"></i> Kelompok Tani Terdaftar
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Total Petani -->
        <div class="col-12 col-md-4 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: #eff6ff; color: #2563eb;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Total Petani</div>
                        <div class="hero-metric-value">{{ number_format($totalPetani ?? $jumlahPetani ?? 0) }}</div>
                        <span class="hero-metric-badge badge-soft-blue mt-1">
                            <i class="fas fa-check-circle"></i> Basis Data Petani
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Total Gapoktan -->
        <div class="col-12 col-md-4 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: #fffbeb; color: #d97706;">
                        <i class="fas fa-sitemap"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Total Gapoktan</div>
                        <div class="hero-metric-value">{{ number_format($totalGapoktan ?? 0) }}</div>
                        <span class="hero-metric-badge badge-soft-warning mt-1">
                            <i class="fas fa-network-wired"></i> Gabungan Poktan
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BARIS 2: 2 KARTU BAWAH (PROPORSIONAL & TIDAK PADAT) -->
    <div class="row mb-4">
        <!-- Card 4: Total Subsektor -->
        <div class="col-12 col-md-6 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: #ecfdf5; color: #059669;">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Total Subsektor</div>
                        <div class="hero-metric-value">{{ number_format($totalSubsektor ?? 5) }} <span style="font-size: 1rem; font-weight: 600; color: #64748b;">Subsektor</span></div>
                        <span class="hero-metric-badge badge-soft-success mt-1">
                            <i class="fas fa-leaf"></i> Pangan, Hortikultura, Perkebunan, Peternakan
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 5: Total Luas Lahan -->
        <div class="col-12 col-md-6 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: #f0fdfa; color: #0d9488;">
                        <i class="fas fa-map-marked-alt"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Total Luas Lahan</div>
                        <div class="hero-metric-value">{{ number_format($totalLuasLahan ?? 0, 2, ',', '.') }} <span style="font-size: 1.1rem; font-weight: 700; color: #059669;">Ha</span></div>
                        <span class="hero-metric-badge mt-1" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                            <i class="fas fa-vector-square"></i> Luas Hamparan Terverifikasi
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. SEBARAN PROGRAM BANTUAN (GRID 2 BARIS / 2x2 RAPI & COMPACT) -->
    <div class="card-modern mb-4 p-3 position-relative">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 border-bottom pb-2">
            <div>
                <h6 class="m-0 font-weight-bold text-dark d-inline-flex align-items-center">
                    <i class="fas fa-th-large mr-2" style="color: #059669;"></i> Rekapitulasi Program Bantuan Pertanian
                    <span class="badge badge-pill ml-2 font-weight-bold" style="font-size: 11px; background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                        {{ count($programs) }} Program
                    </span>
                </h6>
                <small class="text-muted d-block mt-0.5">
                    <i class="fas fa-mouse-pointer mr-1" style="color: #059669;"></i> Klik kartu program untuk memfilter peta secara langsung
                </small>
            </div>
            <div class="d-flex align-items-center mt-1 mt-md-0">
                <button type="button" id="btn-reset-program-filter" class="btn btn-sm btn-outline-secondary py-1 px-2.5" style="font-size: 11px; display: none; border-radius: 6px;">
                    <i class="fas fa-undo mr-1"></i> Reset Filter Peta
                </button>
            </div>
        </div>

        <!-- TATA LETAK GRID 2 BARIS (GRID 2x2) -->
        <div id="program-summary-container" class="program-grid-2x2">
            @foreach ($programs as $program)
                <div class="program-stat-card-item" data-program-id="{{ $program->id }}">
                    <div class="program-card-chip position-relative h-100">
                        <!-- Indikator Checkmark saat Terpilih di Peta -->
                        <span class="program-active-badge"><i class="fas fa-check"></i></span>

                        <!-- Bulatan Berisi Angka Jumlah Petani -->
                        <div class="program-circle-badge" style="background-color: {{ $program->color ?? '#059669' }};" title="{{ number_format($program->jumlah_petani ?? 0) }} Penerima">
                            {{ number_format($program->jumlah_petani ?? 0) }}
                        </div>
                        <!-- Judul Program (Wrap) & Label -->
                        <div class="program-text-wrap">
                            <div class="program-title-text" title="{{ $program->name }}">{{ $program->name }}</div>
                            <div class="program-sub-label">
                                <i class="fas fa-user-check text-success mr-1"></i> Penerima Bantuan
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- 4. PETA INTERAKTIF & FILTER SPASIAL -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card-modern">
                <div class="card-header border-bottom bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center py-3">
                    <div class="mb-2 mb-md-0">
                        <h5 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-map-marked-alt mr-2" style="color: #059669;"></i> Peta Spasial Geografis Bantuan
                        </h5>
                        <small class="text-muted">Pilih mode tampilan untuk melihat sebaran titik bantuan atau analisis gap antar desa.</small>
                    </div>

                    <!-- TAB PILLS: PILIH MODE PETA -->
                    <ul class="nav nav-pills tab-pills-mode" role="tablist">
                        <li class="nav-item mr-2">
                            <a class="nav-link active" id="tab-bantuan" data-toggle="pill" href="#mode-bantuan" role="tab">
                                <i class="fas fa-map-pin mr-1"></i> Sebaran Bantuan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="tab-gap" data-toggle="pill" href="#mode-gap" role="tab">
                                <i class="fas fa-chart-pie mr-1"></i> Gap Analysis Desa
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body bg-light border-bottom p-3">
                    <div class="tab-content">
                        <!-- FILTER MODE BANTUAN SEBARAN -->
                        <div class="tab-pane fade show active" id="mode-bantuan" role="tabpanel">
                            <div class="row">
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-hand-holding-heart mr-1" style="color: #059669;"></i> Program Bantuan
                                    </label>
                                    <select id="filter" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Program...">
                                        @foreach ($programs as $program)
                                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-marker-alt mr-1" style="color: #059669;"></i> Kecamatan
                                    </label>
                                    <select id="filter-map-district" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Pilih Kecamatan...">
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-calendar mr-1" style="color: #059669;"></i> Tahun
                                    </label>
                                    <select id="filter-map-year" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Tahun...">
                                        @for ($i = date('Y'); $i >= 2020; $i--)
                                            <option value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-user-tie mr-1" style="color: #059669;"></i> Petugas Lapang
                                    </label>
                                    <select id="filter-map-officer" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Petugas...">
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- FILTER MODE GAP ANALYSIS -->
                        <div class="tab-pane fade" id="mode-gap" role="tabpanel">
                            <div id="gap-info-banner">
                                <i class="fas fa-info-circle mr-1"></i>
                                <b>Mode Gap Analysis Desa</b> — menampilkan gradasi wilayah desa berdasarkan persentase kelompok tani yang belum terjangkau bantuan.
                            </div>

                            <!-- BARIS 1: Program + Tahun + Status Poktan -->
                            <div class="row">
                                <div class="col-md-4 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-hand-holding-heart mr-1" style="color: #059669;"></i> Program Bantuan <span class="text-muted small ml-1">(opsional)</span>
                                    </label>
                                    <select id="filter-gap-program" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Program...">
                                        @foreach ($programs as $program)
                                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-calendar mr-1" style="color: #059669;"></i> Tahun <span class="text-muted small ml-1">(opsional)</span>
                                    </label>
                                    <select id="filter-gap-year" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Tahun...">
                                        @for ($i = date('Y'); $i >= 2020; $i--)
                                            <option value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-md-5 mb-2">
                                    <label class="filter-label-clean d-block">
                                        <i class="fas fa-users mr-1" style="color: #059669;"></i> Status Poktan
                                    </label>
                                    <div class="btn-group btn-group-sm btn-group-toggle" data-toggle="buttons" id="filter-poktan-status-group" style="margin-top:2px;">
                                        <label class="btn btn-outline-secondary active">
                                            <input type="radio" name="poktan_status" id="poktan-status-all" value="all" checked autocomplete="off">
                                            <i class="fas fa-globe mr-1"></i> Semua
                                        </label>
                                        <label class="btn btn-outline-success">
                                            <input type="radio" name="poktan_status" id="poktan-status-sudah" value="sudah" autocomplete="off">
                                            <i class="fas fa-check-circle mr-1"></i> Sudah
                                        </label>
                                        <label class="btn btn-outline-danger">
                                            <input type="radio" name="poktan_status" id="poktan-status-belum" value="belum" autocomplete="off">
                                            <i class="fas fa-exclamation-circle mr-1"></i> Belum
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- BARIS 2: Kecamatan + Desa (CASCADE) + Reset Button -->
                            <div class="row mt-2 pt-2 border-top">
                                <div class="col-md-4 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-marker-alt mr-1" style="color: #059669;"></i> Kecamatan
                                    </label>
                                    <select id="filter-gap-district" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Pilih Kecamatan..." disabled>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-pin mr-1" style="color: #059669;"></i> Desa
                                    </label>
                                    <select id="filter-gap-subdistrict" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Pilih kecamatan dulu..." disabled>
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="font-weight-bold text-dark small text-uppercase mb-1 d-block">&nbsp;</label>
                                    <button type="button" id="btn-reset-gap-filter" class="btn btn-sm btn-outline-secondary btn-block font-weight-bold" title="Reset filter">
                                        <i class="fas fa-undo mr-1"></i> Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CONTAINER PETA LEAFLET -->
                <div class="p-0 position-relative">
                    <div id="map-bantuan" style="min-width: 100% !important; height: 580px; border-radius: 0 0 12px 12px;">
                        <div id="loading-overlay">
                            <div class="spinner"></div>
                        </div>
                    </div>

                    <!-- LEGEND CHOROPLETH -->
                    <div id="gap-legend" style="display: none;">
                        <h6><i class="fas fa-layer-group text-primary mr-1"></i> Legenda: Cakupan Bantuan</h6>
                        <div class="legend-row">
                            <span class="legend-swatch" style="background:#dc2626;"></span>
                            <span>Prioritas Tinggi (&gt; 60% belum)</span>
                        </div>
                        <div class="legend-row">
                            <span class="legend-swatch" style="background:#f59e0b;"></span>
                            <span>Sedang (30% – 60% belum)</span>
                        </div>
                        <div class="legend-row">
                            <span class="legend-swatch" style="background:#10b981;"></span>
                            <span>Coverage Baik (&lt; 30% belum)</span>
                        </div>
                        <div class="legend-row">
                            <span class="legend-swatch" style="background:#9ca3af;"></span>
                            <span>Tanpa Data Poktan</span>
                        </div>
                        <hr style="margin: 6px 0;">
                        <div class="legend-row">
                            <span style="display:inline-block; width:12px; height:12px; background:#dc2626; border-radius:50%; margin-right:6px;"></span>
                            <span>Poktan Belum Menerima</span>
                        </div>
                        <div class="legend-row">
                            <span style="display:inline-block; width:12px; height:12px; background:#10b981; border-radius:50%; margin-right:6px;"></span>
                            <span>Poktan Sudah Terbantu</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
