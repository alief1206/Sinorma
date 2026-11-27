@push('script')
<script>
    $(document).ready(function(){
        $(document).on('click', '.btn-update-profile', (e) => {
            setLoading($(e.currentTarget), true);

            const data = {
                name: $('[name=name]').val(),
                current_password: $('[name=current_password]').val(),
                password: $('[name=password]').val(),
                password_confirmation: $('[name=password_confirmation]').val(),
            };

            updateProfile(data, () => setLoading($(e.currentTarget), false));
        });

        function updateProfile(data, callback) {
            const url = `{{ route('api.change-profile') }}`;

            apiRequest('POST', url, data, (res) => {
                if (res.status) {
                    showMessage('success', res.message);
                    setTimeout(() => {
                        window.location.href = "{{ route('dashboard.profile') }}"
                    }, 1000);
                }
                if (callback) callback();
            }, (xhr, status, err) => {
                const res = xhr.responseJSON;
                if (res && !res.status) {
                    showMessage('error', res.message);
                }
                if (callback) callback();
            });
        }
    });
</script>
@endpush
