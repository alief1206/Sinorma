@extends('dashboard.template')

@section('title', 'Laporan Pemanfaatan Alsintan')

@push('styles')
<style>
    /* ════════════════════════════════════════════════════
       PENYESUAIAN MODAL AGAR DAPAT DI-SCROLL LANCAR & TIDAK TERPOTONG
       ════════════════════════════════════════════════════ */
    #modalAlsintanForm .modal-dialog-scrollable,
    #modalDetailAlsintan .modal-dialog-scrollable {
        max-height: calc(100vh - 30px);
        margin-top: 15px;
        margin-bottom: 15px;
    }
    #modalAlsintanForm .modal-dialog-scrollable .modal-content,
    #modalDetailAlsintan .modal-dialog-scrollable .modal-content {
        max-height: calc(100vh - 30px);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    #modalAlsintanForm .modal-body,
    #modalDetailAlsintan .modal-body {
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch;
        flex: 1 1 auto;
        min-height: 0;
        max-height: calc(100vh - 180px) !important;
    }
    #modalAlsintanForm .modal-header,
    #modalAlsintanForm .modal-footer,
    #modalDetailAlsintan .modal-header,
    #modalDetailAlsintan .modal-footer {
        flex-shrink: 0;
    }
</style>
@endpush

@push('script')
    <script src="https://cdn.jsdelivr.net/npm/exif-js"></script>
    @include('dashboard.js.alsintan')
@endpush

@section('content')
<div class="main-content-container container-fluid px-4 py-3">
    <!-- Page Header & Actions -->
    <div class="page-header row no-gutters py-3 align-items-center border-bottom mb-3">
        <div class="col-12 col-md-6 mb-2 mb-md-0">
            <span class="text-uppercase page-subtitle text-muted font-weight-bold">Dashboard Admin</span>
            <h4 class="page-title font-weight-bold text-dark m-0">LAPORAN PEMANFAATAN ALSINTAN</h4>
        </div>
        <div class="col-12 col-md-6 text-md-right">
            <button type="button" class="btn btn-primary shadow-sm mr-1 mb-1" id="btn-add-modal">
                <i class="fas fa-plus-circle mr-1"></i> Tambah Data Manual
            </button>
            <button type="button" class="btn btn-outline-info shadow-sm mr-1 mb-1 btn-salin-link" id="btn-copy-public-link" data-toggle="tooltip" title="Salin link form publik untuk dibagikan ke Poktan/PPL">
                <i class="fas fa-share-alt mr-1"></i> Salin Link Form Publik
            </button>
            <button type="button" class="btn btn-outline-success shadow-sm mb-1" id="btn-export-excel">
                <i class="fas fa-file-excel mr-1"></i> Export Data
            </button>
        </div>
    </div>

    <!-- Filter Bar Card (Clean Modern Filter) -->
    <div class="card card-filter-modern mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="m-0 font-weight-bold text-dark">
                <i class="fas fa-filter mr-1 text-primary"></i> Filter Data Laporan
            </h6>
        </div>
        <div class="card-body py-3">
            <div class="row align-items-end">
                <div class="col-12 col-sm-6 col-md-3 mb-2">
                    <label class="filter-label-clean">
                        <i class="fas fa-map-marker-alt text-teal mr-1" style="color: #0d9488;"></i> Kecamatan
                    </label>
                    <select id="filter-kecamatan" class="form-control select2-filter" multiple="multiple" style="width: 100%;">
                        @foreach ($districts as $d)
                            <option value="{{ $d->name }}" data-id="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 mb-2">
                    <label class="filter-label-clean">
                        <i class="fas fa-map-pin text-teal mr-1" style="color: #0d9488;"></i> Desa
                    </label>
                    <select id="filter-desa" class="form-control select2-filter" multiple="multiple" style="width: 100%;">
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2 mb-2">
                    <label class="filter-label-clean">
                        <i class="fas fa-tools text-teal mr-1" style="color: #0d9488;"></i> Kondisi Unit
                    </label>
                    <select id="filter-kondisi" class="form-control select2-filter" style="width: 100%;">
                        <option value="">Semua Kondisi</option>
                        <option value="Baik">Baik</option>
                        <option value="Rusak Ringan">Rusak Ringan</option>
                        <option value="Rusak Berat">Rusak Berat</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2 mb-2">
                    <label class="filter-label-clean">
                        <i class="fas fa-check-circle text-teal mr-1" style="color: #0d9488;"></i> Status Verifikasi
                    </label>
                    <select id="filter-status" class="form-control select2-filter" style="width: 100%;">
                        <option value="">Semua Status</option>
                        <option value="Terverifikasi">Terverifikasi</option>
                        <option value="Pending">Pending</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-1 mb-2">
                    <label class="filter-label-clean">
                        <i class="fas fa-calendar text-teal mr-1" style="color: #0d9488;"></i> Tahun
                    </label>
                    <select id="filter-tahun" class="form-control select2-filter" style="width: 100%;">
                        <option value="">Semua</option>
                        @php
                            $currentYear = (int) date('Y');
                        @endphp
                        @for ($y = $currentYear; $y >= $currentYear - 5; $y--)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-1 mb-2">
                    <button type="button" class="btn btn-outline-secondary btn-block shadow-sm" id="btn-reset-filter" title="Reset Filter" style="height: 38px; border-radius: 8px;">
                        <i class="fas fa-undo"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card-modern mb-4">
        <div class="card-body p-3">
            <div class="table-responsive">
                <table id="table-alsintan" class="table table-hover table-striped table-bordered w-100" style="font-size: 0.9rem;">
                    <thead class="bg-light text-dark text-center font-weight-bold">
                        <tr>
                            <th style="width: 4%;">No</th>
                            <th style="width: 9%;">Tgl Lapor</th>
                            <th style="width: 13%;">Kecamatan & Desa</th>
                            <th style="width: 14%;">Kelompok Tani</th>
                            <th style="width: 14%;">Jenis Alsintan</th>
                            <th style="width: 8%;">Luas (Ha)</th>
                            <th style="width: 10%;">Kondisi Unit</th>
                            <th style="width: 10%;">Biaya Sewa</th>
                            <th style="width: 6%;">Foto</th>
                            <th style="width: 9%;">Status</th>
                            <th style="width: 7%;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL FORM TAMBAH / EDIT LAPORAN ALSINTAN               -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAlsintanForm" tabindex="-1" role="dialog" aria-labelledby="modalAlsintanTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form id="form-alsintan" class="modal-content border-0 shadow-lg" enctype="multipart/form-data">
            @csrf
            <input type="hidden" id="alsintan_id" name="id">
            <input type="hidden" id="form_method" value="POST">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold text-white" id="modalAlsintanTitle">
                    <i class="fas fa-edit mr-2"></i> Tambah Data Laporan Alsintan
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body px-4 py-3">
                    <!-- Alert Error Box -->
                    <div class="alert alert-danger d-none" id="form-error-alert"></div>

                    <!-- Bagian 1: Identitas Unit & Wilayah -->
                    <div class="border-bottom pb-2 mb-3">
                        <span class="badge badge-primary px-2 py-1 mb-1">Bagian 1</span>
                        <h6 class="font-weight-bold text-dark m-0">Identitas Unit & Wilayah Penggunaan</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">Nama / Jenis Alsintan <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="alsintan_name" name="alsintan_name" placeholder="Contoh: Traktor Roda 4, Pompa Air 3 Dim, Combine Harvester" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">Kelompok Tani (Poktan) Penerima/Pengelola <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="kelompok_tani" name="kelompok_tani" placeholder="Nama Poktan / Gapoktan" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">Kecamatan <span class="text-danger">*</span></label>
                            <select class="form-control select2-modal" id="kecamatan" name="kecamatan" style="width: 100%;" required>
                                <option value="">-- Pilih Kecamatan --</option>
                                @foreach ($districts as $d)
                                    <option value="{{ $d->name }}" data-id="{{ $d->id }}">{{ $d->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">Desa <span class="text-danger">*</span></label>
                            <select class="form-control select2-modal" id="desa" name="desa" style="width: 100%;" required>
                                <option value="">-- Pilih Desa --</option>
                            </select>
                        </div>
                    </div>

                    <!-- Bagian 2: Parameter Pemanfaatan (Form DITA Kementan) -->
                    <div class="border-bottom pb-2 my-3">
                        <span class="badge badge-primary px-2 py-1 mb-1">Bagian 2</span>
                        <h6 class="font-weight-bold text-dark m-0">Parameter Pemanfaatan (Standar DITA Kementan)</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small text-dark">Tanggal Mulai Digunakan <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="start_date" name="start_date" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small text-dark">Tanggal Akhir Digunakan <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="end_date" name="end_date" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small text-dark">Tanggal Kirim Laporan <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="report_date" name="report_date" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small text-dark">Total Area Dikerjakan (Ha) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="total_area" name="total_area" placeholder="Contoh: 2.5" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small text-dark">Kondisi Fisik Unit <span class="text-danger">*</span></label>
                            <select class="form-control" id="condition" name="condition" required>
                                <option value="Baik">Baik</option>
                                <option value="Rusak Ringan">Rusak Ringan</option>
                                <option value="Rusak Berat">Rusak Berat</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small text-dark">Biaya Peminjaman / Sewa (Rp/Ha)</label>
                            <input type="number" step="1000" min="0" class="form-control" id="rental_fee" name="rental_fee" placeholder="Contoh: 150000">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">Perawatan yang Telah Dilakukan <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="maintenance_done" name="maintenance_done" rows="3" placeholder="Contoh: Penggantian oli mesin, servis berkala, pembersihan filter" required></textarea>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">Pengguna dan Lokasi Kerja Unit <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="user_and_location" name="user_and_location" rows="3" placeholder="Contoh: Bpk. Slamet, Blok Sawah Barat RT 02 RW 01" required></textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small text-dark">Keterangan Tambahan (Opsional)</label>
                        <textarea class="form-control" id="description" name="description" rows="2" placeholder="Catatan tambahan bila ada"></textarea>
                    </div>

                    <!-- Bagian 3: Validasi Fisik & Verifikasi -->
                    <div class="border-bottom pb-2 my-3">
                        <span class="badge badge-primary px-2 py-1 mb-1">Bagian 3</span>
                        <h6 class="font-weight-bold text-dark m-0">Dokumentasi Foto, Geotagging & Status Verifikasi</h6>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">
                                Titik Koordinat GPS (Latitude, Longitude)
                            </label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="coordinate" name="coordinate" placeholder="Contoh: -8.3054, 114.2921">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="btn-get-current-loc" title="Ambil Lokasi Saat Ini">
                                        <i class="fas fa-crosshairs"></i> GPS
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted">Klik tombol GPS untuk mengambil koordinat otomatis dari perangkat.</small>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small text-dark">Status Verifikasi <span class="text-danger">*</span></label>
                            <select class="form-control" id="status_verifikasi" name="status_verifikasi" required>
                                <option value="Terverifikasi">Terverifikasi</option>
                                <option value="Pending">Pending</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small text-dark">Foto Bukti Fisik / Kegiatan Alsintan</label>
                        <div class="d-flex flex-wrap align-items-center mb-2">
                            <button type="button" class="btn btn-sm btn-outline-success font-weight-bold mr-2 mb-1" id="btn-modal-camera">
                                <i class="fas fa-camera mr-1"></i> Ambil Foto Kamera Langsung
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary font-weight-bold mb-1" id="btn-modal-gallery">
                                <i class="fas fa-images mr-1"></i> Pilih dari File / Galeri
                            </button>
                        </div>
                        <input type="file" id="modal_camera_direct" accept="image/*" capture="environment" class="d-none">
                        <input type="file" id="modal_gallery_direct" accept="image/*" class="d-none">
                        <input type="file" class="d-none" id="evidence_photo" name="evidence_photo" accept="image/jpeg,image/png,image/jpg,image/webp">
                        <small class="text-muted d-block">Format: JPG, PNG, WEBP. Maks 5MB. Ambil foto kamera langsung otomatis merekam koordinat GPS perangkat.</small>
                        
                        <!-- Container Preview -->
                        <div id="preview-photo-container" class="mt-2 d-none">
                            <div class="d-flex align-items-center justify-content-between p-1 bg-light rounded border mb-1">
                                <span class="small font-weight-bold text-success">
                                    <i class="fas fa-check-circle mr-1"></i> Foto Terpilih
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="btn-hapus-foto-modal" title="Hapus Foto">
                                    <i class="fas fa-trash-alt mr-1"></i> Hapus
                                </button>
                            </div>
                            <img id="preview-photo-img" src="" class="img-thumbnail" style="max-height: 180px; object-fit: contain;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="btn-submit-form">
                        <i class="fas fa-save mr-1"></i> Simpan Data
                    </button>
                </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL DETAIL LAPORAN ALSINTAN                           -->
<!-- ======================================================== -->
<div class="modal fade" id="modalDetailAlsintan" tabindex="-1" role="dialog" aria-labelledby="modalDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title font-weight-bold text-white" id="modalDetailTitle">
                    <i class="fas fa-info-circle mr-2 text-info"></i> Detail Laporan Pemanfaatan Alsintan
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-3">
                    <div class="col-md-8">
                        <h4 class="font-weight-bold text-primary mb-1" id="detail-alsintan-name">-</h4>
                        <div class="text-muted mb-2">
                            <i class="fas fa-users mr-1"></i> Poktan: <span class="font-weight-bold text-dark" id="detail-poktan">-</span>
                        </div>
                        <div class="text-muted">
                            <i class="fas fa-map-marker-alt mr-1 text-danger"></i> Lokasi: <span id="detail-lokasi">-</span>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-right mt-2 mt-md-0">
                        <div id="detail-status-badge" class="mb-1"></div>
                        <div id="detail-condition-badge"></div>
                    </div>
                </div>

                <div class="card card-small bg-light border-0 mb-3">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-sm-4 mb-2 mb-sm-0">
                                <span class="text-muted small d-block">Tanggal Laporan</span>
                                <strong id="detail-report-date">-</strong>
                            </div>
                            <div class="col-sm-4 mb-2 mb-sm-0">
                                <span class="text-muted small d-block">Periode Penggunaan</span>
                                <strong id="detail-period">-</strong>
                            </div>
                            <div class="col-sm-4">
                                <span class="text-muted small d-block">Luas Garapan & Biaya</span>
                                <strong id="detail-area-fee">-</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <h6 class="font-weight-bold text-dark border-bottom pb-1">
                            <i class="fas fa-tools mr-1 text-warning"></i> Perawatan Dilakukan
                        </h6>
                        <p class="text-secondary small mb-0" id="detail-maintenance">-</p>
                    </div>
                    <div class="col-md-6 mb-2">
                        <h6 class="font-weight-bold text-dark border-bottom pb-1">
                            <i class="fas fa-user-check mr-1 text-success"></i> Pengguna & Lokasi Kerja
                        </h6>
                        <p class="text-secondary small mb-0" id="detail-user-location">-</p>
                    </div>
                </div>

                <div class="mb-3">
                    <h6 class="font-weight-bold text-dark border-bottom pb-1">
                        <i class="fas fa-sticky-note mr-1 text-info"></i> Keterangan Tambahan
                    </h6>
                    <p class="text-secondary small mb-0" id="detail-description">-</p>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <h6 class="font-weight-bold text-dark border-bottom pb-1">
                            <i class="fas fa-map-pin mr-1 text-danger"></i> Titik Koordinat GPS
                        </h6>
                        <div class="d-flex align-items-center">
                            <span id="detail-coordinate" class="font-weight-bold text-dark mr-2">-</span>
                            <a id="detail-maps-link" href="#" target="_blank" class="btn btn-sm btn-outline-primary d-none">
                                <i class="fas fa-external-link-alt mr-1"></i> Buka Google Maps
                            </a>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h6 class="font-weight-bold text-dark border-bottom pb-1">
                            <i class="fas fa-camera mr-1 text-primary"></i> Foto Dokumentasi Fisik
                        </h6>
                        <div id="detail-photo-wrapper">
                            <span class="text-muted small">Tidak ada foto</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
