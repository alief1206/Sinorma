@push('styles')
    <!-- Aset CSS Plugin Fullscreen (Updated to jsDelivr) -->
    <link href="https://cdn.jsdelivr.net/npm/leaflet-fullscreen@1.0.2/dist/leaflet.fullscreen.css" rel="stylesheet" />
    
    <!-- Asset Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    
    <style>
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #e1e5eb !important;
            border-radius: .25rem !important;
            min-height: 38px !important;
            max-height: 38px !important;
            overflow-y: auto !important;
            padding: 2px 6px !important;
            display: flex !important;
            align-items: center !important;
            flex-wrap: nowrap !important;
        }
        .select2-container .select2-search--inline {
            margin-top: 0 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            margin-top: 0 !important;
            padding: 1px 6px !important;
            font-size: 11px !important;
        }
    </style>
@endpush

@push('script')
    <!-- Aset JS Plugin Fullscreen (Updated to jsDelivr) -->
    <script src="https://cdn.jsdelivr.net/npm/leaflet-fullscreen@1.0.2/dist/Leaflet.fullscreen.min.js"></script>

    <!-- Aset Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let markersLayer;
        let globalMap;

        // ==========================================
        // 1. CLASS MANAGER DATA HELPER & CRUD
        // ==========================================
        class DataHelperManager {
            constructor() {
                this.init();
            }

            init() {
                this.load_datahelper();
                this.bindEvents();
            }

            bindEvents() {
                // RESET MODAL TAMBAH DATA
                $(document).on('click', '.btn-tambah', () => {
                    $('#modalCRUD .nama').html('');
                    $('#modalCRUD form')[0].reset();
                    
                    // Reset koordinat hint & feedback
                    if ($('#inputKoordinat').length) {
                        $('#inputKoordinat').val('').css({ 'border-color': '', 'border-width': '', 'background-color': '' });
                    }
                    if (window.datahelperPhotoWidget) {
                        window.datahelperPhotoWidget.reset();
                    }
                    hideCoordinateFeedback();
                    $('#bantuan-coord-status-addon').hide();
                    $('#bantuan-coord-feedback').hide().empty();
                    $('#koordinat-hint').html(
                        '<i class="fas fa-info-circle"></i> Opsional. Jika dikosongkan, peta otomatis pakai titik desa.'
                    ).removeClass('text-success text-warning text-danger').addClass('text-muted');
                    
                    // Reset petani
                    if (window.farmerChoicesSelect) {
                        window.farmerChoicesSelect.removeActiveItems();
                        window.farmerChoicesSelect.clearChoices();
                        window.farmerChoicesSelect.setChoices([{
                            value: '',
                            label: '⏳ Pilih kecamatan dulu',
                            disabled: true
                        }], 'value', 'label', false);
                    }
                    
                    // Hapus lock indicator
                    $('#lock-district-indicator, #lock-subdistrict-indicator').hide();
                    
                    // Reset info kelompok tani
                    $('#info-kelompok-tani-wrapper').hide();
                    
                    // Reset search input
                    $('#inputFarmerSearch').val('');
                    $('#inputFarmerSearchInfo').html(
                        '<i class="fas fa-lock"></i> Pilih <strong>Kecamatan</strong> terlebih dahulu.'
                    );
                    
                    // Reset dropdowns
                    if (window.inputDistrictChoices) {
                        window.inputDistrictChoices.removeActiveItems();
                    }
                    if (window.inputSubdistrictChoices) {
                        window.inputSubdistrictChoices.removeActiveItems();
                    }
                    $('#inputDistrict').val(null).trigger('change');

                    $('#modalCRUD .btn-tambah-data').removeClass('d-none');
                    $('#modalCRUD .btn-ubah-data').addClass('d-none');

                    if ($('#inputProgram option').length <= 1) {
                        loadModalPrograms();
                    }
                });

                // MODUL TERPADU FOTO KEGIATAN + EKSTRAKSI EXIF/OCR + KOMPRESI + KOORDINAT PINTAR
                if (typeof SinormaCoordHelper !== 'undefined' && $('#bantuanPhotoHelperContainer').length) {
                    window.datahelperPhotoWidget = SinormaCoordHelper.mountPhotoCoordWidget({
                        photoContainer: '#bantuanPhotoHelperContainer',
                        coordContainer: '#bantuanCoordHelperContainer',
                        coordInput: '#inputKoordinat',
                        fileInput: '#inputKegiatan',
                        externalGpsButton: '#btn-bantuan-gps',
                        hideInlineGpsButton: true,
                        pasteScopeModal: '#modalCRUD',
                        compact: true,
                        compressUpload: true,
                        autoGpsOnCameraFallback: true,
                        apiEndpoint: "{{ url('/api/coordinate/resolve-link') }}",
                        onCoordinateChange: function () {
                            hideCoordinateFeedback();
                            setTimeout(verifyBantuanCoordinateBoundary, 120);
                        }
                    });
                }

                // SIMPAN DATA BANTUAN
                $(document).on('click', '.btn-tambah-data', async (e) => {
                    e.preventDefault();
                    const button = $(e.currentTarget);
                    if (button.hasClass('disabled')) return;
                    button.addClass('disabled');

                    setLoading(button, true);

                    const rawCoord = ($('#modalCRUD [name=koordinat]').val() || '').trim();
                    if (rawCoord && window.datahelperPhotoWidget && !COORD_PATTERN.test(rawCoord)) {
                        await window.datahelperPhotoWidget.parseCurrentCoordinate();
                    }

                    const data = {
                        farmer_id: $('#modalCRUD [name=farmer_id]').val(),
                        program_id: $('#modalCRUD [name=program_id]').val(),
                        unit: $('#modalCRUD [name=unit]').val(),
                        year: $('#modalCRUD [name=year]').val(),
                        status: $('#modalCRUD [name=status]').val(),
                        satuan: $('#modalCRUD [name=satuan]').val(),
                        koordinat: $('#modalCRUD [name=koordinat]').val(),
                        district_id: $('#modalCRUD [name=district_id]').val() || '',
                        subdistrict_id: $('#modalCRUD [name=subdistrict_id]').val() || '',
                    };

                    this.createDataHelper(data, () => {
                        button.removeClass('disabled');
                        setLoading(button, false);
                    });
                });

                // PERSIAPAN EDIT DATA
                $(document).on('click', '.btn-ubah', (e) => {
                    const data = decodeData($(e.currentTarget).attr('data-bantuan'));
                    this.currentDataHelper = data;

                    if (window.datahelperPhotoWidget) {
                        window.datahelperPhotoWidget.reset();
                        if (data.picture && data.picture !== 'null' && String(data.picture).trim() !== '') {
                            window.datahelperPhotoWidget.setExistingPhoto('/uploads/' + encodeURIComponent(String(data.picture).trim()), 'Foto Kegiatan Tersimpan');
                        }
                    }

                    $('#modalCRUD [name=unit]').val(data.unit);
                    $('#modalCRUD [name=year]').val(data.year);
                    $('#modalCRUD [name=koordinat]').val(data.koordinat).trigger('blur');

                    let valSatuan = (data.satuan && data.satuan !== 'null') ? data.satuan : 'Ha';
                    $('#modalCRUD [name=satuan]').val(valSatuan);

                    if (window.farmerChoicesSelect && data.farmer_id) {
                        let farmerLabel = data.farmer_name ? `${data.farmer_name} (${data.farmer_nik || ''})` : 'Petani Terpilih';
                        
                        window.farmerChoicesSelect.setChoices([{
                            value: data.farmer_id,
                            label: farmerLabel,
                            selected: true
                        }], 'value', 'label', true);
                        
                        window.farmerChoicesSelect.setChoiceByValue(data.farmer_id);
                        showFarmerGroupInfo(data.farmer_id);
                        autoFillAndLockDistrictAndSubdistrict(data.farmer_id);
                    }

                    $('#modalCRUD [name=program_id]').val(data.program_id);
                    
                    $('#modalCRUD .btn-ubah-data').removeClass('d-none');
                    $('#modalCRUD .btn-tambah-data').addClass('d-none');

                    loadStatusByProgram(data.program_id).then(() => {
                        if (data.status) {
                            $('#modalCRUD [name=status]').val(data.status);
                        }
                    });

                    setTimeout(verifyBantuanCoordinateBoundary, 500);
                });

                // UPDATE DATA BANTUAN
                $(document).on('click', '.btn-ubah-data', async (e) => {
                    e.preventDefault();
                    const button = $(e.currentTarget);
                    if (button.hasClass('disabled')) return;
                    button.addClass('disabled');

                    setLoading(button, true);

                    const rawCoord = ($('#modalCRUD [name=koordinat]').val() || '').trim();
                    if (rawCoord && window.datahelperPhotoWidget && !COORD_PATTERN.test(rawCoord)) {
                        await window.datahelperPhotoWidget.parseCurrentCoordinate();
                    }

                    const data = {
                        unit: $('#modalCRUD [name=unit]').val(),
                        year: $('#modalCRUD [name=year]').val(),
                        status: $('#modalCRUD [name=status]').val(),
                        satuan: $('#modalCRUD [name=satuan]').val(),
                        koordinat: $('#modalCRUD [name=koordinat]').val(),
                        district_id: $('#modalCRUD [name=district_id]').val() || '',
                        subdistrict_id: $('#modalCRUD [name=subdistrict_id]').val() || '',
                    };

                    const widgetFile = window.datahelperPhotoWidget ? window.datahelperPhotoWidget.getFile() : null;
                    const fileInput = $('#modalCRUD [name=picture]').prop('files');
                    if (widgetFile instanceof File) {
                        data.picture = widgetFile;
                    } else if (fileInput && fileInput.length > 0) {
                        data.picture = fileInput[0];
                    }

                    this.updateDataHelper(this.currentDataHelper.id, data, () => {
                        button.removeClass('disabled');
                        setLoading(button, false);
                    });
                });

                // HAPUS DATA BANTUAN
                $(document).on('click', '.btn-hapus', (e) => {
                    const data = decodeData($(e.currentTarget).attr('data-bantuan'));
                    this.currentDataHelper = data;
                    Swal.fire({
                        title: `Ingin menghapus data dengan ID "${data.id}"?`,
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
                            this.deleteDataHelper(data.id);
                        }
                    });
                });
            }

            load_datahelper() {
                if (this.table) {
                    this.table.ajax.reload(null, false);
                    return;
                }

                this.table = $(".table-main table.table").DataTable({
                    "deferRender": true,
                    "responsive": false,
                    "scrollX": true,
                    "autoWidth": false,
                    'serverSide': true,
                    'processing': true,
                    "ordering": false,
                    "searching": true,
                    "language": {
                        "processing": '<div class="spinner-border text-success spinner-border-sm" role="status"></div> <span class="ml-2 font-weight-bold text-success">Memuat data bantuan...</span>',
                        "search": "Cari Bantuan:",
                        "searchPlaceholder": "Ketik nama petani / NIK / poktan / program...",
                        "lengthMenu": "Tampilkan _MENU_ baris",
                        "info": "Menampilkan _START_ s/d _END_ dari _TOTAL_ data bantuan",
                        "infoEmpty": "Tidak ada data bantuan",
                        "infoFiltered": "(disaring dari _MAX_ total data)",
                        "zeroRecords": "Tidak ditemukan data bantuan yang sesuai filter",
                        "paginate": {
                            "first": '<i class="fas fa-angle-double-left"></i>',
                            "last": '<i class="fas fa-angle-double-right"></i>',
                            "next": '<i class="fas fa-angle-right"></i>',
                            "previous": '<i class="fas fa-angle-left"></i>'
                        }
                    },
                    "ajax": {
                        "url": "{{ route('api.datahelper.index') }}",
                        "type": "GET",
                        "headers": {
                            "Authorization": getAuthorization()
                        },
                        "data": function(d) {
                            d.selected_districts     = $('#filter-district').val() || [];
                            d.selected_subdistricts  = getActiveSubdistrictValues();
                            d.selected_farmer_groups = $('#filter-farmer-group').val() || [];
                            d.selected_programs      = $('#filter-program').val() || [];
                            d.selected_years         = $('#filter-year').val() || [];
                            return d;
                        },
                        "dataSrc": function(json) {
                            return json.data;
                        }
                    },
                    "columns": [
                        {
                            data: null,
                            className: 'text-center font-weight-bold text-muted',
                            render: function(data, type, row, meta) {
                                return (meta.row + meta.settings._iDisplayStart + 1) + '.';
                            }
                        },
                        {
                            data: 'district',
                            render: function(data) {
                                if (data && data !== 'null' && data !== '-') {
                                    return `<span class="font-weight-bold text-dark">${escapeHtml(data)}</span>`;
                                }
                                return `<span class="text-muted">-</span>`;
                            }
                        },
                        {
                            data: 'subdistrict',
                            render: function(data) {
                                if (data && data !== 'null' && data !== '-') {
                                    return `<span class="badge badge-light border text-dark" style="font-size: 11.5px; font-weight: 500;">${escapeHtml(data)}</span>`;
                                }
                                return `<span class="text-muted">-</span>`;
                            }
                        },
                        {
                            data: 'farmer_name',
                            render: function(data, type, row) {
                                if (!row.farmer_id || !data || data === '-' || data === 'null') {
                                    return `<span class="badge badge-light border text-primary" style="font-size: 11px; padding: 4px 8px; font-weight: 600;">
                                        <i class="fas fa-users text-primary mr-1"></i>Bantuan Poktan
                                    </span>`;
                                }
                                return `<div class="font-weight-bold text-dark" style="font-size: 13px;"><i class="fas fa-user text-muted mr-1"></i>${escapeHtml(data)}</div>`;
                            }
                        },
                        {
                            data: 'farmer_nik',
                            render: function(data) {
                                if (data && data !== 'null' && data !== '-' && String(data).trim() !== '') {
                                    return `<code style="font-size: 11.5px; color: #475569; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;">${escapeHtml(data)}</code>`;
                                }
                                return `<span class="badge badge-light text-muted" style="font-size: 10px;">Lembaga</span>`;
                            }
                        },
                        {
                            data: 'farmer_group',
                            render: function(data) {
                                if (data && data !== 'null' && data !== '-') {
                                    return `<div class="font-weight-bold text-success" style="font-size: 12.5px;"><i class="fas fa-layer-group text-success mr-1"></i>${escapeHtml(data)}</div>`;
                                }
                                return `<span class="text-muted">-</span>`;
                            }
                        },
                        {
                            data: 'program_name',
                            render: function(data, type, row) {
                                let color = row.program_color || '#059669';
                                let name = data ?? '-';
                                return `<span class="badge" style="background-color: ${color}15; color: ${color}; border: 1px solid ${color}40; font-size: 12px; font-weight: 600; padding: 5px 9px;">${escapeHtml(name)}</span>`;
                            }
                        },
                        { 
                            data: 'unit',
                            render: function(data, type, row) {
                                let valUnit = (data !== null && data !== undefined && data !== '') ? data : '-';
                                let valSatuan = (row.satuan && row.satuan !== 'null') ? row.satuan : '';
                                return `<span class="font-weight-bold text-dark">${escapeHtml(String(valUnit))}</span> <small class="text-muted font-weight-bold">${escapeHtml(valSatuan)}</small>`;
                            }
                        },
                        {
                            data: 'year',
                            className: 'text-center',
                            render: function(data) {
                                return `<span class="badge badge-light border text-secondary font-weight-bold" style="font-size: 11.5px;">${escapeHtml(data ?? '-')}</span>`;
                            }
                        },
                        {
                            data: 'status',
                            className: 'text-center',
                            render: function(data) {
                                let val = data ? String(data).trim() : '-';
                                if (/selesai|realisasi|disetujui|cair|diterima/i.test(val)) {
                                    return `<span class="badge px-2 py-1" style="font-size: 11.5px; font-weight: 600; background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;"><i class="fas fa-check-circle mr-1"></i>${escapeHtml(val)}</span>`;
                                } else if (/usulan|pengajuan|verifikasi|proses|persiapan/i.test(val)) {
                                    return `<span class="badge px-2 py-1" style="font-size: 11.5px; font-weight: 600; background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;"><i class="fas fa-clock mr-1"></i>${escapeHtml(val)}</span>`;
                                } else if (/tolak|batal/i.test(val)) {
                                    return `<span class="badge px-2 py-1" style="font-size: 11.5px; font-weight: 600; background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca;"><i class="fas fa-times-circle mr-1"></i>${escapeHtml(val)}</span>`;
                                }
                                return `<span class="badge badge-light border text-dark px-2 py-1" style="font-size: 11.5px;">${escapeHtml(val)}</span>`;
                            }
                        },
                        {
                            data: 'koordinat',
                            render: function(data) {
                                let coord = sanitizeCoordinate(data);
                                if (coord) {
                                    return `<a href="https://maps.google.com/?q=${encodeURIComponent(coord)}" target="_blank" class="badge badge-light border text-success" title="Buka di Google Maps" style="font-size: 11px; font-weight: 500; text-decoration: none; padding: 4px 7px;">
                                        <i class="fas fa-map-pin mr-1 text-danger"></i>${escapeHtml(coord)}
                                    </a>`;
                                }
                                return `<span class="badge badge-light border text-warning" style="font-size: 11px; padding: 4px 7px;">
                                    <i class="fas fa-map-marker-alt mr-1"></i>Default Desa
                                </span>`;
                            }
                        },
                        {
                            data: 'picture',
                            className: 'text-center',
                            render: function(data) {
                                if (data && data !== 'null' && String(data).trim() !== '') {
                                    return `<a href="/uploads/${escapeHtml(data)}" data-lightbox="activity-photo" data-title="Foto Kegiatan">
                                        <img src="/uploads/${escapeHtml(data)}" alt="Foto Kegiatan" style="width: 44px; height: 44px; object-fit: cover; border-radius: 6px; border: 1px solid #e2e8f0; transition: transform 0.2s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'" onerror="this.onerror=null; this.parentElement.innerHTML='<span class=\\'text-danger small\\'><i>Foto rusak</i></span>';">
                                    </a>`;
                                }
                                return `<span class="text-muted" style="font-size: 11px; font-style: italic;"><i class="fas fa-camera-slash mr-1 text-black-50"></i>Belum ada</span>`;
                            }
                        },
                        {
                            data: null,
                            className: 'text-center',
                            render: function(data, type, row) {
                                return `
                                    <div class="d-flex align-items-center justify-content-center" style="gap: 4px;">
                                        <button class="btn btn-outline-primary btn-sm btn-ubah" data-bantuan="${encodeData(row)}" data-toggle="modal" data-target="#modalCRUD" title="Ubah Data" style="padding: 3px 8px; border-radius: 6px;">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-outline-danger btn-sm btn-hapus" data-bantuan="${encodeData(row)}" href="javascript:void(0)" title="Hapus Data" style="padding: 3px 8px; border-radius: 6px;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                `;
                            }
                        }
                    ]
                });
            }

            createDataHelper(data, callback) {
                const url = `{{ route('api.datahelper.store') }}`;
                let formData = new FormData();

                for (let key in data) {
                    if (data.hasOwnProperty(key) && key !== 'picture') {
                        formData.append(key, data[key]);
                    }
                }
                const widgetFile = window.datahelperPhotoWidget ? window.datahelperPhotoWidget.getFile() : null;
                let pictureInput = document.querySelector('input[name="picture"]');
                if (widgetFile instanceof File) {
                    formData.append('picture', widgetFile);
                } else if (pictureInput && pictureInput.files.length > 0) {
                    formData.append('picture', pictureInput.files[0]);
                }

                apiRequest('POST', url, formData, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_datahelper();
                    }
                    if (callback) callback();
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    }
                    if (callback) callback();
                }, {
                    processData: false,
                    contentType: false
                });
            }

            updateDataHelper(id, data, callback) {
                const url = `{{ route('api.datahelper.update', ['datahelper' => ':datahelper']) }}`.replace(':datahelper', id);
                let formData = new FormData();
                for (const key in data) {
                    if (data.hasOwnProperty(key) && key !== 'picture') {
                        formData.append(key, data[key]);
                    }
                }
                if (data.picture && data.picture instanceof File) {
                    formData.append('picture', data.picture);
                }
                formData.append('_method', 'PUT');
                apiRequest('POST', url, formData, (res) => {
                    if (res.status) {
                        $('.btn-close-modal').trigger('click');
                        showMessage('success', res.message);
                        this.load_datahelper();
                    }
                    if (callback) callback();
                }, (xhr, status, err) => {
                    const res = xhr.responseJSON;
                    if (res && !res.status) {
                        showMessage('error', res.message);
                    }
                    if (callback) callback();
                }, {
                    processData: false,
                    contentType: false
                });
            }

            deleteDataHelper(id) {
                const url = `{{ route('api.datahelper.destroy', ['datahelper' => ':datahelper']) }}`.replace(':datahelper', id);
                apiRequest('DELETE', url, null, (res) => {
                    if (res.status) {
                        showMessage('success', res.message);
                        this.load_datahelper();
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
        // 2. FUNGSI INISIALISASI PETA
        // ==========================================
        function initializeMap() {
            var mapEl = $('#map-bantuan');
            if (mapEl.length === 0) return null;

            $('#loading-overlay').show();
            var map = L.map('map-bantuan').setView([-8.2139, 114.3684], 11);

            try {
                map.addControl(new L.Control.Fullscreen({
                    title: { 'false': 'Lihat Layar Penuh', 'true': 'Keluar Layar Penuh' }
                }));
            } catch (e) {
                console.warn('Fullscreen control gagal dimuat:', e);
            }

            // 1. Base Layer OpenStreetMap Standar (Tanpa API Key)
            const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors &copy; SINORMATANI'
            }).addTo(map);

            // 2. Base Layer Citra Satelit Esri (Opsional untuk inspeksi fisik lahan)
            const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: '&copy; Esri World Imagery &copy; SINORMATANI'
            });

            // Kontrol Pemilih Basemap (OSM vs Satelit)
            const baseMaps = {
                "🗺️ Peta Standar (OSM)": osmLayer,
                "🛰️ Citra Satelit (Esri)": satelliteLayer
            };
            L.control.layers(baseMaps, null, { position: 'topright' }).addTo(map);

            $('#loading-overlay').fadeOut();
            markersLayer = L.layerGroup().addTo(map);
            return map;
        }

        // ==========================================
        // 3. FUNGSI PEMUATAN DATA PETA (AJAX + EDIT 4 PATCH)
        // ==========================================
        function loadMapData(map, start = 0, length = 100) {
            if (!map) return;
            $('#loading-overlay').show();

            const districts = $('#filter-map-district').val() || [];
            const years = $('#filter-map-year').val() || [];
            const officers = $('#filter-map-officer').val() || [];
            const programs = $('#filter').val() || [];
            const subdistricts = getActiveSubdistrictValues();
            const farmerGroups = $('#filter-farmer-group').val() || [];

            const queryParams = $.param({
                start: start,
                length: length,
                selected_programs: programs,
                selected_districts: districts,
                selected_subdistricts: subdistricts,
                selected_farmer_groups: farmerGroups,
                selected_years: years,
                selected_officers: officers
            });

            $.ajax({
                url: get_api_url() + `/datahelper?` + queryParams,
                type: 'GET',
                headers: { Authorization: getAuthorization() },
                error: function (err) {
                    $('#loading-overlay').fadeOut();
                    console.error('Error:', err);
                },
                success: function (res) {
                    $('#loading-overlay').fadeOut();
                    
                    if (markersLayer) {
                        markersLayer.clearLayers();
                    }

                    let rawData = res.data ? res.data : (Array.isArray(res) ? res : []);

                    if (rawData && rawData.length > 0) {
                        rawData.forEach(function (item) {
                            let rawCoord = item.koordinat;
                            let finalCoordinate = null;
                            let isDefaultPoktan = false;
                            
                            // 🆕 STEP 1: Sanitize raw coordinate dari input user
                            if (rawCoord && String(rawCoord).trim() !== '' && rawCoord !== 'null') {
                                finalCoordinate = sanitizeCoordinate(String(rawCoord));
                            }
                            
                            // 🆕 STEP 2: Jika koordinat presisi invalid atau kosong → fallback ke poktan
                            if (!finalCoordinate) {
                                if (item.farmer_group_coordinate && 
                                    String(item.farmer_group_coordinate).trim() !== '' && 
                                    item.farmer_group_coordinate !== 'null') {
                                    finalCoordinate = sanitizeCoordinate(String(item.farmer_group_coordinate));
                                    isDefaultPoktan = true;
                                }
                            }
                            
                            // 🆕 STEP 3: Jika masih invalid → fallback ke desa
                            if (!finalCoordinate) {
                                if (item.subdistrict_coordinate && 
                                    String(item.subdistrict_coordinate).trim() !== '' && 
                                    item.subdistrict_coordinate !== 'null') {
                                    finalCoordinate = sanitizeCoordinate(String(item.subdistrict_coordinate));
                                    isDefaultPoktan = true;
                                }
                            }
                            
                            // 🆕 STEP 4: Validasi akhir + render marker
                            if (finalCoordinate && finalCoordinate.includes(',')) {
                                const coords = finalCoordinate.split(',');
                                const lat = parseFloat(coords[0].trim());
                                const lng = parseFloat(coords[1].trim());
                                const color = item.program_color ? item.program_color : '#3caea3';

                                if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                                    const markerRadius = isDefaultPoktan ? 6 : 9;
                                    const markerFillOpacity = isDefaultPoktan ? .6 : .85;
                                    
                                    const marker = L.circleMarker([lat, lng], {
                                        radius: markerRadius,
                                        fillColor: color,
                                        color: isDefaultPoktan ? '#999' : '#000',
                                        weight: 1,
                                        opacity: 1,
                                        fillOpacity: markerFillOpacity
                                    }).addTo(markersLayer);

                                    const statusLokasiBadge = isDefaultPoktan 
                                        ? '<span style="color: #d9534f; font-size: 11px;">⚠️ <b>Lokasi Default</b> (koordinat presisi kosong/invalid)</span>'
                                        : '<span style="color: #5cb85c; font-size: 11px;">✅ <b>Lokasi Presisi</b></span>';

                                    const imageHtml = item.picture && item.picture !== 'null' && item.picture.trim() !== ''
                                        ? `<center><img src="/uploads/${escapeHtml(item.picture)}" style="width: auto; height: 100px; object-fit: cover; border-radius: 4px;" onerror="this.style.display='none'"></center><br>`
                                        : `<div class="text-muted text-center small mb-2"><i>Belum ada foto kegiatan</i></div>`;

                                    const popupContent = `
                                        ${imageHtml}
                                        <strong>Nama Petani:</strong> ${escapeHtml(item.farmer_name ?? '-')}<br>
                                        <strong>NIK Petani:</strong> ${escapeHtml(item.farmer_nik ?? (item.nik ?? '-'))}<br>
                                        <strong>Kelompok Tani:</strong> ${escapeHtml(item.farmer_group ?? '-')}<br>
                                        <strong>Kecamatan:</strong> ${escapeHtml(item.district ?? '-')}<br>
                                        <strong>Desa:</strong> ${escapeHtml(item.subdistrict ?? '-')}<br>
                                        <strong>Program:</strong> ${escapeHtml(item.program_name ?? '-')}<br>
                                        <strong>Bantuan:</strong> ${escapeHtml(String(item.unit ?? '-'))} ${escapeHtml(item.satuan ?? '')}<br>
                                        <strong>Tahun:</strong> ${escapeHtml(item.year ?? (item.tahun ?? '-'))}<br>
                                        <strong>Petugas:</strong> ${escapeHtml(item.officer_name ?? (item.employee_name ?? '-'))}<br>
                                        <strong>Status:</strong> ${escapeHtml(item.status ?? '-')}<br>
                                        <strong>Titik Peta:</strong> ${statusLokasiBadge}<br>
                                        <strong>Koordinat Tersimpan:</strong> <code>${escapeHtml(item.koordinat || '-')}</code>
                                    `;
                                    marker.bindPopup(popupContent);
                                }
                            }
                        });
                    }
                }
            });
        }

        // ==========================================
        // 4. FUNGSI PENDUKUNG FILTER TABEL
        // ==========================================
        function getActiveSubdistrictValues() {
            let result = [];
            let adminVal = $('#filter-subdistrict').val();
            let officerVal = $('#filter-subdistrict2').val();
            if (adminVal && adminVal.length) result = result.concat(adminVal);
            if (officerVal && officerVal.length) result = result.concat(officerVal);
            return result.filter(v => v !== '' && v != null);
        }

        function loadDistrictFilter() {
            $.ajax({
                url: get_api_url() + '/distric',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    let listData = response.data ? response.data : response;
                    let select = $('#filter-district');
                    select.empty();
                    $.each(listData, function(index, item) {
                        select.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                    select.trigger('change.select2');
                }
            });
        }

        function loadSubdistrictFilter(districtIds = []) {
            let select = $('#filter-subdistrict').length ? $('#filter-subdistrict') : $('#filter-subdistrict2');
            select.empty();
            
            let url = get_api_url() + '/subdistric';
            if (districtIds.length > 0) {
                url += '?id_districts=' + districtIds.join(',');
            }

            $.ajax({
                url: url,
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    let listData = response.data ? response.data : response;
                    $.each(listData, function(index, item) {
                        select.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                    select.trigger('change.select2');
                }
            });
        }

        function loadSubdistrictForOfficer() {
            $.ajax({
                url: get_api_url() + '/getDistrictByID',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    let listData = response.data ? response.data : response;
                    let select = $('#filter-subdistrict2');
                    select.empty();
                    $.each(listData, function(index, item) {
                        select.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                    select.trigger('change.select2');
                }
            });
        }

        function loadFarmerGroupFilter(subdistrictIds = []) {
            let url = get_api_url() + '/farmer-groups-list';
            if (subdistrictIds.length > 0) {
                url += '?id_subdistricts=' + subdistrictIds.join(',');
            }
            $.ajax({
                url: url,
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    let listData = response.data ? response.data : response;
                    let select = $('#filter-farmer-group');
                    select.empty();
                    $.each(listData, function(index, item) {
                        let label = item.name;
                        if (item.subdistrict) label += ` — ${item.subdistrict}`;
                        select.append(`<option value="${item.id}">${label}</option>`);
                    });
                    select.trigger('change.select2');
                }
            });
        }

        function loadYearFilter() {
            let select = $('#filter-year');
            select.empty();
            let currentYear = new Date().getFullYear();
            for (let y = currentYear; y >= 2020; y--) {
                select.append(`<option value="${y}">${y}</option>`);
            }
            select.trigger('change.select2');
        }

        function loadProgramFilter() {
            $.ajax({
                url: get_api_url() + '/programs',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    let listData = response.data ? response.data : response;
                    let select = $('#filter-program');
                    select.empty();
                    $.each(listData, function(index, item) {
                        select.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                    select.trigger('change.select2');
                }
            });
        }

        function resetAllFilters() {
            $('#filter-district, #filter-subdistrict, #filter-subdistrict2, #filter-farmer-group, #filter-year, #filter-program').val(null).trigger('change.select2');
            let districtIds = $('#filter-district').val() || [];
            loadSubdistrictFilter(districtIds);
            loadFarmerGroupFilter(getActiveSubdistrictValues());
        }

        // ==========================================
        // 5. CLIENT-SIDE COORDINATE SANITIZER & REALTIME HINT
        // ==========================================
        const COORD_PATTERN = /^[-+]?([1-8]?\d(\.\d+)?|90(\.0+)?),\s*[-+]?(180(\.0+)?|((1[0-7]\d)|([1-9]?\d))(\.\d+)?)$/;
        
        function sanitizeCoordinate(rawValue) {
            if (!rawValue) return null;
            let coord = String(rawValue).trim();
            if (coord === '') return null;
            
            coord = coord.replace(/\s+/g, ' ');
            coord = coord.replace(/^([-+]?\d+(?:\.\d+)?)\.\s+([-+]?\d+(?:\.\d+)?)$/, '$1, $2');
            coord = coord.replace(/\s*\.\s*\.\s*/g, '. ');
            coord = coord.replace(/,{2,}/g, ',');
            coord = coord.replace(/[;|]/g, ',');
            
            if (coord.indexOf(',') === -1 && /^[-+]?\d+(?:\.\d+)?\s+[-+]?\d+(?:\.\d+)?$/.test(coord)) {
                coord = coord.replace(/\s+/, ', ');
            }
            
            coord = coord.trim().replace(/^[\s,.]+|[\s,.]+$/g, '');
            coord = coord.replace(/,\s*/g, ', ');
            
            return COORD_PATTERN.test(coord) ? coord : null;
        }

        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function showCoordinateFeedback(type, html) {
            const $fb = $('#koordinat-feedback');
            $fb.removeClass('text-success text-warning text-danger');
            if (type === 'success') $fb.addClass('text-success');
            else if (type === 'warning') $fb.addClass('text-warning');
            else if (type === 'danger') $fb.addClass('text-danger');
            $fb.html(html).show();
        }

        function hideCoordinateFeedback() {
            $('#koordinat-feedback').hide().html('');
        }

        let bantuanCoordCheckTimeout = null;

        function verifyBantuanCoordinateBoundary() {
            clearTimeout(bantuanCoordCheckTimeout);
            bantuanCoordCheckTimeout = setTimeout(() => {
                const $coordInput = $('#inputKoordinat');
                const $feedback = $('#bantuan-coord-feedback');
                const $addon = $('#bantuan-coord-status-addon');
                const $icon = $('#bantuan-coord-status-icon');
                const coordVal = $coordInput.val() ? $coordInput.val().trim() : '';
                const subId = $('#inputSubdistrict').val();

                // Reset styling jika kosong
                if (!coordVal) {
                    $coordInput.css({ 'border-color': '', 'border-width': '', 'background-color': '' });
                    $feedback.hide().empty();
                    $addon.hide();
                    return;
                }

                if (!subId) {
                    $coordInput.css({ 'border-color': '', 'border-width': '', 'background-color': '' });
                    $addon.hide();
                    $feedback.html('<span class="text-muted"><i class="fas fa-info-circle mr-1"></i>Pilih Desa atau Petani terlebih dahulu untuk memverifikasi batas koordinat.</span>').show();
                    return;
                }

                if (!coordVal.includes(',')) {
                    $coordInput.css({ 'border-color': '#dc3545', 'border-width': '2px', 'background-color': '#fff5f5' });
                    $addon.show();
                    $icon.html('<i class="fas fa-times-circle text-danger" style="font-size: 16px;"></i>');
                    $feedback.html('<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>Format harus: Latitude, Longitude (contoh: -8.428564, 114.230966)</span>').show();
                    return;
                }

                $feedback.html('<span class="text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Memeriksa kesesuaian batas desa...</span>').show();

                $.ajax({
                    url: '/api/farmer-groups-check-coordinate',
                    type: 'POST',
                    headers: { Authorization: getAuthorization() },
                    data: {
                        id_subdistrict: subId,
                        coordinate: coordVal
                    },
                    success: function(res) {
                        if (res.status === 'inside') {
                            // 🟢 DIDALAM BATAS DESA: HIJAU
                            $coordInput.css({ 'border-color': '#10b981', 'border-width': '2px', 'background-color': '#f0fdf4' });
                            $addon.show();
                            $icon.html('<i class="fas fa-check-circle text-success" style="font-size: 16px;"></i>');
                            $feedback.html(`<span class="text-success"><i class="fas fa-check-circle mr-1"></i>${escapeHtml(res.message)}</span>`).show();
                        } else if (res.status === 'outside') {
                            // 🟠 KELUAR BATAS DESA: ORANGE
                            $coordInput.css({ 'border-color': '#f59e0b', 'border-width': '2px', 'background-color': '#fffbeb' });
                            $addon.show();
                            $icon.html('<i class="fas fa-exclamation-triangle" style="color: #f59e0b; font-size: 15px;"></i>');
                            $feedback.html(`<span style="color: #d97706 !important;"><i class="fas fa-exclamation-triangle mr-1"></i>${escapeHtml(res.message)}</span>`).show();
                        } else {
                            $coordInput.css({ 'border-color': '', 'border-width': '', 'background-color': '' });
                            $feedback.html(`<span class="text-muted">${escapeHtml(res.message)}</span>`).show();
                        }
                    },
                    error: function(xhr) {
                        const err = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Format koordinat tidak valid.';
                        $coordInput.css({ 'border-color': '#dc3545', 'border-width': '2px', 'background-color': '#fff5f5' });
                        $feedback.html(`<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>${escapeHtml(err)}</span>`).show();
                    }
                });
            }, 300);
        }

        // AUTO-FIX ON BLUR
        $(document).on('blur', '#inputKoordinat', function () {
            const $field = $(this);
            const original = $field.val();
            if (!original || original.trim() === '') {
                hideCoordinateFeedback();
                verifyBantuanCoordinateBoundary();
                return;
            }

            // Jika format non-DD (Shareloc URL, DMS, UTM, TM3), biarkan SinormaCoordHelper mengonversi
            if (/https?:\/\/|°|UTM|TM-?3/i.test(original)) {
                hideCoordinateFeedback();
                return;
            }

            const cleaned = sanitizeCoordinate(original);
            if (cleaned && cleaned !== original.trim()) {
                $field.val(cleaned);
                showCoordinateFeedback('success',
                    `<i class="fas fa-magic"></i> Otomatis dikoreksi menjadi: <code>${escapeHtml(cleaned)}</code>`);
            } else if (cleaned) {
                showCoordinateFeedback('success',
                    `<i class="fas fa-check-circle"></i> Format koordinat valid`);
            } else {
                hideCoordinateFeedback();
            }

            verifyBantuanCoordinateBoundary();
        });

        // REALTIME HINT SAAT MENGETIK
        $(document).on('input', '#inputKoordinat', function () {
            const val = $(this).val().trim();
            const $hint = $('#koordinat-hint');
            if (val === '') {
                $hint.html('<i class="fas fa-info-circle"></i> Opsional. Jika dikosongkan, peta otomatis pakai titik desa.');
                $hint.removeClass('text-danger text-warning text-success').addClass('text-muted');
                hideCoordinateFeedback();
            } else if (COORD_PATTERN.test(val)) {
                $hint.html('<i class="fas fa-check-circle text-success"></i> Format valid');
                $hint.removeClass('text-danger text-warning text-muted').addClass('text-success');
                hideCoordinateFeedback();
                verifyBantuanCoordinateBoundary();
            } else if (/https?:\/\/|°|UTM|TM-?3/i.test(val)) {
                $hint.html('<i class="fas fa-magic text-info"></i> Terdeteksi format Shareloc / DMS / Proyeksi — klik <strong>Konversi</strong> atau keluar kolom untuk konversi otomatis.');
                $hint.removeClass('text-danger text-warning text-success').addClass('text-muted');
                hideCoordinateFeedback();
            } else {
                const preview = sanitizeCoordinate(val);
                if (preview) {
                    $hint.html(`<i class="fas fa-magic text-warning"></i> Akan otomatis dikoreksi menjadi: <code>${escapeHtml(preview)}</code>`);
                    $hint.removeClass('text-danger text-muted text-success').addClass('text-warning');
                } else {
                    $hint.html('<i class="fas fa-info-circle"></i> Format fleksibel: LatLng, DMS, UTM, atau link Shareloc WA.');
                    $hint.removeClass('text-danger text-warning text-success').addClass('text-muted');
                }
            }
        });

        // ==========================================
        // 6. DOCUMENT READY & EVENT HOOKS
        // ==========================================
        $(document).ready(function() {
            window.datahelperManager = new DataHelperManager();

            if ($('#map-bantuan').length > 0) {
                globalMap = initializeMap();
                loadMapData(globalMap);
            }

            $('.filter-multi').select2({
                width: '100%',
                placeholder: function() {
                    return $(this).data('placeholder') || 'Pilih...';
                },
                allowClear: true,
                closeOnSelect: false
            });

            if ($('.filter-peta-bersih').length > 0) {
                $('.filter-peta-bersih').select2({
                    width: '100%',
                    closeOnSelect: false
                });
            }

            @if($user->role === '1')
                loadDistrictFilter();
                loadSubdistrictFilter();
            @elseif($user->role === '2')
                loadSubdistrictForOfficer();
            @endif
            loadFarmerGroupFilter();
            loadYearFilter();
            loadProgramFilter();

            if ($('#map-bantuan').length > 0 && $('#filter-map-district').length > 0) {
                $.ajax({
                    url: '/api/distric',
                    type: 'GET',
                    headers: { 'Authorization': getAuthorization() },
                    success: function(response) {
                        var districtSelect = $('#filter-map-district');
                        districtSelect.empty();
                        var listData = response.data ? response.data : response;
                        $.each(listData, function(index, item) {
                            districtSelect.append(`<option value="${item.id}">${item.name}</option>`);
                        });
                        districtSelect.trigger('change.select2');
                    }
                });

                $.ajax({
                    url: '/api/programs',
                    type: 'GET',
                    headers: { 'Authorization': getAuthorization() },
                    success: function(response) {
                        var progSelect = $('#filter');
                        progSelect.empty();
                        var listData = response.data ? response.data : response;
                        $.each(listData, function(index, item) {
                            progSelect.append(`<option value="${item.id}">${item.name}</option>`);
                        });
                        progSelect.trigger('change.select2');
                    }
                });

                var yearSelect = $('#filter-map-year');
                yearSelect.empty();
                var currentYear = new Date().getFullYear();
                for (var y = currentYear; y >= 2020; y--) {
                    yearSelect.append(`<option value="${y}">${y}</option>`);
                }
                yearSelect.trigger('change.select2');

                $.ajax({
                    url: get_api_url() + '/employee?length=500',
                    type: 'GET',
                    headers: { Authorization: getAuthorization() },
                    success: function(res) {
                        var officerSelect = $('#filter-map-officer');
                        officerSelect.empty();
                        var employees = res.data ? res.data : res;
                        $.each(employees, function(index, item) {
                            officerSelect.append(`<option value="${item.id}">${item.name}</option>`);
                        });
                        officerSelect.trigger('change.select2');
                    }
                });
            }

            $('#filter-district').on('change', function() {
                let districtIds = $(this).val() || [];
                loadSubdistrictFilter(districtIds);
                $('#filter-subdistrict').val(null).trigger('change.select2');
                $('#filter-farmer-group').val(null).trigger('change.select2');
            });

            $('#filter-subdistrict, #filter-subdistrict2').on('change', function() {
                let subIds = getActiveSubdistrictValues();
                loadFarmerGroupFilter(subIds);
            });

            let filterReloadDebounce = null;
            function triggerFilterReload() {
                clearTimeout(filterReloadDebounce);
                filterReloadDebounce = setTimeout(function() {
                    if (window.datahelperManager) {
                        window.datahelperManager.load_datahelper();
                    }
                    if (typeof globalMap !== 'undefined' && globalMap) {
                        loadMapData(globalMap);
                    }
                }, 300);
            }

            $('#filter-district, #filter-subdistrict, #filter-subdistrict2, #filter-farmer-group, #filter-year, #filter-program').on('change', function() {
                triggerFilterReload();
            });

            $('#btn-reset-filter').on('click', function() {
                resetAllFilters();
                triggerFilterReload();
            });

            if ($('#map-bantuan').length > 0) {
                $('#filter, #filter-map-district, #filter-map-year, #filter-map-officer').change(function() {
                    if (typeof globalMap !== 'undefined' && globalMap) {
                        loadMapData(globalMap);
                    }
                });
            }

            if ($('#inputDistrict').length > 0) {
                loadModalDistricts();
            }

            if ($('#inputFarmer').length > 0) {
                if (window.farmerChoicesSelect && typeof window.farmerChoicesSelect.destroy === 'function') {
                    window.farmerChoicesSelect.destroy();
                }

                window.farmerChoicesSelect = new Choices('#inputFarmer', {
                    searchResultLimit: 500,
                    searchEnabled: false,
                    placeholderValue: 'Pilih Petani (Aktif setelah Kecamatan dipilih)...',
                    shouldSort: false,
                    noResultsText: 'Tidak ada hasil',
                    noChoicesText: 'Pilih kecamatan dulu'
                });
            }
            
            setModalFormState({
                district: true,
                subdistrict: false,
                search: false,
                farmer: false
            });

            $(document).on('change', '#inputDistrict', function() {
                const districtId = $(this).val();
                
                if (!districtId) {
                    setModalFormState({ district: true, subdistrict: false, search: false, farmer: false });
                    $('#inputSubdistrict').val(null).trigger('change');
                    if (window.farmerChoicesSelect) {
                        window.farmerChoicesSelect.clearChoices();
                    }
                    return;
                }
                
                setModalFormState({ district: true, subdistrict: true, search: true, farmer: false });
                loadModalSubdistricts(districtId);
                
                if (window.inputSubdistrictChoices) {
                    window.inputSubdistrictChoices.removeActiveItems();
                }
                
                if (window.farmerChoicesSelect) {
                    window.farmerChoicesSelect.clearChoices();
                }
                
                loadDefaultFarmersByFilter({ district: districtId, subdistrict: null, search: '' });
            });

            $(document).on('change', '#inputSubdistrict', function() {
                const districtId = $('#inputDistrict').val();
                const subdistrictId = $(this).val();
                
                if (!districtId) return;
                
                loadDefaultFarmersByFilter({ 
                    district: districtId, 
                    subdistrict: subdistrictId || null, 
                    search: '' 
                });
                setTimeout(verifyBantuanCoordinateBoundary, 300);
            });

            let _searchFarmerTimeout = null;
            $(document).on('input', '#inputFarmerSearch', function() {
                const $this = $(this);
                clearTimeout(_searchFarmerTimeout);
                const query = $this.val();
                
                _searchFarmerTimeout = setTimeout(() => {
                    if (mb_strlen(query) >= 4 || query === '') {
                        const districtId = $('#inputDistrict').val();
                        const subdistrictId = $('#inputSubdistrict').val();
                        loadDefaultFarmersByFilter({
                            district: districtId,
                            subdistrict: subdistrictId || null,
                            search: query
                        });
                    }
                }, 300);
            });

            $(document).on('click', '#btn-clear-farmer-search', function() {
                $('#inputFarmerSearch').val('');
                $('#inputFarmerSearch').trigger('input');
            });

            $(document).on('change', '#inputFarmer', function() {
                const farmerId = $(this).val();
                if (!farmerId) {
                    $('#info-kelompok-tani-wrapper').hide();
                    unlockDistrictAndSubdistrict();
                    return;
                }
                
                showFarmerGroupInfo(farmerId);
                autoFillAndLockDistrictAndSubdistrict(farmerId);
            });

            if ($('#inputProgram').length > 0) {
                loadModalPrograms();
            }

            $('#inputProgram').change(function() {
                const programId = $(this).val();
                if (programId) {
                    loadStatusByProgram(programId);
                }
            });
        });

        // ==========================================
        // 7. FUNGSI PENDUKUNG (HELPERS) & FORM HOOKS
        // ==========================================
        function setModalFormState(opts) {
            if (opts.subdistrict !== undefined) {
                if (opts.subdistrict) $('#inputSubdistrict').prop('disabled', false);
                else $('#inputSubdistrict').prop('disabled', true);
                if (window.inputSubdistrictChoices) {
                    if (opts.subdistrict) window.inputSubdistrictChoices.enable();
                    else window.inputSubdistrictChoices.disable();
                }
            }
            if (opts.search !== undefined) {
                $('#inputFarmerSearch').prop('disabled', !opts.search);
                $('#btn-clear-farmer-search').prop('disabled', !opts.search);
            }
            if (opts.farmer !== undefined) {
                if (opts.farmer) $('#inputFarmer').prop('disabled', false);
                else $('#inputFarmer').prop('disabled', true);
                if (window.farmerChoicesSelect) {
                    if (opts.farmer) window.farmerChoicesSelect.enable();
                    else window.farmerChoicesSelect.disable();
                }
            }
        }

        function mb_strlen(s) {
            return s ? [...s].length : 0;
        }

        function autoFillAndLockDistrictAndSubdistrict(farmerId) {
            $.ajax({
                url: '/api/farmers/' + farmerId,
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    const farmer = response.data || response;
                    if (!farmer) return;
                    
                    const districtId = farmer.subdistrict?.district?.id || null;
                    const districtName = farmer.subdistrict?.district?.name || null;
                    const subdistrictId = farmer.subdistrict?.id || null;
                    const subdistrictName = farmer.subdistrict?.name || null;
                    
                    if (districtId && districtName) {
                        setTimeout(() => {
                            const districtSelect = document.querySelector('#inputDistrict');
                            if (districtSelect) {
                                if (!districtSelect.querySelector(`option[value="${districtId}"]`)) {
                                    const opt = new Option(districtName, districtId, true, true);
                                    districtSelect.add(opt);
                                }
                                $(districtSelect).val(districtId).trigger('change');
                            }
                            
                            loadModalSubdistricts(districtId, subdistrictId, subdistrictName);
                        }, 50);
                    }
                    
                    lockDistrictAndSubdistrict();
                    setTimeout(verifyBantuanCoordinateBoundary, 400);
                }
            });
        }

        function lockDistrictAndSubdistrict() {
            $('#lock-district-indicator, #lock-subdistrict-indicator').show();
            $('#inputDistrict').prop('disabled', true);
            $('#inputSubdistrict').prop('disabled', true);
            if (window.inputDistrictChoices) window.inputDistrictChoices.disable();
            if (window.inputSubdistrictChoices) window.inputSubdistrictChoices.disable();
            
            $('#inputFarmerHint').html(
                '<i class="fas fa-lock text-warning"></i> Kecamatan & Desa terkunci sesuai data petani. ' +
                'Untuk mengubah, <a href="javascript:void(0)" id="btn-edit-farmer-info" class="font-weight-bold">edit petani di modul Data Petani</a>.'
            );
            
            $(document).off('click', '#btn-edit-farmer-info').on('click', '#btn-edit-farmer-info', function() {
                const farmerId = $('#inputFarmer').val();
                if (farmerId) {
                    const farmerEditUrl = `{{ route('dashboard.farmers') }}?edit=${farmerId}`;
                    window.open(farmerEditUrl, '_blank');
                } else {
                    window.open(`{{ url('/farmer') }}`, '_blank');
                }
            });
        }

        function unlockDistrictAndSubdistrict() {
            $('#lock-district-indicator, #lock-subdistrict-indicator').hide();
            const hasDistrict = $('#inputDistrict').val();
            setModalFormState({
                district: true,
                subdistrict: !!hasDistrict,
                search: !!hasDistrict,
                farmer: false
            });
            $('#inputFarmerHint').html(
                '<i class="fas fa-info-circle"></i> Pilih <strong>Kecamatan</strong> terlebih dahulu. ' +
                'Opsional: pilih <strong>Desa</strong> untuk hasil lebih spesifik.'
            );
        }

        function loadDefaultFarmersByFilter(opts) {
            const params = { 
                length: 500,
                search: opts.search || '' 
            };
            if (opts.district) params.id_districts = opts.district;
            if (opts.subdistrict) params.id_subdistricts = opts.subdistrict;
            
            const infoEl = $('#inputFarmerSearchInfo');
            
            $.ajax({
                url: '/api/getfarmers',
                type: 'GET',
                dataType: 'json',
                data: params,
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    const listData = response.data || [];
                    const total = response.recordsFiltered || listData.length;
                    
                    if (!window.farmerChoicesSelect) return;
                    
                    window.farmerChoicesSelect.clearChoices();
                    
                    if (listData.length === 0) {
                        window.farmerChoicesSelect.setChoices([{
                            value: '',
                            label: mb_strlen(opts.search) < 4
                                ? '⏳ Ketik ≥ 4 huruf nama/NIK/poktan di kotak atas'
                                : `❌ Tidak ada petani cocok dengan "${opts.search}" di filter ini`,
                            disabled: true
                        }], 'value', 'label', false);
                        
                        if (infoEl.length) {
                            infoEl.html('<i class="fas fa-times-circle text-danger"></i> Tidak ditemukan hasil');
                        }
                        return;
                    }
                    
                    const choices = listData.map(function(item) {
                        return {
                            value: item.id,
                            label: item.name + ' (' + item.nik + ')',
                            customProperties: {
                                farmer_group: item.farmerGroup?.name ?? '',
                                district: item.subdistrict?.district?.name ?? '',
                                subdistrict: item.subdistrict?.name ?? ''
                            }
                        };
                    });
                    
                    window.farmerChoicesSelect.setChoices(choices, 'value', 'label', true);
                    
                    if (listData.length > 0) {
                        setModalFormState({ farmer: true });
                    }
                    
                    if (infoEl.length) {
                        let prefix = '';
                        if (opts.subdistrict) prefix = '<i class="fas fa-filter"></i> Desa dipilih. ';
                        else if (opts.district) prefix = '<i class="fas fa-filter"></i> Kecamatan dipilih. ';
                        
                        const pesan = mb_strlen(opts.search) >= 4
                            ? `${prefix} <strong>${total}</strong> cocok dengan "${opts.search}". ${listData.length} ditampilkan.`
                            : `${prefix} Daftar ${listData.length} dari ${total} petani tersedia.`;
                        infoEl.html(pesan);
                    }
                },
                error: function(xhr, status, err) {
                    console.error('Load farmers error:', err);
                    if (window.farmerChoicesSelect) {
                        window.farmerChoicesSelect.clearChoices();
                        window.farmerChoicesSelect.setChoices([{
                            value: '',
                            label: '⚠️ Gagal memuat. Coba lagi.',
                            disabled: true
                        }], 'value', 'label', false);
                    }
                }
            });
        }

        function loadModalSubdistricts(districtId = null, autoSelectId = null, autoSelectName = null) {
            const subdistrictSelect = $('#inputSubdistrict');
            if (subdistrictSelect.length === 0) return;
            
            subdistrictSelect.empty();
            
            let url = get_api_url() + '/subdistric';
            if (districtId) url += '?id_districts=' + encodeURIComponent(districtId);
            
            $.ajax({
                url: url,
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    const listData = (response.data && Array.isArray(response.data)) ? response.data : (Array.isArray(response) ? response : []);
                    
                    subdistrictSelect.append('<option value="">-- Semua Desa di Kecamatan Ini --</option>');
                    
                    listData.forEach(function(item) {
                        subdistrictSelect.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                    
                    if (autoSelectId && autoSelectName) {
                        subdistrictSelect.append(`<option value="${autoSelectId}" selected>${autoSelectName}</option>`);
                        subdistrictSelect.val(autoSelectId);
                    }
                    
                    if (window.inputSubdistrictChoices && typeof window.inputSubdistrictChoices.destroy === 'function') {
                        window.inputSubdistrictChoices.destroy();
                    }
                    window.inputSubdistrictChoices = new Choices('#inputSubdistrict', {
                        searchEnabled: true,
                        placeholderValue: 'Pilih Desa (Opsional)',
                        shouldSort: false,
                        noResultsText: 'Tidak ada desa di kecamatan ini'
                    });
                }
            });
        }

        function showFarmerGroupInfo(farmerId) {
            $.ajax({
                url: '/api/farmers/' + farmerId,
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    const farmer = response.data || response;
                    if (!farmer) return;
                    
                    let groupName = '-';
                    let gapoktanName = null;

                    if (farmer.farmer_group && typeof farmer.farmer_group === 'object') {
                        groupName = farmer.farmer_group.name;
                        gapoktanName = farmer.farmer_group.gapoktan;
                    } else if (farmer.farmer_group_id && farmer.farmer_group && typeof farmer.farmer_group === 'string') {
                        groupName = farmer.farmer_group;
                    } else if (farmer.farmer_group && typeof farmer.farmer_group === 'string') {
                        groupName = farmer.farmer_group;
                    }

                    if (farmer.farmerGroup && typeof farmer.farmerGroup === 'object') {
                        if (farmer.farmerGroup.name) groupName = farmer.farmerGroup.name;
                        if (farmer.farmerGroup.gapoktan) gapoktanName = farmer.farmerGroup.gapoktan;
                    }
                    
                    let detailHtml = '';
                    if (groupName && groupName !== '-' && groupName !== 'null' && groupName !== '[object Object]') {
                        detailHtml = `<strong>${escapeHtml(groupName)}</strong>`;
                    } else {
                        detailHtml = '<em class="text-warning">Tidak terdaftar di kelompok tani manapun</em>';
                    }
                    
                    if (gapoktanName && gapoktanName !== 'null' && gapoktanName !== '') {
                        detailHtml += `<br><small class="text-white" style="font-weight: 500;">Gapoktan: ${escapeHtml(gapoktanName)}</small>`;
                    }
                    
                    $('#info-kelompok-tani-text').html(detailHtml);
                    $('#info-kelompok-tani-wrapper').show();
                },
                error: function(xhr) {
                    console.warn('Gagal load farmer details:', xhr);
                    $('#info-kelompok-tani-text').text('Gagal memuat info kelompok tani');
                    $('#info-kelompok-tani-wrapper').show();
                }
            });
        }

        function clearDistrictAndSubdistrictDropdown() {
            if (window.inputDistrictChoices) {
                window.inputDistrictChoices.removeActiveItems();
            }
            if (window.inputSubdistrictChoices) {
                window.inputSubdistrictChoices.removeActiveItems();
            }
            $('#inputDistrict').val(null).trigger('change');
            $('#inputSubdistrict').val(null).trigger('change');
        }

        function loadModalDistricts() {
            const districtSelect = $('#inputDistrict');
            if (districtSelect.length === 0) return;
            
            $.ajax({
                url: get_api_url() + '/distric',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                success: function(response) {
                    const listData = (response.data && Array.isArray(response.data)) ? response.data : (Array.isArray(response) ? response : []);
                    
                    districtSelect.empty().append('<option value="" disabled selected>Pilih Kecamatan</option>');
                    listData.forEach(function(item) {
                        districtSelect.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                    
                    if (window.inputDistrictChoices && typeof window.inputDistrictChoices.destroy === 'function') {
                        window.inputDistrictChoices.destroy();
                    }
                    window.inputDistrictChoices = new Choices('#inputDistrict', {
                        searchEnabled: true,
                        placeholderValue: 'Pilih Kecamatan',
                        shouldSort: false,
                        noResultsText: 'Tidak ada hasil'
                    });
                }
            });
        }

        function loadModalPrograms() {
            $.ajax({
                url: '/api/programs',
                type: 'GET',
                headers: { 'Authorization': getAuthorization() },
                dataType: 'json',
                success: function(response) {
                    var programSelect = $('#inputProgram');
                    programSelect.empty().append('<option value="" disabled selected>Pilih Program</option>');
                    var listData = response.data ? response.data : (Array.isArray(response) ? response : []);
                    $.each(listData, function(index, item) {
                        programSelect.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                }
            });
        }

        function loadStatusByProgram(programId) {
            return new Promise((resolve, reject) => {
                $.ajax({
                    url: '/api/getStatus/' + programId,
                    method: 'GET',
                    headers: { 'Authorization': getAuthorization() },
                    success: function(response) {
                        if (response.status) {
                            $('#inputStatus').empty().append(new Option('Pilih Status', '', true, true));
                            const statuses = Array.isArray(response.data) ? response.data : JSON.parse(response.data || '[]');

                            if (statuses.length > 0) {
                                statuses.forEach(function(status) {
                                    $('#inputStatus').append(new Option(status, status));
                                });
                            }
                        }
                        resolve(response);
                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                        reject(error);
                    }
                });
            });
        }
    </script>
@endpush