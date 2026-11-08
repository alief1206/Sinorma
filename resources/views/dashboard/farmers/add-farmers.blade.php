<div class="modal fade" id="add-pertanian" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">Tambah Data Pertanian</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form class="needs-validation" novalidate="" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group row mb-3">
                        <label for="name" class="col-sm-3 col-form-label">Nama</label>
                        <div class="col-sm-9">
                            <input type="text" id="name" name="name" class="form-control" placeholder="Masukkan Nama">
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="nik" class="col-sm-3 col-form-label">NIK</label>
                        <div class="col-sm-9">
                            <input type="text" id="nik" name="nik" class="form-control" placeholder="Masukkan NIK">
                        </div>
                    </div>
                    <div class="form-group row mb-3">
                        <label for="id_subdistrict" class="col-sm-3 col-form-label">Kecamatan</label>
                        <div class="col-sm-9">
                            <input type="text" id="id_subdistrict" name="id_subdistrict" class="form-control" placeholder="Masukkan Kecamatan">
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="land_area" class="col-sm-3 col-form-label">Land Area</label>
                        <div class="col-sm-9">
                            <input type="text" id="land_area" name="land_area" class="form-control" placeholder="Masukkan Luas Lahan">
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="address" class="col-sm-3 col-form-label">Alamat</label>
                        <div class="col-sm-9">
                            <input type="text" id="address" name="address" class="form-control" placeholder="Masukkan Alamat">
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="kel-tani" class="col-sm-3 col-form-label">Kelompok Tanii</label>
                        <div class="col-sm-9">
                            <label for="">1adadadada</label>
                            <label for="">2dadadad</label>
                            <input type="text" id="kel-tani" name="kel-tani" class="form-control" placeholder="Masukkan Kelompok Tani">
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Tambah</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
