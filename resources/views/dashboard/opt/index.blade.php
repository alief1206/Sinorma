@extends('dashboard.template')

@section('title', 'Pengendalian OPT & Early Warning System')

@push('styles')
<style>
    .opt-kpi-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        transition: transform 0.2s, box-shadow 0.2s;
        overflow: hidden;
    }
    .opt-kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.09);
    }
    .opt-icon-bubble {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    #opt-map {
        height: 480px;
        border-radius: 10px;
        z-index: 1;
    }
    .ai-card-glow {
        border-radius: 14px;
        border-left: 5px solid #0d9488;
        background: linear-gradient(135deg, #f0fdfa 0%, #ffffff 100%);
        box-shadow: 0 4px 20px rgba(13, 148, 136, 0.08);
    }
    .ai-card-glow.danger {
        border-left-color: #ef4444;
        background: linear-gradient(135deg, #fef2f2 0%, #ffffff 100%);
    }
    .ai-card-glow.alert {
        border-left-color: #ea580c;
        background: linear-gradient(135deg, #fff7ed 0%, #ffffff 100%);
    }
    .ai-card-glow.warning {
        border-left-color: #f59e0b;
        background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
    }
    .leaflet-opt-legend {
        background: rgba(255, 255, 255, 0.95);
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        font-size: 11px;
        line-height: 18px;
        color: #334155;
    }
    .leaflet-opt-legend i {
        width: 16px;
        height: 16px;
        float: left;
        margin-right: 8px;
        opacity: 0.9;
        border-radius: 3px;
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">
    <!-- Header Halaman -->
    <div class="page-header row no-gutters py-3 align-items-center border-bottom mb-3">
        <div class="col-12 col-md-7">
            <span class="text-uppercase page-subtitle text-muted font-weight-bold">Produksi &amp; Perlindungan Tanaman Pangan</span>
            <h4 class="page-title font-weight-bold text-dark m-0 d-flex align-items-center">
                <span>🛡️ PENGENDALIAN OPT &amp; EARLY WARNING SYSTEM (EWS)</span>
                <span class="badge badge-success ml-2 font-weight-normal" style="font-size: 0.72rem; border-radius: 8px;">20.927 Data POPT (2017–2026)</span>
            </h4>
        </div>
        <div class="col-12 col-md-5 text-md-right mt-2 mt-md-0">
            <button class="btn btn-outline-info btn-sm shadow-sm mr-2" id="btn-sync-weather" data-toggle="tooltip" title="Tarik ramalan cuaca 14 hari terkini dari Open-Meteo">
                <i class="fas fa-cloud-sun-rain mr-1"></i> Tarik Cuaca 14 Hari
            </button>
            <button class="btn btn-outline-secondary btn-sm shadow-sm mr-2" id="btn-reset-filter">
                <i class="fas fa-undo mr-1"></i> Reset Filter
            </button>
            <button class="btn btn-primary btn-sm shadow-sm" id="btn-trigger-ai" style="background: linear-gradient(135deg, #0d9488 0%, #059669 100%); border: none;">
                <i class="fas fa-robot mr-1"></i> Analisis &amp; Sinkronisasi AI
            </button>
        </div>
    </div>

    <!-- AI SMART RECOMMENDATION PANEL -->
    <div class="card mb-4 ai-card-glow {{ ($latestAi->risk_level ?? 'safe') }}" id="ai-recommendation-panel">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <span class="badge badge-pill {{ ($latestAi->risk_level ?? 'safe') == 'danger' ? 'badge-danger' : (($latestAi->risk_level ?? 'safe') == 'alert' ? 'badge-warning' : (($latestAi->risk_level ?? 'safe') == 'warning' ? 'badge-warning' : 'badge-success')) }} px-3 py-1 font-weight-bold text-uppercase mr-2" id="ai-risk-badge" style="font-size: 0.8rem;">
                        Status EWS: {{ strtoupper($latestAi->risk_level ?? 'Aman') }}
                    </span>
                    <span class="small font-weight-bold text-muted d-flex align-items-center">
                        <i class="fas fa-brain mr-1 text-info"></i> Engine: <span id="ai-model-label" class="ml-1 text-dark">{{ ($latestAi && ($latestAi->weather_context['source'] ?? null) == 'local_fallback') ? 'Local Heuristic Epidemiologi Engine' : 'Google Gemini (API Online)' }}</span>
                    </span>
                </div>
                <div class="small text-muted" id="ai-timestamp-label">
                    Terakhir disinkronkan: <strong>{{ $latestAi ? $latestAi->updated_at->format('d M Y H:i') : now()->format('d M Y H:i') }}</strong> 
                    <span class="badge badge-light border ml-1 text-uppercase">{{ $latestAi->trigger_type ?? 'Otomatis' }}</span>
                </div>
            </div>

            <!-- Ringkasan Naratif Eksekutif -->
            <p class="text-dark font-weight-500 mb-3" id="ai-executive-summary" style="font-size: 0.95rem; line-height: 1.6;">
                {{ $latestAi->executive_summary ?? 'Memuat ringkasan analisis cerdas dinamika hama...' }}
            </p>

            <!-- Rekomendasi Tindakan Teknis PPL -->
            <div class="p-3 bg-white border rounded" style="border-radius: 8px !important;">
                <h6 class="font-weight-bold text-dark mb-2 small text-uppercase d-flex align-items-center">
                    <i class="fas fa-clipboard-check text-success mr-2"></i>
                    Rekomendasi Tindakan Mitigasi Lapangan &amp; Penyelamatan Zona Waspada (POPT, PPL &amp; Poktan):
                </h6>
                <ul class="mb-0 pl-3 small text-muted" id="ai-recommendations-list" style="line-height: 1.8;">
                    @if (isset($latestAi->mitigation_recommendations) && is_array($latestAi->mitigation_recommendations))
                        @foreach ($latestAi->mitigation_recommendations as $rec)
                            <li>{{ $rec }}</li>
                        @endforeach
                    @else
                        <li>Monitoring berkala dan pengamatan populasi musuh alami di petak sawah.</li>
                        <li>Aplikasi agens hayati (Beauveria bassiana / Trichoderma) sebelum ambang ekonomi terlampaui.</li>
                        <li>Sanitasi pematang dan sanitasi singgang pasca-panen.</li>
                    @endif
                </ul>
            </div>
        </div>
    </div>

    <!-- Filter Card (Clean Modern Filter) -->
    <div class="card card-filter-modern mb-4">
        <div class="card-body py-3 px-4">
            <div class="row align-items-end">
                <div class="col-12 col-md-2 mb-2 mb-md-0">
                    <label class="filter-label-clean">
                        <i class="fas fa-calendar mr-1 text-teal" style="color: #0d9488;"></i> Tahun
                    </label>
                    <select class="form-control select2-filter" id="filter-year">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" {{ $y == $selectedYear ? 'selected' : '' }}>Tahun {{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 mb-2 mb-md-0">
                    <label class="filter-label-clean">
                        <i class="fas fa-calendar-alt mr-1 text-teal" style="color: #0d9488;"></i> Bulan
                    </label>
                    <select class="form-control select2-filter" id="filter-month">
                        <option value="">Semua Bulan (Setahun Penuh)</option>
                        @php
                            $months = [
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                            ];
                        @endphp
                        @foreach ($months as $num => $nama)
                            <option value="{{ $num }}">{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 mb-2 mb-md-0">
                    <label class="filter-label-clean">
                        <i class="fas fa-clock mr-1 text-teal" style="color: #0d9488;"></i> Periode (15 Hari)
                    </label>
                    <select class="form-control select2-filter" id="filter-period">
                        <option value="">Semua Periode</option>
                        <option value="1">Periode I (Tgl 1 - 15)</option>
                        <option value="2">Periode II (Tgl 16 - 31)</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 mb-2 mb-md-0">
                    <label class="filter-label-clean">
                        <i class="fas fa-bug mr-1 text-teal" style="color: #0d9488;"></i> Jenis OPT / Hama
                    </label>
                    <select class="form-control select2-filter" id="filter-opt">
                        <option value="">Semua Jenis Hama / OPT</option>
                        @foreach ($opts as $o)
                            <option value="{{ $o }}">{{ $o }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 mb-2 mb-md-0">
                    <label class="filter-label-clean">
                        <i class="fas fa-seedling mr-1 text-teal" style="color: #0d9488;"></i> Komoditas
                    </label>
                    <select class="form-control select2-filter" id="filter-commodity">
                        <option value="">Semua Komoditas</option>
                        @foreach ($commodities as $c)
                            <option value="{{ $c }}">{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="filter-label-clean">
                        <i class="fas fa-map-marker-alt mr-1 text-teal" style="color: #0d9488;"></i> Kecamatan
                    </label>
                    <select class="form-control select2-filter" id="filter-district" multiple="multiple">
                        @foreach ($districts as $d)
                            <option value="{{ $d->name }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 KPI Cards (Dinamika Serangan, Waspada, Puso & Pengendalian) -->
    <div class="row mb-4">
        <!-- Keadaan Serangan Aktif (LKSJ) -->
        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card opt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="opt-icon-bubble bg-light-danger text-danger mr-3">
                        <i class="material-icons">pest_control</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Serangan Aktif (LKSJ)</div>
                        <h4 class="font-weight-bold text-dark m-0" id="kpi-total-lksj">... Ha</h4>
                        <small class="text-muted">Kasus Baru: <span class="font-weight-bold text-danger" id="kpi-total-ltsj">... Ha</span></small><br>
                        <small class="text-muted" id="kpi-dominant-opt-label">Dominan: ...</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Areal Waspada / Terancam -->
        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card opt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="opt-icon-bubble text-warning mr-3" style="background-color: #fef3c7;">
                        <i class="material-icons text-warning">warning_amber</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Areal Waspada (Terancam)</div>
                        <h4 class="font-weight-bold text-warning m-0" id="kpi-total-waspada">... Ha</h4>
                        <small class="text-muted">Indeks Keparahan (WSI): <strong id="kpi-wsi-label">...%</strong></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kerusakan Puso (Paling Parah) -->
        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-sm-0">
            <div class="card opt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="opt-icon-bubble bg-light-dark text-dark mr-3" style="background-color: #f1f5f9;">
                        <i class="material-icons text-danger">dangerous</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Kerusakan Puso (LKSP)</div>
                        <h4 class="font-weight-bold text-danger m-0" id="kpi-total-lksp">... Ha</h4>
                        <small class="text-muted">Puso Baru: <strong id="kpi-total-ltsp">... Ha</strong></small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Pengendalian & Rasio -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card opt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="opt-icon-bubble bg-light-success text-success mr-3">
                        <i class="material-icons">verified</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Rasio Pengendalian</div>
                        <h4 class="font-weight-bold text-dark m-0" id="kpi-control-ratio">...%</h4>
                        <small class="text-muted">Total: <strong id="kpi-total-kendal">... Ha</strong> | Sembuh: <strong id="kpi-total-sembuh">... Ha</strong></small><br>
                        <span class="badge badge-pill badge-success mt-1" id="kpi-control-badge">Terkendali</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Peta Early Warning Spasial & Komposisi Row -->
    <div class="row mb-4">
        <!-- Peta EWS Spasial Leaflet -->
        <div class="col-12 col-lg-8 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-header bg-white border-bottom py-2 d-flex justify-content-between align-items-center flex-wrap">
                    <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center my-1">
                        <i class="material-icons text-danger mr-2" id="map-header-icon">warning</i>
                        <span id="map-header-title">Peta Early Warning System (EWS) Zonasi Kerawanan OPT</span>
                    </h6>
                    <div class="btn-group btn-group-sm my-1 shadow-sm" role="group">
                        <button type="button" class="btn btn-primary active btn-map-mode px-3" data-mode="opt">
                            <i class="fas fa-shield-alt mr-1"></i> Zonasi EWS
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-map-mode px-3" data-mode="points">
                            <i class="fas fa-map-marker-alt mr-1"></i> Titik Sebaran GPS
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-map-mode px-3" data-mode="weather">
                            <i class="fas fa-cloud-sun-rain mr-1"></i> Agroklimat 14 Hari
                        </button>
                    </div>
                </div>
                <div class="card-body p-2 position-relative">
                    <div id="opt-map"></div>
                </div>
            </div>
        </div>

        <!-- Proporsi Pengendalian -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center">
                        <i class="material-icons text-info mr-2">pie_chart</i>
                        Metode Pengendalian Lapangan
                    </h6>
                </div>
                <div class="card-body d-flex flex-column justify-content-center p-3">
                    <div style="height: 280px; position: relative;">
                        <canvas id="chartMethods"></canvas>
                    </div>
                    <div class="mt-3 text-center small text-muted">
                        Upaya pencegahan mengedepankan Agens Pengendali Hayati (APH) dan eradikasi selektif sesuai prinsip PHT (Pengendalian Hama Terpadu).
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Dinamika Serangan vs Pengendalian -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center">
                <i class="material-icons text-primary mr-2">stacked_line_chart</i>
                Grafik Komparasi Bulanan: Keadaan Serangan Aktif (LKSJ) vs Kasus Baru (LTSJ) vs Pengendalian (Ha)
            </h6>
        </div>
        <div class="card-body p-4">
            <div style="height: 270px; position: relative;">
                <canvas id="chartMonthlyOpt"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Data Rinci -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center">
                <i class="material-icons text-secondary mr-2">table_chart</i>
                Data Rekapitulasi Laporan Serangan OPT Sesuai Standar Juknis POPT
            </h6>
            <div id="table-info-counter" class="small text-muted font-weight-bold"></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0 text-left align-middle" id="opt-table">
                <thead class="bg-light text-uppercase font-weight-bold text-muted small">
                    <tr>
                        <th class="py-3 px-3">No</th>
                        <th class="py-3 px-3">Waktu</th>
                        <th class="py-3 px-3">Kecamatan / Desa</th>
                        <th class="py-3 px-3">Komoditas / Varietas</th>
                        <th class="py-3 px-3">Jenis OPT</th>
                        <th class="py-3 px-3 text-right">Serangan Aktif (LKSJ)</th>
                        <th class="py-3 px-3 text-right">Kasus Baru (LTSJ)</th>
                        <th class="py-3 px-3 text-right">Puso</th>
                        <th class="py-3 px-3 text-right">Waspada</th>
                        <th class="py-3 px-3 text-right">Pengendalian</th>
                    </tr>
                </thead>
                <tbody id="opt-table-body">
                    <tr>
                        <td colspan="10" class="text-center py-4 text-muted">Memuat data kejadian OPT...</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <!-- Pagination Controls -->
        <div class="d-flex justify-content-between align-items-center p-3 border-top bg-light" id="opt-pagination-container">
            <div class="small text-muted" id="pagination-text"></div>
            <ul class="pagination pagination-sm m-0" id="pagination-links"></ul>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
$(document).ready(function() {
    let optMap = null;
    let geojsonLayer = null;
    let spotPointsLayer = null;
    let chartMonthlyOpt = null;
    let chartMethods = null;
    let currentMapData = {};
    let currentWeatherData = {};
    let currentSpotPoints = [];
    let currentMapMode = 'opt'; // 'opt', 'points', or 'weather'
    let currentPage = 1;

    // Inisialisasi Select2 Filter Modern
    $('#filter-year, #filter-month, #filter-period, #filter-opt, #filter-commodity').select2({
        width: '100%'
    });
    $('#filter-district').select2({
        width: '100%',
        placeholder: 'Pilih Kecamatan...',
        allowClear: true,
        closeOnSelect: false
    });

    // Helper warna zonasi risiko EWS (4 Tingkat Standar Nasional)
    function getEwsColor(status) {
        if (status === 'danger') return '#ef4444'; // Merah: Awas / Bahaya Eksplosi
        if (status === 'alert') return '#ea580c';  // Oranye: Siaga
        if (status === 'warning') return '#f59e0b'; // Kuning: Waspada
        return '#10b981'; // Hijau: Aman
    }

    // Helper warna ramalan cuaca (Biru)
    function getWeatherColor(info) {
        if (!info) return '#e2e8f0';
        if (info.is_kondusif) return '#0284c7'; // Sangat Rawan Jamur/Hama (Biru Tua)
        if (info.total_hujan > 30) return '#38bdf8'; // Hujan Sedang (Biru Muda)
        if (info.total_hujan > 5) return '#bae6fd';  // Hujan Ringan
        return '#f1f5f9'; // Kering/Normal
    }

    // Update gaya tampilan peta Leaflet sesuai mode aktif
    function updateMapStyles() {
        if (!geojsonLayer) return;

        if (currentMapMode === 'points') {
            // Mode Titik Sebaran GPS: sembunyikan atau transparankan poligon kecamatan
            geojsonLayer.eachLayer(function(layer) {
                layer.setStyle({ fillOpacity: 0.1, weight: 1, color: '#94a3b8' });
            });
            renderSpotPoints();
            return;
        }

        // Jika bukan mode points, bersihkan layer titik
        if (spotPointsLayer && optMap.hasLayer(spotPointsLayer)) {
            optMap.removeLayer(spotPointsLayer);
        }

        geojsonLayer.eachLayer(function(layer) {
            let f = layer.feature;
            let kec = (f.properties.NAME_3 || f.properties.KECAMATAN || f.properties.WADMKC || f.properties.name || '').toLowerCase().trim();
            let displayName = f.properties.NAME_3 || f.properties.KECAMATAN || f.properties.WADMKC || kec;

            if (currentMapMode === 'opt') {
                let info = currentMapData[kec] || { status: 'safe', cri: 0, lksj: 0, ltsj: 0, lksp: 0, waspada: 0, kendal: 0, sembuh: 0, ratio: 100 };
                layer.setStyle({ fillColor: getEwsColor(info.status), fillOpacity: 0.75, weight: 1.5, color: '#ffffff' });

                let badgeClass = info.status === 'danger' ? 'danger' : (info.status === 'alert' ? 'warning' : (info.status === 'warning' ? 'warning' : 'success'));
                let statusLabel = info.status === 'danger' ? 'AWAS / BAHAYA' : (info.status === 'alert' ? 'SIAGA' : (info.status === 'warning' ? 'WASPADA' : 'AMAN'));

                layer.setPopupContent(
                    '<div style="min-width: 200px;">' +
                    '<h6 class="font-weight-bold mb-1 text-dark">' + displayName.toUpperCase() + '</h6>' +
                    '<span class="badge badge-' + badgeClass + ' mb-2 text-uppercase">Status EWS: ' + statusLabel + ' (Skor ' + info.cri + ')</span><br>' +
                    '<div class="small" style="line-height: 1.6;">' +
                    '• Serangan Aktif (LKSJ): <strong>' + info.lksj.toLocaleString('id-ID') + ' Ha</strong><br>' +
                    '• Kasus Baru (LTSJ): <strong>' + info.ltsj.toLocaleString('id-ID') + ' Ha</strong><br>' +
                    '• Kerusakan Puso: <strong class="text-danger">' + info.lksp.toLocaleString('id-ID') + ' Ha</strong><br>' +
                    '• Areal Waspada: <strong class="text-warning">' + info.waspada.toLocaleString('id-ID') + ' Ha</strong><br>' +
                    '• Tindakan Pengendali: <strong>' + info.kendal.toLocaleString('id-ID') + ' Ha</strong> (' + info.ratio + '%)<br>' +
                    '• Sembuh/Terkendali: <strong class="text-success">' + info.sembuh.toLocaleString('id-ID') + ' Ha</strong>' +
                    '</div></div>'
                );
            } else {
                let winfo = currentWeatherData[kec] || { total_hujan: 0, avg_rh: 0, is_kondusif: false, kondusif_days: 0 };
                layer.setStyle({ fillColor: getWeatherColor(winfo), fillOpacity: 0.75, weight: 1.5, color: '#ffffff' });

                let alertBadge = winfo.is_kondusif 
                    ? '<span class="badge badge-primary mb-2"><i class="fas fa-exclamation-triangle mr-1"></i>SANGAT RAWAN SPORA HAMA</span>' 
                    : '<span class="badge badge-light border mb-2">Cuaca Normal</span>';

                layer.setPopupContent(
                    '<div style="min-width: 200px;">' +
                    '<h6 class="font-weight-bold mb-1 text-dark">' + displayName.toUpperCase() + '</h6>' +
                    alertBadge + '<br>' +
                    '<div class="small" style="line-height: 1.6;">' +
                    '• Proyeksi Hujan 14 Hari: <strong>' + winfo.total_hujan + ' mm</strong><br>' +
                    '• Kelembapan Rata-rata: <strong>' + winfo.avg_rh + '%</strong><br>' +
                    '• Hari Ekstrem (RH>85%): <strong>' + winfo.kondusif_days + ' Hari</strong>' +
                    '</div></div>'
                );
            }
        });
    }

    // Render Titik Koordinat Spot Sebaran GPS
    function renderSpotPoints() {
        if (!optMap) return;
        if (spotPointsLayer && optMap.hasLayer(spotPointsLayer)) {
            optMap.removeLayer(spotPointsLayer);
        }

        spotPointsLayer = L.layerGroup();

        if (currentSpotPoints.length === 0) {
            return;
        }

        currentSpotPoints.forEach(function(pt) {
            let lat = parseFloat(pt.lat);
            let lng = parseFloat(pt.lng);
            if (isNaN(lat) || isNaN(lng)) return;

            let markerColor = '#ef4444';
            let optUpper = (pt.opt || '').toUpperCase();
            if (optUpper.includes('WBC')) markerColor = '#dc2626';
            else if (optUpper.includes('PBP')) markerColor = '#2563eb';
            else if (optUpper.includes('TIKUS')) markerColor = '#9333ea';
            else if (optUpper.includes('HDB') || optUpper.includes('KRESEK')) markerColor = '#d97706';
            else if (optUpper.includes('BLAS')) markerColor = '#059669';

            let circle = L.circleMarker([lat, lng], {
                radius: 6,
                fillColor: markerColor,
                color: '#ffffff',
                weight: 1.5,
                opacity: 1,
                fillOpacity: 0.85
            });

            circle.bindPopup(
                '<div style="min-width: 180px;">' +
                '<h6 class="font-weight-bold mb-1 text-dark">' + (pt.opt || 'Hama') + ' - ' + (pt.komoditas || 'Pangan') + '</h6>' +
                '<span class="badge badge-primary mb-2">' + (pt.kecamatan || '') + (pt.desa ? ' / ' + pt.desa : '') + '</span><br>' +
                '<div class="small" style="line-height: 1.6;">' +
                '• Serangan Aktif: <strong>' + (parseFloat(pt.lksj || 0)).toFixed(2) + ' Ha</strong><br>' +
                '• Kasus Baru: <strong>' + (parseFloat(pt.ltsj || 0)).toFixed(2) + ' Ha</strong><br>' +
                '• Areal Waspada: <strong>' + (parseFloat(pt.waspada || 0)).toFixed(2) + ' Ha</strong><br>' +
                '• Periode: Thn ' + pt.tahun + ' Bln ' + pt.bulan + ' (P' + pt.periode + ')<br>' +
                '• GPS: ' + lat.toFixed(5) + ', ' + lng.toFixed(5) +
                '</div></div>'
            );

            spotPointsLayer.addLayer(circle);
        });

        spotPointsLayer.addTo(optMap);
    }

    function loadWeatherData() {
        $.getJSON('{{ route("dashboard.opt.weather") }}', function(res) {
            currentWeatherData = res.weather_map || {};
            if (currentMapMode === 'weather') {
                updateMapStyles();
            }
        });
    }

    // Inisialisasi Peta Leaflet EWS
    function initMap() {
        if (optMap) return;
        optMap = L.map('opt-map').setView([-8.35, 114.25], 10);
        
        // 1. Base Layer OpenStreetMap Standar
        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
        }).addTo(optMap);

        // 2. Base Layer Citra Satelit Esri
        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
        });

        const baseMaps = {
            "🗺️ Peta Standar (OSM)": osmLayer,
            "🛰️ Citra Satelit (Esri)": satelliteLayer
        };
        L.control.layers(baseMaps, null, { position: 'topright' }).addTo(optMap);

        // Tambah Legend EWS 4 Level
        let legend = L.control({position: 'bottomright'});
        legend.onAdd = function (map) {
            let div = L.DomUtil.create('div', 'leaflet-opt-legend');
            div.innerHTML = '<strong>Status Zonasi EWS OPT</strong><br>' +
                '<i style="background:#ef4444"></i> <strong>Awas / Bahaya (Puso/Eksplosi)</strong><br>' +
                '<i style="background:#ea580c"></i> <strong>Siaga (Gerdal Mendesak)</strong><br>' +
                '<i style="background:#f59e0b"></i> <strong>Waspada (Monitoring Intensif)</strong><br>' +
                '<i style="background:#10b981"></i> <strong>Aman (Terkendali)</strong>';
            return div;
        };
        legend.addTo(optMap);

        loadGeojson();
    }

    // Muat Boundary GeoJSON Banyuwangi
    function loadGeojson() {
        $.getJSON('/district_boundaries.geojson', function(data) {
            if (geojsonLayer) optMap.removeLayer(geojsonLayer);

            geojsonLayer = L.geoJson(data, {
                style: function(feature) {
                    let kecName = (feature.properties.NAME_3 || feature.properties.KECAMATAN || feature.properties.WADMKC || feature.properties.name || '').toLowerCase().trim();
                    let info = currentMapData[kecName] || { status: 'safe', lksj: 0 };
                    return {
                        fillColor: getEwsColor(info.status),
                        weight: 1.5,
                        opacity: 1,
                        color: '#ffffff',
                        dashArray: '3',
                        fillOpacity: 0.75
                    };
                },
                onEachFeature: function(feature, layer) {
                    let kecName = feature.properties.NAME_3 || feature.properties.KECAMATAN || feature.properties.WADMKC || feature.properties.name || 'Kecamatan';
                    let norm = kecName.toLowerCase().trim();
                    let info = currentMapData[norm] || { status: 'safe', cri: 0, lksj: 0, ltsj: 0, lksp: 0, waspada: 0, kendal: 0, sembuh: 0, ratio: 100 };

                    let badgeClass = info.status === 'danger' ? 'danger' : (info.status === 'alert' ? 'warning' : (info.status === 'warning' ? 'warning' : 'success'));
                    let statusLabel = info.status === 'danger' ? 'AWAS / BAHAYA' : (info.status === 'alert' ? 'SIAGA' : (info.status === 'warning' ? 'WASPADA' : 'AMAN'));

                    layer.bindPopup(
                        '<div style="min-width: 200px;">' +
                        '<h6 class="font-weight-bold mb-1 text-dark">' + kecName.toUpperCase() + '</h6>' +
                        '<span class="badge badge-' + badgeClass + ' mb-2 text-uppercase">Status EWS: ' + statusLabel + ' (Skor ' + info.cri + ')</span><br>' +
                        '<div class="small" style="line-height: 1.6;">' +
                        '• Serangan Aktif (LKSJ): <strong>' + info.lksj.toLocaleString('id-ID') + ' Ha</strong><br>' +
                        '• Kasus Baru (LTSJ): <strong>' + info.ltsj.toLocaleString('id-ID') + ' Ha</strong><br>' +
                        '• Kerusakan Puso: <strong class="text-danger">' + info.lksp.toLocaleString('id-ID') + ' Ha</strong><br>' +
                        '• Areal Waspada: <strong class="text-warning">' + info.waspada.toLocaleString('id-ID') + ' Ha</strong><br>' +
                        '• Tindakan Pengendali: <strong>' + info.kendal.toLocaleString('id-ID') + ' Ha</strong> (' + info.ratio + '%)<br>' +
                        '• Sembuh/Terkendali: <strong class="text-success">' + info.sembuh.toLocaleString('id-ID') + ' Ha</strong>' +
                        '</div></div>'
                    );
                    
                    layer.on({
                        mouseover: function(e) {
                            if (currentMapMode !== 'points') {
                                let l = e.target;
                                l.setStyle({ weight: 3, color: '#334155', fillOpacity: 0.95 });
                                l.bringToFront();
                            }
                        },
                        mouseout: function(e) {
                            if (currentMapMode !== 'points') {
                                geojsonLayer.resetStyle(e.target);
                            }
                        }
                    });
                }
            }).addTo(optMap);

            optMap.fitBounds(geojsonLayer.getBounds());
        }).fail(function() {
            console.warn('Gagal memuat boundary GeoJSON.');
        });
    }

    // Muat Data OPT dari Server
    function loadOptData(page = 1) {
        currentPage = page;
        let year = $('#filter-year').val();
        let month = $('#filter-month').val();
        let period = $('#filter-period').val();
        let opt = $('#filter-opt').val();
        let commodity = $('#filter-commodity').val();
        let district = $('#filter-district').val();

        $('#opt-table-body').html('<tr><td colspan="10" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat data OPT...</td></tr>');

        $.ajax({
            url: '{{ route("dashboard.opt.data") }}',
            type: 'GET',
            data: {
                year: year,
                month: month,
                periode: period,
                opt: opt,
                commodity: commodity,
                district: district,
                page: page
            },
            success: function(res) {
                // 1. Update KPI Cards
                $('#kpi-total-lksj').text(res.kpi.total_lksj + ' Ha');
                $('#kpi-total-ltsj').text(res.kpi.total_ltsj + ' Ha');
                $('#kpi-total-waspada').text(res.kpi.total_waspada + ' Ha');
                $('#kpi-wsi-label').text(res.kpi.wsi + '%');
                $('#kpi-total-lksp').text(res.kpi.total_lksp + ' Ha');
                $('#kpi-total-ltsp').text(res.kpi.total_ltsp + ' Ha');
                $('#kpi-total-kendal').text(res.kpi.total_kendal + ' Ha');
                $('#kpi-total-sembuh').text(res.kpi.total_terkendali + ' Ha');
                $('#kpi-control-ratio').text(res.kpi.control_ratio + '%');
                $('#kpi-dominant-opt-label').text('Dominan: ' + res.kpi.dominant_opt + ' (' + res.kpi.dominant_opt_ha + ' Ha)');

                let ratioVal = parseFloat(res.kpi.control_ratio);
                let badgeEl = $('#kpi-control-badge');
                if (ratioVal >= 80) {
                    badgeEl.removeClass('badge-warning badge-danger').addClass('badge-success').text('Terkendali Baik');
                } else if (ratioVal >= 50) {
                    badgeEl.removeClass('badge-success badge-danger').addClass('badge-warning').text('Perlu Penguatan');
                } else {
                    badgeEl.removeClass('badge-success badge-warning').addClass('badge-danger').text('Bahaya / Kritis');
                }

                // 2. Update Map Data & Spot Points
                currentMapData = res.map_districts || {};
                currentSpotPoints = res.spot_points || [];
                updateMapStyles();

                // 3. Update Chart Monthly Comparison
                renderChartMonthlyOpt(res.chart_monthly);

                // 4. Update Chart Methods
                renderChartMethods(res.chart_control_methods);

                // 5. Update Tabel & Pagination
                renderTable(res.table);
            },
            error: function(err) {
                console.error(err);
                $('#opt-table-body').html('<tr><td colspan="10" class="text-center py-4 text-danger">Gagal memuat data kejadian OPT.</td></tr>');
            }
        });
    }

    // Render Chart Bulanan (Keadaan Serangan Aktif vs Kasus Baru vs Pengendalian)
    function renderChartMonthlyOpt(monthlyData) {
        let ctx = document.getElementById('chartMonthlyOpt').getContext('2d');
        let labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        if (chartMonthlyOpt) {
            chartMonthlyOpt.data.datasets[0].data = monthlyData.keadaan || monthlyData.serangan;
            chartMonthlyOpt.data.datasets[1].data = monthlyData.serangan;
            chartMonthlyOpt.data.datasets[2].data = monthlyData.pengendalian;
            chartMonthlyOpt.update();
            return;
        }

        chartMonthlyOpt = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Serangan Aktif / LKSJ (Ha)',
                        data: monthlyData.keadaan || monthlyData.serangan,
                        backgroundColor: 'rgba(239, 68, 68, 0.75)',
                        borderColor: '#ef4444',
                        borderWidth: 1.5,
                        borderRadius: 6
                    },
                    {
                        type: 'line',
                        label: 'Kasus Baru / LTSJ (Ha)',
                        data: monthlyData.serangan,
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 2,
                        tension: 0.3,
                        pointRadius: 4,
                        fill: false
                    },
                    {
                        label: 'Tindakan Pengendalian (Ha)',
                        data: monthlyData.pengendalian,
                        backgroundColor: 'rgba(16, 185, 129, 0.75)',
                        borderColor: '#10b981',
                        borderWidth: 1.5,
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(val) { return val.toLocaleString('id-ID') + ' Ha'; }
                        }
                    }
                }
            }
        });
    }

    // Render Chart Metode Pengendalian
    function renderChartMethods(methodsData) {
        let ctx = document.getElementById('chartMethods').getContext('2d');
        let labels = Object.keys(methodsData);
        let values = Object.values(methodsData);
        let colors = ['#ef4444', '#10b981', '#6b7280', '#f59e0b'];

        if (chartMethods) {
            chartMethods.data.labels = labels;
            chartMethods.data.datasets[0].data = values;
            chartMethods.update();
            return;
        }

        chartMethods = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 10 } }
                    }
                }
            }
        });
    }

    // Render Tabel Rinci
    function renderTable(tableData) {
        let rows = tableData.data || [];
        let html = '';

        if (rows.length === 0) {
            html = '<tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada data kejadian serangan untuk filter ini.</td></tr>';
        } else {
            let startNo = (tableData.current_page - 1) * tableData.per_page;
            rows.forEach(function(r, idx) {
                let lksjVal = parseFloat(r.lksj || 0);
                let ltsjVal = parseFloat(r.ltsj || 0);
                let pusoVal = parseFloat(r.lksp || r.ltsp || 0);
                let waspadaVal = parseFloat(r.waspada || 0);
                let pusoHtml = pusoVal > 0 
                    ? '<span class="text-danger font-weight-bold">' + pusoVal.toFixed(2) + ' Ha</span>' 
                    : '<span class="text-muted">0 Ha</span>';

                let desaLabel = r.desa ? ' / ' + r.desa : '';

                html += '<tr>' +
                    '<td class="py-2 px-3 font-weight-bold text-muted">' + (startNo + idx + 1) + '</td>' +
                    '<td class="py-2 px-3"><span class="badge badge-light border">Thn ' + r.tahun + ' Bln ' + r.bulan + ' (P' + r.periode + ')</span></td>' +
                    '<td class="py-2 px-3 font-weight-bold text-dark">' + r.kecamatan + desaLabel + '</td>' +
                    '<td class="py-2 px-3">' + r.komoditas + (r.varietas && r.varietas !== '0.0' ? ' <small class="text-muted">(' + r.varietas + ')</small>' : '') + '</td>' +
                    '<td class="py-2 px-3"><span class="badge badge-pill badge-danger px-2 py-1">' + r.opt + '</span></td>' +
                    '<td class="py-2 px-3 text-right font-weight-bold text-danger">' + lksjVal.toLocaleString('id-ID', { minimumFractionDigits: 2 }) + ' Ha</td>' +
                    '<td class="py-2 px-3 text-right font-weight-bold text-info">' + ltsjVal.toLocaleString('id-ID', { minimumFractionDigits: 2 }) + ' Ha</td>' +
                    '<td class="py-2 px-3 text-right">' + pusoHtml + '</td>' +
                    '<td class="py-2 px-3 text-right text-warning font-weight-bold">' + waspadaVal.toLocaleString('id-ID', { minimumFractionDigits: 2 }) + ' Ha</td>' +
                    '<td class="py-2 px-3 text-right font-weight-bold text-success">' + parseFloat(r.jumlah_pengendali || 0).toLocaleString('id-ID', { minimumFractionDigits: 2 }) + ' Ha</td>' +
                '</tr>';
            });
        }

        $('#opt-table-body').html(html);
        $('#table-info-counter').text('Menampilkan ' + (tableData.from || 0) + ' - ' + (tableData.to || 0) + ' dari ' + (tableData.total || 0) + ' data');

        // Pagination links
        let pagHtml = '';
        if (tableData.prev_page_url) {
            pagHtml += '<li class="page-item"><a class="page-link page-nav" href="javascript:void(0)" data-page="' + (tableData.current_page - 1) + '">&laquo;</a></li>';
        } else {
            pagHtml += '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
        }

        let totalPages = tableData.last_page;
        let cur = tableData.current_page;
        let startP = Math.max(1, cur - 2);
        let endP = Math.min(totalPages, cur + 2);

        for (let p = startP; p <= endP; p++) {
            pagHtml += '<li class="page-item ' + (p === cur ? 'active' : '') + '"><a class="page-link page-nav" href="javascript:void(0)" data-page="' + p + '">' + p + '</a></li>';
        }

        if (tableData.next_page_url) {
            pagHtml += '<li class="page-item"><a class="page-link page-nav" href="javascript:void(0)" data-page="' + (tableData.current_page + 1) + '">&raquo;</a></li>';
        } else {
            pagHtml += '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
        }

        $('#pagination-links').html(pagHtml);
    }

    // TRIGGER MANUAL AI
    $('#btn-trigger-ai').on('click', function() {
        let btn = $(this);
        let originalHtml = btn.html();
        let year = $('#filter-year').val();
        let month = $('#filter-month').val();

        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menganalisis AI...');

        $.ajax({
            url: '{{ route("dashboard.opt.trigger-ai") }}',
            type: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                year: year,
                month: month
            },
            success: function(res) {
                btn.prop('disabled', false).html(originalHtml);
                if (res.success && res.data) {
                    let d = res.data;
                    // Update AI Card UI
                    let panel = $('#ai-recommendation-panel');
                    panel.removeClass('danger alert warning safe').addClass(d.risk_level);

                    let badge = $('#ai-risk-badge');
                    badge.removeClass('badge-danger badge-warning badge-success');
                    if (d.risk_level === 'danger') badge.addClass('badge-danger').text('Status: AWAS / BAHAYA OUTBREAK');
                    else if (d.risk_level === 'alert') badge.addClass('badge-warning').text('Status: SIAGA');
                    else if (d.risk_level === 'warning') badge.addClass('badge-warning').text('Status: WASPADA');
                    else badge.addClass('badge-success').text('Status: AMAN');

                    let modelLabel = d.source === 'gemini' ? ('Google Gemini ' + (d.model || '2.5-Flash') + ' (API Online)') : 'Local Heuristic Epidemiologi Engine';
                    $('#ai-model-label').text(modelLabel);
                    $('#ai-timestamp-label').html('Baru saja disinkronkan: <strong>' + d.created_at + '</strong> <span class="badge badge-primary border ml-1">MANUAL</span>');
                    $('#ai-executive-summary').text(d.executive_summary);

                    // Update recommendations list
                    let recHtml = '';
                    (d.mitigation_recommendations || []).forEach(function(r) {
                        recHtml += '<li>' + r + '</li>';
                    });
                    $('#ai-recommendations-list').html(recHtml);

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Analisis AI Berhasil!',
                            text: 'Pola serangan OPT dan peta zonasi risiko berhasil diinferensi dan diperbarui.',
                            timer: 2500,
                            showConfirmButton: false
                        });
                    }
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalHtml);
                alert('Gagal menjalankan analisis AI: ' + (xhr.responseJSON ? xhr.responseJSON.message : xhr.statusText));
            }
        });
    });

    // Event Listeners Filter
    $('#filter-year, #filter-month, #filter-period, #filter-opt, #filter-commodity, #filter-district').on('change', function() {
        loadOptData(1);
    });

    $('#btn-reset-filter').on('click', function() {
        $('#filter-month').val('').trigger('change.select2');
        $('#filter-period').val('').trigger('change.select2');
        $('#filter-opt').val('').trigger('change.select2');
        $('#filter-commodity').val('').trigger('change.select2');
        $('#filter-district').val(null).trigger('change.select2');
        loadOptData(1);
    });

    $(document).on('click', '.page-nav', function(e) {
        e.preventDefault();
        let targetPage = $(this).data('page');
        loadOptData(targetPage);
    });

    // Toggle Mode Peta (Zonasi EWS vs Titik Sebaran GPS vs Agroklimat Cuaca)
    $('.btn-map-mode').on('click', function() {
        $('.btn-map-mode').removeClass('btn-primary active').addClass('btn-outline-primary');
        $(this).removeClass('btn-outline-primary').addClass('btn-primary active');
        currentMapMode = $(this).data('mode');

        if (currentMapMode === 'weather') {
            $('#map-header-icon').removeClass('text-danger text-primary').addClass('text-info').text('cloud');
            $('#map-header-title').text('Peta Proyeksi Agroklimat 14 Hari (Open-Meteo) & Kerawanan Hama');
            $('.leaflet-opt-legend').html('<strong>Proyeksi Cuaca 14 Hari</strong><br>' +
                '<i style="background:#0284c7"></i> <strong>Sangat Rawan (RH>85% & Hujan)</strong><br>' +
                '<i style="background:#38bdf8"></i> <strong>Hujan Sedang (>30mm)</strong><br>' +
                '<i style="background:#bae6fd"></i> <strong>Hujan Ringan (>5mm)</strong><br>' +
                '<i style="background:#f1f5f9"></i> <strong>Kering / Normal</strong>');
        } else if (currentMapMode === 'points') {
            $('#map-header-icon').removeClass('text-danger text-info').addClass('text-primary').text('location_on');
            $('#map-header-title').text('Peta Titik Sebaran Pengamatan Lapangan GPS Terverifikasi');
            $('.leaflet-opt-legend').html('<strong>Titik Spot Serangan OPT</strong><br>' +
                '<i style="background:#dc2626; border-radius:50%"></i> <strong>Wereng Batang Coklat (WBC)</strong><br>' +
                '<i style="background:#2563eb; border-radius:50%"></i> <strong>Penggerek Batang (PBP)</strong><br>' +
                '<i style="background:#9333ea; border-radius:50%"></i> <strong>Tikus Sawah</strong><br>' +
                '<i style="background:#d97706; border-radius:50%"></i> <strong>Hawar Daun Bakteri (HDB)</strong><br>' +
                '<i style="background:#059669; border-radius:50%"></i> <strong>Penyakit Blas / Jamur</strong>');
        } else {
            $('#map-header-icon').removeClass('text-info text-primary').addClass('text-danger').text('warning');
            $('#map-header-title').text('Peta Early Warning System (EWS) Zonasi Kerawanan OPT');
            $('.leaflet-opt-legend').html('<strong>Status Zonasi EWS OPT</strong><br>' +
                '<i style="background:#ef4444"></i> <strong>Awas / Bahaya (Puso/Eksplosi)</strong><br>' +
                '<i style="background:#ea580c"></i> <strong>Siaga (Gerdal Mendesak)</strong><br>' +
                '<i style="background:#f59e0b"></i> <strong>Waspada (Monitoring Intensif)</strong><br>' +
                '<i style="background:#10b981"></i> <strong>Aman (Terkendali)</strong>');
        }

        updateMapStyles();
    });

    // Tombol Tarik Cuaca 14 Hari (Open-Meteo Manual Trigger)
    $('#btn-sync-weather').on('click', function() {
        let btn = $(this);
        let orig = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menarik Cuaca...');

        $.ajax({
            url: '{{ route("dashboard.opt.sync-weather") }}',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}' },
            success: function(res) {
                btn.prop('disabled', false).html(orig);
                if (res.success) {
                    loadWeatherData();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Data Cuaca Terupdate!',
                            text: res.message,
                            timer: 3000,
                            showConfirmButton: false
                        });
                    }
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(orig);
                alert('Gagal menyinkronkan data cuaca Open-Meteo: ' + (xhr.responseJSON ? xhr.responseJSON.message : xhr.statusText));
            }
        });
    });

    // Inisialisasi Pertama Kali
    initMap();
    loadOptData(1);
    loadWeatherData();
});
</script>
@endpush
