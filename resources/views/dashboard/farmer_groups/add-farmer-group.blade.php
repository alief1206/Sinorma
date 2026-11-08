<div class="modal fade" id="add-farmer-group-modal" tabindex="-1" role="dialog" aria-labelledby="addGroupModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addGroupModalLabel">Tambah Kelompok Tani</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="form-add-farmer-group" class="needs-validation" novalidate>
                    @csrf
                    <div class="form-group row mb-3">
                        <label for="name" class="col-sm-3 col-form-label">Nama Poktan</label>
                        <div class="col-sm-9">
                            <input type="text" name="name" class="form-control" placeholder="Masukkan Nama Kelompok Tani" required>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="gapoktan" class="col-sm-3 col-form-label">Gapoktan</label>
                        <div class="col-sm-9">
                            <input type="text" name="gapoktan" class="form-control" placeholder="Masukkan Nama Gapoktan (opsional)">
                        </div>
                    </div>

                    <!-- Subsektor -->
                    <div class="form-group row mb-3">
                        <label for="subsektor" class="col-sm-3 col-form-label">Subsektor</label>
                        <div class="col-sm-9">
                            <input type="text" name="subsektor" class="form-control" placeholder="Contoh: TANAMAN PANGAN, HORTIKULTURA">
                        </div>
                    </div>

                    <!-- Dropdown Kecamatan -->
                    <div class="form-group row mb-3">
                        <label for="select-district" class="col-sm-3 col-form-label">Kecamatan</label>
                        <div class="col-sm-9">
                            <select id="select-district" name="district" class="form-control" required>
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                        </div>
                    </div>

                    <!-- Dropdown Desa -->
                    <div class="form-group row mb-3">
                        <label for="id_subdistrict" class="col-sm-3 col-form-label">Desa</label>
                        <div class="col-sm-9">
                            <select id="id_subdistrict" name="id_subdistrict" class="form-control" required disabled>
                                <option value="">-- Pilih Desa --</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="address" class="col-sm-3 col-form-label">Alamat</label>
                        <div class="col-sm-9">
                            <input type="text" name="address" class="form-control" placeholder="Masukkan Alamat Lengkap">
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="coordinate" class="col-sm-3 col-form-label">Koordinat</label>
                        <div class="col-sm-9">
                            <input type="text" name="coordinate" class="form-control" placeholder="Contoh: -8.463210, 114.175430">
                            <small class="text-muted">Format: Latitude, Longitude (opsional)</small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="button" id="btn-submit-poktan" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
    // ✅ Script untuk dropdown dependent Kecamatan → Desa pada Form Poktan
    $('#add-farmer-group-modal').on('show.bs.modal', function () {
        // 1. Ambil data kecamatan jika belum ada opsi
        let districtSelect = $('#select-district');
        if (districtSelect.find('option').length <= 1) {
            $.ajax({
                url: '/api/distric',
                type: 'GET',
                headers: { Authorization: getAuthorization() },
                success: function (res) {
                    districtSelect.empty().append('<option value="">-- Pilih Kecamatan --</option>');
                    let listDistricts = res.data ? res.data : res;
                    $.each(listDistricts, function (i, item) {
                        districtSelect.append(`<option value="${item.id}">${item.name}</option>`);
                    });
                }
            });
        }
    });

    // 2. Dependent Kecamatan → Desa
    $('#select-district').on('change', function () {
        const districtId = $(this).val();
        const subdistrictSelect = $('#id_subdistrict');
        subdistrictSelect.empty().append('<option value="">-- Pilih Desa --</option>').prop('disabled', true);

        if (districtId) {
            $.ajax({
                url: '/api/subdistric',
                type: 'GET',
                headers: { Authorization: getAuthorization() },
                data: { id_district: districtId },
                success: function (res) {
                    let dataDesa = res.data ? res.data : res;
                    if (Array.isArray(dataDesa) && dataDesa.length > 0) {
                        subdistrictSelect.prop('disabled', false);
                        $.each(dataDesa, function (i, item) {
                            subdistrictSelect.append(`<option value="${item.id}">${item.name}</option>`);
                        });
                    }
                }
            });
        }
    });
</script>
@endpush