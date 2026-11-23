@extends('dashboard.template')

@section('title', 'Program')

@push('style')
<style>
    .hero-metric-card {
        background: #ffffff;
        border-radius: 16px;
        padding: 1.15rem 1.25rem;
        border: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .hero-metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
    }
    .hero-metric-card .metric-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    .hero-metric-card .metric-value {
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.1;
        color: #0f172a;
    }
    .hero-metric-card .metric-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin-top: 3px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .quick-pill {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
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
</style>
@endpush

@push('script')
    @include('dashboard.js.programs')
@endpush

@section('content')
    <div class="main-content-container container-fluid px-4 py-3">
        <!-- Page Header & Action Buttons -->
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
            <div>
                <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
                <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">DATA PROGRAM BANTUAN</h3>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mt-md-0">
                <button type="button" class="btn btn-action-green btn-tambah" data-toggle="modal" data-target="#modalCRUD">
                    <i class="fas fa-plus mr-1.5"></i> Tambah Program
                </button>
            </div>
        </div>

        <!-- HERO METRIC CARDS -->
        @if(isset($stats))
        <div class="row mb-4">
            <div class="col-6 col-lg-3 mb-3 mb-lg-0">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(5, 150, 105, 0.1); color: #059669;">
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</div>
                        <div class="metric-label">Total Program</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3 mb-3 mb-lg-0">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['realisasi'] ?? 0, 0, ',', '.') }}</div>
                        <div class="metric-label">Realisasi / Penyaluran</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(245, 158, 11, 0.1); color: #d97706;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['usulan'] ?? 0, 0, ',', '.') }}</div>
                        <div class="metric-label">Tahap Usulan</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="hero-metric-card">
                    <div class="metric-icon" style="background: rgba(59, 130, 246, 0.1); color: #2563eb;">
                        <i class="fas fa-thumbs-up"></i>
                    </div>
                    <div>
                        <div class="metric-value">{{ number_format($stats['disetujui'] ?? 0, 0, ',', '.') }}</div>
                        <div class="metric-label">Disetujui</div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <div class="row">
            <div class="col-12">
                <div class="card card-table-clean mb-4">
                    <!-- Filter Cepat Bar (Tahun & Status) -->
                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2" style="background: #ffffff; border-color: #f1f5f9 !important;">
                        <div class="d-flex align-items-center flex-wrap gap-1">
                            <span class="mr-2 font-weight-bold" style="font-size: 12px; color: #64748b;"><i class="fas fa-calendar mr-1"></i> Filter Tahun:</span>
                            <button type="button" class="quick-pill active" data-filter="all">Semua Tahun</button>
                            @for($y = 2026; $y >= 2020; $y--)
                                <button type="button" class="quick-pill" data-filter="{{ $y }}">{{ $y }}</button>
                            @endfor
                            <span class="ml-3 mr-2 font-weight-bold" style="font-size: 12px; color: #64748b;"><i class="fas fa-tag mr-1"></i> Status:</span>
                            <button type="button" class="quick-pill" data-filter="Realisasi">Realisasi</button>
                            <button type="button" class="quick-pill" data-filter="Usulan">Usulan</button>
                            <button type="button" class="quick-pill" data-filter="Disetujui">Disetujui</button>
                        </div>
                    </div>
                    <div class="card-body p-3 table-responsive table-responsive-modern table-main">
                        <table class="table table-farmers-clean" id="table-1" style="width: 100%; white-space: nowrap;">
                            <thead>
                                <tr>
                                    <th class="text-center col-no" style="width: 45px;">No</th>
                                    <th>Nama Program</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Tahun</th>
                                    <th class="text-center">Warna</th>
                                    <th>Keterangan</th>
                                    <th class="text-center col-action" style="width: 90px;">#</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal CRUD (Tambah / Edit Program) -->
    <div class="modal fade" id="modalCRUD" tabindex="-1" role="dialog" aria-labelledby="modalCRUDLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalCRUDLabel">Kelola Data Program <span class="nama"></span></h5>
                    <button type="button" class="close" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form class="needs-validation" novalidate="">
                    <div class="modal-body">
                        <div class="form-group row mb-3">
                            <label for="name" class="col-sm-3 col-form-label">Nama</label>
                            <div class="col-sm-9">
                                <input type="text" id="name" name="name" class="form-control" placeholder="Masukkan Nama Program" required>
                                <div class="invalid-feedback">Nama program wajib diisi.</div>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="status" class="col-sm-3 col-form-label">Status</label>
                            <div class="col-sm-9">
                                <select id="status" name="status[]" class="form-control" multiple required>
                                    <option value="" disabled hidden>Pilih Status</option>
                                    <option value="Usulan">Usulan</option>
                                    <option value="Verifikasi">Verifikasi</option>
                                    <option value="Disetujui">Disetujui</option>
                                    <option value="Penyaluran">Penyaluran</option>
                                    <option value="Selesai">Selesai</option>
                                    <option value="Ditolak">Ditolak</option>
                                    <option value="Dalam Proses">Dalam Proses</option>
                                    <option value="Dibatalkan">Dibatalkan</option>
                                    <option value="Realisasi">Realisasi</option>
                                    <option value="Monitoring">Monitoring</option>
                                </select>
                                <div class="invalid-feedback">Pilih minimal satu status.</div>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="color" class="col-sm-3 col-form-label">Warna</label>
                            <div class="col-sm-9">
                                <div class="d-flex align-items-center">
                                    <input type="color" id="color" name="color" value="#000000"
                                           style="width: 50px; height: 38px; padding: 2px; border: 1px solid #ced4da; border-radius: .25rem; cursor: pointer;"
                                           title="Pilih Warna">
                                    <input type="text" id="color-text" class="form-control ml-2" style="width: 120px;" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="year" class="col-sm-3 col-form-label">Tahun</label>
                            <div class="col-sm-9">
                                <input type="number" id="year" name="year" class="form-control" placeholder="Contoh: 2026" min="2020" max="2099">
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle"></i> Opsional. Jika kosong, tahun akan otomatis diekstrak dari nama program (jika ada 4 angka).
                                </small>
                            </div>
                        </div>

                        <div class="form-group row mb-3">
                            <label for="description" class="col-sm-3 col-form-label">Keterangan</label>
                            <div class="col-sm-9">
                                <textarea id="description" name="description" class="form-control" rows="3"
                                    placeholder="Masukkan keterangan lengkap tentang program ini (opsional, misal: lokasi, kelompok sasaran, mekanisme penyaluran, dll.)"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-close-modal" data-dismiss="modal" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary btn-tambah-data">Tambah</button>
                        <button type="button" class="btn btn-success btn-ubah-data d-none">Ubah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection