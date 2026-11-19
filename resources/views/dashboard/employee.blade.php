@extends('dashboard.template')
@section('title', 'Pegawai')
@include('dashboard.js.employee')

@section('content')
<div class="main-content-container container-fluid px-4 py-3">
    <!-- Page Header & Action Buttons -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
        <div>
            <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
            <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">DATA PEGAWAI</h3>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2 mt-3 mt-md-0">
            <button type="button" class="btn btn-action-green btn-tambah mr-2" data-toggle="modal" data-target="#modalCRUD">
                <i class="fas fa-plus mr-1.5"></i> Tambah Data
            </button>
            <button type="button" class="btn btn-action-green" data-toggle="modal" data-target="#modalImportEmployee">
                <i class="fas fa-file-excel mr-1.5"></i> Import Data
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card card-table-clean mb-4">
                <div class="card-body p-3 table-responsive table-responsive-modern table-main">
                    <table class="table table-farmers-clean" id="table-1" style="width: 100%; white-space: nowrap;">
                        <thead>
                            <tr>
                                <th class="text-center col-no" style="width: 45px;">No</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th class="text-center">Role</th>
                                <th class="text-center">Kategori Jabatan</th>
                                <th>Kecamatan</th>
                                <th>Wilayah Desa</th>
                                <th class="text-center col-action" style="width: 90px;">#</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL FORM UNGGAL EXCEL DATA PEGAWAI AMAN   -->
<!-- ========================================== -->
<div class="modal fade" id="modalImportEmployee" tabindex="-1" role="dialog" aria-labelledby="modalImportEmployeeLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalImportEmployeeLabel"><i class="fas fa-file-excel text-success"></i> Import Data Pegawai</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <!-- Menggunakan submit handler javascript agar tidak mental kembali ke dashboard -->
            <form id="formImportEmployee" onsubmit="handleImportEmployee(event)" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="alert alert-info" role="alert">
                        <h6 class="alert-heading font-weight-bold mb-1"><i class="fas fa-info-circle"></i> Petunjuk Format File:</h6>
                        <p class="small mb-0">Pastikan file Excel Anda (.xlsx) menggunakan header baris pertama dengan format huruf kecil: <br>
                        <strong>nama</strong>, <strong>email</strong>, <strong>id_kecamatan</strong>, dan <strong>password</strong>.</p>
                    </div>
                    <div class="form-group mt-3">
                        <label for="file_excel_employee" class="font-weight-bold">Pilih File Excel</label>
                        <input type="file" class="form-control-file" id="file_excel_employee" name="file" accept=".xlsx" required>
                        <small class="form-text text-muted">Ukuran file maksimal 10 MB.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btnSubmitImport">Mulai Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal CRUD Bawaan (Tetap Dipertahankan) -->
<div class="modal fade" id="modalCRUD" tabindex="-1" role="dialog" aria-labelledby="modalCRUDLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCRUDLabel">Kelola Data Pegawai <span class="nama"></span></h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form class="needs-validation" novalidate="">
                    <div class="form-group row mb-3">
                        <label for="name" class="col-sm-3 col-form-label">Nama</label>
                        <div class="col-sm-9">
                            <input type="text" id="name" name="name" class="form-control" placeholder="Masukkan Nama">
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="email" class="col-sm-3 col-form-label">Email</label>
                        <div class="col-sm-9">
                            <input type="email" id="email" name="email" class="form-control" placeholder="Masukkan Email">
                        </div>
                    </div>
                    <div class="form-group row mb-3">
                        <label for="role" class="col-sm-3 col-form-label">Role</label>
                        <div class="col-sm-9">
                            <select name="role" id="role" class="form-control">
                                <option value="">Pilih Role</option>
                                <option value="1">Admin Kabupaten</option>
                                <option value="2">Admin Kecamatan</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="kategori_jabatan" class="col-sm-3 col-form-label">Kategori Jabatan</label>
                        <div class="col-sm-9">
                            <select name="kategori_jabatan" id="kategori_jabatan" class="form-control">
                                <option value="Penyuluh Pertanian (PPL)">Penyuluh Pertanian (PPL)</option>
                                <option value="Koordinator BPP">Koordinator BPP</option>
                                <option value="Dokter Hewan / Medik Veteriner">Dokter Hewan / Medik Veteriner</option>
                                <option value="Paramedik / Petugas RPH">Paramedik / Petugas RPH</option>
                                <option value="Staf Teknis Dinas">Staf Teknis Dinas</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="filter-district" class="col-sm-3 col-form-label">Kecamatan</label>
                        <div class="col-sm-9">
                            <select id="filter-district" name="id_district" class="form-control" disabled>
                                <option value="">Pilih Kecamatan</option>
                            </select>
                        </div>
                    </div>

                    <!-- INPUT BARU: Pilihan Banyak Desa (Multiple Select) -->
                    <div class="form-group row mb-3 section-desa">
                        <label for="subdistrict_ids" class="col-sm-3 col-form-label">Wilayah Desa</label>
                        <div class="col-sm-9">
                            <select id="subdistrict_ids" name="subdistrict_ids[]" class="form-control" multiple="multiple" style="height: 120px;">
                                <!-- Opsi Desa akan dimuat otomatis via JavaScript berdasarkan kecamatan yang dipilih -->
                            </select>
                            <small class="text-muted">*Tekan dan tahan tombol Ctrl (Windows) / Cmd (Mac) untuk memilih lebih dari 1 desa.</small>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="password" class="col-sm-3 col-form-label">Password</label>
                        <div class="col-sm-9">
                            <input type="text" id="password" name="password" class="form-control" placeholder="Masukkan Password">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-close-modal" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary btn-tambah-data">Tambah</button>
                        <button type="button" class="btn btn-primary btn-ubah-data">Ubah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPT PENGIRIM DATA AUTOMATIS TANPA REFRESH MENTAL -->
<script>
function handleImportEmployee(e) {
    e.preventDefault();
    
    let btn = document.getElementById('btnSubmitImport');
    let formData = new FormData(document.getElementById('formImportEmployee'));
    
    btn.disabled = true;
    btn.innerText = "Memproses...";

    // Tembak langsung ke rute penjinak auth yang aman tanpa restriksi Sanctum API
    fetch("{{ route('auth.employee.import') }}", {
        method: "POST",
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        if(data.status) {
            alert("Sukses! " + data.message);
            location.reload(); // Refresh halaman dengan anggun untuk menampilkan data baru
        } else {
            alert("Gagal: " + data.message);
            btn.disabled = false;
            btn.innerText = "Mulai Import";
        }
    })
    .catch(error => {
        alert("Terjadi kesalahan sistem, silakan periksa format file kembali.");
        btn.disabled = false;
        btn.innerText = "Mulai Import";
    });
}
</script>
@endsection