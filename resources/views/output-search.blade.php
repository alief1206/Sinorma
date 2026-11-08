<div class="modal fade" id="output-search" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success">
                <h5 class="modal-title text-white text-center" @style('margin-left:150px;') id="editUserModalLabel">Hasil Pencarian</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form class="needs-validation" novalidate="" method="POST" enctype="multipart/form-data">
                    <div class="form-group row mb-3">
                        <label for="name" class="col-sm-3 col-form-label text-black">Nama</label>
                        <div class="col-sm-9">
                            <input type="text" id="name" name="name" class="form-control" placeholder="Nama" readonly>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="kel-tani" class="col-sm-3 col-form-label text-black">Kelompok Tani</label>
                        <div class="col-sm-9">
                            <input type="text" id="farmer_group" name="farmer_group" class="form-control" placeholder="Kelompok Tani" readonly>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="subdistricts" class="col-sm-3 col-form-label text-black">Desa</label>
                        <div class="col-sm-9">
                            <input type="text" id="subdistricts" name="subdistricts" class="form-control" placeholder="Desa" readonly>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="districts" class="col-sm-3 col-form-label text-black">Kecamatan</label>
                        <div class="col-sm-9">
                            <input type="text" id="districts" name="districts" class="form-control" placeholder="Kecamatan" readonly>
                        </div>
                    </div>

                    <div class="form-group row mb-3">
                        <label for="land_area" class="col-sm-3 col-form-label text-black">Luas Lahan</label>
                        <div class="col-sm-9">
                            <input type="text" id="land_area" name="land_area" class="form-control" placeholder="Luas Lahan" readonly>
                        </div>
                    </div>
                    <div class="form-group row mb-3">
                        <label for="Bantuan" class="col-sm-3 col-form-label text-black">Jenis Bantuan</label>
                        <div class="col-sm-9">
                            <div class="d-flex flex-column">
                                <label class="text-black">Satu</label>
                                <label class="text-black">Dua</label>
                                <label class="text-black">Tiga</label>
                                <label class="text-black">Empat</label>
                            </div>
                        </div>
                    </div>

                    {{-- <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Tambah</button>
                    </div> --}}
                </form>
            </div>

        </div>
    </div>
</div>
