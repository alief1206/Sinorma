<!-- Modal untuk Edit Data -->
<div class="modal fade" id="edit-employee" tabindex="-1" role="dialog" aria-labelledby="editUserModalLabel"
aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editUserModalLabel">Edit Data Pegawai</h5>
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
                        <label for="edit-email">Email</label>
                        <input type="text" id="edit-email" name="email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit-password">Password</label>
                        <input type="text" id="edit-password" name="password" class="form-control">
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


