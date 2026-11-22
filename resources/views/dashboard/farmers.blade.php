@extends('dashboard.template')
@section('title', 'Data Petani')

@push('styles')
<style>
    /* 0. Latar Belakang Area Konten: Soft Sage / Earthy Mint Green */
    body,
    .main-content,
    .main-content-container {
        background-color: #EDF2EE !important;
    }

    /* 1. Tombol Aksi Utama Hijau Solid */
    .btn-action-green {
        background-color: #059669 !important;
        border: 1px solid #059669 !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        font-size: 0.85rem !important;
        padding: 8px 16px !important;
        border-radius: 8px !important;
        box-shadow: 0 2px 6px rgba(5, 150, 105, 0.25) !important;
        transition: all 0.2s ease-in-out !important;
        display: inline-flex;
        align-items: center;
        text-decoration: none !important;
    }
    .btn-action-green:hover {
        background-color: #047857 !important;
        border-color: #047857 !important;
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(4, 120, 87, 0.35) !important;
    }
    .btn-action-green:active,
    .btn-action-green:focus {
        background-color: #065f46 !important;
        border-color: #065f46 !important;
        color: #ffffff !important;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.3) !important;
    }

    /* 2. Navigasi Tab Modern & Indikator Aktif Hijau */
    .nav-tabs-modern {
        border-bottom: 2px solid #cbd5e1;
        gap: 8px;
        margin-bottom: 20px;
        display: flex;
    }
    .nav-tabs-modern .nav-item {
        margin-bottom: -2px;
    }
    .nav-tabs-modern .nav-link {
        border: none !important;
        border-bottom: 3.5px solid transparent !important;
        color: #64748b !important;
        font-weight: 600;
        font-size: 0.92rem;
        padding: 10px 18px !important;
        background: transparent !important;
        border-radius: 0 !important;
        transition: all 0.2s ease-in-out;
        display: inline-flex;
        align-items: center;
    }
    .nav-tabs-modern .nav-link i {
        font-size: 16px;
        color: #94a3b8;
        transition: color 0.2s ease;
    }
    .nav-tabs-modern .nav-link:hover {
        color: #047857 !important;
        border-bottom-color: #a7f3d0 !important;
    }
    .nav-tabs-modern .nav-link:hover i {
        color: #059669;
    }
    .nav-tabs-modern .nav-link.active {
        color: #047857 !important;
        font-weight: 700 !important;
        border-bottom: 3.5px solid #059669 !important;
        background: transparent !important;
    }
    .nav-tabs-modern .nav-link.active i {
        color: #059669 !important;
    }

    /* 3. Card Kontainer Tabel & Komponen (rounded-2xl) */
    .card-table-clean {
        background: #ffffff !important;
        border: 1px solid #e2e8f0 !important;
        border-radius: 16px !important; /* rounded-2xl */
        box-shadow: 0 4px 18px -2px rgba(11, 41, 23, 0.05) !important;
        overflow: hidden;
    }

    /* 4. Tabel Data Petani Modern */
    .table-farmers-clean {
        width: 100% !important;
        margin-bottom: 0 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }
    /* Table Header: Soft Grey-Green lembut (#EAEFEA) dengan teks hitam/abu gelap kontras */
    .table-farmers-clean thead th {
        background-color: #EAEFEA !important;
        color: #1e293b !important;
        font-weight: 700 !important;
        font-size: 0.8rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.6px !important;
        padding: 14px 16px !important;
        border-top: none !important;
        border-bottom: 1.5px solid #cbd5e1 !important;
        vertical-align: middle !important;
        white-space: nowrap !important;
    }
    /* Baris Data: padding longgar, garis border tipis bersih */
    .table-farmers-clean tbody td {
        padding: 13px 16px !important;
        font-size: 0.86rem !important;
        color: #334155 !important;
        border-top: 1px solid #f1f5f9 !important;
        border-bottom: none !important;
        vertical-align: middle !important;
    }
    .table-farmers-clean tbody tr:hover {
        background-color: #f8fafc !important;
    }
    /* Perataan Kolom */
    .table-farmers-clean th.col-no,
    .table-farmers-clean td.col-no,
    .table-farmers-clean th.col-desil,
    .table-farmers-clean td.col-desil {
        text-align: center !important;
    }
    .table-farmers-clean th.col-number,
    .table-farmers-clean td.col-number {
        text-align: right !important;
    }
    .table-farmers-clean th.col-action,
    .table-farmers-clean td.col-action {
        text-align: center !important;
        white-space: nowrap !important;
    }

    /* 5. Tombol Aksi Kolom: Edit (biru pensil) & Hapus (merah tempat sampah) */
    .btn-action-table {
        width: 32px;
        height: 32px;
        padding: 0 !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 7px !important;
        transition: all 0.2s ease-in-out !important;
        margin: 0 2px !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08) !important;
    }
    .btn-action-edit {
        background-color: #2563eb !important;
        border: 1px solid #1d4ed8 !important;
        color: #ffffff !important;
    }
    .btn-action-edit:hover {
        background-color: #1d4ed8 !important;
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(37, 99, 235, 0.3) !important;
    }
    .btn-action-delete {
        background-color: #dc2626 !important;
        border: 1px solid #b91c1c !important;
        color: #ffffff !important;
    }
    .btn-action-delete:hover {
        background-color: #b91c1c !important;
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(220, 38, 38, 0.3) !important;
    }

    /* 6. DataTables Controls Styling */
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dataTables_filter {
        padding: 8px 12px 14px;
    }
    .dataTables_wrapper .dataTables_length label,
    .dataTables_wrapper .dataTables_filter label {
        font-size: 13px;
        color: #475569;
        font-weight: 500;
        margin: 0;
    }
    .dataTables_wrapper .dataTables_length select {
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 4px 8px !important;
        font-size: 13px !important;
        margin: 0 6px;
    }
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 5px 10px !important;
        font-size: 13px !important;
        margin-left: 8px;
        outline: none;
    }
    .dataTables_wrapper .dataTables_filter input:focus {
        border-color: #059669 !important;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2) !important;
    }
    .dataTables_wrapper .dataTables_info {
        font-size: 12.5px;
        color: #64748b;
        padding: 14px 12px 8px;
    }
    .dataTables_wrapper .dataTables_paginate {
        padding: 10px 12px 8px;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current,
    .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background: #059669 !important;
        border-color: #059669 !important;
        color: #ffffff !important;
        border-radius: 6px !important;
    }

    /* ════════════════════════════════════════════════════
       KARTU METRIK UTAMA & QUICK FILTER PILLS
       ════════════════════════════════════════════════════ */
    .hero-metric-card {
        background: #ffffff;
        border: 1px solid #e2e8f0 !important;
        border-radius: 14px !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04) !important;
        transition: all 0.22s ease-in-out !important;
    }
    .hero-metric-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px -3px rgba(0, 0, 0, 0.08) !important;
        border-color: #cbd5e1 !important;
    }
    .hero-metric-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .hero-metric-title {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        margin-bottom: 2px;
    }
    .hero-metric-value {
        font-size: 1.55rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .quick-pill {
        border: 1px solid #e2e8f0 !important;
        background: #ffffff !important;
        color: #475569 !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        padding: 5px 14px !important;
        border-radius: 20px !important;
        transition: all 0.15s ease-in-out !important;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
    }
    .quick-pill:hover {
        background: #f0fdf4 !important;
        color: #047857 !important;
        border-color: #a7f3d0 !important;
    }
    .quick-pill.active {
        background: #047857 !important;
        color: #ffffff !important;
        border-color: #047857 !important;
        box-shadow: 0 2px 6px rgba(4, 120, 87, 0.25) !important;
    }
</style>
@endpush

@include('dashboard.js.farmers')

@section('content')
    <div class="main-content-container container-fluid px-4 py-3">
        <!-- 1. HEADER & TOMBOL AKSI ATAS -->
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
            <div>
                <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
                <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">DATA PETANI</h3>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mt-md-0">
                <button type="button" class="btn btn-action-green btn-tambah mr-2" data-toggle="modal" data-target="#modalCRUD">
                    <i class="fas fa-plus mr-1.5"></i> Tambah Data
                </button>
                <button type="button" class="btn btn-action-green mr-2" data-toggle="modal" data-target="#modalImport">
                    <i class="fas fa-file-import mr-1.5"></i> Import Data
                </button>
                <button type="button" class="btn btn-action-green" onclick="window.location.href='{{ route('auth.datafarmer.export') }}'">
                    <i class="fas fa-file-export mr-1.5"></i> Export Data
                </button>
            </div>
        </div>

        <!-- HERO METRIC CARDS -->
        @if(isset($stats))
        <div class="row mb-4">
            <div class="col-6 col-lg-3 mb-3 mb-lg-0">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(5, 150, 105, 0.1); color: #059669;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['totalPetani'] ?? 0, 0, ',', '.') }}</div>
                        <div class="metric-label">Total Petani Terdata</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3 mb-3 mb-lg-0">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                        <i class="fas fa-chart-area"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['totalLuasLahan'] ?? 0, 1, ',', '.') }} <span style="font-size: 13px; font-weight: 500; color: #64748b;">Ha</span></div>
                        <div class="metric-label">Total Luas Lahan Terdata</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(245, 158, 11, 0.1); color: #d97706;">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['totalDtsen'] ?? 0, 0, ',', '.') }}</div>
                        <div class="metric-label">Petani DTSEN (Desil 1-4)</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(59, 130, 246, 0.1); color: #2563eb;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['totalPoktan'] ?? 0, 0, ',', '.') }}</div>
                        <div class="metric-label">Kelompok Tani (Poktan)</div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- 2. NAVIGASI TAB MENU -->
        <ul class="nav nav-tabs-modern mb-3" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-toggle="tab" href="#tab-table" role="tab">
                    <i class="fas fa-table mr-1.5"></i> Tabel Data Petani
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-toggle="tab" href="#tab-spatial" role="tab">
                    <i class="fas fa-map-marked-alt mr-1.5"></i> Peta Spasial Desil &amp; Pola Tanam

                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- ========================================= -->
            <!-- TAB 1: TABEL DATA PETANI                  -->
            <!-- ========================================= -->
            <div class="tab-pane fade show active" id="tab-table" role="tabpanel">
                <div class="row">
                    <div class="col-12">
                        <div class="card card-table-clean mb-4">
                            <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #ffffff; border-color: #f1f5f9 !important;">
                                <div class="d-flex align-items-center flex-wrap gap-1">
                                    <span class="mr-2 font-weight-bold" style="font-size: 12px; color: #64748b;"><i class="fas fa-filter mr-1"></i> Filter Cepat:</span>
                                    <button type="button" class="quick-pill active" data-filter="all">Semua Data</button>
                                    <button type="button" class="quick-pill" data-filter="Tanaman Pangan">Tanaman Pangan</button>
                                    <button type="button" class="quick-pill" data-filter="Hortikultura">Hortikultura</button>
                                    <button type="button" class="quick-pill" data-filter="Perkebunan">Perkebunan</button>
                                    <button type="button" class="quick-pill" data-filter="Peternakan">Peternakan</button>
                                    <button type="button" class="quick-pill" data-filter="1">Desil 1 (Kemiskinan Ekstrem)</button>
                                </div>
                            </div>
                            <div class="card-body p-3 table-responsive table-responsive-modern table-main">
                                <table class="table table-farmers-clean" id="table-1" style="width: 100%; white-space: nowrap;">
                                    <thead>
                                        <tr>
                                            <th class="text-center col-no" style="width: 45px;">No</th>
                                            <th>Kecamatan</th>
                                            <th>Desa</th>
                                            <th>Kelompok Tani</th>
                                            <th>Nama Petani</th>
                                            <th>NIK</th>
                                            <th class="text-center col-desil" style="width: 65px;">Desil</th>
                                            <th>Alamat</th>
                                            <th>Subsektor</th>
                                            <th class="text-right col-number" style="width: 95px;">Luas (Ha)</th>
                                            <th>Komoditas MT1</th>
                                            <th>Komoditas MT2</th>
                                            <th>Komoditas MT3</th>
                                            <th class="text-center col-action" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($farmers as $farmer)
                                            <tr>
                                                <td class="text-center col-no">{{ $loop->iteration }}.</td>
                                                <td>{{ $farmer->subdistrict->district->name ?? '-' }}</td>
                                                <td>{{ $farmer->subdistrict->name ?? '-' }}</td>
                                                <td>{{ $farmer->farmer_group ?? '-' }}</td>
                                                <td class="font-weight-bold text-dark">{{ $farmer->name }}</td>
                                                <td>{{ $farmer->nik }}</td>
                                                <td class="text-center col-desil"><strong>{{ $farmer->desil ?? '-' }}</strong></td>
                                                <td>{{ $farmer->address }}</td>
                                                <td>{{ $farmer->subsektor ?? '-' }}</td>
                                                <td class="text-right col-number font-weight-bold">{{ number_format((float)$farmer->land_area, 2, ',', '.') }}</td>
                                                <td>{{ $farmer->komoditas_mt1 ?? '-' }}</td>
                                                <td>{{ $farmer->komoditas_mt2 ?? '-' }}</td>
                                                <td>{{ $farmer->komoditas_mt3 ?? '-' }}</td>
                                                <td class="text-center col-action">
                                                    <!-- Actions dihandle oleh Datatables JS -->
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal CRUD (Ukuran Diperlebar modal-lg) -->
                <div class="modal fade" id="modalCRUD" tabindex="-1" role="dialog" aria-labelledby="modalCRUDLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="modalCRUDLabel">Kelola Data Petani <span class="nama"></span></h5>
                                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <form class="needs-validation" novalidate="">
                                    <!-- 1. NIK (16 DIGIT) - PALING ATAS -->
                                    <div class="form-group row mb-3">
                                        <label for="nik" class="col-sm-3 col-form-label">
                                            NIK <span class="text-danger">*</span>
                                        </label>
                                        <div class="col-sm-9">
                                            <div class="input-group">
                                                <input type="text" id="nik" name="nik" class="form-control font-weight-bold"
                                                    placeholder="Masukkan NIK 16 Digit" maxlength="16" required autocomplete="off">
                                                <div class="input-group-append">
                                                    <span class="input-group-text text-muted" id="nik-counter" style="font-size: 0.8rem; font-weight: 600;">0/16</span>
                                                </div>
                                            </div>
                                            <small class="form-text text-muted" id="nik-hint">
                                                <i class="fas fa-info-circle"></i> Masukkan 16 digit angka NIK untuk mengaktifkan verifikasi DTSEN.
                                            </small>
                                        </div>
                                    </div>

                                    <!-- 2. STATUS DESIL & TOMBOL VERIFIKASI DTSEN SEBESAR KOLOM -->
                                    <div class="form-group row mb-3">
                                        <label for="desil" class="col-sm-3 col-form-label">
                                            Desil DTSEN
                                        </label>
                                        <div class="col-sm-9">
                                            <!-- Tombol Verifikasi Sebesar Kolomnya -->
                                            <div id="verify-desil-wrapper" class="mb-2">
                                                <button type="button" class="btn btn-outline-secondary btn-block w-100 py-2 font-weight-bold shadow-sm" id="btn-verify-desil" disabled>
                                                    <i class="fas fa-lock mr-1"></i> Masukkan 16 Digit NIK untuk Verifikasi Desil
                                                </button>
                                            </div>

                                            <!-- Feedback Alert Verifikasi -->
                                            <div id="dtsen-verify-feedback" style="display: none;"></div>

                                            <!-- Input Field Desil -->
                                            <div class="input-group" id="desil-input-group">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text font-weight-bold" style="font-size: 0.82rem;">Angka Desil</span>
                                                </div>
                                                <input type="number" id="desil" name="desil" class="form-control"
                                                    placeholder="Menunggu verifikasi NIK..." min="1" max="10" disabled>
                                                <div class="input-group-append">
                                                    <span class="input-group-text text-muted small" id="desil-status-label">Terkunci</span>
                                                </div>
                                            </div>
                                            <small class="form-text text-muted" id="desil-hint">
                                                <i class="fas fa-info-circle"></i> Otomatis terisi jika terdaftar di database DTSEN Kemiskinan. Jika tidak ditemukan, kolom akan terbuka untuk diisi manual.
                                            </small>
                                        </div>
                                    </div>

                                    <!-- 3. NAMA PETANI -->
                                    <div class="form-group row mb-3">
                                        <label for="name" class="col-sm-3 col-form-label">
                                            Nama Petani <span class="text-danger">*</span>
                                        </label>
                                        <div class="col-sm-9">
                                            <input type="text" id="name" name="name" class="form-control"
                                                placeholder="Masukkan Nama Petani" required>
                                            <small class="form-text text-success d-none" id="name-dtsen-info">
                                                <i class="fas fa-magic"></i> Nama otomatis terisi dari database DTSEN
                                            </small>
                                        </div>
                                    </div>

                                    <!-- 4. DROPDOWN KECAMATAN (Level 1) -->
                                    <div class="form-group row mb-3">
                                        <label for="inputDistrict" class="col-sm-3 col-form-label">
                                            Kecamatan <span class="text-danger">*</span>
                                        </label>
                                        <div class="col-sm-9">
                                            <select name="distric" class="form-control select2" id="inputDistrict" required>
                                                <option value="" disabled selected>Pilih Kecamatan</option>
                                            </select>
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle"></i> Dapat disesuaikan bila domisili/lahan petani berbeda dari KTP/DTSEN.
                                            </small>
                                        </div>
                                    </div>

                                    <!-- 5. DROPDOWN DESA (Level 2 - Dependent) -->
                                    <div class="form-group row mb-3">
                                        <label for="inputSubdistrict" class="col-sm-3 col-form-label">
                                            Desa <span class="text-danger">*</span>
                                        </label>
                                        <div class="col-sm-9">
                                            <select name="subdistric" class="form-control select2" id="inputSubdistrict" required disabled>
                                                <option value="" disabled selected>Pilih Kecamatan dulu</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- 6. DROPDOWN KELOMPOK TANI (Level 3 - Autocomplete / Tags) -->
                                    <div class="form-group row mb-3">
                                        <label for="farmer_group" class="col-sm-3 col-form-label">Kelompok Tani</label>
                                        <div class="col-sm-9">
                                            <select id="farmer_group" name="farmer_group" class="form-control select2" required disabled>
                                                <option value="" disabled selected>Pilih Desa dulu</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- 7. ALAMAT SESUAI KTP -->
                                    <div class="form-group row mb-3">
                                        <label for="address" class="col-sm-3 col-form-label">Alamat</label>
                                        <div class="col-sm-9">
                                            <input type="text" id="address" name="address" class="form-control"
                                                placeholder="Masukkan Alamat Sesuai KTP" required>
                                        </div>
                                    </div>

                                    <!-- 8. SUBSEKTOR -->
                                    <div class="form-group row mb-3">
                                        <label for="subsektor" class="col-sm-3 col-form-label">Subsektor</label>
                                        <div class="col-sm-9">
                                            <input type="text" id="subsektor" name="subsektor" class="form-control"
                                                placeholder="Cth: TANAMAN PANGAN, HORTIKULTURA, PETERNAKAN, PERKEBUNAN, PEKARANGAN, OLAHAN">
                                        </div>
                                    </div>

                                    <!-- 9. LUAS LAHAN (HA) -->
                                    <div class="form-group row mb-3">
                                        <label for="land_area" class="col-sm-3 col-form-label">Luas Lahan (Ha)</label>
                                        <div class="col-sm-9">
                                            <input type="text" id="land_area" name="land_area" class="form-control"
                                                placeholder="Contoh: 0.26 atau 1.21" required>
                                        </div>
                                    </div>

                                    <!-- 10. KOMODITAS MT1, MT2, MT3 -->
                                    <div class="form-group row mb-3">
                                        <label for="komoditas_mt1" class="col-sm-3 col-form-label">Komoditas MT1</label>
                                        <div class="col-sm-9">
                                            <input type="text" id="komoditas_mt1" name="komoditas_mt1" class="form-control"
                                                placeholder="Contoh: PADI">
                                        </div>
                                    </div>

                                    <div class="form-group row mb-3">
                                        <label for="komoditas_mt2" class="col-sm-3 col-form-label">Komoditas MT2</label>
                                        <div class="col-sm-9">
                                            <input type="text" id="komoditas_mt2" name="komoditas_mt2" class="form-control"
                                                placeholder="Contoh: PADI / JAGUNG">
                                        </div>
                                    </div>

                                    <div class="form-group row mb-3">
                                        <label for="komoditas_mt3" class="col-sm-3 col-form-label">Komoditas MT3</label>
                                        <div class="col-sm-9">
                                            <input type="text" id="komoditas_mt3" name="komoditas_mt3" class="form-control"
                                                placeholder="Contoh: CABAI / SEMANGKA">
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-close-modal"
                                            data-dismiss="modal">Batal</button>
                                        <button type="button" class="btn btn-primary btn-tambah-data">Tambah</button>
                                        <button type="button" class="btn btn-primary btn-ubah-data">Ubah</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Import -->
                <div class="modal fade" id="modalImport" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-lg" role="document">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Upload File Excel Data Petani</h5>
                                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">×</span>
                                </button>
                            </div>
                            <div class="p-3">
                                <div class="alert alert-info small mb-3" role="alert">
                                    <strong>📋 Tips Import:</strong>
                                    <ul class="mb-1 mt-2 pl-3">
                                        <li>Kolom pertama Excel: <b>Nama Kecamatan</b> (harus persis sama dengan data master)</li>
                                        <li>Kolom kedua Excel: <b>Nama Desa</b> (harus persis sama dengan data master)</li>
                                        <li>Sistem otomatis menambah desa baru jika belum ada di database</li>
                                    </ul>
                                </div>

                                <form action="">
                                    <div id="file--upload" class="w-100 mb-3" style="max-width: 10000px !important;"></div>
                                    <a href="/template/template petani.xlsx" class="btn btn-info text-white mb-3" download>
                                        Template Excel
                                    </a>
                                    <div class="modal-footer">
                                        <button class="btn btn-secondary btn-close-modal" type="button"
                                            data-dismiss="modal">Batal</button>
                                        <button class="btn btn-success text-white" type="submit">Upload</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- /#tab-table -->

            <!-- ========================================= -->
            <!-- 🆕 TAB 2: PETA SPASIAL DESIL & POLA TANAM -->
            <!-- ========================================= -->
            <div class="tab-pane fade" id="tab-spatial" role="tabpanel">

                <!-- KPI SUMMARY CARDS -->
                <div class="row mb-4">
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                        <div class="card card-table-clean h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Total Petani</div>
                                <div id="fs-total-petani" class="h3 font-weight-bold mb-0">0</div>
                                <div class="small">Rata-rata Desil: <strong id="fs-avg-desil">-</strong></div>
                                <div class="small text-danger">Rentan (Desil 1–3): <strong id="fs-pct-rentan">-</strong></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                        <div class="card card-table-clean h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Komoditas Dominan MT1</div>
                                <div id="fs-dominant-mt1" class="h4 font-weight-bold mb-0">-</div>
                                <div class="small text-muted">Musim Tanam 1</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                        <div class="card card-table-clean h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Komoditas Dominan MT2</div>
                                <div id="fs-dominant-mt2" class="h4 font-weight-bold mb-0">-</div>
                                <div class="small text-muted">Musim Tanam 2</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                        <div class="card card-table-clean h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Komoditas Dominan MT3</div>
                                <div id="fs-dominant-mt3" class="h4 font-weight-bold mb-0">-</div>
                                <div class="small text-muted">Musim Tanam 3</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FILTER DINAMIS -->
                <div class="card card-table-clean mb-3">
                    <div class="card-body p-3">
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-3 mb-2">
                                <label class="mb-1"><small>Filter Desil</small></label>
                                <select id="fs-filter-desil" class="form-control form-control-sm" multiple="multiple">
                                    <option value="kategori_1">🔴 Kategori 1 — Desil 1–3 (Sangat Rentan / Rentan)</option>
                                    <option value="kategori_2">🟠 Kategori 2 — Desil 4–5 (Rentan Sedang)</option>
                                    <option value="kategori_3">🟢 Kategori 3 — Desil 6–7 (Cukup Sejahtera)</option>
                                    <option value="kategori_4">🟩 Kategori 4 — Desil 8–10 (Sejahtera / Mandiri)</option>
                                </select>
                            </div>
                            <div class="form-group col-md-3 mb-2">
                                <label class="mb-1"><small>Subsektor</small></label>
                                <select id="fs-filter-subsektor" class="form-control form-control-sm" multiple="multiple"></select>
                            </div>
                            <div class="form-group col-md-2 mb-2">
                                <label class="mb-1"><small>Komoditas MT1</small></label>
                                <select id="fs-filter-mt1" class="form-control form-control-sm" multiple="multiple"></select>
                            </div>
                            <div class="form-group col-md-2 mb-2">
                                <label class="mb-1"><small>Komoditas MT2</small></label>
                                <select id="fs-filter-mt2" class="form-control form-control-sm" multiple="multiple"></select>
                            </div>
                            <div class="form-group col-md-2 mb-2">
                                <label class="mb-1"><small>Komoditas MT3</small></label>
                                <select id="fs-filter-mt3" class="form-control form-control-sm" multiple="multiple"></select>
                            </div>
                        </div>
                        <div class="form-row align-items-end">
                            <div class="form-group col-md-3 mb-2">
                                <label class="mb-1"><small>Filter Kecamatan</small></label>
                                <select id="fs-filter-district" class="form-control form-control-sm">
                                    <option value="">-- Semua Kecamatan --</option>
                                </select>
                            </div>
                            <div class="form-group col-md-3 mb-2">
                                <label class="mb-1"><small>Filter Desa</small></label>
                                <select id="fs-filter-subdistrict" class="form-control form-control-sm" disabled>
                                    <option value="">-- Pilih Kecamatan dulu --</option>
                                </select>
                            </div>
                            <div class="form-group col-md-3 mb-2">
                                <button id="fs-reset-filter" class="btn btn-outline-secondary btn-sm btn-block">
                                    <i class="fas fa-undo"></i> Reset Filter
                                </button>
                            </div>
                            <div class="form-group col-md-3 mb-2 text-right">
                                <div>
                                    <span class="badge badge-success">🟢 Mandiri &lt;25%</span>
                                    <span class="badge badge-warning">🟡 Sedang 25–50%</span>
                                    <span class="badge badge-danger">🔴 Rentan &gt;50%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PETA DUAL-LAYER -->
                <div class="card card-table-clean mb-3">
                    <div class="card-body p-3">
                        <div id="farmer-spatial-map" style="height:70vh; min-height:540px; border-radius:8px; border:1px solid #d6d6d6;"></div>
                    </div>
                </div>
            </div><!-- /#tab-spatial -->
        </div><!-- /.tab-content -->
    </div>
@endsection

@push('script')
    <script>
        $(document).ready(function() {
            $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                $('a[data-toggle="tab"]').css({ 'color': '#64748b', 'border-bottom': '3px solid transparent' });
                $(e.target).css({ 'color': '#0d9488', 'border-bottom': '3px solid #0d9488' });
            });
        });
    </script>
    @include('dashboard.js.farmers_spatial_tab')
@endpush