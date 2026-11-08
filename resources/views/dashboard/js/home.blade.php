@push('script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('btn-search').addEventListener('click', function() {
                let nik = document.getElementById('nik').value;

                if (nik === '') {
                    alert('Silakan masukkan NIK');
                    return;
                }

                // Tampilkan indikator loading
                document.getElementById('btn-search').innerText = 'Loading...';
                document.getElementById('btn-search').disabled = true;

                // AJAX request ke server untuk mencari data berdasarkan NIK
                fetch('/search-nik', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}' // Laravel CSRF protection
                        },
                        body: JSON.stringify({
                            nik: nik
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        // Kembali ke tombol normal setelah response diterima
                        document.getElementById('btn-search').innerText = 'Cari';
                        document.getElementById('btn-search').disabled = false;

                        if (data.success) {
                            // Isi modal dengan data dari server
                            document.getElementById('name').value = data.name;
                            document.getElementById('farmer_group').value = data.farmer_group;
                            document.getElementById('subdistricts').value = data.subdistricts;
                            document.getElementById('districts').value = data.districts;
                            document.getElementById('land_area').value = data.land_area;

                            // Tambahkan bantuan
                            let bantuanLabels = document.querySelectorAll(
                                '#output-search .form-group .text-black');
                            bantuanLabels.forEach((label, index) => {
                                if (data.bantuan && data.bantuan[index]) {
                                    label.innerText = data.bantuan[index];
                                } else {
                                    label.innerText = ''; // Kosongkan jika tidak ada data
                                }
                            });

                            // Tampilkan modal setelah data berhasil di-load
                            let modal = new bootstrap.Modal(document.getElementById('output-search'));
                            modal.show();
                        } else {
                            alert('Data tidak ditemukan');
                        }
                    })
                    .catch(error => {
                        // Kembali ke tombol normal jika ada error
                        document.getElementById('btn-search').innerText = 'Cari';
                        document.getElementById('btn-search').disabled = false;

                        console.error('Error:', error);
                    });
            });
        });
    </script>
@endpush
