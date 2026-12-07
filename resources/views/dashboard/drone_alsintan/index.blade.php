@extends('dashboard.template')

@section('title', 'Armada Drone Alsintan & Peta Analitik Telemetri')

@push('styles')
<style>
    .drone-hero-card {
        background: linear-gradient(135deg, #064E3B 0%, #059669 60%, #10B981 100%);
        border-radius: 16px;
        color: #FFFFFF;
        box-shadow: 0 10px 28px rgba(5, 150, 105, 0.22);
        border: none;
    }
    .drone-kpi-card {
        background: #FFFFFF;
        border-radius: 14px;
        border: 1px solid #D1FAE5;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        height: 100%;
    }
    .drone-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(5, 150, 105, 0.12);
    }
    .kpi-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
    .kpi-label {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748B;
        margin-bottom: 4px;
    }
    .kpi-val {
        font-size: 1.55rem;
        font-weight: 800;
        color: #0F172A;
        line-height: 1.15;
    }
    .kpi-sub {
        font-size: 0.78rem;
        color: #475569;
        margin-top: 6px;
    }
    .filter-card {
        background: #FFFFFF;
        border-radius: 14px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .section-card {
        background: #FFFFFF;
        border-radius: 14px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
    .section-card-header {
        background: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
        border-radius: 14px 14px 0 0 !important;
        padding: 0.9rem 1.25rem;
    }
    #drone-analytics-map {
        height: 540px;
        width: 100%;
        border-radius: 0 0 14px 14px;
        z-index: 1;
        background: #E2E8F0;
    }
    .map-legend-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        align-items: center;
        padding: 10px 16px;
        background: #F8FAFC;
        border-top: 1px solid #E2E8F0;
        font-size: 0.8rem;
        color: #334155;
    }
    .legend-dot {
        display: inline-block;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        margin-right: 5px;
        vertical-align: middle;
    }
    .legend-line {
        display: inline-block;
        width: 18px;
        height: 3px;
        margin-right: 5px;
        vertical-align: middle;
        border-radius: 2px;
    }
    .custody-pill {
        display: inline-block;
        font-size: 0.73rem;
        padding: 3px 8px;
        border-radius: 999px;
        background: #F1F5F9;
        color: #334155;
        border: 1px solid #CBD5E1;
        margin: 2px 4px 2px 0;
    }
    .custody-pill.is-current {
        background: #ECFDF5;
        color: #065F46;
        border-color: #6EE7B7;
        font-weight: 600;
    }
    .uncovered-badge {
        background: #FEF2F2;
        color: #991B1B;
        border: 1px solid #FECACA;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        display: inline-block;
        margin: 2px 4px 2px 0;
    }
    .chart-box-lg {
        position: relative;
        height: 300px;
    }
    .chart-box-sm {
        position: relative;
        height: 220px;
    }
    .unit-row-clickable {
        cursor: pointer;
        transition: background-color 0.15s ease;
    }
    .unit-row-clickable:hover {
        background-color: #F0FDF4 !important;
    }
    .unit-row-active {
        background-color: #DCFCE7 !important;
    }
    .select2-container--default .select2-selection--multiple {
        border: 1px solid #CED4DA;
        border-radius: 0.375rem;
        min-height: 35px;
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">
    {{-- Page Hero Header --}}
    <div class="card drone-hero-card mb-3">
        <div class="card-body py-3 px-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
                <div>
                    <div class="d-flex align-items-center mb-1">
                        <span class="badge badge-light text-success font-weight-bold px-2 py-1 mr-2">
                            <i class="fas fa-satellite-dish mr-1"></i> TELEMETRI SMARTFARM &amp; ALSINTAN
                        </span>
                        <span class="small text-white-50">Kabupaten Banyuwangi • Pembaruan Lintas Pengelola</span>
                    </div>
                    <h4 class="text-white font-weight-bold mb-1">
                        Armada Drone Pertanian (7 Unit) &amp; Peta Analitik Spasial
                    </h4>
                    <p class="mb-0 small" style="color: #D1FAE5;">
                        Monitoring operasional UPJA, Brigade Pangan, Brigade Dinas, &amp; Kelompok Tani — berbasis log terbang 10Hz DJI SmartFarm &amp; inventaris Yanmar G20.
                    </p>
                </div>
                <div class="mt-3 mt-lg-0 d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <a href="{{ route('dashboard.alsintan.index') }}" class="btn btn-sm btn-outline-light font-weight-bold">
                        <i class="fas fa-tools mr-1"></i> Laporan Alsintan Manual
                    </a>
                    <a href="{{ route('dashboard.opt.index') }}" class="btn btn-sm btn-light text-success font-weight-bold">
                        <i class="fas fa-bug mr-1"></i> Peta Pengendalian OPT
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Multi-Filter Bar --}}
    <div class="card filter-card mb-3">
        <div class="card-body py-3 px-3">
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Unit Drone (7 Aset)</label>
                    <select id="filter-unit" class="form-control form-control-sm">
                        <option value="">Semua 7 Unit Armada</option>
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">
                                {{ $u->unit_name }} ({{ $u->tank_capacity_liter }}L • {{ $u->asset_status === 'Aktif Beroperasi' ? 'Aktif' : 'Rencana' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Fase Pengelola &amp; Pilot (Cut-Off)</label>
                    <select id="filter-assignment" class="form-control form-control-sm">
                        <option value="">Semua Riwayat Pengelola</option>
                        @foreach($assignments as $a)
                            <option value="{{ $a->id }}">
                                {{ $a->unit?->unit_name }} — {{ $a->manager_name }} ({{ $a->assigned_from?->format('M Y') }}–{{ $a->assigned_to ? $a->assigned_to->format('M Y') : 'Skrg' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-4 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Tipe Pengelola</label>
                    <select id="filter-manager-type" class="form-control form-control-sm">
                        <option value="">Semua Tipe</option>
                        <option value="UPJA">UPJA</option>
                        <option value="Brigade Pangan">Brigade Pangan</option>
                        <option value="Brigade Dinas">Brigade Dinas</option>
                        <option value="Poktan">Poktan</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-4 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Jenis Aplikasi</label>
                    <select id="filter-task" class="form-control form-control-sm">
                        <option value="">Spray &amp; Spread</option>
                        <option value="Spray">Spray (Cair / Pestisida)</option>
                        <option value="Spread">Spread (Granul / Pupuk)</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-4 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Mode &amp; Tahun</label>
                    <div class="input-group input-group-sm">
                        <select id="filter-mode" class="form-control form-control-sm">
                            <option value="">Auto+Manual</option>
                            <option value="Auto">Auto (Otonom)</option>
                            <option value="Manual">Manual</option>
                        </select>
                        <select id="filter-year" class="form-control form-control-sm">
                            <option value="">Semua Thn</option>
                            @foreach($years as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="row align-items-center mt-1">
                <div class="col-md-9 mb-2 mb-md-0">
                    <label class="small font-weight-bold text-muted mb-1">Filter Kecamatan (Multi-Select)</label>
                    <select id="filter-districts" class="form-control form-control-sm" multiple="multiple" style="width: 100%;">
                        @foreach($districts as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 text-md-right mt-2 mt-md-3">
                    <button type="button" id="btn-apply-filters" class="btn btn-sm btn-success font-weight-bold mr-1">
                        <i class="fas fa-filter mr-1"></i> Terapkan
                    </button>
                    <button type="button" id="btn-reset-filters" class="btn btn-sm btn-outline-secondary font-weight-bold">
                        <i class="fas fa-undo mr-1"></i> Reset
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- 6 Hero KPI Cards --}}
    <div class="row mb-3">
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card drone-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="kpi-label">Total Armada</div>
                            <div class="kpi-val" id="kpi-total-units">-</div>
                        </div>
                        <div class="kpi-icon-box bg-success text-white">
                            <i class="fas fa-helicopter"></i>
                        </div>
                    </div>
                    <div class="kpi-sub" id="kpi-units-sub">Memuat aset...</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card drone-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="kpi-label">Sortie &amp; Misi</div>
                            <div class="kpi-val" id="kpi-total-flights">-</div>
                        </div>
                        <div class="kpi-icon-box" style="background:#DBEAFE;color:#1D4ED8;">
                            <i class="fas fa-route"></i>
                        </div>
                    </div>
                    <div class="kpi-sub" id="kpi-missions-sub">Memuat misi...</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card drone-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="kpi-label">Luas Terlayani</div>
                            <div class="kpi-val" id="kpi-total-area">-</div>
                        </div>
                        <div class="kpi-icon-box" style="background:#D1FAE5;color:#047857;">
                            <i class="fas fa-vector-square"></i>
                        </div>
                    </div>
                    <div class="kpi-sub" id="kpi-coverage-sub">Memuat sebaran...</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card drone-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="kpi-label">Volume Aplikasi</div>
                            <div class="kpi-val" id="kpi-total-spray">-</div>
                        </div>
                        <div class="kpi-icon-box" style="background:#FEF3C7;color:#B45309;">
                            <i class="fas fa-tint"></i>
                        </div>
                    </div>
                    <div class="kpi-sub" id="kpi-spread-sub">Memuat dosis...</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card drone-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="kpi-label">Produktivitas</div>
                            <div class="kpi-val" id="kpi-efficiency">-</div>
                        </div>
                        <div class="kpi-icon-box" style="background:#EDE9FE;color:#6D28D9;">
                            <i class="fas fa-tachometer-alt"></i>
                        </div>
                    </div>
                    <div class="kpi-sub" id="kpi-hours-sub">Memuat durasi...</div>
                </div>
            </div>
        </div>
        <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
            <div class="card drone-kpi-card">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="kpi-label">Mode Otonom</div>
                            <div class="kpi-val" id="kpi-auto-pct">-</div>
                        </div>
                        <div class="kpi-icon-box" style="background:#CFFAFE;color:#0E7490;">
                            <i class="fas fa-crosshairs"></i>
                        </div>
                    </div>
                    <div class="kpi-sub" id="kpi-rtk-sub">Memuat akurasi RTK...</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Interactive Spatial Map --}}
    <div class="card section-card mb-4">
        <div class="section-card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div>
                <h6 class="font-weight-bold text-dark mb-0">
                    <i class="fas fa-map-marked-alt text-success mr-1"></i> Peta Analitik Spasial Armada Drone &amp; Cakupan 25 Kecamatan
                </h6>
                <small class="text-muted">Klik marker misi atau baris tabel di bawah untuk menggambar jalur terbang 10Hz langsung di peta.</small>
            </div>
            <div class="mt-2 mt-md-0 d-flex flex-wrap align-items-center" style="gap: 6px;">
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-success active" id="btn-map-mode-missions">
                        <i class="fas fa-map-pin mr-1"></i> Misi &amp; Homebase
                    </button>
                    <button type="button" class="btn btn-outline-success" id="btn-map-mode-choropleth">
                        <i class="fas fa-layer-group mr-1"></i> Choropleth Kecamatan
                    </button>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary active" id="btn-toggle-radius" title="Tampilkan radius layanan homebase">
                    <i class="fas fa-bullseye mr-1"></i> Radius Homebase
                </button>
                <button type="button" class="btn btn-sm btn-warning d-none" id="btn-clear-tracks">
                    <i class="fas fa-eraser mr-1"></i> Hapus Jalur 10Hz
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-reset-map-zoom">
                    <i class="fas fa-expand-arrows-alt mr-1"></i> Reset Zoom
                </button>
            </div>
        </div>
        <div id="drone-analytics-map"></div>
        <div class="map-legend-bar">
            <span><span class="legend-dot" style="background:#059669;border:2px solid #064E3B;"></span> Homebase Aktif (4 Unit)</span>
            <span><span class="legend-dot" style="background:#F59E0B;border:2px solid #92400E;"></span> Rencana Penempatan (3 Unit Baru)</span>
            <span><span class="legend-dot" style="background:#2563EB;"></span> Titik Misi Harian (Cluster)</span>
            <span><span class="legend-line" style="background:#06B6D4;"></span> Jalur Terbang 10Hz (Auto)</span>
            <span><span class="legend-line" style="background:#F97316;"></span> Jalur Terbang 10Hz (Manual)</span>
            <span><span class="legend-dot" style="background:#FCA5A5;border:1px solid #DC2626;border-radius:3px;"></span> Kecamatan 0 Sortie (Belum Terlayani)</span>
        </div>
    </div>

    {{-- Fleet Registry & Custody Comparison Row --}}
    <div class="row mb-4">
        <div class="col-lg-12 mb-4">
            <div class="card section-card">
                <div class="section-card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-clipboard-list text-success mr-1"></i> Inventaris 7 Unit Drone Pertanian &amp; Riwayat Cut-Off Pengelola
                        </h6>
                        <small class="text-muted">Klik salah satu unit untuk memfokuskan peta &amp; filter analitik. Menampilkan histori transisi Brigade Dinas ke UPJA / Brigade Pangan.</small>
                    </div>
                    <span class="badge badge-success px-2 py-1">4 Aktif • 3 Rencana</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" id="table-units-summary">
                        <thead class="thead-light">
                            <tr>
                                <th>Unit &amp; Spesifikasi</th>
                                <th>Status &amp; Sumber</th>
                                <th>Pengelola &amp; Pilot Saat Ini</th>
                                <th>Lini Masa Cut-Off Custody</th>
                                <th class="text-right">Sortie / Hari</th>
                                <th class="text-right">Luas (Ha)</th>
                                <th class="text-right">Ha / Jam</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-units-summary">
                            <tr><td colspan="7" class="text-center py-4 text-muted">Memuat data 7 unit armada...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-12">
            <div class="card section-card">
                <div class="section-card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-balance-scale text-primary mr-1"></i> Komparasi Kinerja Lintas Fase Pengelola (UPJA vs Brigade Pangan vs Brigade Dinas vs Poktan)
                        </h6>
                        <small class="text-muted">Membandingkan produktivitas riil tiap skema kelembagaan &amp; kapasitas tangki (10L vs 20L).</small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Pengelola &amp; Unit</th>
                                <th>Tipe</th>
                                <th>Pilot</th>
                                <th>Periode Custody</th>
                                <th class="text-right">Sortie</th>
                                <th class="text-right">Luas (Ha)</th>
                                <th class="text-right">Spray (L) / Spread (kg)</th>
                                <th class="text-right">Ha / Jam</th>
                                <th class="text-right">% Auto</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-custody-comparison">
                            <tr><td colspan="9" class="text-center py-4 text-muted">Memuat komparasi pengelola...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- 4 Analytical Charts --}}
    <div class="row mb-4">
        <div class="col-lg-7 mb-4">
            <div class="card section-card h-100">
                <div class="section-card-header">
                    <h6 class="font-weight-bold text-dark mb-0">
                        <i class="fas fa-chart-bar text-success mr-1"></i> Tren Operasional Bulanan (Luas Ha &amp; Jumlah Sortie)
                    </h6>
                </div>
                <div class="card-body">
                    <div class="chart-box-lg">
                        <canvas id="chart-monthly"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-4">
            <div class="card section-card h-100">
                <div class="section-card-header">
                    <h6 class="font-weight-bold text-dark mb-0">
                        <i class="fas fa-clock text-warning mr-1"></i> Jendela Jam Terbang Lapangan (WIB)
                    </h6>
                    <small class="text-muted">Puncak penyemprotan optimal pagi (06:00–10:00) &amp; sore; jam tengah hari minim drift angin.</small>
                </div>
                <div class="card-body">
                    <div class="chart-box-lg">
                        <canvas id="chart-hourly"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-4 mb-lg-0">
            <div class="card section-card h-100">
                <div class="section-card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-map text-info mr-1"></i> Peringkat Cakupan Luas per Kecamatan (Ha)
                        </h6>
                    </div>
                    <span class="badge badge-danger" id="badge-uncovered-count">0 Belum Terlayani</span>
                </div>
                <div class="card-body">
                    <div class="chart-box-lg">
                        <canvas id="chart-district"></canvas>
                    </div>
                    <div class="mt-3 pt-2 border-top">
                        <div class="small font-weight-bold text-danger mb-1">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Kecamatan Belum Tersentuh Telemetri Drone (0 Sortie pada Filter Aktif):
                        </div>
                        <div id="uncovered-districts-list" class="small text-muted">Memuat...</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card section-card h-100">
                <div class="section-card-header">
                    <h6 class="font-weight-bold text-dark mb-0">
                        <i class="fas fa-chart-pie text-primary mr-1"></i> Proporsi Jenis Aplikasi &amp; Mode Terbang
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-6 mb-3 mb-sm-0 text-center">
                            <div class="small font-weight-bold text-muted mb-2">Spray vs Spread</div>
                            <div class="chart-box-sm">
                                <canvas id="chart-task-mix"></canvas>
                            </div>
                        </div>
                        <div class="col-sm-6 text-center">
                            <div class="small font-weight-bold text-muted mb-2">Auto vs Manual</div>
                            <div class="chart-box-sm">
                                <canvas id="chart-mode-mix"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-light border mt-3 mb-0 py-2 px-3 small text-muted">
                        <i class="fas fa-info-circle text-info mr-1"></i>
                        Data telemetri <strong>Yanmar G20</strong> (APBN — Poktan Temusari Kembiritan) tidak terekam di server DJI Cloud sehingga dicatat terpisah via inventaris &amp; laporan manual Alsintan.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Server-side Daily Missions DataTable --}}
    <div class="card section-card mb-4">
        <div class="section-card-header d-flex justify-content-between align-items-center">
            <div>
                <h6 class="font-weight-bold text-dark mb-0">
                    <i class="fas fa-table text-success mr-1"></i> Log Misi Harian Drone (Agregasi per Unit, Hari &amp; Desa)
                </h6>
                <small class="text-muted">Klik tombol <strong>Jalur 10Hz</strong> untuk memvisualisasikan lintasan terbang aktual &amp; memeriksa telemetri per sortie.</small>
            </div>
        </div>
        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-sm table-bordered table-hover w-100" id="table-drone-missions">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Tanggal</th>
                            <th>Unit Drone</th>
                            <th>Pengelola &amp; Pilot</th>
                            <th>Kecamatan / Desa</th>
                            <th>Tugas</th>
                            <th class="text-right">Sortie</th>
                            <th class="text-right">Luas (Ha)</th>
                            <th class="text-right">Spray / Spread</th>
                            <th class="text-right">Durasi &amp; %Auto</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detail Sortie & Jalur 10Hz --}}
<div class="modal fade" id="modalMissionTracks" tabindex="-1" role="dialog" aria-labelledby="modalMissionTracksTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold" id="modalMissionTracksTitle">
                    <i class="fas fa-route mr-2"></i> Detail Telemetri Misi &amp; Sortie 10Hz
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="modal-mission-meta" class="alert alert-light border mb-3 small">Memuat metadata misi...</div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Jam Take-Off</th>
                                <th>Durasi</th>
                                <th>Tugas / Mode</th>
                                <th class="text-right">Luas (Ha)</th>
                                <th class="text-right">Spray / Spread</th>
                                <th class="text-right">Kecepatan / Tinggi Radar</th>
                                <th>Baterai</th>
                                <th>RTK &amp; Obstacle</th>
                                <th class="text-center">DJI Cloud</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-mission-sorties"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-sm btn-success" id="btn-focus-track-map">
                    <i class="fas fa-map-marked-alt mr-1"></i> Fokus Jalur di Peta Utama
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const ROUTES = {
        analytics: @json(route('dashboard.drone-alsintan.analytics')),
        geojson: @json(route('dashboard.drone-alsintan.geojson')),
        missions: @json(route('dashboard.drone-alsintan.missions')),
        missionTracksBase: @json(url('dashboard/drone-alsintan/mission-tracks')),
        districtGeojson: @json(asset('district_boundaries.geojson'))
    };

    let map = null;
    let mapMode = 'missions';
    let showRadius = true;
    let homebaseLayer = L.layerGroup();
    let radiusLayer = L.layerGroup();
    let missionClusterLayer = L.markerClusterGroup({ chunkedLoading: true, maxClusterRadius: 42 });
    let choroplethLayer = L.layerGroup();
    let activeTrackLayer = L.layerGroup();
    let cachedDistrictPolygonGeoJson = null;
    let lastDistrictStats = {};
    let currentFocusedBounds = null;
    let missionsDataTable = null;

    const charts = {
        monthly: null,
        hourly: null,
        district: null,
        taskMix: null,
        modeMix: null
    };

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtNum(val, decimals) {
        const n = Number(val || 0);
        return n.toLocaleString('id-ID', {
            minimumFractionDigits: decimals || 0,
            maximumFractionDigits: decimals || 0
        });
    }

    function getFilterParams() {
        return {
            unit_id: $('#filter-unit').val() || '',
            assignment_id: $('#filter-assignment').val() || '',
            manager_type: $('#filter-manager-type').val() || '',
            district_ids: ($('#filter-districts').val() || []).join(','),
            task_type: $('#filter-task').val() || '',
            flight_mode: $('#filter-mode').val() || '',
            year: $('#filter-year').val() || ''
        };
    }

    function initMap() {
        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        });

        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: 'Tiles &copy; Esri'
        });

        map = L.map('drone-analytics-map', {
            center: [-8.28, 114.24],
            zoom: 11,
            layers: [osmLayer],
            fullscreenControl: true
        });

        map.createPane('choroplethPane');
        map.getPane('choroplethPane').style.zIndex = 350;

        L.control.layers({
            'Peta Jalan (OSM)': osmLayer,
            'Citra Satelit (Esri)': satelliteLayer
        }, null, { position: 'topright' }).addTo(map);

        homebaseLayer.addTo(map);
        radiusLayer.addTo(map);
        missionClusterLayer.addTo(map);
        activeTrackLayer.addTo(map);
    }

    function renderAnalytics(res) {
        const k = res.kpi || {};
        $('#kpi-total-units').text(fmtNum(k.total_units));
        $('#kpi-units-sub').html(`<span class="text-success font-weight-bold">${fmtNum(k.active_units)} Aktif</span> • ${fmtNum(k.planned_units)} Rencana`);

        $('#kpi-total-flights').text(fmtNum(k.total_flights));
        $('#kpi-missions-sub').text(`${fmtNum(k.total_missions)} misi • ${fmtNum(k.active_days)} hari aktif`);

        $('#kpi-total-area').text(`${fmtNum(k.total_area_ha, 1)} Ha`);
        $('#kpi-coverage-sub').text(`${fmtNum(k.districts_covered)}/25 Kec • ${fmtNum(k.villages_covered)} Desa`);

        $('#kpi-total-spray').text(`${fmtNum(k.total_spray_l, 0)} L`);
        $('#kpi-spread-sub').text(`Granul/Pupuk: ${fmtNum(k.total_spread_kg, 0)} kg`);

        $('#kpi-efficiency').text(`${fmtNum(k.efficiency_ha_per_hr, 2)} Ha/j`);
        $('#kpi-hours-sub').text(`Total terbang ${fmtNum(k.total_hours, 1)} jam`);

        $('#kpi-auto-pct').text(`${fmtNum(k.auto_pct, 1)}%`);
        $('#kpi-rtk-sub').text(`RTK Fixed: ${fmtNum(k.rtk_flights)} sortie (${fmtNum(k.rtk_pct, 1)}%)`);

        renderUnitsTable(res.units_summary || []);
        renderCustodyTable(res.custody_comparison || []);
        renderCharts(res.charts || {});
    }

    function renderUnitsTable(units) {
        const $tbody = $('#tbody-units-summary');
        const selectedUnitId = String($('#filter-unit').val() || '');
        if (!units.length) {
            $tbody.html('<tr><td colspan="7" class="text-center py-3 text-muted">Belum ada data unit.</td></tr>');
            return;
        }

        const html = units.map(u => {
            const isAktif = u.asset_status === 'Aktif Beroperasi';
            const statusBadge = isAktif
                ? '<span class="badge badge-success">Aktif</span>'
                : '<span class="badge badge-warning text-dark">Rencana</span>';
            const sourceBadge = u.telemetry_source === 'Manual_NonDJI'
                ? '<span class="badge badge-secondary ml-1">Non-DJI Manual</span>'
                : '<span class="badge badge-info ml-1">DJI Cloud</span>';

            const pills = (u.assignments || []).map(a => {
                const cls = a.is_current ? 'custody-pill is-current' : 'custody-pill';
                return `<span class="${cls}">${escapeHtml(a.manager_name)} (${escapeHtml(a.assigned_from)}–${escapeHtml(a.assigned_to)})</span>`;
            }).join('');

            const activeCls = selectedUnitId && String(u.id) === selectedUnitId ? 'unit-row-active' : '';

            return `
                <tr class="unit-row-clickable ${activeCls}" data-unit-id="${u.id}">
                    <td>
                        <div class="font-weight-bold text-dark">${escapeHtml(u.unit_name)} <span class="badge badge-light border">${u.tank_capacity_liter}L</span></div>
                        <div class="small text-muted">${escapeHtml(u.brand)} ${escapeHtml(u.model_type)} • SN: <code>${escapeHtml(u.hardware_sn)}</code></div>
                    </td>
                    <td>
                        <div>${statusBadge}${sourceBadge}</div>
                        <div class="small text-muted mt-1">${escapeHtml(u.funding_source)} • ${escapeHtml(u.homebase_kecamatan)}</div>
                    </td>
                    <td>
                        <div class="font-weight-bold text-dark">${escapeHtml(u.current_manager_name)}</div>
                        <div class="small text-muted">Tipe: ${escapeHtml(u.current_manager_type)} • Pilot: <strong>${escapeHtml(u.current_pilot_name)}</strong></div>
                    </td>
                    <td style="max-width:340px;">${pills || '<span class="text-muted small">-</span>'}</td>
                    <td class="text-right font-weight-bold">${fmtNum(u.flights)}<br><small class="text-muted">${fmtNum(u.active_days)} hr</small></td>
                    <td class="text-right font-weight-bold text-success">${fmtNum(u.area_ha, 1)} Ha<br><small class="text-muted">${fmtNum(u.hours, 1)} jam</small></td>
                    <td class="text-right font-weight-bold">${u.hours > 0 ? fmtNum(u.ha_per_hour, 2) : '-'}</td>
                </tr>
            `;
        }).join('');

        $tbody.html(html);
    }

    function renderCustodyTable(rows) {
        const $tbody = $('#tbody-custody-comparison');
        if (!rows.length) {
            $tbody.html('<tr><td colspan="9" class="text-center py-3 text-muted">Tidak ada data fase pengelola.</td></tr>');
            return;
        }

        const html = rows.map(r => {
            const noteText = r.telemetry_source === 'Manual_NonDJI' ? '<span class="badge badge-secondary">Manual Non-DJI</span>' : '';
            const statusCls = r.status === 'Aktif' ? 'text-success font-weight-bold' : (r.status === 'Rencana' ? 'text-warning font-weight-bold' : 'text-muted');
            return `
                <tr>
                    <td>
                        <span class="font-weight-bold text-dark">${escapeHtml(r.manager_name)}</span>
                        <div class="small text-muted">${escapeHtml(r.unit_name)} (${r.tank_capacity_liter}L) ${noteText}</div>
                    </td>
                    <td><span class="badge badge-light border">${escapeHtml(r.manager_type)}</span></td>
                    <td>${escapeHtml(r.pilot_name)}</td>
                    <td class="small">
                        <div>${escapeHtml(r.period)}</div>
                        <span class="${statusCls}">${escapeHtml(r.status)}</span> • Kec. ${escapeHtml(r.kecamatan || '-')}
                    </td>
                    <td class="text-right font-weight-bold">${fmtNum(r.flights)}</td>
                    <td class="text-right font-weight-bold text-success">${fmtNum(r.area_ha, 2)}</td>
                    <td class="text-right small">${fmtNum(r.spray_l, 0)} L / ${fmtNum(r.spread_kg, 0)} kg</td>
                    <td class="text-right font-weight-bold">${r.hours > 0 ? fmtNum(r.ha_per_hour, 2) : '-'}</td>
                    <td class="text-right">${r.flights > 0 ? fmtNum(r.auto_pct, 1) + '%' : '-'}</td>
                </tr>
            `;
        }).join('');

        $tbody.html(html);
    }

    function destroyChart(key) {
        if (charts[key]) {
            charts[key].destroy();
            charts[key] = null;
        }
    }

    function renderCharts(ch) {
        // 1. Monthly Bar + Line (Chart.js 2.7.1)
        destroyChart('monthly');
        const monthly = ch.monthly || { labels: [], area_ha: [], flights: [] };
        charts.monthly = new Chart(document.getElementById('chart-monthly').getContext('2d'), {
            type: 'bar',
            data: {
                labels: monthly.labels,
                datasets: [
                    {
                        label: 'Luas (Ha)',
                        data: monthly.area_ha,
                        backgroundColor: 'rgba(5, 150, 105, 0.72)',
                        borderColor: '#047857',
                        borderWidth: 1,
                        yAxisID: 'y-ha'
                    },
                    {
                        label: 'Jumlah Sortie',
                        data: monthly.flights,
                        type: 'line',
                        borderColor: '#2563EB',
                        backgroundColor: 'rgba(37, 99, 235, 0.12)',
                        borderWidth: 2,
                        pointRadius: 3,
                        fill: false,
                        yAxisID: 'y-flights'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                tooltips: { mode: 'index', intersect: false },
                legend: { display: true, position: 'bottom' },
                scales: {
                    yAxes: [
                        { id: 'y-ha', position: 'left', ticks: { beginAtZero: true }, scaleLabel: { display: true, labelString: 'Luas (Ha)' } },
                        { id: 'y-flights', position: 'right', gridLines: { drawOnChartArea: false }, ticks: { beginAtZero: true }, scaleLabel: { display: true, labelString: 'Sortie' } }
                    ],
                    xAxes: [{ ticks: { autoSkip: true, maxRotation: 45 } }]
                }
            }
        });

        // 2. Hourly Flight Distribution (Chart.js 2.7.1)
        destroyChart('hourly');
        const hourly = ch.hourly || { labels: [], flights: [] };
        const hourColors = (hourly.labels || []).map(lbl => {
            const h = parseInt(lbl.split(':')[0], 10);
            if (h >= 6 && h <= 10) return 'rgba(5, 150, 105, 0.85)';
            if (h >= 11 && h <= 14) return 'rgba(245, 158, 11, 0.82)';
            return 'rgba(37, 99, 235, 0.78)';
        });
        charts.hourly = new Chart(document.getElementById('chart-hourly').getContext('2d'), {
            type: 'bar',
            data: {
                labels: hourly.labels,
                datasets: [{
                    label: 'Sortie Terbang',
                    data: hourly.flights,
                    backgroundColor: hourColors
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                    yAxes: [{ ticks: { beginAtZero: true }, scaleLabel: { display: true, labelString: 'Jumlah Sortie' } }],
                    xAxes: [{ scaleLabel: { display: true, labelString: 'Jam WIB (Hijau=Pagi Optimal, Oranye=Siang)' } }]
                }
            }
        });

        // 3. Top District Horizontal Bar + Uncovered Districts List
        destroyChart('district');
        const allDist = ch.district_coverage || [];
        const covered = allDist.filter(d => d.flights > 0).slice(0, 15);
        const uncovered = allDist.filter(d => d.is_uncovered);

        $('#badge-uncovered-count').text(`${uncovered.length} Kecamatan 0 Sortie`);
        if (uncovered.length) {
            $('#uncovered-districts-list').html(
                uncovered.map(d => `<span class="uncovered-badge">${escapeHtml(d.kecamatan)}</span>`).join('')
            );
        } else {
            $('#uncovered-districts-list').html('<span class="text-success font-weight-bold">Seluruh 25 kecamatan terlayani pada filter ini.</span>');
        }

        charts.district = new Chart(document.getElementById('chart-district').getContext('2d'), {
            type: 'horizontalBar',
            data: {
                labels: covered.map(d => d.kecamatan),
                datasets: [{
                    label: 'Luas Terlayani (Ha)',
                    data: covered.map(d => d.area_ha),
                    backgroundColor: 'rgba(16, 185, 129, 0.82)',
                    borderColor: '#059669',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                    xAxes: [{ ticks: { beginAtZero: true }, scaleLabel: { display: true, labelString: 'Luas (Ha)' } }],
                    yAxes: [{ ticks: { autoSkip: false } }]
                }
            }
        });

        // 4. Task & Mode Doughnuts
        destroyChart('taskMix');
        const taskMix = ch.task_mix || {};
        charts.taskMix = new Chart(document.getElementById('chart-task-mix').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(taskMix),
                datasets: [{
                    data: Object.values(taskMix),
                    backgroundColor: ['#059669', '#F59E0B']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: true, position: 'bottom' }
            }
        });

        destroyChart('modeMix');
        const modeMix = ch.mode_mix || {};
        charts.modeMix = new Chart(document.getElementById('chart-mode-mix').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(modeMix),
                datasets: [{
                    data: Object.values(modeMix),
                    backgroundColor: ['#2563EB', '#EF4444']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: true, position: 'bottom' }
            }
        });
    }

    function renderMapGeojson(res) {
        homebaseLayer.clearLayers();
        radiusLayer.clearLayers();
        missionClusterLayer.clearLayers();
        lastDistrictStats = res.district_stats || {};

        // 1. Homebases & Service Radius
        ((res.units && res.units.features) || []).forEach(f => {
            const p = f.properties || {};
            const coords = f.geometry.coordinates;
            const latlng = [coords[1], coords[0]];
            const isAktif = p.asset_status === 'Aktif Beroperasi';
            const fill = isAktif ? '#059669' : '#F59E0B';
            const stroke = isAktif ? '#064E3B' : '#92400E';

            const marker = L.circleMarker(latlng, {
                radius: 9,
                fillColor: fill,
                color: stroke,
                weight: 2.5,
                opacity: 1,
                fillOpacity: 0.92
            });

            marker.bindPopup(`
                <div style="min-width:230px;">
                    <div class="font-weight-bold text-success mb-1">${escapeHtml(p.unit_name)} (${p.tank_capacity_liter}L)</div>
                    <div class="small"><strong>Status:</strong> ${escapeHtml(p.asset_status)}</div>
                    <div class="small"><strong>Pengelola:</strong> ${escapeHtml(p.current_manager_name)} (${escapeHtml(p.current_manager_type)})</div>
                    <div class="small"><strong>Pilot:</strong> ${escapeHtml(p.current_pilot_name)}</div>
                    <div class="small"><strong>Homebase:</strong> Kec. ${escapeHtml(p.homebase_kecamatan)} (${escapeHtml(p.homebase_desa || '-')})</div>
                    <hr class="my-1">
                    <div class="small"><strong>Telemetri Total:</strong> ${fmtNum(p.flights)} sortie • ${fmtNum(p.area_ha, 1)} Ha</div>
                </div>
            `);
            marker.addTo(homebaseLayer);

            if (showRadius && p.service_radius_km) {
                L.circle(latlng, {
                    radius: p.service_radius_km * 1000,
                    color: fill,
                    weight: 1.5,
                    dashArray: isAktif ? null : '6, 6',
                    fillColor: fill,
                    fillOpacity: 0.06
                }).addTo(radiusLayer);
            }
        });

        // 2. Mission Markers
        ((res.missions && res.missions.features) || []).forEach(f => {
            const p = f.properties || {};
            const coords = f.geometry.coordinates;
            const latlng = [coords[1], coords[0]];
            const color = p.task_category === 'Spread' ? '#D97706' : (p.task_category === 'Mixed' ? '#7C3AED' : '#2563EB');

            const mMarker = L.circleMarker(latlng, {
                radius: 6,
                fillColor: color,
                color: '#FFFFFF',
                weight: 1.5,
                fillOpacity: 0.9
            });

            mMarker.bindPopup(`
                <div style="min-width:240px;">
                    <div class="font-weight-bold text-primary">${escapeHtml(p.unit_name)} — ${escapeHtml(p.mission_date_fmt)}</div>
                    <div class="small text-muted mb-1">${escapeHtml(p.mission_code)}</div>
                    <div class="small"><strong>Lokasi:</strong> Kec. ${escapeHtml(p.kecamatan)}, Desa ${escapeHtml(p.desa)}</div>
                    <div class="small"><strong>Pengelola:</strong> ${escapeHtml(p.manager_name)}</div>
                    <div class="small"><strong>Pilot:</strong> ${escapeHtml(p.pilot_name)}</div>
                    <div class="small"><strong>Capaian:</strong> ${fmtNum(p.flight_count)} sortie • <strong>${fmtNum(p.total_area_ha, 2)} Ha</strong></div>
                    <div class="small mb-2"><strong>Aplikasi:</strong> ${fmtNum(p.total_spray_l, 1)} L / ${fmtNum(p.total_spread_kg, 1)} kg (${p.auto_pct}% Auto)</div>
                    <button type="button" class="btn btn-xs btn-success btn-block font-weight-bold js-open-track" data-mission-id="${p.id}">
                        <i class="fas fa-route mr-1"></i> Tampilkan Jalur 10Hz &amp; Sortie
                    </button>
                </div>
            `);
            missionClusterLayer.addLayer(mMarker);
        });

        if (mapMode === 'choropleth') {
            renderChoroplethOverlay();
        }
    }

    function getChoroplethColor(areaHa) {
        if (!areaHa || areaHa <= 0) return '#FCA5A5';
        if (areaHa > 400) return '#065F46';
        if (areaHa > 200) return '#059669';
        if (areaHa > 80) return '#34D399';
        if (areaHa > 20) return '#6EE7B7';
        return '#A7F3D0';
    }

    function renderChoroplethOverlay() {
        choroplethLayer.clearLayers();
        const draw = (geojson) => {
            L.geoJSON(geojson, {
                pane: 'choroplethPane',
                style: (feature) => {
                    const pr = feature.properties || {};
                    const name = String(pr.KECAMATAN || pr.NAME_3 || pr.WADMKC || pr.name || '').trim().toLowerCase();
                    const stat = lastDistrictStats[name] || { area_ha: 0, flights: 0 };
                    return {
                        color: '#1E293B',
                        weight: 0.7,
                        opacity: 0.45,
                        fillColor: getChoroplethColor(stat.area_ha),
                        fillOpacity: 0.58
                    };
                },
                onEachFeature: (feature, layer) => {
                    const pr = feature.properties || {};
                    const rawName = pr.KECAMATAN || pr.NAME_3 || pr.WADMKC || pr.name || '-';
                    const desaName = pr.DESA ? ` (Desa ${escapeHtml(pr.DESA)})` : '';
                    const stat = lastDistrictStats[String(rawName).trim().toLowerCase()] || {
                        flights: 0, area_ha: 0, spray_l: 0, spread_kg: 0, desas_count: 0
                    };
                    layer.bindTooltip(
                        `<strong>Kec. ${escapeHtml(rawName)}</strong>${desaName}<br>` +
                        `Sortie: <strong>${fmtNum(stat.flights)}</strong> • Luas: <strong>${fmtNum(stat.area_ha, 1)} Ha</strong><br>` +
                        `Desa terlayani: ${fmtNum(stat.desas_count)}`,
                        { sticky: true }
                    );
                }
            }).addTo(choroplethLayer);

            if (!map.hasLayer(choroplethLayer)) {
                choroplethLayer.addTo(map);
            }
        };

        if (cachedDistrictPolygonGeoJson) {
            draw(cachedDistrictPolygonGeoJson);
        } else {
            $.getJSON(ROUTES.districtGeojson).done(data => {
                cachedDistrictPolygonGeoJson = data;
                draw(data);
            });
        }
    }

    function loadMissionTracks(missionId, openModal) {
        $.getJSON(`${ROUTES.missionTracksBase}/${missionId}`).done(res => {
            if (!res.status) return;
            activeTrackLayer.clearLayers();

            const trackCollection = res.tracks || { type: 'FeatureCollection', features: [] };
            if (trackCollection.features && trackCollection.features.length) {
                const trackGeo = L.geoJSON(trackCollection, {
                    style: (feature) => {
                        const mode = feature.properties?.flight_mode || 'Auto';
                        return {
                            color: mode === 'Manual' ? '#F97316' : '#06B6D4',
                            weight: 3.5,
                            opacity: 0.92
                        };
                    },
                    onEachFeature: (feature, layer) => {
                        const p = feature.properties || {};
                        layer.bindTooltip(
                            `Sortie #${escapeHtml(p.external_record_id || p.flight_id)} (${escapeHtml(p.flight_mode)})<br>` +
                            `${escapeHtml(p.takeoff_at)} WIB • ${fmtNum(p.area_ha, 3)} Ha • Bat: ${p.battery_start_pct ?? '-'}%→${p.battery_end_pct ?? '-'}%`
                        );
                    }
                }).addTo(activeTrackLayer);

                currentFocusedBounds = trackGeo.getBounds();
                if (currentFocusedBounds.isValid()) {
                    map.fitBounds(currentFocusedBounds, { padding: [45, 45], maxZoom: 17 });
                }
                $('#btn-clear-tracks').removeClass('d-none');
            } else if (res.mission && res.mission.centroid_lat && res.mission.centroid_lng) {
                map.setView([res.mission.centroid_lat, res.mission.centroid_lng], 15);
            }

            if (openModal) {
                const m = res.mission || {};
                $('#modal-mission-meta').html(`
                    <div class="row">
                        <div class="col-md-6">
                            <div><strong>Kode Misi:</strong> ${escapeHtml(m.mission_code)} (${escapeHtml(m.mission_date)})</div>
                            <div><strong>Unit:</strong> ${escapeHtml(m.unit_name)} • <strong>Pengelola:</strong> ${escapeHtml(m.manager_name)}</div>
                            <div><strong>Pilot:</strong> ${escapeHtml(m.pilot_name)}</div>
                        </div>
                        <div class="col-md-6">
                            <div><strong>Lokasi:</strong> Kec. ${escapeHtml(m.kecamatan)}, Desa ${escapeHtml(m.desa)}</div>
                            <div><strong>Total Capaian:</strong> ${fmtNum(m.flight_count)} sortie • <strong>${fmtNum(m.total_area_ha, 2)} Ha</strong></div>
                            <div><strong>Aplikasi:</strong> ${fmtNum(m.total_spray_l, 1)} L Cair / ${fmtNum(m.total_spread_kg, 1)} kg Granul</div>
                        </div>
                    </div>
                `);

                const rowsHtml = (res.flights || []).map((fl, idx) => {
                    const playbackBtn = fl.playback_url
                        ? `<a href="${escapeHtml(fl.playback_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary"><i class="fas fa-external-link-alt"></i></a>`
                        : '<span class="text-muted">-</span>';
                    const obsBadge = fl.obstacle_hits > 0
                        ? `<span class="badge badge-danger">Obs: ${fl.obstacle_hits}</span>`
                        : '<span class="badge badge-light border">Aman</span>';
                    return `
                        <tr>
                            <td>${idx + 1}</td>
                            <td>${escapeHtml(fl.takeoff_at)}</td>
                            <td>${fmtNum(fl.duration_seconds)} dtk</td>
                            <td><span class="badge badge-info">${escapeHtml(fl.task_type)}</span> <span class="badge badge-light border">${escapeHtml(fl.flight_mode)}</span></td>
                            <td class="text-right font-weight-bold">${fmtNum(fl.area_ha, 3)}</td>
                            <td class="text-right">${fmtNum(fl.spray_l, 2)} L / ${fmtNum(fl.spread_kg, 2)} kg</td>
                            <td class="text-right small">${fl.max_speed_ms ?? '-'} m/s • ${fl.radar_height_m ?? '-'} m</td>
                            <td class="small">${fl.battery_start_pct ?? '-'}% → ${fl.battery_end_pct ?? '-'}%</td>
                            <td class="small"><span class="badge badge-light border">${escapeHtml(fl.rtk_status)}</span> ${obsBadge}</td>
                            <td class="text-center">${playbackBtn}</td>
                        </tr>
                    `;
                }).join('');

                $('#tbody-mission-sorties').html(rowsHtml || '<tr><td colspan="10" class="text-center text-muted">Tidak ada detail sortie.</td></tr>');
                $('#modalMissionTracks').modal('show');
            }
        });
    }

    function initMissionsDataTable() {
        missionsDataTable = $('#table-drone-missions').DataTable({
            processing: true,
            serverSide: true,
            pageLength: 10,
            order: [[1, 'desc']],
            ajax: {
                url: ROUTES.missions,
                data: function (d) {
                    return Object.assign(d, getFilterParams());
                }
            },
            columns: [
                {
                    data: null,
                    orderable: false,
                    render: (data, type, row, meta) => meta.row + meta.settings._iDisplayStart + 1
                },
                { data: 'mission_date' },
                {
                    data: 'unit_name',
                    render: (v, t, row) => `<strong>${escapeHtml(v)}</strong><br><small class="text-muted">${row.tank_capacity_liter}L</small>`
                },
                {
                    data: 'manager_name',
                    render: (v, t, row) => `<span>${escapeHtml(v)}</span><br><small class="text-muted">Pilot: ${escapeHtml(row.pilot_name)}</small>`
                },
                {
                    data: 'kecamatan',
                    render: (v, t, row) => `<strong>${escapeHtml(v)}</strong><br><small class="text-muted">${escapeHtml(row.desa)}</small>`
                },
                {
                    data: 'task_category',
                    render: (v) => {
                        const cls = v === 'Spread' ? 'badge-warning' : (v === 'Mixed' ? 'badge-info' : 'badge-success');
                        return `<span class="badge ${cls}">${escapeHtml(v)}</span>`;
                    }
                },
                { data: 'flight_count', className: 'text-right font-weight-bold' },
                {
                    data: 'total_area_ha',
                    className: 'text-right font-weight-bold text-success',
                    render: (v) => `${fmtNum(v, 2)} Ha`
                },
                {
                    data: 'total_spray_l',
                    className: 'text-right small',
                    render: (v, t, row) => `${fmtNum(v, 1)} L / ${fmtNum(row.total_spread_kg, 1)} kg`
                },
                {
                    data: 'duration_min',
                    className: 'text-right small',
                    render: (v, t, row) => `${fmtNum(v, 1)} mnt<br><span class="text-muted">${row.auto_pct}% Auto</span>`
                },
                {
                    data: 'id',
                    orderable: false,
                    className: 'text-center',
                    render: (id) => `
                        <button type="button" class="btn btn-xs btn-success font-weight-bold js-open-track" data-mission-id="${id}" title="Gambar jalur terbang 10Hz & detail sortie">
                            <i class="fas fa-route mr-1"></i> Jalur 10Hz
                        </button>
                    `
                }
            ]
        });
    }

    function reloadAll() {
        const params = getFilterParams();
        $.getJSON(ROUTES.analytics, params).done(renderAnalytics);
        $.getJSON(ROUTES.geojson, params).done(renderMapGeojson);
        if (missionsDataTable) {
            missionsDataTable.ajax.reload();
        }
    }

    $(document).ready(function () {
        $('#filter-districts').select2({
            placeholder: 'Pilih satu atau lebih kecamatan...',
            allowClear: true
        });

        initMap();
        initMissionsDataTable();
        reloadAll();

        $('#btn-apply-filters').on('click', reloadAll);
        $('#filter-unit, #filter-assignment, #filter-manager-type, #filter-districts, #filter-task, #filter-mode, #filter-year').on('change', reloadAll);

        $('#btn-reset-filters').on('click', function () {
            $('#filter-unit, #filter-assignment, #filter-manager-type, #filter-task, #filter-mode, #filter-year').val('');
            $('#filter-districts').val(null).trigger('change.select2');
            activeTrackLayer.clearLayers();
            $('#btn-clear-tracks').addClass('d-none');
            reloadAll();
        });

        $('#btn-map-mode-missions').on('click', function () {
            mapMode = 'missions';
            $(this).addClass('active btn-success').removeClass('btn-outline-success');
            $('#btn-map-mode-choropleth').removeClass('active btn-success').addClass('btn-outline-success');
            if (map.hasLayer(choroplethLayer)) map.removeLayer(choroplethLayer);
            if (!map.hasLayer(missionClusterLayer)) map.addLayer(missionClusterLayer);
        });

        $('#btn-map-mode-choropleth').on('click', function () {
            mapMode = 'choropleth';
            $(this).addClass('active btn-success').removeClass('btn-outline-success');
            $('#btn-map-mode-missions').removeClass('active btn-success').addClass('btn-outline-success');
            renderChoroplethOverlay();
        });

        $('#btn-toggle-radius').on('click', function () {
            showRadius = !showRadius;
            $(this).toggleClass('active', showRadius);
            if (showRadius) {
                if (!map.hasLayer(radiusLayer)) map.addLayer(radiusLayer);
                $.getJSON(ROUTES.geojson, getFilterParams()).done(renderMapGeojson);
            } else if (map.hasLayer(radiusLayer)) {
                map.removeLayer(radiusLayer);
            }
        });

        $('#btn-clear-tracks').on('click', function () {
            activeTrackLayer.clearLayers();
            currentFocusedBounds = null;
            $(this).addClass('d-none');
        });

        $('#btn-reset-map-zoom').on('click', function () {
            map.setView([-8.28, 114.24], 11);
        });

        $(document).on('click', '.js-open-track', function () {
            const missionId = $(this).data('mission-id');
            if (missionId) {
                loadMissionTracks(missionId, true);
            }
        });

        $('#btn-focus-track-map').on('click', function () {
            $('#modalMissionTracks').modal('hide');
            if (currentFocusedBounds && currentFocusedBounds.isValid()) {
                map.fitBounds(currentFocusedBounds, { padding: [45, 45], maxZoom: 17 });
            }
            $('html, body').animate({ scrollTop: $('#drone-analytics-map').offset().top - 70 }, 350);
        });

        $(document).on('click', '.unit-row-clickable', function () {
            const uid = String($(this).data('unit-id'));
            const cur = String($('#filter-unit').val() || '');
            $('#filter-unit').val(cur === uid ? '' : uid);
            reloadAll();
        });
    });
})();
</script>
@endpush
