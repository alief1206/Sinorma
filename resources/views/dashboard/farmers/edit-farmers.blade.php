<!-- Modal untuk Edit Data -->
<div class="modal fade" id="edit-farmers" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel"
aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">Edit Data Pertanian</h5>
                <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="editForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="edit-id">
                    <div class="form-group">
                        <label for="edit-nama">Nama</label>
                        <input type="text" id="edit-nama" name="name" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit-nik">NIK</label>
                        <input type="text" id="edit-nik" name="nik" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit-id_subdistrict">Kecamatan</label>
                        <input type="text" id="edit-id_subdistrict" name="id_subdistrict" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit-land_area">Land Area</label>
                        <input type="text" id="edit-land_area" name="land_area" class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="edit-address">Alamat</label>
                        <input type="text" name="address" id="edit-address" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit-kel-tani">Kelompok Tani</label>
                        <input type="text" id="edit-kel-tani" name="kel-tani" class="form-control">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>


