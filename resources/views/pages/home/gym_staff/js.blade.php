<script src="https://cdn.jsdelivr.net/npm/lodash@4.17.21/lodash.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('staffDataGym', () => ({
            modalTitle: 'Add Gym Staff Data',
            isSubmitting: false,
            isLoadingModal: false,
            isUpdateMode: false,
            errors: {},
            table: null,
            form: {
                id: '',
                user_id: '',
                gym_id: '',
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
                            url: '{{ route('gym_staff') }}',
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
                                data: 'name'
                            },
                            {
                                data: 'r_name'
                            },
                            {
                                data: 'g_name'
                            },
                            {
                                data: 'gs_is_active'
                            },
                            {
                                data: 'action',
                                name: 'action'
                            }
                        ],
                        columnDefs: [{
                                targets: [0, 4],
                                className: "text-center"
                            },
                            {
                                orderable: false,
                                targets: [4]
                            },
                            {
                                searchable: false,
                                targets: [0, 4]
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

                // Listen for gym selected from child component
                window.addEventListener('selected-gym', e => {
                    this.form.gym_id = e.detail.id;
                });

                // Listen for user selected from child component
                window.addEventListener('selected-user', e => {
                    this.form.user_id = e.detail.id;
                });

                // Reset modal on close
                const modalEl = document.getElementById('modal');
                modalEl.addEventListener('hidden.bs.modal', () => this.resetForm());
            },

            openAddModal() {
                this.modalTitle = 'Add Gym Staff Data';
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
                    user_id: '',
                    gym_id: '',
                    gs_is_active: 1
                };
                this.errors = {};

                // 🔽 Bersihkan select user & gym
                window.dispatchEvent(new CustomEvent('reset-selectUser'));
                window.dispatchEvent(new CustomEvent('reset-selectGym'));
            },

            async submitForm() {
                this.isSubmitting = true;
                this.errors = {};

                try {
                    const isUpdate = !!this.form.id;
                    const url = isUpdate ?
                        '{{ route('gym_staff.update', ['id' => ':id']) }}'.replace(':id', this
                            .form
                            .id) :
                        '{{ route('gym_staff.store') }}';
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
                    const res = await fetch('{{ route('gym_staff.edit', ['id' => ':id']) }}'
                        .replace(
                            ':id', id));
                    const data = await res.json();

                    this.modalTitle = 'Edit Gym Staff Data';
                    this.form = {
                        id: data.data.id,
                        user_id: data.data.user_id,
                        gym_id: data.data.gym_id,
                        gs_is_active: data.data.gs_is_active ?? 1
                    };
                    this.errors = {};

                    // 🔽 Tambahkan ini untuk update komponen selectUserCode
                    window.dispatchEvent(new CustomEvent('set-user', {
                        detail: {
                            id: data.data.user_id,
                            text: data.data.user?.name ?? data.data.name ??
                                ''
                        }
                    }));

                    // 🔽 Tambahkan ini untuk update komponen selectGymCode
                    window.dispatchEvent(new CustomEvent('set-gym', {
                        detail: {
                            id: data.data.gym_id,
                            text: data.data.gym?.g_name ?? data.data.g_name ?? ''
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
                            '{{ route('gym_staff.destroy', ['id' => ':id']) }}'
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

        Alpine.data('selectUserCode', () => ({
            searchUser: '',
            codesUser: [],
            openUser: false,
            isLoadingUser: false,
            selectedUser: null,
            fetchCodesDebouncedUser: _.debounce(function() {
                this.fetchCodesUser();
            }, 400),

            async fetchCodesUser() {
                this.isLoadingUser = true;

                try {
                    const term = this.searchUser.trim();
                    const url = term ?
                        `{{ route('user.select') }}?term=${term}` :
                        `{{ route('user.select') }}`; // tampilkan semua jika kosong

                    const res = await fetch(url);
                    const data = await res.json();
                    this.codesUser = data.results || [];
                } catch (e) {
                    this.codesUser = [];
                } finally {
                    this.isLoadingUser = false;
                }
            },

            onInputUser() {
                this.openUser = true;
                this.fetchCodesDebouncedUser();
            },

            selectCodeUser(item) {
                this.selectedUser = item;
                this.searchUser = item.text;
                this.openUser = false;
                this.$refs.hiddenValueUser.value = item.id;
                this.$dispatch('selected-user', item);
            },

            init() {
                document.addEventListener('click', (e) => {
                    if (!this.$el.contains(e.target)) this.openUser = false;
                });

                // 🔽 Dengarkan event set-user dari parent (edit mode)
                window.addEventListener('set-user', (e) => {
                    const {
                        id,
                        text
                    } = e.detail;
                    this.selectedUser = {
                        id: id,
                        text: text
                    };
                    this.searchUser = text;
                    this.$refs.hiddenValueUser.value = id;
                });

                // 🔽 Reset saat modal add dibuka
                window.addEventListener('reset-selectUser', () => {
                    this.searchUser = '';
                    this.selectedUser = null;
                    this.$refs.hiddenValueUser.value = '';
                });
            }
        }));

        Alpine.data('selectGymCode', () => ({
            searchGym: '',
            codesGym: [],
            openGym: false,
            isLoadingGym: false,
            selectedGym: null,
            fetchCodesDebouncedGym: _.debounce(function() {
                this.fetchCodesGym();
            }, 400),

            async fetchCodesGym() {
                this.isLoadingGym = true;

                try {
                    const term = this.searchGym.trim();
                    const url = term ?
                        `{{ route('gym.select') }}?term=${term}` :
                        `{{ route('gym.select') }}`; // tampilkan semua jika kosong

                    const res = await fetch(url);
                    const data = await res.json();
                    this.codesGym = data.results || [];
                } catch (e) {
                    this.codesGym = [];
                } finally {
                    this.isLoadingGym = false;
                }
            },

            onInputGym() {
                this.openGym = true;
                this.fetchCodesDebouncedGym();
            },

            selectCodeGym(item) {
                this.selectedGym = item;
                this.searchGym = item.text;
                this.openGym = false;
                this.$refs.hiddenValueGym.value = item.id;
                this.$dispatch('selected-gym', item);
            },

            init() {
                document.addEventListener('click', (e) => {
                    if (!this.$el.contains(e.target)) this.openGym = false;
                });

                // 🔽 Dengarkan event set-gym dari parent (edit mode)
                window.addEventListener('set-gym', (e) => {
                    const {
                        id,
                        text
                    } = e.detail;
                    this.selectedGym = {
                        id: id,
                        text: text
                    };
                    this.searchGym = text;
                    this.$refs.hiddenValueGym.value = id;
                });

                // 🔽 Reset saat modal add dibuka
                window.addEventListener('reset-selectGym', () => {
                    this.searchGym = '';
                    this.selectedGym = null;
                    this.$refs.hiddenValueGym.value = '';
                });
            }
        }));
    });
</script>
