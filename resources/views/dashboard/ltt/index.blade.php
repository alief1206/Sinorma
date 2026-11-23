@extends('dashboard.template')

@section('title', 'Luas Tambah Tanam (LTT)')

@push('styles')
<style>
    .ltt-kpi-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        transition: transform 0.2s, box-shadow 0.2s;
        overflow: hidden;
    }
    .ltt-kpi-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.09);
    }
    .ltt-icon-bubble {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    #ltt-map {
        height: 440px;
        border-radius: 10px;
        z-index: 1;
    }
    .leaflet-ltt-legend {
        background: rgba(255, 255, 255, 0.95);
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        font-size: 11px;
        line-height: 18px;
        color: #334155;
    }
    .leaflet-ltt-legend i {
        width: 16px;
        height: 16px;
        float: left;
        margin-right: 8px;
        opacity: 0.85;
        border-radius: 3px;
    }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">
    <!-- Header Halaman -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
        <div>
            <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
            <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">LUAS TAMBAH TANAM (LTT) BANYUWANGI</h3>
            <p class="text-muted small m-0 mt-1">
                Rekapitulasi dan pemetaan spasial realisasi tanam komoditas pangan utama se-Kabupaten Banyuwangi.
            </p>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mt-md-0">
            <button class="btn btn-outline-secondary btn-sm shadow-sm mr-2" id="btn-reset-filter" style="height: 38px; border-radius: 8px;">
                <i class="fas fa-undo mr-1"></i> Reset Filter
            </button>
            <button class="btn btn-action-green btn-sm shadow-sm" id="btn-export-ltt" style="height: 38px;">
                <i class="fas fa-file-excel mr-1.5"></i> Unduh Data
            </button>
        </div>
    </div>

    <!-- 3 Tab Sub-Navigasi Modul LTT Terpadu -->
    <ul class="nav nav-tabs mb-3" style="border-bottom: 2px solid #e2e8f0;">
        <li class="nav-item">
            <a class="nav-link active font-weight-bold" href="javascript:void(0)" style="color: #0d9488; border: none; border-bottom: 3px solid #0d9488; background: transparent; padding: 9px 18px; font-size: 0.88rem;">
                <i class="fas fa-table mr-1 text-success"></i> 1. Rekapitulasi LTT Administratif
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link font-weight-bold text-muted" href="{{ route('dashboard.ltt.satellite') }}" style="border: none; border-bottom: 3px solid transparent; padding: 9px 18px; font-size: 0.88rem;">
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

    <!-- Filter Card (Clean Modern Filter) -->
    <div class="card card-filter-modern mb-4">
        <div class="card-body py-3 px-4">
            <div class="row align-items-end">
                <div class="col-12 col-md-3 mb-2 mb-md-0">
                    <label class="filter-label-clean">
                        <i class="fas fa-calendar mr-1 text-teal" style="color: #0d9488;"></i> Tahun Realisasi
                    </label>
                    <select class="form-control select2-filter" id="filter-year">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" {{ $y == $selectedYear ? 'selected' : '' }}>Tahun {{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 mb-2 mb-md-0">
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
                <div class="col-12 col-md-3 mb-2 mb-md-0">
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
                <div class="col-12 col-md-3">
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

    <!-- 4 KPI Cards -->
    <div class="row mb-4">
        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card ltt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="ltt-icon-bubble bg-light-success text-success mr-3">
                        <i class="material-icons">landscape</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Total Luas Tanam</div>
                        <h4 class="font-weight-bold text-dark m-0" id="kpi-total-luas">... Ha</h4>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-xl-0">
            <div class="card ltt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="ltt-icon-bubble bg-light-primary text-primary mr-3">
                        <i class="material-icons">eco</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Komoditas Utama</div>
                        <h5 class="font-weight-bold text-dark m-0" id="kpi-dominant-commodity">...</h5>
                        <small class="text-muted" id="kpi-dominant-ha">0 Ha</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3 mb-3 mb-sm-0">
            <div class="card ltt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="ltt-icon-bubble bg-light-warning text-warning mr-3">
                        <i class="material-icons">military_tech</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Kecamatan Terluas</div>
                        <h5 class="font-weight-bold text-dark m-0" id="kpi-top-district">...</h5>
                        <small class="text-muted" id="kpi-top-district-ha">0 Ha</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card ltt-kpi-card h-100 bg-white">
                <div class="card-body d-flex align-items-center">
                    <div class="ltt-icon-bubble bg-light-info text-info mr-3">
                        <i class="material-icons">event_available</i>
                    </div>
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase">Status Periode</div>
                        <h5 class="font-weight-bold text-dark m-0" id="kpi-status-periode">Aktif / Terverifikasi</h5>
                        <small class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i>Sinkron SPH LTT</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Peta Spasial & Komposisi Row -->
    <div class="row mb-4">
        <!-- Peta Tematik Luas Tanam Spasial -->
        <div class="col-12 col-lg-8 mb-3 mb-lg-0">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center">
                        <i class="material-icons text-success mr-2">map</i>
                        Peta Tematik Spasial Realisasi LTT per Kecamatan
                    </h6>
                    <small class="text-muted">Klik poligon untuk rincian luas</small>
                </div>
                <div class="card-body p-2 position-relative">
                    <div id="ltt-map"></div>
                </div>
            </div>
        </div>

        <!-- Komposisi Komoditas -->
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center">
                        <i class="material-icons text-primary mr-2">pie_chart</i>
                        Pangsa Komoditas
                    </h6>
                </div>
                <div class="card-body d-flex flex-column justify-content-center p-3">
                    <div style="height: 280px; position: relative;">
                        <canvas id="chartCommodities"></canvas>
                    </div>
                    <div class="mt-3 text-center small text-muted">
                        Padi Sawah mendominasi >80% dari total luas tambah tanam di Banyuwangi.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Tren Bulanan -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center">
                <i class="material-icons text-info mr-2">insights</i>
                Dinamika Tren Realisasi Tanam Bulanan (Januari s.d. Desember)
            </h6>
        </div>
        <div class="card-body p-4">
            <div style="height: 260px; position: relative;">
                <canvas id="chartMonthly"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Data Rinci -->
    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-dark d-flex align-items-center">
                <i class="material-icons text-secondary mr-2">table_chart</i>
                Tabulasi Rinci Luas Tambah Tanam (LTT)
            </h6>
            <div id="table-info-counter" class="small text-muted font-weight-bold"></div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive table-responsive-modern">
                <table class="table table-farmers-clean mb-0 text-left align-middle" id="ltt-table" style="white-space: nowrap;">
                    <thead>
                        <tr>
                            <th class="py-3 px-3 col-no text-center" style="width: 45px;">No</th>
                            <th class="py-3 px-3">Periode Bulan</th>
                            <th class="py-3 px-3">Kecamatan</th>
                            <th class="py-3 px-3">Komoditi</th>
                            <th class="py-3 px-3 text-right">Luas Tanam (Ha)</th>
                        </tr>
                    </thead>
                    <tbody id="ltt-table-body">
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Memuat data LTT...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Pagination Controls -->
            <div class="d-flex justify-content-between align-items-center p-3 border-top bg-light" id="ltt-pagination-container">
                <div class="small text-muted" id="pagination-text"></div>
                <ul class="pagination pagination-sm m-0" id="pagination-links"></ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
$(document).ready(function() {
    let lttMap = null;
    let geojsonLayer = null;
    let chartMonthly = null;
    let chartCommodities = null;
    let currentMapData = {};
    let currentPage = 1;

    // Inisialisasi Select2 Filter Modern
    $('#filter-year, #filter-month, #filter-commodity').select2({
        width: '100%'
    });
    $('#filter-district').select2({
        width: '100%',
        placeholder: 'Pilih Kecamatan...',
        allowClear: true,
        closeOnSelect: false
    });

    // Helper warna gradasi LTT (Hijau)
    function getLttColor(d) {
        return d > 3000 ? '#064e3b' :
               d > 2000 ? '#047857' :
               d > 1000 ? '#10b981' :
               d > 500  ? '#34d399' :
               d > 100  ? '#6ee7b7' :
               d > 0    ? '#a7f3d0' :
                          '#e2e8f0';
    }

    // Inisialisasi Peta Leaflet
    function initMap() {
        if (lttMap) return;
        lttMap = L.map('ltt-map').setView([-8.35, 114.25], 10);
        
        // 1. Base Layer OpenStreetMap Standar (Tanpa API Key)
        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
        }).addTo(lttMap);

        // 2. Base Layer Citra Satelit Esri (Opsional untuk inspeksi fisik lahan)
        const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
        });

        // Kontrol Pemilih Basemap (OSM vs Satelit)
        const baseMaps = {
            "🗺️ Peta Standar (OSM)": osmLayer,
            "🛰️ Citra Satelit (Esri)": satelliteLayer
        };
        L.control.layers(baseMaps, null, { position: 'topright' }).addTo(lttMap);

        // Tambah Legend
        let legend = L.control({position: 'bottomright'});
        legend.onAdd = function (map) {
            let div = L.DomUtil.create('div', 'leaflet-ltt-legend');
            let grades = [0, 100, 500, 1000, 2000, 3000];
            div.innerHTML = '<strong>Realisasi Tanam (Ha)</strong><br>';
            for (let i = 0; i < grades.length; i++) {
                div.innerHTML +=
                    '<i style="background:' + getLttColor(grades[i] + 1) + '"></i> ' +
                    grades[i] + (grades[i + 1] ? '&ndash;' + grades[i + 1] + '<br>' : '+');
            }
            return div;
        };
        legend.addTo(lttMap);

        loadGeojson();
    }

    // Muat Boundary GeoJSON Banyuwangi
    function loadGeojson() {
        $.getJSON('/district_boundaries.geojson', function(data) {
            if (geojsonLayer) lttMap.removeLayer(geojsonLayer);

            geojsonLayer = L.geoJson(data, {
                style: function(feature) {
                    let kecName = (feature.properties.NAME_3 || feature.properties.KECAMATAN || feature.properties.WADMKC || feature.properties.name || '').toLowerCase().trim();
                    let val = currentMapData[kecName] || 0;
                    return {
                        fillColor: getLttColor(val),
                        weight: 1.5,
                        opacity: 1,
                        color: '#ffffff',
                        dashArray: '3',
                        fillOpacity: 0.8
                    };
                },
                onEachFeature: function(feature, layer) {
                    let kecName = feature.properties.NAME_3 || feature.properties.KECAMATAN || feature.properties.WADMKC || feature.properties.name || 'Kecamatan';
                    let norm = kecName.toLowerCase().trim();
                    let val = currentMapData[norm] || 0;

                    layer.bindPopup('<strong>Kecamatan: ' + kecName + '</strong><br>' +
                                    'Realisasi Tanam: <strong>' + val.toLocaleString('id-ID') + ' Ha</strong>');
                    
                    layer.on({
                        mouseover: function(e) {
                            let l = e.target;
                            l.setStyle({ weight: 3, color: '#047857', fillOpacity: 0.95 });
                            l.bringToFront();
                        },
                        mouseout: function(e) {
                            geojsonLayer.resetStyle(e.target);
                        }
                    });
                }
            }).addTo(lttMap);

            lttMap.fitBounds(geojsonLayer.getBounds());
        }).fail(function() {
            console.warn('Gagal memuat district_boundaries.geojson, fallback ke peta dasar.');
        });
    }

    // Muat Data LTT dari Server
    function loadLttData(page = 1) {
        currentPage = page;
        let year = $('#filter-year').val();
        let month = $('#filter-month').val();
        let commodity = $('#filter-commodity').val();
        let district = $('#filter-district').val();

        $('#ltt-table-body').html('<tr><td colspan="5" class="text-center py-4 text-muted"><i class="fas fa-spinner fa-spin mr-2"></i>Memuat data LTT...</td></tr>');

        $.ajax({
            url: '{{ route("dashboard.ltt.data") }}',
            type: 'GET',
            data: {
                year: year,
                month: month,
                commodity: commodity,
                district: district,
                page: page
            },
            success: function(res) {
                // 1. Update KPI Cards
                $('#kpi-total-luas').text(res.kpi.total_luas_ha + ' Ha');
                $('#kpi-dominant-commodity').text(res.kpi.dominant_commodity);
                $('#kpi-dominant-ha').text(res.kpi.dominant_commodity_ha + ' Ha');
                $('#kpi-top-district').text(res.kpi.top_district);
                $('#kpi-top-district-ha').text(res.kpi.top_district_ha + ' Ha');

                // 2. Update Map Data
                currentMapData = res.map_districts || {};
                if (geojsonLayer) {
                    geojsonLayer.eachLayer(function(layer) {
                        let f = layer.feature;
                        let kec = (f.properties.NAME_3 || f.properties.KECAMATAN || f.properties.WADMKC || f.properties.name || '').toLowerCase().trim();
                        let val = currentMapData[kec] || 0;
                        layer.setStyle({ fillColor: getLttColor(val) });
                        layer.setPopupContent('<strong>Kecamatan: ' + (f.properties.NAME_3 || kec) + '</strong><br>' +
                                              'Realisasi Tanam: <strong>' + val.toLocaleString('id-ID') + ' Ha</strong>');
                    });
                }

                // 3. Update Chart Monthly
                renderChartMonthly(res.chart_monthly);

                // 4. Update Chart Commodities
                renderChartCommodities(res.chart_commodities);

                // 5. Update Tabel & Pagination
                renderTable(res.table);
            },
            error: function(err) {
                console.error(err);
                $('#ltt-table-body').html('<tr><td colspan="5" class="text-center py-4 text-danger">Gagal memuat data LTT.</td></tr>');
            }
        });
    }

    // Render Chart Bulanan
    function renderChartMonthly(monthlyData) {
        let ctx = document.getElementById('chartMonthly').getContext('2d');
        let labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        if (chartMonthly) {
            chartMonthly.data.datasets[0].data = monthlyData;
            chartMonthly.update();
            return;
        }

        chartMonthly = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Luas Tambah Tanam (Ha)',
                    data: monthlyData,
                    backgroundColor: 'rgba(16, 185, 129, 0.75)',
                    borderColor: '#10b981',
                    borderWidth: 1.5,
                    borderRadius: 6
                }]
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

    // Render Chart Komoditas
    function renderChartCommodities(commoditiesData) {
        let ctx = document.getElementById('chartCommodities').getContext('2d');
        let labels = commoditiesData.map(d => d.name);
        let values = commoditiesData.map(d => d.total);
        let colors = ['#10b981', '#3b82f6', '#f59e0b', '#ec4899', '#8b5cf6', '#64748b'];

        if (chartCommodities) {
            chartCommodities.data.labels = labels;
            chartCommodities.data.datasets[0].data = values;
            chartCommodities.update();
            return;
        }

        chartCommodities = new Chart(ctx, {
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
            html = '<tr><td colspan="5" class="text-center py-4 text-muted">Tidak ada data untuk filter ini.</td></tr>';
        } else {
            let startNo = (tableData.current_page - 1) * tableData.per_page;
            rows.forEach(function(r, idx) {
                let d = new Date(r.periode_bulan);
                let dateStr = d.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
                html += '<tr>' +
                    '<td class="py-2 px-3 font-weight-bold text-muted">' + (startNo + idx + 1) + '</td>' +
                    '<td class="py-2 px-3"><span class="badge badge-light border">' + dateStr + '</span></td>' +
                    '<td class="py-2 px-3 font-weight-bold text-dark">' + r.kecamatan + '</td>' +
                    '<td class="py-2 px-3"><span class="badge badge-pill badge-success px-2 py-1">' + r.komoditi + '</span></td>' +
                    '<td class="py-2 px-3 text-right font-weight-bold text-success">' + parseFloat(r.luas_tanam_ha).toLocaleString('id-ID', { minimumFractionDigits: 2 }) + ' Ha</td>' +
                '</tr>';
            });
        }

        $('#ltt-table-body').html(html);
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

    // Event Listeners Filter
    $('#filter-year, #filter-month, #filter-commodity, #filter-district').on('change', function() {
        loadLttData(1);
    });

    $('#btn-reset-filter').on('click', function() {
        $('#filter-month').val('').trigger('change.select2');
        $('#filter-commodity').val('').trigger('change.select2');
        $('#filter-district').val(null).trigger('change.select2');
        loadLttData(1);
    });

    $(document).on('click', '.page-nav', function(e) {
        e.preventDefault();
        let targetPage = $(this).data('page');
        loadLttData(targetPage);
    });

    // Inisialisasi Pertama Kali
    initMap();
    loadLttData(1);
});
</script>
@endpush
