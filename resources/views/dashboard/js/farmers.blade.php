@push('script')
    <script>
        function escapeHtml(text) {
            if (text === null || text === undefined) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        class FarmerManager {
            constructor() {
                this.init();
            }

            init() {
                this.load_farmers();
                this.bindEvents();
            }

            bindEvents() {
                const self = this;

                // 🆕 RESET FORM & STATE MODAL
                const resetFarmerForm = () => {
                    $('#modalCRUD .nama').html('');
                    if ($('#modalCRUD form').length) {
                        $('#modalCRUD form')[0].reset();
                    }
                    
                    self.currentFarmer = null; // Kosongkan reference data edit

                    // Reset NIK & Verifikasi Desil DTSEN
                    $('#nik').val('');
                    $('#nik-counter').text('0/16').removeClass('text-success text-danger').addClass('text-muted');
                    $('#nik-hint').html('<i class="fas fa-info-circle"></i> Masukkan 16 digit angka NIK untuk mengaktifkan verifikasi DTSEN.').removeClass('text-success text-danger').addClass('text-muted');
                    $('#desil').val('').prop('disabled', true).attr('placeholder', 'Menunggu verifikasi NIK...');
                    $('#desil-status-label').text('Terkunci').removeClass('text-success text-warning').addClass('text-muted');
                    $('#btn-verify-desil')
                        .prop('disabled', true)
                        .removeClass('btn-primary btn-success btn-warning btn-outline-primary')
                        .addClass('btn-outline-secondary')
                        .html('<i class="fas fa-lock mr-1"></i> Masukkan 16 Digit NIK untuk Verifikasi Desil');
                    $('#dtsen-verify-feedback').hide().empty();
                    $('#name-dtsen-info').addClass('d-none');

                    // Reset Select2 & Cascade Dropdown
                    $('#inputDistrict').val('').trigger('change.select2');
                    
                    const subSelect = $('#inputSubdistrict');
                    subSelect.empty().append('<option value="" disabled selected>Pilih Kecamatan dulu</option>')
                             .prop('disabled', true).trigger('change.select2');
                    
                    const groupSelect = $('#farmer_group');
                    groupSelect.empty().append('<option value="" disabled selected>Pilih Desa dulu</option>')
                               .prop('disabled', true).trigger('change.select2');

                    // Reset tampilan tombol
                    $('#modalCRUD .btn-tambah-data').removeClass('d-none');
                    $('#modalCRUD .btn-ubah-data').addClass('d-none');
                };

                // 🆕 Event Tombol Tambah
                $(document).on('click', '.btn-tambah', () => {
                    resetFarmerForm();
                });

                // 🆕 FAILSAFE: Reset otomatis saat Modal CRUD ditutup (klik X, Batal, atau luar modal)
                $('#modalCRUD').on('hidden.bs.modal', function () {
                    resetFarmerForm();
                });

                $(document).on('click', '.btn-tambah-data', (e) => {
                    e.preventDefault();
                    setLoading($(e.currentTarget), true);
                    const data = {
                        name: $('#modalCRUD [name=name]').val(),
                        nik: $('#modalCRUD [name=nik]').val(),
                        id_subdistrict: $('#modalCRUD [name=subdistric]').val(),
                        desil: $('#modalCRUD [name=desil]').val(),
                        address: $('#modalCRUD [name=address]').val(),
                        subsektor: $('#modalCRUD [name=subsektor]').val(),
                        farmer_group: $('#modalCRUD [name=farmer_group]').val(),
                        land_area: $('#modalCRUD [name=land_area]').val(),
                        komoditas_mt1: $('#modalCRUD [name=komoditas_mt1]').val(),
                        komoditas_mt2: $('#modalCRUD [name=komoditas_mt2]').val(),
                        komoditas_mt3: $('#modalCRUD [name=komoditas_mt3]').val(),
                    };
                    this.createFarmer(data, () => setLoading($(e.currentTarget), false));
                });

                $(document).on('click', '.btn-ubah', (e) => {
                    const data = decodeData($(e.currentTarget).attr('data-farmer'));
                    this.currentFarmer = data;

                    const districtSelect = $('#inputDistrict');
                    const districtId = data.subdistrict && data.subdistrict.id_district ? data.subdistrict.id_district : null;

                    if (districtId) {
                        const setDistrictSubdistrictAndGroup = () => {
                            districtSelect.val(districtId).trigger('change');

                            // 1. Tunggu Desa Selesai Dimuat
                            const waitForSubdistrict = setInterval(() => {
                                const subdistrictSelect = $('#inputSubdistrict');
                                if (!subdistrictSelect.prop('disabled') && subdistrictSelect.find('option').length > 1) {
                                    clearInterval(waitForSubdistrict);
                                    subdistrictSelect.val(data.id_subdistrict).trigger('change');

                                    // 2. Tunggu Poktan Selesai Dimuat berdasarkan Desa
                                    const waitForPoktan = setInterval(() => {
                                        const groupSelect = $('#farmer_group');
                                        if (!groupSelect.prop('disabled')) {
                                            clearInterval(waitForPoktan);
                                            
                                            // Jika Poktan lama belum terdaftar di opsi, suntikkan sebagai tag baru
                                            if (data.farmer_group && groupSelect.find(`option[value="${data.farmer_group}"]`).length === 0) {
                                                groupSelect.append(new Option(data.farmer_group, data.farmer_group, true, true));
                                            }
                                            groupSelect.val(data.farmer_group).trigger('change');
                                        }
                                    }, 100);
                                    setTimeout(() => clearInterval(waitForPoktan), 1500);
                                }
                            }, 100);
                            setTimeout(() => clearInterval(waitForSubdistrict), 1500);
                        };

                        if (districtSelect.find('option').length <= 1) {
                            districtSelect.one('change', setDistrictSubdistrictAndGroup);
                        } else {
                            setDistrictSubdistrictAndGroup();
                        }
                    }

                    // Field Text Biasa
                    $('#modalCRUD [name=name]').val(data.name);
                    $('#modalCRUD [name=nik]').val(data.nik);
                    $('#modalCRUD [name=desil]').val(data.desil);
                    $('#modalCRUD [name=address]').val(data.address);
                    $('#modalCRUD [name=subsektor]').val(data.subsektor);
                    $('#modalCRUD [name=land_area]').val(data.land_area);
                    $('#modalCRUD [name=komoditas_mt1]').val(data.komoditas_mt1);
                    $('#modalCRUD [name=komoditas_mt2]').val(data.komoditas_mt2);
                    $('#modalCRUD [name=komoditas_mt3]').val(data.komoditas_mt3);

                    // Setup NIK & Desil di Mode Ubah
                    const nikVal = data.nik ? String(data.nik) : '';
                    $('#nik-counter').text(nikVal.length + '/16');
                    if (nikVal.length === 16) {
                        $('#nik-counter').removeClass('text-muted text-danger').addClass('text-success font-weight-bold');
                    }
                    $('#desil').prop('disabled', false);
                    if (data.desil) {
                        $('#desil-status-label').html('<span class="text-success font-weight-bold">Desil ' + escapeHtml(data.desil) + '</span>');
                    } else {
                        $('#desil-status-label').html('<span class="text-muted">Non-DTSEN</span>');
                    }
                    $('#btn-verify-desil')
                        .prop('disabled', false)
                        .removeClass('btn-outline-secondary btn-success btn-warning')
                        .addClass('btn-outline-primary')
                        .html('<i class="fas fa-sync-alt mr-1"></i> Periksa / Sinkron Ulang Data DTSEN');
                    $('#dtsen-verify-feedback').hide().empty();
                    $('#name-dtsen-info').addClass('d-none');

                    // Switch tombol ke mode Ubah
                    $('#modalCRUD .btn-ubah-data').removeClass('d-none');
                    $('#modalCRUD .btn-tambah-data').addClass('d-none');
                });

                // ════════════════════════════════════════════════════════════════════
                // 🔍 FITUR VERIFIKASI NIK TERHADAP DATABASE DTSEN & AUTOCOMPLETE DESIL
                // ════════════════════════════════════════════════════════════════════
                $(document).on('input', '#nik', function () {
                    let val = $(this).val().replace(/\D/g, '').substring(0, 16);
                    $(this).val(val);
                    const len = val.length;
                    $('#nik-counter').text(len + '/16');

                    if (!self.currentFarmer) {
                        // MODE TAMBAH BARU
                        if (len === 16) {
                            $('#nik-counter').removeClass('text-muted text-danger').addClass('text-success font-weight-bold');
                            $('#btn-verify-desil')
                                .prop('disabled', false)
                                .removeClass('btn-outline-secondary btn-success btn-warning')
                                .addClass('btn-primary')
                                .html('<i class="fas fa-search-plus mr-1"></i> Verifikasi DESIL di Database DTSEN &rarr;');
                            $('#nik-hint').html('<i class="fas fa-check-circle text-success"></i> NIK 16 digit lengkap. Klik tombol di bawah untuk verifikasi ke basis data DTSEN.');
                        } else {
                            $('#nik-counter').removeClass('text-success font-weight-bold text-danger').addClass('text-muted');
                            $('#btn-verify-desil')
                                .prop('disabled', true)
                                .removeClass('btn-primary btn-success btn-warning btn-outline-primary')
                                .addClass('btn-outline-secondary')
                                .html('<i class="fas fa-lock mr-1"></i> Masukkan 16 Digit NIK untuk Verifikasi Desil (' + len + '/16)');
                            $('#desil').val('').prop('disabled', true).attr('placeholder', 'Menunggu verifikasi NIK...');
                            $('#desil-status-label').text('Terkunci').removeClass('text-success text-warning').addClass('text-muted');
                            $('#dtsen-verify-feedback').hide().empty();
                            $('#name-dtsen-info').addClass('d-none');
                            $('#nik-hint').html('<i class="fas fa-info-circle"></i> Masukkan 16 digit angka NIK untuk mengaktifkan verifikasi DTSEN.').removeClass('text-success text-danger').addClass('text-muted');
                        }
                    } else {
                        // MODE EDIT DATA
                        if (len === 16) {
                            $('#nik-counter').removeClass('text-muted text-danger').addClass('text-success font-weight-bold');
                            $('#btn-verify-desil').prop('disabled', false).removeClass('btn-outline-secondary').addClass('btn-outline-primary');
                        } else {
                            $('#nik-counter').removeClass('text-success font-weight-bold').addClass('text-muted');
                            $('#btn-verify-desil').prop('disabled', true).removeClass('btn-outline-primary').addClass('btn-outline-secondary');
                        }
                    }
                });

                // Trigger Verifikasi Saat Menekan Tombol Enter di Kolom NIK
                $(document).on('keypress', '#nik', function (e) {
                    if (e.which === 13) {
                        e.preventDefault();
                        if ($(this).val().length === 16 && !$('#btn-verify-desil').prop('disabled')) {
                            $('#btn-verify-desil').click();
                        }
                    }
                });

                // Eksekusi Tombol Verifikasi Desil DTSEN
                $(document).on('click', '#btn-verify-desil', function (e) {
                    e.preventDefault();
                    const nik = $.trim($('#nik').val());
                    if (nik.length !== 16) {
                        showMessage('warning', 'Silakan masukkan 16 digit angka NIK terlebih dahulu.');
                        $('#nik').focus();
                        return;
                    }

                    const btn = $(this);
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa Basis Data DTSEN...');

                    $.ajax({
                        url: '{{ route("dashboard.dtsen-kemiskinan.check-nik") }}',
                        type: 'GET',
                        headers: { 'Authorization': getAuthorization() },
                        data: { nik: nik },
                        dataType: 'json',
                        success: function (res) {
                            btn.prop('disabled', false);

                            if (res.status && res.data && res.data.dtsen) {
                                const dtsen = res.data.dtsen;
                                const desilVal = (dtsen.desil !== null && dtsen.desil !== undefined) ? dtsen.desil : '';

                                // 1. Tombol Menjadi Sukses (Hijau)
                                btn.removeClass('btn-primary btn-outline-secondary btn-warning btn-outline-primary')
                                   .addClass('btn-success')
                                   .html('<i class="fas fa-check-circle mr-1"></i> Terverifikasi DTSEN (Desil ' + (desilVal || '-') + ') — Klik untuk Cek Ulang');

                                // 2. Tampilkan Alert Informasi Autocomplete
                                $('#dtsen-verify-feedback').html(`
                                    <div class="alert alert-success py-2 px-3 mb-2 small border" style="border-radius: 8px;">
                                        <i class="fas fa-check-circle text-success mr-1"></i>
                                        <strong>NIK Terdaftar di Basis Data DTSEN Kemiskinan!</strong><br>
                                        Data <strong>Nama</strong>, <strong>Desil</strong>, <strong>Kecamatan</strong>, dan <strong>Desa</strong> otomatis terisi sesuai database DTSEN. Anda tetap dapat mengubah Kecamatan/Desa bila domisili/lahan petani berbeda.
                                    </div>
                                `).fadeIn();

                                // 3. Autocomplete Nilai Desil
                                $('#desil').prop('disabled', false).val(desilVal);
                                $('#desil-status-label').html('<span class="text-success font-weight-bold"><i class="fas fa-check"></i> DTSEN Desil ' + desilVal + '</span>');

                                // 4. Autocomplete Kolom Nama
                                if (dtsen.name) {
                                    $('#name').val(dtsen.name);
                                    $('#name-dtsen-info').removeClass('d-none');
                                }

                                // 5. Autocomplete Kecamatan & Desa
                                if (dtsen.district) {
                                    applyDtsenLocation(dtsen.district, dtsen.subdistrict);
                                }

                                showMessage('success', 'NIK terverifikasi di DTSEN! Data nama, desil, kecamatan & desa otomatis terisi.');
                            } else {
                                // NIK TIDAK DITEMUKAN DI DTSEN
                                btn.removeClass('btn-primary btn-outline-secondary btn-success btn-outline-primary')
                                   .addClass('btn-warning')
                                   .html('<i class="fas fa-exclamation-triangle mr-1"></i> NIK Tidak Ditemukan di DTSEN — Silakan Input Manual');

                                $('#dtsen-verify-feedback').html(`
                                    <div class="alert alert-warning py-2 px-3 mb-2 small border" style="border-radius: 8px;">
                                        <i class="fas fa-exclamation-triangle text-warning mr-1"></i>
                                        <strong>NIK Tidak Ditemukan di Basis Data DTSEN Kemiskinan.</strong><br>
                                        Kolom <strong>Desil</strong> kini terbuka. Silakan masukkan angka Desil (1-10) atau kosongkan bila Non-DTSEN, lalu isi data lainnya secara manual.
                                    </div>
                                `).fadeIn();

                                // Buka kolom desil manual
                                $('#desil').prop('disabled', false).val('').attr('placeholder', 'Masukkan Angka Desil (1-10) atau kosongkan bila Non-DTSEN');
                                $('#desil-status-label').html('<span class="text-warning font-weight-bold">Input Manual</span>');
                                $('#name-dtsen-info').addClass('d-none');

                                showMessage('info', 'NIK tidak ditemukan di DTSEN. Kolom Desil dibuka untuk input manual.');
                                $('#desil').focus();
                            }
                        },
                        error: function (xhr) {
                            btn.prop('disabled', false)
                               .removeClass('btn-primary btn-success btn-outline-secondary')
                               .addClass('btn-warning')
                               .html('<i class="fas fa-exclamation-circle mr-1"></i> Gagal Memeriksa DTSEN — Buka Input Manual');

                            $('#dtsen-verify-feedback').html(`
                                <div class="alert alert-secondary py-2 px-3 mb-2 small border" style="border-radius: 8px;">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Terjadi kendala saat menghubungi database DTSEN. Kolom Desil dibuka untuk pengisian manual.
                                </div>
                            `).fadeIn();

                            $('#desil').prop('disabled', false).attr('placeholder', 'Masukkan Angka Desil (1-10) manual');
                            $('#desil-status-label').html('<span class="text-secondary font-weight-bold">Manual</span>');
                        }
                    });
                });

                $(document).on('click', '.btn-ubah-data', (e) => {
                    e.preventDefault();
                    setLoading($(e.currentTarget), true);
                    const data = {
                        name: $('#modalCRUD [name=name]').val(),
                        nik: $('#modalCRUD [name=nik]').val(),
                        id_subdistrict: $('#modalCRUD [name=subdistric]').val(),
                        desil: $('#modalCRUD [name=desil]').val(),
                        address: $('#modalCRUD [name=address]').val(),
                        subsektor: $('#modalCRUD [name=subsektor]').val(),
                        farmer_group: $('#modalCRUD [name=farmer_group]').val(),
                        land_area: $('#modalCRUD [name=land_area]').val(),
                        komoditas_mt1: $('#modalCRUD [name=komoditas_mt1]').val(),
                        komoditas_mt2: $('#modalCRUD [name=komoditas_mt2]').val(),
                        komoditas_mt3: $('#modalCRUD [name=komoditas_mt3]').val(),
                    };
                    this.updateFarmer(this.currentFarmer.id, data, () => setLoading($(e.currentTarget), false));
                });

                $(document).on('click', '.btn-hapus', (e) => {
                    const data = decodeData($(e.currentTarget).attr('data-farmer'));
                    this.currentFarmer = data;
                    Swal.fire({
                        title: `Ingin menghapus "${data.name}"?`,
                        text: "Data yang dihapus tidak dapat dipulihkan!",
                        icon: "warning",
                        showCancelButton: true,
                        confirmButtonText: "Hapus!",
                        cancelButtonText: "Batal",
                        customClass: {
                            confirmButton: "btn btn-primary me-2",
                            cancelButton: "btn btn-label-secondary"
                        },
                        buttonsStyling: false
                    }).then((result) => {
                        if (result.value) {
                            this.deleteFarmer(data.id);
                        }
                    });
                });

                // Quick Filter Pills Handler
                $(document).on('click', '.quick-pill', function() {
                    $('.quick-pill').removeClass('active');
                    $(this).addClass('active');
                    const filter = $(this).data('filter');
                    const table = $(".table-main table.table").DataTable();
                    if (filter === 'all') {
                        table.search('').columns().search('').draw();
                    } else {
                        table.search(filter).draw();
                    }
                });
            }

            load_farmers() {
                $(".table-main table.table").DataTable().destroy();
                $(".table-main table.table").DataTable({
                    "deferRender": true,
                    "responsive": true,
                    'serverSide': true,
                    'processing': true,
                    "ordering": false,
                    "searching" : true,
                    "ajax": {
                        "url": "{{ route('api.farmers.index') }}",
                        "type": "GET",
                        "headers": {
                            "Authorization": getAuthorization()
                        },
                        "dataSrc": 'data',
                        "error": function(xhr, error, thrown) {
                            if (xhr.status === 401) {
                                console.warn('401 Unauthorized: Sesi atau token login API telah habis.');
                            } else {
                                console.error('DataTables error:', xhr);
                            }
                        }
                    },
                    "columns": [
                        {
                            data: null,
                            class: 'text-center col-no',
                            render: function(data, type, row, meta) {
                                return meta.row + meta.settings._iDisplayStart + 1 + '.';
                            }
                        },
                        {
                            data: null,
                            render: res => escapeHtml(res.subdistrict && res.subdistrict.district ? res.subdistrict.district.name : '-')
                        },
                        {
                            data: null,
                            render: res => escapeHtml(res.subdistrict ? res.subdistrict.name : '-')
                        },
                        {
                            data: 'farmer_group',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: 'name',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: 'nik',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: 'desil',
                            class: 'text-center col-desil',
                            render: data => data ? `<strong>${escapeHtml(data)}</strong>` : '-'
                        },
                        {
                            data: 'address',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: 'subsektor',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: 'land_area',
                            class: 'text-right col-number font-weight-bold',
                            render: function(data) {
                                return data ? parseFloat(data).toFixed(2) : '0.00';
                            }
                        },
                        {
                            data: 'komoditas_mt1',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: 'komoditas_mt2',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: 'komoditas_mt3',
                            render: data => escapeHtml(data ? data : '-')
                        },
                        {
                            data: null,
                            class: 'text-center col-action',
                            render: function(res) {
                                let btn_ubah = `
                                    <a class="btn btn-action-table btn-action-edit btn-ubah" data-farmer="${encodeData(res)}" data-toggle="modal" data-target="#modalCRUD" title="Edit Data Petani">
                                        <i class="fas fa-pencil-alt text-white" style="font-size: 12px;"></i>
                                    </a>
                                `;
                                let btn_pupuk = `
                                    <a class="btn btn-action-table btn-action-green btn-pupuk" href="{{ route('dashboard.fertilizer.index') }}?nik=${encodeURIComponent(res.nik || '')}" target="_blank" title="Buku Kontrol Pupuk Bersubsidi (e-RDKK & iPubers)" style="background-color: #059669; border-color: #059669; margin: 0 3px;">
                                        <i class="fas fa-leaf text-white" style="font-size: 12px;"></i>
                                    </a>
                                `;
                                let btn_hapus = `
                                    <a class="btn btn-action-table btn-action-delete btn-hapus" data-farmer="${encodeData(res)}" href="javascript:void(0)" title="Hapus Data Petani">
                                        <i class="fas fa-trash-alt text-white" style="font-size: 12px;"></i>
                                    </a>
                                `;
                                return `<div class="d-inline-flex align-items-center justify-content-center">${btn_ubah}${btn_pupuk}${btn_hapus}</div>`;
                            }
                        }
                    ]
                });
            }

            createFarmer(data, callback) {
                const url = `{{ route('api.farmers.store') }}`;
                apiRequest('POST', url, data, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_farmers();
                    }
                    if (callback) callback();
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    } else {
                        console.error('Error:', status);
                    }
                    if (callback) callback();
                });
            }

            updateFarmer(id, data, callback) {
                const url = `{{ route('api.farmers.update', ['farmer' => ':farmer']) }}`.replace(':farmer', id);
                apiRequest('PUT', url, data, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_farmers();
                    }
                    if (callback) callback();
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    }
                    if (callback) callback();
                });
            }

            deleteFarmer(id) {
                const url = `{{ route('api.farmers.destroy', ['farmer' => ':farmer']) }}`.replace(':farmer', id);
                apiRequest('DELETE', url, {}, (res) => {
                    if (res.status) {
                        showMessage('success', res.message);
                        this.load_farmers();
                    }
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    }
                });
            }
        }

        // ==========================================
        // 📍 LOAD DROPDOWN BERTINGKAT (1. Kecamatan)
        // ==========================================
        function loadDistrictsForFarmerForm() {
            const districtSelect = $('#inputDistrict');
            if (districtSelect.length === 0) return;

            $.ajax({
                url: '/api/distric',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                dataType: 'json',
                success: function (response) {
                    districtSelect.empty();
                    districtSelect.append('<option value="" disabled selected>Pilih Kecamatan</option>');

                    const list = response.data ? response.data : response;
                    $.each(list, function (i, item) {
                        districtSelect.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                    districtSelect.trigger('change.select2');
                },
                error: function (xhr) {
                    console.error('Gagal load kecamatan:', xhr);
                    if (xhr.status !== 401) {
                        showMessage('error', 'Gagal memuat daftar kecamatan.');
                    }
                }
            });
        }

        // ==========================================
        // 📍 LOAD DROPDOWN BERTINGKAT (2. Desa)
        // ==========================================
        function loadSubdistrictsForFarmerForm(districtId) {
            const subdistrictSelect = $('#inputSubdistrict');
            if (subdistrictSelect.length === 0) return;

            subdistrictSelect.empty();
            subdistrictSelect.prop('disabled', true);

            // Reset Poktan juga saat Kecamatan berganti
            $('#farmer_group').empty().append('<option value="" disabled selected>Pilih Desa dulu</option>').prop('disabled', true).trigger('change.select2');

            if (!districtId) {
                subdistrictSelect.append('<option value="" disabled selected>Pilih Kecamatan dulu</option>');
                subdistrictSelect.trigger('change.select2');
                return;
            }

            subdistrictSelect.append('<option value="" disabled selected>Memuat desa...</option>');
            subdistrictSelect.trigger('change.select2');

            $.ajax({
                url: '/api/subdistric',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                data: { id_district: districtId },
                dataType: 'json',
                success: function (response) {
                    subdistrictSelect.empty();
                    subdistrictSelect.append('<option value="" disabled selected>Pilih Desa</option>');

                    const list = response.data ? response.data : response;
                    if (Array.isArray(list) && list.length > 0) {
                        $.each(list, function (i, item) {
                            subdistrictSelect.append(`<option value="${item.id}">${item.name}</option>`);
                        });
                    } else {
                        subdistrictSelect.append('<option value="" disabled selected>Tidak ada desa di kecamatan ini</option>');
                    }
                    subdistrictSelect.prop('disabled', false);
                    subdistrictSelect.trigger('change.select2');
                },
                error: function (xhr) {
                    console.error('Gagal load desa:', xhr);
                    showMessage('error', 'Gagal memuat daftar desa.');
                    subdistrictSelect.empty();
                    subdistrictSelect.append('<option value="" disabled selected>Gagal memuat desa</option>');
                }
            });
        }

        // ==========================================
        // 📍 LOAD DROPDOWN BERTINGKAT (3. Poktan - Autocomplete/Tags)
        // ==========================================
        function loadFarmerGroupsForForm(subdistrictId) {
            const groupSelect = $('#farmer_group');
            if (groupSelect.length === 0) return;

            groupSelect.empty();
            groupSelect.prop('disabled', true);

            if (!subdistrictId) {
                groupSelect.append('<option value="" disabled selected>Pilih Desa dulu</option>');
                groupSelect.trigger('change.select2');
                return;
            }

            groupSelect.append('<option value="" disabled selected>Memuat Kelompok Tani...</option>');
            groupSelect.trigger('change.select2');

            $.ajax({
                url: '/api/farmer-groups-list',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                data: { id_subdistricts: subdistrictId },
                dataType: 'json',
                success: function (response) {
                    groupSelect.empty();
                    groupSelect.append('<option value="" disabled selected>Pilih atau ketik Kelompok Tani</option>');

                    const list = response.data ? response.data : response;
                    if (Array.isArray(list) && list.length > 0) {
                        $.each(list, function (i, item) {
                            const groupName = item.name ? item.name : item;
                            groupSelect.append(`<option value="${groupName}">${groupName}</option>`);
                        });
                    }

                    groupSelect.prop('disabled', false);

                    // Re-inisialisasi Select2 dengan Tagging
                    groupSelect.select2({
                        width: '100%',
                        dropdownParent: $('#modalCRUD'),
                        tags: true,
                        placeholder: 'Pilih atau ketik nama Poktan baru'
                    });

                    groupSelect.trigger('change.select2');
                },
                error: function (xhr) {
                    console.error('Gagal load Poktan:', xhr);
                    groupSelect.empty();
                    groupSelect.append('<option value="" disabled selected>Pilih atau ketik Kelompok Tani</option>');
                    groupSelect.prop('disabled', false);
                    
                    groupSelect.select2({
                        width: '100%',
                        dropdownParent: $('#modalCRUD'),
                        tags: true
                    });
                }
            });
        }

        // ==========================================
        // 📍 AUTOCOMPLETE KECAMATAN & DESA DARI DTSEN
        // ==========================================
        function applyDtsenLocation(districtName, subdistrictName) {
            if (!districtName) return;

            const districtSelect = $('#inputDistrict');
            let matchedDistrictId = null;
            const targetDistrict = $.trim(districtName).toUpperCase();

            districtSelect.find('option').each(function () {
                const optText = $.trim($(this).text()).toUpperCase();
                if (optText === targetDistrict) {
                    matchedDistrictId = $(this).val();
                    return false;
                }
            });

            if (matchedDistrictId) {
                districtSelect.val(matchedDistrictId).trigger('change.select2').trigger('change');

                if (subdistrictName) {
                    const targetSubdistrict = $.trim(subdistrictName).toUpperCase();
                    let attempts = 0;
                    const checkSubdistrictInterval = setInterval(() => {
                        attempts++;
                        const subdistrictSelect = $('#inputSubdistrict');

                        if (!subdistrictSelect.prop('disabled') && subdistrictSelect.find('option').length > 1) {
                            clearInterval(checkSubdistrictInterval);

                            let matchedSubdistrictId = null;
                            subdistrictSelect.find('option').each(function () {
                                const optText = $.trim($(this).text()).toUpperCase();
                                if (optText === targetSubdistrict) {
                                    matchedSubdistrictId = $(this).val();
                                    return false;
                                }
                            });

                            if (matchedSubdistrictId) {
                                subdistrictSelect.val(matchedSubdistrictId).trigger('change.select2').trigger('change');
                            }
                        }

                        if (attempts > 35) {
                            clearInterval(checkSubdistrictInterval);
                        }
                    }, 100);
                }
            }
        }

        // ==========================================
        // 🚀 DOCUMENT READY
        // ==========================================
        $(document).ready(function() {
            window.farmerManager = new FarmerManager();

            // Load Awal Kecamatan
            loadDistrictsForFarmerForm();

            // Event Listeners Kaskade
            $(document).on('change', '#inputDistrict', function () {
                const districtId = $(this).val();
                loadSubdistrictsForFarmerForm(districtId);
            });

            $(document).on('change', '#inputSubdistrict', function () {
                const subdistrictId = $(this).val();
                loadFarmerGroupsForForm(subdistrictId);
            });

            // File Upload Excel
            let UploadFile = new FileUpload('#file--upload', {
                accept: ['xlsx'],
                maxSize: 20,
                maxFile: 1
            });

            // Submit Handler Import Excel
            $(document).on('submit', '#modalImport form', function(e) {
                e.preventDefault();
                setLoading($('#modalImport form [type=submit]'), true);
                if (UploadFile.getValue() == null) {
                    setLoading($('#modalImport form [type=submit]'), false);
                    showMessage('error', 'File tidak ditemukan! Pilih file terlebih dahulu.');
                    return;
                }

                let data = { file: UploadFile.getValue().file };

                const url = `{{ route('api.farmers.import') }}`;
                apiRequest('POST', url, data, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        window.farmerManager.load_farmers();
                        UploadFile.clear();
                    }
                    setLoading($('#modalImport form [type=submit]'), false);
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    } else {
                        console.error('Error:', status);
                    }
                    setLoading($('#modalImport form [type=submit]'), false);
                });
            });
        });
    </script>
@endpush