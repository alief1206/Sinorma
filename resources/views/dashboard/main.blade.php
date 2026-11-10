@extends('dashboard.template')
@section('title', 'Dashboard')

@include('dashboard.js.main')

@section('content')

<!-- GAYA CSS KHUSUS DASHBOARD REVAMP -->
<style>
    /* 1. Header Sambutan Modern */
    .dashboard-welcome-banner {
        background: linear-gradient(135deg, #1e3a8a 0%, #0d9488 100%);
        border-radius: 14px;
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(13, 148, 136, 0.25);
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .dashboard-welcome-banner::after {
        content: '';
        position: absolute;
        top: -40px;
        right: -40px;
        width: 220px;
        height: 220px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        pointer-events: none;
    }

    /* 2. Modern Program Chip Cards */
    .stat-card,
    .program-card-chip {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        transition: all 0.2s ease-in-out;
        height: 100%;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.03);
    }
    .stat-card:hover,
    .program-card-chip:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 18px -4px rgba(0, 0, 0, 0.08);
        border-color: #cbd5e1;
    }
    .stat-circle,
    .program-circle-badge {
        min-width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 6px;
        flex-shrink: 0;
        color: #ffffff;
        font-weight: 700;
        font-size: 13.5px;
        line-height: 1;
        text-align: center;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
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
        font-size: 13px;
        color: #1e293b;
        line-height: 1.35;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    .stat-program-label,
    .program-sub-label {
        font-size: 11px;
        color: #64748b;
        font-weight: 500;
        margin-top: 2px;
    }


    /* 2.1 Hover-Expand Container Rekapitulasi Program */
    .program-summary-box {
        max-height: 86px;
        overflow: hidden;
        position: relative;
        transition: max-height 0.45s cubic-bezier(0.4, 0, 0.2, 1);
        padding-bottom: 2px;
    }
    .program-summary-box:hover,
    .program-summary-box.is-expanded {
        max-height: 1200px;
    }
    .program-summary-fade {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 38px;
        background: linear-gradient(to top, #ffffff 20%, rgba(255, 255, 255, 0.85) 65%, transparent 100%);
        pointer-events: none;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        padding-bottom: 4px;
        transition: opacity 0.3s ease;
        z-index: 5;
    }
    .program-summary-box:hover .program-summary-fade,
    .program-summary-box.is-expanded .program-summary-fade {
        opacity: 0;
        pointer-events: none;
    }
    .program-fade-hint {
        font-size: 11px;
        font-weight: 600;
        color: #0d9488;
        background: #ffffff;
        padding: 3px 12px;
        border-radius: 20px;
        border: 1px solid rgba(13, 148, 136, 0.3);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    /* Program Card Chip Interactive & Selected Styles */
    .program-card-chip,
    .stat-card {
        cursor: pointer;
        position: relative;
        user-select: none;
        transition: all 0.2s ease-in-out;
        border: 1.5px solid #e2e8f0;
    }
    .program-card-chip:hover,
    .stat-card:hover {
        transform: translateY(-2px);
        border-color: #0d9488;
        box-shadow: 0 8px 18px rgba(13, 148, 136, 0.15) !important;
    }
    .program-stat-card-item.selected-card .program-card-chip,
    .program-stat-card-item.selected-card .stat-card {
        border-color: #0d9488 !important;
        background: #f0fdfa !important;
        box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.25) !important;
    }
    .program-stat-card-item.selected-card .program-title-text,
    .program-stat-card-item.selected-card .stat-program-title {
        color: #0f766e !important;
    }
    .program-active-badge {
        position: absolute;
        top: -7px;
        right: -7px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #0d9488;
        color: #ffffff;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        z-index: 2;
    }
    .program-stat-card-item.selected-card .program-active-badge {
        display: flex !important;
    }

    /* 3. Filter & Form Control Styling */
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
        border-color: #0d9488 !important;
        box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15) !important;
        outline: none !important;
    }
    .filter-peta-bersih[multiple] {
        overflow-y: auto !important;
    }

    /* Tab Pills Mode */
    .tab-pills-mode .nav-link {
        font-weight: 700;
        padding: 8px 18px !important;
        font-size: 13px;
        border-radius: 8px !important;
        color: #475569;
        transition: all 0.2s ease;
    }
    .tab-pills-mode .nav-link.active {
        background: linear-gradient(135deg, #0d9488 0%, #059669 100%) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 10px rgba(13, 148, 136, 0.25);
    }

    /* Container Choropleth Legend */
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
        background-color: #fff7ed;
        border-left: 4px solid #f97316;
        padding: 10px 14px;
        border-radius: 6px;
        font-size: 12.5px;
        margin-bottom: 14px;
        color: #7c2d12;
    }
</style>

<div class="main-content-container container-fluid px-4 py-3">

    <!-- 1. BANNER SAMBUTAN DASHBOARD REVAMP -->
    <div class="dashboard-welcome-banner d-flex flex-column flex-md-row align-items-md-center justify-content-between position-relative">
        <div class="position-relative" style="z-index: 2;">
            <div class="d-flex align-items-center mb-1">
                <span class="d-inline-flex align-items-center justify-content-center rounded mr-2" style="width: 28px; height: 28px; background: rgba(255, 255, 255, 0.2);">
                    <i class="fas fa-seedling text-white" style="font-size: 14px;"></i>
                </span>
                <h3 class="font-weight-bold text-white mb-0" style="letter-spacing: 0.5px; font-size: 1.55rem;">
                    SINORMATANI BANYUWANGI
                </h3>
            </div>
            <p class="mb-3 text-white-50" style="font-size: 13px;">
                Sistem Informasi Monitoring Bantuan Pertanian &bull; Pemerintah Kabupaten Banyuwangi
            </p>
            <div class="d-inline-flex align-items-center px-3 py-1 text-white rounded-pill shadow-sm" style="background: rgba(255, 255, 255, 0.18); backdrop-filter: blur(6px); border: 1px solid rgba(255, 255, 255, 0.25); font-size: 12.5px; font-weight: 500;">
                <span class="mr-1.5">👋</span> Selamat Datang kembali, <strong class="ml-1 text-white font-weight-bold">{{ $user->name ?? 'Admin' }}</strong>!
            </div>
        </div>
        <div class="mt-3 mt-md-0 text-md-right shrink-0 position-relative" style="z-index: 2;">
            <div class="bg-white text-dark px-3 py-2 shadow-sm d-inline-flex align-items-center" style="border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.4);">
                <div class="rounded mr-2.5 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: #f0fdfa; color: #0d9488; font-size: 15px;">
                    <i class="far fa-calendar-alt"></i>
                </div>
                <div class="text-left leading-tight">
                    <div class="text-muted text-uppercase font-weight-bold" style="font-size: 10px; letter-spacing: 0.5px;">Tanggal Sistem</div>
                    <div class="font-weight-bold text-dark" style="font-size: 12.5px;">{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. TOP 4 KPI HERO METRIC CARDS -->
    <div class="row mb-4">
        <!-- Card 1: Total Petani -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(14, 165, 233, 0.12); color: #0284c7;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Total Petani</div>
                        <div class="hero-metric-value">{{ number_format($jumlahPetani ?? 0) }}</div>
                        <span class="hero-metric-badge badge-soft-info mt-1">
                            <i class="fas fa-check-circle"></i> Terdata
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Kelompok Tani (Poktan) -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(139, 92, 246, 0.12); color: #7c3aed;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Kelompok Tani</div>
                        <div class="hero-metric-value">{{ number_format($jumlahPoktan ?? 0) }}</div>
                        <span class="hero-metric-badge badge-soft-primary mt-1">
                            <i class="fas fa-id-badge"></i> Poktan / UPJA
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Realisasi Bantuan -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Bantuan Tersalurkan</div>
                        <div class="hero-metric-value">{{ number_format($jumlahBantuan ?? 0) }}</div>
                        <span class="hero-metric-badge badge-soft-success mt-1">
                            <i class="fas fa-boxes"></i> Unit / Paket
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Laporan Alsintan -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(245, 158, 11, 0.12); color: #d97706;">
                        <i class="fas fa-cogs"></i>
                    </div>
                    <div>
                        <div class="hero-metric-title">Laporan Alsintan</div>
                        <div class="hero-metric-value">{{ number_format($jumlahAlsintan ?? 0) }}</div>
                        <span class="hero-metric-badge badge-soft-warning mt-1">
                            <i class="fas fa-clipboard-check"></i> Monitoring
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. SEBARAN PROGRAM BANTUAN (HOVER-EXPAND BOX & INTERAKTIF PETA) -->
    <div class="card-modern mb-4 p-3 position-relative">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 border-bottom pb-2">
            <div>
                <h6 class="m-0 font-weight-bold text-dark d-inline-flex align-items-center">
                    <i class="fas fa-th-large text-primary mr-2"></i> Rekapitulasi Program Bantuan Pertanian
                    <span class="badge badge-pill badge-light border text-muted ml-2 font-weight-normal" style="font-size: 11px;">
                        {{ count($programs) }} Program
                    </span>
                </h6>
                <small class="text-muted d-block mt-0.5">
                    <i class="fas fa-mouse-pointer text-teal mr-1" style="color: #0d9488;"></i> Klik kartu program untuk memfilter peta secara langsung
                </small>
            </div>
            <div class="d-flex align-items-center mt-1 mt-md-0">
                <button type="button" id="btn-reset-program-filter" class="btn btn-sm btn-outline-secondary mr-2 py-1 px-2" style="font-size: 11px; display: none;">
                    <i class="fas fa-undo mr-1"></i> Reset Filter Peta
                </button>
                <button type="button" id="btn-toggle-program-expand" class="btn btn-sm btn-light border py-1 px-2 text-secondary" style="font-size: 11px;" title="Buka / Ciutkan Tampilan Penuh">
                    <span class="expand-text"><i class="fas fa-chevron-down mr-1"></i> Buka Semua</span>
                </button>
            </div>
        </div>

        <!-- CONTAINER DENGAN FITUR HOVER EXPAND -->
        <div id="program-summary-box" class="program-summary-box">
            <div class="row" id="program-summary-container">
                @foreach ($programs as $program)
                    <div class="col-12 col-sm-6 col-lg-3 mb-3 program-stat-card-item" data-program-id="{{ $program->id }}">
                        <div class="program-card-chip position-relative">
                            <!-- Indikator Checkmark saat Terpilih di Peta -->
                            <span class="program-active-badge"><i class="fas fa-check"></i></span>

                            <!-- Bulatan Berisi Angka Jumlah Petani -->
                            <div class="program-circle-badge" style="background-color: {{ $program->color ?? '#0d9488' }};" title="{{ number_format($program->jumlah_petani ?? 0) }} Penerima">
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

            <!-- Fade Overlay di Bagian Bawah Baris Pertama (Membuka / Hilang saat Hover) -->
            <div class="program-summary-fade">
                <span class="program-fade-hint">
                    <i class="fas fa-chevron-down mr-1"></i> Arahkan kursor atau klik untuk melihat semua program ({{ count($programs) }})
                </span>
            </div>
        </div>
    </div>

    <!-- 4. PETA INTERAKTIF & FILTER SPASIAL -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card-modern">
                <div class="card-header border-bottom bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center py-3">
                    <div class="mb-2 mb-md-0">
                        <h5 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-map-marked-alt text-teal mr-2" style="color: #0d9488;"></i> Peta Spasial Geografis Bantuan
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
                                        <i class="fas fa-hand-holding-heart mr-1 text-teal" style="color: #0d9488;"></i> Program Bantuan
                                    </label>
                                    <select id="filter" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Program...">
                                        @foreach ($programs as $program)
                                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-marker-alt mr-1 text-teal" style="color: #0d9488;"></i> Kecamatan
                                    </label>
                                    <select id="filter-map-district" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Pilih Kecamatan...">
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-calendar mr-1 text-teal" style="color: #0d9488;"></i> Tahun
                                    </label>
                                    <select id="filter-map-year" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Tahun...">
                                        @for ($i = date('Y'); $i >= 2020; $i--)
                                            <option value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-user-tie mr-1 text-teal" style="color: #0d9488;"></i> Petugas Lapang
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
                                        <i class="fas fa-hand-holding-heart mr-1 text-teal" style="color: #0d9488;"></i> Program Bantuan <span class="text-muted small ml-1">(opsional)</span>
                                    </label>
                                    <select id="filter-gap-program" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Program...">
                                        @foreach ($programs as $program)
                                            <option value="{{ $program->id }}">{{ $program->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-calendar mr-1 text-teal" style="color: #0d9488;"></i> Tahun <span class="text-muted small ml-1">(opsional)</span>
                                    </label>
                                    <select id="filter-gap-year" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Semua Tahun...">
                                        @for ($i = date('Y'); $i >= 2020; $i--)
                                            <option value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-md-5 mb-2">
                                    <label class="filter-label-clean d-block">
                                        <i class="fas fa-users mr-1 text-teal" style="color: #0d9488;"></i> Status Poktan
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
                                        <i class="fas fa-map-marker-alt mr-1 text-teal" style="color: #0d9488;"></i> Kecamatan
                                    </label>
                                    <select id="filter-gap-district" class="form-control filter-peta-bersih" multiple="multiple" data-placeholder="Pilih Kecamatan..." disabled>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-pin mr-1 text-teal" style="color: #0d9488;"></i> Desa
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
