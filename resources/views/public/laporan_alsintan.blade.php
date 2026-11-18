<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Form Laporan Pemanfaatan Alsintan - Sinorma Tani</title>
    
    <!-- CSS Bootstrap 4 & FontAwesome & SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        body {
            background-color: #f4f6f9;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #333;
        }
        .header-brand {
            background: #ffffff;
            border-bottom: 2px solid #28a745;
            padding: 15px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.04);
        }
        .form-card {
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            border: none;
            background: #ffffff;
        }
        .form-section-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #2c3e50;
            border-left: 4px solid #28a745;
            padding-left: 10px;
            margin-bottom: 18px;
            margin-top: 5px;
        }
        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        .required-star {
            color: #dc3545;
        }
        .photo-action-btn {
            border-radius: 8px;
            padding: 10px 16px;
            transition: all 0.2s ease-in-out;
        }
        .photo-action-btn:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

    <!-- Header Brand -->
    <div class="header-brand text-center mb-4">
        <div class="container d-flex align-items-center justify-content-center">
            <img src="{{ url('images/logo-banyuwangi.png') }}" alt="Logo Banyuwangi" style="height: 45px; width: 45px; object-fit: contain;" class="mr-3" fetchpriority="high" onerror="this.src='{{ url('assets/images/Banyuwangi.png') }}'; this.onerror=null;">
            <div class="text-left">
                <h5 class="m-0 font-weight-bold" style="color: #1e3a1e;">SINORMA TANI BANYUWANGI</h5>
                <small class="text-muted">Laporan Pemanfaatan Bantuan Alat dan Mesin Pertanian (Alsintan)</small>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        <div class="row justify-content-center">
            <div class="col-lg-9 col-md-11">
                <div class="card form-card p-4">
                    <p class="text-muted small mb-4">
                        <i class="fas fa-info-circle text-info"></i> Formulir ini digunakan untuk mencatat pelaporan berkala pemanfaatan unit alsintan bantuan dinas yang dikelola oleh Kelompok Tani / UPJA di Kabupaten Banyuwangi.
                    </p>

                    <form id="formPublicAlsintan" enctype="multipart/form-data">
                        @csrf

                        <!-- SECTION 1: IDENTITAS WILAYAH & UNIT -->
                        <div class="form-section-title">1. Identitas Wilayah & Kelompok Tani</div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Kecamatan <span class="required-star">*</span></label>
                                <select id="inputDistrict" name="district" class="form-control" required>
                                    <option value="">Pilih Kecamatan...</option>
                                    @if(isset($districts) && count($districts) > 0)
                                        @foreach ($districts as $d)
                                            <option value="{{ $d->name }}" data-id="{{ $d->id }}">{{ $d->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Desa <span class="required-star">*</span></label>
                                <select id="inputSubdistrict" name="subdistrict" class="form-control" required disabled>
                                    <option value="">Pilih Desa...</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Kelompok Tani / UPJA <span class="required-star">*</span></label>
                                <input type="text" id="inputPoktan" name="kelompok_tani" class="form-control" placeholder="Nama Poktan / Pengelola" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Nama / Jenis Alsintan <span class="required-star">*</span></label>
                            <input type="text" name="alsintan_name" class="form-control" placeholder="Contoh: Traktor Roda 4 Kubota, Pompa Air 3 Dim, Cultivator..." required>
                        </div>

                        <!-- SECTION 2: OPERASIONAL & PEMANFAATAN -->
                        <div class="form-section-title">2. Data Operasional & Pemanfaatan</div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Tanggal Awal Penggunaan <span class="required-star">*</span></label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Tanggal Akhir Penggunaan <span class="required-star">*</span></label>
                                <input type="date" name="end_date" class="form-control" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Total Area Dikerjakan (Ha) <span class="required-star">*</span></label>
                                <input type="number" step="0.01" name="total_area" class="form-control" placeholder="Misal: 12.5" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Kondisi Fisik Alsintan <span class="required-star">*</span></label>
                                <select name="condition" class="form-control" required>
                                    <option value="Baik">Baik (Berfungsi Normal)</option>
                                    <option value="Rusak Ringan">Rusak Ringan</option>
                                    <option value="Rusak Berat">Rusak Berat (Tidak Bisa Kerja)</option>
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Biaya Sewa / Peminjaman (Rp/Ha)</label>
                                <input type="number" name="rental_fee" class="form-control" placeholder="Contoh: 150000">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Pengguna dan Lokasi Kerja <span class="required-star">*</span></label>
                            <textarea name="user_and_location" rows="2" class="form-control" placeholder="Sebutkan blok sawah/wilayah dan anggota petani yang dilayani unit ini..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Perawatan / Servis yang Telah Dilakukan <span class="required-star">*</span></label>
                            <textarea name="maintenance_done" rows="2" class="form-control" placeholder="Contoh: Ganti oli mesin, servis v-belt, pelumasan bearing, pembersihan filter..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Keterangan Tambahan (Opsional)</label>
                            <textarea name="description" rows="2" class="form-control" placeholder="Catatan kendala di lapangan, kebutuhan suku cadang, dll..."></textarea>
                        </div>

                        <!-- SECTION 3: FOTO DOKUMENTASI & AUTO GPS (KAMERA & EXIF) -->
                        <div class="form-section-title">3. Foto Dokumentasi & Koordinat Lokasi</div>
                        <div class="card bg-light border-0 p-3 mb-3">
                            <div class="row align-items-center">
                                <div class="col-md-7 mb-3 mb-md-0">
                                    <label class="font-weight-bold d-block text-dark mb-2">
                                        Foto Kegiatan / Fisik Alsintan
                                    </label>
                                    
                                    <!-- Pilihan Pengambilan Foto -->
                                    <div class="d-flex flex-wrap align-items-center mb-2">
                                        <button type="button" class="btn btn-success font-weight-bold photo-action-btn shadow-sm mr-2 mb-2" id="btnBukaKamera">
                                            <i class="fas fa-camera mr-1"></i> Ambil Foto Kamera Langsung
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary font-weight-bold photo-action-btn shadow-sm mb-2" id="btnPilihGaleri">
                                            <i class="fas fa-images mr-1"></i> Pilih dari Galeri
                                        </button>
                                    </div>

                                    <!-- Hidden Inputs untuk File Handling -->
                                    <input type="file" id="inputKameraDirect" accept="image/*" capture="environment" class="d-none">
                                    <input type="file" id="inputGaleriDirect" accept="image/*" class="d-none">
                                    <!-- Input final yang terkirim ke backend form -->
                                    <input type="file" id="inputKegiatan" name="evidence_photo" class="d-none" accept="image/jpeg,image/png,image/jpg,image/webp">

                                    <small class="text-muted d-block">
                                        <i class="fas fa-info-circle text-info"></i> Tombol <b>"Ambil Foto Kamera Langsung"</b> akan langsung mengaktifkan kamera smartphone Anda dan merekam koordinat GPS lokasi secara otomatis.
                                    </small>

                                    <!-- Box Preview Foto Terpilih -->
                                    <div id="previewBox" class="mt-3 p-2 bg-white rounded border d-none shadow-sm">
                                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                            <span class="small font-weight-bold text-success">
                                                <i class="fas fa-check-circle mr-1"></i> Foto Siap Dilampirkan
                                            </span>
                                            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="btnHapusFoto" title="Hapus Foto">
                                                <i class="fas fa-trash-alt mr-1"></i> Hapus
                                            </button>
                                        </div>
                                        <div class="text-center">
                                            <img id="imgPreview" src="" class="img-fluid rounded border" style="max-height: 200px; object-fit: contain;">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <label class="font-weight-bold text-dark mb-1">
                                        Titik Koordinat GPS Lokasi
                                    </label>
                                    <div class="input-group mb-1">
                                        <input type="text" id="inputKoordinat" name="coordinate" class="form-control" placeholder="-8.xxxx, 114.xxxx">
                                        <div class="input-group-append">
                                            <button class="btn btn-outline-success font-weight-bold" type="button" id="btnManualGps" title="Ambil Ulang Koordinat GPS Saya">
                                                <i class="fas fa-crosshairs"></i> GPS
                                            </button>
                                        </div>
                                    </div>
                                    <div id="koordinatFeedback" class="small mt-1"></div>
                                    <small class="text-muted d-block mt-2">
                                        Koordinat terekam otomatis saat memotret atau klik tombol <b>GPS</b> di samping.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between align-items-center">
                            <button type="reset" class="btn btn-secondary px-4">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                            <button type="submit" id="btnSubmitLaporan" class="btn btn-success px-5 font-weight-bold shadow-sm">
                                <i class="fas fa-paper-plane mr-1"></i> Kirim Laporan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts: jQuery, Exif-JS untuk Metadata GPS, dan SweetAlert2 -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/exif-js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    $(document).ready(function() {

        // 1. Load Data Kecamatan (Fallback jika server-side kosong)
        if ($('#inputDistrict option').length <= 1) {
            $.ajax({
                url: "{{ url('/api/distric') }}",
                type: 'GET',
                success: function(res) {
                    let districtSelect = $('#inputDistrict');
                    districtSelect.empty().append('<option value="">Pilih Kecamatan...</option>');
                    let data = res.data ? res.data : res;
                    $.each(data, function(i, item) {
                        districtSelect.append(`<option value="${item.name}" data-id="${item.id}">${item.name}</option>`);
                    });
                }
            });
        }

        // 2. Cascading Desa Berdasarkan Kecamatan Terpilih
        $('#inputDistrict').change(function() {
            let selectedOption = $(this).find(':selected');
            let districtId = selectedOption.data('id');
            let districtName = selectedOption.val();
            let subSelect = $('#inputSubdistrict');

            subSelect.empty().append('<option value="">Memuat data desa...</option>').prop('disabled', true);

            if (districtId || districtName) {
                // Gunakan endpoint publik khusus yang baru dibuat
                let url = "{{ route('alsintan.public.subdistricts') }}";
                let params = districtId ? { id_district: districtId } : { name: districtName };

                $.ajax({
                    url: url,
                    type: 'GET',
                    data: params,
                    success: function(res) {
                        subSelect.empty().append('<option value="">Pilih Desa...</option>');
                        let data = res.data ? res.data : res;
                        $.each(data, function(i, item) {
                            subSelect.append(`<option value="${item.name}">${item.name}</option>`);
                        });
                        subSelect.prop('disabled', false);
                    },
                    error: function() {
                        // Fallback ke endpoint /api/subdistric
                        $.ajax({
                            url: "{{ url('/api/subdistric') }}?id_district=" + (districtId || ''),
                            type: 'GET',
                            success: function(res) {
                                subSelect.empty().append('<option value="">Pilih Desa...</option>');
                                let data = res.data ? res.data : res;
                                $.each(data, function(i, item) {
                                    subSelect.append(`<option value="${item.name}">${item.name}</option>`);
                                });
                                subSelect.prop('disabled', false);
                            },
                            error: function() {
                                subSelect.empty().append('<option value="">Gagal memuat desa</option>');
                            }
                        });
                    }
                });
            } else {
                subSelect.empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
            }
        });

        // ========================================================
        // 3. FITUR KAMERA LANGSUNG, GALERI & AUTO GPS REKAM
        // ========================================================

        // A. Fungsi Perekam Koordinat GPS Device Real-Time
        function captureDeviceGps(label = 'kamera') {
            if (!navigator.geolocation) {
                $('#koordinatFeedback').html('<span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Browser/perangkat tidak mendukung Geolocation GPS.</span>');
                return;
            }

            $('#koordinatFeedback').html('<span class="text-info font-weight-bold"><i class="fas fa-spinner fa-spin mr-1"></i> Mengambil titik koordinat GPS terkini...</span>');

            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lon = pos.coords.longitude.toFixed(6);
                    const acc = Math.round(pos.coords.accuracy);
                    const coordString = `${lat}, ${lon}`;

                    $('#inputKoordinat').val(coordString).removeClass('text-muted');
                    $('#koordinatFeedback').html(
                        `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Koordinat GPS berhasil terekam (${coordString}) [Akurasi &plusmn;${acc}m]</span>`
                    );
                },
                function(err) {
                    let msg = 'Gagal mendeteksi lokasi.';
                    if (err.code === 1) {
                        msg = 'Izin akses lokasi (GPS) belum diaktifkan pada browser/ponsel Anda.';
                    } else if (err.code === 2) {
                        msg = 'Sinyal GPS lokasi tidak tersedia.';
                    } else if (err.code === 3) {
                        msg = 'Waktu permintaan GPS habis.';
                    }
                    $('#koordinatFeedback').html(
                        `<span class="text-warning"><i class="fas fa-exclamation-circle"></i> ${msg} Anda dapat mengetik koordinat manual.</span>`
                    );
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }

        // B. Fungsi Ekstraksi Metadata EXIF GPS dari File Foto
        function extractExifFromPhoto(file, isFromCamera = false) {
            EXIF.getData(file, function() {
                const lat = EXIF.getTag(this, "GPSLatitude");
                const latRef = EXIF.getTag(this, "GPSLatitudeRef");
                const lon = EXIF.getTag(this, "GPSLongitude");
                const lonRef = EXIF.getTag(this, "GPSLongitudeRef");

                if (lat && lon) {
                    const convertToDecimal = (gpsData, ref) => {
                        let d = gpsData[0].numerator / gpsData[0].denominator;
                        let m = gpsData[1].numerator / gpsData[1].denominator;
                        let s = gpsData[2].numerator / gpsData[2].denominator;
                        let dd = d + (m / 60) + (s / 3600);
                        if (ref === "S" || ref === "W") dd = dd * -1;
                        return dd.toFixed(6);
                    };

                    const latitude = convertToDecimal(lat, latRef);
                    const longitude = convertToDecimal(lon, lonRef);
                    const coordStr = `${latitude}, ${longitude}`;

                    $('#inputKoordinat').val(coordStr).removeClass('text-muted');
                    $('#koordinatFeedback').html(
                        `<span class="text-success font-weight-bold"><i class="fas fa-check-circle"></i> Koordinat GPS berhasil diekstrak dari geotag foto (${coordStr})!</span>`
                    );
                } else {
                    // Jika file tidak memiliki EXIF (atau EXIF hilang saat diproses sistem), rekam langsung via GPS Device
                    if (isFromCamera || !$('#inputKoordinat').val()) {
                        captureDeviceGps(isFromCamera ? 'kamera' : 'galeri');
                    }
                }
            });
        }

        // C. Handler Tombol Buka Kamera Langsung
        $('#btnBukaKamera').on('click', function() {
            $('#inputKameraDirect').click();
        });

        // D. Handler Tombol Pilih dari Galeri
        $('#btnPilihGaleri').on('click', function() {
            $('#inputGaleriDirect').click();
        });

        // E. Handler Tombol Dapatkan GPS Manual
        $('#btnManualGps').on('click', function() {
            captureDeviceGps('manual');
        });

        // F. Proses File Foto Saat Terpilih (Kamera atau Galeri)
        function processPhotoSelected(file, isCamera = false) {
            if (!file) return;

            // Masukkan file ke input form utama menggunakan DataTransfer API
            try {
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(file);
                document.getElementById('inputKegiatan').files = dataTransfer.files;
            } catch (err) {
                // Fallback untuk browser lama
            }

            // Tampilkan Preview Foto
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#imgPreview').attr('src', e.target.result);
                $('#previewBox').removeClass('d-none');
            };
            reader.readAsDataURL(file);

            // Ekstraksi Koordinat GPS (EXIF + GPS Device)
            if (isCamera) {
                // Rekam lokasi perangkat seketika saat foto dijepret
                captureDeviceGps('kamera');
                extractExifFromPhoto(file, true);
            } else {
                extractExifFromPhoto(file, false);
            }
        }

        // Listener input kamera
        $('#inputKameraDirect').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                processPhotoSelected(file, true);
            }
        });

        // Listener input galeri
        $('#inputGaleriDirect').on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                processPhotoSelected(file, false);
            }
        });

        // Tombol Hapus Foto
        $('#btnHapusFoto').on('click', function() {
            $('#inputKegiatan').val('');
            $('#inputKameraDirect').val('');
            $('#inputGaleriDirect').val('');
            $('#previewBox').addClass('d-none');
            $('#imgPreview').attr('src', '');
        });

        // ========================================================
        // 4. SUBMIT FORM VIA AJAX + SWEETALERT2 FEEDBACK
        // ========================================================
        $('#formPublicAlsintan').submit(function(e) {
            e.preventDefault();

            let btn = $('#btnSubmitLaporan');
            let originalText = btn.html();
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim Laporan...');

            let formData = new FormData(this);

            $.ajax({
                url: "{{ route('alsintan.public.store') }}",
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).html(originalText);
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Terkirim!',
                        text: res.message || 'Laporan pemanfaatan alsintan Anda berhasil dikirim.',
                        confirmButtonColor: '#28a745',
                        confirmButtonText: 'Selesai'
                    }).then(() => {
                        $('#formPublicAlsintan')[0].reset();
                        $('#inputSubdistrict').empty().append('<option value="">Pilih Desa...</option>').prop('disabled', true);
                        $('#koordinatFeedback').html('');
                        $('#previewBox').addClass('d-none');
                        $('#imgPreview').attr('src', '');
                    });
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalText);
                    let errMsg = 'Terjadi kesalahan saat menyimpan data.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Mengirim Laporan',
                        text: errMsg,
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        });

    });
    </script>
</body>
</html>
