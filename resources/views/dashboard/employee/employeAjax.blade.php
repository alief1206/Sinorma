<script src="https://code.jquery.com/jquery-3.6.0.min.js"
    integrity="sha256-+4pfP8tKG+KqF02zbAOqPIdHUglq3eRsTp3h2iKZnM4=" crossorigin="anonymous"></script>
<script>
    $(document).ready(function() {
        // Tangkap event submit form
        $('form').on('submit', function(e) {
            e.preventDefault(); // Hentikan form submission standar

            // Ambil data dari form
            let formData = new FormData(this);

            $.ajax({
                url: "{{ route('add-employee') }}", // URL untuk request
                type: "POST", // Tipe request
                data: formData, // Data form
                processData: false, // Jangan proses data
                contentType: false, // Jangan tetapkan content-type
                success: function(response) {
                    if (response.success) {
                        // Tampilkan pesan sukses
                        alert(response.message);
                        // Bisa juga tambahkan logika untuk update UI jika perlu
                    }
                },
                error: function(xhr) {
                    // Tampilkan error jika ada
                    alert('Error: ' + xhr.responseText);
                }
            });
        });
    });
</script>
<script>
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
</script>

{{-- Delete Ajax --}}
<script>
    $(document).ready(function() {
        // Handle delete button click
        $('.btn-delete').on('click', function() {
            var id = $(this).data('id');
            var url = '/employee/' + id; // URL untuk request delete

            if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content') // CSRF token
                    },
                    success: function(response) {
                        alert(response.success);
                        // Refresh or remove the deleted row from the table
                        location.reload(); // Refresh halaman untuk melihat hasil
                    },
                    error: function(xhr) {
                        alert('Gagal menghapus data');
                    }
                });
            }
        });
    });
</script>


{{-- Edit Employee --}}
<script>
    // Fungsi untuk membuka modal edit dan mengisi form dengan data
    function editEmployee(id) {
        $.ajax({
            url: '/employee/' + id, // URL untuk mendapatkan data petani berdasarkan ID
            type: 'GET',
            success: function(response) {
                // Isi form dengan data yang diterima dari server
                $('#edit-id').val(response.data.id);
                $('#edit-nama').val(response.data.name);
                $('#edit-email').val(response.data.email);
                $('#edit-password').val(response.data.password);

                // Buka modal edit
                $('#edit-employee').modal('show');
            },
            error: function(xhr) {
                alert('Error: ' + xhr.responseText);
            }
        });
    }
</script>

<script>
    $(document).ready(function() {
        // Tangkap event submit pada form edit
        $('#editForm').on('submit', function(e) {
            e.preventDefault(); // Hentikan submit standar

            // Ambil data dari form
            let formData = {
                name: $('#edit-nama').val(),
                email: $('#edit-email').val(),
                password: $('#edit-password').val(),
                _token: $('input[name=_token]').val()
            };

            let id = $('#edit-id').val(); // Dapatkan ID yang akan diupdate

            // Lakukan request AJAX untuk update
            $.ajax({
                url: '/employee/update/' + id,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        // Tutup modal
                        $('#edit-employee').modal('hide');
                        // Bisa juga tambahkan logika untuk update UI jika diperlukan
                    }
                },
                error: function(xhr) {
                    alert('Error: ' + xhr.responseText);
                }
            });
        });
    });
</script>
