@extends('dashboard.template')

@section('title', 'Kantor Pelayanan Pertanian & Peternakan')

@section('content')
<style>
    /* Styling Khusus Modul Kantor Pelayanan */
    .office-hero-banner {
        background: linear-gradient(135deg, #064e3b 0%, #047857 45%, #0284c7 100%);
        border-radius: 16px;
        padding: 26px 30px;
        color: #ffffff;
        box-shadow: 0 10px 25px -5px rgba(6, 78, 59, 0.35);
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }
    .office-hero-banner::after {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 260px;
        height: 260px;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 50%;
        pointer-events: none;
    }
    .office-hero-badge {
        display: inline-flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.3);
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        margin-bottom: 10px;
    }

    /* KPI Cards */
    .kpi-office-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        height: 100%;
    }
    .kpi-office-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px -6px rgba(0, 0, 0, 0.08);
        border-color: #cbd5e1;
    }
    .kpi-office-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .kpi-office-value {
        font-size: 26px;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.5px;
        color: #0f172a;
    }
    .kpi-office-label {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: #64748b;
    }

    /* Custom Nav Tabs */
    .nav-office-tabs {
        border-bottom: 2px solid #e2e8f0;
        margin-bottom: 20px;
    }
    .nav-office-tabs .nav-link {
        font-weight: 700;
        font-size: 13.5px;
        color: #64748b;
        border: none;
        border-bottom: 3px solid transparent;
        padding: 12px 20px;
        transition: all 0.2s;
    }
    .nav-office-tabs .nav-link:hover {
        color: #047857;
        border-color: transparent;
    }
    .nav-office-tabs .nav-link.active {
        color: #047857;
        border-bottom: 3px solid #047857;
        background: transparent;
    }

    /* Leaflet Map Box */
    #map-service-offices {
        width: 100%;
        height: 620px;
        border-radius: 12px;
        z-index: 1;
    }
    .map-filter-floating {
        position: absolute;
        top: 15px;
        left: 65px;
        z-index: 1000;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(6px);
        padding: 8px 14px;
        border-radius: 10px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .map-legend-box {
        background: rgba(255, 255, 255, 0.95);
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
        font-size: 12px;
        line-height: 1.6;
        color: #1e293b;
        border: 1px solid #e2e8f0;
    }

    /* Custom Leaflet Marker Icons */
    .office-custom-marker {
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        color: #ffffff;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.35);
        border: 2.5px solid #ffffff;
        transition: transform 0.2s;
    }
    .office-custom-marker:hover {
        transform: scale(1.15);
    }
    .office-marker-bpp {
        background: linear-gradient(135deg, #10b981 0%, #047857 100%);
    }
    .office-marker-puskeswan {
        background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
    }
    .office-marker-rph {
        background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);
    }

    /* Popup Styling */
    .leaflet-popup-content-wrapper {
        border-radius: 14px !important;
        padding: 0 !important;
        overflow: hidden;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2) !important;
    }
    .leaflet-popup-content {
        margin: 0 !important;
        line-height: 1.45;
    }
    .office-popup-header {
        padding: 14px 16px;
        color: #ffffff;
    }
    .office-popup-body {
        padding: 14px 16px;
        font-size: 12.5px;
    }

    /* Badges */
    .badge-bpp {
        background-color: #10b981;
        color: #ffffff;
        font-weight: 700;
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 6px;
    }
    .badge-puskeswan {
        background-color: #0284c7;
        color: #ffffff;
        font-weight: 700;
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 6px;
    }
    .badge-rph {
        background-color: #d97706;
        color: #ffffff;
        font-weight: 700;
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 6px;
    }
    .badge-active-user {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
        font-size: 10.5px;
        padding: 2px 7px;
        border-radius: 6px;
        font-weight: 600;
    }
</style>

<div class="main-content-container container-fluid px-4 py-3">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-3 mt-2">
        <div>
            <span class="text-uppercase font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">
                DASHBOARD / BASIS DATA / KANTOR PELAYANAN
            </span>
            <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">
                KANTOR PELAYANAN PERTANIAN &amp; PETERNAKAN
            </h3>
        </div>
        <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
            <a href="{{ route('dashboard.data-employee') }}" class="btn btn-outline-secondary btn-sm px-3 mr-2 font-weight-bold">
                <i class="fas fa-users mr-1"></i> Data Pegawai
            </a>
            <button type="button" class="btn btn-success btn-sm px-3 font-weight-bold" onclick="refreshOfficesData()">
                <i class="fas fa-sync-alt mr-1"></i> Sinkronkan Data
            </button>
        </div>
    </div>

    <!-- Hero Banner -->
    <div class="office-hero-banner">
        <div class="office-hero-badge">
            <i class="fas fa-map-marked-alt mr-1.5"></i> Jaringan Pelayanan Dinas Pertanian dan Pangan Banyuwangi
        </div>
        <h4 class="font-weight-bold text-white mb-2" style="letter-spacing: -0.3px;">
            Peta Sebaran &amp; Profil 39 Fasilitas Pelayanan Teknis Lapangan
        </h4>
        <p class="mb-0" style="color: rgba(255, 255, 255, 0.9); font-size: 13.5px; max-width: 860px;">
            Mencakup <b>20 Balai Penyuluhan Pertanian (BPP)</b> terdistribusi di kecamatan agropolitan, 
            <b>12 Pusat Kesehatan Hewan (PUSKESWAN)</b>, dan <b>7 Rumah Potong Hewan (RPH)</b> higienis. 
            Terintegrasi langsung dengan master data personel pegawai (Koordinator BPP, Medik Veteriner, dan Penyuluh Pertanian Lapangan).
        </p>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="row mb-4">
        <!-- Card 1: BPP -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-office-card" style="border-left: 4px solid #10b981;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-office-label text-success">Balai Penyuluhan Pertanian</span>
                    <div class="kpi-office-icon" style="background: rgba(16, 185, 129, 0.12); color: #10b981;">
                        <i class="fas fa-seedling"></i>
                    </div>
                </div>
                <div class="kpi-office-value">{{ $stats['total_bpp'] }} <span style="font-size: 15px; font-weight: 600; color: #64748b;">Unit BPP</span></div>
                <div class="small text-muted mt-2">
                    <i class="fas fa-check-circle text-success mr-1"></i> Melayani 25 Kecamatan Agropolitan
                </div>
            </div>
        </div>

        <!-- Card 2: PUSKESWAN -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-office-card" style="border-left: 4px solid #0284c7;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-office-label" style="color: #0284c7;">Pusat Kesehatan Hewan</span>
                    <div class="kpi-office-icon" style="background: rgba(2, 132, 199, 0.12); color: #0284c7;">
                        <i class="fas fa-stethoscope"></i>
                    </div>
                </div>
                <div class="kpi-office-value">{{ $stats['total_puskeswan'] }} <span style="font-size: 15px; font-weight: 600; color: #64748b;">Puskeswan</span></div>
                <div class="small text-muted mt-2">
                    <i class="fas fa-heartbeat mr-1" style="color: #0284c7;"></i> Layanan Medis Veteriner &amp; Vaksinasi
                </div>
            </div>
        </div>

        <!-- Card 3: RPH -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-office-card" style="border-left: 4px solid #d97706;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-office-label" style="color: #d97706;">Rumah Potong Hewan</span>
                    <div class="kpi-office-icon" style="background: rgba(217, 119, 6, 0.12); color: #d97706;">
                        <i class="fas fa-warehouse"></i>
                    </div>
                </div>
                <div class="kpi-office-value">{{ $stats['total_rph'] }} <span style="font-size: 15px; font-weight: 600; color: #64748b;">Unit RPH</span></div>
                <div class="small text-muted mt-2">
                    <i class="fas fa-shield-alt text-warning mr-1"></i> Jaminan Daging Aman, Sehat, Utuh &amp; Halal
                </div>
            </div>
        </div>

        <!-- Card 4: Personel -->
        <div class="col-xl-3 col-md-6 mb-3">
            <div class="kpi-office-card" style="border-left: 4px solid #6366f1;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="kpi-office-label" style="color: #6366f1;">Total Personel Aktif</span>
                    <div class="kpi-office-icon" style="background: rgba(99, 102, 241, 0.12); color: #6366f1;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="kpi-office-value">{{ $stats['total_personnel'] }} <span style="font-size: 15px; font-weight: 600; color: #64748b;">Pegawai</span></div>
                <div class="small text-muted mt-2">
                    <b>{{ $stats['total_koordinator'] }}</b> Koordinator &bull; <b>{{ $stats['total_vet'] }}</b> Dokter Hewan &bull; <b>{{ $stats['total_ppl'] }}</b> PPL
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs nav-office-tabs" id="officeTabs" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="tab-map-link" data-toggle="tab" href="#tab-map" role="tab">
                <i class="fas fa-map-marked-alt mr-1.5 text-success"></i> 1. Peta Spasial Layanan (GIS)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-bpp-link" data-toggle="tab" href="#tab-bpp" role="tab">
                <i class="fas fa-seedling mr-1.5 text-success"></i> 2. Balai Penyuluhan Pertanian (20 BPP)
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="tab-facilities-link" data-toggle="tab" href="#tab-facilities" role="tab">
                <i class="fas fa-clinic-medical mr-1.5 text-primary"></i> 3. Unit Layanan Keswan &amp; RPH (19 Unit)
            </a>
        </li>
    </ul>

    <!-- Tab Content -->
    <div class="tab-content" id="officeTabsContent">

        <!-- ============================================================== -->
        <!-- TAB 1: PETA SPASIAL LAYANAN (GIS LEAFLET)                      -->
        <!-- ============================================================== -->
        <div class="tab-pane fade show active" id="tab-map" role="tabpanel">
            <div class="card card-small mb-4 shadow-sm">
                <div class="card-header py-3 px-4 d-flex flex-wrap justify-content-between align-items-center bg-white border-bottom">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-globe-asia text-success mr-1"></i> Sebaran Geografis Kantor Pelayanan Pertanian &amp; Peternakan
                        </h6>
                        <span class="text-muted small">Klik titik koordinat kantor pada peta untuk melihat foto, koordinator, dan personel yang bertugas.</span>
                    </div>

                    <!-- Filter Layer Cepat -->
                    <div class="d-flex align-items-center flex-wrap gap-2 mt-2 mt-md-0">
                        <div class="btn-group btn-group-toggle mr-2" data-toggle="buttons">
                            <label class="btn btn-sm btn-outline-secondary active" onclick="filterMapLayer('ALL')">
                                <input type="radio" name="layerFilter" checked> Semua (39)
                            </label>
                            <label class="btn btn-sm btn-outline-success" onclick="filterMapLayer('BPP')">
                                <input type="radio" name="layerFilter"> <i class="fas fa-seedling mr-1"></i> BPP (20)
                            </label>
                            <label class="btn btn-sm btn-outline-primary" onclick="filterMapLayer('PUSKESWAN')">
                                <input type="radio" name="layerFilter"> <i class="fas fa-stethoscope mr-1"></i> Puskeswan (12)
                            </label>
                            <label class="btn btn-sm btn-outline-warning" onclick="filterMapLayer('RPH')">
                                <input type="radio" name="layerFilter"> <i class="fas fa-warehouse mr-1"></i> RPH (7)
                            </label>
                        </div>

                        <select id="map-filter-district" class="form-control form-control-sm" style="width: 170px;" onchange="filterMapByDistrict(this.value)">
                            <option value="">Semua Kecamatan</option>
                            @foreach ($districts as $d)
                                <option value="{{ $d->name }}">{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="card-body p-0 position-relative">
                    <div id="map-service-offices"></div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 2: BALAI PENYULUHAN PERTANIAN (20 BPP)                     -->
        <!-- ============================================================== -->
        <div class="tab-pane fade" id="tab-bpp" role="tabpanel">
            <div class="card card-small mb-4 shadow-sm">
                <div class="card-header py-3 px-4 d-flex flex-wrap justify-content-between align-items-center bg-white border-bottom">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-seedling text-success mr-1"></i> Daftar 20 Balai Penyuluhan Pertanian (BPP) Kabupaten Banyuwangi
                        </h6>
                        <span class="text-muted small">Basis data kelembagaan penyuluhan pertanian, koordinator wilayah, demplot, dan kelompok binaan.</span>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0" id="table-bpp-centers" style="width: 100%; font-size: 13px;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center" style="width: 40px;">No</th>
                                    <th>Nama BPP</th>
                                    <th>Kecamatan Wilayah</th>
                                    <th>Koordinator BPP (Aktif)</th>
                                    <th class="text-center">Personel Pegawai</th>
                                    <th class="text-center">Poktan / Gapoktan</th>
                                    <th>Komoditas Dominan</th>
                                    <th>Kontak / WA</th>
                                    <th class="text-center" style="width: 110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bppList as $idx => $bpp)
                                    <tr>
                                        <td class="text-center align-middle font-weight-bold">{{ $idx + 1 }}</td>
                                        <td class="align-middle">
                                            <div class="d-flex align-items-center">
                                                @if ($bpp->photo_url)
                                                    <img src="{{ $bpp->photo_url }}" alt="Foto {{ $bpp->name }}" class="rounded mr-2" style="width: 38px; height: 38px; object-fit: cover; border: 1px solid #cbd5e1;">
                                                @else
                                                    <div class="rounded mr-2 d-flex align-items-center justify-content-center bg-light text-success font-weight-bold" style="width: 38px; height: 38px; border: 1px solid #cbd5e1;">
                                                        <i class="fas fa-seedling"></i>
                                                    </div>
                                                @endif
                                                <div>
                                                    <b class="text-dark">{{ $bpp->name }}</b>
                                                    <div class="small text-muted">Klasifikasi: {{ $bpp->classification ?: 'Madya' }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="align-middle font-weight-bold text-dark">
                                            <i class="fas fa-map-marker-alt text-danger mr-1"></i> {{ $bpp->district_name }}
                                        </td>
                                        <td class="align-middle">
                                            @if ($bpp->coordinator)
                                                <div class="font-weight-bold text-dark">{{ $bpp->coordinator->name }}</div>
                                                <span class="badge-active-user"><i class="fas fa-check-circle mr-1"></i> Pegawai Aktif</span>
                                            @else
                                                <div class="text-muted">{{ $bpp->coordinator_name_kmz ?: 'Belum Ditetapkan' }}</div>
                                                <span class="badge badge-light text-muted small">Data KMZ</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            <button type="button" class="btn btn-sm btn-outline-success px-2 py-1 font-weight-bold" onclick="showBppOfficers({{ $bpp->id }})" title="Lihat Daftar Personel">
                                                <i class="fas fa-users mr-1"></i> {{ $bpp->officers->count() }} Pegawai
                                            </button>
                                        </td>
                                        <td class="text-center align-middle">
                                            <span class="badge badge-pill badge-light font-weight-bold border" style="font-size: 11px;">
                                                {{ $bpp->poktan_count }} Poktan &bull; {{ $bpp->gapoktan_count }} Gapoktan
                                            </span>
                                        </td>
                                        <td class="align-middle small">
                                            {{ $bpp->dominant_commodity ? Str::limit($bpp->dominant_commodity, 32) : '-' }}
                                        </td>
                                        <td class="align-middle">
                                            @if ($bpp->phone)
                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $bpp->phone) }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2 font-weight-bold" title="Hubungi WhatsApp">
                                                    <i class="fab fa-whatsapp mr-1"></i> {{ $bpp->phone }}
                                                </a>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            <button type="button" class="btn btn-sm btn-primary py-1 px-2 mr-1" onclick="openEditBppModal({{ $bpp->id }}, '{{ addslashes($bpp->name) }}', '{{ addslashes($bpp->district_name) }}', {{ $bpp->coordinator_user_id ?: 'null' }}, '{{ $bpp->phone }}', '{{ $bpp->email }}', '{{ addslashes($bpp->address) }}', '{{ $bpp->building_condition }}')" title="Edit Koordinator & Kontak BPP">
                                                <i class="fas fa-pencil-alt"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-info py-1 px-2" onclick="focusOnMap({{ $bpp->latitude }}, {{ $bpp->longitude }}, '{{ addslashes($bpp->name) }}')" title="Buka Titik Peta">
                                                <i class="fas fa-map-marker-alt"></i>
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

        <!-- ============================================================== -->
        <!-- TAB 3: UNIT LAYANAN KESWAN & RPH (19 UNIT)                     -->
        <!-- ============================================================== -->
        <div class="tab-pane fade" id="tab-facilities" role="tabpanel">
            <div class="card card-small mb-4 shadow-sm">
                <div class="card-header py-3 px-4 d-flex flex-wrap justify-content-between align-items-center bg-white border-bottom">
                    <div>
                        <h6 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-clinic-medical text-primary mr-1"></i> Daftar Unit Layanan Puskeswan &amp; Rumah Potong Hewan (RPH)
                        </h6>
                        <span class="text-muted small">12 Pusat Kesehatan Hewan dan 7 Rumah Potong Hewan Kabupaten Banyuwangi.</span>
                    </div>

                    <!-- Filter Jenis Fasilitas -->
                    <div class="btn-group btn-group-toggle mt-2 mt-md-0" data-toggle="buttons">
                        <label class="btn btn-sm btn-outline-secondary active" onclick="filterFacilityTable('ALL')">
                            <input type="radio" name="facFilter" checked> Semua (19)
                        </label>
                        <label class="btn btn-sm btn-outline-primary" onclick="filterFacilityTable('PUSKESWAN')">
                            <input type="radio" name="facFilter"> <i class="fas fa-stethoscope mr-1"></i> Puskeswan (12)
                        </label>
                        <label class="btn btn-sm btn-outline-warning" onclick="filterFacilityTable('RPH')">
                            <input type="radio" name="facFilter"> <i class="fas fa-warehouse mr-1"></i> RPH (7)
                        </label>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0" id="table-facilities" style="width: 100%; font-size: 13px;">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center" style="width: 40px;">No</th>
                                    <th style="width: 120px;">Tipe Layanan</th>
                                    <th>Nama Fasilitas</th>
                                    <th>Kecamatan</th>
                                    <th>Penanggung Jawab / Medik Vet</th>
                                    <th>Alamat Lengkap</th>
                                    <th>Kontak / WA</th>
                                    <th class="text-center" style="width: 110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $fIdx = 1; @endphp
                                @foreach ($puskeswanList->concat($rphList) as $fac)
                                    <tr data-type="{{ $fac->type }}">
                                        <td class="text-center align-middle font-weight-bold">{{ $fIdx++ }}</td>
                                        <td class="align-middle">
                                            @if ($fac->type === 'PUSKESWAN')
                                                <span class="badge-puskeswan"><i class="fas fa-stethoscope mr-1"></i> PUSKESWAN</span>
                                            @else
                                                <span class="badge-rph"><i class="fas fa-warehouse mr-1"></i> RPH</span>
                                            @endif
                                        </td>
                                        <td class="align-middle font-weight-bold text-dark">
                                            {{ $fac->name }}
                                        </td>
                                        <td class="align-middle font-weight-bold">
                                            <i class="fas fa-map-marker-alt text-danger mr-1"></i> {{ $fac->district_name }}
                                        </td>
                                        <td class="align-middle">
                                            @if ($fac->officer)
                                                <div class="font-weight-bold text-dark">{{ $fac->officer->name }}</div>
                                                <span class="badge-active-user"><i class="fas fa-check-circle mr-1"></i> Pegawai Aktif</span>
                                            @else
                                                <div class="text-muted">{{ $fac->pic_name_kmz ?: 'Belum Ditetapkan' }}</div>
                                                <span class="badge badge-light text-muted small">Data KMZ</span>
                                            @endif
                                        </td>
                                        <td class="align-middle small text-muted" style="max-width: 240px;">
                                            {{ $fac->address ?: '-' }}
                                        </td>
                                        <td class="align-middle">
                                            @if ($fac->phone)
                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $fac->phone) }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2 font-weight-bold" title="Hubungi WhatsApp">
                                                    <i class="fab fa-whatsapp mr-1"></i> {{ $fac->phone }}
                                                </a>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center align-middle">
                                            <button type="button" class="btn btn-sm btn-primary py-1 px-2 mr-1" onclick="openEditFacilityModal({{ $fac->id }}, '{{ $fac->type }}', '{{ addslashes($fac->name) }}', '{{ addslashes($fac->district_name) }}', {{ $fac->officer_user_id ?: 'null' }}, '{{ $fac->phone }}', '{{ $fac->email }}', '{{ addslashes($fac->address) }}', '{{ $fac->building_condition }}')" title="Edit Penanggung Jawab & Kontak">
                                                <i class="fas fa-pencil-alt"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-info py-1 px-2" onclick="focusOnMap({{ $fac->latitude }}, {{ $fac->longitude }}, '{{ addslashes($fac->name) }}')" title="Buka Titik Peta">
                                                <i class="fas fa-map-marker-alt"></i>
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

<!-- ============================================================== -->
<!-- MODAL 1: RINCIAN PERSONEL PEGAWAI BPP                         -->
<!-- ============================================================== -->
<div class="modal fade" id="modalBppOfficers" tabindex="-1" role="dialog" aria-labelledby="modalBppOfficersLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title text-white font-weight-bold" id="modalBppOfficersLabel">
                    <i class="fas fa-users mr-1.5"></i> Personel Pegawai &bull; <span id="bpp-modal-title">BPP</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <div class="small text-muted font-weight-bold text-uppercase">Koordinator Wilayah Saat Ini:</div>
                        <div class="font-weight-bold text-dark h6 m-0" id="bpp-modal-coordinator">-</div>
                    </div>
                    <a href="{{ route('dashboard.data-employee') }}" class="btn btn-sm btn-outline-success font-weight-bold">
                        <i class="fas fa-user-edit mr-1"></i> Kelola di Data Pegawai
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered mb-0" id="table-bpp-officers-detail" style="font-size: 13px;">
                        <thead class="bg-light font-weight-bold">
                            <tr>
                                <th style="width: 40px;" class="text-center">No</th>
                                <th>Nama Pegawai</th>
                                <th>Kategori Jabatan</th>
                                <th>Wilayah Desa Binaan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-bpp-officers">
                            <!-- Populated via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL 2: UBAH INFORMASI & KOORDINATOR BPP                      -->
<!-- ============================================================== -->
<div class="modal fade" id="modalEditBpp" tabindex="-1" role="dialog" aria-labelledby="modalEditBppLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title text-white font-weight-bold" id="modalEditBppLabel">
                    <i class="fas fa-pencil-alt mr-1.5"></i> Perbarui Data BPP &amp; Koordinator
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditBpp" onsubmit="submitEditBpp(event)">
                @csrf
                <input type="hidden" id="edit-bpp-id" name="id">
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold small text-muted">Nama BPP &amp; Wilayah Kecamatan</label>
                        <input type="text" id="edit-bpp-name" class="form-control font-weight-bold" readonly>
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit-bpp-coordinator" class="font-weight-bold small text-dark">
                            Pilih Koordinator BPP (Dari Master Pegawai) <span class="text-danger">*</span>
                        </label>
                        <select id="edit-bpp-coordinator" name="coordinator_user_id" class="form-control font-weight-bold">
                            <option value="">-- Belum Dipilih / Nonaktif --</option>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->name }} ({{ $emp->district ? 'Kec. ' . $emp->district->name : 'Dinas' }} - {{ $emp->kategori_jabatan ?: 'PPL' }})
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle text-info"></i> Memilih pegawai baru akan secara otomatis menyesuaikan kategori jabatannya menjadi <b>Koordinator BPP</b>.
                        </small>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="edit-bpp-phone" class="font-weight-bold small text-dark">Nomor Telepon / WhatsApp</label>
                                <input type="text" id="edit-bpp-phone" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="edit-bpp-email" class="font-weight-bold small text-dark">Email Resmi BPP</label>
                                <input type="email" id="edit-bpp-email" name="email" class="form-control" placeholder="bpp@banyuwangikab.go.id">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit-bpp-condition" class="font-weight-bold small text-dark">Kondisi Bangunan Gedung</label>
                        <select id="edit-bpp-condition" name="building_condition" class="form-control">
                            <option value="baik">Baik</option>
                            <option value="rusak ringan">Rusak Ringan</option>
                            <option value="rusak sedang">Rusak Sedang</option>
                            <option value="rusak berat">Rusak Berat</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="edit-bpp-address" class="font-weight-bold small text-dark">Alamat Kantor Lengkap</label>
                        <textarea id="edit-bpp-address" name="address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 font-weight-bold" id="btn-save-bpp">
                        <i class="fas fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL 3: UBAH INFORMASI & PENANGGUNG JAWAB PUSKESWAN / RPH     -->
<!-- ============================================================== -->
<div class="modal fade" id="modalEditFacility" tabindex="-1" role="dialog" aria-labelledby="modalEditFacilityLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title text-white font-weight-bold" id="modalEditFacilityLabel">
                    <i class="fas fa-pencil-alt mr-1.5"></i> Perbarui Penanggung Jawab Unit Layanan
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formEditFacility" onsubmit="submitEditFacility(event)">
                @csrf
                <input type="hidden" id="edit-facility-id" name="id">
                <div class="modal-body p-4">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold small text-muted">Unit Layanan &amp; Kecamatan</label>
                        <input type="text" id="edit-facility-name" class="form-control font-weight-bold" readonly>
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit-facility-officer" class="font-weight-bold small text-dark">
                            Pilih Dokter Hewan / Penanggung Jawab <span class="text-danger">*</span>
                        </label>
                        <select id="edit-facility-officer" name="officer_user_id" class="form-control font-weight-bold">
                            <option value="">-- Belum Dipilih / Nonaktif --</option>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">
                                    {{ $emp->name }} ({{ $emp->kategori_jabatan ?: 'Pegawai' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="edit-facility-phone" class="font-weight-bold small text-dark">Nomor Telepon / WhatsApp</label>
                                <input type="text" id="edit-facility-phone" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label for="edit-facility-email" class="font-weight-bold small text-dark">Email Resmi</label>
                                <input type="email" id="edit-facility-email" name="email" class="form-control" placeholder="unit@banyuwangikab.go.id">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit-facility-condition" class="font-weight-bold small text-dark">Kondisi Bangunan Gedung</label>
                        <select id="edit-facility-condition" name="building_condition" class="form-control">
                            <option value="baik">Baik</option>
                            <option value="rusak ringan">Rusak Ringan</option>
                            <option value="rusak sedang">Rusak Sedang</option>
                            <option value="rusak berat">Rusak Berat</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label for="edit-facility-address" class="font-weight-bold small text-dark">Alamat Lokasi</label>
                        <textarea id="edit-facility-address" name="address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary font-weight-bold" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold" id="btn-save-facility">
                        <i class="fas fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('script')
<script>
    let officeMap = null;
    let markersLayer = null;
    let geojsonData = null;
    let activeFilterType = 'ALL';
    let activeDistrictFilter = '';

    $(document).ready(function() {
        // Initialize DataTables
        $('#table-bpp-centers').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "Cari BPP:",
                lengthMenu: "Tampilkan _MENU_ BPP",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ BPP",
                paginate: { next: "Selanjutnya", previous: "Sebelumnya" }
            }
        });

        $('#table-facilities').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "Cari Puskeswan/RPH:",
                lengthMenu: "Tampilkan _MENU_ Data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ unit",
                paginate: { next: "Selanjutnya", previous: "Sebelumnya" }
            }
        });

        // Initialize Map
        initServiceOfficeMap();

        // Invalidate map size when tab changed
        $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            if (e.target.id === 'tab-map-link' && officeMap) {
                setTimeout(function() {
                    officeMap.invalidateSize();
                }, 200);
            }
        });
    });

    /**
     * Inisialisasi Peta Spasial Kantor Pelayanan
     */
    function initServiceOfficeMap() {
        // Center of Banyuwangi Regency
        officeMap = L.map('map-service-offices', {
            center: [-8.35, 114.25],
            zoom: 10,
            zoomControl: true
        });

        // Base Layer OpenStreetMap
        const osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap &bull; SINORMATANI'
        }).addTo(officeMap);

        // Satellite Layer Esri
        const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Imagery &bull; SINORMATANI'
        });

        L.control.layers({
            "Peta Jalan (OSM)": osm,
            "Citra Satelit": satellite
        }, null, { position: 'topright' }).addTo(officeMap);

        // Legend Control
        const legend = L.control({ position: 'bottomleft' });
        legend.onAdd = function() {
            const div = L.DomUtil.create('div', 'map-legend-box');
            div.innerHTML = `
                <div class="font-weight-bold mb-1 border-bottom pb-1">Legenda Fasilitas Layanan:</div>
                <div class="d-flex align-items-center mb-1">
                    <span style="display:inline-block; width:14px; height:14px; border-radius:50%; background:#10b981; margin-right:8px; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,0.3);"></span>
                    <span><b>BPP</b> (Balai Penyuluhan Pertanian)</span>
                </div>
                <div class="d-flex align-items-center mb-1">
                    <span style="display:inline-block; width:14px; height:14px; border-radius:50%; background:#0284c7; margin-right:8px; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,0.3);"></span>
                    <span><b>Puskeswan</b> (Pusat Kesehatan Hewan)</span>
                </div>
                <div class="d-flex align-items-center">
                    <span style="display:inline-block; width:14px; height:14px; border-radius:50%; background:#d97706; margin-right:8px; border:2px solid #fff; box-shadow:0 1px 3px rgba(0,0,0,0.3);"></span>
                    <span><b>RPH</b> (Rumah Potong Hewan)</span>
                </div>
            `;
            return div;
        };
        legend.addTo(officeMap);

        markersLayer = L.markerClusterGroup({
            maxClusterRadius: 40,
            showCoverageOnHover: false,
            spiderfyOnMaxZoom: true
        });
        officeMap.addLayer(markersLayer);

        loadGeojsonData();
    }

    /**
     * Memuat Titik Koordinat dari Server
     */
    function loadGeojsonData() {
        $.ajax({
            url: "{{ route('dashboard.service-offices.geojson') }}",
            type: "GET",
            dataType: "json",
            success: function(res) {
                geojsonData = res;
                renderMapMarkers();
            },
            error: function(err) {
                console.error("Gagal memuat GeoJSON:", err);
            }
        });
    }

    /**
     * Render Marker ke Peta berdasarkan Filter
     */
    function renderMapMarkers() {
        if (!markersLayer || !geojsonData) return;
        markersLayer.clearLayers();

        const bounds = L.latLngBounds([]);

        geojsonData.features.forEach(function(feat) {
            const p = feat.properties;
            const coords = feat.geometry.coordinates; // [lng, lat]
            const latLng = [coords[1], coords[0]];

            // Filter tipe
            if (activeFilterType !== 'ALL' && p.facility_type !== activeFilterType) {
                return;
            }

            // Filter kecamatan
            if (activeDistrictFilter !== '' && p.district_name.toLowerCase() !== activeDistrictFilter.toLowerCase()) {
                return;
            }

            // Pilih Icon CSS
            let markerClass = 'office-marker-bpp';
            let iconHtml = '<i class="fas fa-seedling"></i>';
            if (p.facility_type === 'PUSKESWAN') {
                markerClass = 'office-marker-puskeswan';
                iconHtml = '<i class="fas fa-stethoscope"></i>';
            } else if (p.facility_type === 'RPH') {
                markerClass = 'office-marker-rph';
                iconHtml = '<i class="fas fa-store"></i>';
            }

            const customIcon = L.divIcon({
                className: `office-custom-marker ${markerClass}`,
                html: iconHtml,
                iconSize: [32, 32],
                iconAnchor: [16, 16],
                popupAnchor: [0, -18]
            });

            const marker = L.marker(latLng, { icon: customIcon });

            // Popup Konten
            let headerBg = (p.facility_type === 'BPP') ? '#10b981' : ((p.facility_type === 'PUSKESWAN') ? '#0284c7' : '#d97706');
            let popupContent = `
                <div style="min-width: 270px; max-width: 320px;">
                    <div class="office-popup-header" style="background: ${headerBg};">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="badge badge-light text-dark font-weight-bold" style="font-size: 10px;">${p.category_label}</span>
                            <span class="badge badge-light" style="font-size: 10px;">${p.district_name}</span>
                        </div>
                        <h6 class="text-white font-weight-bold m-0" style="font-size: 14.5px;">${p.name}</h6>
                    </div>
                    <div class="office-popup-body">
            `;

            if (p.photo_url) {
                popupContent += `
                    <div class="mb-2 text-center">
                        <img src="${p.photo_url}" alt="${p.name}" class="img-fluid rounded" style="max-height: 120px; width: 100%; object-fit: cover; border: 1px solid #e2e8f0;">
                    </div>
                `;
            }

            popupContent += `
                <div class="mb-2 pb-2 border-bottom">
                    <div class="small text-muted font-weight-bold">${p.pic_role}:</div>
                    <div class="font-weight-bold text-dark">${p.pic_name}</div>
                    <div class="badge-active-user d-inline-block mt-0.5">${p.pic_status}</div>
                </div>
            `;

            if (p.facility_type === 'BPP') {
                popupContent += `
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Personel PPL:</span>
                        <b class="text-success">${p.officers_count} Pegawai</b>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Kelompok Tani:</span>
                        <b>${p.poktan_count} Poktan / ${p.gapoktan_count} Gapoktan</b>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Komoditas Dominan:</span>
                        <b class="text-truncate" style="max-width: 140px;">${p.dominant_commodity}</b>
                    </div>
                `;
            }

            popupContent += `
                    <div class="mb-2 mt-2">
                        <div class="text-muted small"><i class="fas fa-map-marker-alt text-danger mr-1"></i> ${p.address}</div>
                    </div>
                    <div class="mt-3 pt-2 border-top d-flex gap-2">
            `;

            if (p.phone && p.phone !== '-') {
                const cleanPhone = p.phone.replace(/[^0-9]/g, '');
                popupContent += `
                    <a href="https://wa.me/${cleanPhone}" target="_blank" class="btn btn-sm btn-success flex-fill font-weight-bold">
                        <i class="fab fa-whatsapp mr-1"></i> Hubungi WA
                    </a>
                `;
            }

            if (p.facility_type === 'BPP') {
                popupContent += `
                    <button type="button" class="btn btn-sm btn-outline-success flex-fill font-weight-bold" onclick="showBppOfficers(${p.id})">
                        <i class="fas fa-users mr-1"></i> Personel
                    </button>
                `;
            }

            popupContent += `
                    </div>
                </div>
            </div>
            `;

            marker.bindPopup(popupContent);
            markersLayer.addLayer(marker);
            bounds.extend(latLng);
        });

        if (bounds.isValid()) {
            officeMap.fitBounds(bounds, { padding: [40, 40] });
        }
    }

    /**
     * Filter Jenis Fasilitas di Peta
     */
    function filterMapLayer(type) {
        activeFilterType = type;
        renderMapMarkers();
    }

    /**
     * Filter Kecamatan di Peta
     */
    function filterMapByDistrict(districtName) {
        activeDistrictFilter = districtName;
        renderMapMarkers();
    }

    /**
     * Filter Jenis Fasilitas di Tabel Tab 3 (Puskeswan / RPH)
     */
    function filterFacilityTable(type) {
        const rows = $('#table-facilities tbody tr');
        if (type === 'ALL') {
            rows.show();
        } else {
            rows.each(function() {
                if ($(this).attr('data-type') === type) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        }
    }

    /**
     * Tombol "Peta" dari Tabel -> Alihkan ke Tab 1 & Pusatkan
     */
    function focusOnMap(lat, lng, name) {
        $('#tab-map-link').tab('show');
        setTimeout(function() {
            officeMap.invalidateSize();
            officeMap.setView([lat, lng], 15, { animate: true });
        }, 250);
    }

    /**
     * Tampilkan Modal Rincian Personel BPP
     */
    function showBppOfficers(bppId) {
        $('#bpp-modal-title').text('Memuat...');
        $('#bpp-modal-coordinator').text('-');
        $('#tbody-bpp-officers').html('<tr><td colspan="5" class="text-center py-3"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat data pegawai...</td></tr>');
        $('#modalBppOfficers').modal('show');

        $.ajax({
            url: `{{ url('dashboard/kantor-pelayanan/bpp-officers') }}/${bppId}`,
            type: "GET",
            dataType: "json",
            success: function(res) {
                if (res.status) {
                    $('#bpp-modal-title').text(res.bpp.name + ' (Kec. ' + res.bpp.district_name + ')');
                    $('#bpp-modal-coordinator').text(res.bpp.coordinator_name);

                    if (res.officers.length === 0) {
                        $('#tbody-bpp-officers').html('<tr><td colspan="5" class="text-center text-muted py-3">Belum ada pegawai terhubung di kecamatan ini. Silakan atur di menu Data Pegawai.</td></tr>');
                        return;
                    }

                    let rows = '';
                    res.officers.forEach(function(off, idx) {
                        let villagesHtml = off.villages.length > 0 
                            ? off.villages.map(v => `<span class="badge badge-light border mr-1 mb-1 font-weight-normal">${v}</span>`).join('') 
                            : '<span class="text-muted small">Semua Desa Wilayah BPP</span>';

                        let statusBadge = off.is_coordinator 
                            ? '<span class="badge badge-success px-2 py-1"><i class="fas fa-user-tie mr-1"></i> Koordinator</span>' 
                            : '<span class="badge badge-light border text-dark px-2 py-1">PPL Lapangan</span>';

                        rows += `
                            <tr>
                                <td class="text-center font-weight-bold">${idx + 1}</td>
                                <td>
                                    <div class="font-weight-bold text-dark">${off.name}</div>
                                    <div class="small text-muted">${off.email}</div>
                                </td>
                                <td>
                                    <span class="badge badge-info" style="font-size: 11px;">${off.kategori_jabatan}</span>
                                </td>
                                <td>${villagesHtml}</td>
                                <td>${statusBadge}</td>
                            </tr>
                        `;
                    });
                    $('#tbody-bpp-officers').html(rows);
                }
            },
            error: function(err) {
                $('#tbody-bpp-officers').html('<tr><td colspan="5" class="text-center text-danger py-3">Terjadi kesalahan saat memuat data pegawai.</td></tr>');
            }
        });
    }

    /**
     * Buka Modal Edit BPP
     */
    function openEditBppModal(id, name, district, coordinatorId, phone, email, address, condition) {
        $('#edit-bpp-id').val(id);
        $('#edit-bpp-name').val(`${name} (Kecamatan ${district})`);
        $('#edit-bpp-coordinator').val(coordinatorId || '');
        $('#edit-bpp-phone').val(phone || '');
        $('#edit-bpp-email').val(email || '');
        $('#edit-bpp-condition').val(condition || 'baik');
        $('#edit-bpp-address').val(address || '');
        $('#modalEditBpp').modal('show');
    }

    /**
     * Submit Form Edit BPP via AJAX
     */
    function submitEditBpp(e) {
        e.preventDefault();
        const bppId = $('#edit-bpp-id').val();
        const btn = $('#btn-save-bpp');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

        $.ajax({
            url: `{{ url('dashboard/kantor-pelayanan/update-bpp') }}/${bppId}`,
            type: "POST",
            data: $('#formEditBpp').serialize(),
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
                if (res.status) {
                    $('#modalEditBpp').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        timer: 1600,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
                const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kegagalan saat menyimpan data.';
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: msg
                });
            }
        });
    }

    /**
     * Buka Modal Edit Puskeswan / RPH
     */
    function openEditFacilityModal(id, type, name, district, officerId, phone, email, address, condition) {
        $('#edit-facility-id').val(id);
        $('#edit-facility-name').val(`[${type}] ${name} (Kecamatan ${district})`);
        $('#edit-facility-officer').val(officerId || '');
        $('#edit-facility-phone').val(phone || '');
        $('#edit-facility-email').val(email || '');
        $('#edit-facility-condition').val(condition || 'baik');
        $('#edit-facility-address').val(address || '');
        $('#modalEditFacility').modal('show');
    }

    /**
     * Submit Form Edit Fasilitas via AJAX
     */
    function submitEditFacility(e) {
        e.preventDefault();
        const facId = $('#edit-facility-id').val();
        const btn = $('#btn-save-facility');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

        $.ajax({
            url: `{{ url('dashboard/kantor-pelayanan/update-facility') }}/${facId}`,
            type: "POST",
            data: $('#formEditFacility').serialize(),
            dataType: "json",
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
                if (res.status) {
                    $('#modalEditFacility').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: res.message,
                        timer: 1600,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
                const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Terjadi kegagalan saat menyimpan data.';
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: msg
                });
            }
        });
    }

    /**
     * Refresh Keseluruhan Data
     */
    function refreshOfficesData() {
        location.reload();
    }
</script>
@endpush
@endsection
