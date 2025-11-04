<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('menuDataSetting', () => ({
            form: {
                id: 1, // ✅ tambahkan ID di sini
                st_name: @json($data['data']->st_name),
                st_address: @json($data['data']->st_address),
                st_phone: @json($data['data']->st_phone),
                st_email: @json($data['data']->st_email),
                st_website: @json($data['data']->st_website),
                st_description: @json($data['data']->st_description)
            },
            loading: false,
            successMessage: '',
            errorMessage: '',
            isUpdateMode: true,
            isLoadingModal: false,

            init() {
                console.log('Menu Data Setting initialized');
            },

            async submitForm() {
                this.loading = true;
                this.successMessage = '';
                this.errorMessage = '';

                try {
                    const response = await fetch('{{ route('setting.update', ['id' => 1]) }}', {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify(this.form)
                    });

                    const result = await response.json();

                    if (response.ok) {
                        this.successMessage = result.message || 'Data berhasil disimpan!';
                    } else {
                        this.errorMessage = result.message ||
                            'Terjadi kesalahan saat menyimpan data.';
                    }
                } catch (err) {
                    this.errorMessage = 'Gagal mengirim data ke server.';
                    console.error(err);
                } finally {
                    this.loading = false;
                }
            }
        }));
    });
</script>
