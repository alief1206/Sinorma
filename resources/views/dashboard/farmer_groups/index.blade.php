@extends('dashboard.template')
@section('title', 'Kelompok Tani')

@section('content')
<div class="main-content-container container-fluid px-4 py-3">

    <!-- Page Header & Action Button -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
        <div>
            <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
            <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">DATA KELOMPOK TANI &amp; KOORDINAT</h3>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mt-md-0">
            <button type="button" class="btn btn-action-green btn-tambah-poktan" data-toggle="modal" data-target="#add-farmer-group-modal">
                <i class="fas fa-plus mr-1.5"></i> Tambah Data
            </button>
        </div>
    </div>

    <!-- ========================================= -->
    <!-- 🆕 KARTU STATISTIK (Dinamis sesuai filter) -->
    <!-- ========================================= -->
    <div class="row mb-4" id="statistics-cards">
        <!-- Card 1: Total Poktan -->
        <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
            <div class="card card-table-clean h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon stats-icon-primary mr-3">
                            <i class="material-icons">group_work</i>
                        </div>
                        <div>
                            <div class="stats-label">Total Poktan</div>
                            <div class="stats-value font-weight-bold" id="stat-total-poktan">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 2: Total Petani -->
        <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
            <div class="card card-table-clean h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon stats-icon-info mr-3">
                            <i class="material-icons">people</i>
                        </div>
                        <div>
                            <div class="stats-label">Total Petani</div>
                            <div class="stats-value font-weight-bold" id="stat-total-petani">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 3: Total Gapoktan -->
        <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
            <div class="card card-table-clean h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon stats-icon-success mr-3">
                            <i class="material-icons">workspaces</i>
                        </div>
                        <div>
                            <div class="stats-label">Total Gapoktan</div>
                            <div class="stats-value font-weight-bold" id="stat-total-gapoktan">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 4: Total Subsektor -->
        <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
            <div class="card card-table-clean h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon stats-icon-warning mr-3">
                            <i class="material-icons">category</i>
                        </div>
                        <div>
                            <div class="stats-label">Total Subsektor</div>
                            <div class="stats-value font-weight-bold" id="stat-total-subsektor">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Card 5: Total Luas Lahan -->
        <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
            <div class="card card-table-clean h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center">
                        <div class="stats-icon stats-icon-danger mr-3">
                            <i class="material-icons">terrain</i>
                        </div>
                        <div>
                            <div class="stats-label">Total Luas Lahan</div>
                            <div class="stats-value font-weight-bold" id="stat-total-land-area">0,00 Ha</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================= -->
    <!-- 🆕 BARIS FILTER DINAMIS (Inline Filter Bar) -->
    <!-- ========================================= -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card card-table-clean mb-3">
                <div class="card-body p-3">
                    <div class="row align-items-end">
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                            <label class="filter-label-clean font-weight-bold" style="font-size: 11px; text-transform: uppercase; color: #475569;">
                                <i class="fas fa-map-marker-alt mr-1 text-teal" style="color: #059669;"></i> Kecamatan
                            </label>
                            <select id="filter-poktan-district" class="form-control select2-filter" multiple="multiple">
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                            <label class="filter-label-clean font-weight-bold" style="font-size: 11px; text-transform: uppercase; color: #475569;">
                                <i class="fas fa-map-pin mr-1 text-teal" style="color: #059669;"></i> Desa
                            </label>
                            <select id="filter-poktan-subdistrict" class="form-control select2-filter" multiple="multiple" disabled>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                            <label class="filter-label-clean font-weight-bold" style="font-size: 11px; text-transform: uppercase; color: #475569;">
                                <i class="fas fa-users mr-1 text-teal" style="color: #059669;"></i> Nama Poktan
                            </label>
                            <input type="text" id="filter-poktan-name" class="form-control" style="height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 13px;" placeholder="Cari nama...">
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                            <label class="filter-label-clean font-weight-bold" style="font-size: 11px; text-transform: uppercase; color: #475569;">
                                <i class="fas fa-sitemap mr-1 text-teal" style="color: #059669;"></i> Gapoktan
                            </label>
                            <input type="text" id="filter-poktan-gapoktan" class="form-control" style="height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 13px;" placeholder="Cari gapoktan...">
                        </div>
                        <div class="col-lg-2 col-md-4 col-sm-6 mb-2">
                            <label class="filter-label-clean font-weight-bold" style="font-size: 11px; text-transform: uppercase; color: #475569;">
                                <i class="fas fa-leaf mr-1 text-teal" style="color: #059669;"></i> Subsektor
                            </label>
                            <input type="text" id="filter-poktan-subsektor" class="form-control" style="height: 38px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 13px;" placeholder="Cari subsektor...">
                        </div>
                        <div class="col-lg-2 col-md-12 col-sm-12 mb-2">
                            <button id="btn-reset-filter-poktan" type="button" class="btn btn-outline-secondary w-100" style="height: 38px; border-radius: 8px; font-size: 12.5px; font-weight: 600;">
                                <i class="fas fa-undo mr-1"></i> Reset Filter
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================= -->
    <!-- TAB SUB-NAVIGASI MODUL KELOMPOK TANI TERPADU (GAYA MODUL LTT: BESAR & MENCOLOK) -->
    <!-- ========================================= -->
    <ul class="nav nav-tabs mb-3" id="poktan-module-tabs" style="border-bottom: 2px solid #e2e8f0;">
        <li class="nav-item">
            <a class="nav-link active font-weight-bold" id="poktan-tab-table-link" href="javascript:void(0)" onclick="setPoktanActiveView('list')" style="color: #059669; border: none; border-bottom: 3px solid #059669; background: transparent; padding: 10px 22px; font-size: 0.95rem;">
                <i class="fas fa-th-list mr-1 text-success"></i> 1. Daftar Kelompok Tani
                <span class="badge badge-success ml-2" id="badge-tab-poktan-count" style="font-size: 0.72rem;">1.610 Poktan</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link font-weight-bold text-muted" id="poktan-tab-map-link" href="javascript:void(0)" onclick="setPoktanActiveView('map')" style="border: none; border-bottom: 3px solid transparent; padding: 10px 22px; font-size: 0.95rem;">
                <i class="fas fa-map-marked-alt mr-1 text-primary"></i> 2. Peta Spasial Sebaran Poktan &amp; LP2B 2026
                <span class="badge badge-primary ml-2" style="font-size: 0.72rem;">GIS Spasial</span>
            </a>
        </li>
    </ul>

    <!-- ========================================= -->
    <!-- DAFTAR DATA & PETA KELOMPOK TANI -->
    <!-- ========================================= -->
    <div class="row">
        <div class="col">

            <div class="card card-table-clean mb-4">
                <div class="card-header border-bottom bg-white d-flex justify-content-between align-items-center py-3 flex-wrap gap-2">
                    <!-- TOMBOL VIEW SWITCHER -->
                    <div class="view-switcher" role="group">
                        <button class="btn active" data-view="list">
                            <i class="fas fa-th-list mr-1"></i> Mode List
                        </button>
                        <button class="btn" data-view="table">
                            <i class="fas fa-table mr-1"></i> Mode Tabel
                        </button>
                        <button class="btn" data-view="map">
                            <i class="fas fa-map-marked-alt mr-1"></i> Mode Peta
                        </button>
                    </div>

                    <!-- TOMBOL TAMBAH DI KANAN -->
                    <button type="button" class="btn btn-action-green btn-tambah-poktan" data-toggle="modal" data-target="#add-farmer-group-modal">
                        <i class="fas fa-plus mr-1"></i> Tambah Data
                    </button>
                </div>

                <!-- FILTER CEPAT & LIVE SEARCH (TIDAK MOLOR / SCROLL PANJANG) -->
                <div id="poktan-quick-filter-bar" class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #fafbfc; border-color: #f1f5f9 !important;">
                    <div class="d-flex align-items-center flex-grow-1 mr-lg-3 mb-2 mb-lg-0" style="max-width: 340px;">
                        <div class="input-group input-group-sm w-100">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0 text-muted" style="border-radius: 8px 0 0 8px;"><i class="fas fa-search"></i></span>
                            </div>
                            <input type="text" id="poktan-quick-search" class="form-control border-left-0 font-weight-500" style="border-radius: 0 8px 8px 0; height: 36px; font-size: 13px;" placeholder="Cari nama poktan, gapoktan, desa...">
                        </div>
                    </div>
                    <div class="d-flex align-items-center flex-wrap gap-1">
                        <span class="mr-2 font-weight-bold" style="font-size: 11.5px; color: #64748b;"><i class="fas fa-filter mr-1"></i> Filter:</span>
                        <button type="button" class="quick-pill active" data-filter-type="subsektor" data-filter-val="all">Semua Subsektor</button>
                        <button type="button" class="quick-pill" data-filter-type="subsektor" data-filter-val="Tanaman Pangan">Pangan</button>
                        <button type="button" class="quick-pill" data-filter-type="subsektor" data-filter-val="Hortikultura">Hortikultura</button>
                        <button type="button" class="quick-pill" data-filter-type="subsektor" data-filter-val="Perkebunan">Perkebunan</button>
                        <button type="button" class="quick-pill" data-filter-type="subsektor" data-filter-val="Peternakan">Peternakan</button>
                        <button type="button" class="quick-pill" data-filter-type="coord" data-filter-val="inside">Koordinat Valid</button>
                        <button type="button" class="quick-pill" data-filter-type="coord" data-filter-val="unassigned">Belum Koordinat</button>
                    </div>
                </div>

                <div class="card-body p-0 pb-0 text-center">

                    <!-- VIEW 1: DAFTAR KARTU LIST KOMPAK (DEFAULT - TIDAK SCROLL ENDLESS) -->
                    <div id="view-list" class="view-pane">
                        <div id="poktan-list-container" class="p-3 text-left">
                            <!-- Dimuat dinamis via JS -->
                        </div>
                        <!-- Paginasi List -->
                        <div class="poktan-pagination-footer p-3 border-top bg-white d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="text-muted small poktan-pagination-info">Menampilkan 0 data</span>
                                <div class="d-flex align-items-center ml-2">
                                    <span class="text-muted small mr-2">Tampilkan:</span>
                                    <select class="form-control form-control-sm poktan-page-size" style="width: 70px; height: 32px; border-radius: 6px; font-size: 12px;">
                                        <option value="10" selected>10</option>
                                        <option value="20">20</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>
                                </div>
                            </div>
                            <nav aria-label="Navigasi Halaman Poktan">
                                <ul class="pagination pagination-sm m-0 poktan-pagination-pages"></ul>
                            </nav>
                        </div>
                    </div>

                    <!-- VIEW 2: TABEL DENGAN PAGINASI TERKONTROL -->
                    <div id="view-table" class="view-pane" style="display: none;">
                        <div class="table-responsive table-responsive-modern p-3">
                            <table class="table table-farmers-clean text-left" id="table-farmer-groups" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th class="text-center col-no" style="width: 45px;">No</th>
                                        <th>Nama Poktan</th>
                                        <th>Gapoktan</th>
                                        <th>Subsektor</th>
                                        <th>Kecamatan</th>
                                        <th>Desa</th>
                                        <th>Alamat</th>
                                        <th>Titik Koordinat</th>
                                        <th class="text-center col-action" style="width: 90px;">#</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-farmer-groups">
                                    <!-- Dimuat via AJAX per page -->
                                </tbody>
                            </table>
                        </div>
                        <!-- Paginasi Tabel -->
                        <div class="poktan-pagination-footer p-3 border-top bg-white d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="text-muted small poktan-pagination-info">Menampilkan 0 data</span>
                                <div class="d-flex align-items-center ml-2">
                                    <span class="text-muted small mr-2">Tampilkan:</span>
                                    <select class="form-control form-control-sm poktan-page-size" style="width: 70px; height: 32px; border-radius: 6px; font-size: 12px;">
                                        <option value="10" selected>10</option>
                                        <option value="20">20</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>
                                </div>
                            </div>
                            <nav aria-label="Navigasi Halaman Poktan">
                                <ul class="pagination pagination-sm m-0 poktan-pagination-pages"></ul>
                            </nav>
                        </div>
                    </div>

                    <!-- VIEW 3: PETA SPASIAL -->
                    <div id="view-map" class="view-pane" style="display: none;">
                        <div class="p-3">
                            <div id="map-poktan-container"></div>
                            <div class="mt-2 text-muted small text-left">
                                <i class="fas fa-info-circle"></i> 
                                Arahkan kursor atau sentuh ikon cluster untuk melihat rincian jumlah subsektor di wilayah tersebut. Warna batas polygon LBS menunjukkan tingkat kesesuaian akumulasi luas inputan lahan petani terhadap Peta LBS Desa.
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sertakan Modal Tambah/Edit Data -->
@include('dashboard.farmer_groups.add-farmer-group')

@endsection

@push('styles')
<style>
    .stats-card { border-left: 4px solid; transition: all .2s ease; }
    .stats-card-primary { border-left-color: #007bff; }
    .stats-card-info { border-left-color: #17a2b8; }
    .stats-card-success { border-left-color: #28a745; }
    .stats-card-warning { border-left-color: #ffc107; }
    .stats-card-danger { border-left-color: #dc3545; }

    .stats-icon {
        width: 50px; height: 50px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 24px;
    }
    .stats-icon-primary { background: rgba(0,123,255,.12); color: #007bff; }
    .stats-icon-info { background: rgba(23,162,184,.12); color: #17a2b8; }
    .stats-icon-success { background: rgba(40,167,69,.12); color: #28a745; }
    .stats-icon-warning { background: rgba(255,193,7,.12); color: #d39e00; }
    .stats-icon-danger { background: rgba(220,53,69,.12); color: #dc3545; }

    .stats-label { font-size: 12px; color: #6c757d; text-transform: uppercase; letter-spacing: .5px; }
    .stats-value { font-size: 28px; font-weight: 700; color: #343a40; line-height: 1.1; }

    .select2-container--default .select2-selection--multiple {
        overflow-x: hidden !important;
    }

    /* CSS Peta & View Switcher */
    .view-switcher {
        display: inline-flex;
        background: #f1f5f9;
        border-radius: 8px;
        padding: 4px;
        gap: 4px;
    }
    .view-switcher .btn {
        padding: 6px 16px;
        font-size: 13px;
        border-radius: 6px;
        border: none;
        background: transparent;
        color: #64748b;
        transition: all .15s ease;
    }
    .view-switcher .btn.active {
        background: #059669 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(5, 150, 105, 0.28);
        font-weight: 600;
    }

    /* ══════════════════════════════════════════════════
       STYLING MODE LIST & QUICK PILL POKTAN
       ══════════════════════════════════════════════════ */
    .quick-pill {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 11.5px;
        font-weight: 600;
        padding: 4px 11px;
        border-radius: 20px;
        cursor: pointer;
        transition: all 0.15s ease;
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

    .poktan-list-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 13px 18px;
        margin-bottom: 10px;
        transition: all 0.2s ease-in-out;
        display: flex;
        flex-direction: column;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }
    @media (min-width: 768px) {
        .poktan-list-card {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }
    .poktan-list-card:hover {
        border-color: #10b981;
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(16, 185, 129, 0.1);
    }
    .poktan-avatar {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .avatar-pangan { background: rgba(5, 150, 105, 0.12); color: #059669; }
    .avatar-hortikultura { background: rgba(245, 158, 11, 0.12); color: #d97706; }
    .avatar-perkebunan { background: rgba(139, 92, 246, 0.12); color: #7c3aed; }
    .avatar-peternakan { background: rgba(239, 68, 68, 0.12); color: #dc2626; }
    .avatar-default { background: rgba(100, 116, 139, 0.12); color: #64748b; }

    .poktan-card-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .poktan-card-meta {
        font-size: 12px;
        color: #64748b;
    }

    .badge-subsektor-pangan { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .badge-subsektor-hortikultura { background-color: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .badge-subsektor-perkebunan { background-color: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }
    .badge-subsektor-peternakan { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .badge-subsektor-default { background-color: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }

    .poktan-pagination-footer {
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
        border-bottom-left-radius: 12px;
        border-bottom-right-radius: 12px;
    }
    .poktan-pagination-pages .page-item.active .page-link {
        background-color: #059669 !important;
        border-color: #059669 !important;
        color: #ffffff !important;
    }
    .poktan-pagination-pages .page-link {
        color: #475569;
        border-radius: 6px;
        margin: 0 2px;
        font-weight: 600;
        font-size: 12px;
        padding: 5px 10px;
    }
    #map-poktan-container { 
        height: 550px; 
        width: 100%; 
        border-radius: 8px;
        border: 1px solid #e1e5eb;
        background: #f8f9fa;
    }
    .legend-poktan {
        background: rgba(255,255,255,.95);
        padding: 10px 14px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,.15);
        font-size: 12px;
        line-height: 1.6;
        max-width: 250px;
        text-align: left;
    }
    .legend-poktan h6 {
        margin: 0 0 8px 0; font-size: 13px; font-weight: 700; color: #343a40;
        border-bottom: 1px solid #e1e5eb; padding-bottom: 6px;
    }
    .legend-poktan .legend-row {
        display: flex; align-items: center; gap: 8px; margin-bottom: 4px;
    }
    .legend-poktan .legend-dot {
        width: 14px; height: 14px; border-radius: 50%; flex-shrink: 0;
        border: 2px solid #fff; box-shadow: 0 0 2px rgba(0,0,0,.3);
    }
    .poktan-popup .leaflet-popup-content-wrapper {
        border-radius: 8px;
    }
    .poktan-popup-content {
        min-width: 240px;
        font-size: 13px;
        text-align: left;
    }
    .poktan-popup-content .poktan-name {
        font-weight: 700; color: #007bff; font-size: 14px;
        border-bottom: 1px solid #e1e5eb;
        padding-bottom: 6px; margin-bottom: 8px;
    }
    .poktan-popup-content table { font-size: 12px; margin: 0; }
    .poktan-popup-content table td { padding: 2px 6px !important; }
    .poktan-popup-content .btn-edit-poktan {
        margin-top: 8px;
        width: 100%;
    }

    /* CSS CLUSTER DENGAN MULTI-SUBSEKTOR BADGES */
    .custom-cluster-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
    }
    .cluster-main-badge {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-weight: 800;
        font-size: 14px;
        box-shadow: 0 3px 8px rgba(0,0,0,0.35);
        border: 3px solid #ffffff;
        position: relative;
    }
    .cluster-subsektor-bar {
        display: flex;
        gap: 2px;
        background: rgba(0, 0, 0, 0.85);
        padding: 2px 6px;
        border-radius: 10px;
        margin-top: -6px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.3);
        z-index: 10;
        max-width: 90px;
        overflow: hidden;
    }
    .cluster-sub-chip {
        display: inline-flex;
        align-items: center;
        font-size: 10px;
        color: #fff;
        font-weight: bold;
        line-height: 1;
        padding: 1px 3px;
        border-radius: 4px;
    }
</style>

<!-- CSS MarkerCluster -->
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.css" />
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.Default.css" />
<!-- CSS Leaflet Fullscreen (Updated to jsDelivr) -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet-fullscreen/dist/leaflet.fullscreen.css" />
@endpush

@push('script')
<!-- JS MarkerCluster -->
<script src="https://unpkg.com/leaflet.markercluster/dist/leaflet.markercluster.js"></script>
<!-- JS Leaflet Fullscreen (Updated to jsDelivr) -->
<script src="https://cdn.jsdelivr.net/npm/leaflet-fullscreen/dist/Leaflet.fullscreen.min.js"></script>
<script>
$(document).ready(function() {

    // ==================================================
    // 🔄 STATE LOKAL & ENDPOINT API
    // ==================================================
    const API_LIST      = '/api/farmer-groups-list';
    const API_STORE     = '/api/farmer-groups-store';
    const API_UPDATE    = '/api/farmer-groups';
    const API_DELETE    = '/api/farmer-groups';
    const API_STATS     = '/api/farmer-groups-statistics';
    const API_LBS_LAYER = '/api/farmer-groups-lp2b-layer';
    const API_CHECK_COORD = '/api/farmer-groups-check-coordinate';

    // 🗺️ STATE MAP
    let poktanMap = null;
    let poktanMarkerCluster = null;
    let lbsGeojsonLayer = null;

    // 🎨 PALET WARNA HIGH-CONTRAST SUBSEKTOR
    const SUBSEKTOR_PALETTE = {
        'TANAMAN PANGAN':         '#e60000', // Merah Terang
        'PANGAN':                 '#e60000', // Merah
        'HORTIKULTURA':           '#00cc44', // Hijau Neon
        'PERKEBUNAN':             '#0066ff', // Biru Tua
        'PETERNAKAN':             '#ff9900', // Jingga/Oranye
        'PERIKANAN':              '#9900cc', // Ungu Pekat
        'PERHUTANAN':             '#009999', // Cyan/Sian
        'PEKARANGAN':             '#0ea5e9', // Biru Langit
        'BRIGADE ALSINTAN DINAS': '#8b5cf6', // Ungu Violet
    };

    const HIGH_CONTRAST_FALLBACKS = [
        '#d90429', '#028090', '#f77f00', '#7209b7', '#3a5a40', 
        '#ff006e', '#00b4d8', '#8338ec', '#fb5607', '#38b000'
    ];

    // Fungsi normalisasi Title Case agar 'HORTIKULTURA' & 'Hortikultura' menjadi satu grup
    function normalizeSubsektor(subsektor) {
        if (!subsektor || subsektor === '-' || subsektor.trim() === '' || subsektor.toLowerCase() === 'tanpa subsektor') {
            return 'Tanpa Subsektor';
        }
        const clean = subsektor.trim();
        return clean.toLowerCase().split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
    }

    function getSubsektorColor(subsektor) {
        const norm = normalizeSubsektor(subsektor);
        if (norm === 'Tanpa Subsektor') return '#6c757d';
        
        const cleanSub = norm.toUpperCase();
        
        if (SUBSEKTOR_PALETTE[cleanSub]) {
            return SUBSEKTOR_PALETTE[cleanSub];
        }

        let hash = 0;
        for (let i = 0; i < cleanSub.length; i++) {
            hash = cleanSub.charCodeAt(i) + ((hash << 5) - hash);
        }
        return HIGH_CONTRAST_FALLBACKS[Math.abs(hash) % HIGH_CONTRAST_FALLBACKS.length];
    }

    function initPoktanMap() {
        if (poktanMap) return;
        poktanMap = L.map('map-poktan-container', {
            preferCanvas: true // ⚡ Render poligon ribuan titik via HTML5 Canvas agar super enteng!
        }).setView([-8.2139, 114.3684], 11);
        
        // 1. Base Layer OpenStreetMap Standar (Tanpa API Key)
        const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
        }).addTo(poktanMap);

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
        L.control.layers(baseMaps, null, { position: 'topright' }).addTo(poktanMap);

        // TOMBOL FULLSCREEN KE PETA (Kiri Atas)
        poktanMap.addControl(new L.Control.Fullscreen({
            position: 'topleft',
            title: 'Tampilkan Peta Layar Penuh',
            titleCancel: 'Keluar Layar Penuh'
        }));

        // 2C. Inisialisasi Layer GeoJSON Polygon LBS (Pop-up Diperbarui & Canvas Renderer)
        lbsGeojsonLayer = L.geoJSON(null, {
            renderer: L.canvas(),
            smoothFactor: 1.5,
            style: function (feature) {
                const s = feature.properties?.status_raw || 'match';
                const color = s === 'surplus' ? '#10B981' : (s === 'defisit' ? '#DC2626' : '#3B82F6');
                return {
                    color: color,
                    weight: 2,
                    fillColor: color,
                    fillOpacity: .18
                };
            },
            onEachFeature: function (feature, layer) {
                const p = feature.properties || {};
                const noteHtml = p.status_raw === 'defisit'
                    ? `<div class="mt-1 text-danger"><small>${escapeHtml(p.status_note || '')}</small></div>`
                    : '';

                layer.bindPopup(`
                    <div style="min-width:260px;">
                        <h6 class="font-weight-bold mb-1">📍 Desa ${escapeHtml(p.village_name || '-')}</h6>
                        <small class="text-muted d-block mb-2">Kecamatan ${escapeHtml(p.district_name || '-')}</small>
                        
                        <div class="p-2 mb-2 rounded" style="background-color: rgba(0,0,0,0.03); border-left: 3px solid ${p.status_color || '#3B82F6'};">
                            <span class="d-block text-muted" style="font-size: 11px;">STATUS KESESUAIAN</span>
                            <strong style="color: ${p.status_color || '#3B82F6'}; font-size: 13px;">${escapeHtml(p.status_label || '-')}</strong>
                        </div>

                        <table class="table table-sm table-borderless mb-0" style="font-size: 12px;">
                            <tr>
                                <td class="p-0 text-muted">Luas Peta LP2B (GIS):</td>
                                <td class="p-0 text-right font-weight-bold">${(p.luas_gis_ha ?? 0).toLocaleString('id-ID')} Ha</td>
                            </tr>
                            <tr>
                                <td class="p-0 text-muted">Total Lahan Petani:</td>
                                <td class="p-0 text-right font-weight-bold">${(p.total_land_area_ha ?? 0).toLocaleString('id-ID')} Ha</td>
                            </tr>
                            <tr class="border-top">
                                <td class="pt-1 text-muted">Selisih Luas:</td>
                                <td class="pt-1 text-right font-weight-bold">${(p.selisih_ha ?? 0).toLocaleString('id-ID')} Ha</td>
                            </tr>
                        </table>
                        ${noteHtml}
                    </div>
                `);
            }
        }).addTo(poktanMap);

        poktanMarkerCluster = L.markerClusterGroup({
            chunkedLoading: true,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            maxClusterRadius: 50,
            iconCreateFunction: function (cluster) {
                const markers = cluster.getAllChildMarkers();
                const subCount = {};
                
                // Hitung riil sebaran masing-masing subsektor (ternormalisasi grup)
                markers.forEach(m => {
                    const s = normalizeSubsektor(m.options.subsektor);
                    subCount[s] = (subCount[s] || 0) + 1;
                });

                // Urutkan subsektor terbanyak
                const sortedSubs = Object.entries(subCount).sort((a, b) => b[1] - a[1]);
                const dominantSub = sortedSubs[0][0];
                const domColor = getSubsektorColor(dominantSub);

                // Buat mini chips indicator di bawah cluster
                let subChipsHtml = '';
                let tooltipContent = `<div style="padding:4px; font-size:12px;"><strong>Total: ${cluster.getChildCount()} Poktan</strong><hr style="margin:4px 0;">`;

                sortedSubs.forEach(([subName, count]) => {
                    const cColor = getSubsektorColor(subName);
                    tooltipContent += `<div style="display:flex; justify-content:space-between; gap:10px;">
                        <span><span style="color:${cColor}">●</span> ${escapeHtml(subName)}:</span>
                        <strong>${count}</strong>
                    </div>`;

                    subChipsHtml += `<span class="cluster-sub-chip" style="background-color:${cColor}">${count}</span>`;
                });
                tooltipContent += `</div>`;

                const customHtml = `
                    <div class="custom-cluster-wrapper" title="" data-toggle="tooltip" data-html="true">
                        <div class="cluster-main-badge" style="background-color: ${domColor}; border-color: #ffffff;">
                            ${cluster.getChildCount()}
                        </div>
                        <div class="cluster-subsektor-bar">
                            ${subChipsHtml}
                        </div>
                    </div>
                `;

                return L.divIcon({
                    html: customHtml,
                    className: 'leaflet-data-cluster-icon',
                    iconSize: L.point(50, 50)
                });
            }
        });

        poktanMap.addLayer(poktanMarkerCluster);

        const legend = L.control({ position: 'topright' });
        legend.onAdd = function () {
            const div = L.DomUtil.create('div', 'legend-poktan');
            div.id = 'legend-poktan-content';
            div.innerHTML = '<h6><i class="fas fa-layer-group"></i> Subsektor Dominan</h6>';
            return div;
        };
        legend.addTo(poktanMap);
    }

    // 2D. Loader Layer LBS (GeoJSON) - Terintegrasi Client Cache & Guard Cepat
    const lbsLayerClientCache = {};

    function reloadLbsLayer(params) {
        if (!lbsGeojsonLayer) return;

        const hasDistrict = params.id_districts && String(params.id_districts).trim() !== '';
        const hasSubdistrict = params.id_subdistricts && String(params.id_subdistricts).trim() !== '';

        // Jangan panggil API jika filter wilayah kosong untuk menjaga performa
        if (!hasDistrict && !hasSubdistrict) {
            lbsGeojsonLayer.clearLayers();
            return;
        }

        const cacheKey = `${params.id_districts || ''}_${params.id_subdistricts || ''}`;
        if (lbsLayerClientCache[cacheKey]) {
            lbsGeojsonLayer.clearLayers();
            lbsGeojsonLayer.addData(lbsLayerClientCache[cacheKey]);
            return;
        }

        $.ajax({
            url: API_LBS_LAYER,
            type: 'GET',
            headers: { Authorization: getAuthorization() },
            data: {
                id_districts: params.id_districts || '',
                id_subdistricts: params.id_subdistricts || ''
            },
            success: function (res) {
                lbsGeojsonLayer.clearLayers();
                const fc = res.data || { type: 'FeatureCollection', features: [] };
                lbsLayerClientCache[cacheKey] = fc;
                lbsGeojsonLayer.addData(fc);
            },
            error: function (xhr) {
                console.error('Gagal load layer LP2B:', xhr.responseText || xhr);
            }
        });
    }

    function reloadPoktanMarkers(rows) {
        if (!poktanMarkerCluster) return;
        poktanMarkerCluster.clearLayers();
        
        if (!Array.isArray(rows) || !rows.length) return;

        const validCoords = [];
        const subsektorSeen = {};

        rows.forEach(row => {
            if (!row.coordinate || row.coordinate === 'Belum ada koordinat') return;
            const parts = String(row.coordinate).split(',');
            if (parts.length !== 2) return;
            const lat = parseFloat(parts[0].trim());
            const lng = parseFloat(parts[1].trim());
            if (isNaN(lat) || isNaN(lng)) return;

            validCoords.push([lat, lng]);
            const sub = normalizeSubsektor(row.subsektor);
            const color = getSubsektorColor(sub);
            subsektorSeen[sub] = color;

            const isOutside = (row.coordinate_status === 'outside');
            const isDefaultVillage = (row.coordinate_status === 'default_village');

            // 🎯 PENTING: fillColor SELALU warna subsektor asli, tidak pernah dioverride oleh status!
            // Status batas desa diwakili oleh garis tepi (stroke border):
            // - Hijau (#10b981): di dalam batas desa (valid)
            // - Orange (#f59e0b): keluar batas desa (dipertanyakan)
            // - Merah (#ef4444): default balai desa (belum disurvei mandiri)
            const marker = L.circleMarker([lat, lng], {
                radius: 8.5,
                fillColor: color, // SELALU WARNA ASLI SUBSEKTOR!
                fillOpacity: 0.85,
                color: isOutside ? '#f59e0b' : (isDefaultVillage ? '#ef4444' : '#10b981'),
                weight: isOutside ? 3 : (isDefaultVillage ? 2.5 : 2),
                dashArray: isDefaultVillage ? '3, 3' : null,
                subsektor: sub
            });

            marker.bindPopup(buildPoktanPopup(row), { className: 'poktan-popup' });
            poktanMarkerCluster.addLayer(marker);
        });

        if (validCoords.length > 0) {
            setTimeout(() => {
                try {
                    const bounds = poktanMarkerCluster.getBounds();
                    if (bounds.isValid()) poktanMap.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
                } catch (e) { console.warn('fitBounds gagal:', e); }
            }, 250);
        }

        const legendContent = document.getElementById('legend-poktan-content');
        if (legendContent) {
            let html = '<h6><i class="fas fa-layer-group"></i> Subsektor (Warna Titik)</h6>';
            const sorted = Object.entries(subsektorSeen).sort((a,b) => a[0].localeCompare(b[0]));
            sorted.forEach(([subName, color]) => {
                html += `<div class="legend-row"><span class="legend-dot" style="background:${color}"></span> ${escapeHtml(subName)}</div>`;
            });
            html += '<h6 class="mt-3 pt-2 border-top"><i class="fas fa-map-pin"></i> Status Batas Desa (Garis Tepi)</h6>';
            html += '<div class="legend-row"><span style="display:inline-block;width:12px;height:12px;border:2px solid #10b981;border-radius:50%;margin-right:6px;background:#fff;vertical-align:middle;"></span> Di dalam batas desa (Garis Hijau)</div>';
            html += '<div class="legend-row"><span style="display:inline-block;width:12px;height:12px;border:3px solid #f59e0b;border-radius:50%;margin-right:6px;background:#fff;vertical-align:middle;"></span> Dipertanyakan / Keluar (Garis Orange)</div>';
            html += '<div class="legend-row"><span style="display:inline-block;width:12px;height:12px;border:2.5px dashed #ef4444;border-radius:50%;margin-right:6px;background:#fff;vertical-align:middle;"></span> Default Balai Desa (Garis Putus Merah)</div>';
            legendContent.innerHTML = html;
        }
    }

    function buildPoktanPopup(row) {
        const coord = (row.coordinate && row.coordinate !== 'Belum ada koordinat' && row.coordinate !== null) ? row.coordinate : '-';
        const encoded = encodeData(row);
        
        // Ambil total petani (dengan fallback aman jika properti dari API bernilai null / undefined)
        const totalPetani = row.farmers_count ?? (row.total_petani ?? 0);

        let statusBadge = '';
        if (row.coordinate_status === 'inside') {
            statusBadge = '<span class="badge badge-success px-2 py-1" style="font-size: 10.5px;"><i class="fas fa-check-circle mr-1"></i>Sesuai Batas Desa</span>';
        } else if (row.coordinate_status === 'outside') {
            statusBadge = '<span class="badge text-white px-2 py-1" style="font-size: 10.5px; background-color: #f59e0b;"><i class="fas fa-exclamation-triangle mr-1"></i>Keluar Batas (Dipertanyakan)</span>';
        } else if (row.coordinate_status === 'default_village') {
            statusBadge = '<span class="badge badge-danger px-2 py-1" style="font-size: 10.5px;"><i class="fas fa-map-marker-alt mr-1"></i>Default Balai Desa</span>';
        } else {
            statusBadge = '<span class="badge badge-secondary px-2 py-1" style="font-size: 10.5px;">Belum Diset</span>';
        }

        return `
            <div class="poktan-popup-content p-1" style="min-width: 260px;">
                <!-- HEADER: Nama Poktan (Kiri) & Badge Anggota Petani (Kanan) -->
                <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                    <div style="max-width: 170px;">
                        <div class="poktan-name mb-0" style="font-size: 14px; line-height: 1.2; border-bottom: none; padding-bottom: 0;">
                            <i class="fas fa-seedling text-primary"></i> ${escapeHtml(row.name || '-')}
                        </div>
                    </div>
                    
                    <!-- BOX JUMLAH ANGGOTA PETANI -->
                    <div class="text-center px-2 py-1 bg-light rounded border ml-2" style="min-width: 65px; flex-shrink: 0;">
                        <div class="font-weight-bold text-dark" style="font-size: 18px; line-height: 1.1;">
                            ${totalPetani}
                        </div>
                        <small class="text-muted d-block" style="font-size: 10px; text-transform: lowercase;">
                            anggota
                        </small>
                    </div>
                </div>

                <!-- DETAIL INFORMASI POKTAN -->
                <table class="table table-sm table-borderless mb-2">
                    <tr><td class="text-muted p-0" style="width: 75px;"><strong>Status</strong></td><td class="p-0">: ${statusBadge}</td></tr>
                    <tr><td class="text-muted p-0"><strong>Gapoktan</strong></td><td class="p-0">: ${escapeHtml(row.gapoktan || '-')}</td></tr>
                    <tr><td class="text-muted p-0"><strong>Subsektor</strong></td><td class="p-0">: ${escapeHtml(normalizeSubsektor(row.subsektor))}</td></tr>
                    <tr><td class="text-muted p-0"><strong>Kec</strong></td><td class="p-0">: ${escapeHtml(row.district || '-')}</td></tr>
                    <tr><td class="text-muted p-0"><strong>Desa</strong></td><td class="p-0">: ${escapeHtml(row.subdistrict || '-')}</td></tr>
                    <tr><td class="text-muted p-0"><strong>Alamat</strong></td><td class="p-0">: ${escapeHtml(row.address || '-')}</td></tr>
                    <tr><td class="text-muted p-0"><strong>Koord</strong></td><td class="p-0"><code>${escapeHtml(coord)}</code></td></tr>
                </table>

                <!-- TOMBOL EDIT -->
                <button class="btn btn-sm btn-primary btn-block btn-edit-from-map btn-edit-poktan mt-2" data-poktan="${encoded}" data-toggle="modal" data-target="#add-farmer-group-modal">
                    <i class="fa fa-pencil"></i> Edit Poktan Ini
                </button>
            </div>
        `;
    }

    function escapeHtml(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function refreshPoktanMapFromApi() {
        const params = {
            id_districts: ($('#filter-poktan-district').val() || []).join(','),
            id_subdistricts: ($('#filter-poktan-subdistrict').val() || []).join(','),
            name: $('#filter-poktan-name').val(),
            gapoktan: $('#filter-poktan-gapoktan').val(),
            subsektor: $('#filter-poktan-subsektor').val(),
        };
        $.ajax({
            url: API_LIST,
            type: 'GET',
            headers: { Authorization: getAuthorization() },
            data: params,
            success: function (res) {
                reloadPoktanMarkers(res.data || []);
                reloadLbsLayer(params);
            }
        });
    }

    // ==================================================
    // 1. INISIALISASI SELECT2 UNTUK FILTER KECAMATAN & DESA
    // ==================================================
    // Inisialisasi awal Select2 agar tinggi dan bentuk input seragam sejak awal muat halaman
    $('#filter-poktan-district').select2({
        width: '100%',
        placeholder: 'Pilih Kecamatan...',
        allowClear: true,
        closeOnSelect: false
    });

    $('#filter-poktan-subdistrict').select2({
        width: '100%',
        placeholder: 'Pilih kecamatan dulu...',
        allowClear: true,
        closeOnSelect: false
    });

    function initFilterDistricts() {
        $.ajax({
            url: '/api/distric',
            type: 'GET',
            headers: { Authorization: getAuthorization() },
            success: function (res) {
                const list = res.data ? res.data : res;
                const $sel = $('#filter-poktan-district');
                $sel.empty();
                $.each(list, function (i, item) {
                    $sel.append(`<option value="${item.id}">${item.name}</option>`);
                });
                $sel.trigger('change.select2');
            }
        });
    }

    // ==================================================
    // 2. DINAMIS DEPENDENCY: Filter Kecamatan -> Desa
    // ==================================================
    $('#filter-poktan-district').on('change', function () {
        const districtIds = $(this).val() || [];
        const $sub = $('#filter-poktan-subdistrict');
        $sub.empty();

        if (!districtIds.length) {
            $sub.prop('disabled', true).select2({
                width: '100%',
                placeholder: 'Pilih kecamatan dulu...',
                allowClear: true,
                closeOnSelect: false
            });
            reloadPoktan();
            return;
        }

        $.ajax({
            url: '/api/subdistric',
            type: 'GET',
            headers: { Authorization: getAuthorization() },
            data: { id_districts: districtIds.join(',') },
            success: function (res) {
                const list = res.data ? res.data : res;
                $.each(list, function (i, item) {
                    $sub.append(`<option value="${item.id}">${item.name}</option>`);
                });
                $sub.prop('disabled', false).select2({
                    width: '100%',
                    placeholder: 'Pilih Desa...',
                    allowClear: true,
                    closeOnSelect: false
                });
                reloadPoktan();
            }
        });
    });

    $('#filter-poktan-subdistrict').on('change', reloadPoktan);
    $('#filter-poktan-name').on('input', debounce(reloadPoktan, 350));
    $('#filter-poktan-gapoktan').on('input', debounce(reloadPoktan, 350));
    $('#filter-poktan-subsektor').on('input', debounce(reloadPoktan, 350));

    $('#btn-reset-filter-poktan').on('click', function () {
        $('#filter-poktan-district').val(null).trigger('change');
        $('#filter-poktan-subdistrict').empty().val(null).prop('disabled', true).select2({
            width: '100%',
            placeholder: 'Pilih kecamatan dulu...',
            allowClear: true,
            closeOnSelect: false
        });
        $('#filter-poktan-name').val('');
        $('#filter-poktan-gapoktan').val('');
        $('#filter-poktan-subsektor').val('');
        reloadPoktan();
    });

    function debounce(fn, ms) {
        let t;
        return function () { clearTimeout(t); t = setTimeout(fn, ms); };
    }

    // ==================================================
    // 3. STATE LOKAL, PAGINASI & FILTER CEPAT POKTAN
    // ==================================================
    let poktanRawList = [];
    let poktanFilteredList = [];
    let poktanCurrentPage = 1;
    let poktanPageSize = 10;
    let poktanActiveView = 'list';
    let poktanActiveSubsektor = 'all';
    let poktanActiveCoord = 'all';
    let poktanSearchQuery = '';

    function reloadPoktan() {
        const params = {
            id_districts: ($('#filter-poktan-district').val() || []).join(','),
            id_subdistricts: ($('#filter-poktan-subdistrict').val() || []).join(','),
            name: $('#filter-poktan-name').val(),
            gapoktan: $('#filter-poktan-gapoktan').val(),
            subsektor: $('#filter-poktan-subsektor').val(),
        };

        $.ajax({
            url: API_LIST,
            type: 'GET',
            headers: { Authorization: getAuthorization() },
            data: params,
            success: function (res) {
                poktanRawList = res.data || [];
                applyPoktanLocalFilters();
                refreshStatistics(params);
                if ($('#view-map').is(':visible')) {
                    reloadPoktanMarkers(poktanRawList);
                    reloadLbsLayer(params);
                }
            },
            error: function (xhr) { console.error('Gagal load poktan:', xhr); }
        });
    }

    function applyPoktanLocalFilters() {
        const query = (poktanSearchQuery || '').toLowerCase().trim();
        poktanFilteredList = poktanRawList.filter(function (row) {
            // Filter Subsektor
            if (poktanActiveSubsektor !== 'all') {
                const sub = (row.subsektor || '').toLowerCase();
                if (!sub.includes(poktanActiveSubsektor.toLowerCase())) return false;
            }
            // Filter Status Koordinat
            if (poktanActiveCoord !== 'all') {
                const coordVal = (row.coordinate && row.coordinate !== 'Belum ada koordinat' && row.coordinate !== null) ? row.coordinate : null;
                const status = row.coordinate_status || (coordVal ? 'outside' : 'unassigned');
                if (poktanActiveCoord === 'inside' && status !== 'inside') return false;
                if (poktanActiveCoord === 'unassigned' && status !== 'unassigned') return false;
            }
            // Filter Pencarian Teks
            if (query !== '') {
                const matchName = (row.name || '').toLowerCase().includes(query);
                const matchGapoktan = (row.gapoktan || '').toLowerCase().includes(query);
                const matchDistrict = (row.district || '').toLowerCase().includes(query);
                const matchSub = (row.subdistrict || '').toLowerCase().includes(query);
                const matchAddress = (row.address || '').toLowerCase().includes(query);
                if (!matchName && !matchGapoktan && !matchDistrict && !matchSub && !matchAddress) {
                    return false;
                }
            }
            return true;
        });

        $('#badge-tab-poktan-count').text(poktanFilteredList.length.toLocaleString('id-ID') + ' Poktan');
        poktanCurrentPage = 1;
        renderPoktanCurrentPage();
    }

    function renderPoktanCurrentPage() {
        const totalItems = poktanFilteredList.length;
        const totalPages = Math.ceil(totalItems / poktanPageSize) || 1;
        if (poktanCurrentPage > totalPages) poktanCurrentPage = totalPages;
        if (poktanCurrentPage < 1) poktanCurrentPage = 1;

        const startIndex = (poktanCurrentPage - 1) * poktanPageSize;
        const endIndex = Math.min(startIndex + poktanPageSize, totalItems);
        const pageItems = poktanFilteredList.slice(startIndex, endIndex);

        if (poktanActiveView === 'list') {
            renderPoktanListCards(pageItems, startIndex);
        } else if (poktanActiveView === 'table') {
            renderPoktanTableRows(pageItems, startIndex);
        }

        renderPoktanPaginationControls(totalItems, startIndex, endIndex, totalPages);
    }

    function getCoordBadgeHtml(row) {
        const coordVal = (row.coordinate && row.coordinate !== 'Belum ada koordinat' && row.coordinate !== null) ? row.coordinate : null;
        const status = row.coordinate_status || (coordVal ? 'outside' : 'unassigned');

        if (status === 'inside') {
            return `<span class="badge badge-success" style="font-size: 11px; padding: 6px 10px; font-weight: 600;" title="Koordinat valid & berada di dalam batas Desa ${escapeHtml(row.subdistrict || '')}"><i class="fa fa-check-circle mr-1"></i>${coordVal}</span>`;
        } else if (status === 'outside') {
            return `<span class="badge text-white" style="font-size: 11px; padding: 6px 10px; background-color: #f59e0b; font-weight: 600;" title="Perhatian: Titik koordinat berada di luar batas Desa ${escapeHtml(row.subdistrict || '')}"><i class="fa fa-exclamation-triangle mr-1"></i>${coordVal}</span>`;
        } else if (status === 'default_village') {
            return `<span class="badge badge-danger" style="font-size: 11px; padding: 6px 10px; font-weight: 600;" title="Koordinat default Balai Desa"><i class="fa fa-map-marker mr-1"></i>Default Desa: ${coordVal}</span>`;
        } else {
            return `<span class="badge badge-danger" style="font-size: 11px; padding: 6px 10px; font-weight: 600;" title="Belum mengisi titik koordinat"><i class="fa fa-times-circle mr-1"></i>Belum diset</span>`;
        }
    }

    function renderPoktanListCards(items, startIndex) {
        const $container = $('#poktan-list-container').empty();
        if (!items.length) {
            $container.html(`
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-folder-open fa-3x mb-3 text-muted" style="opacity: 0.4;"></i>
                    <h6 class="font-weight-bold">Tidak ada data Kelompok Tani</h6>
                    <p class="small mb-0">Coba ubah kata kunci pencarian atau reset filter.</p>
                </div>
            `);
            return;
        }

        items.forEach(function (row, idx) {
            const rowNumber = startIndex + idx + 1;
            const sub = (row.subsektor || '').toLowerCase();
            let avatarClass = 'avatar-default';
            let iconClass = 'fas fa-seedling';
            let badgeClass = 'badge-subsektor-default';

            if (sub.includes('pangan')) {
                avatarClass = 'avatar-pangan';
                iconClass = 'fas fa-leaf';
                badgeClass = 'badge-subsektor-pangan';
            } else if (sub.includes('hortikultura')) {
                avatarClass = 'avatar-hortikultura';
                iconClass = 'fas fa-carrot';
                badgeClass = 'badge-subsektor-hortikultura';
            } else if (sub.includes('perkebunan')) {
                avatarClass = 'avatar-perkebunan';
                iconClass = 'fas fa-tree';
                badgeClass = 'badge-subsektor-perkebunan';
            } else if (sub.includes('peternakan')) {
                avatarClass = 'avatar-peternakan';
                iconClass = 'fas fa-paw';
                badgeClass = 'badge-subsektor-peternakan';
            }

            const coordBadge = getCoordBadgeHtml(row);
            const encoded = encodeData(row);
            const btn_ubah = `<button type="button" class="btn btn-sm btn-outline-primary btn-ubah-poktan" data-poktan="${encoded}" data-toggle="modal" data-target="#add-farmer-group-modal" title="Edit Data" style="border-radius: 8px; width: 34px; height: 34px; padding: 0;"><i class="fa fa-pencil"></i></button>`;
            const btn_hapus = `<button type="button" class="btn btn-sm btn-outline-danger btn-hapus-poktan" data-poktan="${encoded}" title="Hapus Data" style="border-radius: 8px; width: 34px; height: 34px; padding: 0;"><i class="fa fa-trash"></i></button>`;

            $container.append(`
                <div class="poktan-list-card">
                    <div class="d-flex align-items-center">
                        <div class="poktan-avatar mr-3 ${avatarClass}">
                            <i class="${iconClass}"></i>
                        </div>
                        <div class="text-left">
                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                <span class="badge badge-light border text-muted mr-1 font-weight-bold" style="font-size: 11px;">#${rowNumber}</span>
                                <span class="poktan-card-title m-0 mr-2">${escapeHtml(row.name || '-')}</span>
                                <span class="badge ${badgeClass}" style="font-size: 11px; padding: 4px 9px;">${escapeHtml(row.subsektor || '-')}</span>
                                ${row.gapoktan && row.gapoktan !== '-' ? `<span class="badge badge-light border text-dark" style="font-size: 11px;"><i class="fas fa-sitemap mr-1" style="color: #059669;"></i>Gapoktan: ${escapeHtml(row.gapoktan)}</span>` : ''}
                                ${row.farmers_count ? `<span class="badge badge-light border text-dark" style="font-size: 11px;"><i class="fas fa-users mr-1 text-success"></i>${row.farmers_count} Petani</span>` : ''}
                            </div>
                            <div class="poktan-card-meta d-flex flex-wrap align-items-center gap-3">
                                <span><i class="fas fa-map-marker-alt text-success mr-1"></i> Kec. ${escapeHtml(row.district || '-')}, Desa ${escapeHtml(row.subdistrict || '-')}</span>
                                ${row.address && row.address !== '-' ? `<span class="text-muted"><i class="fas fa-home mr-1"></i> ${escapeHtml(row.address)}</span>` : ''}
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between justify-content-md-end gap-3 mt-3 mt-md-0 pt-2 pt-md-0 border-top-mobile">
                        <div class="text-right">
                            ${coordBadge}
                        </div>
                        <div class="d-flex align-items-center gap-1">
                            ${btn_ubah}
                            ${btn_hapus}
                        </div>
                    </div>
                </div>
            `);
        });
    }

    function renderPoktanTableRows(items, startIndex) {
        const $tbody = $('#tbody-farmer-groups').empty();
        if (!items.length) {
            $tbody.append('<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data poktan sesuai filter.</td></tr>');
            return;
        }
        items.forEach(function (row, i) {
            const coordBadge = getCoordBadgeHtml(row);
            const encoded = encodeData(row);
            const btn_ubah = `<a class="btn btn-sm btn-primary mb-1 btn-ubah-poktan" data-poktan="${encoded}" data-toggle="modal" data-target="#add-farmer-group-modal" title="Edit"><i class="fa fa-pencil"></i></a>`;
            const btn_hapus = `<a class="btn btn-sm btn-danger mb-1 btn-hapus-poktan" data-poktan="${encoded}" href="javascript:void(0)" title="Hapus"><i class="fa fa-trash"></i></a>`;

            $tbody.append(`
                <tr>
                    <td class="text-center">${startIndex + i + 1}</td>
                    <td class="text-left font-weight-bold">${escapeHtml(row.name || '-')}</td>
                    <td class="text-center">${escapeHtml(row.gapoktan || '-')}</td>
                    <td class="text-center">${escapeHtml(row.subsektor || '-')}</td>
                    <td>${escapeHtml(row.district || '-')}</td>
                    <td>${escapeHtml(row.subdistrict || '-')}</td>
                    <td>${escapeHtml(row.address || '-')}</td>
                    <td class="text-center">${coordBadge}</td>
                    <td class="text-center">${btn_ubah} ${btn_hapus}</td>
                </tr>
            `);
        });
    }

    function renderPoktanPaginationControls(totalItems, startIndex, endIndex, totalPages) {
        if (totalItems === 0) {
            $('.poktan-pagination-info').html('Menampilkan 0 data');
            $('.poktan-pagination-pages').empty();
            return;
        }

        const startDisp = startIndex + 1;
        const endDisp = endIndex;
        $('.poktan-pagination-info').html(`Menampilkan <strong>${startDisp} - ${endDisp}</strong> dari <strong>${totalItems.toLocaleString('id-ID')}</strong> Kelompok Tani`);

        let html = '';
        html += `<li class="page-item ${poktanCurrentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0)" onclick="changePoktanPage(${poktanCurrentPage - 1})"><i class="fas fa-chevron-left"></i></a>
        </li>`;

        let pages = [];
        if (totalPages <= 7) {
            for (let i = 1; i <= totalPages; i++) pages.push(i);
        } else {
            pages.push(1);
            if (poktanCurrentPage > 3) pages.push('...');
            let pStart = Math.max(2, poktanCurrentPage - 1);
            let pEnd = Math.min(totalPages - 1, poktanCurrentPage + 1);
            for (let i = pStart; i <= pEnd; i++) {
                if (!pages.includes(i)) pages.push(i);
            }
            if (poktanCurrentPage < totalPages - 2) pages.push('...');
            if (!pages.includes(totalPages)) pages.push(totalPages);
        }

        pages.forEach(p => {
            if (p === '...') {
                html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            } else {
                html += `<li class="page-item ${p === poktanCurrentPage ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0)" onclick="changePoktanPage(${p})">${p}</a>
                </li>`;
            }
        });

        html += `<li class="page-item ${poktanCurrentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0)" onclick="changePoktanPage(${poktanCurrentPage + 1})"><i class="fas fa-chevron-right"></i></a>
        </li>`;

        $('.poktan-pagination-pages').html(html);
    }

    window.changePoktanPage = function(page) {
        const totalPages = Math.ceil(poktanFilteredList.length / poktanPageSize) || 1;
        if (page < 1 || page > totalPages) return;
        poktanCurrentPage = page;
        renderPoktanCurrentPage();
        $('html, body').animate({
            scrollTop: $('#poktan-module-tabs').offset().top - 70
        }, 200);
    };

    function refreshStatistics(params) {
        $.ajax({
            url: API_STATS,
            type: 'GET',
            headers: { Authorization: getAuthorization() },
            data: params,
            success: function (res) {
                $('#stat-total-poktan').text(res.total_poktan || 0);
                $('#stat-total-petani').text(res.total_petani || 0);
                $('#stat-total-gapoktan').text(res.total_gapoktan || 0);
                $('#stat-total-subsektor').text(res.total_subsektor || 0);

                const land = Number(res.total_land_area || 0);
                $('#stat-total-land-area').text(
                    land.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Ha'
                );
            },
            error: function () {
                $('#stat-total-poktan, #stat-total-petani, #stat-total-gapoktan, #stat-total-subsektor').text('0');
                $('#stat-total-land-area').text('0,00 Ha');
            }
        });
    }

    // ==================================================
    // 4. VIEW SWITCHER HANDLER (List / Tabel / Peta)
    // ==================================================
    window.setPoktanActiveView = function (target) {
        poktanActiveView = target;
        $('[data-view]').removeClass('active');
        $(`[data-view="${target}"]`).addClass('active');

        if (target === 'list') {
            $('#poktan-tab-table-link').addClass('active').css({'color': '#059669', 'border-bottom': '3px solid #059669'});
            $('#poktan-tab-map-link').removeClass('active').css({'color': '#64748b', 'border-bottom': '3px solid transparent'});
            $('#view-list').show();
            $('#view-table').hide();
            $('#view-map').hide();
            $('#poktan-quick-filter-bar').show();
            renderPoktanCurrentPage();
        } else if (target === 'table') {
            $('#poktan-tab-table-link').addClass('active').css({'color': '#059669', 'border-bottom': '3px solid #059669'});
            $('#poktan-tab-map-link').removeClass('active').css({'color': '#64748b', 'border-bottom': '3px solid transparent'});
            $('#view-list').hide();
            $('#view-table').show();
            $('#view-map').hide();
            $('#poktan-quick-filter-bar').show();
            renderPoktanCurrentPage();
        } else if (target === 'map') {
            $('#poktan-tab-map-link').addClass('active').css({'color': '#059669', 'border-bottom': '3px solid #059669'});
            $('#poktan-tab-table-link').removeClass('active').css({'color': '#64748b', 'border-bottom': '3px solid transparent'});
            $('#view-list').hide();
            $('#view-table').hide();
            $('#view-map').show();
            $('#poktan-quick-filter-bar').hide();
            setTimeout(() => {
                initPoktanMap();
                refreshPoktanMapFromApi();
                reloadLbsLayer({
                    id_districts: ($('#filter-poktan-district').val() || []).join(','),
                    id_subdistricts: ($('#filter-poktan-subdistrict').val() || []).join(',')
                });
                if (poktanMap) poktanMap.invalidateSize();
            }, 100);
        }
    };

    // Live search input handler
    let poktanSearchTimer = null;
    $(document).on('input propertychange', '#poktan-quick-search', function () {
        clearTimeout(poktanSearchTimer);
        poktanSearchQuery = $(this).val();
        poktanSearchTimer = setTimeout(applyPoktanLocalFilters, 200);
    });

    // Quick filter pills handler
    $(document).on('click', '.quick-pill', function () {
        const fType = $(this).data('filter-type');
        const fVal = $(this).data('filter-val');

        if (fType === 'subsektor') {
            $('[data-filter-type="subsektor"]').removeClass('active');
            $(this).addClass('active');
            poktanActiveSubsektor = fVal;
        } else if (fType === 'coord') {
            if ($(this).hasClass('active')) {
                $(this).removeClass('active');
                poktanActiveCoord = 'all';
            } else {
                $('[data-filter-type="coord"]').removeClass('active');
                $(this).addClass('active');
                poktanActiveCoord = fVal;
            }
        }
        applyPoktanLocalFilters();
    });

    // Page size dropdown change handler
    $(document).on('change', '.poktan-page-size', function () {
        poktanPageSize = parseInt($(this).val(), 10) || 10;
        $('.poktan-page-size').val(poktanPageSize);
        poktanCurrentPage = 1;
        renderPoktanCurrentPage();
    });

    $('[data-view]').on('click', function () {
        const target = $(this).data('view');
        setPoktanActiveView(target);
    });

    $(document).on('click', '.btn-edit-from-map', function () {
        const data = decodeData($(this).attr('data-poktan'));
        window.poktanManager.fillFormForEdit(data);
    });

    // ==================================================
    // 5. AKSI: UBAH / HAPUS POKTAN
    // ==================================================
    $(document).on('click', '.btn-ubah-poktan', function () {
        const data = decodeData($(this).attr('data-poktan'));
        window.poktanManager.fillFormForEdit(data);
    });

    $(document).on('click', '.btn-hapus-poktan', function () {
        const data = decodeData($(this).attr('data-poktan'));
        window.poktanManager.hapusPoktan(data);
    });

    // ==================================================
    // 6. INISIALISASI FORM MANAGER (Tambah/Edit)
    // ==================================================
    let checkCoordTimeout = null;

    function verifyCoordinateBoundary() {
        const $coordInput = $('#input-poktan-coordinate');
        const $feedback = $('#coord-feedback-msg');
        const $addon = $('#coord-status-indicator-addon');
        const $icon = $('#coord-status-icon');
        const coordVal = $coordInput.val() ? $coordInput.val().trim() : '';
        const subId = $('#id_subdistrict').val();

        // Reset styling awal
        $coordInput.css({ 'border-color': '', 'border-width': '', 'background-color': '' });
        $feedback.hide().empty();
        $addon.hide();

        if (!coordVal) {
            return;
        }

        if (!subId) {
            $feedback.html('<span class="text-muted"><i class="fas fa-info-circle mr-1"></i>Pilih Desa terlebih dahulu untuk memverifikasi batas koordinat.</span>').show();
            return;
        }

        if (!coordVal.includes(',')) {
            $coordInput.css({ 'border-color': '#dc3545', 'border-width': '2px', 'background-color': '#fff5f5' });
            $feedback.html('<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>Format harus: Latitude, Longitude (contoh: -8.463210, 114.175430)</span>').show();
            return;
        }

        $feedback.html('<span class="text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Memeriksa kesesuaian batas desa...</span>').show();

        $.ajax({
            url: API_CHECK_COORD,
            type: 'POST',
            headers: { Authorization: getAuthorization() },
            data: {
                id_subdistrict: subId,
                coordinate: coordVal
            },
            success: function(res) {
                if (res.status === 'inside') {
                    // 🟢 DIDALAM BATAS DESA: HIJAU
                    $coordInput.css({ 'border-color': '#10b981', 'border-width': '2px', 'background-color': '#f0fdf4' });
                    $addon.show();
                    $icon.html('<i class="fas fa-check-circle text-success" style="font-size: 16px;"></i>');
                    $feedback.html(`<span class="text-success"><i class="fas fa-check-circle mr-1"></i>${escapeHtml(res.message)}</span>`).show();
                } else if (res.status === 'outside') {
                    // 🟠 KELUAR BATAS DESA: ORANGE
                    $coordInput.css({ 'border-color': '#f59e0b', 'border-width': '2px', 'background-color': '#fffbeb' });
                    $addon.show();
                    $icon.html('<i class="fas fa-exclamation-triangle" style="color: #f59e0b; font-size: 15px;"></i>');
                    $feedback.html(`<span style="color: #d97706 !important;"><i class="fas fa-exclamation-triangle mr-1"></i>${escapeHtml(res.message)}</span>`).show();
                } else {
                    $coordInput.css({ 'border-color': '', 'border-width': '', 'background-color': '' });
                    $feedback.html(`<span class="text-muted">${escapeHtml(res.message)}</span>`).show();
                }
            },
            error: function(xhr) {
                const err = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Format koordinat tidak valid.';
                $coordInput.css({ 'border-color': '#dc3545', 'border-width': '2px', 'background-color': '#fff5f5' });
                $feedback.html(`<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>${escapeHtml(err)}</span>`).show();
            }
        });
    }

    // Event listener: saat mengetik koordinat (debounced 350ms)
    $(document).on('input propertychange', '#input-poktan-coordinate', function () {
        clearTimeout(checkCoordTimeout);
        checkCoordTimeout = setTimeout(verifyCoordinateBoundary, 350);
    });

    // Event listener: saat dropdown desa diubah
    $(document).on('change', '#id_subdistrict', function () {
        verifyCoordinateBoundary();
    });

    window.poktanManager = {
        mode: 'add',
        current: null,

        resetForm: function () {
            this.mode = 'add';
            this.current = null;
            $('#addGroupModalLabel').text('Tambah Kelompok Tani');
            $('#form-add-farmer-group')[0].reset();
            $('#form-add-farmer-group [name="select-district"]').val('').trigger('change');
            $('#form-add-farmer-group [name="id_subdistrict"]').val('').trigger('change').prop('disabled', true);
            $('#input-poktan-coordinate').css({ 'border-color': '', 'border-width': '', 'background-color': '' });
            $('#coord-feedback-msg').hide().empty();
            $('#coord-status-indicator-addon').hide();
            $('#btn-submit-poktan').text('Simpan');
        },

        fillFormForEdit: function (data) {
            this.mode = 'edit';
            this.current = data;
            $('#addGroupModalLabel').text('Edit Kelompok Tani');
            $('#form-add-farmer-group [name=name]').val(data.name);
            $('#form-add-farmer-group [name=gapoktan]').val(data.gapoktan);
            $('#form-add-farmer-group [name=subsektor]').val(data.subsektor);
            $('#form-add-farmer-group [name=address]').val(data.address);
            
            // Jika koordinat berasal dari fallback Balai Desa (belum disurvei mandiri poktan), kosongkan agar user isi koordinat presisi
            const customCoord = (data.has_custom_coordinate && data.raw_coordinate) ? data.raw_coordinate : (
                (data.has_custom_coordinate && data.coordinate && data.coordinate !== 'Belum ada koordinat') ? data.coordinate : ''
            );
            $('#input-poktan-coordinate').val(customCoord);
            $('#form-add-farmer-group [name=id_subdistrict]').val(data.id_subdistrict).prop('disabled', false);
            $('#btn-submit-poktan').text('Update');

            // Cek kesesuaian batas koordinat saat form edit terbuka
            setTimeout(verifyCoordinateBoundary, 250);
        },

        submit: function () {
            const $form = $('#form-add-farmer-group');
            const data = {
                name: $form.find('[name=name]').val(),
                gapoktan: $form.find('[name=gapoktan]').val(),
                subsektor: $form.find('[name=subsektor]').val(),
                address: $form.find('[name=address]').val(),
                coordinate: $form.find('[name=coordinate]').val(),
                id_subdistrict: $form.find('[name=id_subdistrict]').val(),
            };

            if (this.mode === 'add') {
                apiRequest('POST', API_STORE, data, (res) => {
                    if (res.status) {
                        showMessage('success', res.message);
                        $('#add-farmer-group-modal').modal('hide');
                        this.resetForm();
                        reloadPoktan();
                    }
                });
            } else {
                const id = this.current ? this.current.id : null;
                if (!id) return;
                apiRequest('PUT', API_UPDATE + '/' + id, data, (res) => {
                    if (res.status) {
                        showMessage('success', res.message);
                        $('#add-farmer-group-modal').modal('hide');
                        this.resetForm();
                        reloadPoktan();
                    }
                });
            }
        },

        hapusPoktan: function (data) {
            Swal.fire({
                title: `Hapus Poktan "${data.name}"?`,
                text: 'Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Hapus!',
                cancelButtonText: 'Batal',
                customClass: { confirmButton: 'btn btn-primary me-2', cancelButton: 'btn btn-label-secondary' },
                buttonsStyling: false
            }).then((result) => {
                if (result.value) {
                    apiRequest('DELETE', API_DELETE + '/' + data.id, {}, (res) => {
                        if (res.status) {
                            showMessage('success', res.message);
                            reloadPoktan();
                        }
                    });
                }
            });
        }
    };

    $('#add-farmer-group-modal').on('show.bs.modal', function () {
        if (!window.poktanManager.mode || window.poktanManager.mode === 'add') {
            window.poktanManager.resetForm();
        }
    });

    $('#btn-submit-poktan').on('click', function () {
        window.poktanManager.submit();
    });

    // ==================================================
    // 🚀 STARTUP
    // ==================================================
    initFilterDistricts();
    reloadPoktan();
});
</script>
@endpush