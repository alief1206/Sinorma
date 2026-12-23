<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Scanner Penebusan E-Voucher Pupuk &bull; Kios Resmi Banyuwangi</title>
    <link rel="shortcut icon" href="/images/logo-banyuwangi.png" type="image/png">

    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <!-- Html5Qrcode Scanner Library -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

    <style>
        :root {
            --gov-dark: #0b2917;
            --gov-emerald: #059669;
            --gov-teal: #0d9488;
            --gov-gold: #facc15;
            --gov-bg: #f1f5f9;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--gov-bg);
            color: #1e293b;
            min-height: 100vh;
        }

        .kiosk-navbar {
            background-color: var(--gov-dark);
            color: #fff;
            padding: 14px 0;
            border-bottom: 2px solid #10b981;
            box-shadow: 0 4px 14px rgba(0,0,0,0.2);
        }

        .kiosk-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .kiosk-header-banner {
            background: linear-gradient(135deg, #065f46 0%, #047857 50%, #0d9488 100%);
            color: #ffffff;
            padding: 24px;
        }

        .btn-scan-camera {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: #fff;
            border: none;
            font-weight: 700;
            padding: 12px 20px;
            border-radius: 12px;
            transition: all 0.25s ease;
        }

        .btn-scan-camera:hover {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #fff;
            transform: translateY(-2px);
        }

        .voucher-result-box {
            border: 2px dashed #10b981;
            background: #f0fdf4;
            border-radius: 14px;
            padding: 20px;
        }

        #reader {
            width: 100%;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid #10b981;
        }
    </style>
</head>
<body>

    <!-- Header Instansi -->
    <nav class="kiosk-navbar">
        <div class="container d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <img src="/images/logo-banyuwangi.png" alt="Logo Banyuwangi" style="height: 38px;">
                <div>
                    <div class="fw-bold fs-6 text-white text-uppercase" style="letter-spacing: 0.5px;">Portal Pengecer Pupuk Resmi</div>
                    <small class="text-warning" style="font-size: 0.75rem;">Dinas Pertanian dan Pangan Kab. Banyuwangi</small>
                </div>
            </div>
            <a href="{{ url('/') }}" class="btn btn-outline-light btn-sm rounded-pill px-3">
                <i class="fas fa-home me-1"></i> Beranda
            </a>
        </div>
    </nav>

    <div class="container py-4 my-2" style="max-width: 800px;">
        <div class="kiosk-card">
            <div class="kiosk-header-banner text-center">
                <div class="badge bg-warning text-dark px-3 py-1 mb-2 fw-bold text-uppercase">
                    <i class="fas fa-store me-1"></i> Layanan Penebusan Kios
                </div>
                <h4 class="fw-bold mb-1">Pemindai E-Voucher Pupuk Bersubsidi</h4>
                <p class="mb-0 text-light opacity-90 small">
                    Pindai barcode/QR Code voucher yang dibawa petani atau ketik kode voucher untuk verifikasi dan validasi penebusan secara real-time.
                </p>
            </div>

            <div class="p-4">
                <!-- Pilihan Mode: Kamera Scanner vs Input Manual -->
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-6">
                        <button type="button" class="btn btn-scan-camera w-100" id="btnToggleCamera">
                            <i class="fas fa-camera me-2"></i> <span id="lblBtnCamera">Buka Kamera Pemindai</span>
                        </button>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="input-group">
                            <input type="text" class="form-control font-monospace fw-bold" id="inputKodeManual" placeholder="PUPUK-XXXX-XXXX" autocomplete="off">
                            <button class="btn btn-success fw-bold px-3" type="button" id="btnCariManual">
                                <i class="fas fa-search me-1"></i> Cek
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Box Kamera Live Scanner (Hidden by default) -->
                <div id="cameraBox" class="mb-4 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-success"><i class="fas fa-video me-1"></i> Arahkan kamera ke barcode/QR Code petani:</span>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="btnCloseCamera">
                            <i class="fas fa-times me-1"></i> Tutup Kamera
                        </button>
                    </div>
                    <div id="reader"></div>
                </div>

                <!-- Indikator Loading -->
                <div id="loadingIndicator" class="text-center py-4 d-none">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div class="small text-muted mt-2 fw-semibold">Memverifikasi keaslian voucher pada database e-RDKK...</div>
                </div>

                <!-- Hasil Verifikasi Voucher -->
                <div id="voucherResultCard" class="voucher-result-box d-none">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                        <h5 class="fw-bold mb-0 text-success">
                            <i class="fas fa-certificate me-2"></i> Hasil Verifikasi Voucher
                        </h5>
                        <span class="badge bg-success px-3 py-1 font-size-13" id="badgeVoucherStatus">AKTIF</span>
                    </div>

                    <div class="row g-2 mb-3 small">
                        <div class="col-12 col-sm-6">
                            <span class="text-muted d-block">Nomor / Kode Voucher:</span>
                            <strong class="font-monospace fs-6 text-primary" id="resVoucherCode">-</strong>
                        </div>
                        <div class="col-12 col-sm-6">
                            <span class="text-muted d-block">Nama Petani:</span>
                            <strong class="fs-6 text-dark" id="resFarmerName">-</strong>
                        </div>
                        <div class="col-12 col-sm-6">
                            <span class="text-muted d-block">NIK Petani:</span>
                            <code class="fw-bold" id="resMaskedNik">-</code>
                        </div>
                        <div class="col-12 col-sm-6">
                            <span class="text-muted d-block">Kelompok Tani:</span>
                            <span class="fw-semibold text-dark" id="resPoktan">-</span>
                        </div>
                        <div class="col-12 col-sm-6">
                            <span class="text-muted d-block">Wilayah / Target Kios:</span>
                            <span class="fw-semibold text-dark" id="resWilayah">-</span>
                        </div>
                        <div class="col-12 col-sm-6">
                            <span class="text-muted d-block">Klasifikasi Desil / Masa Berlaku:</span>
                            <span class="badge bg-info text-dark" id="resDesilLabel">-</span>
                            <small class="text-muted ms-1" id="resEndDate"></small>
                        </div>
                    </div>

                    <!-- Catatan Prioritas Desil 1-2 (KUR / Hibah Saprodi) -->
                    <div id="boxDesilPriorityNote" class="alert alert-info py-2 px-3 small mb-3 d-none">
                        <i class="fas fa-hand-holding-heart me-1"></i> <span id="resCapitalNote"></span>
                    </div>

                    <!-- Kotak Alokasi Pupuk Sah -->
                    <div class="p-3 bg-white rounded border mb-3">
                        <span class="text-muted small d-block mb-1 font-weight-bold">Rincian Jatah Pupuk Sah yang Ditebus:</span>
                        <div class="d-flex align-items-center justify-content-between">
                            <h6 class="fw-bold text-success mb-0" id="resItemName">-</h6>
                            <span class="badge bg-success fs-6" id="resQuantity">-</span>
                        </div>
                    </div>

                    <!-- Form Konfirmasi Penebusan Kios (Hanya jika Status ACTIVE) -->
                    <div id="boxRedeemAction">
                        <div class="border-top pt-3 mt-3">
                            <h6 class="fw-bold text-dark mb-2">
                                <i class="fas fa-hand-holding-usd text-warning me-1"></i> Konfirmasi Penebusan Fisik Pupuk
                            </h6>
                            <div class="row g-2 mb-3">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold">Nama Kios Pengecer Resmi <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" id="inputKiosName" placeholder="Contoh: Kios Tani Jaya Sejahtera" value="Kios Pengecer Resmi Banyuwangi" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small fw-semibold">Catatan Penebusan (Opsional)</label>
                                    <input type="text" class="form-control form-control-sm" id="inputCatatanRedeem" placeholder="Misal: Ditebus lengkap sesuai kuota musim tanam">
                                </div>
                            </div>
                            <button type="button" class="btn btn-success fw-bold w-100 py-2 shadow-sm" id="btnSubmitRedeem">
                                <i class="fas fa-check-circle me-1"></i> Konfirmasi Serah Terima Pupuk (Tebus Voucher)
                            </button>
                        </div>
                    </div>

                    <!-- Tampilan Jika Sudah Ditebus -->
                    <div id="boxAlreadyRedeemed" class="alert alert-warning mb-0 mt-3 d-none">
                        <i class="fas fa-info-circle me-1"></i> <strong>Voucher Ini Sudah Selesai Ditebus!</strong>
                        <div class="small mt-1" id="resRedeemedInfo">-</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    $(document).ready(function() {
        let html5QrcodeScanner = null;
        let currentVoucherCode = '';
        let currentVoucherToken = '';

        // Fungsi Verifikasi Voucher
        function verifikasiVoucher(codeStr) {
            codeStr = $.trim(codeStr);
            if (!codeStr) return;

            // Jika format QR Code mengandung token HMAC (PUPUK-XXXX|HMAC)
            let tokenStr = '';
            if (codeStr.includes('|')) {
                let parts = codeStr.split('|');
                codeStr = parts[0];
                tokenStr = parts[1] || '';
            }

            currentVoucherCode = codeStr;
            currentVoucherToken = tokenStr;

            $('#loadingIndicator').removeClass('d-none');
            $('#voucherResultCard').addClass('d-none');

            $.ajax({
                url: "{{ route('kios.verify-voucher') }}",
                type: 'POST',
                data: JSON.stringify({
                    voucher_code: codeStr,
                    token: tokenStr
                }),
                contentType: 'application/json',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    $('#loadingIndicator').addClass('d-none');
                    if (res.status && res.data) {
                        let d = res.data;
                        $('#resVoucherCode').text(d.voucher_code);
                        $('#resFarmerName').text(d.farmer_name);
                        $('#resMaskedNik').text(d.masked_nik);
                        $('#resPoktan').text(d.poktan);
                        $('#resWilayah').text('Desa ' + d.desa + ', Kec. ' + d.kecamatan);
                        $('#resDesilLabel').text(d.desil_label || '-');
                        $('#resEndDate').text(d.end_date ? '(s.d. ' + d.end_date + ')' : '');
                        $('#resItemName').text(d.item_name);
                        $('#resQuantity').text(d.quantity + ' ' + d.unit_satuan);

                        if (d.capital_note) {
                            $('#resCapitalNote').text(d.capital_note);
                            $('#boxDesilPriorityNote').removeClass('d-none');
                        } else {
                            $('#boxDesilPriorityNote').addClass('d-none');
                        }

                        if (d.can_redeem) {
                            $('#badgeVoucherStatus').removeClass('bg-warning bg-danger text-dark').addClass('bg-success').text('AKTIF / SIAP TEBUS');
                            $('#boxRedeemAction').removeClass('d-none');
                            $('#boxAlreadyRedeemed').addClass('d-none');
                        } else if (d.status === 'EXPIRED') {
                            $('#badgeVoucherStatus').removeClass('bg-success bg-warning text-dark').addClass('bg-danger').text('KEDALUWARSA');
                            $('#boxRedeemAction').addClass('d-none');
                            $('#boxAlreadyRedeemed').removeClass('d-none');
                            $('#resRedeemedInfo').html('Voucher ini telah melewati masa berlaku dan tidak dapat ditebus.');
                        } else {
                            $('#badgeVoucherStatus').removeClass('bg-success bg-danger').addClass('bg-warning text-dark').text(d.status);
                            $('#boxRedeemAction').addClass('d-none');
                            $('#boxAlreadyRedeemed').removeClass('d-none');
                            $('#resRedeemedInfo').html('Telah ditebus pada tanggal: <strong>' + (d.redeemed_at || '-') + '</strong>');
                        }

                        $('#voucherResultCard').removeClass('d-none');

                        // Tutup kamera jika sedang aktif
                        stopCamera();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Voucher Tidak Valid',
                            text: res.message || 'Voucher tidak ditemukan.',
                            confirmButtonColor: '#dc3545'
                        });
                    }
                },
                error: function(xhr) {
                    $('#loadingIndicator').addClass('d-none');
                    let msg = 'Voucher tidak ditemukan dalam pangkalan data resmi.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'Pemeriksaan Gagal',
                        text: msg,
                        confirmButtonColor: '#dc3545'
                    });
                }
            });
        }

        // Listener Cari Manual
        $('#btnCariManual').on('click', function() {
            verifikasiVoucher($('#inputKodeManual').val());
        });

        $('#inputKodeManual').on('keypress', function(e) {
            if (e.which === 13) {
                verifikasiVoucher($(this).val());
            }
        });

        // Eksekusi Penebusan Voucher
        $('#btnSubmitRedeem').on('click', function() {
            let kiosName = $.trim($('#inputKiosName').val());
            let catatan = $.trim($('#inputCatatanRedeem').val());

            if (!kiosName) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Nama Kios Wajib Diisi',
                    text: 'Silakan ketik nama kios pengecer resmi Anda.',
                    confirmButtonColor: '#059669'
                });
                return;
            }

            Swal.fire({
                title: 'Konfirmasi Penebusan Pupuk',
                text: `Apakah Anda yakin ingin memproses penebusan voucher ${currentVoucherCode} untuk petani ${$('#resFarmerName').text()}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Serahkan Pupuk',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    let btn = $('#btnSubmitRedeem');
                    let origHtml = btn.html();
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...');

                    $.ajax({
                        url: "{{ route('kios.redeem-voucher') }}",
                        type: 'POST',
                        data: JSON.stringify({
                            voucher_code: currentVoucherCode,
                            token: currentVoucherToken,
                            kios_name: kiosName,
                            catatan: catatan
                        }),
                        contentType: 'application/json',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(res) {
                            btn.prop('disabled', false).html(origHtml);
                            if (res.status) {
                                $('#badgeVoucherStatus').removeClass('bg-success').addClass('bg-warning text-dark').text('REDEEMED');
                                $('#boxRedeemAction').addClass('d-none');
                                $('#boxAlreadyRedeemed').removeClass('d-none');
                                $('#resRedeemedInfo').html('Berhasil ditebus pada: <strong>' + (res.data ? res.data.redeemed_at : 'Baru saja') + '</strong> di <strong>' + kiosName + '</strong>');

                                Swal.fire({
                                    icon: 'success',
                                    title: 'Penebusan Berhasil!',
                                    text: 'Voucher telah berhasil divalidasi dan ditandai selesai. Pupuk subsidi resmi diserahkan kepada petani.',
                                    confirmButtonColor: '#059669'
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Penebusan Gagal',
                                    text: res.message || 'Gagal memproses penebusan voucher.',
                                    confirmButtonColor: '#dc3545'
                                });
                            }
                        },
                        error: function(xhr) {
                            btn.prop('disabled', false).html(origHtml);
                            let msg = 'Terjadi kesalahan saat memproses transaksi penebusan.';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                msg = xhr.responseJSON.message;
                            }
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Memproses',
                                text: msg,
                                confirmButtonColor: '#dc3545'
                            });
                        }
                    });
                }
            });
        });

        // Kontrol Kamera Live Scanner
        function startCamera() {
            $('#cameraBox').removeClass('d-none');
            $('#lblBtnCamera').text('Tutup Kamera');

            if (!html5QrcodeScanner) {
                html5QrcodeScanner = new Html5Qrcode("reader");
            }

            html5QrcodeScanner.start(
                { facingMode: "environment" },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 }
                },
                (decodedText, decodedResult) => {
                    // Kode terdeteksi dari kamera
                    verifikasiVoucher(decodedText);
                },
                (errorMessage) => {
                    // Abaikan scanning frame errors
                }
            ).catch(err => {
                $('#cameraBox').addClass('d-none');
                $('#lblBtnCamera').text('Buka Kamera Pemindai');
                Swal.fire({
                    icon: 'warning',
                    title: 'Kamera Tidak Tersedia',
                    text: 'Tidak dapat mengakses kamera. Pastikan Anda telah memberikan izin akses kamera pada browser ponsel.',
                    confirmButtonColor: '#059669'
                });
            });
        }

        function stopCamera() {
            if (html5QrcodeScanner && html5QrcodeScanner.isScanning) {
                html5QrcodeScanner.stop().then(() => {
                    $('#cameraBox').addClass('d-none');
                    $('#lblBtnCamera').text('Buka Kamera Pemindai');
                }).catch(err => {});
            } else {
                $('#cameraBox').addClass('d-none');
                $('#lblBtnCamera').text('Buka Kamera Pemindai');
            }
        }

        $('#btnToggleCamera').on('click', function() {
            if ($('#cameraBox').hasClass('d-none')) {
                startCamera();
            } else {
                stopCamera();
            }
        });

        $('#btnCloseCamera').on('click', function() {
            stopCamera();
        });
    });
    </script>
</body>
</html>
