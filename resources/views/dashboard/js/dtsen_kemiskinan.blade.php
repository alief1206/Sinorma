<script>
$(function () {
    // Helper formatter angka ribuan dengan titik
    function num(x) {
        return (x ?? 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    // Helper penentu ID kecamatan yang sedang dipilih
    function selectedDistrictId() {
        return $('#filter-dtsen-district').val() || '';
    }

    // Load opsi dropdown kecamatan
    function loadDistrictOptions() {
        $.get("{{ route('dashboard.dtsen-kemiskinan.district-options') }}", function (res) {
            if (!res.status) return;
            const $sel = $('#filter-dtsen-district');
            $sel.find('option:not(:first)').remove();
            (res.data || []).forEach(function (d) {
                $sel.append(`<option value="${d.id}">${d.name}</option>`);
            });
        });
    }

    // Load mini stats dengan filter kecamatan
    function loadStats() {
        $.get("{{ route('dashboard.dtsen-kemiskinan.mini-stats') }}", {
            district_id: selectedDistrictId()
        }, function (res) {
            if (!res.status) return;
            $('#stat-dtsen').text(num(res.data.total_dtsen_nik));
            $('#stat-farmers').text(num(res.data.total_farmers_nik));
            $('#stat-overlap').text(num(res.data.overlap_nik));
            $('#stat-farmers-only').text(num(res.data.farmers_only_nik));
        });
    }

    // Load data tabel Top Mismatch dengan filter kecamatan
    function loadMismatchTop() {
        $.get("{{ route('dashboard.dtsen-kemiskinan.mismatch-top') }}", {
            district_id: selectedDistrictId()
        }, function (res) {
            const rows = res.data || [];
            const $tb = $('#mismatch-top-body');
            if (!rows.length) {
                $tb.html('<tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data selisih untuk wilayah ini.</td></tr>');
                return;
            }

            $tb.html(rows.map(r => `
                <tr>
                    <td class="font-weight-bold text-dark">
                        <i class="fas fa-map-marker-alt text-danger mr-1"></i> ${r.district_name ?? '-'}
                    </td>
                    <td><strong>${num(r.total_farmers_nik)}</strong> Petani</td>
                    <td>
                        <span class="badge-soft-success">
                            <i class="fas fa-check mr-1"></i> ${num(r.overlap_nik)}
                        </span>
                    </td>
                    <td>
                        <span class="badge-soft-warning font-weight-bold">
                            <i class="fas fa-exclamation-triangle mr-1"></i> ${num(r.farmers_only_nik)} Petani
                        </span>
                    </td>
                </tr>
            `).join(''));
        });
    }

    // Helper penentu badge status sinkronisasi NIK
    function statusBadge(sync) {
        if (sync === 'overlap') {
            return { cls: 'badge-soft-success', txt: 'TERVERIFIKASI: Tercatat di Data DTSEN & Basis Data Petani' };
        }
        if (sync === 'dtsen_only') {
            return { cls: 'badge-soft-warning', txt: 'DTSEN ONLY: Terdata di Kemiskinan, Belum Terdaftar sebagai Petani' };
        }
        if (sync === 'farmers_only') {
            return { cls: 'badge-soft-info', txt: 'FARMERS ONLY: Terdaftar sebagai Petani, Belum Masuk DTSEN' };
        }
        return { cls: 'badge-soft-danger', txt: 'TIDAK DITEMUKAN: NIK Tidak Tercatat di Keduanya' };
    }

    // Event Handler Filter Kecamatan
    $('#filter-dtsen-district').on('change', function () {
        loadStats();
        loadMismatchTop();
    });

    // Event Handler Form Submit Cek NIK (Menggunakan HTTP GET)
    $('#form-check-nik').on('submit', function (e) {
        e.preventDefault();

        const nik = ($('#nik').val() || '').replace(/\D/g, '');
        if (nik.length !== 16) {
            Swal.fire({
                icon: 'warning',
                title: 'Format NIK Tidak Valid',
                text: 'Harap masukkan 16 digit angka NIK yang valid.',
                confirmButtonColor: '#0d9488'
            });
            return;
        }

        const $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memeriksa...');

        $.get("{{ route('dashboard.dtsen-kemiskinan.check-nik') }}", { nik: nik }, function (res) {
            $btn.prop('disabled', false).html('<i class="fas fa-search mr-1"></i> Periksa NIK');

            const d = res.data || {};
            const badge = statusBadge(d.sync_status);

            $('#sync-status-wrap').show();
            $('#sync-status-badge').attr('class', 'p-2 px-3 font-weight-bold ' + badge.cls).text(badge.txt);

            $('#result-wrap').show();

            // Render Detail Data DTSEN
            $('#dtsen-detail').html(d.dtsen ? `
                <table class="table table-sm table-borderless m-0">
                    <tr><td class="text-muted" style="width: 35%;">NIK</td><td class="font-weight-bold text-dark">${d.dtsen.nik ?? '-'}</td></tr>
                    <tr><td class="text-muted">Nama Lengkap</td><td class="font-weight-bold text-dark">${d.dtsen.name ?? '-'}</td></tr>
                    <tr><td class="text-muted">Kecamatan</td><td>${d.dtsen.district ?? '-'}</td></tr>
                    <tr><td class="text-muted">Desa</td><td>${d.dtsen.subdistrict ?? '-'}</td></tr>
                    <tr><td class="text-muted">Umur</td><td>${d.dtsen.age ? d.dtsen.age + ' Tahun' : '-'}</td></tr>
                    <tr><td class="text-muted">Tingkat Desil</td><td><span class="badge-soft-danger font-weight-bold">Desil ${d.dtsen.desil ?? '-'}</span></td></tr>
                </table>
            ` : `
                <div class="p-3 text-center text-muted">
                    <i class="fas fa-user-times fa-2x mb-2 d-block text-danger"></i>
                    NIK tidak ditemukan dalam basis data DTSEN Kemiskinan.
                </div>
            `);

            // Render Detail Data Farmers
            $('#farmers-detail').html(d.farmer ? `
                <table class="table table-sm table-borderless m-0">
                    <tr><td class="text-muted" style="width: 35%;">NIK</td><td class="font-weight-bold text-dark">${d.farmer.nik ?? '-'}</td></tr>
                    <tr><td class="text-muted">Nama Petani</td><td class="font-weight-bold text-primary">${d.farmer.name ?? '-'}</td></tr>
                    <tr><td class="text-muted">Kelompok Tani</td><td class="font-weight-bold text-dark">${d.farmer.farmer_group ?? '-'}</td></tr>
                    <tr><td class="text-muted">Subsektor</td><td>${d.farmer.subsektor ?? '-'}</td></tr>
                    <tr><td class="text-muted">Luas Lahan</td><td><strong>${d.farmer.land_area ?? '0'}</strong> Ha</td></tr>
                    <tr><td class="text-muted">Tingkat Desil</td><td><span class="badge-soft-info font-weight-bold">Desil ${d.farmer.desil ?? '-'}</span></td></tr>
                    <tr><td class="text-muted">Wilayah</td><td>${d.farmer.district ?? '-'} / ${d.farmer.subdistrict ?? '-'}</td></tr>
                </table>
            ` : `
                <div class="p-3 text-center text-muted">
                    <i class="fas fa-user-slash fa-2x mb-2 d-block text-warning"></i>
                    NIK belum terdaftar dalam basis data Petani binaan Dispertapang.
                </div>
            `);

            // Render Riwayat Bantuan
            const helps = d.helps || [];
            if (helps.length > 0) {
                $('#helps-wrap').show();
                $('#helps-body').html(helps.map(h => `
                    <tr>
                        <td class="font-weight-bold">${h.year ?? '-'}</td>
                        <td class="font-weight-bold text-primary">${h.program_name ?? '-'}</td>
                        <td><strong>${h.unit ?? '-'}</strong></td>
                        <td>${h.satuan ?? '-'}</td>
                        <td><span class="badge-soft-success"><i class="fas fa-check-circle mr-1"></i> ${h.status ?? '-'}</span></td>
                    </tr>
                `).join(''));
            } else {
                $('#helps-wrap').hide();
                $('#helps-body').empty();
            }
        }).fail(function (xhr) {
            $btn.prop('disabled', false).html('<i class="fas fa-search mr-1"></i> Periksa NIK');
            const msg = xhr.responseJSON?.message || 'Gagal mengecek NIK.';
            Swal.fire({
                icon: 'error',
                title: 'Galat Sistem',
                text: msg,
                confirmButtonColor: '#dc2626'
            });
        });
    });

    // Inisialisasi awal saat komponen dimuat
    loadDistrictOptions();
    loadStats();
    loadMismatchTop();
});
</script>
