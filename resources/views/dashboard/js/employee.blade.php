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

        class EmployeeManager {
            constructor() {
                this.init();
            }

            init() {
                this.load_employeee();
                this.bindEvents();
            }

            bindEvents() {
                $(document).on('click', '.btn-tambah', () => {
                    console.log('Tombol tambah diklik');
                    $('#modalCRUD .nama').html('');
                    $('#modalCRUD form')[0].reset();
                    $('#subdistrict_ids').empty(); // Kosongkan opsi desa saat tambah baru
                    $('#modalCRUD [name=kategori_jabatan]').val('Penyuluh Pertanian (PPL)');
                    // Setting Konfirmasi
                    $('#modalCRUD .btn-tambah-data').removeClass('d-none');
                    $('#modalCRUD .btn-ubah-data').addClass('d-none');
                });

                $(document).on('click', '.btn-tambah-data', (e) => {
                    setLoading($(e.currentTarget), true);
                    const data = {
                        name: $('#modalCRUD [name=name]').val(),
                        email: $('#modalCRUD [name=email]').val(),
                        password: $('#modalCRUD [name=password]').val(),
                        role: $('#modalCRUD [name=role]').val(),
                        kategori_jabatan: $('#modalCRUD [name=kategori_jabatan]').val() || 'Penyuluh Pertanian (PPL)',
                        id_district: $('#modalCRUD [name=id_district]').val() || '',
                        subdistrict_ids: $('#modalCRUD #subdistrict_ids').val() || [] // MENGIRIM ARRAY DESA
                    };
                    this.createEmployee(data, () => setLoading($(e.currentTarget), false));
                });

                $(document).on('click', '.btn-ubah', (e) => {
                    const data = decodeData($(e.currentTarget).attr('data-employee'));
                    this.currentEmployee = data;
                    $('#modalCRUD [name=name]').val(data.name);
                    $('#modalCRUD [name=email]').val(data.email);
                    $('#modalCRUD [name=password]').val(''); // Kosongkan password saat edit
                    $('#modalCRUD [name=role]').val(data.role).trigger('change');
                    $('#modalCRUD [name=kategori_jabatan]').val(data.kategori_jabatan || 'Penyuluh Pertanian (PPL)');
                    $('#modalCRUD [name=id_district]').val(data.id_district);

                    // Memuat desa untuk kecamatan pegawai ini dan mencentang yang sudah dipegang
                    if (data.id_district) {
                        this.loadSubdistricts(data.id_district, data.subdistrict_ids || []);
                    } else {
                        $('#subdistrict_ids').empty();
                    }

                    $('#modalCRUD .btn-ubah-data').removeClass('d-none');
                    $('#modalCRUD .btn-tambah-data').addClass('d-none');
                });

                $(document).on('click', '.btn-ubah-data', (e) => {
                    setLoading($(e.currentTarget), true);
                    const data = {
                        name: $('#modalCRUD [name=name]').val(),
                        email: $('#modalCRUD [name=email]').val(),
                        password: $('#modalCRUD [name=password]').val(),
                        role: $('#modalCRUD [name=role]').val(),
                        kategori_jabatan: $('#modalCRUD [name=kategori_jabatan]').val() || 'Penyuluh Pertanian (PPL)',
                        id_district: $('#modalCRUD [name=id_district]').val() || '',
                        subdistrict_ids: $('#modalCRUD #subdistrict_ids').val() || [] // MENGIRIM ARRAY DESA SAAT UPDATE
                    };
                    this.updateEmployee(this.currentEmployee.id, data, () => setLoading($(e.currentTarget), false));
                });

                $(document).on('click', '.btn-hapus', (e) => {
                    const data = decodeData($(e.currentTarget).attr('data-employee'));
                    this.currentEmployee = data;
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
                            this.deleteEmployee(data.id);
                        }
                    });
                });

                // EVENT BARU: Ketika Dropdown Kecamatan Diubah, Muat Desa Terkait
                $(document).on('change', '#filter-district', (e) => {
                    const districtId = $(e.currentTarget).val();
                    if (districtId) {
                        this.loadSubdistricts(districtId, []);
                    } else {
                        $('#subdistrict_ids').empty();
                    }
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

            // FUNGSI UTAMA: Menembak rute dengan ejaan typo bawaan api.php (subdisctric)
            loadSubdistricts(districtId, selectedIds) {
                $.ajax({
                    // Menembak ke rute murni baru yang terbebas dari aturan apiResource
                    url: `/api/ambil-desa?id_district=${districtId}`, 
                    method: 'GET',
                    headers: {
                        'Authorization': getAuthorization()
                    },
                    success: function(res) {
                        var subdistrictSelect = $('#subdistrict_ids');
                        subdistrictSelect.empty();

                        var responseData = res.data ? res.data : res;

                        $.each(responseData, function(index, subdistrict) {
                            const isSelected = selectedIds.includes(subdistrict.id) ? 'selected' : '';
                            subdistrictSelect.append(`<option value="${subdistrict.id}" ${isSelected}>${subdistrict.name}</option>`);
                        });
                    },
                    error: function(xhr, status, error) {
                        console.error('Error memuat desa:', error);
                    }
                });
            }
            
            load_employeee() {
                $(".table-main table.table").DataTable().destroy();
                $(".table-main table.table").DataTable({
                    "deferRender": true,
                    "responsive": true,
                    'serverSide': true,
                    'processing': true,
                    "ordering": false,
                    "searching": true,
                    "ajax": {
                        "url": "{{ route('api.employee.index') }}",
                        "type": "GET",
                        "headers": {
                            "Authorization": getAuthorization()
                        },
                        "dataSrc": function(json) {
                            console.log(json);
                            return json.data;
                        }
                    },
                    "columns": [{
                            data: null,
                            render: function(data, type, row, meta) {
                                return meta.row + meta.settings._iDisplayStart + 1 + '.';
                            }
                        },
                        {
                            data: 'name',
                            render: function(data) {
                                return escapeHtml(data || '-');
                            }
                        },
                        {
                            data: 'email',
                            render: function(data) {
                                return escapeHtml(data || '-');
                            }
                        },
                        {
                            data: 'role',
                            render: function(data, type, row) {
                                if (data == 1) {
                                    return '<span class="badge badge-primary">Admin Kabupaten</span>';
                                } else if (data == 2) {
                                    return '<span class="badge badge-secondary">Admin Kecamatan</span>';
                                } else {
                                    return '<span class="badge badge-light">Unknown Role</span>';
                                }
                            }
                        },
                        {
                            data: 'kategori_jabatan',
                            render: function(data, type, row) {
                                if (!data) return '<span class="badge badge-light text-muted">-</span>';
                                const safeJabatan = escapeHtml(data);
                                if (data === 'Koordinator BPP') {
                                    return `<span class="badge" style="background-color: #059669; color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 6px;"><i class="fas fa-user-tie mr-1"></i>${safeJabatan}</span>`;
                                } else if (data === 'Dokter Hewan / Medik Veteriner') {
                                    return `<span class="badge" style="background-color: #0284c7; color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 6px;"><i class="fas fa-stethoscope mr-1"></i>${safeJabatan}</span>`;
                                } else if (data === 'Paramedik / Petugas RPH') {
                                    return `<span class="badge" style="background-color: #d97706; color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 6px;"><i class="fas fa-clinic-medical mr-1"></i>${safeJabatan}</span>`;
                                } else if (data === 'Staf Teknis Dinas') {
                                    return `<span class="badge" style="background-color: #64748b; color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 6px;"><i class="fas fa-building mr-1"></i>${safeJabatan}</span>`;
                                } else {
                                    return `<span class="badge" style="background-color: #10b981; color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 6px;"><i class="fas fa-seedling mr-1"></i>${safeJabatan}</span>`;
                                }
                            }
                        },
                        {
                            data: 'district.name',
                            render: function(data, type, row) {
                                if (data === null || data === undefined) {
                                    return '-'; 
                                }
                                return escapeHtml(data); 
                            }
                        },
                        // --- TAMBAHAN BARU ---
                        {
                            data: 'desa_names',
                            render: function(data, type, row) {
                                if (!data || data.trim() === '') {
                                    return '-'; 
                                }
                                // Membuat tampilan menjadi rapi, dipisah koma atau spasi
                                return escapeHtml(data); 
                            }
                        },
                        // ---------------------                        
                        {
                            data: null,
                            render: function(res) {
                                let btn_ubah = `
                                    <a class="btn btn-sm btn-primary mb-1 btn-ubah" data-employee="${encodeData(res)}" data-toggle="modal" data-target="#modalCRUD">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                `;
                                let btn_hapus = `
                                    <a class="btn btn-sm btn-danger mb-1 btn-hapus" data-employee="${encodeData(res)}" href="javascript:void(0)">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                `;
                                return `${btn_ubah} ${btn_hapus}`;
                            }
                        }
                    ]
                });
            }

            createEmployee(data, callback) {
                const url = `{{ route('api.employee.store') }}`;
                apiRequest('POST', url, data, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_employeee();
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

            updateEmployee(id, data, callback) {
                const url = `{{ route('api.employee.update', ['employee' => ':employee']) }}`.replace(':employee', id);
                apiRequest('PUT', url, data, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_employeee();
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

            deleteEmployee(id) {
                const url = `{{ route('api.employee.destroy', ['employee' => ':employee']) }}`.replace(':employee', id);
                apiRequest('DELETE', url, {}, (res) => {
                    if (res.status) {
                        showMessage('success', res.message);
                        this.load_employeee();
                    }
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    }
                });
            }
        }

        $(document).ready(function() {
            window.employeeManager = new EmployeeManager();

            // Mengambil data distrik dan mengisi dropdown
            $.ajax({
                url: '/api/distric',  
                method: 'GET',
                headers: {
                    'Authorization': getAuthorization()  
                },
                success: function(data) {
                    var districtSelect = $('#filter-district');
                    districtSelect.empty().append('<option value="">Pilih Kecamatan</option>'); 

                    $.each(data, function(index, district) {
                        districtSelect.append(`<option value="${district.id}">${district.name}</option>`);
                    });
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    showMessage('error', 'Gagal memuat data distrik. Kesalahan: ' + xhr.responseText);
                }
            });

            // Inisialisasi UploadFile dan events lain
            let UploadFile = new FileUpload('#file--upload', {
                accept: ['xlsx'],
                maxSize: 20,
                maxFile: 1
            });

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
                        window.employeeManager.load_farmers();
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

        $(document).ready(function() {
            $('#role').on('change', function() {
                var selectedRole = $(this).val();

                if (selectedRole == '1') {
                    $('#filter-district').prop('disabled', true);
                    $('#filter-district').val(''); 
                    $('#subdistrict_ids').empty(); // Kosongkan desa jika admin kabupaten
                } else if (selectedRole == '2') {
                    $('#filter-district').prop('disabled', false);
                } else {
                    $('#filter-district').prop('disabled', true);
                    $('#filter-district').val(''); 
                    $('#subdistrict_ids').empty();
                }
            });
        });
    </script>
@endpush