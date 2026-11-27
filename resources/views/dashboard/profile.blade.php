@extends('dashboard.template')
@section('title', 'Profil Saya')

@include('dashboard.js.profile')

@section('content')
<div class="main-content-container container-fluid px-4 py-3">
    <!-- Page Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 mt-2">
        <div>
            <span class="text-uppercase page-subtitle font-weight-bold" style="color: #64748b; font-size: 11px; letter-spacing: 1px;">DASHBOARD</span>
            <h3 class="page-title font-weight-bold m-0" style="color: #0f172a; font-size: 1.65rem; letter-spacing: 0.5px;">PROFIL PENGGUNA</h3>
            <p class="text-muted small m-0 mt-1">
                Kelola informasi akun administrasi, kredensial login, dan detail profil internal SINORMATANI.
            </p>
        </div>
        <div class="mt-2 mt-md-0">
            <span class="badge px-3 py-2 font-weight-bold shadow-sm" style="background-color: #ecfdf5; color: #047857; border: 1.5px solid #a7f3d0; border-radius: 8px;">
                <i class="fas fa-shield-alt text-success mr-1"></i> Akun Terverifikasi
            </span>
        </div>
    </div>

    <!-- Konten Profil & Form Update -->
    <div class="row">
        <!-- Kolom Kiri: Kartu Identitas Pengguna -->
        <div class="col-lg-4 col-md-5 mb-4">
            <div class="card card-table-clean h-100 text-center p-4">
                <div class="position-relative mx-auto mb-3" style="width: 110px; height: 110px;">
                    <img class="rounded-circle shadow-sm" src="{{ url('assets/images/avatars/0.png') }}" alt="User Avatar" style="width: 110px; height: 110px; object-fit: cover; border: 3.5px solid #10b981;">
                    <span class="position-absolute bottom-0 right-0 bg-success border border-white rounded-circle" style="width: 18px; height: 18px; right: 6px; bottom: 4px;" title="Online"></span>
                </div>
                <h4 class="font-weight-bold text-dark mb-1" style="font-size: 1.25rem;">{{ $user->name }}</h4>
                <p class="text-muted small mb-2">{{ $user->email }}</p>

                <div class="mb-3">
                    <span class="badge px-3 py-1.5 font-weight-bold" style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; border-radius: 20px; font-size: 12px;">
                        <i class="fas fa-user-tag mr-1"></i> {{ ($user->role ?? null) == '1' ? 'Admin Dinas Pertanian' : 'Petugas Lapangan' }}
                    </span>
                </div>

                <div class="border-top pt-3 mt-2 text-left small">
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Kecamatan Tugas:</span>
                        <span class="font-weight-bold text-dark">{{ $user->subdistrict->district->name ?? 'Semua Wilayah (Pusat)' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5 border-bottom">
                        <span class="text-muted">Desa Wilayah:</span>
                        <span class="font-weight-bold text-dark">{{ $user->subdistrict->name ?? 'Seluruh Kabupaten' }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-1.5">
                        <span class="text-muted">Status Akun:</span>
                        <span class="font-weight-bold text-success"><i class="fas fa-check-circle"></i> Aktif</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Kartu Form Ubah Profil (User Detail) -->
        <div class="col-lg-8 col-md-7 mb-4">
            <div class="card card-table-clean h-100">
                <div class="card-header border-bottom bg-white py-3 px-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="m-0 font-weight-bold text-dark">
                            <i class="fas fa-user-edit mr-2" style="color: #059669;"></i> Detail Akun Pengguna
                        </h5>
                        <small class="text-muted">Perbarui nama pengguna atau ganti kata sandi akun Anda.</small>
                    </div>
                    <i class="fas fa-lock text-muted" style="font-size: 18px;"></i>
                </div>

                <div class="card-body p-4">
                    <form autocomplete="off">
                        <div class="form-row">
                            <div class="form-group col-md-6 mb-3">
                                <label for="name" class="font-weight-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                                    Nama Lengkap <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light border-right-0 text-muted"><i class="fas fa-user"></i></span>
                                    </div>
                                    <input type="text" class="form-control border-left-0 font-weight-bold" id="name" name="name" placeholder="Masukkan Nama Lengkap Anda" value="{{ $user->name }}" required>
                                </div>
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                <label for="email" class="font-weight-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                                    Alamat Email (Username)
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light border-right-0 text-muted"><i class="fas fa-envelope"></i></span>
                                    </div>
                                    <input type="text" class="form-control border-left-0 bg-light" readonly id="email" placeholder="Email Anda" value="{{ $user->email }}">
                                </div>
                                <small class="text-muted"><i class="fas fa-info-circle mr-1"></i> Email bersifat tetap sebagai identitas akun.</small>
                            </div>
                        </div>

                        <div class="form-row mt-2">
                            <div class="form-group col-md-12 mb-3">
                                <label for="current_password" class="font-weight-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                                    Password Saat Ini
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light border-right-0 text-muted"><i class="fas fa-lock"></i></span>
                                    </div>
                                    <input type="password" class="form-control border-left-0" id="current_password" name="current_password" placeholder="Wajib diisi apabila Anda ingin mengganti kata sandi">
                                </div>
                            </div>
                        </div>

                        <div class="form-row mt-1">
                            <div class="form-group col-md-6 mb-3">
                                <label for="password" class="font-weight-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                                    Password Baru
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light border-right-0 text-muted"><i class="fas fa-key"></i></span>
                                    </div>
                                    <input type="password" class="form-control border-left-0" id="password" name="password" placeholder="Kosongkan jika tidak diubah">
                                </div>
                                <small class="text-muted">Minimal 8 karakter kombinasi huruf dan angka.</small>
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                <label for="password_confirmation" class="font-weight-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                                    Konfirmasi Password Baru
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light border-right-0 text-muted"><i class="fas fa-check-double"></i></span>
                                    </div>
                                    <input type="password" class="form-control border-left-0" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password baru">
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-top mt-2">
                            <button type="button" class="btn btn-action-green btn-update-profile py-2.5 px-4 font-weight-bold shadow-sm" style="font-size: 0.95rem;">
                                <i class="fas fa-save mr-2"></i> Ubah Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
