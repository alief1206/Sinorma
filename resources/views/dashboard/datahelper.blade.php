@extends('dashboard.template')

@section('title', 'Data Bantuan')

@push('styles')
<style>
    .card-table-clean {
        background: #ffffff;
        border-radius: 16px;
        border: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
    }
    .table-farmers-clean thead th {
        background-color: #f1f5f9 !important;
        color: #1e293b !important;
        font-weight: 700 !important;
        font-size: 0.78rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.6px !important;
        padding: 12px 14px !important;
        border-bottom: 2px solid #cbd5e1 !important;
        vertical-align: middle !important;
    }
    .table-farmers-clean tbody td {
        padding: 12px 14px !important;
        vertical-align: middle !important;
        font-size: 0.85rem !important;
        border-top: 1px solid #f1f5f9 !important;
        color: #334155;
    }
    .table-farmers-clean tbody tr:hover {
        background-color: #f8fafc !important;
    }
    div.dataTables_wrapper div.dataTables_processing {
        background: rgba(255, 255, 255, 0.92) !important;
        border-radius: 12px !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08) !important;
        border: 1px solid #e2e8f0 !important;
        padding: 12px 24px !important;
        z-index: 99 !important;
    }
    .dataTables_scrollHeadInner, .dataTables_scrollHeadInner table {
        width: 100% !important;
    }
</style>
@endpush

@push('script')
    @include('dashboard.js.datahelper')
@endpush

@section('content')

    <div class="main-content-container container-fluid px-4 py-3">
        <!-- Page Header & Action Buttons -->
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
            <div>
                <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
                <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">DATA BANTUAN</h3>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mt-md-0">
                <button type="button" class="btn btn-action-green btn-tambah mr-2" data-toggle="modal" data-target="#modalCRUD">
                    <i class="fas fa-plus mr-1.5"></i> Tambah Data
                </button>
                <button type="button" class="btn btn-action-green mr-2" data-toggle="modal" data-target="#modalImport">
                    <i class="fas fa-file-import mr-1.5"></i> Import Data
                </button>
                <button type="button" class="btn btn-action-green" onclick="window.location.href='{{ route('auth.datahelper.export') }}'">
                    <i class="fas fa-file-export mr-1.5"></i> Export Data
                </button>
            </div>
        </div>

        <!-- HERO METRIC CARDS -->
        @if(isset($stats))
            @include('dashboard.partials.hero_metric_cards', [
                'cards' => [
                    [
                        'title' => 'Total Realisasi Bantuan',
                        'value' => number_format($stats['total'] ?? 0, 0, ',', '.'),
                        'icon'  => 'fas fa-hand-holding-heart',
                        'bg'    => '#ecfdf5',
                        'color' => '#059669',
                    ],
                    [
                        'title' => 'Validasi GPS Titik Lahan',
                        'value' => number_format($stats['berkoordinat'] ?? 0, 0, ',', '.'),
                        'icon'  => 'fas fa-map-marker-alt',
                        'bg'    => '#f0fdfa',
                        'color' => '#0d9488',
                    ],
                    [
                        'title' => 'Foto Dokumentasi',
                        'value' => number_format($stats['bergambar'] ?? 0, 0, ',', '.'),
                        'icon'  => 'fas fa-camera',
                        'bg'    => '#fffbeb',
                        'color' => '#d97706',
                    ],
                    [
                        'title' => 'Ragam Program Bantuan',
                        'value' => number_format($stats['programs'] ?? 0, 0, ',', '.'),
                        'icon'  => 'fas fa-boxes',
                        'bg'    => '#eff6ff',
                        'color' => '#2563eb',
                    ],
                ],
            ])
        @endif

        <div class="row">

            <div class="col-12">
                <div class="card card-table-clean mb-4">


                    <!-- Filter Section (Clean Modern Styling) -->
                    <div class="card-header border-bottom bg-white py-3">
                        <div class="row align-items-end">
                            @if($user->role === '1')
                                <div class="col-md-2 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-marker-alt text-teal mr-1" style="color: #0d9488;"></i> Kecamatan
                                    </label>
                                    <select id="filter-district" class="form-control filter-multi" multiple="multiple" data-placeholder="Pilih Kecamatan (Bisa > 1)...">
                                    </select>
                                </div>
                                <div class="col-md-2 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-pin text-teal mr-1" style="color: #0d9488;"></i> Desa
                                    </label>
                                    <select id="filter-subdistrict" class="form-control filter-multi" multiple="multiple" data-placeholder="Pilih Desa...">
                                    </select>
                                </div>
                            @elseif($user->role === '2')
                                <div class="col-md-2 mb-2">
                                    <label class="filter-label-clean">
                                        <i class="fas fa-map-pin text-teal mr-1" style="color: #0d9488;"></i> Desa
                                    </label>
                                    <select id="filter-subdistrict2" class="form-control filter-multi" multiple="multiple" data-placeholder="Pilih Desa...">
                                    </select>
                                </div>
                            @endif

                            <div class="col-md-2 mb-2">
                                <label class="filter-label-clean">
                                    <i class="fas fa-users text-teal mr-1" style="color: #0d9488;"></i> Kelompok Tani
                                </label>
                                <select id="filter-farmer-group" class="form-control filter-multi" multiple="multiple" data-placeholder="Pilih Poktan...">
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="filter-label-clean">
                                    <i class="fas fa-calendar text-teal mr-1" style="color: #0d9488;"></i> Tahun
                                </label>
                                <select id="filter-year" class="form-control filter-multi" multiple="multiple" data-placeholder="Pilih Tahun...">
                                </select>
                            </div>
                            <div class="col-md-2 mb-2">
                                <label class="filter-label-clean">
                                    <i class="fas fa-th-large text-teal mr-1" style="color: #0d9488;"></i> Program
                                </label>
                                <select id="filter-program" class="form-control filter-multi" multiple="multiple" data-placeholder="Pilih Program...">
                                </select>
                            </div>
                            <div class="col-md-2 mb-2 d-flex align-items-end">
                                <button type="button" class="btn btn-outline-secondary btn-block" id="btn-reset-filter" style="height: 38px; border-radius: 8px; font-size: 12.5px; font-weight: 600;">
                                    <i class="fas fa-undo mr-1"></i> Reset Filter
                                </button>
                            </div>
                        </div>
                    </div>


                    <!-- Table Data dengan Horizontal Scrollbar Mulus -->
                    <div class="card-body p-3 table-responsive table-responsive-modern table-main">
                        <table class="table table-farmers-clean text-left" id="table-1" style="width: 100%; white-space: nowrap;">
                            <thead>
                                <tr>
                                    <th class="text-center col-no" style="width: 45px;">No</th>

                                    <th>Kecamatan</th>
                                    <th>Desa</th>
                                    <th>Nama Petani</th>
                                    <th>NIK</th>
                                    <th>Kelompok Tani</th>
                                    <th>Program</th>
                                    <th>Bantuan yg Diterima</th>
                                    <th>Tahun</th>
                                    <th>Status</th>
                                    <th>Koordinat</th>
                                    <th>Foto Kegiatan</th>

                                    <th class="text-center col-action" style="width: 90px;">Aksi</th>

                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal CRUD (Tambah / Edit) -->
    <div class="modal fade" id="modalCRUD" tabindex="-1" role="dialog" aria-labelledby="modalCRUDLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCRUDLabel">Kelola Data Bantuan <span class="nama"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form class="needs-validation" novalidate="" enctype="multipart/form-data" action="javascript:void(0);" onsubmit="event.preventDefault();">
                        
                        <!-- KECAMATAN: PRIMARY FILTER -->
                        <div class="mb-3">
                            <label for="inputDistrict" class="form-label">
                                Kecamatan <span class="text-danger">*</span>
                                <span class="lock-indicator" id="lock-district-indicator" style="display:none;">
                                    <i class="fas fa-lock text-success"></i> <small class="text-success">Terkunci</small>
                                </span>
                            </label>
                            <select class="form-control" id="inputDistrict" name="district_id" style="width: 100%" required>
                                <option value="" disabled selected>-- Pilih Kecamatan untuk mulai --</option>
                            </select>
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle"></i> Wajib dipilih untuk membatasi pencarian petani.
                            </small>
                        </div>

                        <!-- DESA: SECONDARY FILTER -->
                        <div class="mb-3">
                            <label for="inputSubdistrict" class="form-label">
                                Desa 
                                <span class="lock-indicator" id="lock-subdistrict-indicator" style="display:none;">
                                    <i class="fas fa-lock text-success"></i> <small class="text-success">Terkunci</small>
                                </span>
                            </label>
                            <select class="form-control" id="inputSubdistrict" name="subdistrict_id" style="width: 100%" disabled>
                                <option value="" disabled selected>-- Desa otomatis ter-load setelah kecamatan --</option>
                            </select>
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle"></i> Opsional. Lebih spesifik dari Kecamatan.
                            </small>
                        </div>

                        <!-- INPUT PENCARIAN PETANI -->
                        <div class="mb-3">
                            <label for="inputFarmerSearch" class="form-label">
                                Cari Petani <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="text" id="inputFarmerSearch" class="form-control" 
                                       placeholder="Ketik ≥ 4 huruf nama/NIK/poktan..." autocomplete="off"
                                       disabled>
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="btn-clear-farmer-search" disabled>
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                            <small id="inputFarmerSearchInfo" class="form-text text-muted">
                                <i class="fas fa-lock"></i> Pilih <strong>Kecamatan</strong> terlebih dahulu untuk mulai mencari.
                            </small>
                        </div>

                        <!-- DROPDOWN PILIH PETANI -->
                        <div class="mb-3">
                            <label for="inputFarmer" class="form-label">Pilih Petani</label>
                            <select id="inputFarmer" name="farmer_id" placeholder="Pilih dari daftar..." disabled></select>
                            <small class="form-text text-muted" id="inputFarmerHint">
                                <i class="fas fa-info-circle"></i> Akan tersedia setelah Kecamatan dipilih.
                            </small>
                        </div>

                        <!-- INFO KELOMPOK TANI -->
                        <div class="mb-3" id="info-kelompok-tani-wrapper" style="display: none;">
                            <label class="form-label text-muted mb-1">Kelompok Tani Petani</label>
                            <div class="alert alert-info py-2 px-3 mb-1" id="info-kelompok-tani">
                                <i class="fas fa-users"></i> <span id="info-kelompok-tani-text">-</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="inputProgram" class="form-label">Program</label>
                            <select class="form-control" id="inputProgram" name="program_id" required style="width: 100%">
                                <option value="" disabled selected>Pilih Program</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="inputSatuan" class="form-label">Bantuan yg Diterima</label>
                            <input type="text" class="form-control" id="inputSatuan" name="unit" placeholder="Masukkan jumlah/jenis bantuan" required>
                        </div>

                        <div class="mb-3">
                            <label for="inputTahun" class="form-label">Tahun</label>
                            <input type="number" class="form-control" id="inputTahun" name="year" placeholder="Masukkan Tahun" min="1900" max="2100" required>
                        </div>

                        <div class="mb-3">
                            <label for="inputStatus" class="form-label">Status</label>
                            <select class="form-control" id="inputStatus" name="status" required>
                                <option value="" disabled selected>Pilih Status</option>
                            </select>
                        </div>

                        <!-- DROPDOWN SATUAN LENGKAP -->
                        <div class="mb-3">
                            <label for="inputsatuan" class="form-label">Satuan</label>
                            <select class="form-control" id="inputsatuan" name="satuan" required>
                                <option value="" disabled selected>Pilih Satuan</option>
                                <option value="Unit">Unit</option>
                                <option value="Ha">Ha (Hektar)</option>
                                <option value="m²">M² (Meter Persegi)</option>
                                <option value="Ekor">Ekor</option>
                                <option value="Bungkus">Bungkus</option>
                                <option value="Ton">Ton</option>
                                <option value="Kwintal">Kwintal</option>
                                <option value="Kg">Kg</option>
                                <option value="Liter">Liter</option>
                                <option value="Gram">Gram</option>
                                <option value="Meter">Meter</option>
                                <option value="Rumpun">Rumpun</option>
                                <option value="Pohon">Pohon</option>
                                <option value="Batang">Batang</option>
                                <option value="Biji">Biji</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>

                        <!-- 🆕 INPUT KOORDINAT PINTAR + REALTIME SPATIAL BOUNDARY VALIDATION -->
                        <div class="mb-3">
                            <label for="inputKoordinat" class="form-label font-weight-bold">
                                Titik Koordinat <span class="text-muted small font-weight-normal">(opsional &mdash; dukung LatLng, DMS, UTM, Shareloc WA)</span>
                            </label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="inputKoordinat" name="koordinat" 
                                       placeholder="Contoh: -8.428564, 114.230966 atau tempel link Shareloc WA"
                                       autocorrect="off" autocapitalize="none" spellcheck="false"
                                       title='Masukkan Lat, Lng, DMS, UTM, atau link Google Maps / Shareloc WA. Boleh dikosongi jika tidak ada koordinat presisi.'>
                                <div class="input-group-append" id="bantuan-coord-status-addon" style="display: none;">
                                    <span class="input-group-text bg-white" id="bantuan-coord-status-icon"></span>
                                </div>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-success font-weight-bold" id="btn-bantuan-gps" title="Ambil Lokasi GPS Saya">
                                        <i class="fas fa-crosshairs"></i> GPS
                                    </button>
                                </div>
                            </div>
                            <div id="bantuan-coord-feedback" class="mt-1" style="display: none; font-size: 12px; font-weight: 500;"></div>
                            <small class="form-text text-muted" id="koordinat-hint">
                                <i class="fas fa-info-circle"></i> Opsional. Jika dikosongkan, peta otomatis pakai titik desa.
                            </small>
                            <small id="koordinat-feedback" class="form-text" style="display: none;"></small>
                            <div id="bantuanCoordHelperContainer"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-weight-bold">Foto Kegiatan / Dokumentasi Bantuan</label>
                            <input type="file" class="scw-visually-hidden" tabindex="-1" id="inputKegiatan" name="picture" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp">
                            <div id="bantuanPhotoHelperContainer"></div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-close-modal" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary btn-tambah-data">Tambah</button>
                            <button type="button" class="btn btn-primary btn-ubah-data">Ubah</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Import Data -->
    <div class="modal fade" id="modalImport" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload File Excel Data Bantuan</h5>
                    <button class="close" type="button" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="p-3">
                    <form action="javascript:void(0);" onsubmit="event.preventDefault();">
                        <div id="file--upload" class="w-100 mb-3"></div>
                        <a href="/template/template.xlsx" class="btn btn-info text-white mb-3" download>
                            <i class="fas fa-file-download"></i> Template Excel
                        </a>
                        
                        <div class="modal-footer">
                            <button class="btn btn-secondary btn-close-modal" type="button" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
                            <button class="btn btn-success text-white" type="submit">Upload</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection