@extends('dashboard.template')

@section('title', 'Validasi Satelit LTT & Neraca Pangan')

@push('styles')
<style>
    .val-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        background: #ffffff;
        overflow: hidden;
    }
    #val-map {
        height: 520px;
        width: 100%;
        border-radius: 10px;
        z-index: 1;
        background: #eef2f7;
    }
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
    .kpi-val-card {
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 12px 16px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .kpi-val-card:hover {
        transform: translateY(-2px);
        background: #ffffff;
        box-shadow: 0 6px 16px rgba(0,0,0,0.06);
    }
    .nav-tabs-ltt {
        border-bottom: 2px solid #e2e8f0;
    }
    .nav-tabs-ltt .nav-link {
        font-weight: 700;
        font-size: 0.88rem;
        color: #64748b;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 8px 18px;
    }
    .nav-tabs-ltt .nav-link.active {
        color: #0d9488;
        border-bottom-color: #0d9488;
        background: transparent;
    }
    .leaflet-val-legend {
        background: rgba(255, 255, 255, 0.95);
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        font-size: 11px;
        line-height: 18px;
        color: #334155;
    }
    .leaflet-val-legend i {
        width: 14px;
        height: 14px;
        float: left;
        margin-right: 8px;
        border-radius: 3px;
        opacity: 0.85;
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-3 px-md-4 pt-3 pb-5">
    <!-- Header Halaman & Tab Navigasi -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-satellite text-primary mr-2"></i>Validasi Satelit Sentinel-2 &amp; Neraca Pangan (LTT)
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Verifikasi Penginderaan Jauh Indeks Vegetasi (NDVI) Terhadap Klaim Realisasi Tanam Administratif &amp; Analisis Surplus Beras
            </span>
        </div>
        <div>
            <span class="badge badge-success font-weight-bold px-3 py-2" style="font-size: 0.8rem; border-radius: 20px;">
                <i class="fas fa-check-circle mr-1"></i> Copernicus Sentinel-2
            </span>
        </div>
    </div>

    <!-- 3 Tab Sub-Navigasi Modul LTT Terpadu -->
    <ul class="nav nav-tabs mb-3" style="border-bottom: 2px solid #e2e8f0;">
        <li class="nav-item">
            <a class="nav-link font-weight-bold text-muted" href="{{ route('dashboard.ltt.index') }}" style="border: none; border-bottom: 3px solid transparent; padding: 9px 18px; font-size: 0.88rem;">
                <i class="fas fa-table mr-1 text-success"></i> 1. Rekapitulasi LTT Administratif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active font-weight-bold" href="javascript:void(0)" style="color: #0d9488; border: none; border-bottom: 3px solid #0d9488; background: transparent; padding: 9px 18px; font-size: 0.88rem;">
                <i class="fas fa-satellite mr-1 text-primary"></i> 2. Validasi Satelit &amp; Neraca Pangan
                <span class="badge badge-primary ml-1" style="font-size: 0.65rem;">NDVI</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link font-weight-bold text-muted" href="{{ route('dashboard.ltt.katam') }}" style="border: none; border-bottom: 3px solid transparent; padding: 9px 18px; font-size: 0.88rem;">
                <i class="fas fa-calendar-alt mr-1 text-warning"></i> 3. Kalender Tanam Dinamis (KATAM)
                <span class="badge badge-warning text-dark ml-1" style="font-size: 0.65rem;">KORSDA</span>
            </a>
        </li>
    </ul>

    <!-- KPI Ringkasan Validasi & Neraca Pangan -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-val-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Total LTT Dilaporkan</div>
                <h5 class="font-weight-bold text-primary mb-0 mt-1" id="kpi-ltt-admin">- Ha</h5>
                <small class="text-muted">Klaim Berjenjang PPL/Mantri</small>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-val-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Deteksi Faktual Satelit</div>
                <h5 class="font-weight-bold text-success mb-0 mt-1" id="kpi-ltt-satelit">- Ha</h5>
                <small class="text-muted">Hamparan NDVI &ge; 0.35 &amp; Genangan</small>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-val-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Akurasi Sinkronisasi Satelit</div>
                <h5 class="font-weight-bold text-info mb-0 mt-1" id="kpi-avg-sync">- %</h5>
                <small class="text-muted">Tingkat Keselarasan Fakta Lapang</small>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-val-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Neraca Bersih Beras Wilayah</div>
                <h5 class="font-weight-bold text-success mb-0 mt-1" id="kpi-net-surplus">- Ton</h5>
                <small class="text-muted" id="kpi-surplus-ratio">Surplus Bersih</small>
            </div>
        </div>
    </div>

    <!-- Filter Bar Interaktif: Tahun, Bulan, Mode Peta -->
    <div class="card val-card mb-3 p-3">
        <div class="row align-items-center">
            <!-- Tahun -->
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-calendar mr-1 text-primary"></i> Tahun Realisasi
                </label>
                <select id="val-filter-year" class="form-control select2">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $y == $selectedYear ? 'selected' : '' }}>Tahun {{ $y }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Bulan -->
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-calendar-alt mr-1 text-success"></i> Periode Bulan
                </label>
                <select id="val-filter-month" class="form-control select2">
                    <option value="">-- Setahun Penuh (Tahunan) --</option>
                    @foreach($months as $num => $nama)
                        <option value="{{ $num }}" {{ $num == $selectedMonth ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Mode Visualisasi Peta -->
            <div class="col-12 col-md-4 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-layer-group mr-1 text-info"></i> Mode Peta Tematik
                </label>
                <div class="btn-group btn-group-sm btn-group-toggle w-100" data-toggle="buttons">
                    <label class="btn btn-outline-primary active py-2 font-weight-bold" id="lbl-mode-satellite">
                        <input type="radio" name="map_mode" id="mode-satellite" value="satellite_sync" checked>
                        <i class="fas fa-satellite mr-1"></i> Validasi NDVI
                    </label>
                    <label class="btn btn-outline-success py-2 font-weight-bold" id="lbl-mode-food">
                        <input type="radio" name="map_mode" id="mode-food" value="food_balance">
                        <i class="fas fa-bowl-rice mr-1"></i> Neraca Beras
                    </label>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="col-12 col-md-2 text-md-right mt-2 mt-md-0">
                <label class="d-none d-md-block text-transparent mb-1" style="font-size: 0.78rem;">Aksi</label>
                <button type="button" class="btn btn-primary btn-sm btn-block font-weight-bold py-2 shadow-sm" onclick="loadValidationData()">
                    <i class="fas fa-sync-alt mr-1"></i> Terapkan
                </button>
            </div>
        </div>
    </div>

    <!-- SEKSI 1: PETA CHOROPLETH SPASIAL & GRAFIK NERACA PANGAN -->
    <div class="row mb-4">
        <!-- Kolom Peta Leaflet -->
        <div class="col-12 col-lg-7 mb-3 mb-lg-0">
            <div class="card val-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0" id="map-title-indicator">
                            <i class="fas fa-map-marked-alt text-primary mr-2"></i>Peta Spasial Validasi Satelit Sentinel-2 (NDVI vs LTT)
                        </h6>
                        <small class="text-muted" id="map-subtitle-indicator">Kesesuaian hamparan citra satelit faktual terhadap klaim tanam.</small>
                    </div>
                    <div>
                        <span class="badge badge-light border text-muted" id="satellite-sensor-info" style="font-size: 0.72rem;">Sentinel-2 Multi-Spectral</span>
                    </div>
                </div>
                <div id="val-map"></div>
            </div>
        </div>

        <!-- Kolom Grafik Neraca Beras (Top 10 Kecamatan Surplus/Defisit) -->
        <div class="col-12 col-lg-5">
            <div class="card val-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-chart-bar text-success mr-2"></i>Neraca Beras per Kecamatan
                        </h6>
                        <small class="text-muted">Produksi Beras Bersih vs Konsumsi Penduduk (Ton)</small>
                    </div>
                </div>
                <div style="height: 330px; position: relative;">
                    <canvas id="foodBalanceChart"></canvas>
                </div>
                <!-- Banner Metadata Sentinel-2 -->
                <div class="mt-3 p-2 border rounded bg-light" style="font-size: 0.75rem;">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Resolusi Sensor:</span>
                        <strong class="text-dark">10 Meter / Piksel</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Rata-rata Tutupan Awan:</span>
                        <strong class="text-success">&le; 12.4% (Kondisi Jernih)</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Metodologi Validasi:</span>
                        <strong class="text-primary">B4 (Red) &amp; B8 (NIR) Normalized Ratio</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SEKSI 2: TABEL AUDIT VERIFIKASI FAKTUAL PER KECAMATAN -->
    <div class="card val-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h6 class="font-weight-bold text-dark mb-0">
                    <i class="fas fa-clipboard-check text-success mr-2"></i>Matriks Validasi Satelit &amp; Neraca Pangan 25 Kecamatan
                </h6>
                <small class="text-muted">Deteksi anomali klaim administratif LTT vs fakta indeks kehijauan satelit dan status ketahanan pangan.</small>
            </div>
            <div>
                <button type="button" class="btn btn-outline-success btn-sm font-weight-bold" onclick="exportTableToExcel()">
                    <i class="fas fa-file-excel mr-1"></i> Unduh Berita Acara Validasi
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover table-striped mb-0" id="table-validation" style="font-size: 0.8rem;">
                <thead class="bg-light text-muted">
                    <tr>
                        <th>No</th>
                        <th>Kecamatan</th>
                        <th class="text-right">Baku Sawah (Ha)</th>
                        <th class="text-right">Klaim LTT (Ha)</th>
                        <th class="text-right">Deteksi Satelit (Ha)</th>
                        <th class="text-center">Mean NDVI</th>
                        <th class="text-center">Skor Akurasi</th>
                        <th>Status Validasi Satelit</th>
                        <th class="text-right">Produksi Beras</th>
                        <th class="text-right">Konsumsi Beras</th>
                        <th class="text-right">Neraca Bersih</th>
                        <th>Status Pangan</th>
                    </tr>
                </thead>
                <tbody id="tbody-validation">
                    <!-- Diisi secara dinamis via JavaScript -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    let valMap = null;
    let geojsonLayer = null;
    let foodChartInstance = null;
    let cachedValData = null;

    document.addEventListener('DOMContentLoaded', function () {
        initValMap();
        initFilterEvents();
        loadChoroplethLayer();
        loadValidationData();
    });

    function initValMap() {
        const banyuwangiCenter = [-8.35, 114.28];
        const defaultZoom = 10;

        valMap = L.map('val-map', {
            center: banyuwangiCenter,
            zoom: defaultZoom,
            zoomControl: true,
            preferCanvas: true
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI Sentinel-2'
        }).addTo(valMap);

        // Tambah Legenda Tematik Peta
        const legendControl = L.control({ position: 'bottomright' });
        legendControl.onAdd = function () {
            const div = L.DomUtil.create('div', 'leaflet-val-legend');
            div.id = 'map-val-legend-content';
            updateLegendHtml(div);
            return div;
        };
        legendControl.addTo(valMap);
    }

    function updateLegendHtml(container) {
        const div = container || document.getElementById('map-val-legend-content');
        if (!div) return;

        const mode = $('input[name="map_mode"]:checked').val() || 'satellite_sync';
        if (mode === 'food_balance') {
            div.innerHTML = `
                <div class="font-weight-bold mb-1"><i class="fas fa-layer-group text-primary mr-1"></i> Neraca Beras:</div>
                <div><i style="background:#10b981"></i> Surplus Besar (&ge; 800 Ton)</div>
                <div><i style="background:#3b82f6"></i> Surplus Beras (0 - 799 Ton)</div>
                <div><i style="background:#f59e0b"></i> Defisit Ringan (&ge; -400 Ton)</div>
                <div><i style="background:#ef4444"></i> Defisit Tinggi (&lt; -400 Ton)</div>
            `;
        } else {
            div.innerHTML = `
                <div class="font-weight-bold mb-1"><i class="fas fa-layer-group text-primary mr-1"></i> Validasi NDVI Satelit:</div>
                <div><i style="background:#10b981"></i> Presisi Tinggi (&ge; 88%)</div>
                <div><i style="background:#3b82f6"></i> Deviasi Wajar (75 - 87%)</div>
                <div><i style="background:#ef4444"></i> Over-Claim Lapang</div>
                <div><i style="background:#f59e0b"></i> Potensi Belum Terdata</div>
            `;
        }
    }

    function initFilterEvents() {
        if ($.fn.select2) {
            $('.select2').select2({ width: '100%' });
        }

        $('input[name="map_mode"]').on('change', function () {
            const mode = $(this).val();
            if (mode === 'food_balance') {
                document.getElementById('map-title-indicator').innerHTML = '<i class="fas fa-bowl-rice text-success mr-2"></i>Peta Spasial Neraca Pangan Beras (Surplus vs Defisit)';
                document.getElementById('map-subtitle-indicator').textContent = 'Kecamatan lumbung pangan surplus hijau vs pusat konsumsi defisit merah.';
            } else {
                document.getElementById('map-title-indicator').innerHTML = '<i class="fas fa-map-marked-alt text-primary mr-2"></i>Peta Spasial Validasi Satelit Sentinel-2 (NDVI vs LTT)';
                document.getElementById('map-subtitle-indicator').textContent = 'Kesesuaian hamparan citra satelit faktual terhadap klaim tanam.';
            }
            updateLegendHtml();
            loadChoroplethLayer();
        });
    }

    function loadValidationData() {
        const year = $('#val-filter-year').val();
        const month = $('#val-filter-month').val();

        const url = `{{ route('dashboard.ltt-validation.data') }}?year=${year}&month=${month}`;

        $.getJSON(url)
            .done(function (res) {
                if (!res.success || !res.data) return;
                cachedValData = res.data;

                updateKpiVal(cachedValData.kpi);
                try {
                    renderFoodBalanceChart(cachedValData.districts_data);
                } catch (e) {
                    console.warn('Gagal merender grafik neraca beras:', e);
                }
                renderValidationTable(cachedValData.districts_data);
                loadChoroplethLayer();
            })
            .fail(function (err) {
                console.error('Gagal mengambil data validasi satelit:', err);
            });
    }

    function updateKpiVal(kpi) {
        if (!kpi) return;
        document.getElementById('kpi-ltt-admin').textContent = `${Number(kpi.total_ltt_admin_ha || 0).toLocaleString('id-ID')} Ha`;
        document.getElementById('kpi-ltt-satelit').textContent = `${Number(kpi.total_satelit_ha || 0).toLocaleString('id-ID')} Ha`;
        document.getElementById('kpi-avg-sync').textContent = `${kpi.avg_sync_score || 0}%`;
        
        const surplusSign = (kpi.net_surplus_beras_ton || 0) >= 0 ? '+' : '';
        document.getElementById('kpi-net-surplus').textContent = `${surplusSign}${Number(kpi.net_surplus_beras_ton || 0).toLocaleString('id-ID')} Ton`;
        document.getElementById('kpi-surplus-ratio').textContent = `${kpi.surplus_districts_count || 0} Lumbung Pangan / ${kpi.defisit_districts_count || 0} Defisit`;
    }

    function loadChoroplethLayer() {
        const year = $('#val-filter-year').val();
        const month = $('#val-filter-month').val();
        const mode = $('input[name="map_mode"]:checked').val() || 'satellite_sync';

        if (geojsonLayer && valMap) {
            valMap.removeLayer(geojsonLayer);
        }

        const geoUrl = `{{ route('dashboard.ltt-validation.geojson') }}?year=${year}&month=${month}&mode=${mode}`;

        $.getJSON(geoUrl)
            .done(function (geo) {
                if (!geo.features || geo.features.length === 0) return;

                geojsonLayer = L.geoJSON(geo, {
                    style: function (feat) {
                        return {
                            color: feat.properties.color_hex || '#3b82f6',
                            weight: 1.5,
                            fillColor: feat.properties.color_hex || '#3b82f6',
                            fillOpacity: 0.55
                        };
                    },
                    onEachFeature: function (feat, layer) {
                        const p = feat.properties;
                        let popupContent = `
                            <div style="font-size: 12px; min-width: 190px;">
                                <strong style="color: #0f172a; font-size: 13px;">${p.village_name} (${p.district_name})</strong><br>
                                <hr class="my-1">
                                <span class="text-muted">Klaim LTT:</span> <b>${Number(p.klaim_ltt_ha).toLocaleString('id-ID')} Ha</b><br>
                                <span class="text-muted">Deteksi Satelit:</span> <b>${Number(p.deteksi_satelit_ha).toLocaleString('id-ID')} Ha</b><br>
                                <span class="text-muted">Indeks NDVI:</span> <b>${p.mean_ndvi}</b><br>
                                <span class="text-muted">Akurasi Satelit:</span> <span class="badge badge-info">${p.sync_score}% (${p.sync_label})</span><br>
                                <hr class="my-1">
                                <span class="text-muted">Neraca Beras:</span> <b>${Number(p.neraca_beras_ton).toLocaleString('id-ID')} Ton</b><br>
                                <span class="badge badge-success mt-1">${p.food_label}</span>
                            </div>
                        `;
                        layer.bindPopup(popupContent);
                    }
                }).addTo(valMap);

                if (geojsonLayer.getBounds && geojsonLayer.getBounds().isValid()) {
                    valMap.fitBounds(geojsonLayer.getBounds(), { padding: [20, 20] });
                }
            })
            .fail(function(err) {
                console.error('Gagal mengambil layer choropleth satelit:', err);
            });
    }

    function renderFoodBalanceChart(districts) {
        const chartCanvas = document.getElementById('foodBalanceChart');
        if (!chartCanvas) return;
        const ctx = chartCanvas.getContext('2d');
        if (foodChartInstance) {
            foodChartInstance.destroy();
        }

        if (!districts || districts.length === 0) return;

        // Ambil Top 8 Kecamatan dengan Surplus Tertinggi & 4 Kecamatan Defisit (toSorted modern safe)
        const sorted = typeof districts.toSorted === 'function' 
            ? districts.toSorted((a, b) => b.neraca_beras_ton - a.neraca_beras_ton)
            : [...districts].sort((a, b) => b.neraca_beras_ton - a.neraca_beras_ton);
        const topSurplus = sorted.slice(0, 7);
        const topDeficit = sorted.slice(-4);
        const selected = [...topSurplus, ...topDeficit];

        const labels = selected.map(d => d.kecamatan);
        const netBeras = selected.map(d => d.neraca_beras_ton);
        const barColors = selected.map(d => d.neraca_beras_ton >= 0 ? '#10b981' : '#ef4444');

        foodChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Neraca Bersih Beras (Ton)',
                    data: netBeras,
                    backgroundColor: barColors
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                    xAxes: [{
                        ticks: { fontSize: 9, maxRotation: 45, autoSkip: false }
                    }],
                    yAxes: [{
                        scaleLabel: { display: true, labelString: 'Surplus (+) / Defisit (-) Ton' },
                        ticks: { fontSize: 10 }
                    }]
                }
            }
        });
    }

    function renderValidationTable(districts) {
        const tbody = document.getElementById('tbody-validation');
        tbody.replaceChildren();

        if (!districts || districts.length === 0) return;

        districts.forEach((d, idx) => {
            const tr = document.createElement('tr');
            const diffClass = d.selisih_ha > 0 ? 'text-danger' : 'text-success';

            tr.innerHTML = `
                <td>${idx + 1}</td>
                <td><strong>${d.kecamatan}</strong></td>
                <td class="text-right">${Number(d.luas_lp2b_ha).toLocaleString('id-ID')}</td>
                <td class="text-right font-weight-bold text-dark">${Number(d.klaim_ltt_ha).toLocaleString('id-ID')}</td>
                <td class="text-right font-weight-bold text-success">${Number(d.deteksi_satelit_ha).toLocaleString('id-ID')}</td>
                <td class="text-center"><code>${d.mean_ndvi}</code></td>
                <td class="text-center font-weight-bold">${d.sync_score}%</td>
                <td><span class="badge badge-${d.sync_status.badge}">${d.sync_status.label}</span></td>
                <td class="text-right">${Number(d.produksi_beras_ton).toLocaleString('id-ID')}</td>
                <td class="text-right text-muted">${Number(d.konsumsi_beras_ton).toLocaleString('id-ID')}</td>
                <td class="text-right font-weight-bold ${d.neraca_beras_ton >= 0 ? 'text-success' : 'text-danger'}">
                    ${d.neraca_beras_ton >= 0 ? '+' : ''}${Number(d.neraca_beras_ton).toLocaleString('id-ID')}
                </td>
                <td><span class="badge badge-${d.food_status.badge}">${d.food_status.label}</span></td>
            `;
            tbody.appendChild(tr);
        });
    }

    function exportTableToExcel() {
        let csv = [];
        const rows = document.querySelectorAll('#table-validation tr');
        for (let i = 0; i < rows.length; i++) {
            const row = [], cols = rows[i].querySelectorAll('td, th');
            for (let j = 0; j < cols.length; j++) {
                row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
            }
            csv.push(row.join(','));
        }
        const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
        const downloadLink = document.createElement('a');
        downloadLink.download = `Berita_Acara_Validasi_Satelit_LTT_Banyuwangi_${new Date().toISOString().slice(0,10)}.csv`;
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = 'none';
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
</script>
@endpush
