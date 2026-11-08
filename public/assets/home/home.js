document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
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
                    'X-CSRF-TOKEN': csrfToken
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
                    document.getElementById('subdistricts').value = data.subdistricts || ''; // Set default empty if not available
                    document.getElementById('districts').value = data.districts || ''; // Set default empty if not available
                    document.getElementById('land_area').value = data.land_area;

                    // Tambahkan bantuan
                    let bantuanContainer = document.querySelector('#output-search .form-group .d-flex');
                    if (bantuanContainer) {
                        // Clear existing labels
                        bantuanContainer.innerHTML = '';
                        if (data.bantuan && Array.isArray(data.bantuan)) {
                            data.bantuan.forEach(bantuan => {
                                let label = document.createElement('label');
                                label.className = 'text-black';
                                label.innerText = bantuan;
                                bantuanContainer.appendChild(label);
                            });
                        }
                    }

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
