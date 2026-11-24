@extends('dashboard.template')

@section('title', 'Monitoring Pupuk Bersubsidi & Validasi NDVI')

@section('content')
<style>
    /* Styling Dashboard Pupuk Bersubsidi */
    .fert-hero-banner {
        background: linear-gradient(135deg, #065f46 0%, #0d9488 50%, #1e3a8a 100%);
        border-radius: 14px;
        padding: 24px 28px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(6, 95, 70, 0.3);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
    }
    .fert-hero-banner::after {
        content: '';
        position: absolute;
        top: -50px;
        right: -50px;
        width: 240px;
        height: 240px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        pointer-events: none;
    }
    .hero-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    .hero-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px -6px rgba(0, 0, 0, 0.08);
        border-color: #cbd5e1;
    }
    .hero-stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .hero-stat-value {
        font-size: 24px;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.5px;
    }
    .hero-stat-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
    }
    .year-pill-btn {
        padding: 6px 16px;
        border-radius: 20px;
        font-weight: 700;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: #ffffff;
        background: rgba(255, 255, 255, 0.15);
    }
    .year-pill-btn:hover {
        background: rgba(255, 255, 255, 0.25);
    }
    .year-pill-btn.active {
        background: #ffffff;
        color: #065f46;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    .fertilizer-progress {
        height: 8px;
        border-radius: 6px;
        background-color: #f1f5f9;
        overflow: hidden;
    }
    #map-fertilizer {
        height: 520px;
        width: 100%;
        border-radius: 12px;
        z-index: 1;
    }
    .fert-legend-box {
        background: white;
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        font-size: 11.5px;
        line-height: 1.6;
    }
    .legend-color-dot {
        width: 12px;
        height: 12px;
        border-radius: 3px;
        display: inline-block;
        margin-right: 6px;
        vertical-align: middle;
    }
    .fert-badge-type {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 6px;
    }
    .card-modern {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.03);
    }
    .nav-tabs-custom .nav-link {
        border-radius: 20px;
        margin-right: 8px;
        color: #475569;
        font-weight: 700;
        font-size: 13px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 8px 18px;
        transition: all 0.2s;
    }
    .nav-tabs-custom .nav-link:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .nav-tabs-custom .nav-link.active {
        background: #0d9488 !important;
        color: #ffffff !important;
        border-color: #0d9488 !important;
        box-shadow: 0 4px 12px rgba(13, 148, 136, 0.25);
    }
    #fertilizer-map-card.is-map-fullscreen {
        position: fixed !important;
        inset: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 99999 !important;
        border-radius: 0 !important;
        margin: 0 !important;
        padding: 16px 20px !important;
        background: #ffffff !important;
        box-shadow: none !important;
        display: flex;
        flex-direction: column;
    }
    #fertilizer-map-card.is-map-fullscreen #map-fertilizer {
        flex: 1 1 auto;
        height: calc(100vh - 90px) !important;
        width: 100% !important;
        border-radius: 8px;
    }
    .rekap-subtabs .nav-link {
        border-radius: 20px;
        font-size: 12.5px;
        font-weight: 700;
        color: #475569;
        background: #f1f5f9;
        margin-right: 8px;
        padding: 6px 16px;
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
    }
    .rekap-subtabs .nav-link:hover {
        background: #e2e8f0;
        color: #1e293b;
    }
    .rekap-subtabs .nav-link.active {
        background: #059669 !important;
        color: #ffffff !important;
        border-color: #059669 !important;
        box-shadow: 0 2px 6px rgba(5, 150, 105, 0.25);
    }
    .btn-toggle-basis {
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 12px;
        transition: all 0.2s;
    }
    .btn-toggle-basis.active {
        background: #059669 !important;
        color: #ffffff !important;
        border-color: #059669 !important;
        box-shadow: 0 2px 6px rgba(5, 150, 105, 0.25);
    }
</style>

<div class="main-content-container container-fluid px-4 py-3">

    <!-- 1. HERO BANNER HEADER -->
    <div class="fert-hero-banner">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge badge-light text-success font-weight-bold px-3 py-1 mb-2" style="font-size: 11px;">
                    <i class="fas fa-check-circle mr-1"></i> SINKRONISASI SK REALOKASI KECAMATAN &amp; VALIDASI NDVI SATELIT
                </span>
                <h3 class="font-weight-bold text-white mb-1">
                    MONITORING DISTRIBUSI &amp; SERAPAN PUPUK BERSUBSIDI
                </h3>
                <p class="text-white-50 m-0" style="font-size: 13.5px;" id="hero-sk-caption">
                    Rekonsiliasi kuota resmi SK Bupati/Dinas per Kecamatan vs Usulan Kebutuhan e-RDKK vs Realisasi Fisik iPubers terintegrasi Citra Satelit Sentinel-2.
                </p>
            </div>
            <div class="col-lg-4 text-lg-right mt-3 mt-lg-0">
                <div class="d-inline-flex align-items-center bg-dark bg-opacity-25 p-1 rounded-pill" style="background: rgba(0,0,0,0.2);">
                    <button class="year-pill-btn {{ ($selectedYear ?? 2026) == 2026 ? 'active' : '' }}" onclick="switchYear(2026)" id="btn-year-2026">
                        <i class="fas fa-calendar-check mr-1"></i> Tahun 2026
                    </button>
                    <button class="year-pill-btn {{ ($selectedYear ?? 2026) == 2025 ? 'active' : '' }}" onclick="switchYear(2025)" id="btn-year-2025">
                        <i class="fas fa-history mr-1"></i> Tahun 2025
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. TAB NAVIGASI TIGA PILAR SISTEM -->
    <ul class="nav nav-tabs nav-tabs-custom mb-3 border-bottom-0" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" data-toggle="tab" href="#tab-fertilizer-macro" role="tab">
                <i class="fas fa-clipboard-check mr-1"></i> 1. Rekapitulasi Alokasi SK &amp; Penyaluran Kios
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#tab-fertilizer-ndvi" role="tab" onclick="triggerNdviTab()">
                <i class="fas fa-satellite mr-1"></i> 2. Validasi Satelit NDVI &amp; Audit Dosis Spasial
                <span class="badge badge-light text-primary ml-1" style="font-size: 10px;">Sentinel-2</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" data-toggle="tab" href="#tab-fertilizer-ledger" role="tab">
                <i class="fas fa-book mr-1"></i> 3. Buku Kontrol Digital Petani (Cek NIK)
            </a>
        </li>
    </ul>

    <!-- 3. FILTER BAR DINAMIS -->
    <div class="card-modern p-3 mb-4">
        <div class="row align-items-center">
            <div class="col-md-4 mb-2 mb-md-0">
                <label class="small text-muted font-weight-bold mb-1">Kecamatan</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0"><i class="fas fa-map-marker-alt text-muted"></i></span>
                    </div>
                    <select id="filter-district" class="form-control border-left-0 font-weight-bold">
                        <option value="">-- Seluruh Banyuwangi (25 Kecamatan) --</option>
                        @foreach ($districts as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="col-md-4 mb-2 mb-md-0">
                <label class="small text-muted font-weight-bold mb-1">Cari Kios Pengecer Resmi</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0"><i class="fas fa-store text-muted"></i></span>
                    </div>
                    <input type="text" id="filter-kiosk-keyword" class="form-control border-left-0" placeholder="Ketik kode/nama kios pengecer...">
                </div>
            </div>
            <div class="col-md-4 text-md-right mt-3 mt-md-0 pt-md-3">
                <button class="btn btn-outline-secondary px-3 mr-2" onclick="resetFilters()">
                    <i class="fas fa-redo-alt mr-1"></i> Reset
                </button>
                <button class="btn btn-success px-4 font-weight-bold" onclick="refreshDashboardData()">
                    <i class="fas fa-sync-alt mr-1"></i> Muat Ulang Data
                </button>
            </div>
        </div>
    </div>

    <div class="tab-content">
        <!-- ============================================================== -->
        <!-- TAB 1: REKAPITULASI ALOKASI SK & PENYALURAN KIOS (MAKRO)       -->
        <!-- ============================================================== -->
        <div class="tab-pane fade show active" id="tab-fertilizer-macro" role="tabpanel">
            <!-- 4 Hero KPI Cards -->
            <div class="row mb-4">
                <!-- Card 1: Kuota Alokasi Resmi SK Pemerintah -->
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="hero-stat-card border-success">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="hero-stat-label text-success">Alokasi Resmi SK Dinas/Bupati</span>
                            <div class="hero-stat-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                                <i class="fas fa-stamp"></i>
                            </div>
                        </div>
                        <div class="hero-stat-value text-success" id="stat-sk-ton">... Ton</div>
                        <div class="text-muted mt-2 small">
                            <i class="fas fa-file-contract mr-1"></i> <b id="stat-sk-name">Realokasi Keempat 2026</b>
                        </div>
                        <div class="text-muted small mt-1">
                            <span><i class="fas fa-check mr-1"></i> Kuota Sah yang Disetujui Pemprov</span>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Realisasi Tebus Fisik iPubers -->
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="hero-stat-card border-primary">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="hero-stat-label text-primary">Realisasi Tebus Fisik iPubers</span>
                            <div class="hero-stat-icon" style="background: rgba(37, 99, 235, 0.12); color: #2563eb;">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                        <div class="hero-stat-value text-primary" id="stat-redempt-ton">... Ton</div>
                        <div class="d-flex align-items-center justify-content-between text-muted mt-2" style="font-size: 12px;">
                            <span><i class="fas fa-user-check mr-1"></i> <b id="stat-redempt-farmers">-</b> Petani Tebus</span>
                            <span><i class="fas fa-receipt mr-1"></i> <b id="stat-redempt-trx">-</b> Nota F6</span>
                        </div>
                        <div class="text-muted small mt-1">
                            <span>Sisa Kuota SK: <b class="text-danger" id="stat-sisa-sk-ton">- Ton</b></span>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Rasio Serapan terhadap Alokasi SK -->
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="hero-stat-card border-warning">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="hero-stat-label text-warning">Tingkat Serapan Kuota SK</span>
                            <div class="hero-stat-icon" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b;">
                                <i class="fas fa-chart-pie"></i>
                            </div>
                        </div>
                        <div class="hero-stat-value text-warning" id="stat-pct-sk">... %</div>
                        <div class="fertilizer-progress mt-2">
                            <div class="progress-bar bg-warning" id="progress-fert-sk" style="width: 0%;"></div>
                        </div>
                        <div class="text-muted mt-2 small" id="stat-absorption-badge">
                            Memuat status serapan...
                        </div>
                    </div>
                </div>

                <!-- Card 4: Usulan e-RDKK & Gap Defisit Kuota -->
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="hero-stat-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="hero-stat-label text-secondary">Usulan Petani (e-RDKK)</span>
                            <div class="hero-stat-icon" style="background: rgba(100, 116, 139, 0.12); color: #64748b;">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <div class="hero-stat-value text-dark" id="stat-erdkk-ton">... Ton</div>
                        <div class="text-danger mt-2 small font-weight-bold" id="stat-erdkk-gap">
                            <i class="fas fa-arrow-down mr-1"></i> Defisit Kuota Pusat: - Ton
                        </div>
                        <div class="text-muted small mt-1">
                            <span><i class="fas fa-lock mr-1"></i> Plafon Maksimal Petani</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Breakdown Komparasi Kuota per Komoditas Pupuk -->
            <div class="card-modern p-4 mb-4">
                <h6 class="font-weight-bold text-dark mb-3">
                    <i class="fas fa-layer-group text-primary mr-1"></i> Komparasi Kuota Resmi SK vs Realisasi Penebusan per Komoditas Pupuk
                </h6>
                <div class="row">
                    <!-- Urea -->
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="p-3 border rounded-lg bg-light h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-weight-bold text-dark">Pupuk Urea</span>
                                <span class="fert-badge-type bg-primary text-white" id="badge-urea-pct">0%</span>
                            </div>
                            <div class="small text-muted mb-1">Alokasi SK: <b id="val-alloc-urea">0</b> Ton</div>
                            <div class="small text-muted mb-1">Tebus: <b class="text-primary" id="val-tebus-urea">0</b> Ton</div>
                            <div class="small text-muted mb-1">Sisa Kuota: <b class="text-danger" id="val-sisa-urea">0</b> Ton</div>
                            <div class="small text-muted">Usulan e-RDKK: <span id="val-erdkk-urea">0</span> Ton</div>
                            <div class="fertilizer-progress mt-2">
                                <div class="progress-bar bg-primary" id="progress-urea" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- NPK -->
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="p-3 border rounded-lg bg-light h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-weight-bold text-dark">Pupuk NPK Phonska</span>
                                <span class="fert-badge-type bg-success text-white" id="badge-npk-pct">0%</span>
                            </div>
                            <div class="small text-muted mb-1">Alokasi SK: <b id="val-alloc-npk">0</b> Ton</div>
                            <div class="small text-muted mb-1">Tebus: <b class="text-success" id="val-tebus-npk">0</b> Ton</div>
                            <div class="small text-muted mb-1">Sisa Kuota: <b class="text-danger" id="val-sisa-npk">0</b> Ton</div>
                            <div class="small text-muted">Usulan e-RDKK: <span id="val-erdkk-npk">0</span> Ton</div>
                            <div class="fertilizer-progress mt-2">
                                <div class="progress-bar bg-success" id="progress-npk" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Organik -->
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="p-3 border rounded-lg bg-light h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-weight-bold text-dark">Pupuk Organik</span>
                                <span class="fert-badge-type bg-warning text-dark" id="badge-org-pct">0%</span>
                            </div>
                            <div class="small text-muted mb-1">Alokasi SK: <b id="val-alloc-org">0</b> Ton</div>
                            <div class="small text-muted mb-1">Tebus: <b class="text-warning" id="val-tebus-org">0</b> Ton</div>
                            <div class="small text-muted mb-1">Sisa Kuota: <b class="text-danger" id="val-sisa-org">0</b> Ton</div>
                            <div class="small text-muted">Usulan e-RDKK: <span id="val-erdkk-org">0</span> Ton</div>
                            <div class="fertilizer-progress mt-2">
                                <div class="progress-bar bg-warning" id="progress-org" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- ZA -->
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="p-3 border rounded-lg bg-light h-100">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-weight-bold text-dark">Pupuk ZA / Khusus</span>
                                <span class="fert-badge-type bg-info text-white" id="badge-za-pct">0%</span>
                            </div>
                            <div class="small text-muted mb-1">Alokasi SK: <b id="val-alloc-za">0</b> Ton</div>
                            <div class="small text-muted mb-1">Tebus: <b class="text-info" id="val-tebus-za">0</b> Ton</div>
                            <div class="small text-muted mb-1">Sisa Kuota: <b class="text-danger" id="val-sisa-za">0</b> Ton</div>
                            <div class="small text-muted">Usulan e-RDKK: <span id="val-erdkk-za">0</span> Ton</div>
                            <div class="fertilizer-progress mt-2">
                                <div class="progress-bar bg-info" id="progress-za" style="width: 0%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Rekapitulasi: Kecamatan & Kios Pengecer Resmi (Format Resmi SK & iPubers) -->
            <div class="card-modern p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="font-weight-bold text-dark m-0">
                            <i class="fas fa-table text-success mr-1"></i> Rekapitulasi Alokasi SK &amp; Realisasi Penebusan
                        </h5>
                        <p class="text-muted small m-0 mt-1">
                            Evaluasi kinerja serapan kuota pupuk bersubsidi berbasis Alokasi Resmi SK Pemerintah dan Usulan e-RDKK.
                        </p>
                    </div>
                    <!-- Tab Mini (Pill Sub-Tabs) -->
                    <ul class="nav nav-pills rekap-subtabs mt-2 mt-md-0" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="pill" href="#subtab-rekap-district" role="tab">
                                <i class="fas fa-landmark mr-1"></i> Per Kecamatan (25)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="pill" href="#subtab-rekap-kiosk" role="tab" onclick="fetchKioskComparison()">
                                <i class="fas fa-store mr-1"></i> Per Kios Pengecer (<span id="badge-kiosk-tab-count">793 Kios</span>)
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="tab-content">
                    <!-- Subtab 1: Rekap per Kecamatan -->
                    <div class="tab-pane fade show active" id="subtab-rekap-district" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-hover table-bordered table-sm text-center mb-0 bg-white" id="table-district-comparison" style="font-size: 12.5px;">
                                <thead class="bg-light font-weight-bold text-dark">
                                    <tr>
                                        <th rowspan="2" class="align-middle">No</th>
                                        <th rowspan="2" class="align-middle text-left">Kecamatan</th>
                                        <th rowspan="2" class="align-middle">Usulan e-RDKK (Ton)</th>
                                        <th colspan="2" class="align-middle bg-success text-white">Alokasi SK Pemerintah (Ton)</th>
                                        <th colspan="3" class="align-middle bg-primary text-white">Realisasi Tebus iPubers (Ton)</th>
                                        <th rowspan="2" class="align-middle">Sisa SK (Ton)</th>
                                        <th rowspan="2" class="align-middle">% Serapan SK</th>
                                        <th rowspan="2" class="align-middle">Status Serapan</th>
                                    </tr>
                                    <tr>
                                        <th class="bg-success text-white">Semula</th>
                                        <th class="bg-success text-white">Menjadi (Final)</th>
                                        <th class="bg-primary text-white">Urea</th>
                                        <th class="bg-primary text-white">NPK</th>
                                        <th class="bg-primary text-white">Total Tebus</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-district-comparison">
                                    <!-- Dimuat dinamis via AJAX -->
                                </tbody>
                                <tfoot class="bg-light font-weight-bold text-dark" id="tfoot-district-comparison">
                                    <!-- Total Rangkuman -->
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Subtab 2: Rekap per Kios Pengecer Resmi -->
                    <div class="tab-pane fade" id="subtab-rekap-kiosk" role="tabpanel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                <div class="input-group input-group-sm" style="max-width: 320px;">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light border-right-0"><i class="fas fa-search text-muted"></i></span>
                                    </div>
                                    <input type="text" id="search-kiosk-input" class="form-control border-left-0" placeholder="Cari nama kios, kode, atau desa..." onkeyup="onKioskSearch()">
                                </div>
                                <button class="btn btn-sm btn-outline-secondary ml-2" onclick="fetchKioskComparison(true)" title="Muat Ulang Data Kios">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                            <div>
                                <span class="badge badge-light border text-muted px-2 py-1" id="kiosk-table-info">
                                    Menampilkan data kios...
                                </span>
                            </div>
                        </div>
                        <div class="table-responsive" style="max-height: 520px; overflow-y: auto;">
                            <table class="table table-hover table-bordered table-sm text-center mb-0 bg-white" id="table-kiosk-comparison" style="font-size: 12px;">
                                <thead class="bg-light font-weight-bold text-dark sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th rowspan="2" class="align-middle" style="width: 40px;">No</th>
                                        <th rowspan="2" class="align-middle text-left" style="min-width: 170px;">Nama Kios &amp; Kode</th>
                                        <th rowspan="2" class="align-middle text-left">Kecamatan</th>
                                        <th rowspan="2" class="align-middle text-left">Desa</th>
                                        <th rowspan="2" class="align-middle" style="min-width: 110px;">Kelompok Tani</th>
                                        <th rowspan="2" class="align-middle">Petani (NIK)</th>
                                        <th rowspan="2" class="align-middle">Usulan e-RDKK (Ton)</th>
                                        <th rowspan="2" class="align-middle bg-success text-white">Alokasi SK Prorata (Ton)</th>
                                        <th colspan="3" class="align-middle bg-primary text-white">Realisasi Tebus iPubers (Ton)</th>
                                        <th rowspan="2" class="align-middle">Sisa SK (Ton)</th>
                                        <th rowspan="2" class="align-middle">% Serap SK</th>
                                        <th rowspan="2" class="align-middle">% Serap e-RDKK</th>
                                        <th rowspan="2" class="align-middle">Status Kinerja</th>
                                    </tr>
                                    <tr>
                                        <th class="bg-primary text-white">Urea</th>
                                        <th class="bg-primary text-white">NPK</th>
                                        <th class="bg-primary text-white">Total</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-kiosk-comparison">
                                    <tr><td colspan="15" class="py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Klik tab ini untuk memuat data rekapitulasi kios...</td></tr>
                                </tbody>
                                <tfoot class="bg-light font-weight-bold text-dark" id="tfoot-kiosk-comparison">
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dua Kolom: Spasial Choropleth & Tren Penebusan -->
            <div class="row mb-4">
                <div class="col-lg-7 mb-4 mb-lg-0">
                    <div class="card-modern p-3 h-100" id="fertilizer-map-card">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                            <div class="mb-2 mb-md-0">
                                <h6 class="font-weight-bold text-dark m-0">
                                    <i class="fas fa-map-marked-alt text-success mr-1"></i> Peta Serapan Pupuk per Desa
                                </h6>
                                <small class="text-muted">Klik poligon desa untuk melihat detail serapan &amp; sebaran kios pengecer</small>
                            </div>
                            <div class="d-flex align-items-center flex-wrap">
                                <!-- Toggle Basis Perhitungan Serapan -->
                                <div class="btn-group btn-group-toggle mr-2" data-toggle="buttons" id="toggle-serapan-basis">
                                    <label class="btn btn-xs btn-outline-success active btn-toggle-basis" id="btn-basis-sk" title="Bandingkan serapan terhadap Alokasi Resmi SK Dinas (Prorata Desa)">
                                        <input type="radio" name="serapan_basis" value="sk" checked onchange="switchSerapanBasis('sk')">
                                        <i class="fas fa-certificate mr-1"></i> SK Dinas (Default)
                                    </label>
                                    <label class="btn btn-xs btn-outline-success btn-toggle-basis" id="btn-basis-erdkk" title="Bandingkan serapan terhadap Usulan e-RDKK Petani">
                                        <input type="radio" name="serapan_basis" value="erdkk" onchange="switchSerapanBasis('erdkk')">
                                        <i class="fas fa-file-alt mr-1"></i> Usulan e-RDKK
                                    </label>
                                </div>

                                <span class="badge badge-light border text-muted px-2 py-1 mr-2" id="kiosk-count-badge">
                                    <i class="fas fa-store text-primary mr-1"></i> 793 Kios PIHC
                                </span>

                                <!-- Maximize Button -->
                                <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold" id="btn-maximize-map" onclick="toggleFertilizerMapMaximize()" title="Layar Penuh / Maximize Peta">
                                    <i class="fas fa-expand mr-1" id="icon-map-maximize"></i> <span id="text-map-maximize">Maximize</span>
                                </button>
                            </div>
                        </div>
                        <div id="map-fertilizer"></div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card-modern p-3 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <h6 class="font-weight-bold text-dark m-0">
                                    <i class="fas fa-chart-line text-primary mr-1"></i> Tren Penebusan Bulanan (Ton)
                                </h6>
                                <small class="text-muted">Dinamika penyerapan pupuk Januari – Desember</small>
                            </div>
                        </div>
                        <div class="flex-grow-1" style="min-height: 480px; position: relative;">
                            <div id="chart-fertilizer-trend" style="height: 100%;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 2: VALIDASI SATELIT NDVI & AUDIT DOSIS SPASIAL             -->
        <!-- ============================================================== -->
        <div class="tab-pane fade" id="tab-fertilizer-ndvi" role="tabpanel">
            <!-- Banner NDVI -->
            <div class="p-3 mb-4 rounded-lg text-white" style="background: linear-gradient(135deg, #0284c7 0%, #0d9488 100%);">
                <div class="row align-items-center">
                    <div class="col-md-9">
                        <h5 class="font-weight-bold mb-1">
                            <i class="fas fa-satellite mr-2"></i> VALIDASI SPASIO-TEMPORAL CITRA SATELIT SENTINEL-2 (NDVI &amp; LSWI)
                        </h5>
                        <p class="small text-white-50 m-0">
                            Menguji keselarasan waktu penebusan fisik pupuk terhadap dinamika siklus vegetatif tanaman, serta audit intensitas dosis (Kg/Ha) berbasis luas lahan bertanaman riil hasil penginderaan jauh antariksa.
                        </p>
                    </div>
                    <div class="col-md-3 text-md-right mt-2 mt-md-0">
                        <span class="badge badge-light px-3 py-2 text-dark font-weight-bold">
                            <i class="fas fa-bullseye text-primary mr-1"></i> Multi-Spektral 10m
                        </span>
                    </div>
                </div>
            </div>

            <!-- 4 Hero Cards Spektral & Benchmark Anjuran -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="hero-stat-card border-primary">
                        <div class="hero-stat-label text-primary">Keselarasan Waktu (Fenologi)</div>
                        <div class="hero-stat-value text-primary mt-1" id="stat-ndvi-timing-score">... %</div>
                        <div class="small text-muted mt-2" id="stat-ndvi-timing-status">
                            Memuat korelasi waktu...
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="hero-stat-card border-success">
                        <div class="hero-stat-label text-success">Luas Tutupan Riil Satelit</div>
                        <div class="hero-stat-value text-success mt-1" id="stat-ndvi-total-crop-ha">... Ha</div>
                        <div class="small text-muted mt-2">
                            Padi Sawah, Hortikultura &amp; Palawija Aktif
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="hero-stat-card border-warning">
                        <div class="hero-stat-label text-warning">Dosis Riil Realisasi Lapang</div>
                        <div class="hero-stat-value text-warning mt-1" id="stat-ndvi-avg-dose">... Kg/Ha</div>
                        <div class="small text-muted mt-2">
                            Rasio Total Pupuk Tebus / Luas Riil Satelit
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="hero-stat-card border-info">
                        <div class="hero-stat-label text-info">Dosis Standar Anjuran BSIP</div>
                        <div class="hero-stat-value text-info mt-1" id="stat-ndvi-benchmark-dose">562,5 Kg/Ha</div>
                        <div class="small text-muted mt-2" id="stat-ndvi-benchmark-gap">
                            <span class="badge badge-warning text-dark"><i class="fas fa-arrow-up mr-1"></i> +31.0% Intensif Horti</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Standar Dosis Anjuran Resmi Kementan / BSIP -->
            <div class="card-modern p-4 mb-4 border-left-success" style="border-left: 5px solid #10b981 !important;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="font-weight-bold text-dark m-0">
                            <i class="fas fa-book-open text-success mr-2"></i> Standar Dosis Anjuran Pemupukan Berimbang (BSIP / Balitbangtan Kementan)
                        </h5>
                        <p class="text-muted small m-0 mt-1">
                            Pedoman takaran baku per Hektar (Kg/Ha) per Musim Tanam (MT) untuk mencegah pemborosan hara, efisiensi subsidi, dan optimalisasi produktivitas.
                        </p>
                    </div>
                    <div>
                        <span class="badge badge-success px-3 py-2" style="font-size: 12px;">
                            <i class="fas fa-certificate mr-1"></i> Kepmentan No. 739/2023
                        </span>
                    </div>
                </div>

                <!-- Matriks Tabel Standar Dosis Komoditas -->
                <div class="table-responsive mb-3">
                    <table class="table table-hover table-bordered table-sm text-center mb-0 bg-white" style="font-size: 12.5px;">
                        <thead class="bg-light font-weight-bold text-dark">
                            <tr>
                                <th>Komoditas</th>
                                <th>Kategori</th>
                                <th style="color: #2563eb;">Anjuran Urea</th>
                                <th style="color: #059669;">Anjuran NPK</th>
                                <th style="color: #d97706;">Organik / ZA</th>
                                <th style="color: #4338ca;">Total Anorganik</th>
                                <th class="text-left" style="width: 38%;">Pola Waktu Aplikasi Berbasis Fase Satelit (NDVI)</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-standard-dosages">
                            <!-- Dimuat dinamis via AJAX -->
                        </tbody>
                    </table>
                </div>

                <!-- 4 Prinsip Waktu Pemupukan Sinkron Satelit -->
                <div class="p-3 rounded" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                    <div class="row text-center text-md-left">
                        <div class="col-md-3 mb-2 mb-md-0 border-right">
                            <span class="badge badge-primary font-weight-bold mb-1">FASE 1 &bull; 0-7 HST</span>
                            <div class="font-weight-bold text-dark small">Tanam Awal (LSWI Tinggi)</div>
                            <div class="small text-muted">Aplikasi <b>100% NPK + 30% Urea</b> sebagai pupuk dasar pembentukan akar.</div>
                        </div>
                        <div class="col-md-3 mb-2 mb-md-0 border-right">
                            <span class="badge badge-info font-weight-bold mb-1">FASE 2 &bull; 21-25 HST</span>
                            <div class="font-weight-bold text-dark small">Vegetatif Aktif (NDVI 0.45-0.65)</div>
                            <div class="small text-muted">Aplikasi <b>50% Urea</b> (Susulan I) untuk memacu pertunasan anakan produktif.</div>
                        </div>
                        <div class="col-md-3 mb-2 mb-md-0 border-right">
                            <span class="badge badge-warning text-dark font-weight-bold mb-1">FASE 3 &bull; 40-45 HST</span>
                            <div class="font-weight-bold text-dark small">Primordia (NDVI Puncak > 0.75)</div>
                            <div class="small text-muted">Aplikasi <b>20% Urea</b> (Susulan II) persiapan bunting dan malai bulir.</div>
                        </div>
                        <div class="col-md-3">
                            <span class="badge badge-danger font-weight-bold mb-1">FASE 4 &bull; 65+ HST</span>
                            <div class="font-weight-bold text-dark small">Pematangan (NDVI Menurun)</div>
                            <div class="small text-danger font-weight-bold">STOP PEMUPUKAN (Dosis 0 Kg) agar tanaman tidak rebah &amp; terhindar jamur.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grafik Dual-Axis: Korelasi Tebus Pupuk vs Kebutuhan Seharusnya vs NDVI Satelit -->
            <div class="card-modern p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="font-weight-bold text-dark m-0">
                            <i class="fas fa-chart-line text-primary mr-2"></i> Grafik Korelasi Fenologi: Realisasi Penebusan vs Kebutuhan Seharusnya vs Kehijauan Tajuk (NDVI)
                        </h5>
                        <p class="text-muted small m-0 mt-1">
                            Membandingkan realisasi tebusan fisik bulanan (iPubers) terhadap <b>kebutuhan standar anjuran (seharusnya berapa)</b> dan dinamika kurva satelit Sentinel-2.
                        </p>
                    </div>
                    <div class="mt-2 mt-md-0">
                        <span class="badge badge-light border px-2 py-1 text-dark" id="label-active-district-chart">
                            <i class="fas fa-map-marker-alt text-danger mr-1"></i> Seluruh Kabupaten Banyuwangi
                        </span>
                    </div>
                </div>
                
                <div id="chart-ndvi-correlation" style="min-height: 420px;"></div>

                <!-- Tabel Rekapitulasi Evaluasi Bulanan (Realisasi vs Seharusnya) -->
                <div class="mt-4 pt-3 border-top">
                    <h6 class="font-weight-bold text-dark mb-2">
                        <i class="fas fa-table text-info mr-1"></i> Rincian Evaluasi Bulanan: Realisasi Penebusan vs Kebutuhan Seharusnya (12 Bulan)
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered table-sm text-center mb-0 bg-white" style="font-size: 12px;">
                            <thead class="bg-light font-weight-bold text-dark">
                                <tr>
                                    <th>Bulan</th>
                                    <th class="text-left" style="width: 25%;">Fase Fenologi Pertumbuhan (Satelit)</th>
                                    <th style="color: #2563eb;">Tebus Urea (Ton)</th>
                                    <th style="color: #059669;">Tebus NPK (Ton)</th>
                                    <th class="font-weight-bold text-dark">Total Tebus Riil (Ton)</th>
                                    <th style="color: #8b5cf6;" class="font-weight-bold">Seharusnya (Anjuran)</th>
                                    <th>Selisih (Gap)</th>
                                    <th>NDVI</th>
                                    <th>LSWI</th>
                                    <th>Status Diagnosa Waktu</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-monthly-eval">
                                <!-- Dimuat dinamis via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tabel Audit Dosis Spasial 25 Kecamatan -->
            <div class="card-modern p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="font-weight-bold text-dark m-0">
                            <i class="fas fa-shield-alt text-success mr-1"></i> Audit Dosis Spasial Pemupukan per 25 Kecamatan
                        </h5>
                        <p class="text-muted small m-0 mt-1">
                            Membandingkan dosis pupuk per Hektar lahan riil satelit terhadap dosis standar anjuran Balitbangtan / BSIP Kementan.
                        </p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered table-sm text-center mb-0 bg-white" style="font-size: 12.5px;">
                        <thead class="bg-light font-weight-bold text-dark">
                            <tr>
                                <th>No</th>
                                <th class="text-left">Kecamatan</th>
                                <th>Luas Satelit (Ha)</th>
                                <th>Klaim e-RDKK (Ha)</th>
                                <th>Mean NDVI</th>
                                <th>Tebus Urea (Ton)</th>
                                <th>Tebus NPK (Ton)</th>
                                <th>Dosis Urea (Kg/Ha)</th>
                                <th>Dosis NPK (Kg/Ha)</th>
                                <th>Total Dosis (Kg/Ha)</th>
                                <th>Status Audit Satelit</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-spatial-dose-audit">
                            <!-- Dimuat dinamis via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 3: BUKU KONTROL DIGITAL PETANI (CEK NIK)                   -->
        <!-- ============================================================== -->
        <div class="tab-pane fade" id="tab-fertilizer-ledger" role="tabpanel">
            <div class="card-modern p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="font-weight-bold text-dark m-0">
                            <i class="fas fa-book text-success mr-1"></i> Buku Kontrol Digital &amp; Cek Jatah Pupuk Petani
                        </h5>
                        <p class="text-muted small m-0 mt-1">
                            Cari berdasarkan NIK (16 Digit) atau Nama Petani. Petani tidak boleh menebus melebihi kuota e-RDKK yang diusulkan.
                        </p>
                    </div>
                </div>

                <!-- Search Input Form -->
                <div class="row mb-3">
                    <div class="col-md-8">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                            </div>
                            <input type="text" id="search-farmer-input" class="form-control" placeholder="Masukkan 16 Digit NIK Petani atau Nama Lengkap...">
                            <div class="input-group-append">
                                <button class="btn btn-primary font-weight-bold px-4" type="button" onclick="searchFarmerLedger()">
                                    <i class="fas fa-search mr-1"></i> Cari Petani
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-right mt-2 mt-md-0">
                        <span class="small text-muted">Contoh NIK: </span>
                        <button class="btn btn-sm btn-light border py-1 px-2 text-primary" onclick="quickFillNik('3510022202680002')">
                            3510022202680002
                        </button>
                    </div>
                </div>

                <!-- Container Hasil Pencarian Ledger Petani -->
                <div id="farmer-ledger-container" style="display: none;">
                    <!-- Profil Petani & Ringkasan Saldo Kuota -->
                    <div class="p-3 mb-3 bg-light rounded-lg border">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5 class="font-weight-bold text-dark mb-1" id="ledger-farmer-name">-</h5>
                                <div class="text-muted small">
                                    <span class="mr-3"><i class="fas fa-id-card mr-1"></i> NIK: <b id="ledger-farmer-nik">-</b></span>
                                    <span class="mr-3"><i class="fas fa-users mr-1"></i> Poktan: <b id="ledger-farmer-group">-</b></span>
                                </div>
                                <div class="text-muted small mt-1">
                                    <span class="mr-3"><i class="fas fa-map-marker-alt mr-1"></i> <span id="ledger-farmer-location">-</span></span>
                                    <span><i class="fas fa-ruler-combined mr-1"></i> Garapan: <b id="ledger-farmer-area">-</b> Ha</span>
                                </div>
                            </div>
                            <div class="col-md-6 text-md-right mt-3 mt-md-0">
                                <span class="badge badge-success px-3 py-2 font-weight-bold" id="ledger-subsidy-status" style="font-size: 13px;">
                                    <i class="fas fa-check-circle mr-1"></i> Terdaftar Kuota Bersubsidi
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Sisa Kuota Petani (Balance Ledger - Terkunci Plafon e-RDKK) -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-2">
                            <div class="p-3 bg-white border rounded shadow-sm">
                                <div class="text-uppercase small font-weight-bold text-primary mb-1">Sisa Jatah Urea Petani</div>
                                <div class="d-flex justify-content-between align-items-baseline">
                                    <span class="h4 font-weight-bold mb-0" id="balance-urea-remaining">0 kg</span>
                                    <small class="text-muted">Plafon: <span id="balance-urea-alloc">0</span> kg</small>
                                </div>
                                <div class="fertilizer-progress mt-2">
                                    <div class="progress-bar bg-primary" id="progress-balance-urea" style="width: 0%;"></div>
                                </div>
                                <div class="small text-muted mt-1">Sudah Ditebus: <b id="balance-urea-redeemed">0</b> kg</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="p-3 bg-white border rounded shadow-sm">
                                <div class="text-uppercase small font-weight-bold text-success mb-1">Sisa Jatah NPK Phonska</div>
                                <div class="d-flex justify-content-between align-items-baseline">
                                    <span class="h4 font-weight-bold mb-0" id="balance-npk-remaining">0 kg</span>
                                    <small class="text-muted">Plafon: <span id="balance-npk-alloc">0</span> kg</small>
                                </div>
                                <div class="fertilizer-progress mt-2">
                                    <div class="progress-bar bg-success" id="progress-balance-npk" style="width: 0%;"></div>
                                </div>
                                <div class="small text-muted mt-1">Sudah Ditebus: <b id="balance-npk-redeemed">0</b> kg</div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="p-3 bg-white border rounded shadow-sm">
                                <div class="text-uppercase small font-weight-bold text-warning mb-1">Sisa Jatah Pupuk Organik</div>
                                <div class="d-flex justify-content-between align-items-baseline">
                                    <span class="h4 font-weight-bold mb-0" id="balance-org-remaining">0 kg</span>
                                    <small class="text-muted">Plafon: <span id="balance-org-alloc">0</span> kg</small>
                                </div>
                                <div class="fertilizer-progress mt-2">
                                    <div class="progress-bar bg-warning" id="progress-balance-org" style="width: 0%;"></div>
                                </div>
                                <div class="small text-muted mt-1">Sudah Ditebus: <b id="balance-org-redeemed">0</b> kg</div>
                            </div>
                        </div>
                    </div>

                    <!-- Rincian Musim Tanam MT1, MT2, MT3 -->
                    <h6 class="font-weight-bold text-dark mb-2">
                        <i class="fas fa-calendar-alt text-primary mr-1"></i> Rincian Usulan e-RDKK per Musim Tanam (MT)
                    </h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm text-center mb-0 bg-white">
                            <thead class="bg-light font-weight-bold text-dark">
                                <tr>
                                    <th>Musim Tanam</th>
                                    <th>Komoditas</th>
                                    <th>Luas Garapan (Ha)</th>
                                    <th>Urea (Kg)</th>
                                    <th>NPK (Kg)</th>
                                    <th>Organik (Kg)</th>
                                    <th>ZA (Kg)</th>
                                </tr>
                            </thead>
                            <tbody id="table-mt-breakdown">
                                <!-- Dimuat secara dinamis -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Riwayat Transaksi Penebusan Riil iPubers -->
                    <h6 class="font-weight-bold text-dark mb-2">
                        <i class="fas fa-receipt text-success mr-1"></i> Riwayat Transaksi Penebusan Fisik (iPubers / e-VerVal F6)
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped table-bordered table-sm mb-0 bg-white" style="font-size: 12.5px;">
                            <thead class="bg-light text-dark font-weight-bold">
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal Tebus</th>
                                    <th>No Transaksi / Nota</th>
                                    <th>Kode Kios</th>
                                    <th>Urea (Kg)</th>
                                    <th>NPK (Kg)</th>
                                    <th>Organik (Kg)</th>
                                    <th>ZA (Kg)</th>
                                    <th>Bukti Struk</th>
                                </tr>
                            </thead>
                            <tbody id="table-redemptions-history">
                                <!-- Dimuat secara dinamis -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Placeholder Belum Cari -->
                <div id="farmer-ledger-placeholder" class="text-center py-5 text-muted">
                    <i class="fas fa-id-card-alt fa-3x mb-3 text-secondary opacity-50"></i>
                    <h6>Masukkan NIK atau Nama Petani di kolom pencarian di atas</h6>
                    <p class="small">Sistem akan menampilkan buku kontrol digital, batas plafon e-RDKK musim tanam MT1-MT3, dan bukti transaksi nota penebusan.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PREVIEW STRUK NOTA IPUBERS -->
<div class="modal fade" id="modalStrukPreview" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title font-weight-bold text-white">
                    <i class="fas fa-receipt text-warning mr-1"></i> Bukti Transaksi Penebusan Resmi (iPubers)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0 text-center bg-light" style="min-height: 400px;">
                <iframe id="iframeStruk" src="" style="width: 100%; height: 500px; border: none;"></iframe>
            </div>
            <div class="modal-footer justify-content-between">
                <a href="" id="btnDownloadStruk" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-external-link-alt mr-1"></i> Buka di Tab Baru
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- LEAFLET & APEXCHARTS SCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<script>
    let currentYear = {{ $selectedYear ?? 2026 }};
    let currentSerapanBasis = 'sk'; // 'sk' (Alokasi Resmi SK Dinas) atau 'erdkk' (Usulan e-RDKK)
    let currentVillageGeoData = null;
    let isFertilizerMapMaximized = false;
    let map = null;
    let osmLayer = null;
    let satelliteLayer = null;
    let layerControl = null;
    let geojsonLayer = null;
    let kioskCluster = null;
    let trendChart = null;
    let ndviCorrChart = null;
    let isNdviLoaded = false;
    let kioskComparisonData = [];
    let kioskSearchTimeout = null;

    document.addEventListener('DOMContentLoaded', function () {
        initFertilizerMap();
        initTrendChart();
        loadAllData();

        $('#filter-district').on('change', function () {
            loadAllData();
            if ($('#tab-fertilizer-ndvi').hasClass('active')) {
                loadNdviData();
            }
        });

        // Event listener tombol Escape untuk keluar dari maximize peta
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && isFertilizerMapMaximized) {
                toggleFertilizerMapMaximize();
            }
        });

        $('#search-farmer-input').on('keypress', function (e) {
            if (e.which === 13) {
                searchFarmerLedger();
            }
        });

        // Auto-search jika ada parameter ?nik=... di URL
        const urlParams = new URLSearchParams(window.location.search);
        const nikParam = urlParams.get('nik');
        if (nikParam) {
            $('#search-farmer-input').val(nikParam);
            // Switch to ledger tab
            $('a[href="#tab-fertilizer-ledger"]').tab('show');
            setTimeout(function () {
                searchFarmerLedger();
                $('html, body').animate({
                    scrollTop: $("#search-farmer-input").offset().top - 120
                }, 600);
            }, 600);
        }
    });

    function switchYear(year) {
        currentYear = year;
        $('.year-pill-btn').removeClass('active');
        $('#btn-year-' + year).addClass('active');
        loadAllData();
        loadNdviData();

        // Refresh ledger if opened
        if ($('#farmer-ledger-container').is(':visible')) {
            const currentNik = $('#ledger-farmer-nik').text();
            if (currentNik && currentNik !== '-') {
                fetchFarmerLedger(currentNik);
            }
        }
    }

    function resetFilters() {
        $('#filter-district').val('');
        $('#filter-kiosk-keyword').val('');
        loadAllData();
        if ($('#tab-fertilizer-ndvi').hasClass('active')) {
            loadNdviData();
        }
    }

    function refreshDashboardData() {
        loadAllData();
        if ($('#tab-fertilizer-ndvi').hasClass('active')) {
            loadNdviData();
        }
    }

    function loadAllData() {
        fetchStats();
        fetchDistrictComparison();
        fetchMonthlyTrend();
        fetchVillageGeojson();
        fetchKiosks();
        if ($('#subtab-rekap-kiosk').hasClass('active') || kioskComparisonData.length > 0) {
            fetchKioskComparison();
        }
    }

    function triggerNdviTab() {
        setTimeout(function () {
            loadNdviData();
        }, 150);
    }

    // 1. Fetch KPI Ringkasan Kuota SK vs Usulan e-RDKK vs Penebusan
    function fetchStats() {
        const districtId = $('#filter-district').val();
        const kioskCode = $('#filter-kiosk-keyword').val();

        $.ajax({
            url: "{{ route('dashboard.fertilizer.stats') }}",
            type: "GET",
            data: {
                year: currentYear,
                district_id: districtId,
                kiosk_code: kioskCode
            },
            success: function (res) {
                // Dasar SK
                const skName = res.sk_allocation.sk_number || (currentYear === 2026 ? 'Realokasi Keempat 2026' : 'SK Kadis 2025');
                $('#stat-sk-name').text(skName);
                $('#hero-sk-caption').html(`Dasar Alokasi Resmi: <b>${skName}</b> &bull; Kabupaten Banyuwangi Tahun Anggaran ${currentYear}`);

                // Card 1: Kuota SK Resmi
                $('#stat-sk-ton').text(res.sk_allocation.total_ton.toLocaleString('id-ID') + ' Ton');

                // Card 2: Realisasi Tebus
                $('#stat-redempt-ton').text(res.redemption.total_ton.toLocaleString('id-ID') + ' Ton');
                $('#stat-redempt-farmers').text(res.redemption.farmers.toLocaleString('id-ID'));
                $('#stat-redempt-trx').text(res.redemption.transactions.toLocaleString('id-ID'));
                $('#stat-sisa-sk-ton').text(res.remaining.sk_total_ton.toLocaleString('id-ID') + ' Ton');

                // Card 3: Serapan SK
                const pctSk = res.percentage.sk_total;
                $('#stat-pct-sk').text(pctSk + ' %');
                $('#progress-fert-sk').css('width', Math.min(100, pctSk) + '%');

                let statusBadge = '<span class="text-success"><i class="fas fa-check-circle"></i> Serapan Kuota Sangat Baik</span>';
                if (pctSk < 60) {
                    statusBadge = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Serapan Masih Rendah</span>';
                } else if (pctSk < 80) {
                    statusBadge = '<span class="text-warning"><i class="fas fa-info-circle"></i> Serapan Sedang</span>';
                }
                $('#stat-absorption-badge').html(statusBadge);

                // Card 4: Usulan e-RDKK & Gap Defisit
                $('#stat-erdkk-ton').text(res.erdkk_demand.total_ton.toLocaleString('id-ID') + ' Ton');
                const defisit = res.erdkk_demand.gap_defisit_ton;
                if (defisit > 0) {
                    $('#stat-erdkk-gap').html(`<i class="fas fa-arrow-down mr-1"></i> Defisit Kuota Pusat: <b>-${defisit.toLocaleString('id-ID')} Ton</b>`).removeClass('text-success').addClass('text-danger');
                } else {
                    $('#stat-erdkk-gap').html(`<i class="fas fa-check mr-1"></i> Alokasi Memenuhi Usulan`).removeClass('text-danger').addClass('text-success');
                }

                // Breakdown Pupuk
                $('#badge-urea-pct').text(res.percentage.urea + '%');
                $('#val-alloc-urea').text(res.sk_allocation.urea_ton.toLocaleString('id-ID'));
                $('#val-tebus-urea').text(res.redemption.urea_ton.toLocaleString('id-ID'));
                $('#val-sisa-urea').text(res.remaining.urea_ton.toLocaleString('id-ID'));
                $('#val-erdkk-urea').text(res.erdkk_demand.urea_ton.toLocaleString('id-ID'));
                $('#progress-urea').css('width', Math.min(100, res.percentage.urea) + '%');

                $('#badge-npk-pct').text(res.percentage.npk + '%');
                $('#val-alloc-npk').text(res.sk_allocation.npk_ton.toLocaleString('id-ID'));
                $('#val-tebus-npk').text(res.redemption.npk_ton.toLocaleString('id-ID'));
                $('#val-sisa-npk').text(res.remaining.npk_ton.toLocaleString('id-ID'));
                $('#val-erdkk-npk').text(res.erdkk_demand.npk_ton.toLocaleString('id-ID'));
                $('#progress-npk').css('width', Math.min(100, res.percentage.npk) + '%');

                $('#badge-org-pct').text(res.percentage.organik + '%');
                $('#val-alloc-org').text(res.sk_allocation.organik_ton.toLocaleString('id-ID'));
                $('#val-tebus-org').text(res.redemption.organik_ton.toLocaleString('id-ID'));
                $('#val-sisa-org').text(res.remaining.organik_ton.toLocaleString('id-ID'));
                $('#val-erdkk-org').text(res.erdkk_demand.organik_ton.toLocaleString('id-ID'));
                $('#progress-org').css('width', Math.min(100, res.percentage.organik) + '%');

                $('#badge-za-pct').text(res.percentage.za + '%');
                $('#val-alloc-za').text(res.sk_allocation.za_ton.toLocaleString('id-ID'));
                $('#val-tebus-za').text(res.redemption.za_ton.toLocaleString('id-ID'));
                $('#val-sisa-za').text(res.remaining.za_ton.toLocaleString('id-ID'));
                $('#val-erdkk-za').text(res.erdkk_demand.za_ton.toLocaleString('id-ID'));
                $('#progress-za').css('width', Math.min(100, res.percentage.za) + '%');
            }
        });
    }

    // 2. Fetch Rekapitulasi 25 Kecamatan
    function fetchDistrictComparison() {
        $.ajax({
            url: "{{ route('dashboard.fertilizer.district-comparison') }}",
            type: "GET",
            data: { year: currentYear },
            success: function (list) {
                let rows = '';
                let totErdkk = 0, totSemula = 0, totMenjadi = 0, totTebusUrea = 0, totTebusNpk = 0, totTebusTotal = 0, totSisa = 0;

                list.forEach((item, idx) => {
                    totErdkk += item.erdkk_total;
                    totSemula += item.sk_semula_total;
                    totMenjadi += item.sk_total;
                    totTebusUrea += item.tebus_urea;
                    totTebusNpk += item.tebus_npk;
                    totTebusTotal += item.tebus_total;
                    totSisa += item.sisa_sk_ton;

                    let badgeStatus = '<span class="badge badge-success px-2 py-1">Sangat Baik</span>';
                    if (item.serapan_sk_pct < 70) {
                        badgeStatus = '<span class="badge badge-danger px-2 py-1">Rendah</span>';
                    } else if (item.serapan_sk_pct < 85) {
                        badgeStatus = '<span class="badge badge-warning px-2 py-1">Sedang</span>';
                    }

                    rows += `
                        <tr>
                            <td>${idx + 1}</td>
                            <td class="text-left font-weight-bold text-dark">${item.district_name}</td>
                            <td class="text-muted">${item.erdkk_total.toLocaleString('id-ID')}</td>
                            <td>${item.sk_semula_total.toLocaleString('id-ID')}</td>
                            <td class="font-weight-bold text-success">${item.sk_total.toLocaleString('id-ID')}</td>
                            <td class="text-primary">${item.tebus_urea.toLocaleString('id-ID')}</td>
                            <td class="text-success">${item.tebus_npk.toLocaleString('id-ID')}</td>
                            <td class="font-weight-bold text-dark">${item.tebus_total.toLocaleString('id-ID')}</td>
                            <td class="text-danger">${item.sisa_sk_ton.toLocaleString('id-ID')}</td>
                            <td class="font-weight-bold">${item.serapan_sk_pct}%</td>
                            <td>${badgeStatus}</td>
                        </tr>
                    `;
                });

                $('#tbody-district-comparison').html(rows);

                const avgPct = totMenjadi > 0 ? ((totTebusTotal / totMenjadi) * 100).toFixed(2) : 0;
                const foot = `
                    <tr>
                        <td colspan="2" class="text-right">TOTAL KABUPATEN BANYUWANGI:</td>
                        <td>${totErdkk.toLocaleString('id-ID')}</td>
                        <td>${totSemula.toLocaleString('id-ID')}</td>
                        <td class="text-success">${totMenjadi.toLocaleString('id-ID')}</td>
                        <td class="text-primary">${totTebusUrea.toLocaleString('id-ID')}</td>
                        <td class="text-success">${totTebusNpk.toLocaleString('id-ID')}</td>
                        <td class="text-dark">${totTebusTotal.toLocaleString('id-ID')}</td>
                        <td class="text-danger">${totSisa.toLocaleString('id-ID')}</td>
                        <td class="text-warning">${avgPct}%</td>
                        <td><span class="badge badge-success px-2 py-1">Terserap Baik</span></td>
                    </tr>
                `;
                $('#tfoot-district-comparison').html(foot);
            }
        });
    }

    // 3. Fetch Tren Bulanan ApexCharts (Tab 1)
    function initTrendChart() {
        const options = {
            chart: {
                type: 'bar',
                height: 480,
                toolbar: { show: true },
                animations: { enabled: true }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    borderRadius: 4
                }
            },
            dataLabels: { enabled: false },
            stroke: { show: true, width: 2, colors: ['transparent'] },
            colors: ['#2563eb', '#10b981', '#f59e0b', '#6366f1'],
            series: [
                { name: 'Urea (Ton)', data: [] },
                { name: 'NPK (Ton)', data: [] },
                { name: 'Organik (Ton)', data: [] },
                { name: 'ZA (Ton)', data: [] }
            ],
            xaxis: {
                categories: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
            },
            yaxis: {
                title: { text: 'Volume Penebusan (Ton)' }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return val.toLocaleString('id-ID') + ' Ton';
                    }
                }
            },
            legend: { position: 'top', horizontalAlign: 'right' }
        };

        trendChart = new ApexCharts(document.querySelector("#chart-fertilizer-trend"), options);
        trendChart.render();
    }

    function fetchMonthlyTrend() {
        const districtId = $('#filter-district').val();

        $.ajax({
            url: "{{ route('dashboard.fertilizer.monthly-trend') }}",
            type: "GET",
            data: {
                year: currentYear,
                district_id: districtId
            },
            success: function (data) {
                const urea = [];
                const npk = [];
                const org = [];
                const za = [];

                data.forEach(item => {
                    urea.push(item.urea_ton);
                    npk.push(item.npk_ton);
                    org.push(item.organik_ton);
                    za.push(item.za_ton);
                });

                if (trendChart) {
                    trendChart.updateSeries([
                        { name: 'Urea (Ton)', data: urea },
                        { name: 'NPK (Ton)', data: npk },
                        { name: 'Organik (Ton)', data: org },
                        { name: 'ZA (Ton)', data: za }
                    ]);
                }
            }
        });
    }

    // 4. Inisialisasi Peta Spasial GIS Leaflet
    function initFertilizerMap() {
        map = L.map('map-fertilizer', {
            center: [-8.35, 114.25],
            zoom: 10,
            zoomControl: true
        });

        // 1. Base Layer OpenStreetMap (Standar)
        osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors | SINORMATANI'
        }).addTo(map);

        // 2. Base Layer Citra Satelit Esri (High-Resolution World Imagery)
        satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery | SINORMATANI'
        });

        // Cluster Marker Kios Resmi PIHC
        kioskCluster = L.markerClusterGroup({
            maxClusterRadius: 40,
            showCoverageOnHover: false
        });
        map.addLayer(kioskCluster);

        // Layer Switcher Control (Basemap & Overlays)
        const baseMaps = {
            "🗺️ Peta Standar (OSM)": osmLayer,
            "🛰️ Citra Satelit (Esri)": satelliteLayer
        };
        const overlayMaps = {
            "🏪 Kios Pengecer Resmi PIHC": kioskCluster
        };
        layerControl = L.control.layers(baseMaps, overlayMaps, { position: 'topright' }).addTo(map);

        // Legend Kontrol
        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = function () {
            const div = L.DomUtil.create('div', 'fert-legend-box');
            div.innerHTML = `
                <div class="font-weight-bold mb-1" id="legend-title-text" style="font-size: 11px;">Rasio Serapan vs SK Dinas</div>
                <div><span class="legend-color-dot" style="background: #059669;"></span> &ge; 80% (Sangat Tinggi)</div>
                <div><span class="legend-color-dot" style="background: #10b981;"></span> 60 - 79% (Baik)</div>
                <div><span class="legend-color-dot" style="background: #f59e0b;"></span> 40 - 59% (Sedang)</div>
                <div><span class="legend-color-dot" style="background: #ef4444;"></span> &lt; 40% (Rendah)</div>
                <div><span class="legend-color-dot" style="background: #94a3b8;"></span> Tanpa Alokasi</div>
            `;
            return div;
        };
        legend.addTo(map);
    }

    // Toggle Basis Perhitungan Serapan (Alokasi SK Dinas vs Usulan e-RDKK)
    function switchSerapanBasis(basis) {
        currentSerapanBasis = basis;
        if (basis === 'sk') {
            $('#btn-basis-sk').addClass('active');
            $('#btn-basis-erdkk').removeClass('active');
            $('#legend-title-text').text('Rasio Serapan vs SK Dinas');
        } else {
            $('#btn-basis-erdkk').addClass('active');
            $('#btn-basis-sk').removeClass('active');
            $('#legend-title-text').text('Rasio Serapan vs Usulan e-RDKK');
        }

        // Update styling layer & popup secara instan tanpa reload AJAX jika data sudah ada
        if (geojsonLayer) {
            geojsonLayer.eachLayer(function (layer) {
                const p = layer.feature.properties;
                const color = (currentSerapanBasis === 'sk') ? (p.color_sk || p.color) : (p.color_erdkk || p.color);
                layer.setStyle({
                    fillColor: color,
                    weight: 1.5,
                    opacity: 1,
                    color: '#ffffff',
                    fillOpacity: 0.65
                });
                updateVillagePopup(layer, p);
            });
        }
    }

    // Helper Pembaruan Popup Desa dengan Tampilan Dual Metrik (SK vs e-RDKK)
    function updateVillagePopup(layer, p) {
        const isSk = currentSerapanBasis === 'sk';
        const pctActive = isSk ? (p.absorption_sk_pct ?? p.absorption_pct) : (p.absorption_erdkk_pct ?? p.absorption_pct);
        const sisaActive = isSk ? (p.sisa_sk_ton ?? p.sisa_ton) : (p.sisa_erdkk_ton ?? p.sisa_ton);

        let badgeClass = 'badge-success';
        if (pctActive < 40) badgeClass = 'badge-danger';
        else if (pctActive < 60) badgeClass = 'badge-warning';
        else if (pctActive < 80) badgeClass = 'badge-info';

        const popupContent = `
            <div style="min-width: 250px; font-size: 12px;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h6 class="font-weight-bold text-dark m-0">${p.village_name}</h6>
                    <span class="badge ${isSk ? 'badge-success' : 'badge-primary'} px-2 py-1" style="font-size: 10px;">
                        ${isSk ? 'Basis SK Dinas' : 'Basis e-RDKK'}
                    </span>
                </div>
                <div class="text-muted small mb-2"><i class="fas fa-map-marker-alt mr-1"></i> Kec. ${p.district_name}</div>
                <hr class="my-1">
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>Alokasi SK Prorata:</span>
                    <b class="text-success">${(p.sk_ton || p.alloc_ton).toLocaleString('id-ID')} Ton</b>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>Usulan e-RDKK:</span>
                    <b class="text-secondary">${p.alloc_ton.toLocaleString('id-ID')} Ton</b>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>Rasio Persetujuan SK:</span>
                    <b>${p.sk_ratio_pct || 100}%</b>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>Realisasi Tebus iPubers:</span>
                    <b class="text-primary">${p.tebus_ton.toLocaleString('id-ID')} Ton</b>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                    <span>Sisa Belum Tebus:</span>
                    <b class="text-danger">${sisaActive.toLocaleString('id-ID')} Ton</b>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 p-2 rounded" style="background: #f8fafc;">
                    <span class="font-weight-bold">Tingkat Serapan (${isSk ? 'SK' : 'e-RDKK'}):</span>
                    <span class="badge ${badgeClass} px-2 py-1 font-weight-bold" style="font-size: 12px;">${pctActive}%</span>
                </div>
                <div class="text-muted small mt-2">
                    <i class="fas fa-users mr-1"></i> ${p.redeemed_farmers} dari ${p.farmers_count} Petani Menebus
                </div>
            </div>
        `;
        layer.bindPopup(popupContent);
    }

    // Fitur Maximize / Fullscreen Peta Leaflet
    function toggleFertilizerMapMaximize() {
        isFertilizerMapMaximized = !isFertilizerMapMaximized;
        const card = document.getElementById('fertilizer-map-card');
        const icon = document.getElementById('icon-map-maximize');
        const text = document.getElementById('text-map-maximize');

        if (isFertilizerMapMaximized) {
            card.classList.add('is-map-fullscreen');
            icon.className = 'fas fa-compress mr-1';
            text.innerText = 'Tutup Layar Penuh (Esc)';
        } else {
            card.classList.remove('is-map-fullscreen');
            icon.className = 'fas fa-expand mr-1';
            text.innerText = 'Maximize';
        }

        setTimeout(() => {
            if (map) {
                map.invalidateSize();
            }
        }, 250);
    }

    function fetchVillageGeojson() {
        const districtId = $('#filter-district').val();

        $.ajax({
            url: "{{ route('dashboard.fertilizer.village-geojson') }}",
            type: "GET",
            data: {
                year: currentYear,
                district_id: districtId
            },
            success: function (geoData) {
                currentVillageGeoData = geoData;

                if (geojsonLayer) {
                    map.removeLayer(geojsonLayer);
                }

                geojsonLayer = L.geoJSON(geoData, {
                    style: function (feature) {
                        const p = feature.properties;
                        const color = (currentSerapanBasis === 'sk') ? (p.color_sk || p.color) : (p.color_erdkk || p.color);
                        return {
                            fillColor: color,
                            weight: 1.5,
                            opacity: 1,
                            color: '#ffffff',
                            fillOpacity: 0.65
                        };
                    },
                    onEachFeature: function (feature, layer) {
                        const p = feature.properties;
                        updateVillagePopup(layer, p);

                        layer.on('mouseover', function () {
                            layer.setStyle({ fillOpacity: 0.85, weight: 2.5 });
                        });
                        layer.on('mouseout', function () {
                            layer.setStyle({ fillOpacity: 0.65, weight: 1.5 });
                        });
                    }
                }).addTo(map);

                if (geoData.features && geoData.features.length > 0) {
                    map.fitBounds(geojsonLayer.getBounds(), { padding: [20, 20] });
                }
            }
        });
    }

    function fetchKiosks() {
        const districtId = $('#filter-district').val();

        $.ajax({
            url: "{{ route('dashboard.fertilizer.kiosks') }}",
            type: "GET",
            data: {
                district_id: districtId,
                year: currentYear
            },
            success: function (kiosks) {
                if (kioskCluster) {
                    kioskCluster.clearLayers();
                }

                $('#kiosk-count-badge').html(`<i class="fas fa-store text-primary mr-1"></i> ${kiosks.length} Kios PIHC`);

                const kioskIcon = L.divIcon({
                    html: '<div style="background: #1e3a8a; color: white; width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 6px rgba(0,0,0,0.3);"><i class="fas fa-store" style="font-size: 11px;"></i></div>',
                    className: 'custom-kiosk-icon',
                    iconSize: [26, 26],
                    iconAnchor: [13, 13]
                });

                kiosks.forEach(k => {
                    if (k.lat && k.lng) {
                        const marker = L.marker([k.lat, k.lng], { icon: kioskIcon });

                        // Status Badge
                        let badgeStatusClass = 'badge-success';
                        let statusText = 'Sangat Baik';
                        if (k.serapan_sk_pct < 40) {
                            badgeStatusClass = 'badge-danger';
                            statusText = 'Rendah (<40%)';
                        } else if (k.serapan_sk_pct < 60) {
                            badgeStatusClass = 'badge-warning';
                            statusText = 'Sedang (40-59%)';
                        } else if (k.serapan_sk_pct < 80) {
                            badgeStatusClass = 'badge-info';
                            statusText = 'Baik (60-79%)';
                        } else {
                            statusText = 'Sangat Baik (≥80%)';
                        }

                        const farmerCovPct = (k.farmers_count > 0) ? Math.round((k.redeemed_farmers / k.farmers_count) * 100) : 0;
                        const grpCount = k.groups_count || 0;

                        let poktanSection = '';
                        if (grpCount > 0 && k.groups && k.groups.length > 0) {
                            const badges = k.groups.map(g => `<span class="badge badge-light border text-dark mr-1 mb-1 font-weight-normal py-1 px-1.5" style="font-size: 10px;"><i class="fas fa-users text-success mr-1"></i>${g.name} <b class="text-primary">(${g.farmers} Petani)</b></span>`).join('');
                            poktanSection = `
                                <div class="mb-2 p-2 rounded" style="background: #fffbeb; border: 1px dashed #fde68a;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="font-weight-bold text-dark" style="font-size: 11px;"><i class="fas fa-layer-group text-warning mr-1"></i> ${grpCount} Kelompok Tani (Poktan) Mitra:</span>
                                    </div>
                                    <div class="d-flex flex-wrap" style="max-height: 75px; overflow-y: auto;">
                                        ${badges}
                                    </div>
                                </div>
                            `;
                        } else {
                            poktanSection = `
                                <div class="mb-2 p-1.5 rounded text-muted small" style="background: #f8fafc; border: 1px dashed #cbd5e1; font-size: 11px;">
                                    <i class="fas fa-info-circle mr-1"></i> Belum ada pemetaan kelompok tani mitra pada kios ini.
                                </div>
                            `;
                        }

                        const popup = `
                            <div class="kiosk-popup-card" style="min-width: 300px; font-size: 12px; font-family: inherit;">
                                <!-- Top Badges -->
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge badge-primary px-2 py-0.5" style="font-size: 10px;">
                                        <i class="fas fa-store mr-1"></i> Kios Resmi PIHC
                                    </span>
                                    <span class="badge ${badgeStatusClass} px-2 py-0.5 font-weight-bold" style="font-size: 10px;">
                                        ${statusText}
                                    </span>
                                </div>

                                <!-- Nama Kios & Identitas -->
                                <h6 class="font-weight-bold text-dark mb-0" style="font-size: 13.5px; line-height: 1.3;">${k.name}</h6>
                                <div class="text-muted small mb-1">
                                    Kode: <code class="text-primary font-weight-bold" style="font-size: 11px;">${k.code}</code>
                                    ${k.distributor && k.distributor !== '-' ? `&bull; Dist: <span class="text-dark font-weight-bold">${k.distributor}</span>` : ''}
                                </div>
                                <div class="text-muted small mb-2">
                                    <i class="fas fa-map-marker-alt text-danger mr-1"></i> ${k.village}, Kec. ${k.district}
                                    ${k.address ? `<div class="text-muted small mt-0.5 text-truncate" style="max-width: 280px;" title="${k.address}"><i class="fas fa-home text-muted mr-1"></i>${k.address}</div>` : ''}
                                </div>

                                <!-- Ringkasan Angka Alokasi SK & Realisasi Tebus -->
                                <div class="p-2 rounded mb-2" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <div class="d-flex justify-content-between py-0.5">
                                        <span class="text-muted">Alokasi Resmi SK Prorata:</span>
                                        <b class="text-success">${(k.sk_total || 0).toLocaleString('id-ID')} Ton</b>
                                    </div>
                                    <div class="d-flex justify-content-between py-0.5">
                                        <span class="text-muted">Usulan e-RDKK Petani:</span>
                                        <b class="text-secondary">${(k.erdkk_total || 0).toLocaleString('id-ID')} Ton</b>
                                    </div>
                                    <div class="d-flex justify-content-between py-0.5">
                                        <span class="text-muted">Realisasi Tebus iPubers:</span>
                                        <b class="text-primary">${(k.tebus_total || 0).toLocaleString('id-ID')} Ton</b>
                                    </div>
                                    <div class="d-flex justify-content-between py-0.5 text-muted small" style="padding-left: 8px; font-size: 11px;">
                                        <span>&bull; Urea: <b>${(k.tebus_urea || 0).toLocaleString('id-ID')} Ton</b></span>
                                        <span>&bull; NPK: <b>${(k.tebus_npk || 0).toLocaleString('id-ID')} Ton</b></span>
                                    </div>
                                    <div class="d-flex justify-content-between py-0.5 border-top mt-1 pt-1">
                                        <span class="text-muted">Sisa Kuota SK Belum Tebus:</span>
                                        <b class="text-danger">${(k.sisa_sk || 0).toLocaleString('id-ID')} Ton</b>
                                    </div>
                                </div>

                                <!-- Indikator 3 Kolom (Serapan, Poktan Mitra, Petani Tebus) -->
                                <div class="row no-gutters text-center mb-2 p-1.5 rounded" style="background: #f1f5f9; font-size: 11px;">
                                    <div class="col-4 border-right pr-1 py-1">
                                        <div class="text-muted small">Serapan / SK</div>
                                        <div class="font-weight-bold text-success" style="font-size: 12.5px;">${k.serapan_sk_pct || 0}%</div>
                                        <div class="small text-muted" style="font-size: 9.5px;">(${k.serapan_erdkk_pct || 0}% e-RDKK)</div>
                                    </div>
                                    <div class="col-4 border-right px-1 py-1">
                                        <div class="text-muted small">Poktan Mitra</div>
                                        <div class="font-weight-bold text-warning" style="font-size: 12.5px;"><i class="fas fa-layer-group mr-1"></i>${grpCount}</div>
                                        <div class="small text-muted" style="font-size: 9.5px;">Kelompok</div>
                                    </div>
                                    <div class="col-4 pl-1 py-1">
                                        <div class="text-muted small">Petani Tebus</div>
                                        <div class="font-weight-bold text-dark" style="font-size: 12.5px;">${(k.redeemed_farmers || 0).toLocaleString('id-ID')}</div>
                                        <div class="small text-muted" style="font-size: 9.5px;">${farmerCovPct}% &bull; ${k.trx_count || 0} Trx</div>
                                    </div>
                                </div>

                                <!-- Kelompok Tani Mitra Section -->
                                ${poktanSection}

                                <!-- Tombol Aksi Cepat -->
                                <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top">
                                    <button type="button" class="btn btn-xs btn-outline-success font-weight-bold" onclick="focusKioskInTable('${k.code}')" title="Lihat dan filter kios ini di Tabel Rekapitulasi">
                                        <i class="fas fa-table mr-1"></i> Rincian di Tabel
                                    </button>
                                    ${k.lat && k.lng ? `
                                    <a href="https://www.google.com/maps/dir/?api=1&destination=${k.lat},${k.lng}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary font-weight-bold" title="Buka Navigasi Rute Google Maps ke Lokasi Kios">
                                        <i class="fas fa-directions mr-1"></i> Rute Maps
                                    </a>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                        marker.bindPopup(popup);
                        kioskCluster.addLayer(marker);
                    }
                });
            }
        });
    }

    // Helper navigasi cepat dari Popup Kios ke Tabel Rekapitulasi
    function focusKioskInTable(kioskCode) {
        $('a[href="#subtab-rekap-kiosk"]').tab('show');
        $('#search-kiosk-input').val(kioskCode);
        if (!kioskComparisonData || kioskComparisonData.length === 0) {
            fetchKioskComparison();
        } else {
            onKioskSearch();
        }
        $('html, body').animate({
            scrollTop: $('#table-kiosk-comparison').offset().top - 140
        }, 500);
    }

    // =========================================================================
    // REKAPITULASI TABEL KIOS PENGE CER RESMI (SUB-TAB MINI)
    // =========================================================================
    function fetchKioskComparison(force = false) {
        const districtId = $('#filter-district').val();
        const search = $('#search-kiosk-input').val() || '';

        $('#tbody-kiosk-comparison').html(`
            <tr><td colspan="15" class="py-4 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat rekapitulasi data kios tahun ${currentYear}...</td></tr>
        `);

        $.ajax({
            url: "{{ route('dashboard.fertilizer.kiosk-comparison') }}",
            type: "GET",
            data: {
                year: currentYear,
                district_id: districtId,
                search: search
            },
            success: function (list) {
                kioskComparisonData = list;
                renderKioskTable(list);
            },
            error: function () {
                $('#tbody-kiosk-comparison').html(`
                    <tr><td colspan="15" class="py-4 text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Gagal memuat data kios. Silakan refresh kembali.</td></tr>
                `);
            }
        });
    }

    function onKioskSearch() {
        clearTimeout(kioskSearchTimeout);
        kioskSearchTimeout = setTimeout(() => {
            const query = ($('#search-kiosk-input').val() || '').toLowerCase();
            if (!kioskComparisonData) return;
            const filtered = kioskComparisonData.filter(item => {
                return item.name.toLowerCase().includes(query)
                    || item.code.toLowerCase().includes(query)
                    || item.village_name.toLowerCase().includes(query)
                    || item.district_name.toLowerCase().includes(query);
            });
            renderKioskTable(filtered);
        }, 250);
    }

    function renderKioskTable(list) {
        $('#badge-kiosk-tab-count').text(list.length + ' Kios');
        $('#kiosk-table-info').text('Menampilkan ' + list.length + ' Kios Pengecer Resmi');

        if (list.length === 0) {
            $('#tbody-kiosk-comparison').html(`
                <tr><td colspan="15" class="py-4 text-muted"><i class="fas fa-info-circle mr-1"></i> Tidak ada kios yang cocok dengan filter atau pencarian saat ini.</td></tr>
            `);
            $('#tfoot-kiosk-comparison').html('');
            return;
        }

        let rows = '';
        let totErdkk = 0, totSk = 0, totUrea = 0, totNpk = 0, totTebus = 0, totSisa = 0, totPetani = 0;

        list.forEach((item, idx) => {
            totErdkk += item.erdkk_total;
            totSk += item.sk_total;
            totUrea += item.tebus_urea;
            totNpk += item.tebus_npk;
            totTebus += item.tebus_total;
            totSisa += item.sisa_sk;
            totPetani += item.farmers_count;

            let badgeStatus = '<span class="badge badge-success px-2 py-1">Sangat Baik</span>';
            if (item.serapan_sk_pct < 40) {
                badgeStatus = '<span class="badge badge-danger px-2 py-1">Rendah</span>';
            } else if (item.serapan_sk_pct < 60) {
                badgeStatus = '<span class="badge badge-warning px-2 py-1">Sedang</span>';
            } else if (item.serapan_sk_pct < 80) {
                badgeStatus = '<span class="badge badge-info px-2 py-1">Baik</span>';
            }

            const grpCount = item.groups_count || 0;
            const grpNamesTitle = (item.group_names_str || 'Tidak ada data poktan mitra').replace(/"/g, '&quot;');
            const poktanBadge = grpCount > 0
                ? `<span class="badge badge-warning text-dark px-2 py-1 font-weight-bold" style="cursor: pointer; font-size: 11px;" data-toggle="tooltip" data-placement="top" title="${grpNamesTitle}"><i class="fas fa-layer-group mr-1"></i> ${grpCount} Poktan</span>`
                : `<span class="text-muted small">-</span>`;

            rows += `
                <tr>
                    <td>${idx + 1}</td>
                    <td class="text-left font-weight-bold text-dark">
                        <div>${item.name}</div>
                        <small class="text-muted"><i class="fas fa-barcode mr-1"></i>${item.code}</small>
                    </td>
                    <td class="text-left">${item.district_name}</td>
                    <td class="text-left">${item.village_name}</td>
                    <td>${poktanBadge}</td>
                    <td><span class="badge badge-light border font-weight-bold">${item.farmers_count.toLocaleString('id-ID')}</span></td>
                    <td class="text-muted font-weight-bold">${item.erdkk_total.toLocaleString('id-ID')}</td>
                    <td class="font-weight-bold text-success">${item.sk_total.toLocaleString('id-ID')}</td>
                    <td class="text-primary">${item.tebus_urea.toLocaleString('id-ID')}</td>
                    <td class="text-success">${item.tebus_npk.toLocaleString('id-ID')}</td>
                    <td class="font-weight-bold text-dark">${item.tebus_total.toLocaleString('id-ID')}</td>
                    <td class="text-danger font-weight-bold">${item.sisa_sk.toLocaleString('id-ID')}</td>
                    <td class="font-weight-bold text-success">${item.serapan_sk_pct}%</td>
                    <td class="font-weight-bold text-secondary">${item.serapan_erdkk_pct}%</td>
                    <td>${badgeStatus}</td>
                </tr>
            `;
        });

        $('#tbody-kiosk-comparison').html(rows);
        $('[data-toggle="tooltip"]').tooltip();

        const avgSkPct = totSk > 0 ? ((totTebus / totSk) * 100).toFixed(2) : 0;
        const avgErPct = totErdkk > 0 ? ((totTebus / totErdkk) * 100).toFixed(2) : 0;

        const foot = `
            <tr>
                <td colspan="5" class="text-right">TOTAL (${list.length} KIOS):</td>
                <td>${totPetani.toLocaleString('id-ID')}</td>
                <td>${totErdkk.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-success">${totSk.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-primary">${totUrea.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-success">${totNpk.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-dark">${totTebus.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-danger">${totSisa.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
                <td class="text-success font-weight-bold">${avgSkPct}%</td>
                <td class="text-secondary font-weight-bold">${avgErPct}%</td>
                <td><span class="badge badge-success px-2 py-1">Terserap Baik</span></td>
            </tr>
        `;
        $('#tfoot-kiosk-comparison').html(foot);
    }

    // =========================================================================
    // 5. TAB 2: VALIDASI CITRA SATELIT NDVI & AUDIT DOSIS SPASIAL
    // =========================================================================
    function loadNdviData() {
        const districtId = $('#filter-district').val();

        // 1. Fetch Korelasi Spektral Bulanan, Kebutuhan Seharusnya, dan Standar Dosis
        $.ajax({
            url: "{{ route('dashboard.fertilizer.ndvi-correlation') }}",
            type: "GET",
            data: {
                year: currentYear,
                district_id: districtId
            },
            success: function (res) {
                // Header & Hero Cards
                $('#stat-ndvi-timing-score').text(res.timing_correlation_score + ' %');
                $('#stat-ndvi-timing-status').html(`<i class="fas fa-check-circle text-success mr-1"></i> ${res.status_keselarasan}`);
                $('#label-active-district-chart').html(`<i class="fas fa-map-marker-alt text-danger mr-1"></i> ${res.district_name || 'Seluruh Kabupaten Banyuwangi'}`);

                if (res.benchmark) {
                    $('#stat-ndvi-benchmark-dose').text(res.benchmark.avg_recommendation_kg_ha.toLocaleString('id-ID') + ' Kg/Ha');
                    const sign = res.benchmark.deviation_kg_ha >= 0 ? '+' : '';
                    $('#stat-ndvi-benchmark-gap').html(`
                        <span class="badge badge-warning text-dark">
                            <i class="fas fa-arrow-up mr-1"></i> ${sign}${res.benchmark.deviation_pct}% (${res.benchmark.status_kategori})
                        </span>
                    `);
                }

                // Render Matriks Standar Dosis Resmi BSIP
                if (res.standard_dosages && res.standard_dosages.length > 0) {
                    let doseRows = '';
                    res.standard_dosages.forEach(d => {
                        doseRows += `
                            <tr>
                                <td class="font-weight-bold text-dark text-left">${d.komoditas}</td>
                                <td><span class="badge badge-light border">${d.kategori}</span></td>
                                <td class="font-weight-bold text-primary">${d.urea_kg_ha} Kg</td>
                                <td class="font-weight-bold text-success">${d.npk_kg_ha} Kg</td>
                                <td class="text-warning font-weight-bold">${d.organik_kg_ha !== '-' ? d.organik_kg_ha + ' Kg' : (d.za_kg_ha !== '-' ? d.za_kg_ha + ' Kg ZA' : '-')}</td>
                                <td class="font-weight-bold text-dark" style="background:#f1f5f9;">${d.total_anorganik_kg_ha} Kg/Ha</td>
                                <td class="text-left small text-muted">${d.rekomendasi_aplikasi}</td>
                            </tr>
                        `;
                    });
                    $('#tbody-standard-dosages').html(doseRows);
                }

                // Render Rincian Evaluasi Bulanan 12 Bulan (Realisasi vs Seharusnya)
                if (res.timeline && res.timeline.length > 0) {
                    let evalRows = '';
                    res.timeline.forEach(t => {
                        const gapColor = t.gap_ton >= 0 ? 'text-warning font-weight-bold' : 'text-primary font-weight-bold';
                        const sign = t.gap_ton >= 0 ? '+' : '';
                        evalRows += `
                            <tr>
                                <td class="font-weight-bold text-dark">${t.month_name}</td>
                                <td class="text-left"><span class="small">${t.stage}</span></td>
                                <td class="text-primary font-weight-bold">${t.urea_ton.toLocaleString('id-ID')}</td>
                                <td class="text-success font-weight-bold">${t.npk_ton.toLocaleString('id-ID')}</td>
                                <td class="font-weight-bold text-dark">${t.total_ton.toLocaleString('id-ID')}</td>
                                <td class="font-weight-bold" style="color: #8b5cf6;">${t.ideal_total_ton.toLocaleString('id-ID')}</td>
                                <td class="${gapColor}">${sign}${t.gap_ton.toLocaleString('id-ID')} <small>(${sign}${t.gap_pct}%)</small></td>
                                <td><span class="badge badge-light border font-weight-bold">${t.ndvi}</span></td>
                                <td><span class="badge badge-light border font-weight-bold text-info">${t.lswi}</span></td>
                                <td><span class="badge ${t.badge_class}">${t.evaluasi_status}</span></td>
                            </tr>
                        `;
                    });
                    $('#tbody-monthly-eval').html(evalRows);
                }

                renderNdviCorrelationChart(res.timeline);
            }
        });

        // 2. Fetch Audit Dosis Spasial 25 Kecamatan
        $.ajax({
            url: "{{ route('dashboard.fertilizer.spatial-audit') }}",
            type: "GET",
            data: { year: currentYear },
            success: function (list) {
                let totalSatHa = 0;
                let totalTebusTon = 0;
                let rows = '';

                list.forEach((item, idx) => {
                    totalSatHa += item.sat_crop_area_ha;
                    totalTebusTon += (item.tebus_urea_ton + item.tebus_npk_ton);

                    rows += `
                        <tr>
                            <td>${idx + 1}</td>
                            <td class="text-left font-weight-bold text-dark">${item.district_name}</td>
                            <td class="font-weight-bold text-success">${item.sat_crop_area_ha.toLocaleString('id-ID')}</td>
                            <td class="text-muted">${item.erdkk_area_ha.toLocaleString('id-ID')}</td>
                            <td><span class="badge badge-light border font-weight-bold">${item.mean_ndvi}</span></td>
                            <td class="text-primary">${item.tebus_urea_ton.toLocaleString('id-ID')}</td>
                            <td class="text-success">${item.tebus_npk_ton.toLocaleString('id-ID')}</td>
                            <td class="font-weight-bold">${item.dosis_urea_kg_ha}</td>
                            <td class="font-weight-bold">${item.dosis_npk_kg_ha}</td>
                            <td class="font-weight-bold text-dark">${item.dosis_total_kg_ha}</td>
                            <td>${item.badge}</td>
                        </tr>
                    `;
                });

                $('#tbody-spatial-dose-audit').html(rows);

                $('#stat-ndvi-total-crop-ha').text(totalSatHa.toLocaleString('id-ID') + ' Ha');
                const avgDose = totalSatHa > 0 ? ((totalTebusTon * 1000) / totalSatHa).toFixed(1) : 0;
                $('#stat-ndvi-avg-dose').text(avgDose + ' Kg/Ha');
            }
        });
    }

    function renderNdviCorrelationChart(timeline) {
        const months = [];
        const urea = [];
        const npk = [];
        const ideal = [];
        const ndvi = [];
        const lswi = [];

        timeline.forEach(t => {
            months.push(t.month_name);
            urea.push(t.urea_ton);
            npk.push(t.npk_ton);
            ideal.push(t.ideal_total_ton);
            ndvi.push(t.ndvi);
            lswi.push(t.lswi);
        });

        const options = {
            chart: {
                height: 440,
                type: 'line',
                toolbar: { show: true },
                animations: { enabled: true }
            },
            stroke: {
                width: [0, 0, 3.5, 2.5, 2],
                dashArray: [0, 0, 5, 0, 0],
                curve: ['straight', 'straight', 'smooth', 'smooth', 'smooth']
            },
            markers: {
                size: [0, 0, 5, 4, 3],
                strokeWidth: 2,
                hover: { size: 7 }
            },
            plotOptions: {
                bar: {
                    columnWidth: '52%',
                    borderRadius: 4
                }
            },
            colors: ['#2563eb', '#10b981', '#8b5cf6', '#f59e0b', '#06b6d4'],
            series: [
                { name: 'Tebus Urea Riil (Ton)', type: 'column', data: urea },
                { name: 'Tebus NPK Riil (Ton)', type: 'column', data: npk },
                { name: 'Kebutuhan Seharusnya (Anjuran) (Ton)', type: 'line', data: ideal },
                { name: 'Indeks Kehijauan NDVI (0-1)', type: 'line', data: ndvi },
                { name: 'Sinyal Genangan LSWI (0-1)', type: 'line', data: lswi }
            ],
            xaxis: {
                categories: months,
                labels: { style: { fontWeight: 600 } }
            },
            yaxis: [
                {
                    seriesName: 'Tebus Urea Riil (Ton)',
                    title: { text: 'Volume Pupuk (Ton)', style: { color: '#2563eb', fontWeight: 700 } },
                    labels: {
                        formatter: val => val !== null && val !== undefined ? Math.round(val).toLocaleString('id-ID') : 0
                    }
                },
                {
                    seriesName: 'Tebus Urea Riil (Ton)',
                    show: false
                },
                {
                    seriesName: 'Tebus Urea Riil (Ton)',
                    show: false
                },
                {
                    opposite: true,
                    seriesName: 'Indeks Kehijauan NDVI (0-1)',
                    max: 1.0,
                    min: 0.0,
                    title: { text: 'Indeks Spektral Sentinel-2 (NDVI / LSWI)', style: { color: '#f59e0b', fontWeight: 700 } },
                    labels: {
                        formatter: val => typeof val === 'number' ? val.toFixed(2) : val
                    }
                },
                {
                    opposite: true,
                    seriesName: 'Indeks Kehijauan NDVI (0-1)',
                    show: false,
                    max: 1.0,
                    min: 0.0
                }
            ],
            tooltip: {
                shared: true,
                intersect: false,
                custom: function({ series, seriesIndex, dataPointIndex, w }) {
                    const t = timeline[dataPointIndex];
                    const gapColor = t.gap_ton >= 0 ? '#d97706' : '#2563eb';
                    const gapSign = t.gap_ton >= 0 ? '+' : '';
                    return `
                        <div class="p-3" style="font-size: 12px; min-width: 260px; line-height: 1.5;">
                            <div class="font-weight-bold text-dark mb-1 d-flex justify-content-between align-items-center">
                                <span>Bulan ${t.month_name}</span>
                                <span class="badge ${t.badge_class}">${t.timing_status}</span>
                            </div>
                            <div class="small text-muted mb-2"><i>${t.stage}</i></div>
                            <div class="border-top pt-2">
                                <div class="d-flex justify-content-between mb-1">
                                    <span><span style="color:#2563eb;">&#9632;</span> Tebus Urea Riil:</span>
                                    <b>${t.urea_ton.toLocaleString('id-ID')} Ton</b>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span><span style="color:#10b981;">&#9632;</span> Tebus NPK Riil:</span>
                                    <b>${t.npk_ton.toLocaleString('id-ID')} Ton</b>
                                </div>
                                <div class="d-flex justify-content-between mb-1 pb-1 border-bottom">
                                    <span><b>Total Tebus Riil:</b></span>
                                    <b class="text-dark font-weight-bold">${t.total_ton.toLocaleString('id-ID')} Ton</b>
                                </div>
                                <div class="d-flex justify-content-between mb-1 mt-1">
                                    <span style="color:#8b5cf6;"><span style="color:#8b5cf6;">&#9679;</span> <b>Seharusnya (Anjuran):</b></span>
                                    <b style="color:#8b5cf6;">${t.ideal_total_ton.toLocaleString('id-ID')} Ton</b>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Selisih (Gap):</span>
                                    <b style="color:${gapColor};">${gapSign}${t.gap_ton.toLocaleString('id-ID')} Ton (${gapSign}${t.gap_pct}%)</b>
                                </div>
                                <div class="d-flex justify-content-between small text-muted border-top pt-1">
                                    <span>Indeks NDVI: <b>${t.ndvi}</b></span>
                                    <span>LSWI Air: <b>${t.lswi}</b></span>
                                </div>
                                <div class="mt-2 text-center">
                                    <span class="badge ${t.badge_class} w-100 py-1" style="font-size: 11px;">${t.evaluasi_status}</span>
                                </div>
                            </div>
                        </div>
                    `;
                }
            },
            legend: { position: 'top', horizontalAlign: 'right' }
        };

        if (ndviCorrChart) {
            ndviCorrChart.destroy();
        }
        ndviCorrChart = new ApexCharts(document.querySelector("#chart-ndvi-correlation"), options);
        ndviCorrChart.render();
    }

    // =========================================================================
    // 6. TAB 3: BUKU KONTROL DIGITAL PETANI (LEDGER)
    // =========================================================================
    function quickFillNik(nik) {
        $('#search-farmer-input').val(nik);
        searchFarmerLedger();
    }

    function searchFarmerLedger() {
        const query = $('#search-farmer-input').val().trim();
        if (!query) {
            Swal.fire('Perhatian', 'Masukkan NIK atau Nama Petani!', 'warning');
            return;
        }
        fetchFarmerLedger(query);
    }

    function fetchFarmerLedger(query) {
        $.ajax({
            url: "{{ route('dashboard.fertilizer.farmer-ledger') }}",
            type: "GET",
            data: {
                search: query,
                year: currentYear
            },
            beforeSend: function () {
                $('#farmer-ledger-placeholder').html('<div class="spinner-border text-primary" role="status"></div><div class="mt-2 text-muted">Memuat buku kontrol petani...</div>').show();
                $('#farmer-ledger-container').hide();
            },
            success: function (res) {
                $('#farmer-ledger-placeholder').hide();
                $('#farmer-ledger-container').fadeIn();

                const f = res.farmer;
                $('#ledger-farmer-name').text(f.name);
                $('#ledger-farmer-nik').text(f.nik);
                $('#ledger-farmer-group').text(f.group_name);
                $('#ledger-farmer-location').text('Desa ' + f.subdistrict + ', Kec. ' + f.district);
                $('#ledger-farmer-area').text(f.land_area);

                if (f.is_subsidized) {
                    $('#ledger-subsidy-status').removeClass('badge-secondary').addClass('badge-success').html('<i class="fas fa-check-circle mr-1"></i> Terdaftar Kuota Bersubsidi ' + currentYear);
                } else {
                    $('#ledger-subsidy-status').removeClass('badge-success').addClass('badge-secondary').html('<i class="fas fa-info-circle mr-1"></i> Kelompok Non-Subsidi');
                }

                // Balance Plafon e-RDKK
                const b = res.balance;
                $('#balance-urea-remaining').text(b.urea.remaining.toLocaleString('id-ID') + ' kg');
                $('#balance-urea-alloc').text(b.urea.allocated.toLocaleString('id-ID'));
                $('#balance-urea-redeemed').text(b.urea.redeemed.toLocaleString('id-ID'));
                $('#progress-balance-urea').css('width', Math.min(100, b.urea.pct) + '%');

                $('#balance-npk-remaining').text(b.npk.remaining.toLocaleString('id-ID') + ' kg');
                $('#balance-npk-alloc').text(b.npk.allocated.toLocaleString('id-ID'));
                $('#balance-npk-redeemed').text(b.npk.redeemed.toLocaleString('id-ID'));
                $('#progress-balance-npk').css('width', Math.min(100, b.npk.pct) + '%');

                $('#balance-org-remaining').text(b.organik.remaining.toLocaleString('id-ID') + ' kg');
                $('#balance-org-alloc').text(b.organik.allocated.toLocaleString('id-ID'));
                $('#balance-org-redeemed').text(b.organik.redeemed.toLocaleString('id-ID'));
                $('#progress-balance-org').css('width', Math.min(100, b.organik.pct) + '%');

                // Musim Tanam MT1-MT3
                const alloc = res.allocation_current_year;
                let mtRows = '';
                if (alloc) {
                    mtRows += `
                        <tr>
                            <td><b>MT 1</b></td>
                            <td>${alloc.komoditas_mt1 || '-'}</td>
                            <td>${alloc.luas_mt1 || 0}</td>
                            <td>${alloc.urea_mt1 || 0}</td>
                            <td>${alloc.npk_mt1 || 0}</td>
                            <td>${alloc.organik_mt1 || 0}</td>
                            <td>${alloc.za_mt1 || 0}</td>
                        </tr>
                        <tr>
                            <td><b>MT 2</b></td>
                            <td>${alloc.komoditas_mt2 || '-'}</td>
                            <td>${alloc.luas_mt2 || 0}</td>
                            <td>${alloc.urea_mt2 || 0}</td>
                            <td>${alloc.npk_mt2 || 0}</td>
                            <td>${alloc.organik_mt2 || 0}</td>
                            <td>${alloc.za_mt2 || 0}</td>
                        </tr>
                        <tr>
                            <td><b>MT 3</b></td>
                            <td>${alloc.komoditas_mt3 || '-'}</td>
                            <td>${alloc.luas_mt3 || 0}</td>
                            <td>${alloc.urea_mt3 || 0}</td>
                            <td>${alloc.npk_mt3 || 0}</td>
                            <td>${alloc.organik_mt3 || 0}</td>
                            <td>${alloc.za_mt3 || 0}</td>
                        </tr>
                        <tr class="bg-light font-weight-bold">
                            <td colspan="3" class="text-right">TOTAL PLAFON USULAN E-RDKK:</td>
                            <td>${alloc.total_urea || 0} kg</td>
                            <td>${alloc.total_npk || 0} kg</td>
                            <td>${alloc.total_organik || 0} kg</td>
                            <td>${alloc.total_za || 0} kg</td>
                        </tr>
                    `;
                } else {
                    mtRows = '<tr><td colspan="7" class="text-muted py-3">Tidak ada data usulan e-RDKK untuk tahun ' + currentYear + '</td></tr>';
                }
                $('#table-mt-breakdown').html(mtRows);

                // Riwayat Penebusan Fisik
                let redRows = '';
                if (res.redemptions && res.redemptions.length > 0) {
                    res.redemptions.forEach((r, idx) => {
                        let btnStruk = '-';
                        if (r.proof_url) {
                            btnStruk = `<button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="previewStruk('${r.proof_url}')">
                                <i class="fas fa-eye mr-1"></i> Struk
                            </button>`;
                        }
                        redRows += `
                            <tr>
                                <td>${idx + 1}</td>
                                <td>${r.redemption_date || '-'}</td>
                                <td><code>${r.transaction_no || r.transaction_id}</code></td>
                                <td><span class="badge badge-light border">${r.kiosk_code}</span></td>
                                <td><b>${r.urea}</b> kg</td>
                                <td><b>${r.npk}</b> kg</td>
                                <td><b>${r.organik}</b> kg</td>
                                <td><b>${r.za}</b> kg</td>
                                <td>${btnStruk}</td>
                            </tr>
                        `;
                    });
                } else {
                    redRows = '<tr><td colspan="9" class="text-muted text-center py-3">Belum ada transaksi penebusan yang tercatat di tahun ' + currentYear + '</td></tr>';
                }
                $('#table-redemptions-history').html(redRows);
            },
            error: function (xhr) {
                $('#farmer-ledger-container').hide();
                $('#farmer-ledger-placeholder').html(`
                    <div class="text-danger py-4">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
                        <h6>${xhr.responseJSON ? xhr.responseJSON.message : 'Petani tidak ditemukan'}</h6>
                        <p class="small text-muted">Pastikan NIK atau nama yang dimasukkan sudah benar.</p>
                    </div>
                `).show();
            }
        });
    }

    function previewStruk(url) {
        $('#iframeStruk').attr('src', url);
        $('#btnDownloadStruk').attr('href', url);
        $('#modalStrukPreview').modal('show');
    }
</script>
@endsection
