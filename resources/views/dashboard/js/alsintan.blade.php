<script>
$(document).ready(function () {
    function escapeHtml(text) {
        if (!text && text !== 0) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
    // 1. Inisialisasi Select2 Modern
    $('#filter-kecamatan').select2({
        width: '100%',
        placeholder: 'Pilih Kecamatan (Bisa > 1)...',
        allowClear: true,
        closeOnSelect: false
    });
    $('#filter-desa').select2({
        width: '100%',
        placeholder: 'Pilih Desa...',
        allowClear: true,
        closeOnSelect: false
    });
    $('#filter-kondisi, #filter-status, #filter-tahun').select2({
        width: '100%'
    });

    $('.select2-modal').select2({
        theme: 'bootstrap4',
        dropdownParent: $('#modalAlsintanForm'),
        width: '100%'
    });

    // 2. Setup DataTables Server-Side
    var table = $('#table-alsintan').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        order: [[1, 'desc']], // Urutkan berdasarkan tgl lapor desc
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Cari alsintan, poktan, desa...",
            lengthMenu: "Tampilkan _MENU_ data",
            zeroRecords: "Data laporan alsintan tidak ditemukan",
            info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            paginate: {
                first: "Awal",
                last: "Akhir",
                next: "&raquo;",
                previous: "&laquo;"
            },
            processing: '<div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div>'
        },
        ajax: {
            url: "{{ route('api.alsintan.index') }}",
            type: "GET",
            headers: {
                Authorization: getAuthorization()
            },
            data: function (d) {
                d.kecamatan = $('#filter-kecamatan').val();
                d.desa = $('#filter-desa').val();
                d.condition = $('#filter-kondisi').val();
                d.status_verifikasi = $('#filter-status').val();
                d.year = $('#filter-tahun').val();
            },
            error: function (xhr, error, code) {
                if (xhr.status === 401) {
                    toastr.error('Sesi Anda telah berakhir, silakan login kembali.');
                }
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                className: "text-center align-middle",
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            {
                data: 'report_date',
                name: 'report_date',
                className: "align-middle",
                render: function (data, type, row) {
                    return `<span class="font-weight-bold text-dark">${row.formatted_report_date || data}</span>`;
                }
            },
            {
                data: 'kecamatan',
                name: 'kecamatan',
                className: "align-middle",
                render: function (data, type, row) {
                    return `<div><strong>${escapeHtml(data)}</strong><br><span class="text-muted small"><i class="fas fa-map-marker-alt text-danger mr-1"></i>${escapeHtml(row.desa)}</span></div>`;
                }
            },
            {
                data: 'kelompok_tani',
                name: 'kelompok_tani',
                className: "align-middle font-weight-bold text-dark",
                render: function (data) {
                    return escapeHtml(data || '-');
                }
            },
            {
                data: 'alsintan_name',
                name: 'alsintan_name',
                className: "align-middle font-weight-bold text-primary",
                render: function (data) {
                    return escapeHtml(data || '-');
                }
            },
            {
                data: 'total_area',
                name: 'total_area',
                className: "text-right align-middle",
                render: function (data) {
                    return `<strong>${parseFloat(data || 0).toFixed(2)}</strong> Ha`;
                }
            },
            {
                data: 'condition',
                name: 'condition',
                className: "text-center align-middle",
                render: function (data) {
                    if (data === 'Baik') {
                        return '<span class="badge-soft-success"><i class="fas fa-check-circle mr-1"></i>Baik</span>';
                    } else if (data === 'Rusak Ringan') {
                        return '<span class="badge-soft-warning"><i class="fas fa-exclamation-triangle mr-1"></i>Rusak Ringan</span>';
                    } else if (data === 'Rusak Berat') {
                        return '<span class="badge-soft-danger"><i class="fas fa-times-circle mr-1"></i>Rusak Berat</span>';
                    }
                    return escapeHtml(data || '-');
                }
            },
            {
                data: 'rental_fee',
                name: 'rental_fee',
                className: "text-right align-middle",
                render: function (data) {
                    if (data && parseFloat(data) > 0) {
                        return 'Rp ' + Number(data).toLocaleString('id-ID');
                    }
                    return '<span class="text-muted small">-</span>';
                }
            },
            {
                data: 'photo_url',
                orderable: false,
                searchable: false,
                className: "text-center align-middle",
                render: function (data, type, row) {
                    if (data) {
                        const safeUrl = encodeURI(data);
                        const safeTitle = escapeHtml(`${row.alsintan_name || ''} - ${row.kelompok_tani || ''}`);
                        return `<a href="${safeUrl}" data-lightbox="alsintan-table" data-title="${safeTitle}">
                                    <img src="${safeUrl}" class="rounded shadow-sm border" style="width: 42px; height: 42px; object-fit: cover;">
                                </a>`;
                    }
                    return '<span class="text-muted small"><i class="fas fa-image-slash fa-lg"></i></span>';
                }
            },
            {
                data: 'status_verifikasi',
                name: 'status_verifikasi',
                className: "text-center align-middle",
                render: function (data) {
                    if (data === 'Terverifikasi') {
                        return '<span class="badge-soft-success"><i class="fas fa-check-double mr-1"></i>Terverifikasi</span>';
                    } else if (data === 'Pending') {
                        return '<span class="badge-soft-warning"><i class="fas fa-clock mr-1"></i>Pending</span>';
                    } else if (data === 'Ditolak') {
                        return '<span class="badge-soft-danger"><i class="fas fa-times mr-1"></i>Ditolak</span>';
                    }
                    return escapeHtml(data || '-');
                }
            },
            {
                data: 'id',
                orderable: false,
                searchable: false,
                className: "text-center align-middle text-nowrap",
                render: function (data, type, row) {
                    return `
                        <button type="button" class="btn btn-sm btn-info btn-detail shadow-sm mr-1" data-id="${data}" title="Lihat Detail">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-warning btn-edit shadow-sm mr-1" data-id="${data}" title="Edit Data">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-danger btn-delete shadow-sm" data-id="${data}" title="Hapus Data">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    `;
                }
            }
        ]
    });

    // 3. Cascading Dropdown Filter: Kecamatan -> Desa (Support Multi-Select)
    $('#filter-kecamatan').on('change', function () {
        var districtIds = $(this).find(':selected').map(function() { return $(this).data('id'); }).get();
        var $desaSelect = $('#filter-desa');
        $desaSelect.empty();

        if (districtIds && districtIds.length > 0) {
            var urlSub = "{{ url('api/subdistric') }}?id_districts=" + districtIds.join(',');
            apiRequest("GET", urlSub, {}, function (res) {
                var data = Array.isArray(res) ? res : (res.data || []);
                $.each(data, function (index, item) {
                    $desaSelect.append(new Option(item.name, item.name));
                });
                $desaSelect.trigger('change.select2');
            });
        } else {
            $desaSelect.trigger('change.select2');
        }

        table.ajax.reload();
    });

    $('#filter-desa, #filter-kondisi, #filter-status, #filter-tahun').on('change', function () {
        table.ajax.reload();
    });

    // Reset Filter Button
    $('#btn-reset-filter').on('click', function () {
        $('.quick-pill').removeClass('active');
        $('.quick-pill[data-filter-type="all"]').addClass('active');
        $('#filter-kecamatan').val(null).trigger('change.select2');
        $('#filter-desa').empty().val(null).trigger('change.select2');
        $('#filter-kondisi').val('').trigger('change.select2');
        $('#filter-status').val('').trigger('change.select2');
        $('#filter-tahun').val('');
        table.search('').draw();
    });

    // 3.1 Quick Filter Pills Click Event
    $(document).on('click', '.quick-pill', function (e) {
        e.preventDefault();
        $('.quick-pill').removeClass('active');
        $(this).addClass('active');

        var kondisi = $(this).data('filter-kondisi') || '';
        var status = $(this).data('filter-status') || '';
        var search = $(this).data('search-term') || '';

        $('#filter-kondisi').val(kondisi).trigger('change.select2');
        $('#filter-status').val(status).trigger('change.select2');

        if (search) {
            table.search(search).draw();
        } else {
            table.search('').draw();
        }
    });

    // 4. Cascading Dropdown di Modal: Kecamatan -> Desa
    $('#kecamatan').on('change', function () {
        var districtId = $(this).find(':selected').data('id');
        loadModalDesa(districtId);
    });

    function loadModalDesa(districtId, selectedDesa = null) {
        var $desa = $('#desa');
        $desa.html('<option value="">-- Pilih Desa --</option>');

        if (!districtId) return;

        apiRequest("GET", "{{ url('api/subdistric') }}?id_district=" + districtId, {}, function (res) {
            var list = Array.isArray(res) ? res : (res.data || []);
            $.each(list, function (i, item) {
                var isSelected = (selectedDesa && selectedDesa === item.name);
                var option = new Option(item.name, item.name, isSelected, isSelected);
                $desa.append(option);
            });
            $desa.trigger('change.select2');
        });
    }

    // 5. Salin Link Form Publik Mandiri
    $(document).on('click', '.btn-salin-link, #btn-copy-public-link', function(e) {
        e.preventDefault();
        const publicUrl = "{{ url('/laporanalsintan') }}";

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(publicUrl).then(() => {
                showCopySuccess(publicUrl);
            }).catch(err => {
                fallbackCopyText(publicUrl);
            });
        } else {
            fallbackCopyText(publicUrl);
        }
    });

    function fallbackCopyText(text) {
        var textArea = document.createElement("textarea");
        textArea.value = text;
        textArea.style.position = "fixed";
        textArea.style.left = "-999999px";
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            document.execCommand('copy');
            showCopySuccess(text);
        } catch (err) {
            prompt("Salin tautan formulir berikut:", text);
        }
        document.body.removeChild(textArea);
    }

    function showCopySuccess(link) {
        Swal.fire({
            icon: 'success',
            title: 'Tautan Tersalin!',
            html: `Link formulir publik berhasil disalin:<br><code>${link}</code><br><br><small class="text-muted">Bagikan tautan ini ke grup WhatsApp PPL atau Pengurus Poktan.</small>`,
            timer: 4000,
            showConfirmButton: true,
            confirmButtonColor: '#28a745'
        });
    }

    // 6. Tombol Export Excel
    $('#btn-export-excel').on('click', function () {
        var kecVal = $('#filter-kecamatan').val() || [];
        var params = $.param({
            kecamatan: Array.isArray(kecVal) ? kecVal.join(',') : kecVal,
            desa: $('#filter-desa').val(),
            condition: $('#filter-kondisi').val(),
            status_verifikasi: $('#filter-status').val(),
            year: $('#filter-tahun').val(),
            search: table.search()
        });

        window.location.href = "{{ route('dashboard.alsintan.export') }}?" + params;
    });

    // 7 & 8. Modul Terpadu Foto Dokumentasi + EXIF/OCR + Kompresi Otomatis + Koordinat Pintar + GPS
    window.alsintanPhotoWidget = (typeof SinormaCoordHelper !== 'undefined' && $('#alsintanPhotoHelperContainer').length)
        ? SinormaCoordHelper.mountPhotoCoordWidget({
            photoContainer: '#alsintanPhotoHelperContainer',
            coordContainer: '#alsintanCoordHelperContainer',
            coordInput: '#coordinate',
            fileInput: '#evidence_photo',
            externalGpsButton: '#btn-get-current-loc',
            hideInlineGpsButton: true,
            pasteScopeModal: '#modalAlsintanForm',
            compact: true,
            compressUpload: true,
            autoGpsOnCameraFallback: true,
            apiEndpoint: "{{ url('/api/coordinate/resolve-link') }}"
        })
        : null;

    // 9. Tombol Tambah Data Manual
    $('#btn-add-modal').on('click', function () {
        $('#form-alsintan')[0].reset();
        $('#alsintan_id').val('');
        $('#form_method').val('POST');
        $('#modalAlsintanTitle').html('<i class="fas fa-plus-circle mr-2"></i> Tambah Data Laporan Alsintan');
        $('#form-error-alert').addClass('d-none').html('');
        if (window.alsintanPhotoWidget) {
            window.alsintanPhotoWidget.reset();
        }

        $('#kecamatan').val('').trigger('change.select2');
        $('#desa').html('<option value="">-- Pilih Desa --</option>').val('').trigger('change.select2');
        $('#status_verifikasi').val('Terverifikasi');
        $('#condition').val('Baik');
        $('#report_date').val(new Date().toISOString().split('T')[0]);

        $('#modalAlsintanForm').modal('show');
    });

    // 10. Tombol Edit Data
    $(document).on('click', '.btn-edit', function () {
        var id = $(this).data('id');
        $('#form-alsintan')[0].reset();
        $('#form-error-alert').addClass('d-none').html('');
        $('#modalAlsintanTitle').html('<i class="fas fa-edit mr-2"></i> Edit Laporan Alsintan');
        $('#form_method').val('PUT');
        $('#alsintan_id').val(id);
        if (window.alsintanPhotoWidget) {
            window.alsintanPhotoWidget.reset();
        }

        apiRequest("GET", "{{ url('api/alsintan-reports') }}/" + id, {}, function (res) {
            if (res.status && res.data) {
                var d = res.data;
                $('#alsintan_name').val(d.alsintan_name);
                $('#kelompok_tani').val(d.kelompok_tani);
                $('#start_date').val(d.start_date ? d.start_date.substring(0, 10) : '');
                $('#end_date').val(d.end_date ? d.end_date.substring(0, 10) : '');
                $('#report_date').val(d.report_date ? d.report_date.substring(0, 10) : '');
                $('#total_area').val(d.total_area);
                $('#condition').val(d.condition);
                $('#rental_fee').val(d.rental_fee);
                $('#maintenance_done').val(d.maintenance_done);
                $('#user_and_location').val(d.user_and_location);
                $('#description').val(d.description);
                $('#coordinate').val(d.coordinate);
                $('#status_verifikasi').val(d.status_verifikasi);

                // Set Kecamatan & Desa
                $('#kecamatan').val(d.kecamatan).trigger('change.select2');
                var districtId = $('#kecamatan').find(':selected').data('id');
                loadModalDesa(districtId, d.desa);

                // Preview Foto tersimpan jika ada
                if (window.alsintanPhotoWidget) {
                    window.alsintanPhotoWidget.setExistingPhoto(d.photo_url || null, 'Foto Tersimpan Saat Ini');
                }

                $('#modalAlsintanForm').modal('show');
            } else {
                toastr.error('Gagal mengambil data laporan alsintan.');
            }
        }, function (xhr) {
            toastr.error('Terjadi kesalahan saat memuat data laporan.');
        });
    });

    // 11. Submit Form Tambah / Edit
    $('#form-alsintan').on('submit', async function (e) {
        e.preventDefault();
        var $btnSubmit = $('#btn-submit-form');
        var method = $('#form_method').val();
        var id = $('#alsintan_id').val();

        $btnSubmit.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
        $('#form-error-alert').addClass('d-none').html('');

        // Konversi otomatis jika user menempel Shareloc/DMS lalu langsung klik Simpan
        var rawCoord = ($('#coordinate').val() || '').trim();
        if (rawCoord && window.alsintanPhotoWidget && !/^[-+]?\d{1,2}\.\d+,\s*[-+]?\d{1,3}\.\d+$/.test(rawCoord)) {
            await window.alsintanPhotoWidget.parseCurrentCoordinate();
        }

        var formData = new FormData(this);
        var selectedPhoto = window.alsintanPhotoWidget ? window.alsintanPhotoWidget.getFile() : null;
        if (selectedPhoto instanceof File) {
            formData.set('evidence_photo', selectedPhoto);
        }
        var targetUrl = "{{ route('api.alsintan.store') }}";

        if (method === 'PUT' && id) {
            targetUrl = "{{ url('api/alsintan-reports') }}/" + id;
            formData.append('_method', 'PUT');
        }

        $.ajax({
            url: targetUrl,
            type: "POST",
            headers: {
                Authorization: getAuthorization()
            },
            data: formData,
            contentType: false,
            processData: false
        }).done(function (res) {
            $btnSubmit.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Data');
            if (res.status) {
                $('#modalAlsintanForm').modal('hide');
                table.ajax.reload(null, false);
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: res.message || 'Data laporan alsintan berhasil disimpan.',
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                $('#form-error-alert').removeClass('d-none').text(res.message || 'Gagal menyimpan data.');
            }
        }).fail(function (xhr) {
            $btnSubmit.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Data');
            var errorMsg = 'Terjadi kesalahan sistem.';
            if (xhr.responseJSON) {
                if (xhr.responseJSON.errors) {
                    var errors = Object.values(xhr.responseJSON.errors).flat().map(escapeHtml);
                    $('#form-error-alert').removeClass('d-none').html(errors.join('<br>'));
                    return;
                } else if (xhr.responseJSON.message) {
                    errorMsg = xhr.responseJSON.message;
                }
            }
            $('#form-error-alert').removeClass('d-none').text(errorMsg);
        });
    });

    // 12. Tombol Detail Laporan
    $(document).on('click', '.btn-detail', function () {
        var id = $(this).data('id');

        apiRequest("GET", "{{ url('api/alsintan-reports') }}/" + id, {}, function (res) {
            if (res.status && res.data) {
                var d = res.data;
                $('#detail-alsintan-name').text(d.alsintan_name);
                $('#detail-poktan').text(d.kelompok_tani);
                $('#detail-lokasi').text('Kec. ' + d.kecamatan + ', Desa ' + d.desa);

                // Badge Status
                var statusHtml = '';
                if (d.status_verifikasi === 'Terverifikasi') {
                    statusHtml = '<span class="badge-soft-success px-3 py-1 font-weight-bold"><i class="fas fa-check-double mr-1"></i>Terverifikasi</span>';
                } else if (d.status_verifikasi === 'Pending') {
                    statusHtml = '<span class="badge-soft-warning px-3 py-1 font-weight-bold"><i class="fas fa-clock mr-1"></i>Pending</span>';
                } else {
                    statusHtml = '<span class="badge-soft-danger px-3 py-1 font-weight-bold"><i class="fas fa-times mr-1"></i>Ditolak</span>';
                }
                $('#detail-status-badge').html(statusHtml);

                // Badge Kondisi
                var condHtml = '';
                if (d.condition === 'Baik') {
                    condHtml = '<span class="badge-soft-success"><i class="fas fa-check mr-1"></i>Kondisi: Baik</span>';
                } else if (d.condition === 'Rusak Ringan') {
                    condHtml = '<span class="badge-soft-warning"><i class="fas fa-exclamation-triangle mr-1"></i>Kondisi: Rusak Ringan</span>';
                } else {
                    condHtml = '<span class="badge-soft-danger"><i class="fas fa-times-circle mr-1"></i>Kondisi: Rusak Berat</span>';
                }
                $('#detail-condition-badge').html(condHtml);

                $('#detail-report-date').text(d.formatted_report_date || d.report_date);
                $('#detail-period').text((d.formatted_start_date || d.start_date) + ' s/d ' + (d.formatted_end_date || d.end_date));

                var feeText = d.rental_fee ? 'Rp ' + Number(d.rental_fee).toLocaleString('id-ID') + '/Ha' : 'Gratis / Swadaya';
                $('#detail-area-fee').text(parseFloat(d.total_area || 0).toFixed(2) + ' Ha (' + feeText + ')');

                $('#detail-maintenance').text(d.maintenance_done || '-');
                $('#detail-user-location').text(d.user_and_location || '-');
                $('#detail-description').text(d.description || '-');

                // Koordinat & Maps Link
                if (d.coordinate) {
                    $('#detail-coordinate').text(d.coordinate);
                    $('#detail-maps-link')
                        .attr('href', 'https://www.google.com/maps?q=' + encodeURIComponent(d.coordinate))
                        .removeClass('d-none');
                } else {
                    $('#detail-coordinate').text('Tidak ada geotagging');
                    $('#detail-maps-link').addClass('d-none');
                }

                // Foto Dokumentasi
                if (d.photo_url) {
                    const safePhotoUrl = escapeHtml(encodeURI(String(d.photo_url)));
                    const safePhotoTitle = escapeHtml((d.alsintan_name || '') + ' - ' + (d.kelompok_tani || ''));
                    $('#detail-photo-wrapper').html(`
                        <a href="${safePhotoUrl}" data-lightbox="detail-photo-view" data-title="${safePhotoTitle}">
                            <img src="${safePhotoUrl}" class="img-fluid rounded shadow-sm border" style="max-height: 220px; object-fit: contain;">
                        </a>
                        <small class="text-muted d-block mt-1"><i class="fas fa-search-plus mr-1"></i>Klik foto untuk memperbesar</small>
                    `);
                } else {
                    $('#detail-photo-wrapper').html('<span class="text-muted small">Tidak ada foto dokumentasi.</span>');
                }

                $('#modalDetailAlsintan').modal('show');
            }
        });
    });

    // 13. Tombol Hapus Data Laporan
    $(document).on('click', '.btn-delete', function () {
        var id = $(this).data('id');

        Swal.fire({
            title: 'Hapus Laporan Alsintan?',
            text: 'Data laporan pemanfaatan alsintan ini akan dihapus secara permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                apiRequest("DELETE", "{{ url('api/alsintan-reports') }}/" + id, {}, function (res) {
                    if (res.status) {
                        toastr.success(res.message || 'Laporan berhasil dihapus.');
                        table.ajax.reload(null, false);
                    } else {
                        toastr.error(res.message || 'Gagal menghapus laporan.');
                    }
                }, function (xhr) {
                    toastr.error('Terjadi kesalahan saat menghapus data.');
                });
            }
        });
    });
});
</script>
