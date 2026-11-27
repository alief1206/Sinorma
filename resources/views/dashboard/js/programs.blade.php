@push('script')
    <script>
        class ProgramManager {
            constructor() {
                this.init();
            }

            init() {
                // Defer init sampai DOM siap
                this.bindEvents();
                this.load_program();
            }

            bindEvents() {
                const self = this;

                // 🆕 Tombol Tambah - Reset semua field
                $(document).on('click', '.btn-tambah', function() {
                    console.log('Tombol tambah diklik');
                    $('#modalCRUD .nama').html('');
                    if ($('#modalCRUD form').length) $('#modalCRUD form')[0].reset();
                    $('#modalCRUD [name=year]').val('');
                    $('#modalCRUD [name=description]').val('');
                    
                    // Reset warna
                    $('#modalCRUD #color').val('#3caea3').trigger('input');
                    $('#modalCRUD #color-text').val('#3caea3');
                    
                    // ════════════════════════════════
                    // 🆕 RESET CHOICES STATUS
                    // ════════════════════════════════
                    if (self.statusChoices) {
                        self.statusChoices.removeActiveItems();
                    }
                    
                    // Tampilkan tombol Tambah, sembunyikan tombol Ubah
                    $('#modalCRUD .btn-tambah-data').removeClass('d-none');
                    $('#modalCRUD .btn-ubah-data').addClass('d-none');
                });

                // 🆕 Submit Tambah
                $(document).on('click', '.btn-tambah-data', function(e) {
                    e.preventDefault();
                    setLoading($(e.currentTarget), true);
                    
                    // ════════════════════════════════
                    // 🆕 AMBIL STATUS DARI CHOICES
                    // ════════════════════════════════
                    let statusValues = self.statusChoices ? self.statusChoices.getValue(true) : [];
                    
                    const data = {
                        name: $('#modalCRUD [name=name]').val(),
                        color: $('#modalCRUD [name=color]').val(),
                        status: statusValues,
                        year: $('#modalCRUD [name=year]').val() || null,
                        description: $('#modalCRUD [name=description]').val() || null,
                    };
                    
                    if (!data.name || data.name.trim() === '') {
                        setLoading($(e.currentTarget), false);
                        showMessage('error', 'Nama program wajib diisi');
                        return;
                    }
                    if (!data.status || data.status.length === 0) {
                        setLoading($(e.currentTarget), false);
                        showMessage('error', 'Pilih minimal satu status');
                        return;
                    }
                    
                    self.createProgram(data, () => setLoading($(e.currentTarget), false));
                });

                // 🆕 Tombol Edit
                $(document).on('click', '.btn-ubah', function(e) {
                    const data = decodeData($(e.currentTarget).attr('data-program'));
                    self.currentProgram = data;

                    console.log("Data program untuk diubah:", data);
                    
                    $('#modalCRUD [name=name]').val(data.name);
                    $('#modalCRUD [name=year]').val(data.year ?? (data.tahun ?? ''));
                    $('#modalCRUD [name=description]').val(data.description ?? '');
                    
                    // Set warna
                    let warnaData = data.color || '#3caea3';
                    $('#modalCRUD #color').val(warnaData);
                    $('#modalCRUD #color-text').val(warnaData);
                    
                    // ════════════════════════════════
                    // 🆕 SET STATUS DI CHOICES
                    // ════════════════════════════════
                    let statusArr = [];
                    if (Array.isArray(data.status)) {
                        statusArr = data.status;
                    } else if (typeof data.status === 'string') {
                        try { statusArr = JSON.parse(data.status); } catch { statusArr = []; }
                    }
                    
                    if (self.statusChoices) {
                        self.statusChoices.removeActiveItems();
                        if (statusArr.length > 0) {
                            statusArr.forEach(val => {
                                self.statusChoices.setChoiceByValue(String(val));
                            });
                        }
                    }

                    // Tampilkan tombol Ubah
                    $('#modalCRUD .btn-ubah-data').removeClass('d-none');
                    $('#modalCRUD .btn-tambah-data').addClass('d-none');
                });

                // 🆕 Submit Ubah
                $(document).on('click', '.btn-ubah-data', function(e) {
                    e.preventDefault();
                    setLoading($(e.currentTarget), true);
                    
                    let statusValues = self.statusChoices ? self.statusChoices.getValue(true) : [];
                    
                    const data = {
                        name: $('#modalCRUD [name=name]').val(),
                        color: $('#modalCRUD [name=color]').val(),
                        status: statusValues,
                        year: $('#modalCRUD [name=year]').val() || null,
                        description: $('#modalCRUD [name=description]').val() || null,
                    };
                    
                    if (!data.name || data.name.trim() === '') {
                        setLoading($(e.currentTarget), false);
                        showMessage('error', 'Nama program wajib diisi');
                        return;
                    }
                    if (!data.status || data.status.length === 0) {
                        setLoading($(e.currentTarget), false);
                        showMessage('error', 'Pilih minimal satu status');
                        return;
                    }
                    
                    self.updateProgram(self.currentProgram.id, data, () => setLoading($(e.currentTarget), false));
                });

                // 🆕 Tombol Hapus
                $(document).on('click', '.btn-hapus', function(e) {
                    const data = decodeData($(e.currentTarget).attr('data-program'));
                    self.currentProgram = data;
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
                            self.deleteProgram(data.id);
                        }
                    });
                });

                // Quick Filter Pills Handler (Tahun & Status)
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

            load_program() {
                const self = this;
                
                if ($.fn.DataTable.isDataTable(".table-main table.table")) {
                    $(".table-main table.table").DataTable().destroy();
                }
                
                $(".table-main table.table").DataTable({
                    "deferRender": true,
                    "responsive": true,
                    'serverSide': true,
                    'processing': true,
                    "ordering": false,
                    "searching": true,
                    "lengthMenu": [[10, 25, 50, 100], [10, 25, 50, 100]],
                    "ajax": {
                        "url": "{{ route('api.programs.index') }}",
                        "type": "GET",
                        "headers": {
                            "Authorization": getAuthorization()
                        },
                        "dataSrc": function(json) {
                            console.log('Programs JSON:', json);
                            if (!json.data) return [];
                            return Array.isArray(json.data) ? json.data : [];
                        },
                        "error": function(xhr, error, code) {
                            console.error('DataTable error:', error, code, xhr);
                            showMessage('error', 'Gagal memuat data program: ' + (xhr.responseJSON?.message || code));
                        }
                    },
                    "columns": [
                        {
                            data: null,
                            orderable: false,
                            render: function(data, type, row, meta) {
                                return meta.row + meta.settings._iDisplayStart + 1 + '.';
                            }
                        },
                        { 
                            data: 'name',
                            render: function(data) {
                                return `<strong>${escapeHtml(data || '-')}</strong>`;
                            }
                        },
                        {
                            data: 'status',
                            render: function(data) {
                                let arr = [];
                                if (Array.isArray(data)) {
                                    arr = data;
                                } else if (typeof data === 'string') {
                                    try { arr = JSON.parse(data); } catch { arr = []; }
                                }
                                if (arr.length === 0) return '<span class="text-muted">-</span>';
                                return arr.map(s => `<span class="badge badge-primary mr-1 mb-1">${escapeHtml(s)}</span>`).join('');
                            }
                        },
                        {
                            data: 'year',
                            render: function(data, type, row) {
                                let tahunData = data ?? (row.tahun ?? null);
                                if (tahunData) {
                                    return `<strong class="text-dark" style="font-size: 13.5px;">${escapeHtml(tahunData)}</strong>`;
                                }
                                let matchYear = row.name ? row.name.match(/\d{4}/) : null;
                                return matchYear ? `<strong class="text-dark">${escapeHtml(matchYear[0])}</strong>` : '<span class="text-muted">-</span>';
                            },
                            className: 'text-center'
                        },
                        {
                            data: 'color',
                            render: function(data) {
                                let warnaData = /^#[0-9A-Fa-f]{3,6}$/.test(String(data || '')) ? String(data) : '#cccccc';
                                return `<div style="width: 24px; height: 24px; background-color: ${warnaData}; border: 1px solid #ddd; margin: 0 auto; border-radius: 4px; cursor: pointer;" title="${escapeHtml(warnaData)}"></div>`;
                            }
                        },
                        {
                            data: 'description',
                            defaultContent: '',
                            render: function(data) {
                                if (!data || data.trim() === '') {
                                    return '<span class="text-muted small"><em>(Tidak ada keterangan)</em></span>';
                                }
                                const maxLen = 100;
                                const truncated = data.length > maxLen ? data.substring(0, maxLen) + '...' : data;
                                return `<span title="${escapeHtml(data)}">${escapeHtml(truncated)}</span>`;
                            },
                            className: 'text-left'
                        },
                        {
                            data: null,
                            orderable: false,
                            render: function(res) {
                                const encoded = encodeData(res || {});
                                return `
                                    <a class="btn btn-sm btn-primary mb-1 btn-ubah" data-program="${encoded}" data-toggle="modal" data-target="#modalCRUD">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    <a class="btn btn-sm btn-danger mb-1 btn-hapus" data-program="${encoded}" href="javascript:void(0)">
                                        <i class="fa fa-trash"></i>
                                    </a>
                                `;
                            }
                        }
                    ]
                });
            }

            // ════════════════════════════════
            // 🆕 API CALLS
            // ════════════════════════════════
            createProgram(data, callback) {
                const url = `{{ route('api.programs.store') }}`;
                apiRequest('POST', url, data, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_program();
                    }
                    if (callback) callback();
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    } else {
                        console.error('Create Error:', status, err);
                        showMessage('error', 'Gagal menambahkan program');
                    }
                    if (callback) callback();
                });
            }

            updateProgram(id, data, callback) {
                const url = `{{ route('api.programs.update', ['program' => ':program']) }}`.replace(':program', id);
                apiRequest('PUT', url, data, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_program();
                    }
                    if (callback) callback();
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    } else {
                        console.error('Update Error:', status, err);
                        showMessage('error', 'Gagal memperbarui program');
                    }
                    if (callback) callback();
                });
            }

            deleteProgram(id) {
                const self = this;
                const url = `{{ route('api.programs.destroy', ['program' => ':program']) }}`.replace(':program', id);
                apiRequest('DELETE', url, {}, (res) => {
                    if (res.status) {
                        showMessage('success', res.message);
                        self.load_program();
                    }
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    } else {
                        console.error('Delete Error:', status, err);
                    }
                });
            }
        }

        // Helper Escaping
        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        // ════════════════════════════════
        // 🆕 DOM READY
        // ════════════════════════════════
        $(document).ready(function() {
            // 1. Inisialisasi Choices untuk STATUS field
            if (document.getElementById('status')) {
                window.programStatusChoices = new Choices('#status', {
                    removeItemButton: true,
                    placeholderValue: 'Pilih Status Program',
                    searchEnabled: false,
                    shouldSort: false,
                    allowHTML: false,
                    allowCreate: false,
                    maxItemCount: 10,
                });
            }

            // 2. Inisialisasi Manager
            if (!window.programManager) {
                window.programManager = new ProgramManager();
                window.programManager.statusChoices = window.programStatusChoices;
            }

            // 3. Color picker handler
            const colorInput = document.getElementById('color');
            const colorTextInput = document.getElementById('color-text');
            
            if (colorInput && colorTextInput) {
                colorTextInput.value = colorInput.value;
                colorInput.addEventListener('input', function() {
                    colorTextInput.value = this.value;
                });
            }

            // 4. Modal close handler
            $('#modalCRUD').on('hidden.bs.modal', function () {
                if (window.programManager) {
                    $(".table-main table.table").DataTable().columns.adjust();
                }
            });
        });
    </script>
@endpush