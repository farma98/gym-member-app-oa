<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('gymDataPackage', () => ({
            modalTitle: 'Add Plan Gym Data',
            modalTitleDetail: 'Detail Plan Gym Data',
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
            planSelect: null,
            gymSelect: null,

            init() {
                // destroy instance lama jika ada
                if (this.planSelect) {
                    this.planSelect.destroy();
                    this.planSelect = null;
                }
                if (this.gymSelect) {
                    this.gymSelect.destroy();
                    this.gymSelect = null;
                }

                this.planSelect = new TomSelect('#plan_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose Plan',
                    load: function(query, callback) {
                        let url = "{{ route('plan.select') }}";
                        if (query.length > 0) url +=
                            `?term=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

                this.gymSelect = new TomSelect('#gym_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose Gym',
                    load: function(query, callback) {
                        let url = "{{ route('gym.select') }}";
                        if (query.length > 0) url +=
                            `?term=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

                this.planSelect.on('change', (val) => {
                    this.form.plan_id = val;
                });

                // Bind event
                this.gymSelect.on('change', (val) => {
                    this.form.gym_id = val;
                });

                // ✅ Inisialisasi DataTable (sekali saja)
                if (!$.fn.dataTable.isDataTable('#datatable')) {
                    this.table = $('#datatable').DataTable({
                        processing: true,
                        serverSide: true,
                        scrollX: true,
                        scrollY: '400px', // ✅ tetap gunakan px, bukan angka saja
                        scrollCollapse: true,
                        deferRender: true,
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
                                targets: [0, 3, 4],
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
                        ],
                        language: {
                            emptyTable: "<div style='height:300px; display:flex; align-items:center; justify-content:center;'>No data available</div>"
                        },
                        initComplete: function() {
                            $('.dataTables_scrollBody').css('min-height',
                                '400px'); // ✅ Pastikan tinggi minimal tampil
                        }
                    });
                } else {
                    this.table = $('#datatable').DataTable();
                }

                // ✅ Bind tombol detail/edit/delete
                $('#datatable').on('click', '.btn-detail', e => this.detailItem($(e.currentTarget)
                    .data('id')));
                $('#datatable').on('click', '.btn-edit', e => this.editItem($(e.currentTarget).data(
                    'id')));
                $('#datatable').on('click', '.btn-delete', e => this.deleteItem($(e.currentTarget)
                    .data('id')));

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

                    // 🔥 langsung load data
                    this.planSelect.load("");
                    this.gymSelect.load("");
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

                if (this.gymSelect) {
                    this.gymSelect.clear();
                    this.gymSelect.clearOptions();
                }
                if (this.gymSelect) {
                    this.gymSelect.clear();
                    this.gymSelect.clearOptions();
                }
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

            async detailItem(id) {
                function formatRupiah(angka) {
                    if (angka == null || isNaN(angka)) return '-';
                    return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                }

                try {
                    const res = await fetch('{{ route('plan_gym.show', ['id' => ':id']) }}'
                        .replace(
                            ':id', id));
                    const json = await res.json();

                    if (!json.status) {
                        toastr.error(json.message || 'Data not found.', 'Error');
                        return;
                    }

                    const data = json.data;

                    // isi nilai ke tabel
                    document.getElementById('detail-name').textContent = data.pl_name ?? '-';
                    document.getElementById('detail-type').innerHTML = data.pl_type ==
                        1 ?
                        '<span class="badge bg-success">CREDIT</span>' :
                        '<span class="badge bg-danger">DURATION</span>';
                    document.getElementById('detail-description').textContent = data
                        .pl_description ??
                        '-';
                    document.getElementById('detail-credit-amount').textContent = data
                        .pl_credit_amount == null ? '-' : data.pl_credit_amount + ' Point';
                    document.getElementById('detail-duration-month').textContent = data
                        .pl_duration_month == null ? '-' : data.pl_duration_month + ' Month';
                    document.getElementById('detail-valid-day').textContent = data
                        .pl_valid_day == null ? '-' : data.pl_valid_day + ' Day';
                    document.getElementById('detail-price').textContent = formatRupiah(data
                        .pl_price) ?? '-';
                    document.getElementById('detail-status').innerHTML = data.pl_is_active ==
                        1 ?
                        '<span class="badge bg-success">Active</span>' :
                        '<span class="badge bg-danger">Inactive</span>';

                    // tampilkan modal
                    this.modalTitleDetail = 'Detail Plan Gym Data';
                    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(
                        'modalDetail'));
                    modal.show();
                } catch (err) {
                    toastr.error('Failed to load data.', 'Error');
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

                    this.planSelect.addOption({
                        id: data.data.plan_id,
                        text: data.data.pl_name
                    });
                    this.planSelect.setValue(data.data.plan_id);

                    this.gymSelect.addOption({
                        id: data.data.gym_id,
                        text: data.data.g_name
                    });
                    this.gymSelect.setValue(data.data.gym_id);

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
            },

            closeModalDetail() {
                const modalEl = document.getElementById('modalDetail');
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();

                // ✅ Bersihkan backdrop manual
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
            },
        }));
    });
</script>
