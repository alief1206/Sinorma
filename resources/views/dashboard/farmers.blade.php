@extends('dashboard.template')
@section('title', 'Pertanian')
@include('dashboard.js.farmers')

@section('content')
    <div class="main-content-container container-fluid px-4 m-2">
        <!-- Page Header -->
        <div class="page-header row no-gutters py-4">
            <div class="col-12 text-sm-left mb-0">
                <span class="text-uppercase page-subtitle">Dashboard</span>
                <h3 class="page-title">DATA PETANI</h3>
            </div>
        </div>

        <!-- 🆕 TAB NAVIGATION (GAYA MODUL LTT: BESAR, TEBAL & MENCOLOK) -->
        <ul class="nav nav-tabs mb-3" role="tablist" style="border-bottom: 2px solid #e2e8f0;">
            <li class="nav-item">
                <a class="nav-link active font-weight-bold" data-toggle="tab" href="#tab-table" role="tab" style="color: #0d9488; border: none; border-bottom: 3px solid #0d9488; background: transparent; padding: 10px 22px; font-size: 0.95rem;">
                    <i class="fas fa-table mr-1 text-success"></i> 1. Tabel Data Petani
                    <span class="badge badge-success ml-2" style="font-size: 0.72rem;">Database Induk</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link font-weight-bold text-muted" data-toggle="tab" href="#tab-spatial" role="tab" style="border: none; border-bottom: 3px solid transparent; padding: 10px 22px; font-size: 0.95rem;">
                    <i class="fas fa-map-marked-alt mr-1 text-primary"></i> 2. Peta Spasial Desil &amp; Pola Tanam
                    <span class="badge badge-primary ml-2" style="font-size: 0.72rem;">DTSEN &amp; Komoditas</span>
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- ========================================= -->
            <!-- TAB 1: TABEL DATA PETANI                  -->
            <!-- ========================================= -->
            <div class="tab-pane fade show active" id="tab-table" role="tabpanel">
                <div class="row">
                    <div class="col">
                        <div class="card card-small mb-4">
                            <div class="card-header border-bottom text-right">
                                <button type="button" class="btn btn-primary btn-tambah" data-toggle="modal"
                                    data-target="#modalCRUD">
                                    <i class="fas fa-plus"></i> Tambah Data
                                </button>
                                <button type="button" class="btn btn-outline-primary" data-toggle="modal"
                                    data-target="#modalImport">
                                    <i class="fas fa-file-import"></i> Import Data
                                </button>
                                <button type="button" class="btn btn-outline-primary"
                                    onclick="window.location.href='{{ route('auth.datafarmer.export') }}'">
                                    <i class="fas fa-file-export"></i> Export Data
                                </button>
                            </div>
                            <div class="card-body p-3 text-center table-responsive table-main">
                                <table class="table table-striped" id="table-1">
                                    <thead>
                                        <tr>
                                            <th class="text-center">No</th>
                                            <th>Kecamatan</th>
                                            <th>Desa</th>
                                            <th>Kelompok Tani</th>
                                            <th>Nama Petani</th>
                                            <th>NIK</th>
                                            <th class="text-center">Desil</th>
                                            <th>Alamat</th>
                                            <th>Subsektor</th>
                                            <th class="text-center">Luas (Ha)</th>
                                            <th>Komoditas MT1</th>
                                            <th>Komoditas MT2</th>
                                            <th>Komoditas MT3</th>
                                            <th class="text-center">#</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($farmers as $farmer)
                                            <tr>
                                                <td class="text-center">{{ $loop->iteration }}.</td>
                                                <td>{{ $farmer->subdistrict->district->name ?? '-' }}</td>
                                                <td>{{ $farmer->subdistrict->name ?? '-' }}</td>
                                                <td>{{ $farmer->farmer_group ?? '-' }}</td>
                                                <td>{{ $farmer->name }}</td>
                                                <td>{{ $farmer->nik }}</td>
                                                <td class="text-center"><strong>{{ $farmer->desil ?? '-' }}</strong></td>
                                                <td>{{ $farmer->address }}</td>
                                                <td>{{ $farmer->subsektor ?? '-' }}</td>
                                                <td class="text-center">{{ number_format((float)$farmer->land_area, 2, ',', '.') }}</td>
                                                <td>{{ $farmer->komoditas_mt1 ?? '-' }}</td>
                                                <td>{{ $farmer->komoditas_mt2 ?? '-' }}</td>
                                                <td>{{ $farmer->komoditas_mt3 ?? '-' }}</td>
                                                <td class="text-center">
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
                        <div class="card card-small h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Total Petani</div>
                                <div id="fs-total-petani" class="h3 font-weight-bold mb-0">0</div>
                                <div class="small">Rata-rata Desil: <strong id="fs-avg-desil">-</strong></div>
                                <div class="small text-danger">Rentan (Desil 1–3): <strong id="fs-pct-rentan">-</strong></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                        <div class="card card-small h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Komoditas Dominan MT1</div>
                                <div id="fs-dominant-mt1" class="h4 font-weight-bold mb-0">-</div>
                                <div class="small text-muted">Musim Tanam 1</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                        <div class="card card-small h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Komoditas Dominan MT2</div>
                                <div id="fs-dominant-mt2" class="h4 font-weight-bold mb-0">-</div>
                                <div class="small text-muted">Musim Tanam 2</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6 col-sm-6 mb-3">
                        <div class="card card-small h-100">
                            <div class="card-body p-3">
                                <div class="text-muted small text-uppercase">Komoditas Dominan MT3</div>
                                <div id="fs-dominant-mt3" class="h4 font-weight-bold mb-0">-</div>
                                <div class="small text-muted">Musim Tanam 3</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FILTER DINAMIS -->
                <div class="card card-small mb-3">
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
                <div class="card card-small mb-3">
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