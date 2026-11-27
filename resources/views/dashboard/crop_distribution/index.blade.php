@extends('dashboard.template')
@section('title', 'Sebaran Komoditas Tanaman (NDVI & LSWI 2020 - 2026)')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.14.2/dist/leaflet-geoman.css" />
<style>
    /* ═══════════════════════════════════════════════════════════════════
       DIGITASI & SATELLITE TOOLBAR STYLING
       ═══════════════════════════════════════════════════════════════════ */
    .pulse-btn {
        animation: pulseAnimation 1.8s infinite;
    }
    @keyframes pulseAnimation {
        0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
        70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
        100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .digitize-toolbar-bar {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 8px 14px;
        position: relative;
        z-index: 1010;
    }
    .engine-dropdown-menu {
        min-width: 330px;
        border-radius: 12px;
        border: 1px solid #cbd5e1;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        z-index: 1060 !important;
        animation: fadeInFast 0.15s ease-in-out;
    }
    @keyframes fadeInFast {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .engine-opt-card {
        transition: all 0.18s ease;
        border: 1.5px solid transparent;
        text-decoration: none !important;
    }
    .engine-opt-card:hover {
        background-color: #f8fafc !important;
    }
    .engine-opt-card.active-default {
        background-color: #f0fdf4 !important;
        border-color: #86efac !important;
    }
    .engine-opt-card.active-live {
        background-color: #eff6ff !important;
        border-color: #93c5fd !important;
    }
    .map-cursor-tracker-pill {
        position: absolute;
        bottom: 14px;
        left: 14px;
        z-index: 1000;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(6px);
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 11px;
        font-weight: 600;
        color: #1e293b;
        pointer-events: none;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    /* ═══════════════════════════════════════════════════════════════════
       HERO BANNER ELEGAN & MODERN
       ═══════════════════════════════════════════════════════════════════ */
    .crop-hero-banner {
        background: linear-gradient(135deg, #064e3b 0%, #065f46 30%, #047857 60%, #0f766e 85%, #0284c7 100%);
        border-radius: 16px;
        padding: 26px 30px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(6, 78, 59, 0.35);
        margin-bottom: 22px;
        position: relative;
        overflow: hidden;
    }
    .crop-hero-banner::after {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 260px;
        height: 260px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .crop-hero-title {
        font-size: 1.85rem;
        font-weight: 800;
        letter-spacing: -0.5px;
        margin-bottom: 6px;
        line-height: 1.25;
        color: #ffffff !important;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
    }
    .crop-hero-subtitle {
        font-size: 0.92rem;
        color: #d1fae5;
        max-width: 880px;
        line-height: 1.5;
        margin-bottom: 14px;
    }
    .crop-chip {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(6px);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 24px;
        padding: 4px 12px;
        font-size: 0.76rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #ffffff;
        margin-right: 6px;
        margin-bottom: 6px;
    }

    /* ═══════════════════════════════════════════════════════════════════
       FILTER CONTAINER BAR
       ═══════════════════════════════════════════════════════════════════ */
    .filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 22px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }

    /* ═══════════════════════════════════════════════════════════════════
       KPI STAT CARDS
       ═══════════════════════════════════════════════════════════════════ */
    .crop-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px 20px;
        height: 100%;
        transition: transform 0.2s, box-shadow 0.2s;
        border-top: 4px solid #cbd5e1;
    }
    .crop-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
    }
    .crop-kpi-card.kpi-padi { border-top-color: #10b981; }
    .crop-kpi-card.kpi-horti { border-top-color: #ef4444; }
    .crop-kpi-card.kpi-palawija { border-top-color: #f59e0b; }
    .crop-kpi-card.kpi-model { border-top-color: #0284c7; }

    .crop-kpi-val {
        font-size: 1.6rem;
        font-weight: 800;
        color: #1e293b;
        line-height: 1.2;
    }

    /* ═══════════════════════════════════════════════════════════════════
       MAP & CHART CONTAINERS
       ═══════════════════════════════════════════════════════════════════ */
    .map-box-container {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        margin-bottom: 22px;
    }
    #mapCropDistribution {
        width: 100%;
        height: 560px;
        background-color: #f1f5f9;
    }
    .leaflet-crop-legend {
        background: rgba(255, 255, 255, 0.95);
        padding: 12px 16px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
        font-size: 11px;
        line-height: 1.6;
        border: 1px solid #cbd5e1;
    }
    .leaflet-crop-legend i {
        width: 14px;
        height: 14px;
        float: left;
        margin-right: 8px;
        border-radius: 3px;
        opacity: 0.85;
    }

    .chart-box-container {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
        margin-bottom: 22px;
        height: calc(100% - 22px);
    }

    /* ═══════════════════════════════════════════════════════════════════
       DATA TABLE STYLING
       ═══════════════════════════════════════════════════════════════════ */
    .table-crop-dist th {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 700;
        background: #f8fafc;
        color: #475569;
        vertical-align: middle;
    }
    .table-crop-dist td {
        font-size: 0.84rem;
        vertical-align: middle;
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">

    <!-- ═══════════════════════════════════════════════════════════════════
         1. HERO BANNER
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="crop-hero-banner">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start">
            <div>
                <span class="badge badge-warning text-dark font-weight-bold px-3 py-1 mb-2" style="font-size: 11px; letter-spacing: 0.5px;">
                    <i class="fas fa-satellite mr-1"></i> MODUL SPASIAL DINAMIS SENTINEL-2 (2020 – 2026)
                </span>
                <h1 class="crop-hero-title text-white" style="color: #ffffff !important;">Sebaran Komoditas Tanaman Petani</h1>
                <p class="crop-hero-subtitle">
                    Klasifikasi spektral deret waktu (<em>time-series</em>) citra satelit Sentinel-2 &amp; Google Earth Engine untuk membedakan hamparan <strong>Padi Sawah</strong> dari tanaman <strong>Hortikultura (Cabai, Bawang Merah, Sayuran)</strong> dan <strong>Palawija</strong> berbasis deteksi genangan air lumpur (LSWI) dan profil kurva fenologi (NDVI).
                </p>
            </div>
            <div class="mt-3 mt-md-0 text-md-right flex-shrink-0">
                <a href="{{ route('dashboard.crop-distribution.export', request()->all()) }}" class="btn btn-light text-dark font-weight-bold shadow-sm" title="Ekspor Dataset CSV">
                    <i class="fas fa-download mr-1 text-primary"></i> Ekspor CSV
                </a>
            </div>
        </div>

        <div class="mt-2 pt-2 border-top border-white-50">
            <span class="crop-chip"><i class="fas fa-calendar-alt"></i> Deret Waktu 2020 – 2026</span>
            <span class="crop-chip"><i class="fas fa-draw-polygon"></i> Resolusi Spasial 10m MSI</span>
            <span class="crop-chip"><i class="fas fa-water"></i> Dual Index: NDVI &plus; LSWI</span>
            <span class="crop-chip"><i class="fas fa-seedling"></i> 25 Kecamatan Banyuwangi</span>
            <span class="crop-chip"><i class="fas fa-shield-alt"></i> Anti-Kerancuan Spektral</span>
            <span class="crop-chip text-warning border-warning" style="background: rgba(245, 158, 11, 0.25);" title="Data spasial gabungan sawah non-LP2B, cadangan LCP2B, dan tegalan/ladang hortikultura BIG"><i class="fas fa-exclamation-triangle"></i> Lahan Non-LP2B: 46.235,6 Ha (23.790 Bidang)</span>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════
         2. FILTER BAR DINAMIS (KECAMATAN & DESA)
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="filter-card">
        <form method="GET" action="{{ route('dashboard.crop-distribution.index') }}" id="filterForm">
            <div class="row align-items-end">
                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="small font-weight-bold text-muted mb-1"><i class="fas fa-calendar mr-1"></i> Tahun Data:</label>
                    <select name="year" id="selectYear" class="form-control form-control-sm font-weight-bold">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" {{ $selectedYear == $y ? 'selected' : '' }}>
                                Tahun {{ $y }} {{ $y >= 2026 ? '(Proyeksi)' : ($y == 2023 ? '(El Niño)' : '') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="small font-weight-bold text-muted mb-1"><i class="fas fa-cloud-sun-rain mr-1"></i> Musim Tanam:</label>
                    <select name="season" id="selectSeason" class="form-control form-control-sm font-weight-bold">
                        @foreach ($seasons as $k => $label)
                            <option value="{{ $k }}" {{ $selectedSeason == $k ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="small font-weight-bold text-muted mb-1"><i class="fas fa-filter mr-1"></i> Komoditas:</label>
                    <select name="category" id="selectCategory" class="form-control form-control-sm font-weight-bold">
                        @foreach ($categories as $catKey => $catLabel)
                            <option value="{{ $catKey }}" {{ $selectedCategory == $catKey ? 'selected' : '' }}>{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="small font-weight-bold text-muted mb-1"><i class="fas fa-map-marker-alt mr-1"></i> Kecamatan:</label>
                    <select name="district" id="selectDistrict" class="form-control form-control-sm font-weight-bold">
                        <option value="">Semua Kecamatan (25)</option>
                        @foreach ($districts as $d)
                            <option value="{{ $d->name }}" {{ strtolower($selectedDistrict) == strtolower($d->name) ? 'selected' : '' }}>
                                {{ $d->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="small font-weight-bold text-muted mb-1"><i class="fas fa-landmark mr-1"></i> Desa / Kelurahan:</label>
                    <select name="desa" id="selectDesa" class="form-control form-control-sm font-weight-bold" {{ empty($selectedDistrict) ? 'disabled' : '' }}>
                        <option value="">Semua Desa</option>
                        @if(!empty($subdistricts))
                            @foreach ($subdistricts as $s)
                                <option value="{{ $s['name'] }}" {{ strtolower($selectedDesa) == strtolower($s['name']) ? 'selected' : '' }}>
                                    {{ $s['name'] }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="col-md-2 col-sm-12 mb-2 text-md-right d-flex">
                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold btn-block shadow-sm">
                        <i class="fas fa-sync-alt mr-1"></i> Terapkan
                    </button>
                    @if(!empty($selectedDistrict))
                    <a href="{{ route('dashboard.crop-distribution.index', ['year' => $selectedYear, 'season' => $selectedSeason, 'category' => $selectedCategory]) }}" class="btn btn-sm btn-light border ml-1 text-muted" title="Reset ke Semua Kecamatan">
                        <i class="fas fa-times"></i>
                    </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    <!-- Alert / Badge Mode Default & Filter -->
    @if($analysis['is_drill_down'])
        <div class="alert alert-info d-flex flex-column flex-md-row justify-content-between align-items-md-center py-2 px-3 mb-3 shadow-sm rounded-lg" style="border-left: 4px solid #0284c7; background: #f0f9ff;">
            <div>
                <i class="fas fa-search-location text-primary mr-2" style="font-size: 16px;"></i>
                <strong>Mode Fokus Kecamatan:</strong> Menampilkan <strong>{{ count($analysis['villages']) }} Desa / Kelurahan</strong> di <strong>Kecamatan {{ $selectedDistrict }}</strong>.
                @if($selectedDesa)
                    <span class="badge badge-primary ml-2"><i class="fas fa-map-pin mr-1"></i> Fokus Desa: {{ $selectedDesa }}</span>
                @endif
            </div>
            <div class="mt-2 mt-md-0">
                <a href="{{ route('dashboard.crop-distribution.index', ['year' => $selectedYear, 'season' => $selectedSeason, 'category' => $selectedCategory]) }}" class="btn btn-xs btn-outline-secondary font-weight-bold">
                    <i class="fas fa-globe-asia mr-1"></i> Tampilkan Semua 217 Desa
                </a>
            </div>
        </div>
    @else
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 p-2 px-3 bg-white rounded-lg border shadow-sm">
            <div>
                <span class="badge badge-success px-3 py-1 font-weight-bold mr-2" style="font-size: 11px;">
                    <i class="fas fa-draw-polygon mr-1"></i> Tampilan Default: 217 Poligon Desa
                </span>
                <span class="text-dark small font-weight-bold">
                    Peta memuat seluruh 217 batas poligon desa/kelurahan se-Kabupaten Banyuwangi.
                </span>
            </div>
            <div class="mt-2 mt-md-0 text-muted small">
                <i class="fas fa-info-circle mr-1 text-primary"></i> Klik poligon desa di peta untuk info detail &amp; filter kecamatan.
            </div>
        </div>
    @endif

    <!-- ═══════════════════════════════════════════════════════════════════
         3. 4 KPI STATISTIK UTAMA
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="row mb-4">
        <!-- KPI 1: Padi Sawah -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="crop-kpi-card kpi-padi">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small font-weight-bold text-muted uppercase">Padi Sawah</span>
                    <span class="badge badge-success font-weight-bold">{{ $analysis['kpi']['padi_share_pct'] }}%</span>
                </div>
                <div class="crop-kpi-val text-success">
                    {{ number_format($analysis['kpi']['total_padi_ha'], 1, ',', '.') }} <span style="font-size: 0.9rem; font-weight: 600;">Ha</span>
                </div>
                <div class="small text-muted mt-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-water text-primary mr-1"></i> Sinyal Genangan Aktif</span>
                    <span class="font-weight-bold text-dark">NDVI ~0.78</span>
                </div>
            </div>
        </div>

        <!-- KPI 2: Hortikultura -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="crop-kpi-card kpi-horti">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small font-weight-bold text-muted uppercase">Hortikultura (Cabai/Bawang)</span>
                    <span class="badge badge-danger font-weight-bold">{{ $analysis['kpi']['horti_share_pct'] }}%</span>
                </div>
                <div class="crop-kpi-val text-danger">
                    {{ number_format($analysis['kpi']['total_horti_ha'], 1, ',', '.') }} <span style="font-size: 0.9rem; font-weight: 600;">Ha</span>
                </div>
                <div class="small text-muted mt-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-sun text-warning mr-1"></i> Bebas Genangan (Mulsa)</span>
                    <span class="font-weight-bold text-dark">NDVI ~0.74</span>
                </div>
            </div>
        </div>

        <!-- KPI 3: Palawija -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="crop-kpi-card kpi-palawija">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small font-weight-bold text-muted uppercase">Palawija (Jagung/Kedelai)</span>
                    <span class="badge badge-warning font-weight-bold text-dark">{{ $analysis['kpi']['palawija_share_pct'] }}%</span>
                </div>
                <div class="crop-kpi-val" style="color: #d97706;">
                    {{ number_format($analysis['kpi']['total_palawija_ha'], 1, ',', '.') }} <span style="font-size: 0.9rem; font-weight: 600;">Ha</span>
                </div>
                <div class="small text-muted mt-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-leaf text-success mr-1"></i> Siklus Cepat (90-100 Hari)</span>
                    <span class="font-weight-bold text-dark">NDVI ~0.70</span>
                </div>
            </div>
        </div>

        <!-- KPI 4: Total & Model -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="crop-kpi-card kpi-model">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="small font-weight-bold text-muted uppercase">Total Lahan &amp; Petani</span>
                    <span class="badge badge-info font-weight-bold">Akurasi {{ $analysis['kpi']['avg_accuracy_score'] }}%</span>
                </div>
                <div class="crop-kpi-val text-primary">
                    {{ number_format($analysis['kpi']['total_tanam_ha'], 1, ',', '.') }} <span style="font-size: 0.9rem; font-weight: 600;">Ha</span>
                </div>
                <div class="small text-muted mt-2 d-flex align-items-center justify-content-between">
                    <span><i class="fas fa-users text-secondary mr-1"></i> Estimasi Petani Aktif</span>
                    <span class="font-weight-bold text-dark">{{ number_format($analysis['kpi']['total_petani_estimasi'], 0, ',', '.') }} Org</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════
         4. PETA SPASIAL CHOROPLETH & GRAFIK SPEKTRAL FENOLOGI
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="row">
        <!-- Kolom Kiri: Peta Spasial Choropleth (Leaflet) -->
        <div class="col-lg-7 mb-4">
            <div class="map-box-container">
                <div class="bg-light border-bottom p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-map-marked-alt text-primary mr-1"></i> Peta Spasial Sebaran Komoditas Per Desa (Tahun {{ $selectedYear }})
                        </h6>
                        <small class="text-muted">
                            @if($analysis['is_drill_down'])
                                Menampilkan {{ count($analysis['villages']) }} poligon desa di Kecamatan {{ $selectedDistrict }} hasil deteksi spektral.
                            @else
                                Menampilkan 217 poligon desa/kelurahan diwarnai berdasarkan komoditas dominan hasil deteksi spektral satelit Sentinel-2.
                            @endif
                        </small>
                    </div>
                    <div class="d-flex align-items-center mt-2 mt-sm-0">
                        <button type="button" class="btn btn-xs btn-outline-warning text-dark font-weight-bold mr-2 shadow-sm" id="btnToggleNonLp2b" onclick="toggleNonLp2bLayer()" title="Tampilkan hamparan poligon lahan semusim Non-LP2B & LCP2B (46.235 Ha)">
                            <i class="fas fa-layer-group text-warning mr-1"></i> <span id="lblToggleNonLp2b">Layer Non-LP2B</span>
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold shadow-sm" onclick="resetMapView()">
                            <i class="fas fa-crosshairs mr-1"></i> Reset Zoom
                        </button>
                    </div>
                </div>

                <!-- ═══════════════════════════════════════════════════════════════════
                     TOOLBAR DIGITASI LAHAN, JUMP KOORDINAT & SATELLITE ENGINE
                     ═══════════════════════════════════════════════════════════════════ -->
                <div class="digitize-toolbar-bar d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                    <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                        <!-- Tombol Mulai Digitasi -->
                        <button type="button" class="btn btn-xs btn-primary font-weight-bold shadow-sm" id="btnToggleDraw" onclick="toggleDrawPolygon()">
                            <i class="fas fa-pencil-alt mr-1"></i> <span id="lblBtnDraw">Digitasi Lahan Saya</span>
                        </button>

                        <!-- Tombol Geser Titik / Edit Vertex (Tampil saat ada poligon) -->
                        <button type="button" class="btn btn-xs btn-outline-warning text-dark font-weight-bold shadow-sm d-none" id="btnToggleEdit" onclick="toggleEditVertices()" title="Geser titik sudut poligon untuk presisi batas pematang">
                            <i class="fas fa-arrows-alt mr-1"></i> <span id="lblBtnEdit">Geser Titik</span>
                        </button>

                        <!-- Tombol Jump Koordinat -->
                        <button type="button" class="btn btn-xs btn-outline-secondary font-weight-bold shadow-sm" id="btnToggleJump" onclick="toggleJumpBar()" title="Ketik koordinat Latitude & Longitude untuk langsung lompat ke sawah Anda">
                            <i class="fas fa-crosshairs text-danger mr-1"></i> <span>Jump Koordinat</span>
                        </button>

                        <!-- Tombol Intip Layer Desa/LP2B saat digitasi -->
                        <button type="button" class="btn btn-xs btn-outline-info font-weight-bold shadow-sm d-none" id="btnToggleOverlays" onclick="toggleOverlayVisibility()" title="Tampilkan / sembunyikan sementara poligon warna desa agar pematang sawah terlihat jelas">
                            <i class="fas fa-eye-slash mr-1"></i> <span id="lblToggleOverlays">Layer Ditutup</span>
                        </button>

                        <!-- Tombol Hapus Poligon -->
                        <button type="button" class="btn btn-xs btn-outline-danger font-weight-bold shadow-sm d-none" id="btnClearDraw" onclick="clearDrawnPolygon()">
                            <i class="fas fa-trash-alt mr-1"></i> Hapus
                        </button>

                        <!-- Badge Luas Terukur -->
                        <span class="badge badge-light border text-dark font-weight-bold py-1 px-2 d-none" id="badgeDrawnArea" style="font-size: 11px;">
                            <i class="fas fa-ruler-combined text-primary mr-1"></i> <span id="lblDrawnArea">0,00 Ha</span>
                        </span>
                    </div>

                    <!-- Sisi Kanan: Split Button Analisis Riwayat Satelit & Dropdown Engine -->
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <div class="btn-group shadow-sm d-none" id="groupRunAnalysis">
                            <!-- Tombol Utama Eksekusi Analisis -->
                            <button type="button" class="btn btn-xs btn-success font-weight-bold pulse-btn" id="btnRunAnalysis" onclick="executeParcelAnalysis()">
                                <i class="fas fa-search-location mr-1" id="iconRunAnalysis"></i> <span id="lblRunAnalysis">Analisis Riwayat Satelit</span>
                            </button>
                            
                            <!-- Tombol Split Dropdown Pemilih Engine -->
                            <button type="button" class="btn btn-xs btn-success dropdown-toggle dropdown-toggle-split px-2" id="btnDropdownEngine" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Pilih Engine: Database 33k Bidang atau Live Sentinel-2 CDSE" style="border-left: 1px solid rgba(255, 255, 255, 0.35);">
                                <span class="sr-only">Toggle Dropdown Engine</span>
                            </button>
                            
                            <!-- Dropdown Menu Pilihan Engine -->
                            <div class="dropdown-menu engine-dropdown-menu p-2" aria-labelledby="btnDropdownEngine">
                                <div class="px-2 py-1 text-uppercase text-muted font-weight-bold d-flex align-items-center justify-content-between" style="font-size: 10px; letter-spacing: 0.5px;">
                                    <span><i class="fas fa-satellite text-primary mr-1"></i> Sumber Engine Analisis</span>
                                    <span class="badge badge-light border text-dark font-weight-bold px-2 py-1" id="badgeEngineStatus" style="font-size: 10px;">⚡ Database Bidang (Default)</span>
                                </div>
                                <div class="dropdown-divider my-1"></div>

                                <!-- Opsi 1: Database 33k Bidang (Default Cepat) -->
                                <a class="dropdown-item rounded p-2 mb-1 cursor-pointer engine-opt-card active-default" href="javascript:void(0)" onclick="setEngineMode('default')" id="optEngineDefault">
                                    <div class="d-flex align-items-start">
                                        <div class="mr-2 mt-1 text-success" id="iconOptDefault">
                                            <i class="fas fa-check-circle" style="font-size: 15px;"></i>
                                        </div>
                                        <div>
                                            <div class="font-weight-bold text-dark d-flex align-items-center">
                                                <span>⚡ Database 33.896 Bidang</span>
                                                <span class="badge badge-success ml-1 px-1" style="font-size: 9px;">Instan &lt;0.1s</span>
                                            </div>
                                            <div class="text-muted small mt-0" style="font-size: 11px; line-height: 1.35;">
                                                Mencocokkan poligon LP2B &amp; Non-LP2B Banyuwangi. Cepat, presisi, dan hemat kuota satelit.
                                            </div>
                                        </div>
                                    </div>
                                </a>

                                <!-- Opsi 2: Live Copernicus CDSE API -->
                                <a class="dropdown-item rounded p-2 cursor-pointer engine-opt-card" href="javascript:void(0)" onclick="setEngineMode('live')" id="optEngineLive">
                                    <div class="d-flex align-items-start">
                                        <div class="mr-2 mt-1 text-muted" id="iconOptLive">
                                            <i class="far fa-circle" style="font-size: 15px;"></i>
                                        </div>
                                        <div>
                                            <div class="font-weight-bold text-dark d-flex align-items-center">
                                                <span>🛰️ Live Satelit Copernicus CDSE</span>
                                                <span class="badge badge-primary ml-1 px-1" style="font-size: 9px;">Live API (~2-4s)</span>
                                            </div>
                                            <div class="text-muted small mt-0" style="font-size: 11px; line-height: 1.35;">
                                                Bypass database lokal. Menghitung kurva spektral NDVI/LSWI langsung dari satelit Sentinel-2 ESA.
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Input Box Jump Koordinat Pintar (Collapsible) -->
                <div id="jumpCoordinateBar" class="p-2 border-bottom d-none" style="background-color: #f8fafc; color: #1e293b;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                        <div class="d-flex flex-wrap align-items-center flex-grow-1" style="gap: 8px;">
                            <label for="inputJumpCoords" class="small font-weight-bold mb-0" style="color: #0f172a;"><i class="fas fa-crosshairs text-danger mr-1"></i> Koordinat / Link Shareloc:</label>
                            <input type="text" id="inputJumpCoords" class="form-control form-control-sm" placeholder="LatLng, DMS, UTM, TM-3°, atau link Shareloc WA..." style="max-width: 340px; font-weight: 500;" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="search">
                            <button type="button" class="btn btn-xs btn-primary font-weight-bold shadow-sm" onclick="jumpToCoordinate()">
                                <i class="fas fa-search-location mr-1"></i> Lompat
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" onclick="toggleJumpBar()">
                                Tutup
                            </button>
                        </div>
                        <small style="color: #64748b;"><i class="fas fa-info-circle mr-1"></i> Dukung DD, DMS, UTM, Shareloc WA, foto GPS/OpenCamera, &amp; GPS (otomatis switch ke Citra Satelit)</small>
                    </div>
                    <div id="cropJumpSmartCoordContainer" class="mt-1"></div>
                </div>

                <!-- Alert Instruksi Gambar (High-Contrast & Jelas Terbaca) -->
                <div id="digitizeNotice" class="py-2 px-3 mb-0 d-none" style="font-size: 12px; background-color: #f0fdf4; border-left: 4px solid #10b981; border-bottom: 1px solid #bbf7d0; color: #0f172a; line-height: 1.55;">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center" style="gap: 6px;">
                        <div>
                            <i class="fas fa-satellite text-success mr-1"></i>
                            <strong style="color: #065f46;">Mode Digitasi Aktif:</strong>
                            <span style="color: #1e293b;">Layer poligon desa otomatis dinonaktifkan &amp; <strong>Citra Satelit</strong> diaktifkan agar pematang sawah terlihat jelas. Klik titik-titik batas lahan, lalu klik titik awal untuk menutup poligon. Titik sudut bisa digeser sesudah digambar.</span>
                        </div>
                    </div>
                </div>

                <!-- Banner Status Error Live Satelit Copernicus CDSE -->
                <div id="cdseErrorBanner" class="py-2 px-3 mb-0 d-none" style="font-size: 12px; background-color: #fef2f2; border-left: 4px solid #ef4444; border-bottom: 1px solid #fecaca; color: #7f1d1d; line-height: 1.5;">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center" style="gap: 8px;">
                        <div class="d-flex align-items-start" style="gap: 8px;">
                            <i class="fas fa-exclamation-circle text-danger mt-1" style="font-size: 1.1rem;"></i>
                            <div>
                                <div class="font-weight-bold text-danger" id="cdseErrorTitle">Gagal Mengambil Data Live Satelit Copernicus CDSE</div>
                                <div id="cdseErrorMessage" style="color: #7f1d1d;">-</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center flex-wrap" style="gap: 6px; flex-shrink: 0;">
                            <button type="button" class="btn btn-xs btn-danger font-weight-bold shadow-sm" onclick="executeParcelAnalysis(true)">
                                <i class="fas fa-redo mr-1"></i> Coba Lagi Live CDSE
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-success font-weight-bold bg-white d-none" id="btnFallbackToDatabase" onclick="fallbackToDatabaseMode()">
                                <i class="fas fa-database mr-1"></i> Pakai Database Bidang
                            </button>
                            <button type="button" class="btn btn-xs btn-light border text-muted" onclick="$('#cdseErrorBanner').addClass('d-none')" title="Tutup pesan">&times;</button>
                        </div>
                    </div>
                </div>

                <!-- Container Peta & Floating Live Coordinate Tracker -->
                <div style="position: relative;">
                    <div id="mapCropDistribution"></div>
                    <div id="mapCursorTracker" class="map-cursor-tracker-pill shadow-sm" title="Koordinat posisi kursor mouse secara langsung di peta">
                        <i class="fas fa-map-pin text-danger mr-1"></i>
                        <span class="text-muted mr-1" style="font-size: 10.5px;">Koordinat:</span>
                        <span id="lblCursorCoords" style="font-family: monospace; font-size: 11px; color: #0f172a; font-weight: bold;">-8.350000, 114.250000</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: 2 Grafik (Tren Multitahun 2020-2026 & Kurva Fenologi) -->
        <div class="col-lg-5 mb-4">
            <!-- Box Grafik 1: Tren Multitahun 2020 - 2026 -->
            <div class="chart-box-container mb-3" style="height: auto;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="font-weight-bold text-dark mb-0" style="font-size: 0.9rem;">
                        <i class="fas fa-chart-bar text-success mr-1"></i> Tren Dinamika Komoditas (2020 – 2026)
                    </h6>
                    <span class="badge badge-light border text-muted small">Luas (Ha)</span>
                </div>
                <p class="text-secondary small mb-2" style="line-height: 1.4;">
                    Perhatikan lonjakan hortikultura &amp; palawija saat musim kemarau ekstrem / El Niño (2023) di kawasan tadah hujan.
                </p>
                <div style="height: 200px; position: relative;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>

            <!-- Box Grafik 2: Kurva Fenologi Spektral 12 Bulan -->
            <div class="chart-box-container" style="height: auto;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="font-weight-bold text-dark mb-0" style="font-size: 0.9rem;">
                        <i class="fas fa-wave-square text-info mr-1"></i> Profil Kurva Spektral (Padi vs Hortikultura)
                    </h6>
                    <span class="badge badge-light border text-muted small">NDVI &amp; LSWI</span>
                </div>
                <p class="text-secondary small mb-2" style="line-height: 1.4;">
                    <strong>Padi</strong> memiliki lembah genangan (LSWI &gt; NDVI) di awal siklus, sedangkan <strong>Hortikultura (Cabai)</strong> mempertahankan LSWI rendah &amp; kurva plato.
                </p>
                <div style="height: 195px; position: relative;">
                    <canvas id="phenologyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════
         5. TABEL RINCIAN SEBARAN KOMODITAS (217 DESA & 25 KECAMATAN)
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px; overflow: hidden;">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div>
                <h6 class="font-weight-bold text-dark mb-1">
                    <i class="fas fa-table text-primary mr-1"></i> Data Spasial Sebaran Komoditas Tanaman (Tahun {{ $selectedYear }})
                </h6>
                <small class="text-muted">
                    Klasifikasi spektral citra satelit Sentinel-2 tingkat desa/kelurahan beserta indeks spektral dan estimasi petani.
                </small>
            </div>
            <div class="mt-2 mt-md-0">
                <ul class="nav nav-pills" id="cropTableTabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active font-weight-bold py-1 px-3" id="tab-villages-tab" data-toggle="pill" href="#tab-villages" role="tab" aria-controls="tab-villages" aria-selected="true" style="font-size: 12px; border-radius: 20px;">
                            <i class="fas fa-landmark mr-1"></i> 
                            @if($analysis['is_drill_down'])
                                Desa Kec. {{ $selectedDistrict }} ({{ count($analysis['villages']) }})
                            @else
                                Data 217 Desa / Kelurahan
                            @endif
                        </a>
                    </li>
                    <li class="nav-item ml-2">
                        <a class="nav-link font-weight-bold py-1 px-3 text-secondary" id="tab-districts-tab" data-toggle="pill" href="#tab-districts" role="tab" aria-controls="tab-districts" aria-selected="false" style="font-size: 12px; border-radius: 20px;">
                            <i class="fas fa-globe-asia mr-1"></i> Ringkasan 25 Kecamatan
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="tab-content" id="cropTableTabsContent">
                <!-- TAB 1: 217 DESA / KELURAHAN (DEFAULT AKTIF) -->
                <div class="tab-pane fade show active" id="tab-villages" role="tabpanel" aria-labelledby="tab-villages-tab">
                    <div class="table-responsive p-3">
                        <table class="table table-hover table-striped table-crop-dist mb-0 w-100" id="villagesTable">
                            <thead>
                                <tr>
                                    <th style="width: 4%;">No</th>
                                    <th style="width: 14%;">Desa / Kelurahan</th>
                                    <th style="width: 11%;">Kecamatan</th>
                                    <th style="width: 13%;">Komoditas Dominan</th>
                                    <th style="width: 13%;">Hortikultura Utama</th>
                                    <th style="width: 8%;" class="text-right">Padi (Ha)</th>
                                    <th style="width: 8%;" class="text-right">Horti (Ha)</th>
                                    <th style="width: 8%;" class="text-right">Palawija (Ha)</th>
                                    <th style="width: 6%;" class="text-center">NDVI</th>
                                    <th style="width: 6%;" class="text-center">LSWI</th>
                                    <th style="width: 7%;" class="text-center">Genangan</th>
                                    <th style="width: 8%;" class="text-right">Petani</th>
                                    <th style="width: 7%;" class="text-center">Aksi Peta</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($analysis['villages'] as $idx => $v)
                                <tr>
                                    <td class="text-center text-muted font-weight-bold">{{ $idx + 1 }}</td>
                                    <td>
                                        <strong class="text-dark">{{ $v['desa'] }}</strong>
                                    </td>
                                    <td>
                                        <a href="javascript:void(0)" onclick="drillDownToDistrict('{{ $v['kecamatan'] }}')" class="badge badge-light border text-primary font-weight-bold" title="Filter Kecamatan {{ $v['kecamatan'] }}">
                                            <i class="fas fa-filter mr-1"></i> {{ $v['kecamatan'] }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge font-weight-bold px-2 py-1" style="background-color: {{ $v['dominant']['color'] }}20; color: {{ $v['dominant']['color'] }};">
                                            <i class="fas {{ $v['dominant']['icon'] }} mr-1"></i> {{ $v['dominant']['name'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-secondary small font-weight-bold">{{ $v['horti_utama'] }}</span>
                                    </td>
                                    <td class="text-right font-weight-bold text-success">
                                        {{ number_format($v['luas_padi_ha'], 1, ',', '.') }}<br>
                                        <span class="small text-muted font-weight-normal">{{ $v['padi_pct'] }}%</span>
                                    </td>
                                    <td class="text-right font-weight-bold text-danger">
                                        {{ number_format($v['luas_horti_ha'], 1, ',', '.') }}<br>
                                        <span class="small text-muted font-weight-normal">{{ $v['horti_pct'] }}%</span>
                                    </td>
                                    <td class="text-right font-weight-bold" style="color: #d97706;">
                                        {{ number_format($v['luas_palawija_ha'], 1, ',', '.') }}<br>
                                        <span class="small text-muted font-weight-normal">{{ $v['palawija_pct'] }}%</span>
                                    </td>
                                    <td class="text-center font-weight-bold text-dark">
                                        {{ number_format($v['mean_ndvi'], 3) }}
                                    </td>
                                    <td class="text-center font-weight-bold {{ $v['mean_lswi'] > 0.4 ? 'text-primary' : 'text-muted' }}">
                                        {{ number_format($v['mean_lswi'], 3) }}
                                    </td>
                                    <td class="text-center">
                                        @if ($v['flooding_detected'])
                                            <span class="badge badge-success font-weight-bold" title="Sinyal genangan air sawah terekam satelit"><i class="fas fa-check-circle mr-1"></i> Genangan</span>
                                        @else
                                            <span class="badge badge-light border text-muted" title="Tanah bedengan kering / mulsa plastik"><i class="fas fa-minus-circle mr-1"></i> Kering</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-weight-bold text-secondary">
                                        {{ number_format($v['estimasi_petani'], 0, ',', '.') }}
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-info font-weight-bold shadow-sm" onclick="focusVillage({{ $v['subdistrict_id'] }}, {{ $v['centroid_lat'] ?? -8.35 }}, {{ $v['centroid_lng'] ?? 114.25 }})" title="Lihat di Peta">
                                            <i class="fas fa-map-marker-alt"></i> Fokus
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: RINGKASAN 25 KECAMATAN -->
                <div class="tab-pane fade" id="tab-districts" role="tabpanel" aria-labelledby="tab-districts-tab">
                    <div class="table-responsive p-3">
                        <table class="table table-hover table-striped table-crop-dist mb-0 w-100" id="districtsTable">
                            <thead>
                                <tr>
                                    <th style="width: 4%;">No</th>
                                    <th style="width: 14%;">Kecamatan</th>
                                    <th style="width: 13%;">Subsektor</th>
                                    <th style="width: 14%;">Komoditas Dominan</th>
                                    <th style="width: 14%;">Hortikultura Utama</th>
                                    <th style="width: 7%;" class="text-center">Desa</th>
                                    <th style="width: 8%;" class="text-right">Padi (Ha)</th>
                                    <th style="width: 8%;" class="text-right">Horti (Ha)</th>
                                    <th style="width: 8%;" class="text-right">Palawija (Ha)</th>
                                    <th style="width: 6%;" class="text-center">NDVI</th>
                                    <th style="width: 6%;" class="text-center">LSWI</th>
                                    <th style="width: 8%;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($analysis['districts'] as $idx => $d)
                                <tr>
                                    <td class="text-center text-muted font-weight-bold">{{ $idx + 1 }}</td>
                                    <td>
                                        <strong class="text-dark">{{ $d['kecamatan'] }}</strong>
                                    </td>
                                    <td>
                                        <span class="small text-muted font-weight-bold">{{ $d['subsektor'] }}</span>
                                    </td>
                                    <td>
                                        <span class="badge font-weight-bold px-2 py-1" style="background-color: {{ $d['dominant']['color'] }}20; color: {{ $d['dominant']['color'] }};">
                                            <i class="fas {{ $d['dominant']['icon'] }} mr-1"></i> {{ $d['dominant']['name'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-secondary small font-weight-bold">{{ $d['horti_utama'] }}</span>
                                    </td>
                                    <td class="text-center font-weight-bold text-primary">
                                        {{ $d['total_desa'] }} Desa
                                    </td>
                                    <td class="text-right font-weight-bold text-success">
                                        {{ number_format($d['luas_padi_ha'], 1, ',', '.') }}<br>
                                        <span class="small text-muted font-weight-normal">{{ $d['padi_pct'] }}%</span>
                                    </td>
                                    <td class="text-right font-weight-bold text-danger">
                                        {{ number_format($d['luas_horti_ha'], 1, ',', '.') }}<br>
                                        <span class="small text-muted font-weight-normal">{{ $d['horti_pct'] }}%</span>
                                    </td>
                                    <td class="text-right font-weight-bold" style="color: #d97706;">
                                        {{ number_format($d['luas_palawija_ha'], 1, ',', '.') }}<br>
                                        <span class="small text-muted font-weight-normal">{{ $d['palawija_pct'] }}%</span>
                                    </td>
                                    <td class="text-center font-weight-bold text-dark">
                                        {{ number_format($d['mean_ndvi'], 3) }}
                                    </td>
                                    <td class="text-center font-weight-bold {{ $d['mean_lswi'] > 0.4 ? 'text-primary' : 'text-muted' }}">
                                        {{ number_format($d['mean_lswi'], 3) }}
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold shadow-sm" onclick="drillDownToDistrict('{{ $d['kecamatan'] }}')" title="Filter Desa Kecamatan {{ $d['kecamatan'] }}">
                                            <i class="fas fa-search-plus mr-1"></i> Desa
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════
         MODAL HASIL ANALISIS SPASIAL LAHAN & RIWAYAT FENOLOGI SATELIT
         ═══════════════════════════════════════════════════════════════════ -->
    <div class="modal fade" id="modalParcelAnalysis" tabindex="-1" role="dialog" aria-labelledby="modalParcelAnalysisLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width: 1040px;">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header py-3 px-4 text-white" style="background: linear-gradient(135deg, #064e3b 0%, #065f46 35%, #0f766e 75%, #0284c7 100%);">
                    <div class="d-flex align-items-center">
                        <div class="mr-3 bg-white text-success rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; font-size: 1.3rem;">
                            <i class="fas fa-satellite"></i>
                        </div>
                        <div>
                            <h5 class="modal-title font-weight-bold text-white mb-0" id="modalParcelAnalysisLabel">
                                Diagnosis Spasial Lahan &amp; Riwayat Satelit 5 Tahun
                            </h5>
                            <div class="small text-white-50 mt-1">
                                Deteksi Spektral Deret Waktu (NDVI &amp; LSWI Sentinel-2 MSI) &bull; Resolusi 10m
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="badge badge-light font-weight-bold p-2 mr-3" id="parcelSourceBadge" style="font-size: 11px;">
                            <!-- Dinamis via AJAX -->
                        </span>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="opacity: 0.9;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                </div>

                <div class="modal-body p-4 bg-light" style="max-height: 82vh; overflow-y: auto;">
                    <!-- Banner Peringatan Guardrail Zonasi Luar Lahan Baku Pertanian -->
                    <div id="cadastreWarningBox" class="alert alert-warning mb-3 py-2 px-3 d-none shadow-sm" style="background-color: #fffbeb; border: 1.5px solid #f59e0b; border-radius: 10px; color: #92400e;">
                        <div class="d-flex align-items-start">
                            <div class="mr-2 mt-1 text-warning" style="font-size: 1.25rem;">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div>
                                <div class="font-weight-bold" style="font-size: 12.5px;">
                                    ⚠️ Peringatan Zonasi: Poligon Berada di Luar Basis Data Lahan Baku Pertanian Resmi (LP2B &amp; Non-LP2B)
                                </div>
                                <div class="small mt-1" id="cadastreWarningText" style="line-height: 1.45; font-size: 11.5px;">
                                    <!-- Dynamic text from AJAX -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4 Kartu KPI Ringkasan -->
                    <div class="row mb-3">
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="bg-white p-3 rounded border shadow-sm h-100">
                                <span class="text-muted small font-weight-bold">📐 Luas Fisik Terukur</span>
                                <div class="font-weight-bold text-success mt-1" style="font-size: 1.15rem;" id="resParcelAreaHa">-</div>
                                <small class="text-secondary" id="resParcelAreaM2">-</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="bg-white p-3 rounded border shadow-sm h-100">
                                <span class="text-muted small font-weight-bold">📍 Lokasi Bidang</span>
                                <div class="font-weight-bold text-dark mt-1" style="font-size: 0.95rem;" id="resParcelLocation">-</div>
                                <small class="text-muted" id="resParcelCoords">-</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="bg-white p-3 rounded border shadow-sm h-100">
                                <span class="text-muted small font-weight-bold">🛡️ Status LP2B / Perlindungan</span>
                                <div class="font-weight-bold text-warning mt-1" style="font-size: 0.92rem;" id="resParcelStatus">-</div>
                                <small class="text-muted" id="resParcelKerentanan">-</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2">
                            <div class="bg-white p-3 rounded border shadow-sm h-100">
                                <span class="text-muted small font-weight-bold">🌾 Indikator Terkini</span>
                                <div class="font-weight-bold text-primary mt-1" style="font-size: 0.92rem;" id="resParcelIndices">-</div>
                                <small class="text-success font-weight-bold d-block" id="resParcelWaterSignal">-</small>
                                <small class="text-muted d-block mt-1" id="resParcelFreshness" style="font-size: 10.5px;"></small>
                            </div>
                        </div>
                    </div>

                    <!-- Panel Status Tanam Aktual & Estimasi Panen (Saat Ini) -->
                    <div class="bg-white p-3 rounded border shadow-sm mb-3" id="panelCurrentCropStatus" style="border-left: 4px solid #0284c7 !important;">
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-2 pb-2 border-bottom" style="gap: 6px;">
                            <h6 class="font-weight-bold text-dark mb-0 small">
                                <i class="fas fa-seedling text-success mr-1"></i> Status Tanam Aktual &amp; Estimasi Tanam–Panen (Saat Ini)
                            </h6>
                            <span class="badge badge-info px-2 py-1" id="resCurrentCropBadge" style="font-size: 10px;">Deteksi Spektral</span>
                        </div>

                        <!-- Konten saat Mode Live Satelit CDSE Aktif -->
                        <div id="panelCurrentCropLiveContent">
                            <div class="row">
                                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                    <div class="text-muted" style="font-size: 11px; font-weight: 700;">KOMODITAS TERDETEKSI</div>
                                    <div class="font-weight-bold text-dark mt-1" style="font-size: 0.92rem;" id="resCurrentCommodity">-</div>
                                    <div class="text-muted mt-1" style="font-size: 10.5px; line-height: 1.35;" id="resCurrentRegionalRef"></div>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                    <div class="text-muted" style="font-size: 11px; font-weight: 700;">FASE &amp; UMUR ESTIMASI</div>
                                    <div class="font-weight-bold text-primary mt-1" style="font-size: 0.92rem;" id="resCurrentPhase">-</div>
                                    <div class="text-muted mt-1" style="font-size: 10.5px; line-height: 1.35;" id="resCurrentCycleNotes"></div>
                                </div>
                                <div class="col-md-3 col-sm-6 mb-2 mb-sm-0">
                                    <div class="text-muted" style="font-size: 11px; font-weight: 700;">PERKIRAAN MULAI TANAM</div>
                                    <div class="font-weight-bold text-success mt-1" style="font-size: 0.92rem;" id="resCurrentPlanting">-</div>
                                    <div class="text-muted mt-1" style="font-size: 10.5px;">Dihitung dari titik balik kurva aktual</div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="text-muted" style="font-size: 11px; font-weight: 700;">PERKIRAAN PANEN</div>
                                    <div class="font-weight-bold text-warning mt-1" style="font-size: 0.92rem; color: #b45309 !important;" id="resCurrentHarvest">-</div>
                                    <div class="text-muted mt-1" style="font-size: 10.5px;">Estimasi siklus biologis komoditas</div>
                                </div>
                            </div>
                        </div>

                        <!-- Konten saat Mode Database Bidang Fisik (Statis) -->
                        <div id="panelCurrentCropDatabaseNotice" class="d-none">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center" style="gap: 8px;">
                                <div class="small text-muted" style="line-height: 1.45;">
                                    <i class="fas fa-info-circle text-info mr-1"></i>
                                    Anda sedang melihat profil riwayat <strong>Database Bidang Fisik (Statis)</strong>. Untuk mengecek <strong>tanaman aktif hari ini, umur HST, perkiraan mulai tanam &amp; jadwal panen aktual</strong> di lahan ini, jalankan pemindaian Live Satelit Sentinel-2.
                                </div>
                                <button type="button" class="btn btn-xs btn-primary font-weight-bold shadow-sm flex-shrink-0" onclick="reanalyzeFromModalWithLiveCdse()">
                                    <i class="fas fa-satellite mr-1"></i> Cek Tanaman Saat Ini (Live CDSE)
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Grafik Deret Waktu -->
                    <div class="bg-white p-3 rounded border shadow-sm mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="font-weight-bold text-dark mb-0 small" id="parcelChartTitle">
                                <i class="fas fa-wave-square text-success mr-1"></i> Fluktuasi Spektral Deret Waktu 5 Tahun (NDVI vs LSWI)
                            </h6>
                            <span class="badge badge-light border text-muted" id="parcelChartSubtitle" style="font-size: 10px;">Resolusi 10m &bull; Sentinel-2 MSI</span>
                        </div>
                        <div style="height: 220px; position: relative;">
                            <canvas id="parcelNdviChart"></canvas>
                        </div>
                    </div>

                    <!-- Tabel Matriks Musim Tanam: "Lahanku Tanam Apa" -->
                    <div class="bg-white p-3 rounded border shadow-sm mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="font-weight-bold text-dark mb-0 small" id="parcelHistoryTitle">
                                <i class="fas fa-calendar-alt text-primary mr-1"></i> Matriks Riwayat Musim Tanam 5 Tahun ("Lahanku Tanam Apa")
                            </h6>
                            <span class="small text-muted font-italic">MT1: Rendengan &bull; MT2: Gadu 1 &bull; MT3: Kemarau</span>
                        </div>
                        <div class="table-responsive" style="max-height: 250px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-striped mb-0 small">
                                <thead class="thead-light">
                                    <tr>
                                        <th class="text-center" style="width: 60px;">Tahun</th>
                                        <th style="width: 130px;">Musim</th>
                                        <th>Komoditas Terdeteksi</th>
                                        <th class="text-center" style="width: 75px;">NDVI</th>
                                        <th class="text-center" style="width: 75px;">LSWI</th>
                                        <th>Pola Fenologi</th>
                                        <th class="text-center" style="width: 70px;">Akurasi</th>
                                    </tr>
                                </thead>
                                <tbody id="parcelHistoryTableBody">
                                    <!-- Populated dynamically via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Rekomendasi & Pola Rotasi -->
                    <div class="p-3 bg-white rounded border shadow-sm">
                        <div class="row">
                            <div class="col-md-6 border-right">
                                <div class="small font-weight-bold text-dark mb-1">
                                    <i class="fas fa-sync text-success mr-1"></i> Pola Rotasi Tanaman Lahan:
                                </div>
                                <div class="font-weight-bold text-primary small" id="resParcelRotation">-</div>
                            </div>
                            <div class="col-md-6 mt-2 mt-md-0">
                                <div class="small font-weight-bold text-dark mb-1">
                                    <i class="fas fa-lightbulb text-warning mr-1"></i> Rekomendasi Budidaya:
                                </div>
                                <div class="small text-muted" id="resParcelAdvice">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-2 px-4 bg-white d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div class="d-flex align-items-center flex-wrap mb-2 mb-md-0" style="gap: 8px;">
                        <span class="small text-muted">
                            <i class="fas fa-info-circle mr-1"></i> Dokumen diagnosis dapat dicetak sebagai bukti legalitas LP2B.
                        </span>
                        <div id="modalReanalyzeLiveBox" class="d-none">
                            <button type="button" class="btn btn-xs btn-outline-primary font-weight-bold shadow-sm" onclick="reanalyzeFromModalWithLiveCdse()" title="Hitung ulang spektral poligon ini langsung ke satelit Sentinel-2 Copernicus ESA">
                                <i class="fas fa-satellite mr-1"></i> Uji Ulang via Live Satelit ESA
                            </button>
                        </div>
                    </div>
                    <div>
                        <button type="button" class="btn btn-secondary btn-sm font-weight-bold mr-2" data-dismiss="modal">
                            Tutup
                        </button>
                        <form action="{{ route('dashboard.crop-distribution.report-parcel') }}" method="POST" target="_blank" style="display: inline;" id="formReportPrint">
                            @csrf
                            <input type="hidden" name="report_data" id="hiddenReportData">
                            <button type="submit" class="btn btn-success btn-sm font-weight-bold shadow-sm">
                                <i class="fas fa-print mr-1"></i> Cetak Laporan PDF
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.14.2/dist/leaflet-geoman.min.js"></script>
<script>
    // Data dari Controller
    const yearlyTrendsData = @json($analysis['yearly_trends']);
    const phenologyData = @json($phenologyCurve);
    const currentYear = {{ $selectedYear }};
    const currentSeason = '{{ $selectedSeason }}';
    const currentCategory = '{{ $selectedCategory }}';
    const currentDistrict = '{{ $selectedDistrict }}';
    const currentDesa = '{{ $selectedDesa }}';
    const isDrillDown = {{ $analysis['is_drill_down'] ? 'true' : 'false' }};

    let map = null;
    let geojsonLayer = null;
    let nonLp2bLayer = null;
    let layerControl = null;
    let villageLayers = {};
    let osmLayer = null;
    let satelliteLayer = null;
    let wasGeojsonActiveBeforeDigitize = false;
    let wasNonLp2bActiveBeforeDigitize = false;
    let isOverlayHiddenForDigitize = false;
    let jumpMarker = null;

    $(document).ready(function() {
        // Init DataTables untuk Tabel Desa (Default)
        $('#villagesTable').DataTable({
            language: {
                search: "Cari Desa / Kecamatan:",
                lengthMenu: "Tampilkan _MENU_ baris",
                info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ desa",
                paginate: { next: "Berikutnya", previous: "Sebelumnya" }
            },
            pageLength: 10,
            order: [[5, 'desc']] // Urutkan berdasarkan luas padi terbanyak
        });

        // Init DataTables untuk Tabel Kecamatan
        $('#districtsTable').DataTable({
            language: {
                search: "Cari Kecamatan:",
                lengthMenu: "Tampilkan _MENU_ baris",
                info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ kecamatan",
                paginate: { next: "Berikutnya", previous: "Sebelumnya" }
            },
            pageLength: 10,
            order: [[6, 'desc']]
        });

        // Penyesuaian Kolom DataTable saat Tab Berubah
        $('a[data-toggle="pill"]').on('shown.bs.tab', function (e) {
            $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
        });

        // Event Cascading Dropdown Kecamatan -> Desa
        $('#selectDistrict').on('change', function() {
            const dist = $(this).val();
            const $desa = $('#selectDesa');
            $desa.empty().append('<option value="">Semua Desa</option>');

            if (!dist) {
                $desa.prop('disabled', true);
                return;
            }

            $desa.prop('disabled', false);
            $.getJSON(`{{ route('dashboard.crop-distribution.subdistricts') }}?district=${encodeURIComponent(dist)}`, function(res) {
                if (res.success && res.subdistricts) {
                    res.subdistricts.forEach(function(s) {
                        $desa.append(`<option value="${s.name}">${s.name}</option>`);
                    });
                }
            });
        });

        // Inisialisasi Peta Leaflet
        initCropMap();

        // Inisialisasi Chart.js Tren Multitahun
        initTrendChart();

        // Inisialisasi Chart.js Spektral Fenologi
        initPhenologyChart();
    });

    /**
     * Helper untuk drill-down cepat dari klik tombol popup peta kecamatan
     */
    window.drillDownToDistrict = function(districtName) {
        $('#selectDistrict').val(districtName);
        $('#selectDesa').val('');
        $('#filterForm').submit();
    };

    /**
     * Helper untuk fokus zoom ke desa spesifik dari tabel
     */
    window.focusVillage = function(subId, lat, lng) {
        $('html, body').animate({
            scrollTop: $('#mapCropDistribution').offset().top - 90
        }, 400);

        if (lat && lng && lat !== -8.35) {
            map.setView([lat, lng], 13);
        }

        if (villageLayers[subId]) {
            setTimeout(function() {
                villageLayers[subId].openPopup();
            }, 450);
        }
    };

    /**
     * Inisialisasi Peta Spasial Sebaran Komoditas (Leaflet)
     */
    function initCropMap() {
        map = L.map('mapCropDistribution', {
            center: [-8.35, 114.25],
            zoom: 10,
            zoomControl: true,
            fullscreenControl: true
        });

        // Base Layer OpenStreetMap (Standar SINORMATANI tanpa API key)
        osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
        }).addTo(map);

        // Base Layer Citra Satelit Esri (High-Res World Imagery)
        satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
        });

        // Layer Switcher Control
        layerControl = L.control.layers({
            "🗺️ Peta Standar (OSM)": osmLayer,
            "🛰️ Citra Satelit (Esri)": satelliteLayer
        }, {}, { position: 'topright' }).addTo(map);

        // Live Tracker Koordinat Kursor di Peta
        map.on('mousemove', function(e) {
            $('#lblCursorCoords').text(e.latlng.lat.toFixed(6) + ', ' + e.latlng.lng.toFixed(6));
        });

        // Sync tombol toggle saat layer overlay diaktifkan/dinonaktifkan via control Leaflet
        map.on('overlayadd', function(e) {
            if (e.layer === nonLp2bLayer) updateNonLp2bButton(true);
        });
        map.on('overlayremove', function(e) {
            if (e.layer === nonLp2bLayer) updateNonLp2bButton(false);
        });

        // Sync nilai pilihan engine di box putih (popup) saat dibuka di peta
        map.on('popupopen', function() {
            const popupSelect = $('#popupEngineSelect');
            if (popupSelect.length) {
                popupSelect.val(currentEngineMode);
            }
        });

        // Ambil Data GeoJSON Choropleth Sentinel-2
        loadGeojsonLayer();

        // Tambahkan Legend ke Peta
        addLegendControl();

        // Inisialisasi Tool Geoman untuk Digitasi Poligon Lahan Mandiri
        initGeomanDigitization();
    }

    function toggleNonLp2bLayer() {
        if (!nonLp2bLayer) {
            loadNonLp2bLayer(true);
        } else {
            if (map.hasLayer(nonLp2bLayer)) {
                map.removeLayer(nonLp2bLayer);
                updateNonLp2bButton(false);
            } else {
                map.addLayer(nonLp2bLayer);
                updateNonLp2bButton(true);
            }
        }
    }

    function updateNonLp2bButton(active) {
        const btn = $('#btnToggleNonLp2b');
        const lbl = $('#lblToggleNonLp2b');
        if (active) {
            btn.removeClass('btn-outline-warning text-dark').addClass('btn-warning text-dark font-weight-bold');
            lbl.html('<i class="fas fa-check-circle mr-1"></i> Layer Non-LP2B (Aktif)');
        } else {
            btn.removeClass('btn-warning text-dark font-weight-bold').addClass('btn-outline-warning text-dark');
            lbl.html('Layer Non-LP2B');
        }
    }

    function loadNonLp2bLayer(autoShow = false) {
        const url = `{{ route('dashboard.crop-distribution.non-lp2b-geojson') }}?district=${encodeURIComponent(currentDistrict)}`;
        $('#lblToggleNonLp2b').html('<i class="fas fa-spinner fa-spin mr-1"></i> Memuat Poligon...');

        $.getJSON(url, function(data) {
            if (nonLp2bLayer) {
                if (layerControl) layerControl.removeLayer(nonLp2bLayer);
                map.removeLayer(nonLp2bLayer);
            }

            nonLp2bLayer = L.geoJSON(data, {
                style: function(feature) {
                    const p = feature.properties || {};
                    return {
                        fillColor: p.fillColor || '#f59e0b',
                        weight: p.weight || (p.is_detail_parcel ? 1.5 : 2),
                        opacity: 1,
                        color: p.strokeColor || '#b45309',
                        fillOpacity: p.fillOpacity || 0.65
                    };
                },
                onEachFeature: function(feature, layer) {
                    const p = feature.properties || {};
                    let popup = '';

                    if (p.is_detail_parcel) {
                        const badgeClass = p.tingkat_kerentanan === 'SANGAT TINGGI' ? 'badge-danger' : 
                                          (p.tingkat_kerentanan === 'TINGGI' ? 'badge-warning' : 'badge-info');
                        popup = `
                            <div style="font-family: inherit; font-size: 12px; min-width: 250px; padding: 2px;">
                                <div style="font-weight: 800; font-size: 13px; color: #b45309; border-bottom: 2px solid #f59e0b; padding-bottom: 4px; margin-bottom: 6px;">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> ${p.kategori_label || 'Lahan Semusim Non-LP2B'}
                                </div>
                                <div style="margin-bottom: 4px;">
                                    <strong>Lokasi:</strong> Desa ${p.DESA || '-'}, Kec. ${p.KECAMATAN || '-'}
                                </div>
                                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 6px 8px; margin-bottom: 6px;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 2px;">
                                        <span>📏 Luas Bidang:</span> <strong>${(p.luas_ha || 0).toLocaleString('id-ID')} Ha</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 2px;">
                                        <span>🌾 Komoditas Dominan:</span> <strong>${p.komoditas_dominan || 'Hortikultura / Palawija'}</strong>
                                    </div>
                                </div>
                                <div style="font-size: 11px; margin-bottom: 4px;">
                                    <strong>Kerentanan Alih Fungsi:</strong> 
                                    <span class="badge ${badgeClass} font-weight-bold ml-1">${p.tingkat_kerentanan || 'SEDANG'}</span>
                                </div>
                                <div style="font-size: 10.5px; color: #64748b; font-style: italic;">
                                    <i class="fas fa-info-circle mr-1"></i> ${p.faktor_kerentanan || '-'}
                                </div>
                            </div>
                        `;
                    } else {
                        const badgeClass = p.tingkat_kerentanan_dominan === 'TINGGI' ? 'badge-danger' : 
                                          (p.tingkat_kerentanan_dominan === 'SEDANG' ? 'badge-warning' : 'badge-success');
                        popup = `
                            <div style="font-family: inherit; font-size: 12px; min-width: 260px; padding: 2px;">
                                <div style="font-weight: 800; font-size: 13.5px; color: #b45309; border-bottom: 2px solid #f59e0b; padding-bottom: 4px; margin-bottom: 6px;">
                                    <i class="fas fa-landmark mr-1"></i> Desa ${p.DESA}
                                    <span class="badge badge-light border text-muted ml-1" style="font-size: 10px;">Kec. ${p.KECAMATAN}</span>
                                </div>
                                <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; padding: 6px 8px; margin-bottom: 6px;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 2px;">
                                        <span>⚠️ Total Non-LP2B:</span> <strong>${(p.total_luas_non_lp2b || 0).toLocaleString('id-ID')} Ha</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 2px; font-size: 11px; color: #475569;">
                                        <span>&bull; Sawah Non-LP2B:</span> <strong>${(p.luas_sawah_non_lp2b || 0).toLocaleString('id-ID')} Ha</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 2px; font-size: 11px; color: #475569;">
                                        <span>&bull; LCP2B (Cadangan):</span> <strong>${(p.luas_lcp2b || 0).toLocaleString('id-ID')} Ha</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 2px; font-size: 11px; color: #475569;">
                                        <span>&bull; Ladang / Tegalan:</span> <strong>${(p.luas_ladang_tegalan || 0).toLocaleString('id-ID')} Ha</strong>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; font-size: 11px; color: #475569;">
                                        <span>&bull; Total Bidang Fisik:</span> <strong>${(p.total_bidang_non_lp2b || 0).toLocaleString('id-ID')} bidang</strong>
                                    </div>
                                </div>
                                <div style="font-size: 11px; margin-bottom: 4px;">
                                    <strong>Kerentanan Dominan:</strong> 
                                    <span class="badge ${badgeClass} font-weight-bold ml-1">${p.tingkat_kerentanan_dominan}</span>
                                    <span class="text-muted ml-1">(${p.persentase_non_lp2b}% dari total)</span>
                                </div>
                                <div style="font-size: 11px; margin-bottom: 6px;">
                                    <strong>Komoditas Utama:</strong> <span class="text-secondary font-weight-bold">${p.komoditas_utama || '-'}</span>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-warning text-dark btn-block font-weight-bold py-1 shadow-sm" onclick="drillDownToDistrict('${p.KECAMATAN}')">
                                    <i class="fas fa-search-plus mr-1"></i> Lihat Bidang Detail Kec. ${p.KECAMATAN}
                                </button>
                            </div>
                        `;
                    }

                    layer.bindPopup(popup, { maxWidth: 300 });

                    layer.on({
                        mouseover: function(e) {
                            layer.setStyle({ weight: 3, color: '#b45309', fillOpacity: 0.9 });
                            if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) {
                                layer.bringToFront();
                            }
                        },
                        mouseout: function(e) {
                            nonLp2bLayer.resetStyle(layer);
                        }
                    });
                }
            });

            if (layerControl) {
                layerControl.addOverlay(nonLp2bLayer, "⚠️ Lahan Semusim Non-LP2B (46.235 Ha)");
            }

            if (autoShow) {
                nonLp2bLayer.addTo(map);
                updateNonLp2bButton(true);
            } else {
                updateNonLp2bButton(false);
            }
        }).fail(function() {
            $('#lblToggleNonLp2b').text('Layer Non-LP2B (Gagal)');
            setTimeout(function() { updateNonLp2bButton(false); }, 2000);
        });
    }

    function loadGeojsonLayer() {
        const url = `{{ route('dashboard.crop-distribution.geojson') }}?year=${currentYear}&season=${currentSeason}&category=${encodeURIComponent(currentCategory)}&district=${encodeURIComponent(currentDistrict)}&desa=${encodeURIComponent(currentDesa)}`;

        $.getJSON(url, function(data) {
            if (geojsonLayer) {
                if (layerControl) layerControl.removeLayer(geojsonLayer);
                map.removeLayer(geojsonLayer);
            }
            villageLayers = {};

            geojsonLayer = L.geoJSON(data, {
                style: function(feature) {
                    const props = feature.properties || {};
                    return {
                        fillColor: props.fillColor || '#10b981',
                        weight: props.weight || (data.is_drill_down ? 2 : 1.2),
                        opacity: 1,
                        color: props.strokeColor || '#ffffff',
                        fillOpacity: props.fillOpacity || 0.68
                    };
                },
                onEachFeature: function(feature, layer) {
                    const p = feature.properties || {};
                    const a = p.analysis || {};
                    const subId = p.subdistrict_id;
                    const kName = p.KECAMATAN || p.kecamatan || 'Kecamatan';
                    const vName = p.DESA || p.desa || '';

                    if (subId) {
                        villageLayers[subId] = layer;
                    }

                    let domIcon = a.dominant && a.dominant.icon ? a.dominant.icon : 'fa-seedling';
                    let domColor = a.dominant && a.dominant.color ? a.dominant.color : '#10b981';
                    let domName = a.dominant && a.dominant.name ? a.dominant.name : 'Padi Sawah';

                    let titleHtml = `
                        <div style="font-weight: 800; font-size: 13.5px; color: #0f172a; border-bottom: 2px solid #0284c7; padding-bottom: 4px; margin-bottom: 8px;">
                            <i class="fas fa-landmark text-primary mr-1"></i> Desa ${vName}
                            <span class="badge badge-light border text-muted ml-1" style="font-size: 10px; font-weight: 600;">Kec. ${kName}</span>
                        </div>
                    `;

                    let popupContent = `
                        <div style="font-family: inherit; font-size: 12px; min-width: 240px; padding: 2px;">
                            ${titleHtml}
                            <div style="margin-bottom: 5px;">
                                <strong>Dominan:</strong> 
                                <span class="badge font-weight-bold px-2 py-1 ml-1" style="background-color: ${domColor}20; color: ${domColor};">
                                    <i class="fas ${domIcon} mr-1"></i> ${domName}
                                </span>
                            </div>
                            <div style="margin-bottom: 6px;">
                                <strong>Horti Unggulan:</strong> <span class="text-secondary font-weight-bold">${a.horti_utama || '-'}</span>
                            </div>
                            <div style="background: #f8fafc; border-radius: 6px; padding: 6px 8px; margin-bottom: 6px; border: 1px solid #e2e8f0;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 2px;">
                                    <span>🌾 Luas Padi:</span> <strong>${(a.luas_padi_ha || 0).toLocaleString('id-ID')} Ha</strong> <span class="text-muted">(${a.padi_pct || 0}%)</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 2px;">
                                    <span>🌶️ Luas Horti:</span> <strong>${(a.luas_horti_ha || 0).toLocaleString('id-ID')} Ha</strong> <span class="text-muted">(${a.horti_pct || 0}%)</span>
                                </div>
                                <div style="display: flex; justify-content: space-between;">
                                    <span>🌽 Luas Palawija:</span> <strong>${(a.luas_palawija_ha || 0).toLocaleString('id-ID')} Ha</strong> <span class="text-muted">(${a.palawija_pct || 0}%)</span>
                                </div>
                            </div>
                            <div style="font-size: 11px; color: #475569; margin-bottom: 8px; line-height: 1.5;">
                                <div><strong>Mean NDVI:</strong> ${a.mean_ndvi || 0} &bull; <strong>LSWI:</strong> ${a.mean_lswi || 0}</div>
                                <div><strong>Genangan Air:</strong> ${a.flooding_detected ? '<span class="text-success font-weight-bold">✅ Terdeteksi (Padi)</span>' : '<span class="text-muted">❌ Kering/Mulsa (Horti)</span>'}</div>
                                <div><strong>Estimasi Petani:</strong> ${(a.estimasi_petani || 0).toLocaleString('id-ID')} orang</div>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-primary btn-block font-weight-bold py-1 shadow-sm" onclick="drillDownToDistrict('${kName}')">
                                <i class="fas fa-filter mr-1"></i> Filter Semua Desa di Kec. ${kName}
                            </button>
                        </div>
                    `;

                    layer.bindPopup(popupContent, { maxWidth: 280 });

                    layer.on({
                        mouseover: function(e) {
                            layer.setStyle({
                                weight: 3,
                                color: '#0f172a',
                                fillOpacity: 0.88
                            });
                            if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) {
                                layer.bringToFront();
                            }
                        },
                        mouseout: function(e) {
                            geojsonLayer.resetStyle(layer);
                        }
                    });
                }
            }).addTo(map);

            if (layerControl) {
                layerControl.addOverlay(geojsonLayer, "🌿 Komoditas Sentinel-2 (Desa)");
            }

            if (geojsonLayer.getLayers().length > 0) {
                try {
                    map.fitBounds(geojsonLayer.getBounds(), { padding: [25, 25] });
                } catch(e) {}
            }
        });
    }

    function addLegendControl() {
        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = function() {
            const div = L.DomUtil.create('div', 'leaflet-crop-legend');
            div.innerHTML = `
                <div style="font-weight: 800; margin-bottom: 6px; color: #1e293b; font-size: 12px;">Legenda Komoditas</div>
                <div><i style="background: #10b981;"></i> Sentra Padi Sawah</div>
                <div><i style="background: #ef4444;"></i> Sentra Hortikultura (Cabai/Bawang)</div>
                <div><i style="background: #f59e0b;"></i> Sentra Palawija (Jagung/Kedelai)</div>
                <div style="margin-top: 6px; font-weight: 800; color: #b45309; font-size: 11px; border-top: 1px dashed #cbd5e1; padding-top: 5px;">
                    ⚠️ Lahan Semusim Non-LP2B
                </div>
                <div><i style="background: #ef4444;"></i> Kerentanan Tinggi (Desa)</div>
                <div><i style="background: #f59e0b;"></i> Sawah Non-LP2B / Kerentanan Sedang</div>
                <div><i style="background: #ea580c;"></i> LCP2B (Cadangan Pangan)</div>
                <div><i style="background: #a855f7;"></i> Ladang/Tegalan Semusim (BIG)</div>
                <div style="margin-top: 6px; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 4px;">
                    Sentinel-2 MSI 10m &bull; 217 Desa Banyuwangi
                </div>
            `;
            return div;
        };
        legend.addTo(map);
    }

    function resetMapView() {
        if (geojsonLayer) {
            map.fitBounds(geojsonLayer.getBounds(), { padding: [20, 20] });
        } else {
            map.setView([-8.35, 114.25], 10);
        }
    }

    /**
     * Inisialisasi Grafik Tren Multitahun (2020 s/d 2026)
     */
    function initTrendChart() {
        const ctx = document.getElementById('trendChart').getContext('2d');
        const labels = yearlyTrendsData.map(d => d.year);
        const padiData = yearlyTrendsData.map(d => d.padi_ha);
        const hortiData = yearlyTrendsData.map(d => d.horti_ha);
        const palaData = yearlyTrendsData.map(d => d.palawija_ha);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Padi Sawah (Ha)',
                        backgroundColor: '#10b981',
                        data: padiData
                    },
                    {
                        label: 'Hortikultura (Ha)',
                        backgroundColor: '#ef4444',
                        data: hortiData
                    },
                    {
                        label: 'Palawija (Ha)',
                        backgroundColor: '#f59e0b',
                        data: palaData
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'top',
                    labels: { boxWidth: 12, fontSize: 10 }
                },
                scales: {
                    xAxes: [{
                        stacked: true,
                        gridLines: { display: false }
                    }],
                    yAxes: [{
                        stacked: true,
                        ticks: {
                            callback: function(v) { return (v / 1000) + 'k'; }
                        }
                    }]
                }
            }
        });
    }

    /**
     * Inisialisasi Grafik Spektral Fenologi 12 Bulan
     */
    function initPhenologyChart() {
        const ctx = document.getElementById('phenologyChart').getContext('2d');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: phenologyData.months,
                datasets: [
                    {
                        label: 'NDVI Padi Sawah',
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.05)',
                        borderWidth: 2,
                        pointRadius: 2,
                        data: phenologyData.padi.ndvi
                    },
                    {
                        label: 'LSWI Padi (Genangan Air)',
                        borderColor: '#0284c7',
                        borderDash: [5, 5],
                        borderWidth: 2,
                        fill: false,
                        pointRadius: 2,
                        data: phenologyData.padi.lswi
                    },
                    {
                        label: 'NDVI Hortikultura (Cabai)',
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.05)',
                        borderWidth: 2,
                        pointRadius: 2,
                        data: phenologyData.hortikultura.ndvi
                    },
                    {
                        label: 'LSWI Hortikultura (Kering)',
                        borderColor: '#f59e0b',
                        borderDash: [3, 3],
                        borderWidth: 1.5,
                        fill: false,
                        pointRadius: 2,
                        data: phenologyData.hortikultura.lswi
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'top',
                    labels: { boxWidth: 10, fontSize: 9 }
                },
                scales: {
                    xAxes: [{ gridLines: { display: false } }],
                    yAxes: [{
                        ticks: { min: 0.0, max: 1.0, stepSize: 0.2 }
                    }]
                }
            }
        });
    }

    /* ═══════════════════════════════════════════════════════════════════
       DIGITASI POLIGON LAHAN, JUMP KOORDINAT & API SATELIT COPERNICUS CDSE
       ═══════════════════════════════════════════════════════════════════ */
    let drawnParcelLayer = null;
    let currentPolygonGeoJson = null;
    let currentParcelAnalysisData = null;
    let parcelChartInstance = null;

    function initGeomanDigitization() {
        if (!map || !map.pm) return;

        map.pm.setLang('id');
        map.pm.setGlobalOptions({
            snappable: true,
            snapDistance: 20,
            allowSelfIntersection: false,
            templineStyle: { color: '#10b981', weight: 2 },
            hintlineStyle: { color: '#0284c7', dashArray: [5, 5] },
            pathOptions: {
                color: '#10b981',
                fillColor: '#10b981',
                fillOpacity: 0.35,
                weight: 2.5
            }
        });

        map.on('pm:create', function(e) {
            handlePolygonCreated(e.layer);
        });
    }

    /**
     * Otomatisasi Lingkungan Peta saat Digitasi:
     * - Sembunyikan layer poligon desa & Non-LP2B agar batas pematang sawah tidak tertutup
     * - Otomatis aktifkan Citra Satelit Esri (High-Res World Imagery)
     */
    function setDigitizeMapEnvironment(active) {
        if (active) {
            // 1. Simpan status & lepas layer penutup
            if (geojsonLayer && map.hasLayer(geojsonLayer)) {
                map.removeLayer(geojsonLayer);
                isOverlayHiddenForDigitize = true;
            }
            if (nonLp2bLayer && map.hasLayer(nonLp2bLayer)) {
                map.removeLayer(nonLp2bLayer);
                updateNonLp2bButton(false);
            }

            // 2. Otomatis beralih ke Citra Satelit Esri
            if (osmLayer && map.hasLayer(osmLayer)) {
                map.removeLayer(osmLayer);
            }
            if (satelliteLayer && !map.hasLayer(satelliteLayer)) {
                satelliteLayer.addTo(map);
            }

            // 3. Tampilkan tombol intip layer
            $('#btnToggleOverlays').removeClass('d-none btn-info text-white').addClass('btn-outline-info');
            $('#lblToggleOverlays').text('Layer Ditutup');
        } else {
            // Kembalikan layer desa jika sebelumnya tertutup oleh mode gambar
            if (isOverlayHiddenForDigitize && geojsonLayer && !map.hasLayer(geojsonLayer)) {
                geojsonLayer.addTo(map);
                isOverlayHiddenForDigitize = false;
            }
            $('#btnToggleOverlays').addClass('d-none');
        }
    }

    /**
     * Tombol Toggle Intip Layer Desa / LP2B saat sedang menggambar
     */
    function toggleOverlayVisibility() {
        if (!geojsonLayer) return;
        if (map.hasLayer(geojsonLayer)) {
            map.removeLayer(geojsonLayer);
            if (nonLp2bLayer && map.hasLayer(nonLp2bLayer)) map.removeLayer(nonLp2bLayer);
            $('#btnToggleOverlays').removeClass('btn-info text-white').addClass('btn-outline-info');
            $('#lblToggleOverlays').text('Layer Ditutup');
        } else {
            geojsonLayer.addTo(map);
            $('#btnToggleOverlays').removeClass('btn-outline-info').addClass('btn-info text-white');
            $('#lblToggleOverlays').text('Layer Tampil');
        }
    }

    /**
     * Mulai / Batal Mode Digitasi Lahan
     */
    function toggleDrawPolygon() {
        if (!map || !map.pm) {
            alert('Engine peta sedang memuat, silakan tunggu sebentar.');
            return;
        }

        if (map.pm.globalDrawModeEnabled()) {
            map.pm.disableDraw();
            $('#lblBtnDraw').text('Digitasi Lahan Saya');
            $('#btnToggleDraw').removeClass('btn-secondary').addClass('btn-primary');
            $('#digitizeNotice').addClass('d-none');
            setDigitizeMapEnvironment(false);
        } else {
            if (drawnParcelLayer) {
                map.removeLayer(drawnParcelLayer);
                drawnParcelLayer = null;
                currentPolygonGeoJson = null;
            }

            // Aktifkan lingkungan citra satelit tanpa layer penutup
            setDigitizeMapEnvironment(true);

            map.pm.enableDraw('Polygon');
            $('#lblBtnDraw').text('Batal Gambar');
            $('#btnToggleDraw').removeClass('btn-primary').addClass('btn-secondary');
            $('#digitizeNotice').removeClass('d-none');
        }
    }

    /**
     * Hapus Poligon Tergambar & Reset Kontrol
     */
    function clearDrawnPolygon() {
        if (drawnParcelLayer) {
            if (drawnParcelLayer.pm && drawnParcelLayer.pm.enabled()) {
                drawnParcelLayer.pm.disable();
            }
            map.removeLayer(drawnParcelLayer);
            drawnParcelLayer = null;
        }
        currentPolygonGeoJson = null;
        currentParcelAnalysisData = null;

        if (map.pm && map.pm.globalDrawModeEnabled()) {
            map.pm.disableDraw();
        }

        $('#lblBtnDraw').text('Digitasi Lahan Saya');
        $('#btnToggleDraw').removeClass('btn-secondary btn-outline-primary').addClass('btn-primary');
        $('#btnToggleEdit').addClass('d-none');
        $('#btnToggleOverlays').addClass('d-none');
        $('#btnClearDraw').addClass('d-none');
        $('#groupRunAnalysis').addClass('d-none');
        $('#btnRunAnalysis').addClass('d-none');
        $('#badgeDrawnArea').addClass('d-none');
        $('#digitizeNotice').addClass('d-none');

        setDigitizeMapEnvironment(false);
    }

    /**
     * Event saat Poligon Berhasil Dibuat
     */
    function handlePolygonCreated(layer) {
        if (drawnParcelLayer) {
            map.removeLayer(drawnParcelLayer);
        }
        drawnParcelLayer = layer;
        currentPolygonGeoJson = layer.toGeoJSON();

        // 1. Langsung Aktifkan Mode Edit / Geser Titik agar pengguna bisa fleksibel menyesuaikan pematang
        drawnParcelLayer.pm.enable({
            allowSelfIntersection: false,
            preventMarkerRemoval: false
        });

        $('#lblBtnDraw').text('Gambar Ulang');
        $('#btnToggleDraw').removeClass('btn-secondary btn-primary').addClass('btn-outline-primary');
        $('#btnToggleEdit').removeClass('d-none btn-outline-warning').addClass('btn-warning text-dark font-weight-bold');
        $('#lblBtnEdit').text('Selesai Geser');
        $('#btnClearDraw').removeClass('d-none');
        $('#groupRunAnalysis').removeClass('d-none');
        $('#btnRunAnalysis').removeClass('d-none');
        $('#digitizeNotice').addClass('d-none');

        // Hitung luas dan perbarui popup
        updateDrawnPolygonDetails();

        // 2. Pasang Event Listener saat Titik Sudut Digeser / Diedit
        drawnParcelLayer.on('pm:edit pm:dragend pm:markerdragend pm:vertexadded pm:vertexremoved', function() {
            updateDrawnPolygonDetails();
        });
    }

    /**
     * Toggle Mode Geser / Edit Titik Sudut Poligon
     */
    function toggleEditVertices() {
        if (!drawnParcelLayer || !drawnParcelLayer.pm) return;

        if (drawnParcelLayer.pm.enabled()) {
            drawnParcelLayer.pm.disable();
            $('#btnToggleEdit').removeClass('btn-warning text-dark font-weight-bold').addClass('btn-outline-warning text-dark');
            $('#lblBtnEdit').text('Geser Titik');
        } else {
            drawnParcelLayer.pm.enable({
                allowSelfIntersection: false,
                preventMarkerRemoval: false
            });
            $('#btnToggleEdit').removeClass('btn-outline-warning text-dark').addClass('btn-warning text-dark font-weight-bold');
            $('#lblBtnEdit').text('Selesai Geser');
        }
    }

    /**
     * Perbarui Rincian Poligon (Luas, Koordinat, dan Konten Popup) saat Digambar / Digeser Titiknya
     */
    function updateDrawnPolygonDetails() {
        if (!drawnParcelLayer) return;

        currentPolygonGeoJson = drawnParcelLayer.toGeoJSON();
        const coords = currentPolygonGeoJson.geometry ? currentPolygonGeoJson.geometry.coordinates[0] : [];
        if (!coords || coords.length < 3) return;

        const areaM2 = calculateClientPolygonArea(coords);
        const areaHa = (areaM2 / 10000).toFixed(3);

        // Hitung centroid titik
        let sumLat = 0, sumLng = 0;
        coords.forEach(pt => { sumLng += pt[0]; sumLat += pt[1]; });
        const cLat = (sumLat / coords.length).toFixed(6);
        const cLng = (sumLng / coords.length).toFixed(6);

        $('#lblDrawnArea').text(`${areaHa} Ha (${Math.round(areaM2).toLocaleString('id-ID')} m²)`);
        $('#badgeDrawnArea').removeClass('d-none');
        $('#cdseErrorBanner').addClass('d-none');

        const isAreaTooLarge = (areaM2 / 10000) > 1000;
        const areaWarningHtml = isAreaTooLarge
            ? `<div style="font-size: 10.5px; color: #991b1b; margin-bottom: 6px; background: #fef2f2; padding: 4px 6px; border-radius: 4px; border: 1px solid #fecaca;">
                    <i class="fas fa-exclamation-triangle mr-1"></i> <strong>Luas &gt; 1.000 Ha:</strong> Terlalu besar untuk kueri Live Satelit petak. Perkecil batas poligon.
               </div>`
            : '';

        // Bind popup informatif pada poligon yang digambar
        const isLive = (currentEngineMode === 'live');
        drawnParcelLayer.bindPopup(`
            <div style="font-size: 12px; font-family: inherit; min-width: 255px; max-width: 290px;">
                <div style="font-weight: 800; color: #064e3b; margin-bottom: 4px; border-bottom: 2px solid #10b981; padding-bottom: 3px; display: flex; justify-content: space-between; align-items: center;">
                    <span><i class="fas fa-draw-polygon mr-1"></i> Poligon Lahan Terpilih</span>
                </div>
                <div style="margin-bottom: 3px;">
                    <strong>Luas:</strong> <span class="${isAreaTooLarge ? 'text-danger' : 'text-success'} font-weight-bold">${areaHa} Ha</span> (${Math.round(areaM2).toLocaleString('id-ID')} m²)
                </div>
                <div style="font-size: 11px; color: #64748b; margin-bottom: 6px;">
                    <strong>Centroid:</strong> ${cLat}, ${cLng}
                </div>
                ${areaWarningHtml}

                <!-- Pilihan Engine Satelit di Box Putih (Popup) -->
                <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 7px; padding: 6px 8px; margin-bottom: 8px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                        <span style="font-size: 10px; font-weight: 700; color: #475569; text-transform: uppercase;">
                            <i class="fas fa-satellite mr-1 text-primary"></i> Pilihan Engine:
                        </span>
                        <span class="badge ${isLive ? 'badge-primary' : 'badge-success'}" id="popupEngineBadge" style="font-size: 9px; padding: 2px 5px;">
                            ${isLive ? '🛰️ Live CDSE' : '⚡ Database (Cepat)'}
                        </span>
                    </div>
                    <select class="custom-select custom-select-sm font-weight-bold text-dark shadow-sm" id="popupEngineSelect" onchange="setEngineMode(this.value)" style="font-size: 11px; height: 30px; border-color: #94a3b8; cursor: pointer; background-color: #ffffff;">
                        <option value="default" ${!isLive ? 'selected' : ''}>⚡ Database 33k Bidang (Instan &lt;0.1s)</option>
                        <option value="live" ${isLive ? 'selected' : ''}>🛰️ Live Satelit Copernicus CDSE (~2-4s)</option>
                    </select>
                </div>

                <div style="font-size: 10.5px; color: #b45309; margin-bottom: 6px; background: #fffbeb; padding: 3px 6px; border-radius: 4px; border: 1px solid #fef08a;">
                    <i class="fas fa-arrows-alt mr-1"></i> Titik sudut aktif: klik &amp; tarik untuk menyesuaikan batas pematang.
                </div>
                <button type="button" class="btn btn-xs ${isLive ? 'btn-primary' : 'btn-success'} btn-block font-weight-bold shadow-sm pulse-btn" id="popupBtnRunAnalysis" onclick="executeParcelAnalysis()">
                    <i class="fas ${isLive ? 'fa-satellite' : 'fa-search-location'} mr-1" id="popupIconRun"></i> 
                    <span id="popupLblRun">${isLive ? 'Analisis Live Satelit CDSE' : 'Cek Riwayat Satelit'}</span>
                </button>
            </div>
        `);
    }

    function calculateClientPolygonArea(ring) {
        if (!ring || ring.length < 3) return 0;
        let area = 0;
        const radius = 6378137;
        for (let i = 0; i < ring.length - 1; i++) {
            const p1 = ring[i];
            const p2 = ring[i + 1];
            area += (p2[0] - p1[0]) * (Math.PI / 180) * (2 + Math.sin(p1[1] * Math.PI / 180) + Math.sin(p2[1] * Math.PI / 180));
        }
        return Math.abs(area * radius * radius / 2.0);
    }

    // Inisialisasi Smart Coordinate Input pada Jump Bar Sebaran Tanaman
    $(document).ready(function() {
        if (typeof SinormaCoordHelper !== 'undefined' && $('#cropJumpSmartCoordContainer').length) {
            window.cropJumpSmartWidget = SinormaCoordHelper.mountSmartCoordInput({
                container: '#cropJumpSmartCoordContainer',
                coordInput: '#inputJumpCoords',
                pasteScopeSelector: '#jumpCoordinateBar',
                autoActionOnPaste: true,
                apiEndpoint: "{{ url('/api/coordinate/resolve-link') }}",
                onCoordinateChange: function (coordStr, result, triggerAction) {
                    if (triggerAction) {
                        jumpToCoordinate(coordStr);
                    }
                }
            });
        }
        $('#inputJumpCoords').on('keydown', function(e) {
            if (e.key === 'Enter' && !e.isComposing) {
                e.preventDefault();
                jumpToCoordinate();
            }
        });
    });

    /**
     * Tampilkan / Sembunyikan Kotak Input Jump to Koordinat
     */
    function toggleJumpBar() {
        const bar = $('#jumpCoordinateBar');
        bar.toggleClass('d-none');
        if (!bar.hasClass('d-none')) {
            $('#inputJumpCoords').focus();
        }
    }

    /**
     * Lompat Langsung ke Titik Koordinat Sawah & Otomatis Aktifkan Citra Satelit
     */
    async function jumpToCoordinate(customCoords = null) {
        let raw = customCoords || $('#inputJumpCoords').val();
        if (!raw || !String(raw).trim()) {
            alert('Silakan masukkan koordinat, DMS, UTM, link Shareloc WA, atau pilih foto GPS terlebih dahulu.');
            return;
        }

        let lat = null;
        let lng = null;

        if (typeof SinormaCoordHelper !== 'undefined') {
            try {
                const parsed = await SinormaCoordHelper.parseCoordinateAsync(String(raw).trim(), "{{ url('/api/coordinate/resolve-link') }}");
                if (parsed && typeof parsed.lat === 'number' && typeof parsed.lng === 'number') {
                    lat = parsed.lat;
                    lng = parsed.lng;
                    $('#inputJumpCoords').val(SinormaCoordHelper.formatCoordString(lat, lng));
                }
            } catch (err) {
                alert(err.message || 'Gagal membaca koordinat atau tautan Google Maps.');
                return;
            }
        }

        if (lat === null || lng === null) {
            let cleaned = String(raw).trim().replace(/[;]/g, ',');
            const parts = cleaned.split(/[\s,]+/).filter(Boolean);

            if (parts.length < 2) {
                alert('Format koordinat tidak valid. Gunakan LatLng (-8.351234, 114.254123), DMS, UTM, atau link Shareloc WA.');
                return;
            }

            let val1 = parseFloat(parts[0]);
            let val2 = parseFloat(parts[1]);

            if (isNaN(val1) || isNaN(val2)) {
                alert('Nilai koordinat harus berupa angka valid.');
                return;
            }

            lat = val1;
            lng = val2;
            if (val1 > 100 && val2 < 0) {
                lng = val1;
                lat = val2;
            }
        }

        // 1. Otomatis beralih ke Citra Satelit Esri agar sawah langsung terlihat
        if (osmLayer && map.hasLayer(osmLayer)) map.removeLayer(osmLayer);
        if (satelliteLayer && !map.hasLayer(satelliteLayer)) satelliteLayer.addTo(map);

        // 2. Pindahkan view peta dengan zoom presisi detail level 17
        map.flyTo([lat, lng], 17, { duration: 1.2 });

        // 3. Pasang marker pin animasi di titik lokasi
        if (jumpMarker) {
            map.removeLayer(jumpMarker);
        }

        const pinIcon = L.divIcon({
            className: 'jump-pin-icon',
            html: `
                <div style="position: relative; text-align: center;">
                    <div style="width: 24px; height: 24px; background: #ef4444; border: 3px solid #ffffff; border-radius: 50%; box-shadow: 0 0 12px rgba(239,68,68,0.85); margin: 0 auto; animation: pulseAnimation 1.5s infinite;"></div>
                    <div style="background: rgba(15,23,42,0.88); color: #ffffff; padding: 2px 7px; border-radius: 4px; font-size: 10px; font-weight: bold; white-space: nowrap; margin-top: 3px; box-shadow: 0 2px 5px rgba(0,0,0,0.3);">
                        🎯 Lokasi Target
                    </div>
                </div>
            `,
            iconSize: [80, 50],
            iconAnchor: [40, 12]
        });

        jumpMarker = L.marker([lat, lng], { icon: pinIcon }).addTo(map);
        jumpMarker.bindPopup(`
            <div style="font-size: 12px; font-family: inherit; min-width: 220px;">
                <div style="font-weight: 800; color: #ef4444; margin-bottom: 4px; border-bottom: 2px solid #ef4444; padding-bottom: 2px;">
                    <i class="fas fa-crosshairs mr-1"></i> Titik Koordinat Sawah Target
                </div>
                <div><strong>Latitude:</strong> ${lat.toFixed(6)}</div>
                <div><strong>Longitude:</strong> ${lng.toFixed(6)}</div>
                <div class="mt-2 pt-2 border-top">
                    <button type="button" class="btn btn-xs btn-primary btn-block font-weight-bold shadow-sm" onclick="startDrawingFromJumpMarker()">
                        <i class="fas fa-pencil-alt mr-1"></i> Mulai Digitasi Lahan di Sini
                    </button>
                </div>
            </div>
        `).openPopup();

        $('#jumpCoordinateBar').addClass('d-none');
    }

    function startDrawingFromJumpMarker() {
        if (jumpMarker) {
            jumpMarker.closePopup();
        }
        toggleDrawPolygon();
    }

    /**
     * Pilih Engine Analisis Lahan (Split Button Dropdown)
     */
    let currentEngineMode = 'default';

    function setEngineMode(mode) {
        currentEngineMode = mode;
        const btnMain = $('#btnRunAnalysis');
        const btnDrop = $('#btnDropdownEngine');
        const iconRun = $('#iconRunAnalysis');
        const badgeStatus = $('#badgeEngineStatus');
        const optDefault = $('#optEngineDefault');
        const optLive = $('#optEngineLive');
        const iconDefault = $('#iconOptDefault');
        const iconLive = $('#iconOptLive');

        // Komponen di Box Putih (Leaflet Popup)
        const popupSelect = $('#popupEngineSelect');
        const popupBadge = $('#popupEngineBadge');
        const popupBtn = $('#popupBtnRunAnalysis');
        const popupIcon = $('#popupIconRun');
        const popupLbl = $('#popupLblRun');

        if (popupSelect.length && popupSelect.val() !== mode) {
            popupSelect.val(mode);
        }

        if (mode === 'live') {
            btnMain.removeClass('btn-success').addClass('btn-primary');
            btnDrop.removeClass('btn-success').addClass('btn-primary');
            iconRun.removeClass('fa-search-location').addClass('fa-satellite');
            $('#lblRunAnalysis').text('Analisis Live Satelit CDSE');
            badgeStatus.html('🛰️ Live Sentinel-2').removeClass('badge-light text-dark').addClass('badge-primary text-white');

            optLive.addClass('active-live');
            iconLive.removeClass('text-muted').addClass('text-primary').html('<i class="fas fa-check-circle" style="font-size: 15px;"></i>');

            optDefault.removeClass('active-default');
            iconDefault.removeClass('text-success').addClass('text-muted').html('<i class="far fa-circle" style="font-size: 15px;"></i>');

            // Sinkronisasi ke Box Putih (Popup)
            if (popupBadge.length) popupBadge.text('🛰️ Live CDSE').removeClass('badge-success').addClass('badge-primary');
            if (popupBtn.length) popupBtn.removeClass('btn-success').addClass('btn-primary');
            if (popupIcon.length) popupIcon.removeClass('fa-search-location').addClass('fa-satellite');
            if (popupLbl.length) popupLbl.text('Analisis Live Satelit CDSE');
        } else {
            btnMain.removeClass('btn-primary').addClass('btn-success');
            btnDrop.removeClass('btn-primary').addClass('btn-success');
            iconRun.removeClass('fa-satellite').addClass('fa-search-location');
            $('#lblRunAnalysis').text('Analisis Riwayat Satelit');
            badgeStatus.html('⚡ Database Bidang (Default)').removeClass('badge-primary text-white').addClass('badge-light text-dark');

            optDefault.addClass('active-default');
            iconDefault.removeClass('text-muted').addClass('text-success').html('<i class="fas fa-check-circle" style="font-size: 15px;"></i>');

            optLive.removeClass('active-live');
            iconLive.removeClass('text-primary').addClass('text-muted').html('<i class="far fa-circle" style="font-size: 15px;"></i>');

            // Sinkronisasi ke Box Putih (Popup)
            if (popupBadge.length) popupBadge.text('⚡ Database (Cepat)').removeClass('badge-primary').addClass('badge-success');
            if (popupBtn.length) popupBtn.removeClass('btn-primary').addClass('btn-success');
            if (popupIcon.length) popupIcon.removeClass('fa-satellite').addClass('fa-search-location');
            if (popupLbl.length) popupLbl.text('Cek Riwayat Satelit');
        }
    }

    /**
     * Eksekusi Analisis Satelit
     */
    function executeParcelAnalysis(forceLiveOverride = null) {
        if (!currentPolygonGeoJson) {
            alert('Silakan gambar poligon petak lahan di peta terlebih dahulu.');
            return;
        }

        const forceLive = (forceLiveOverride !== null) ? forceLiveOverride : (currentEngineMode === 'live');
        const btnMain = $('#btnRunAnalysis');
        const btnDrop = $('#btnDropdownEngine');
        const originalText = (currentEngineMode === 'live') ? 'Analisis Live Satelit CDSE' : 'Analisis Riwayat Satelit';

        const popupBtn = $('#popupBtnRunAnalysis');
        const popupLbl = $('#popupLblRun');
        const originalPopupText = (currentEngineMode === 'live') ? 'Analisis Live Satelit CDSE' : 'Cek Riwayat Satelit';

        const loadingMsg = '<i class="fas fa-spinner fa-spin mr-1"></i> ' + (forceLive ? 'Kueri Satelit ESA...' : 'Mencocokkan Bidang...');
        $('#lblRunAnalysis').html(loadingMsg);
        btnMain.prop('disabled', true);
        btnDrop.prop('disabled', true);
        $('#cdseErrorBanner').addClass('d-none');

        if (popupLbl.length) {
            popupLbl.html(loadingMsg);
            popupBtn.prop('disabled', true);
        }

        $.ajax({
            url: "{{ route('dashboard.crop-distribution.analyze-parcel') }}",
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: {
                polygon: currentPolygonGeoJson,
                force_live: forceLive
            },
            success: function(res) {
                $('#lblRunAnalysis').text(originalText);
                btnMain.prop('disabled', false);
                btnDrop.prop('disabled', false);

                if (popupLbl.length) {
                    popupLbl.text(originalPopupText);
                    popupBtn.prop('disabled', false);
                }

                if (res.success && res.data) {
                    $('#cdseErrorBanner').addClass('d-none');
                    currentParcelAnalysisData = res.data;
                    showParcelAnalysisModal(res);
                } else {
                    showCdseErrorBanner(res.message || 'Gagal memproses analisis spektral satelit.', res.can_fallback_database);
                }
            },
            error: function(xhr) {
                $('#lblRunAnalysis').text(originalText);
                btnMain.prop('disabled', false);
                btnDrop.prop('disabled', false);

                if (popupLbl.length) {
                    popupLbl.text(originalPopupText);
                    popupBtn.prop('disabled', false);
                }

                const resp = xhr.responseJSON || {};
                const msg = resp.message || 'Terjadi gangguan jaringan saat memanggil satelit Copernicus CDSE.';
                showCdseErrorBanner(msg, !!resp.can_fallback_database);
            }
        });
    }

    function showCdseErrorBanner(message, canFallbackToDb = false) {
        exitMapFullscreenIfActive();
        $('#cdseErrorMessage').text(message);
        if (canFallbackToDb) {
            $('#btnFallbackToDatabase').removeClass('d-none');
        } else {
            $('#btnFallbackToDatabase').addClass('d-none');
        }
        $('#cdseErrorBanner').removeClass('d-none');
        const el = document.getElementById('cdseErrorBanner');
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function fallbackToDatabaseMode() {
        $('#cdseErrorBanner').addClass('d-none');
        setEngineMode('default');
        executeParcelAnalysis(false);
    }

    // Cegah menu dropdown engine terpotong di tepi kiri/kanan saat wrapping toolbar
    $(document).on('show.bs.dropdown', '#groupRunAnalysis', function () {
        const btnGroup = $(this);
        const menu = btnGroup.find('.engine-dropdown-menu');
        const container = $('.map-box-container');
        if (!container.length) return;

        const offsetLeft = btnGroup.offset().left - container.offset().left;
        const containerWidth = container.width();

        // Jika jarak dari kiri + lebar menu (> 320px) melebihi lebar kontainer, rapatkan ke kanan
        if (offsetLeft + 325 > containerWidth) {
            menu.addClass('dropdown-menu-right').css({ left: 'auto', right: '0' });
        } else {
            // Bila ada di baris kedua / sisi kiri, buka ke kanan (left: 0) agar tidak terpotong tepi kiri
            menu.removeClass('dropdown-menu-right').css({ left: '0', right: 'auto' });
        }
    });

    function showParcelAnalysisModal(res) {
        const d = res.data;

        // 1. Badge Mode & Status
        const badge = $('#parcelSourceBadge');
        badge.removeClass('badge-success badge-primary badge-warning').addClass(res.badge_class || 'badge-success');
        badge.html(res.badge_text || '🟢 Terverifikasi');

        // 2. Metadata KPI
        const areaHa = (d.measured_area_ha || 0).toLocaleString('id-ID', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
        const areaM2 = Math.round(d.measured_area_m2 || 0).toLocaleString('id-ID');
        $('#resParcelAreaHa').text(areaHa + ' Ha');
        $('#resParcelAreaM2').text(areaM2 + ' m²');

        $('#resParcelLocation').text('Desa ' + (d.village_name || '-') + ', Kec. ' + (d.district_name || '-'));
        $('#resParcelCoords').text('Lat: ' + (d.centroid_lat || '-') + ', Lng: ' + (d.centroid_lng || '-'));

        $('#resParcelStatus').text(d.status_label || 'Lahan Pertanian');
        $('#resParcelKerentanan').text(d.kerentanan_label || '-');

        $('#resParcelIndices').html(`NDVI: <strong>${d.mean_recent_ndvi || 0}</strong> &bull; LSWI: <strong>${d.mean_recent_lswi || 0}</strong>`);
        if (d.flooding_detected) {
            $('#resParcelWaterSignal').html('<i class="fas fa-check-circle text-success"></i> Genangan Terdeteksi (Fase Sawah)');
        } else {
            $('#resParcelWaterSignal').html('<i class="fas fa-sun text-warning"></i> Bebas Genangan (Kering / Mulsa)');
        }

        // 2b. Freshness citra satelit & Panel Status Tanam Aktual
        const freshness = d.data_freshness || null;
        if (freshness && freshness.latest_date_formatted) {
            const staleBadge = freshness.is_cloud_stale
                ? `<span class="text-warning font-weight-bold"><i class="fas fa-cloud"></i> Tertutup awan ${freshness.days_ago} hr terakhir (citra terakhir: ${freshness.latest_date_formatted})</span>`
                : `<i class="fas fa-clock text-primary"></i> Citra bersih terakhir: <strong>${freshness.latest_date_formatted}</strong> (${freshness.days_ago} hr lalu)`;
            $('#resParcelFreshness').html(staleBadge);
        } else {
            $('#resParcelFreshness').html('<i class="fas fa-database"></i> Data profil historis wilayah');
        }

        const curr = d.current_crop_status || null;
        if (d.is_live_satellite && curr) {
            $('#panelCurrentCropLiveContent').removeClass('d-none');
            $('#panelCurrentCropDatabaseNotice').addClass('d-none');
            $('#resCurrentCropBadge').text(curr.confidence_badge || 'Observasi Live Sentinel-2').removeClass('badge-secondary').addClass('badge-info');
            $('#resCurrentCommodity').text(curr.detected_commodity || '-');
            $('#resCurrentRegionalRef').text(curr.regional_reference || '');
            $('#resCurrentPhase').text(curr.growth_phase || '-');
            $('#resCurrentCycleNotes').text(curr.cycle_notes || '');
            $('#resCurrentPlanting').text(curr.planting_date_label || '-');
            $('#resCurrentHarvest').text(curr.harvest_window_label || '-');
        } else {
            $('#panelCurrentCropLiveContent').addClass('d-none');
            $('#panelCurrentCropDatabaseNotice').removeClass('d-none');
            $('#resCurrentCropBadge').text('Mode Database Bidang (Statis)').removeClass('badge-info').addClass('badge-secondary');
        }

        if (freshness && freshness.total_observations) {
            $('#parcelChartTitle').html('<i class="fas fa-wave-square text-success mr-1"></i> Fluktuasi Spektral Deret Waktu 4 Tahun (NDVI vs LSWI)');
            $('#parcelHistoryTitle').html('<i class="fas fa-calendar-alt text-primary mr-1"></i> Matriks Riwayat Musim Tanam 4 Tahun ("Lahanku Tanam Apa")');
            $('#parcelChartSubtitle').html(`Resolusi ~${freshness.pixel_size_m || 10}m &bull; ${freshness.total_observations} observasi bebas awan (${freshness.first_date} s/d ${freshness.latest_date})`);
        } else {
            $('#parcelChartTitle').html('<i class="fas fa-wave-square text-success mr-1"></i> Fluktuasi Spektral Deret Waktu 5 Tahun (NDVI vs LSWI)');
            $('#parcelHistoryTitle').html('<i class="fas fa-calendar-alt text-primary mr-1"></i> Matriks Riwayat Musim Tanam 5 Tahun ("Lahanku Tanam Apa")');
            $('#parcelChartSubtitle').html('Resolusi 10m &bull; Model Sentinel-2 MSI');
        }

        // 3. Render Tabel Matriks 5 Tahun
        const tbody = $('#parcelHistoryTableBody');
        tbody.empty();

        const history = d.crop_history || [];
        if (history.length > 0) {
            history.forEach(function(h) {
                let badgeClass = 'badge-secondary';
                if (h.kategori === 'Padi Sawah') badgeClass = 'badge-success';
                else if (h.kategori === 'Hortikultura') badgeClass = 'badge-danger';
                else if (h.kategori === 'Palawija') badgeClass = 'badge-warning text-dark';

                const waterBadge = h.sinyal_genangan 
                    ? '<span class="badge badge-light border text-info ml-1" style="font-size: 9.5px;"><i class="fas fa-water"></i> Air</span>' 
                    : '';

                tbody.append(`
                    <tr>
                        <td class="text-center font-weight-bold">${h.tahun}</td>
                        <td><strong>${h.musim}</strong><br><span class="text-muted" style="font-size: 10px;">${h.periode}</span></td>
                        <td><span class="badge ${badgeClass} mr-1">${h.kategori}</span> <strong>${h.komoditi_terdeteksi}</strong></td>
                        <td class="text-center font-weight-bold text-success">${h.mean_ndvi}</td>
                        <td class="text-center font-weight-bold text-primary">${h.mean_lswi}</td>
                        <td>${h.pola_fenologi} ${waterBadge}</td>
                        <td class="text-center font-weight-bold">${h.confidence}%</td>
                    </tr>
                `);
            });
        } else {
            tbody.append('<tr><td colspan="7" class="text-center text-muted">Data riwayat tidak ditemukan.</td></tr>');
        }

        // 4. Pola Rotasi & Saran
        $('#resParcelRotation').html(d.rotation_pattern || '-');
        $('#resParcelAdvice').text(d.agronomic_recommendation || '-');

        // 5. Siapkan Data Form Print PDF
        $('#hiddenReportData').val(JSON.stringify(d));

        // 6. Render Chart.js Deret Waktu
        renderParcelChart(d.chart_timeline || []);

        // 7. Tampilkan Tombol Uji Ulang via Live Satelit jika hasil dari cache database
        if (res.mode === 'CACHE_BIDANG_FISIK') {
            $('#modalReanalyzeLiveBox').removeClass('d-none');
        } else {
            $('#modalReanalyzeLiveBox').addClass('d-none');
        }

        // 8. Tampilkan Peringatan Guardrail jika poligon berada di luar LP2B & Non-LP2B
        if (d.cadastre_warning || d.is_in_agricultural_cadastre === false) {
            $('#cadastreWarningBox').removeClass('d-none');
            $('#cadastreWarningText').html(d.cadastre_warning || 'Bidang berada di luar basis data 33.896 bidang fisik LP2B &amp; Non-LP2B Banyuwangi. Kemungkinan merupakan fasilitas umum (lapangan olahraga / sepak bola), pekarangan terbuka, atau padang rumput.');
        } else {
            $('#cadastreWarningBox').addClass('d-none');
        }

        // 9. Otomatis Keluar dari Mode Fullscreen / Maximize agar modal langsung tampil di depan tanpa perlu tekan Esc
        exitMapFullscreenIfActive();

        // Tampilkan Modal
        setTimeout(function() {
            $('#modalParcelAnalysis').modal('show');
        }, 120);
    }

    /**
     * Otomatis Keluar dari Mode Fullscreen / Maximize Peta saat Modal Analisis Dibuka
     */
    function exitMapFullscreenIfActive() {
        try {
            if (map && map.isFullscreen && map.isFullscreen()) {
                map.toggleFullscreen();
            } else if (document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement) {
                if (document.exitFullscreen) {
                    document.exitFullscreen();
                } else if (document.webkitExitFullscreen) {
                    document.webkitExitFullscreen();
                } else if (document.mozCancelFullScreen) {
                    document.mozCancelFullScreen();
                } else if (document.msExitFullscreen) {
                    document.msExitFullscreen();
                }
            }
        } catch (e) {
            console.warn('Fullscreen exit attempt:', e);
        }
    }

    function reanalyzeFromModalWithLiveCdse() {
        $('#modalParcelAnalysis').modal('hide');
        setEngineMode('live');
        setTimeout(function() {
            executeParcelAnalysis(true);
        }, 350);
    }

    function renderParcelChart(timeline) {
        const ctx = document.getElementById('parcelNdviChart').getContext('2d');
        if (parcelChartInstance) {
            parcelChartInstance.destroy();
        }

        const labels = timeline.map(t => t.date);
        const ndviData = timeline.map(t => t.ndvi);
        const lswiData = timeline.map(t => t.lswi);

        parcelChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'NDVI (Kehijauan Kanopi)',
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        borderWidth: 2,
                        fill: true,
                        pointRadius: 2,
                        data: ndviData
                    },
                    {
                        label: 'LSWI (Kadar Air/Genangan Lumpur)',
                        borderColor: '#0284c7',
                        borderDash: [4, 4],
                        borderWidth: 1.5,
                        fill: false,
                        pointRadius: 1.5,
                        data: lswiData
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    position: 'top',
                    labels: { boxWidth: 10, fontSize: 10 }
                },
                scales: {
                    xAxes: [{
                        gridLines: { display: false },
                        ticks: { maxTicksLimit: 12, fontSize: 10 }
                    }],
                    yAxes: [{
                        ticks: { min: 0.0, max: 1.0, stepSize: 0.2, fontSize: 10 }
                    }]
                }
            }
        });
    }
</script>
@endpush
