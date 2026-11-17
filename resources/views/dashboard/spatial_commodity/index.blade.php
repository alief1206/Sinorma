@extends('dashboard.template')

@section('title', 'Kesesuaian Lahan & Spasial Komoditas')

@push('styles')
<style>
    /* Styling Peta GIS & Filter Bar Standar SINORMATANI */
    .gis-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        background: #ffffff;
        overflow: hidden;
    }
    #spatial-commodity-map {
        height: 600px;
        width: 100%;
        border-radius: 10px;
        z-index: 1;
        background: #eef2f7;
    }
    /* Select2 38px Template Standard */
    .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #d1d5db !important;
        border-radius: 8px !important;
        display: flex !important;
        align-items: center !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px !important;
        padding-left: 12px !important;
        font-size: 0.85rem !important;
        color: #1e293b !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
    }
    /* KPI Counters */
    .kpi-mini-card {
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 10px 14px;
        transition: transform 0.15s ease;
    }
    .kpi-mini-card:hover {
        transform: translateY(-2px);
        background: #ffffff;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    /* Legend Panel Leaflet */
    .leaflet-gis-legend {
        background: rgba(255, 255, 255, 0.95);
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        font-size: 11px;
        line-height: 18px;
        color: #1e293b;
        max-width: 250px;
    }
    .leaflet-gis-legend .legend-item {
        display: flex;
        align-items: center;
        margin-bottom: 4px;
    }
    .leaflet-gis-legend .color-box {
        width: 14px;
        height: 14px;
        border-radius: 3px;
        margin-right: 8px;
        flex-shrink: 0;
        border: 1px solid rgba(0,0,0,0.15);
    }
    /* Drawer Agronomic Info */
    .agronomic-drawer {
        max-height: 600px;
        overflow-y: auto;
    }
    .badge-regulation-subsidi {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #bbf7d0;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
    }
    .badge-regulation-nonsubsidi {
        background: #fef3c7;
        color: #b45309;
        border: 1px solid #fde68a;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
    }
    .suitability-badge-s1 { background: #10b981; color: #fff; }
    .suitability-badge-s2 { background: #3b82f6; color: #fff; }
    .suitability-badge-s3 { background: #f59e0b; color: #fff; }
    .suitability-badge-n  { background: #ef4444; color: #fff; }

    /* Tombol Aksi Utama Tema Emerald SINORMATANI */
    #btn-apply-analysis {
        background-color: #047857 !important;
        border-color: #047857 !important;
        color: #ffffff !important;
        transition: all 0.2s ease;
    }
    #btn-apply-analysis:hover {
        background-color: #065f46 !important;
        border-color: #065f46 !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(4, 120, 87, 0.28);
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">
    <!-- Header Halaman -->
    <div class="page-header row no-gutters py-3 align-items-center border-bottom mb-3">
        <div class="col-12 col-md-8">
            <span class="text-uppercase page-subtitle text-muted font-weight-bold">Produksi &amp; Komoditas Pertanian</span>
            <h4 class="page-title font-weight-bold text-dark m-0 d-flex align-items-center">
                <span>🗺️ KESESUAIAN LAHAN &amp; SPASIAL KOMODITAS</span>
                <span class="badge badge-success ml-2 font-weight-normal" style="font-size: 0.72rem; border-radius: 8px;">Multi-Layer GIS Terpadu</span>
            </h4>
        </div>
        <div class="col-12 col-md-4 text-md-right mt-2 mt-md-0">
            <span class="text-muted" style="font-size: 0.8rem;">
                <i class="fas fa-database text-success mr-1"></i> 15 SPT Tanah &bull; {{ number_format($kpi['total_poligon_lp2b'] ?? $kpi['total_poligon_lbs'] ?? 33359, 0, ',', '.') }} LP2B &bull; 1.751 Irigasi
            </span>
        </div>
    </div>

    <!-- Ringkasan Metrik Geospasial (KPI Agregat) -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Satuan Peta Tanah</div>
                        <h5 class="font-weight-bold text-dark mb-0 mt-1">{{ $kpi['total_spt'] }} <small class="text-muted" style="font-size: 0.75rem;">SPT Resmi</small></h5>
                    </div>
                    <div style="font-size: 24px; color: #d97706;">🌋</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Lahan LP2B 2026</div>
                        <h5 class="font-weight-bold text-success mb-0 mt-1">{{ number_format($kpi['total_poligon_lp2b'] ?? $kpi['total_poligon_lbs'], 0, ',', '.') }} <small class="text-muted" style="font-size: 0.75rem;">Poligon</small></h5>
                    </div>
                    <div style="font-size: 24px; color: #16a34a;">🌾</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Jaringan Irigasi PU</div>
                        <h5 class="font-weight-bold text-info mb-0 mt-1">{{ number_format($kpi['total_aset_irigasi'], 0, ',', '.') }} <small class="text-muted" style="font-size: 0.75rem;">Aset KORSDA</small></h5>
                    </div>
                    <div style="font-size: 24px; color: #0284c7;">💧</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Kelompok Tani GPS</div>
                        <h5 class="font-weight-bold text-success mb-0 mt-1">{{ number_format($kpi['total_poktan'], 0, ',', '.') }} <small class="text-muted" style="font-size: 0.75rem;">Poktan</small></h5>
                    </div>
                    <div style="font-size: 24px; color: #16a34a;">📍</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar Interaktif: Komoditas, Musim Tanam, Kecamatan, & Desa -->
    <div class="card gis-card mb-3 p-3">
        <div class="row align-items-center">
            <!-- Komoditas Utama -->
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-seedling text-success mr-1"></i> Komoditas Fokus
                </label>
                <select id="filter-commodity" class="form-control select2">
                    @foreach($commodities as $c)
                        <option value="{{ $c['id'] }}" data-subsidi="{{ $c['subsidi'] ? '1' : '0' }}" data-regulasi="{{ $c['regulasi'] }}" {{ $c['id'] === 'JAGUNG' ? 'selected' : '' }}>
                            {{ $c['icon'] }} {{ $c['name'] }} ({{ $c['subsidi'] ? 'Subsidi' : 'Non-Subsidi' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Musim Tanam (MT) -->
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-calendar-alt text-success mr-1"></i> Musim Tanam (MT)
                </label>
                <select id="filter-mt" class="form-control select2">
                    @foreach($seasons as $s)
                        <option value="{{ $s['id'] }}" {{ $s['id'] === 'MT1' ? 'selected' : '' }}>
                            {{ $s['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Kecamatan (Wajib untuk Memuat Poligon LP2B/BIG) -->
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-map-marker-alt text-danger mr-1"></i> Kecamatan (Filter Poligon LP2B)
                </label>
                <select id="filter-district" class="form-control select2">
                    <option value="">-- Seluruh Kabupaten (Overview) --</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}" data-name="{{ $d->name }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Tombol Aksi -->
            <div class="col-12 col-md-3 text-md-right mt-2 mt-md-0">
                <label class="d-none d-md-block text-transparent mb-1" style="font-size: 0.78rem;">Aksi</label>
                <button type="button" class="btn btn-outline-secondary btn-sm mr-1" id="btn-reset-filter" title="Reset Filter">
                    <i class="fas fa-sync-alt mr-1"></i> Reset
                </button>
                <button type="button" class="btn text-white btn-sm font-weight-bold shadow-sm" id="btn-apply-analysis" style="background-color: #047857; border-color: #047857;">
                    <i class="fas fa-search-location mr-1"></i> Muat Analisis
                </button>
            </div>
        </div>

        <!-- Banner Info Proteksi Memori & Regulasi Pupuk -->
        <div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between" style="font-size: 0.78rem;">
            <div id="regulation-badge-container">
                <span class="badge-regulation-subsidi mr-2">
                    <i class="fas fa-check-circle mr-1"></i> Status Regulasi: <b>Komoditas Pupuk Bersubsidi</b> (Permentan No. 10/2022)
                </span>
            </div>
            <div class="text-muted mt-1 mt-md-0">
                <i class="fas fa-shield-alt text-info mr-1"></i> 
                <span id="lbs-memory-hint">Pilih Kecamatan untuk memuat poligon detail Lahan LP2B &amp; Tutupan Lahan BIG.</span>
            </div>
        </div>
    </div>

    <!-- Alert / Peringatan Anomali Regulasi & Kesesuaian Lahan -->
    <div id="alert-anomali-container"></div>

    <!-- Layout Utama: Peta GIS di Kiri, Panel Analisis Efek Tanah di Kanan -->
    <div class="row">
        <!-- Kolom Peta GIS Multi-Layer (8 Kolom) -->
        <div class="col-12 col-xl-8 mb-4">
            <div class="card gis-card p-2 position-relative">
                <div id="spatial-commodity-map"></div>

                <!-- Indikator Loading Overlay Peta -->
                <div id="map-loading" class="position-absolute d-none" style="top:0; left:0; right:0; bottom:0; background:rgba(255,255,255,0.7); z-index:999; display:flex; align-items:center; justify-content:center;">
                    <div class="text-center">
                        <div class="spinner-border text-success" role="status"></div>
                        <div class="font-weight-bold text-dark mt-2" style="font-size:0.85rem;">Memuat Lapisan Spasial...</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Analisis Efek Tanah & Agroklimat (4 Kolom) -->
        <div class="col-12 col-xl-4 mb-4">
            <div class="card gis-card p-3 agronomic-drawer">
                <h6 class="font-weight-bold text-dark d-flex align-items-center mb-2" style="font-size: 0.95rem;">
                    <i class="fas fa-microscope text-success mr-2"></i>
                    <span>Analisis Efek Lahan ke Tanaman</span>
                </h6>
                <p class="text-muted mb-3" style="font-size: 0.78rem; line-height: 1.4;">
                    Evaluasi agronomi 15 SPT tanah terhadap komoditas <b id="lbl-active-commodity">Jagung</b> pada periode <b id="lbl-active-mt">MT-1 Rendengan</b>.
                </p>

                <!-- Box Cuaca Agroklimat Terkini -->
                <div class="card bg-light border-0 p-3 mb-3" id="agroklimat-box">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">
                            <i class="fas fa-cloud-sun-rain text-info mr-1"></i> Agroklimat Wilayah
                        </span>
                        <span class="badge badge-success" id="agro-location-badge" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Banyuwangi</span>
                    </div>
                    <div class="row no-gutters mt-2 text-center" style="font-size: 0.75rem;">
                        <div class="col-4 border-right">
                            <span class="text-muted">Curah Hujan</span>
                            <div class="font-weight-bold text-dark" id="agro-hujan">- mm/hari</div>
                        </div>
                        <div class="col-4 border-right">
                            <span class="text-muted">Suhu Rerata</span>
                            <div class="font-weight-bold text-dark" id="agro-suhu">- °C</div>
                        </div>
                        <div class="col-4">
                            <span class="text-muted">Risiko Genangan</span>
                            <div class="font-weight-bold" id="agro-risiko">-</div>
                        </div>
                    </div>
                </div>

                <!-- Rekap Data Petani Aktual vs LBS -->
                <div class="card bg-light border-0 p-3 mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">
                            <i class="fas fa-users text-success mr-1"></i> Data Pendaftaran Aktual
                        </span>
                        <span class="badge badge-success" id="farmer-active-mt">MT-1</span>
                    </div>
                    <div style="font-size: 0.78rem; line-height: 1.5;">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Total Petani Wilayah:</span>
                            <strong id="stat-total-petani">0 Orang</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Pendaftar Komoditas Ini:</span>
                            <strong id="stat-petani-komoditas" class="text-success">0 Orang (0%)</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Pembanding Padi Sawah:</span>
                            <strong id="stat-petani-padi" class="text-secondary">0 Orang</strong>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Zona Lindung LP2B:</span>
                            <strong id="stat-lbs-irigasi" class="text-success">0 Ha</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Cadangan / Non-LP2B:</span>
                            <strong id="stat-lbs-tadah" class="text-warning">0 Ha</strong>
                        </div>
                    </div>
                </div>

                <!-- Matriks Kesesuaian Lahan (Daftar SPT) -->
                <h6 class="font-weight-bold text-dark mb-2" style="font-size: 0.85rem;">
                    <i class="fas fa-layer-group text-secondary mr-1"></i> Matriks Kesesuaian 15 SPT Tanah
                </h6>
                <div id="suitability-accordion" style="font-size: 0.78rem;">
                    <!-- Konten SPT di-render via Javascript -->
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
(function() {
    'use strict';

    $(function() {
        const API_BASE = window.location.origin;
        const TOKEN = (typeof getAuthorization === 'function' ? getAuthorization() : 'Bearer ' + ((typeof Cookies !== 'undefined' ? Cookies.get("sinorma-access-token") : '') || ''));

        // Inisialisasi Select2
        if (typeof $.fn.select2 !== 'undefined') {
            $('.select2').select2({ width: '100%' });
        }

        let map = null;
        let baseMaps = {}, overlayMaps = {};
        let layerControl = null;

        // Layer Groups
        let layerTanah = null;
        let layerLbs = null;
        let layerBig = null;
        let layerIrigasi = null;
        let layerPoktanCluster = null;

        // Inisialisasi Peta Leaflet dengan Map Panes & PreferCanvas
        function initGisMap() {
            if (map) return;

            map = L.map('spatial-commodity-map', {
                zoomControl: true,
                preferCanvas: true, // ⚡ Render ringan via HTML5 Canvas
                fullscreenControl: true,
            }).setView([-8.22, 114.36], 10);

            // =========================================================================
            // LEAFLET MAP PANES (Z-INDEX STACKING RESMI)
            // =========================================================================
            // 1. Pane Bawah: SPT Tanah (Z-Index 350, fillOpacity 0.22)
            map.createPane('sptPane');
            map.getPane('sptPane').style.zIndex = 350;

            // 2. Pane Tengah-Bawah: LBS Sawah 2026 (Z-Index 400)
            map.createPane('lbsPane');
            map.getPane('lbsPane').style.zIndex = 400;

            // 3. Pane Tengah-Atas: Tutupan Lahan BIG (Z-Index 420)
            map.createPane('bigPane');
            map.getPane('bigPane').style.zIndex = 420;

            // 4. Pane Atas: Jaringan Irigasi PU (Z-Index 450)
            map.createPane('irigasiPane');
            map.getPane('irigasiPane').style.zIndex = 450;

            // 5. Pane Paling Atas: Marker Kelompok Tani (Z-Index 500)
            map.createPane('poktanPane');
            map.getPane('poktanPane').style.zIndex = 500;

            layerTanah = L.geoJSON(null, { pane: 'sptPane' });
            layerLbs = L.geoJSON(null, { pane: 'lbsPane' });
            layerBig = L.geoJSON(null, { pane: 'bigPane' });
            layerIrigasi = L.geoJSON(null, { pane: 'irigasiPane' });

            // Basemaps
            const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
            }).addTo(map);

            const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
            });

            baseMaps = {
                "🗺️ Peta Standar (OSM)": osm,
                "🛰️ Citra Satelit (Esri)": satellite
            };

            // MarkerCluster dengan chunkedLoading: true
            if (typeof L.markerClusterGroup !== 'undefined') {
                layerPoktanCluster = L.markerClusterGroup({
                    showCoverageOnHover: false,
                    spiderfyOnMaxZoom: true,
                    chunkedLoading: true, // ⚡ Pemuatan bertahap agar browser tidak freeze
                    clusterPane: 'poktanPane'
                });
            } else {
                layerPoktanCluster = L.layerGroup();
            }

            overlayMaps = {
                "🌋 <b>Satuan Peta Tanah (15 SPT)</b>": layerTanah,
                "🌾 <b>Lahan LP2B 2026 (Kab. Banyuwangi)</b>": layerLbs,
                "🌱 <b>Tutupan Lahan Ladang (BIG)</b>": layerBig,
                "💧 <b>Jaringan Irigasi PU (KORSDA)</b>": layerIrigasi,
                "📍 <b>Sebaran Kelompok Tani (Poktan)</b>": layerPoktanCluster,
            };

            layerControl = L.control.layers(baseMaps, overlayMaps, { position: 'topright', collapsed: false }).addTo(map);

            // Tambahkan Legenda
            addMapLegend();

            // Default Layer Tanah Aktif
            layerTanah.addTo(map);

            setTimeout(function() {
                if (map) map.invalidateSize();
            }, 300);
        }

        // Legenda Peta
        function addMapLegend() {
            const legend = L.control({ position: 'bottomleft' });
            legend.onAdd = function() {
                const div = L.DomUtil.create('div', 'leaflet-gis-legend');
                div.innerHTML = `
                    <div class="font-weight-bold mb-1" style="font-size:0.8rem;"><i class="fas fa-layer-group text-success mr-1"></i> Legenda Layer</div>
                    <div class="legend-item"><span class="color-box" style="background:#10b981;"></span> S1: Sangat Sesuai (Lahan Ideal)</div>
                    <div class="legend-item"><span class="color-box" style="background:#3b82f6;"></span> S2: Cukup Sesuai (Syarat Ringan)</div>
                    <div class="legend-item"><span class="color-box" style="background:#f59e0b;"></span> S3: Sesuai Marginal (Perlu Input)</div>
                    <div class="legend-item"><span class="color-box" style="background:#ef4444;"></span> N: Tidak Sesuai / Berisiko</div>
                    <hr style="margin:4px 0;">
                    <div class="legend-item"><span class="color-box" style="background:#15803d;"></span> LP2B Desa Tinggi (>500 Ha)</div>
                    <div class="legend-item"><span class="color-box" style="background:#22c55e;"></span> LP2B Desa Sedang (50-500 Ha)</div>
                    <div class="legend-item"><span class="color-box" style="background:#eab308;"></span> LP2B Desa Terbatas (<50 Ha)</div>
                    <div class="legend-item"><span class="color-box" style="background:#16a34a;"></span> Bidang LP2B Rinci / <span class="color-box" style="background:#f59e0b;"></span> Cadangan LCP2B</div>
                    <div class="legend-item"><span class="color-box" style="background:#94a3b8;"></span> Bukan LP2B / Non-Pertanian</div>
                    <div class="legend-item"><span class="color-box" style="background:#00d2d3; height:4px;"></span> Saluran Irigasi PU (KORSDA)</div>
                `;
                return div;
            };
            legend.addTo(map);
        }

        // Wrapper Fetch dengan Authorization Header
        async function fetchApi(url) {
            const res = await fetch(url, {
                headers: {
                    'Authorization': TOKEN,
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });
            return await res.json();
        }

        // 1. Muat Layer Satuan Peta Tanah (15 SPT)
        async function loadLayerTanah() {
            try {
                const data = await fetchApi(`${API_BASE}/dashboard/spatial-suitability/geojson?layer=tanah`);
                layerTanah.clearLayers();

                if (data && data.features) {
                    layerTanah.addData(data);
                    layerTanah.eachLayer(function(l) {
                        const p = l.feature.properties;
                        l.setStyle({
                            fillColor: p.warna_hex || '#D2B48C',
                            fillOpacity: 0.25,
                            color: '#78350f',
                            weight: 1.5,
                        });
                        l.bindPopup(`
                            <div style="min-width:220px; font-size:12px;">
                                <strong style="color:#b45309; font-size:13px;">SPT ${p.spt}: ${p.nama_tanah}</strong><br>
                                <span class="text-muted">Ordo Tanah:</span> <b>${p.ordo_tanah}</b><br>
                                <span class="text-muted">Tekstur:</span> ${p.tekstur_tanah}<br>
                                <span class="text-muted">Drainase:</span> <b>${p.drainase}</b><br>
                                <span class="text-muted">Kesuburan:</span> ${p.kesuburan}<br>
                                <hr style="margin:4px 0;">
                                <span class="text-muted">Kesesuaian:</span><br><i>${p.kesesuaian}</i><br>
                                <span class="text-muted">Sebaran:</span> ${p.sebaran} (${parseFloat(p.luas_ha).toLocaleString('id-ID')} Ha)
                            </div>
                        `);
                    });
                }
            } catch (e) {
                console.warn('Gagal memuat layer tanah:', e);
            }
        }

        let currentLbsMode = 'desa';

        // 2. Muat Layer Lahan LP2B 2026 (Hybrid Drill Down: Macro 217 Desa & Micro Bidang BBOX)
        async function loadLayerLbs(districtId) {
            if (!districtId) {
                // Di mode Seluruh Kabupaten:
                if (map && map.getZoom() >= 12) {
                    currentLbsMode = 'parcel';
                    const b = map.getBounds();
                    const bbox = `${b.getWest()},${b.getSouth()},${b.getEast()},${b.getNorth()}`;
                    return loadLayerLbsBbox(bbox);
                } else {
                    currentLbsMode = 'desa';
                    return loadLayerLbsOverview();
                }
            }

            currentLbsMode = 'district';
            $('#lbs-memory-hint').html('<span class="text-info"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat poligon lahan LP2B 2026 tingkat kecamatan...</span>');

            try {
                const data = await fetchApi(`${API_BASE}/dashboard/spatial-suitability/geojson?layer=lp2b&district_id=${districtId}`);
                layerLbs.clearLayers();

                if (data && data.features && data.features.length > 0) {
                    renderLbsFeatures(data);

                    // Aktifkan ke map jika belum
                    if (!map.hasLayer(layerLbs)) {
                        layerLbs.addTo(map);
                    }

                    // Zoom ke bounds poligon LP2B kecamatan
                    try {
                        const b = layerLbs.getBounds();
                        if (b.isValid()) map.fitBounds(b.pad(0.05));
                    } catch(e) {}

                    $('#lbs-memory-hint').html(`<span class="text-success"><i class="fas fa-check-circle mr-1"></i> ${data.features.length} Poligon LP2B kecamatan termuat aman.</span>`);
                } else {
                    $('#lbs-memory-hint').text(data.warning || 'Tidak ada data LP2B.');
                }
            } catch (e) {
                console.warn('Gagal memuat LP2B:', e);
                $('#lbs-memory-hint').text('Gagal memuat poligon LP2B.');
            }
        }

        async function loadLayerLbsOverview() {
            $('#lbs-memory-hint').html('<span class="text-info"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat ringkasan makro LP2B 217 Desa/Kelurahan...</span>');
            try {
                const data = await fetchApi(`${API_BASE}/dashboard/spatial-suitability/geojson?layer=lp2b_desa`);
                layerLbs.clearLayers();

                if (data && data.features && data.features.length > 0) {
                    renderLbsFeatures(data);
                    if (!map.hasLayer(layerLbs)) {
                        layerLbs.addTo(map);
                    }
                    $('#lbs-memory-hint').html('<span class="text-success"><i class="fas fa-check-circle mr-1"></i> Ringkasan makro LP2B 217 Desa aktif. <b>Klik desa</b> atau perbesar (zoom-in) untuk melihat bidang rinci.</span>');
                } else {
                    $('#lbs-memory-hint').text('Tidak ada data ringkasan LP2B.');
                }
            } catch (e) {
                console.warn('Gagal memuat ringkasan LP2B desa:', e);
                $('#lbs-memory-hint').text('Gagal memuat ringkasan LP2B desa.');
            }
        }

        async function loadLayerLbsBbox(bbox) {
            try {
                const data = await fetchApi(`${API_BASE}/dashboard/spatial-suitability/geojson?layer=lp2b&bbox=${bbox}`);
                layerLbs.clearLayers();

                if (data && data.features && data.features.length > 0) {
                    renderLbsFeatures(data);
                    if (!map.hasLayer(layerLbs)) {
                        layerLbs.addTo(map);
                    }
                    $('#lbs-memory-hint').html(`<span class="text-success"><i class="fas fa-check-circle mr-1"></i> ${data.features.length} Bidang LP2B aktif di layar (BBOX).</span>`);
                } else {
                    $('#lbs-memory-hint').html('<span class="text-muted"><i class="fas fa-info-circle mr-1"></i> Tidak ada bidang LP2B di area layar ini.</span>');
                }
            } catch (e) {
                console.warn('Gagal memuat LP2B BBOX:', e);
            }
        }

        function renderLbsFeatures(data) {
            layerLbs.addData(data);
            const isDesaOverview = data.features && data.features[0] && data.features[0].properties && data.features[0].properties.layer === 'lp2b_desa';

            layerLbs.eachLayer(function(l) {
                const p = l.feature.properties;

                if (isDesaOverview) {
                    // Tampilan Choropleth Makro Desa
                    const fillCol = p.warna_hex || '#16A34A';
                    l.setStyle({
                        fillColor: fillCol,
                        fillOpacity: 0.45,
                        color: '#ffffff',
                        weight: 1.2,
                    });

                    l.on({
                        mouseover: function(e) {
                            e.target.setStyle({ weight: 2.5, color: '#0f172a', fillOpacity: 0.65 });
                        },
                        mouseout: function(e) {
                            e.target.setStyle({ weight: 1.2, color: '#ffffff', fillOpacity: 0.45 });
                        },
                        click: function(e) {
                            map.fitBounds(e.target.getBounds());
                        }
                    });

                    l.bindPopup(`
                        <div style="min-width:220px; font-size:12px;">
                            <div style="font-weight:700; font-size:13px; color:#15803d; border-bottom:1px solid #e2e8f0; padding-bottom:4px; margin-bottom:6px;">
                                Desa ${p.village_name}, Kec. ${p.district_name}
                            </div>
                            <div style="margin-bottom:3px;"><span class="text-muted">Luas LP2B:</span> <b>${parseFloat(p.luas_lp2b || 0).toLocaleString('id-ID')} Ha</b> <small class="text-muted">(${p.bidang_lp2b} bidang)</small></div>
                            <div style="margin-bottom:3px;"><span class="text-muted">Cadangan (LCP2B):</span> <b>${parseFloat(p.luas_lcp2b || 0).toLocaleString('id-ID')} Ha</b> <small class="text-muted">(${p.bidang_lcp2b} bidang)</small></div>
                            <div style="margin-bottom:3px;"><span class="text-muted">Bukan LP2B:</span> <b>${parseFloat(p.luas_non_lp2b || 0).toLocaleString('id-ID')} Ha</b> <small class="text-muted">(${p.bidang_non_lp2b} bidang)</small></div>
                            <div style="margin-bottom:6px;"><span class="text-muted">Total Sawah:</span> <b>${parseFloat(p.total_luas || 0).toLocaleString('id-ID')} Ha</b> <small class="text-muted">(${p.total_bidang} bidang)</small></div>
                            <div style="background:#f1f5f9; padding:4px 8px; border-radius:4px; font-size:11px; margin-bottom:8px;">
                                Proporsi LP2B: <b>${p.persentase_lp2b}%</b>
                            </div>
                            <button class="btn btn-xs btn-success w-100" onclick="map.fitBounds(map._layers[${l._leaflet_id}].getBounds())">
                                <i class="fas fa-search-plus mr-1"></i> Zoom & Lihat Bidang Rinci
                            </button>
                        </div>
                    `);
                } else {
                    // Tampilan Mikro Bidang LP2B (Individual Parcel)
                    const fillCol = p.warna_hex || (p.is_lp2b ? '#16A34A' : '#F59E0B');
                    l.setStyle({
                        fillColor: fillCol,
                        fillOpacity: 0.35,
                        color: p.is_lp2b ? '#15803d' : '#d97706',
                        weight: 1.5,
                    });
                    l.bindPopup(`
                        <div style="min-width:200px; font-size:12px;">
                            <strong style="color:#15803d;">${p.village_name} (${p.district_name})</strong><br>
                            <span class="text-muted">Status LP2B:</span> <b>${p.status_lp2b || p.lp2b || '-'}</b><br>
                            <span class="text-muted">Status LBS:</span> <b>${p.status_lbs || p.lbs || '-'}</b><br>
                            <span class="text-muted">Luas Poligon:</span> <b>${p.luas_ha} Ha</b><br>
                            <span class="badge ${p.is_lp2b ? 'badge-success' : 'badge-warning'} mt-1">Lahan LP2B 2026</span>
                        </div>
                    `);
                }
            });
        }

        // 3. Muat Layer Tutupan Lahan Ladang (BIG)
        async function loadLayerTutupanBig(districtId) {
            if (!districtId) {
                if (map && map.getZoom() >= 12) {
                    const b = map.getBounds();
                    const bbox = `${b.getWest()},${b.getSouth()},${b.getEast()},${b.getNorth()}`;
                    return loadLayerTutupanBigBbox(bbox);
                } else {
                    layerBig.clearLayers();
                    return;
                }
            }

            try {
                const data = await fetchApi(`${API_BASE}/dashboard/spatial-suitability/geojson?layer=tutupan_big&district_id=${districtId}`);
                layerBig.clearLayers();
                if (data && data.features && data.features.length > 0) {
                    renderBigFeatures(data);
                    if (!map.hasLayer(layerBig)) {
                        layerBig.addTo(map);
                    }
                }
            } catch (e) {
                console.warn('Gagal memuat tutupan lahan BIG:', e);
            }
        }

        async function loadLayerTutupanBigBbox(bbox) {
            try {
                const data = await fetchApi(`${API_BASE}/dashboard/spatial-suitability/geojson?layer=tutupan_big&bbox=${bbox}`);
                layerBig.clearLayers();
                if (data && data.features && data.features.length > 0) {
                    renderBigFeatures(data);
                    if (!map.hasLayer(layerBig)) {
                        layerBig.addTo(map);
                    }
                }
            } catch (e) {
                console.warn('Gagal memuat tutupan BIG BBOX:', e);
            }
        }

        function renderBigFeatures(data) {
            layerBig.addData(data);
            layerBig.eachLayer(function(l) {
                const p = l.feature.properties;
                const fillCol = p.warna_hex || (p.kategori === 'ladang' ? '#D4A373' : '#2EC4B6');
                l.setStyle({
                    fillColor: fillCol,
                    fillOpacity: 0.40,
                    color: fillCol,
                    weight: 1.5,
                });
                l.bindPopup(`
                    <div style="min-width:200px; font-size:12px;">
                        <strong style="color:#D4A373;">${p.nama || 'Tutupan Lahan BIG'}</strong><br>
                        <span class="text-muted">Kategori:</span> <b>${p.kategori || '-'}</b><br>
                        <span class="text-muted">Remark:</span> ${p.remark || '-'}<br>
                        <span class="text-muted">Luas:</span> <b>${parseFloat(p.luas_ha || 0).toLocaleString('id-ID')} Ha</b><br>
                        <span class="badge badge-info mt-1">BIG RBI 1:25.000</span>
                    </div>
                `);
            });
        }

        // 4. Muat Layer Jaringan Irigasi PU
        async function loadLayerIrigasi(districtId) {
            try {
                const url = districtId
                    ? `${API_BASE}/dashboard/spatial-suitability/geojson?layer=irigasi&district_id=${districtId}`
                    : `${API_BASE}/dashboard/spatial-suitability/geojson?layer=irigasi`;

                const data = await fetchApi(url);
                layerIrigasi.clearLayers();

                if (data && data.features) {
                    layerIrigasi.addData(data);
                    layerIrigasi.eachLayer(function(l) {
                        const p = l.feature.properties;
                        if (p.tipe_geometri && p.tipe_geometri.includes('Line')) {
                            l.setStyle({ color: '#00D2D3', weight: 3.5, opacity: 0.85 });
                        } else {
                            l.setStyle({ color: '#FF5722', weight: 2, fillColor: '#FF5722', fillOpacity: 0.9 });
                        }
                        l.bindPopup(`
                            <div style="font-size:12px;">
                                <strong>${p.nama_objek || 'Aset Irigasi'}</strong><br>
                                <span class="text-muted">KORSDA:</span> <b>${p.korsda}</b><br>
                                <span class="text-muted">Kategori:</span> ${p.kategori_aset}<br>
                                <span class="text-muted">Daerah Irigasi:</span> ${p.nama_di || '-'}<br>
                                <span class="text-muted">Elevasi:</span> ${p.elevasi_mdpl ?? '-'} mdpl
                            </div>
                        `);
                    });
                }
            } catch (e) {
                console.warn('Gagal memuat irigasi:', e);
            }
        }

        // 4. Muat Sebaran Kelompok Tani (RFC 7946 coordinates [lng, lat] + MarkerCluster)
        async function loadLayerPoktan(districtId) {
            try {
                const url = districtId
                    ? `${API_BASE}/dashboard/spatial-suitability/geojson?layer=poktan&district_id=${districtId}`
                    : `${API_BASE}/dashboard/spatial-suitability/geojson?layer=poktan`;

                const data = await fetchApi(url);
                layerPoktanCluster.clearLayers();

                if (data && data.features) {
                    const markers = [];
                    data.features.forEach(function(feat) {
                        const p = feat.properties;
                        const coords = feat.geometry.coordinates; // [lng, lat]
                        // Leaflet Marker butuh [lat, lng]
                        const m = L.circleMarker([coords[1], coords[0]], {
                            radius: 6,
                            fillColor: '#10B981',
                            color: '#ffffff',
                            weight: 2,
                            opacity: 1,
                            fillOpacity: 0.9,
                            pane: 'poktanPane'
                        });

                        m.bindPopup(`
                            <div style="font-size:12px; min-width:200px;">
                                <strong style="color:#0f766e; font-size:13px;">${p.nama_poktan}</strong><br>
                                <span class="text-muted">Gapoktan:</span> <b>${p.gapoktan}</b><br>
                                <span class="text-muted">Subsektor:</span> ${p.subsektor}<br>
                                <span class="text-muted">Wilayah:</span> ${p.desa}, Kec. ${p.kecamatan}<br>
                                <span class="text-muted">Anggota:</span> <b>${p.total_petani} Orang</b> (${p.total_luas_lahan} Ha)<br>
                                <span class="badge badge-success mt-1">Koordinat GPS Terverifikasi</span>
                            </div>
                        `);
                        markers.push(m);
                    });

                    layerPoktanCluster.addLayers(markers);
                    if (!map.hasLayer(layerPoktanCluster)) {
                        layerPoktanCluster.addTo(map);
                    }
                }
            } catch (e) {
                console.warn('Gagal memuat poktan:', e);
            }
        }

        // 5. Muat Analisis Kesesuaian Lahan, Regulasi & Agroklimat
        async function loadAgronomicAnalysis() {
            const commodity = $('#filter-commodity').val();
            const mt = $('#filter-mt').val();
            const districtId = $('#filter-district').val();

            $('#lbl-active-commodity').text($('#filter-commodity option:selected').text().split('(')[0].trim());
            $('#lbl-active-mt').text($('#filter-mt option:selected').text().trim());

            // Update Badge Regulasi
            const isSubsidi = $('#filter-commodity option:selected').data('subsidi') == '1';
            const regulasiText = $('#filter-commodity option:selected').data('regulasi');
            if (isSubsidi) {
                $('#regulation-badge-container').html(`
                    <span class="badge-regulation-subsidi mr-2">
                        <i class="fas fa-check-circle mr-1"></i> Status Regulasi: <b>Komoditas Pupuk Bersubsidi</b> (${regulasiText})
                    </span>
                `);
            } else {
                $('#regulation-badge-container').html(`
                    <span class="badge-regulation-nonsubsidi mr-2">
                        <i class="fas fa-exclamation-circle mr-1"></i> Status Regulasi: <b>Komoditas Non-Subsidi Pupuk</b> (${regulasiText})
                    </span>
                `);
            }

            try {
                let url = `${API_BASE}/dashboard/spatial-suitability/analysis?commodity=${commodity}&mt=${mt}`;
                if (districtId) url += `&district_id=${districtId}`;

                const res = await fetchApi(url);
                if (res.status === 'success') {
                    // Update Cuaca
                    if (res.agroklimat) {
                        $('#agro-location-badge').text(res.agroklimat.kecamatan);
                        $('#agro-hujan').text(res.agroklimat.curah_hujan_mm + ' mm/hari');
                        $('#agro-suhu').text(res.agroklimat.suhu_rata + ' °C');
                        const rCls = res.agroklimat.risiko_genangan === 'Tinggi' ? 'text-danger' : 'text-success';
                        $('#agro-risiko').html(`<span class="${rCls}">${res.agroklimat.risiko_genangan}</span>`);
                    } else {
                        $('#agro-location-badge').text('Banyuwangi Rerata');
                        $('#agro-hujan').text('10.5 mm/hari');
                        $('#agro-suhu').text('26.4 °C');
                        $('#agro-risiko').text('Sedang');
                    }

                    // Update Data Petani
                    $('#farmer-active-mt').text(mt);
                    $('#stat-total-petani').text((res.petani_stats.total_petani || 0).toLocaleString('id-ID') + ' Orang');
                    $('#stat-petani-komoditas').text((res.petani_stats.pendaftar_komoditas || 0).toLocaleString('id-ID') + ' Orang (' + res.petani_stats.persentase_komoditas + '%)');
                    $('#stat-petani-padi').text((res.petani_stats.pendaftar_padi || 0).toLocaleString('id-ID') + ' Orang');

                    // Update LBS
                    $('#stat-lbs-irigasi').text((res.lbs_stats.irigasi_ha || 0).toLocaleString('id-ID') + ' Ha');
                    $('#stat-lbs-tadah').text((res.lbs_stats.tadah_hujan_ha || 0).toLocaleString('id-ID') + ' Ha');

                    // Render Alerts / Anomali
                    let alertHtml = '';
                    if (res.alerts && res.alerts.length > 0) {
                        res.alerts.forEach(function(a) {
                            alertHtml += `
                                <div class="alert alert-${a.type === 'warning' ? 'warning' : 'info'} alert-dismissible fade show p-3 mb-3" role="alert" style="font-size:0.83rem; border-radius:10px;">
                                    <strong><i class="fas fa-exclamation-triangle mr-1"></i> ${a.title}:</strong> ${a.message}
                                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                            `;
                        });
                    }
                    $('#alert-anomali-container').html(alertHtml);

                    // Render Accordion Matriks Kesesuaian Lahan
                    renderSuitabilityMatrix(res.suitability_matrix);
                }
            } catch (e) {
                console.warn('Gagal memuat analisis:', e);
            }
        }

        // Render Matriks SPT Kesesuaian Lahan
        function renderSuitabilityMatrix(matrix) {
            let html = '';
            if (!matrix || matrix.length === 0) {
                $('#suitability-accordion').html('<div class="text-muted text-center py-3">Tidak ada data evaluasi SPT.</div>');
                return;
            }

            matrix.forEach(function(s, idx) {
                const badgeClass = `suitability-badge-${s.suitability_class.toLowerCase()}`;
                html += `
                    <div class="card border mb-2" style="border-radius: 8px; overflow:hidden;">
                        <div class="card-header bg-white p-2 d-flex align-items-center justify-content-between" style="cursor:pointer;" data-toggle="collapse" data-target="#spt-collapse-${idx}">
                            <div class="d-flex align-items-center">
                                <span class="badge ${badgeClass} mr-2 px-2 py-1 font-weight-bold">${s.suitability_class}</span>
                                <div>
                                    <strong class="text-dark">SPT ${s.spt}: ${s.nama_tanah}</strong>
                                    <div class="text-muted" style="font-size:0.7rem;">Ordo: ${s.ordo_tanah} | Drainase: <b>${s.drainase}</b></div>
                                </div>
                            </div>
                            <i class="fas fa-chevron-down text-muted" style="font-size:0.7rem;"></i>
                        </div>
                        <div id="spt-collapse-${idx}" class="collapse ${idx === 0 ? 'show' : ''}">
                            <div class="card-body p-2 bg-light" style="font-size:0.75rem; border-top:1px solid #e2e8f0;">
                                <div class="mb-1"><b class="text-success"><i class="fas fa-info-circle mr-1"></i> Efek ke Tanaman:</b> ${s.agronomic_impact}</div>
                                <div class="mb-1"><b class="text-success"><i class="fas fa-tools mr-1"></i> Rekomendasi Agronomi:</b> ${s.rekomendasi_teknis}</div>
                                <div class="text-muted"><i class="fas fa-map mr-1"></i> Sebaran: ${s.sebaran} (${s.luas_ha.toLocaleString('id-ID')} Ha)</div>
                            </div>
                        </div>
                    </div>
                `;
            });

            $('#suitability-accordion').html(html);
        }

        // Event Listener Aksi
        $('#btn-apply-analysis').on('click', function() {
            const districtId = $('#filter-district').val();
            loadLayerLbs(districtId);
            loadLayerTutupanBig(districtId);
            loadLayerIrigasi(districtId);
            loadLayerPoktan(districtId);
            loadAgronomicAnalysis();
        });

        $('#filter-commodity, #filter-mt').on('change', function() {
            loadAgronomicAnalysis();
        });

        $('#filter-district').on('change', function() {
            const districtId = $(this).val();
            loadLayerLbs(districtId);
            loadLayerTutupanBig(districtId);
            loadLayerIrigasi(districtId);
            loadLayerPoktan(districtId);
            loadAgronomicAnalysis();
        });

        $('#btn-reset-filter').on('click', function() {
            $('#filter-commodity').val('JAGUNG').trigger('change.select2');
            $('#filter-mt').val('MT1').trigger('change.select2');
            $('#filter-district').val('').trigger('change.select2');
            loadLayerLbs('');
            loadLayerTutupanBig('');
            loadLayerIrigasi('');
            loadLayerPoktan('');
            loadAgronomicAnalysis();
        });

        // 🔄 Dynamic Viewport BBOX & Hybrid Drill-Down: Transisi otomatis Makro Desa <-> Mikro Bidang
        let viewportDebounceTimer = null;
        function initDynamicViewportEvents() {
            map.on('moveend zoomend', function () {
                const districtId = $('#filter-district').val();
                if (districtId) return; // Jika kecamatan dipilih, biarkan mode kecamatan aktif

                clearTimeout(viewportDebounceTimer);
                viewportDebounceTimer = setTimeout(() => {
                    const zoom = map.getZoom();
                    if (zoom < 12) {
                        if (map.hasLayer(layerLbs)) {
                            // Jika sebelumnya di mode bidang (parcel), kembali ke mode makro desa
                            if (currentLbsMode !== 'desa') {
                                currentLbsMode = 'desa';
                                loadLayerLbsOverview();
                            }
                        }
                        if (map.hasLayer(layerBig)) {
                            layerBig.clearLayers();
                        }
                        return;
                    }

                    // Zoom >= 12: Beralih otomatis ke mode rincian bidang (BBOX)
                    currentLbsMode = 'parcel';
                    const b = map.getBounds();
                    const bbox = `${b.getWest()},${b.getSouth()},${b.getEast()},${b.getNorth()}`;

                    if (map.hasLayer(layerLbs)) {
                        loadLayerLbsBbox(bbox);
                    }
                    if (map.hasLayer(layerBig)) {
                        loadLayerTutupanBigBbox(bbox);
                    }
                }, 350);
            });

            // Saat layer dicentang di layer control
            map.on('overlayadd', function (e) {
                const districtId = $('#filter-district').val();
                if (districtId) return;

                if (e.layer === layerLbs) {
                    const zoom = map.getZoom();
                    if (zoom >= 12) {
                        currentLbsMode = 'parcel';
                        const b = map.getBounds();
                        const bbox = `${b.getWest()},${b.getSouth()},${b.getEast()},${b.getNorth()}`;
                        loadLayerLbsBbox(bbox);
                    } else {
                        currentLbsMode = 'desa';
                        loadLayerLbsOverview();
                    }
                } else if (e.layer === layerBig) {
                    const zoom = map.getZoom();
                    if (zoom >= 12) {
                        const b = map.getBounds();
                        const bbox = `${b.getWest()},${b.getSouth()},${b.getEast()},${b.getNorth()}`;
                        loadLayerTutupanBigBbox(bbox);
                    }
                }
            });
        }

        // Inisialisasi Pertama
        initGisMap();
        loadLayerTanah();
        loadLayerLbs(''); // Muat overview LP2B makro desa
        loadLayerTutupanBig('');
        loadLayerIrigasi('');
        loadLayerPoktan('');
        loadAgronomicAnalysis();
        initDynamicViewportEvents();
    });
})();
</script>
@endpush
