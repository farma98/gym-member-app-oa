<script src="https://cdn.jsdelivr.net/npm/lodash@4.17.21/lodash.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('cityDataLocation', () => ({
            modalTitle: 'Add City Data',
            isSubmitting: false,
            isLoadingModal: false,
            isUpdateMode: false,
            errors: {},
            table: null,
            form: {
                id: '',
                c_name: '',
                province_id: '',
            },

            init() {
                // ✅ Inisialisasi DataTable (sekali saja)
                if (!$.fn.dataTable.isDataTable('#datatable')) {
                    this.table = $('#datatable').DataTable({
                        processing: true,
                        serverSide: true,
                        scrollX: true,
                        ajax: {
                            url: '{{ route('city') }}',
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
                                data: 'c_name'
                            },
                            {
                                data: 'p_name'
                            },
                            {
                                data: 'action',
                                name: 'action'
                            }
                        ],
                        columnDefs: [{
                                targets: [0, 3],
                                className: "text-center"
                            },
                            {
                                orderable: false,
                                targets: [2, 3]
                            },
                            {
                                searchable: false,
                                targets: [0, 2, 3]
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

                // Listen for province selected from child component
                window.addEventListener('selected-province', e => {
                    this.form.province_id = e.detail.id;
                });

                // Reset modal on close
                const modalEl = document.getElementById('modal');
                modalEl.addEventListener('hidden.bs.modal', () => this.resetForm());
            },

            openAddModal() {
                this.modalTitle = 'Add City Data';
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
                    c_name: '',
                    province_id: ''
                };
                this.errors = {};
            },

            async submitForm() {
                this.isSubmitting = true;
                this.errors = {};

                try {
                    const isUpdate = !!this.form.id;
                    const url = isUpdate ?
                        '{{ route('city.update', ['id' => ':id']) }}'.replace(':id', this
                            .form
                            .id) :
                        '{{ route('city.store') }}';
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
                        if (isUpdate) {
                            this.closeModal();
                        } else {
                            this.resetForm();
                        }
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
                    const res = await fetch('{{ route('city.edit', ['id' => ':id']) }}'
                        .replace(
                            ':id', id));
                    const data = await res.json();

                    this.modalTitle = 'Edit City Data';
                    this.form = {
                        id: data.data.id,
                        c_name: data.data.c_name,
                        province_id: data.data.province_id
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
                            '{{ route('city.destroy', ['id' => ':id']) }}'
                            .replace(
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
            }
        }));

        Alpine.data('selectProvinceCode', () => ({
            search: '',
            codes: [],
            open: false,
            isLoading: false,
            selected: null,
            fetchCodesDebounced: _.debounce(function() {
                this.fetchCodes();
            }, 400),

            async fetchCodes() {
                this.isLoading = true;

                try {
                    const term = this.search.trim();
                    const url = term ?
                        `{{ route('province.select') }}?term=${term}` :
                        `{{ route('province.select') }}`; // tampilkan semua jika kosong

                    const res = await fetch(url);
                    const data = await res.json();
                    this.codes = data.results || [];
                } catch (e) {
                    this.codes = [];
                } finally {
                    this.isLoading = false;
                }
            },

            onInput() {
                this.open = true;
                this.fetchCodesDebounced();
            },

            selectCode(item) {
                this.selected = item;
                this.search = item.text;
                this.open = false;
                this.$refs.hiddenValue.value = item.id;
                this.$dispatch('selected-province', item);
            },

            init() {
                document.addEventListener('click', (e) => {
                    if (!this.$el.contains(e.target)) this.open = false;
                });

                // 🔽 Dengarkan event set-province dari parent (edit mode)
                window.addEventListener('set-province', (e) => {
                    const {
                        id,
                        text
                    } = e.detail;
                    this.selected = {
                        id: id,
                        text: text
                    };
                    this.search = text;
                    this.$refs.hiddenValue.value = id;
                });
            }
        }));
    });
</script>
