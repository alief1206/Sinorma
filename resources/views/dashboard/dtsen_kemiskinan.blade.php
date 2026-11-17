@extends('dashboard.template')

@section('title', 'DTSEN Kemiskinan')

@push('script')
    @include('dashboard.js.dtsen_kemiskinan')
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">

    <!-- 1. PAGE HEADER & BREADCRUMB -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
        <div>
            <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
            <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">DTSEN KEMISKINAN &amp; CEK NIK PETANI</h3>
            <p class="text-muted small m-0 mt-1">
                Sinkronisasi Basis Data Terpadu Kemiskinan (DTSEN) dengan Data Petani Terdaftar Kabupaten Banyuwangi.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <span class="badge px-3 py-2 font-weight-bold shadow-sm" style="background-color: #ecfdf5; color: #047857; border: 1.5px solid #a7f3d0; border-radius: 8px;">
                <i class="fas fa-database text-success mr-1"></i> Mode Komparasi Ganda
            </span>
        </div>
    </div>

    <!-- 2. FILTER WILAYAH KECAMATAN -->
    <div class="card-modern mb-4 p-3 bg-white">
        <div class="row align-items-center">
            <div class="col-md-7 mb-2 mb-md-0">
                <h6 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-filter text-primary mr-1"></i> Filter Wilayah Kerja
                </h6>
                <small class="text-muted">Pilih kecamatan untuk memfokuskan statistik dan analisis selisih data.</small>
            </div>
            <div class="col-md-5">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light border-right-0 text-muted">
                            <i class="fas fa-map-marker-alt"></i>
                        </span>
                    </div>
                    <select id="filter-dtsen-district" class="form-control border-left-0 font-weight-bold text-dark" style="height: 42px;">
                        <option value="">Semua Kecamatan (Kab. Banyuwangi)</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. MINI STATS ROW (4 MODERN KPI HERO CARDS) -->
    <div class="row mb-4">
        <!-- Card 1: Total NIK DTSEN -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(225, 29, 72, 0.12); color: #e11d48;">
                        <i class="fas fa-id-card-alt"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="hero-metric-title">Total NIK DTSEN</div>
                        <div class="hero-metric-value text-danger" id="stat-dtsen">-</div>
                        <span class="hero-metric-badge badge-soft-danger mt-1">
                            <i class="fas fa-heart mr-1"></i> Data Kemiskinan
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Total NIK Farmers -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(2, 132, 199, 0.12); color: #0284c7;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="hero-metric-title">Total NIK Petani</div>
                        <div class="hero-metric-value text-primary" id="stat-farmers">-</div>
                        <span class="hero-metric-badge badge-soft-info mt-1">
                            <i class="fas fa-tractor mr-1"></i> Database Petani
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: NIK Overlap (Sasaran Terverifikasi) -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(5, 150, 105, 0.12); color: #059669;">
                        <i class="fas fa-check-double"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="hero-metric-title">NIK Overlap</div>
                        <div class="hero-metric-value text-success" id="stat-overlap">-</div>
                        <span class="hero-metric-badge badge-soft-success mt-1">
                            <i class="fas fa-bullseye mr-1"></i> Sasaran Valid
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 4: Farmers Only -->
        <div class="col-12 col-sm-6 col-lg-3 mb-3">
            <div class="hero-metric-card p-3 h-100">
                <div class="d-flex align-items-center">
                    <div class="hero-metric-icon mr-3" style="background: rgba(217, 119, 6, 0.12); color: #d97706;">
                        <i class="fas fa-user-clock"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="hero-metric-title">Petani Non-DTSEN</div>
                        <div class="hero-metric-value text-warning" id="stat-farmers-only">-</div>
                        <span class="hero-metric-badge badge-soft-warning mt-1">
                            <i class="fas fa-exclamation-circle mr-1"></i> Perlu Verifikasi
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. FORM CEK NIK INTERAKTIF -->
    <div class="card-modern mb-4 p-4 bg-white">
        <div class="row align-items-center">
            <div class="col-lg-5 mb-3 mb-lg-0">
                <h5 class="font-weight-bold text-dark m-0">
                    <i class="fas fa-search text-primary mr-2"></i> Pengecekan Single NIK
                </h5>
                <p class="text-muted small m-0 mt-1">
                    Ketik 16 digit NIK petani untuk mencocokkan status keterdaftaran pada DTSEN dan riwayat bantuan dinas pertanian.
                </p>
            </div>
            <div class="col-lg-7">
                <form id="form-check-nik" class="d-flex flex-column flex-sm-row align-items-stretch">
                    <div class="input-group mr-sm-2 mb-2 mb-sm-0 flex-grow-1">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-light border-right-0 text-muted">
                                <i class="fas fa-address-card"></i>
                            </span>
                        </div>
                        <input type="text" id="nik" class="form-control border-left-0 font-weight-bold" maxlength="16" placeholder="Masukkan 16 Digit NIK..." style="height: 46px; font-size: 1rem; letter-spacing: 1px;" required>
                    </div>
                    <button type="submit" class="btn btn-action-green px-4 font-weight-bold shadow-sm" style="height: 46px;">
                        <i class="fas fa-search mr-1.5"></i> Periksa NIK
                    </button>
                </form>
            </div>
        </div>

        <!-- Banner Feedback Status Sinkronisasi -->
        <div class="mt-3 pt-3 border-top" id="sync-status-wrap" style="display: none;">
            <div class="d-flex align-items-center">
                <span class="small font-weight-bold text-dark mr-2">Status Validasi NIK:</span>
                <span id="sync-status-badge" class="badge p-2 px-3 font-weight-bold" style="font-size: 0.85rem; border-radius: 20px;"></span>
            </div>
        </div>
    </div>

    <!-- 5. HASIL DETAIL KOMPARASI: DATA DTSEN VS DATA FARMERS -->
    <div class="row" id="result-wrap" style="display: none;">
        <!-- Kolom Data DTSEN -->
        <div class="col-md-6 mb-3">
            <div class="card-modern h-100 shadow-sm border">
                <div class="card-header bg-danger text-white py-2 px-3 d-flex align-items-center justify-content-between">
                    <span class="font-weight-bold text-white small">
                        <i class="fas fa-id-card mr-1"></i> PROFIL DATA DTSEN (DINSOS)
                    </span>
                    <span class="badge badge-light text-danger font-weight-bold">DTSEN</span>
                </div>
                <div class="card-body p-3" id="dtsen-detail">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>

        <!-- Kolom Data Farmers -->
        <div class="col-md-6 mb-3">
            <div class="card-modern h-100 shadow-sm border">
                <div class="card-header bg-primary text-white py-2 px-3 d-flex align-items-center justify-content-between">
                    <span class="font-weight-bold text-white small">
                        <i class="fas fa-tractor mr-1"></i> PROFIL DATA PETANI (DISPERTAPANG)
                    </span>
                    <span class="badge badge-light text-primary font-weight-bold">FARMERS</span>
                </div>
                <div class="card-body p-3" id="farmers-detail">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>
    </div>

    <!-- 6. TABEL RIWAYAT PENYALURAN BANTUAN -->
    <div class="card-modern mb-4 shadow-sm" id="helps-wrap" style="display: none;">
        <div class="card-header border-bottom bg-light py-2 px-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-hand-holding-heart text-success mr-2"></i> Riwayat Penerimaan Bantuan Pertanian
            </h6>
        </div>
        <div class="card-body p-0 table-responsive table-responsive-modern">
            <table class="table-farmers-clean w-100" style="white-space: nowrap;">
                <thead>
                    <tr>
                        <th style="width: 10%;">Tahun</th>
                        <th style="width: 35%;">Nama Program Bantuan</th>
                        <th style="width: 20%;">Jumlah Unit</th>
                        <th style="width: 15%;">Satuan</th>
                        <th style="width: 20%;">Status Penyaluran</th>
                    </tr>
                </thead>
                <tbody id="helps-body">
                    <!-- Populated by JS -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- 7. TABEL TOP 10 MISMATCH NIK PER KECAMATAN -->
    <div class="card-modern shadow-sm mb-4">
        <div class="card-header border-bottom bg-white d-flex align-items-center justify-content-between py-3">
            <div>
                <h6 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-chart-bar text-warning mr-2"></i> Top 10 Selisih NIK per Kecamatan (Prioritas Verifikasi)
                </h6>
                <small class="text-muted">Kecamatan dengan rasio petani belum teridentifikasi di data sosial kemiskinan terbanyak.</small>
            </div>
            <span class="badge badge-warning text-dark px-2 py-1 font-weight-bold">
                <i class="fas fa-info-circle mr-1"></i> Audit Data
            </span>
        </div>
        <div class="card-body p-0 table-responsive table-responsive-modern">
            <div class="p-3 bg-light border-bottom">
                <small class="text-muted d-block">
                    <i class="fas fa-info-circle text-info mr-1"></i> <b>Catatan Analisis:</b> Kategori <i>Farmers Only (Belum Teridentifikasi di DTSEN)</i> menandakan petani tercatat di database dinas pertanian namun belum masuk dalam basis data kesejahteraan sosial, yang memerlukan pengecekan faktual administrasi kependudukan di lapangan.
                </small>
            </div>
            <table class="table-farmers-clean w-100" style="white-space: nowrap;">
                <thead>
                    <tr>
                        <th style="width: 30%;">Nama Kecamatan</th>
                        <th style="width: 20%;">Total Petani (NIK)</th>
                        <th style="width: 20%;">Tervalidasi (Overlap)</th>
                        <th style="width: 30%;">Belum Teridentifikasi di DTSEN</th>
                    </tr>
                </thead>
                <tbody id="mismatch-top-body">
                    <!-- Populated by JS -->
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
