<script src="https://cdn.jsdelivr.net/npm/lodash@4.17.21/lodash.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('areaDataGym', () => ({
            modalTitle: 'Add Gym Data',
            isSubmitting: false,
            isLoadingModal: false,
            isUpdateMode: false,
            errors: {},
            table: null,
            form: {
                id: '',
                g_name: '',
                g_phone: '',
                g_email: '',
                g_website: '',
                g_opening_time: '',
                g_closing_time: '',
                province_id: '',
                city_id: '',
                g_latitude: '',
                g_longitude: '',
                g_address: '',
                g_photo: '',
                gs_is_active: 1
            },

            init() {
                // ✅ Inisialisasi DataTable (sekali saja)
                if (!$.fn.dataTable.isDataTable('#datatable')) {
                    this.table = $('#datatable').DataTable({
                        processing: true,
                        serverSide: true,
                        scrollX: true,
                        ajax: {
                            url: '{{ route('gym') }}',
                            error: function(xhr) {
                                alert(xhr.responseJSON?.message ||
                                    'Failed to fetch data from server.');
                            }
                        },
                        order: [
                            [0, "asc"]
                        ],
                        columns: [{
                                data: 'DT_RowIndex',
                                name: 'DT_RowIndex'
                            },
                            {
                                data: 'g_name'
                            },
                            {
                                data: 'g_phone'
                            },
                            {
                                data: 'g_address'
                            },
                            {
                                data: 'g_is_active'
                            },
                            {
                                data: 'action',
                                name: 'action'
                            }
                        ],
                        columnDefs: [{
                                targets: [0, 4, 5],
                                className: "text-center"
                            },
                            {
                                orderable: false,
                                targets: [4, 5]
                            },
                            {
                                searchable: false,
                                targets: [0]
                            }
                        ]
                    });
                } else {
                    this.table = $('#datatable').DataTable();
                }

                // ✅ Bind tombol edit/delete
                $('#datatable').on('click', '.btn-edit', e => this.editItem($(e.currentTarget).data(
                    'id')));
                $('#datatable').on('click', '.btn-delete', e => this.deleteItem($(e.currentTarget)
                    .data('id')));

                // Listen for city selected from child component
                window.addEventListener('selected-city', e => {
                    this.form.city_id = e.detail.id;
                });

                // Listen for province selected from child component
                window.addEventListener('selected-province', e => {
                    this.form.province_id = e.detail.id;
                });

                // Reset modal on close
                const modalEl = document.getElementById('modal');
                modalEl.addEventListener('hidden.bs.modal', () => this.resetForm());
            },

            openAddModal() {
                this.modalTitle = 'Add Gym Data';
                this.resetForm();

                this.isLoadingModal = true; // tampilkan tombol loading
                setTimeout(() => {
                    this.isLoadingModal = false; // sembunyikan loading
                    new bootstrap.Modal(document.getElementById('modal')).show();
                }, 500);

            },

            resetForm() {
                this.form = {
                    id: '',
                    g_name: '',
                    g_phone: '',
                    g_email: '',
                    g_website: '',
                    g_opening_time: '',
                    g_closing_time: '',
                    province_id: '',
                    city_id: '',
                    g_latitude: '',
                    g_longitude: '',
                    g_address: '',
                    g_photo: '',
                    gs_is_active: 1
                };
                this.errors = {};
            },

            async submitForm() {
                this.isSubmitting = true;
                this.errors = {};

                try {
                    const isUpdate = !!this.form.id;
                    const url = isUpdate ?
                        '{{ route('gym.update', ['id' => ':id']) }}'.replace(':id', this.form
                            .id) :
                        '{{ route('gym.store') }}';
                    const method = isUpdate ? 'PUT' : 'POST';

                    const response = await fetch(url, {
                        method,
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector(
                                'meta[name="csrf-token"]').content,
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams(this.form)
                    });

                    const data = await response.json();
                    this.isSubmitting = false;

                    if (data.status) {
                        toastr.success(data.message, 'Success');
                        this.closeModal();
                        this.resetForm();
                        this.table.ajax.reload(null, false);
                    } else {
                        if (data.errors) this.errors = data.errors;
                        else toastr.error(data.message || 'Error occurred');
                    }
                } catch (err) {
                    this.isSubmitting = false;
                    toastr.error('Server error occurred.');
                }
            },

            async editItem(id) {
                try {
                    const res = await fetch('{{ route('gym.edit', ['id' => ':id']) }}'.replace(
                        ':id', id));
                    const data = await res.json();

                    this.modalTitle = 'Edit Gym Data';
                    this.form = {
                        id: data.data.id,
                        ...data.data
                    };
                    this.errors = {};

                    // 🔽 Tambahkan ini untuk update komponen selectProvinceCode
                    window.dispatchEvent(new CustomEvent('set-province', {
                        detail: {
                            id: data.data.province_id,
                            text: data.data.province?.p_name ?? data.data.p_name ??
                                ''
                        }
                    }));

                    // 🔽 Tambahkan ini untuk update komponen selectCityCode
                    window.dispatchEvent(new CustomEvent('set-city', {
                        detail: {
                            id: data.data.city_id,
                            text: data.data.city?.c_name ?? data.data.c_name ??
                                ''
                        }
                    }));

                    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(
                        'modal'));
                    modal.show();
                } catch (err) {
                    toastr.error('Failed to load data.', 'Error');
                }
            },

            deleteItem(id) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "Data will be permanently deleted!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Delete!',
                    cancelButtonText: 'Cancel'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        const res = await fetch(
                            '{{ route('gym.destroy', ['id' => ':id']) }}'.replace(
                                ':id', id), {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector(
                                        'meta[name="csrf-token"]').content
                                }
                            });

                        const data = await res.json();
                        if (data.status) {
                            Swal.fire('Deleted!', data.message, 'success');
                            this.table.ajax.reload(null, false);
                        } else {
                            Swal.fire('Failed!', data.message, 'error');
                        }
                    }
                });
            },

            closeModal() {
                const modalEl = document.getElementById('modal');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();

                // ✅ Bersihkan backdrop manual
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
            },
        }));

        Alpine.data('selectProvinceCode', () => ({
            searchProvince: '',
            codesProvince: [],
            openProvince: false,
            isLoadingProvince: false,
            selectedProvince: null,
            fetchCodesDebouncedProvince: _.debounce(function() {
                this.fetchCodesProvince();
            }, 400),

            async fetchCodesProvince() {
                this.isLoadingProvince = true;

                try {
                    const term = this.searchProvince.trim();
                    const url = term ?
                        `{{ route('province.select') }}?term=${term}` :
                        `{{ route('province.select') }}`; // tampilkan semua jika kosong

                    const res = await fetch(url);
                    const data = await res.json();
                    this.codesProvince = data.results || [];
                } catch (e) {
                    this.codesProvince = [];
                } finally {
                    this.isLoadingProvince = false;
                }
            },

            onInputProvince() {
                this.openProvince = true;
                this.fetchCodesDebouncedProvince();
            },

            selectCodeProvince(item) {
                this.selectedProvince = item;
                this.searchProvince = item.text;
                this.openProvince = false;
                this.$refs.hiddenValueProvince.value = item.id;
                this.$dispatch('selected-province', item);
            },

            init() {
                document.addEventListener('click', (e) => {
                    if (!this.$el.contains(e.target)) this.openProvince = false;
                });

                // 🔽 Dengarkan event set-province dari parent (edit mode)
                window.addEventListener('set-province', (e) => {
                    const {
                        id,
                        text
                    } = e.detail;
                    this.selectedProvince = {
                        id: id,
                        text: text
                    };
                    this.searchProvince = text;
                    this.$refs.hiddenValueProvince.value = id;
                });
            }
        }));

        Alpine.data('selectCityCode', () => ({
            searchCity: '',
            codesCity: [],
            openCity: false,
            isLoadingCity: false,
            selectedCity: null,
            fetchCodesDebouncedCity: _.debounce(function() {
                this.fetchCodesCity();
            }, 400),

            async fetchCodesCity() {
                this.isLoadingCity = true;

                try {
                    const term = this.searchCity.trim();
                    const url = term ?
                        `{{ route('city.select') }}?term=${term}` :
                        `{{ route('city.select') }}`; // tampilkan semua jika kosong

                    const res = await fetch(url);
                    const data = await res.json();
                    this.codesCity = data.results || [];
                } catch (e) {
                    this.codesCity = [];
                } finally {
                    this.isLoadingCity = false;
                }
            },

            onInputCity() {
                this.openCity = true;
                this.fetchCodesDebouncedCity();
            },

            selectCodeCity(item) {
                this.selectedCity = item;
                this.searchCity = item.text;
                this.openCity = false;
                this.$refs.hiddenValueCity.value = item.id;
                this.$dispatch('selected-city', item);
            },

            init() {
                document.addEventListener('click', (e) => {
                    if (!this.$el.contains(e.target)) this.openCity = false;
                });

                // 🔽 Dengarkan event set-city dari parent (edit mode)
                window.addEventListener('set-city', (e) => {
                    const {
                        id,
                        text
                    } = e.detail;
                    this.selectedCity = {
                        id: id,
                        text: text
                    };
                    this.searchCity = text;
                    this.$refs.hiddenValueCity.value = id;
                });
            }
        }));
    });
</script>
