@extends('dashboard.template')

@section('title', 'Kalender Tanam Spasial Dinamis (KATAM)')

@push('styles')
<style>
    /* Styling Kartu & Peta GIS Standar SINORMATANI */
    .katam-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        background: #ffffff;
        overflow: hidden;
    }
    #katam-map {
        height: 520px;
        width: 100%;
        border-radius: 10px;
        z-index: 1;
        background: #eef2f7;
    }
    /* Select2 Standard Form Control */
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
    /* Mini KPI Card */
    .kpi-mini-card {
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        padding: 12px 16px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .kpi-mini-card:hover {
        transform: translateY(-2px);
        background: #ffffff;
        box-shadow: 0 6px 16px rgba(0,0,0,0.06);
    }
    /* Gantt Chart Dasarian Container */
    .dasarian-scroll-wrapper {
        overflow-x: auto;
        padding-bottom: 8px;
    }
    .dasarian-timeline-grid {
        display: grid;
        grid-template-columns: repeat(36, minmax(42px, 1fr));
        gap: 3px;
        min-width: 1550px;
    }
    .dasarian-cell {
        border-radius: 6px;
        padding: 8px 3px;
        text-align: center;
        font-size: 10px;
        font-weight: 700;
        color: #ffffff;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-height: 85px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    }
    .dasarian-cell:hover {
        transform: scale(1.06);
        z-index: 2;
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }
    .dasarian-month-header {
        grid-column: span 3;
        text-align: center;
        background: #f1f5f9;
        color: #334155;
        font-size: 11px;
        font-weight: 800;
        padding: 5px 0;
        border-radius: 6px;
        margin-bottom: 4px;
        border: 1px solid #e2e8f0;
    }
    /* Legend Leaflet */
    .katam-legend {
        background: rgba(255, 255, 255, 0.95);
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.15);
        font-size: 11px;
        line-height: 18px;
        color: #1e293b;
        max-width: 250px;
    }
    .badge-soft-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    .badge-soft-primary { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .badge-soft-warning { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
    .badge-soft-danger  { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .badge-soft-purple  { background: #f3e8ff; color: #7e22ce; border: 1px solid #e9d5ff; }
</style>
@endpush

@section('content')
<div class="main-content-container container-fluid px-3 px-md-4 pt-3 pb-5">
    <!-- Header Halaman -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h4 class="font-weight-bold text-dark mb-1">
                <i class="fas fa-calendar-alt text-primary mr-2"></i>Kalender Tanam Spasial Dinamis (KATAM SDSS)
            </h4>
            <span class="text-muted" style="font-size: 0.85rem;">
                Sinkronisasi Jadwal Debit Jaringan Irigasi KORSDA PU Pengairan, Ramalan Agroklimat, &amp; Sifat Tanah 15 SPT Banyuwangi
            </span>
        </div>
        <div class="d-flex align-items-center">
            <span class="badge badge-soft-success font-weight-bold px-3 py-2 mr-2" style="font-size: 0.8rem; border-radius: 20px;">
                <i class="fas fa-water mr-1"></i> Terpadu 11 KORSDA
            </span>
            <button type="button" class="btn btn-outline-primary btn-sm font-weight-bold shadow-sm" onclick="window.print()" style="border-radius: 8px;">
                <i class="fas fa-print mr-1"></i> Cetak Jadwal
            </button>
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
            <a class="nav-link font-weight-bold text-muted" href="{{ route('dashboard.ltt.satellite') }}" style="border: none; border-bottom: 3px solid transparent; padding: 9px 18px; font-size: 0.88rem;">
                <i class="fas fa-satellite mr-1 text-primary"></i> 2. Validasi Satelit &amp; Neraca Pangan
                <span class="badge badge-primary ml-1" style="font-size: 0.65rem;">NDVI</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active font-weight-bold" href="javascript:void(0)" style="color: #0d9488; border: none; border-bottom: 3px solid #0d9488; background: transparent; padding: 9px 18px; font-size: 0.88rem;">
                <i class="fas fa-calendar-alt mr-1 text-warning"></i> 3. Kalender Tanam Dinamis (KATAM)
                <span class="badge badge-warning text-dark ml-1" style="font-size: 0.65rem;">KORSDA</span>
            </a>
        </li>
    </ul>

    <!-- KPI Ringkasan Geospasial Agroklimat -->
    <div class="row mb-3">
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Wilayah KORSDA Terkait</div>
                <h5 class="font-weight-bold text-primary mb-0 mt-1" id="kpi-korsda-name">KORSDA BANYUWANGI</h5>
                <small class="text-muted" id="kpi-korsda-status">Status: Memuat...</small>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Musim Tanam Aktif</div>
                <h5 class="font-weight-bold text-success mb-0 mt-1" id="kpi-active-season">MT-1 Rendengan</h5>
                <small class="text-muted" id="kpi-active-period">Okt s.d. Mar</small>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Jadwal Olah Tanah Optimal</div>
                <h5 class="font-weight-bold text-dark mb-0 mt-1" id="kpi-optimal-olah">01 Nov – 20 Nov</h5>
                <small class="text-muted">Rekomendasi Buka Pintu Bendung</small>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="kpi-mini-card">
                <div class="text-muted text-uppercase" style="font-size: 0.68rem; font-weight: 700;">Komoditas Prioritas Wilayah</div>
                <h5 class="font-weight-bold text-info mb-0 mt-1" id="kpi-recommended-crop">Padi Sawah (100%)</h5>
                <small class="text-muted" id="kpi-crop-variety">Inpari 32, Ciherang</small>
            </div>
        </div>
    </div>

    <!-- Filter Bar Interaktif: Kecamatan, Desa, & Musim Tanam -->
    <div class="card katam-card mb-3 p-3">
        <div class="row align-items-center">
            <!-- Kecamatan -->
            <div class="col-12 col-md-4 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-map-marker-alt text-danger mr-1"></i> Pilih Kecamatan
                </label>
                <select id="filter-district" class="form-control select2">
                    <option value="">-- Seluruh Kabupaten (Rata-rata Banyuwangi) --</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Desa (Dinamis Berdasarkan Kecamatan) -->
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-home text-success mr-1"></i> Desa / Kelurahan
                </label>
                <select id="filter-subdistrict" class="form-control select2">
                    <option value="">-- Semua Desa di Kecamatan --</option>
                </select>
            </div>

            <!-- Musim Tanam (MT) -->
            <div class="col-12 col-md-3 mb-2 mb-md-0">
                <label class="text-muted font-weight-bold mb-1" style="font-size: 0.78rem;">
                    <i class="fas fa-cloud-sun-rain text-primary mr-1"></i> Target Musim Tanam
                </label>
                <select id="filter-mt" class="form-control select2">
                    @foreach($seasons as $k => $s)
                        <option value="{{ $k }}" {{ $k === 'MT1' ? 'selected' : '' }}>{{ $s['name'] }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Tombol Aksi -->
            <div class="col-12 col-md-2 text-md-right mt-2 mt-md-0">
                <label class="d-none d-md-block text-transparent mb-1" style="font-size: 0.78rem;">Aksi</label>
                <button type="button" class="btn btn-primary btn-sm btn-block font-weight-bold py-2 shadow-sm" id="btn-apply-filter" onclick="loadKatamData()">
                    <i class="fas fa-sync-alt mr-1"></i> Terapkan
                </button>
            </div>
        </div>
    </div>

    <!-- SEKSI 1: GANTT CHART TIMELINE KALENDER TANAM 36 DASARIAN -->
    <div class="card katam-card mb-4 p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div>
                <h6 class="font-weight-bold text-dark mb-0">
                    <i class="fas fa-stream text-primary mr-2"></i>Timeline Siklus Tanam Presisi (36 Dasarian / 12 Bulan)
                </h6>
                <small class="text-muted">Klik pada setiap kotak dasarian untuk melihat rekomendasi detail per 10 hari.</small>
            </div>
            <!-- Legend Singkat -->
            <div class="d-none d-lg-flex align-items-center gap-2" style="font-size: 0.72rem;">
                <span class="badge badge-soft-purple px-2 py-1 mr-1">■ Olah Tanah</span>
                <span class="badge badge-soft-success px-2 py-1 mr-1">■ Vegetatif/Tanam</span>
                <span class="badge badge-soft-warning px-2 py-1 mr-1">■ Panen Raya</span>
                <span class="badge badge-soft-primary px-2 py-1 mr-1">■ Gilir MT-2</span>
                <span class="badge px-2 py-1 mr-1" style="background:#d9f99d; color:#365314;">■ Palawija MT-3</span>
                <span class="badge px-2 py-1" style="background:#e2e8f0; color:#475569;">■ Bera Sanitasi</span>
            </div>
        </div>

        <div class="dasarian-scroll-wrapper">
            <!-- Header 12 Bulan -->
            <div class="dasarian-timeline-grid mb-1">
                @php
                    $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                @endphp
                @foreach($monthNames as $m)
                    <div class="dasarian-month-header">{{ $m }}</div>
                @endforeach
            </div>

            <!-- Kontainer Kotak Dasarian (Direncanakan Dinamis via JS) -->
            <div class="dasarian-timeline-grid" id="dasarian-grid-container">
                <!-- Dirender secara asinkron dari API -->
            </div>
        </div>
    </div>

    <!-- SEKSI 2: PETA INTERAKTIF KORSDA & GRAFIK NERACA AIR 12 BULAN -->
    <div class="row mb-4">
        <!-- Kolom Peta Spasial Jaringan Irigasi & SPT -->
        <div class="col-12 col-lg-7 mb-3 mb-lg-0">
            <div class="card katam-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-map-marked-alt text-success mr-2"></i>Peta Spasial Infrastruktur KORSDA &amp; Poligon SPT
                        </h6>
                        <small class="text-muted">Aset Bendung &amp; Saluran PU Pengairan dalam radius wilayah tanam.</small>
                    </div>
                    <div>
                        <span class="badge badge-light border text-muted" id="map-asset-count" style="font-size: 0.75rem;">0 Aset Irigasi</span>
                    </div>
                </div>
                <div id="katam-map"></div>
            </div>
        </div>

        <!-- Kolom Grafik Neraca Ketersediaan Air 12 Bulan -->
        <div class="col-12 col-lg-5">
            <div class="card katam-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="font-weight-bold text-dark mb-0">
                            <i class="fas fa-chart-bar text-info mr-2"></i>Neraca Ketersediaan Air (Water Balance)
                        </h6>
                        <small class="text-muted">Pasokan Air vs Kebutuhan Tanaman Padi (mm/bulan)</small>
                    </div>
                </div>
                <div style="height: 310px; position: relative;">
                    <canvas id="waterBalanceChart"></canvas>
                </div>
                <!-- Kartu Status Keberlanjutan Air -->
                <div class="mt-3 p-2 border rounded bg-light" id="water-status-summary-card">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="font-weight-bold text-dark" style="font-size: 0.8rem;">Indeks Kecukupan Air Rata-rata:</span>
                        <span class="badge badge-success font-weight-bold" id="badge-wsi-overall" style="font-size: 0.8rem;">1.28 (Surplus Mantap)</span>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 0.75rem;" id="text-wsi-desc">
                        Pasokan curah hujan efektif dan suplai saluran KORSDA mencukupi 100% kebutuhan fase vegetatif padi sawah.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SEKSI 3: PANDUAN AGRONOMIS TEKNIS & DINAMIKA AIR 15 SPT -->
    <div class="row">
        <!-- Panel Detail Rekomendasi Musim Tanam Terpilih -->
        <div class="col-12 col-lg-6 mb-3 mb-lg-0">
            <div class="card katam-card p-3 h-100">
                <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-3">
                    <i class="fas fa-clipboard-check text-primary mr-2"></i>Petunjuk Teknis Agronomi (<span id="rekom-season-title">MT-1 Rendengan</span>)
                </h6>

                <div class="row mb-2">
                    <div class="col-6 mb-2">
                        <small class="text-muted d-block font-weight-bold">Waktu Olah Tanah:</small>
                        <span class="font-weight-bold text-dark" style="font-size: 0.88rem;" id="rec-olah-tanah">-</span>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted d-block font-weight-bold">Waktu Sebar / Tanam:</small>
                        <span class="font-weight-bold text-success" style="font-size: 0.88rem;" id="rec-sebar-tanam">-</span>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted d-block font-weight-bold">Perkiraan Panen Raya:</small>
                        <span class="font-weight-bold text-warning" style="font-size: 0.88rem;" id="rec-panen">-</span>
                    </div>
                    <div class="col-6 mb-2">
                        <small class="text-muted d-block font-weight-bold">Status Kesesuaian:</small>
                        <span class="badge badge-success" id="rec-status-badge">Sangat Optimal</span>
                    </div>
                </div>

                <div class="p-2 mb-2 bg-light rounded border">
                    <small class="text-muted font-weight-bold d-block">🌾 Varietas Anjuran Bersertifikat:</small>
                    <span class="text-dark font-weight-bold" style="font-size: 0.82rem;" id="rec-varietas">-</span>
                </div>

                <div class="p-2 mb-2 bg-light rounded border">
                    <small class="text-muted font-weight-bold d-block">🧪 Rekomendasi Pemupukan Dasar:</small>
                    <span class="text-muted" style="font-size: 0.8rem;" id="rec-pupuk">-</span>
                </div>

                <div class="p-2 bg-light rounded border">
                    <small class="text-danger font-weight-bold d-block">⚠️ Mitigasi Hama &amp; Penyakit (OPT) Awal Tanam:</small>
                    <span class="text-muted" style="font-size: 0.8rem;" id="rec-opt">-</span>
                </div>
            </div>
        </div>

        <!-- Panel Dinamika Air Karakteristik 15 SPT Tanah -->
        <div class="col-12 col-lg-6">
            <div class="card katam-card p-3 h-100">
                <h6 class="font-weight-bold text-dark border-bottom pb-2 mb-3">
                    <i class="fas fa-layer-group text-warning mr-2"></i>Dinamika Air Tanah 15 Satuan Peta Tanah (SPT)
                </h6>
                <div class="table-responsive" style="max-height: 330px; overflow-y: auto;">
                    <table class="table table-sm table-hover mb-0" style="font-size: 0.78rem;">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th>SPT</th>
                                <th>Nama Tanah &amp; Tekstur</th>
                                <th>Drainase</th>
                                <th>Karakteristik Air Olah Tanah</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-spt-dynamics">
                            <!-- Diisi via JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    let katamMap = null;
    let layerGroupIrigasi = null;
    let layerGroupTanah = null;
    let waterChartInstance = null;
    let cachedKatamData = null;

    document.addEventListener('DOMContentLoaded', function () {
        initKatamMap();
        initFilterHandlers();
        loadKatamData();
    });

    function initKatamMap() {
        const banyuwangiCenter = [-8.35, 114.28];
        const defaultZoom = 10;

        katamMap = L.map('katam-map', {
            center: banyuwangiCenter,
            zoom: defaultZoom,
            zoomControl: true,
            preferCanvas: true
        });

        // Base Layer OpenStreetMap
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
        }).addTo(katamMap);

        layerGroupIrigasi = L.layerGroup().addTo(katamMap);
        layerGroupTanah = L.layerGroup().addTo(katamMap);

        // Control Layer Switcher
        const overlays = {
            "💧 <b>Infrastruktur Irigasi PU (KORSDA)</b>": layerGroupIrigasi,
            "🌋 <b>Satuan Peta Tanah (15 SPT)</b>": layerGroupTanah
        };
        L.control.layers(null, overlays, { collapsed: false, position: 'topright' }).addTo(katamMap);
    }

    function initFilterHandlers() {
        if ($.fn.select2) {
            $('.select2').select2({ width: '100%' });
        }

        // Ketika kecamatan berubah, muat daftar desa
        $('#filter-district').on('change', function () {
            const districtId = $(this).val();
            const subdistrictSelect = $('#filter-subdistrict');
            subdistrictSelect.html('<option value="">-- Semua Desa di Kecamatan --</option>');

            if (districtId) {
                $.getJSON(`{{ route('dashboard.kalender-tanam.data') }}?district_id=${districtId}`, function (res) {
                    if (res.subdistricts) {
                        res.subdistricts.forEach(sd => {
                            subdistrictSelect.append(new Option(sd.name, sd.id));
                        });
                    }
                    subdistrictSelect.trigger('change');
                });
            }
        });
    }

    function loadKatamData() {
        const districtId = $('#filter-district').val();
        const subdistrictId = $('#filter-subdistrict').val();
        const mtKey = $('#filter-mt').val();

        const url = `{{ route('dashboard.kalender-tanam.data') }}?district_id=${districtId}&subdistrict_id=${subdistrictId}&mt=${mtKey}`;

        $.getJSON(url, function (res) {
            if (!res.success) return;
            cachedKatamData = res.data;

            updateKpiCards(cachedKatamData);
            renderDasarianGrid(cachedKatamData.timeline_dasarian);
            renderWaterBalanceChart(cachedKatamData.water_balance_12_months);
            renderAgronomicGuide(cachedKatamData.zone_recommendation);
            renderSptDynamicsTable(cachedKatamData.spt_water_dynamics);
            loadMapLayers(districtId);
        });
    }

    function updateKpiCards(data) {
        document.getElementById('kpi-korsda-name').textContent = `KORSDA ${data.korsda}`;
        document.getElementById('kpi-korsda-status').textContent = `Status: ${data.korsda_info.debit_level} Debit`;
        document.getElementById('kpi-active-season').textContent = data.zone_recommendation.musim_aktif;
        document.getElementById('kpi-active-period').textContent = data.zone_recommendation.rentang_periode;
        document.getElementById('kpi-optimal-olah').textContent = data.zone_recommendation.jadwal_olah_tanah_optimal;
        document.getElementById('kpi-recommended-crop').textContent = data.zone_recommendation.rekomendasi_utama;
        document.getElementById('kpi-crop-variety').textContent = data.zone_recommendation.varietas_unggulan.split(',')[0] || '-';
    }

    function renderDasarianGrid(timeline) {
        const container = document.getElementById('dasarian-grid-container');
        container.replaceChildren();

        if (!timeline || timeline.length === 0) return;

        timeline.forEach((item, idx) => {
            const cell = document.createElement('div');
            cell.className = 'dasarian-cell';
            cell.style.backgroundColor = item.color_hex;
            cell.title = `${item.label} (${item.activity_label}) - Target: ${item.target_commodity}`;

            cell.innerHTML = `
                <div>${item.label.split(' ')[0]} ${item.label.split(' ')[1]}</div>
                <div style="font-size: 8px; opacity: 0.9;">${item.target_commodity.substring(0, 10)}</div>
                <div style="font-size: 9px;"><i class="fas fa-seedling"></i></div>
            `;

            cell.onclick = function () {
                Swal.fire({
                    title: `<span style="font-size: 1.1rem; color:#1e293b;">Dasarian ${item.label}</span>`,
                    html: `
                        <div class="text-left" style="font-size: 0.88rem;">
                            <p class="mb-1"><strong>Fase Kegiatan:</strong> <span class="badge badge-info">${item.activity_label}</span></p>
                            <p class="mb-1"><strong>Komoditas Anjuran:</strong> <b>${item.target_commodity}</b></p>
                            <p class="mb-0"><strong>Status Air Bulanan:</strong> <span class="badge badge-success">${item.water_status.replace(/_/g, ' ')}</span></p>
                        </div>
                    `,
                    icon: 'info',
                    confirmButtonText: 'Tutup'
                });
            };

            container.appendChild(cell);
        });
    }

    function renderWaterBalanceChart(wbList) {
        const ctx = document.getElementById('waterBalanceChart').getContext('2d');
        if (waterChartInstance) {
            waterChartInstance.destroy();
        }

        const labels = wbList.map(item => item.month_name.substring(0, 3));
        const pasokanData = wbList.map(item => item.total_pasokan_mm);
        const kebutuhanPadi = wbList.map(item => item.kebutuhan_padi_mm);
        const kebutuhanPalawija = wbList.map(item => item.kebutuhan_palawija_mm);

        waterChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Total Pasokan Air (Hujan + Irigasi PU)',
                        data: pasokanData,
                        backgroundColor: 'rgba(59, 130, 246, 0.75)',
                        borderColor: '#2563eb',
                        borderWidth: 1.5,
                        borderRadius: 4
                    },
                    {
                        type: 'line',
                        label: 'Kebutuhan Air Padi Sawah',
                        data: kebutuhanPadi,
                        borderColor: '#ef4444',
                        backgroundColor: 'transparent',
                        borderWidth: 2.5,
                        borderDash: [5, 5],
                        pointRadius: 3
                    },
                    {
                        type: 'line',
                        label: 'Kebutuhan Air Palawija/Jagung',
                        data: kebutuhanPalawija,
                        borderColor: '#10b981',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        pointRadius: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'bottom', labels: { boxWidth: 12, fontSize: 10 } },
                scales: {
                    yAxes: [{
                        ticks: { beginAtZero: true, fontSize: 10 },
                        scaleLabel: { display: true, labelString: 'Kapasitas (mm/bulan)' }
                    }],
                    xAxes: [{
                        ticks: { fontSize: 10 }
                    }]
                }
            }
        });
    }

    function renderAgronomicGuide(rec) {
        document.getElementById('rekom-season-title').textContent = rec.musim_aktif;
        document.getElementById('rec-olah-tanah').textContent = rec.jadwal_olah_tanah_optimal;
        document.getElementById('rec-sebar-tanam').textContent = rec.jadwal_sebar_tanam_optimal;
        document.getElementById('rec-panen').textContent = rec.estimasi_panen_raya;
        document.getElementById('rec-status-badge').textContent = rec.status_kesesuaian.replace(/_/g, ' ');
        document.getElementById('rec-varietas').textContent = rec.varietas_unggulan;
        document.getElementById('rec-pupuk').textContent = rec.dosis_pupuk_dasar;
        document.getElementById('rec-opt').textContent = rec.peringatan_opt;
    }

    function renderSptDynamicsTable(sptList) {
        const tbody = document.getElementById('tbody-spt-dynamics');
        tbody.replaceChildren();

        if (!sptList || sptList.length === 0) return;

        sptList.forEach(s => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><span class="badge badge-secondary" style="background-color: ${s.color};">SPT ${s.spt}</span></td>
                <td><b>${s.nama_tanah}</b><br><small class="text-muted">${s.tekstur || '-'}</small></td>
                <td><span class="badge badge-light border">${s.drainase || '-'}</span></td>
                <td><span class="font-weight-bold" style="color: ${s.color}; font-size: 0.75rem;">${s.karakter_air}</span><br><small class="text-muted">${s.anjuran_olah}</small></td>
            `;
            tbody.appendChild(tr);
        });
    }

    function loadMapLayers(districtId) {
        layerGroupIrigasi.clearLayers();
        layerGroupTanah.clearLayers();

        // 1. Muat Layer Irigasi KORSDA
        $.getJSON(`{{ route('dashboard.kalender-tanam.geojson') }}?layer=irigasi&district_id=${districtId || ''}`, function (geo) {
            if (geo.features && geo.features.length > 0) {
                if (geo.meta && geo.meta.is_all) {
                    document.getElementById('map-asset-count').textContent = `${geo.features.length} Aset Irigasi PU (11 KORSDA Se-Kabupaten)`;
                } else {
                    document.getElementById('map-asset-count').textContent = `${geo.features.length} Aset KORSDA ${geo.meta?.korsda || ''}`;
                }
                
                const irigasiLayer = L.geoJSON(geo, {
                    pointToLayer: function (feat, latlng) {
                        return L.circleMarker(latlng, {
                            radius: 6,
                            fillColor: '#0284c7',
                            color: '#ffffff',
                            weight: 2,
                            opacity: 1,
                            fillOpacity: 0.85
                        });
                    },
                    style: function (feat) {
                        return {
                            color: '#0284c7',
                            weight: 3,
                            opacity: 0.85
                        };
                    },
                    onEachFeature: function (feat, layer) {
                        const p = feat.properties;
                        layer.bindPopup(`
                            <div style="font-size: 12px; min-width: 170px;">
                                <strong style="color: #0369a1;">💧 ${p.nama_objek}</strong><br>
                                <span class="text-muted">KORSDA:</span> <b>${p.korsda}</b><br>
                                <span class="text-muted">Kategori:</span> ${p.kategori}<br>
                                <span class="text-muted">D.I:</span> ${p.nama_di || '-'}<br>
                                <span class="text-muted">Elevasi:</span> ${p.elevasi ? p.elevasi + ' mdpl' : '-'}
                            </div>
                        `);
                    }
                });
                layerGroupIrigasi.addLayer(irigasiLayer);
            } else {
                document.getElementById('map-asset-count').textContent = '0 Aset Irigasi';
            }
        });

        // 2. Muat Layer Poligon Satuan Peta Tanah (15 SPT)
        $.getJSON(`{{ route('dashboard.kalender-tanam.geojson') }}?layer=tanah`, function (geo) {
            if (geo.features && geo.features.length > 0) {
                const tanahLayer = L.geoJSON(geo, {
                    style: function (feat) {
                        const p = feat.properties;
                        return {
                            color: p.warna_hex || '#8B5A2B',
                            weight: 1.5,
                            fillColor: p.warna_hex || '#8B5A2B',
                            fillOpacity: 0.35
                        };
                    },
                    onEachFeature: function (feat, layer) {
                        const p = feat.properties;
                        layer.bindPopup(`
                            <div style="font-size: 12px; min-width: 170px;">
                                <strong style="color: #8B5A2B;">🌋 SPT ${p.spt}: ${p.nama_tanah}</strong><br>
                                <span class="text-muted">Ordo:</span> ${p.ordo}<br>
                                <span class="text-muted">Drainase:</span> <b>${p.drainase}</b><br>
                                <span class="text-muted">Tekstur:</span> ${p.tekstur}<br>
                                <span class="text-muted">Kesuburan:</span> ${p.kesuburan}
                            </div>
                        `);
                    }
                });
                layerGroupTanah.addLayer(tanahLayer);
            }
        });
    }
</script>
@endpush
