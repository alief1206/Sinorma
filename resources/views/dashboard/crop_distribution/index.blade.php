@extends('dashboard.template')
@section('title', 'Sebaran Komoditas Tanaman (NDVI & LSWI 2020 - 2026)')

@push('styles')
<style>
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
                <div id="mapCropDistribution"></div>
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

</div>
@endsection

@push('scripts')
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
        const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
        }).addTo(map);

        // Base Layer Citra Satelit Esri (High-Res World Imagery)
        const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
        });

        // Layer Switcher Control
        layerControl = L.control.layers({
            "🗺️ Peta Standar (OSM)": osm,
            "🛰️ Citra Satelit (Esri)": satellite
        }, {}, { position: 'topright' }).addTo(map);

        // Sync tombol toggle saat layer overlay diaktifkan/dinonaktifkan via control Leaflet
        map.on('overlayadd', function(e) {
            if (e.layer === nonLp2bLayer) updateNonLp2bButton(true);
        });
        map.on('overlayremove', function(e) {
            if (e.layer === nonLp2bLayer) updateNonLp2bButton(false);
        });

        // Ambil Data GeoJSON Choropleth Sentinel-2
        loadGeojsonLayer();

        // Tambahkan Legend ke Peta
        addLegendControl();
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
</script>
@endpush
