<script src="https://cdn.jsdelivr.net/npm/lodash@4.17.21/lodash.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('gymDataPackage', () => ({
            modalTitle: 'Add Plan Gym Data',
            isSubmitting: false,
            isLoadingModal: false,
            isUpdateMode: false,
            errors: {},
            table: null,
            form: {
                id: '',
                plan_id: '',
                gym_id: '',
                pg_is_active: 1
            },

            init() {
                // ✅ Inisialisasi DataTable (sekali saja)
                if (!$.fn.dataTable.isDataTable('#datatable')) {
                    this.table = $('#datatable').DataTable({
                        processing: true,
                        serverSide: true,
                        scrollX: true,
                        ajax: {
                            url: '{{ route('plan_gym') }}',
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
                                data: 'pl_name'
                            },
                            {
                                data: 'g_name'
                            },
                            {
                                data: 'pg_is_active'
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
                                targets: [3]
                            },
                            {
                                searchable: false,
                                targets: [0, 3]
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

                // Listen for plan selected from child component
                window.addEventListener('selected-plan', e => {
                    this.form.plan_id = e.detail.id;
                });

                // Reset modal on close
                const modalEl = document.getElementById('modal');
                modalEl.addEventListener('hidden.bs.modal', () => this.resetForm());
            },

            openAddModal() {
                this.modalTitle = 'Add Plan Gym Data';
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
                    plan_id: '',
                    gym_id: '',
                    pg_is_active: 1
                };
                this.errors = {};

                // 🔽 Bersihkan select plan & gym
                window.dispatchEvent(new CustomEvent('reset-selectPlan'));
                window.dispatchEvent(new CustomEvent('reset-selectGym'));
            },

            async submitForm() {
                this.isSubmitting = true;
                this.errors = {};

                try {
                    const isUpdate = !!this.form.id;
                    const url = isUpdate ?
                        '{{ route('plan_gym.update', ['id' => ':id']) }}'.replace(':id', this
                            .form
                            .id) :
                        '{{ route('plan_gym.store') }}';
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
                    const res = await fetch('{{ route('plan_gym.edit', ['id' => ':id']) }}'
                        .replace(
                            ':id', id));
                    const data = await res.json();

                    this.modalTitle = 'Edit Plan Gym Data';
                    this.form = {
                        id: data.data.id,
                        plan_id: data.data.plan_id,
                        gym_id: data.data.gym_id,
                        pg_is_active: data.data.pg_is_active ?? 1
                    };
                    this.errors = {};

                    // 🔽 Tambahkan ini untuk update komponen selectPlanCode
                    window.dispatchEvent(new CustomEvent('set-plan', {
                        detail: {
                            id: data.data.plan_id,
                            text: data.data.plan?.pl_name ?? data.data.pl_name ??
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
                            '{{ route('plan_gym.destroy', ['id' => ':id']) }}'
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

        Alpine.data('selectPlanCode', () => ({
            searchPlan: '',
            codesPlan: [],
            openPlan: false,
            isLoadingPlan: false,
            selectedPlan: null,
            fetchCodesDebouncedPlan: _.debounce(function() {
                this.fetchCodesPlan();
            }, 400),

            async fetchCodesPlan() {
                this.isLoadingPlan = true;

                try {
                    const term = this.searchPlan.trim();
                    const url = term ?
                        `{{ route('plan.select') }}?term=${term}` :
                        `{{ route('plan.select') }}`; // tampilkan semua jika kosong

                    const res = await fetch(url);
                    const data = await res.json();
                    this.codesPlan = data.results || [];
                } catch (e) {
                    this.codesPlan = [];
                } finally {
                    this.isLoadingPlan = false;
                }
            },

            onInputPlan() {
                this.openPlan = true;
                this.fetchCodesDebouncedPlan();
            },

            selectCodePlan(item) {
                this.selectedPlan = item;
                this.searchPlan = item.text;
                this.openPlan = false;
                this.$refs.hiddenValuePlan.value = item.id;
                this.$dispatch('selected-plan', item);
            },

            init() {
                document.addEventListener('click', (e) => {
                    if (!this.$el.contains(e.target)) this.openPlan = false;
                });

                // 🔽 Dengarkan event set-plan dari parent (edit mode)
                window.addEventListener('set-plan', (e) => {
                    const {
                        id,
                        text
                    } = e.detail;
                    this.selectedPlan = {
                        id: id,
                        text: text
                    };
                    this.searchPlan = text;
                    this.$refs.hiddenValuePlan.value = id;
                });

                // 🔽 Reset saat modal add dibuka
                window.addEventListener('reset-selectPlan', () => {
                    this.searchPlan = '';
                    this.selectedPlan = null;
                    this.$refs.hiddenValuePlan.value = '';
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
