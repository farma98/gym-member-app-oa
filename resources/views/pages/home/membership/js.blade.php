<script src="https://cdn.jsdelivr.net/npm/lodash@4.17.21/lodash.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('membershipData', () => ({
            modalTitle: 'Add Membership Data',
            modalTitleDetail: 'Detail Membership Data',
            isSubmitting: false,
            isLoadingModal: false,
            isUpdateMode: false,
            errors: {},
            table: null,
            form: {
                id: '',
                user_id: '',
                plan_id: '',
                payment_method_id: '',
            },
            userSelect: null,
            planSelect: null,
            paymentMethodSelect: null,

            init() {
                // destroy instance lama jika ada
                if (this.userSelect) {
                    this.userSelect.destroy();
                    this.userSelect = null;
                }
                if (this.planSelect) {
                    this.planSelect.destroy();
                    this.planSelect = null;
                }
                if (this.paymentMethodSelect) {
                    this.paymentMethodSelect.destroy();
                    this.paymentMethodSelect = null;
                }

                this.userSelect = new TomSelect('#user_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose User',
                    load: function(query, callback) {
                        let url = "{{ route('user.selectCustomer') }}";
                        if (query.length > 0) url +=
                            `?term=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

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

                this.paymentMethodSelect = new TomSelect('#payment_method_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose Payment Method',
                    load: function(query, callback) {
                        let url = "{{ route('payment_method.select') }}";
                        if (query.length > 0) url +=
                            `?term=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

                this.userSelect.on('change', (val) => {
                    this.form.user_id = val;
                });

                this.planSelect.on('change', (val) => {
                    this.form.plan_id = val;
                });

                this.paymentMethodSelect.on('change', (val) => {
                    this.form.payment_method_id = val;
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
                            url: '{{ route('membership') }}',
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
                                data: 'pl_name'
                            },
                            {
                                data: 'm_start_date'
                            },
                            {
                                data: 'm_end_date'
                            },
                            {
                                data: 'm_remaining_credit'
                            },
                            {
                                data: 'm_remaining_duration'
                            },
                            {
                                data: 'm_status'
                            },
                            {
                                data: 'action',
                                name: 'action'
                            }
                        ],
                        columnDefs: [{
                                targets: [0, 3, 4, 5, 6, 7, 8],
                                className: "text-center"
                            },
                            {
                                orderable: false,
                                targets: [7, 8]
                            },
                            {
                                searchable: false,
                                targets: [0, 8]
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
                this.modalTitle = 'Add Membership Data';
                this.resetForm();

                this.isLoadingModal = true; // tampilkan tombol loading
                setTimeout(() => {
                    this.isLoadingModal = false; // sembunyikan loading
                    new bootstrap.Modal(document.getElementById('modal')).show();

                    // 🔥 langsung load data
                    this.userSelect.load("");
                    this.planSelect.load("");
                    this.paymentMethodSelect.load("");
                }, 500);

            },

            resetForm() {
                this.form = {
                    id: '',
                    user_id: '',
                    plan_id: '',
                };
                this.errors = {};

                if (this.userSelect) {
                    this.userSelect.clear();
                    this.userSelect.clearOptions();
                }
                if (this.planSelect) {
                    this.planSelect.clear();
                    this.planSelect.clearOptions();
                }
                if (this.paymentMethodSelect) {
                    this.paymentMethodSelect.clear();
                    this.paymentMethodSelect.clearOptions();
                }
            },

            async submitForm() {
                this.isSubmitting = true;
                this.errors = {};

                try {
                    const isUpdate = !!this.form.id;
                    const url = isUpdate ?
                        '{{ route('membership.update', ['id' => ':id']) }}'.replace(':id', this
                            .form
                            .id) :
                        '{{ route('membership.store') }}';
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
                try {
                    const res = await fetch('{{ route('membership.show', ['id' => ':id']) }}'
                        .replace(
                            ':id', id));
                    const json = await res.json();

                    if (!json.status) {
                        toastr.error(json.message || 'Data not found.', 'Error');
                        return;
                    }

                    const data = json.data;

                    // isi nilai ke tabel
                    document.getElementById('detail-photo').innerHTML = data.photo ?
                        `<img src="${data.photo}" class="img-thumbnail" style="width:100px;height:100px;">` :
                        '-';
                    document.getElementById('detail-name').textContent = data.name ?? '-';
                    document.getElementById('detail-username').textContent = data.username ??
                        '-';
                    document.getElementById('detail-email').textContent = data.email ?? '-';
                    document.getElementById('detail-phone').textContent = data.phone ?? '-';
                    document.getElementById('detail-province').textContent = data.p_name ?? '-';
                    document.getElementById('detail-city').textContent = data.c_name ?? '-';
                    document.getElementById('detail-birth').textContent = data.birth_date ?
                        new Date(data.birth_date).toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        }) :
                        '-';
                    document.getElementById('detail-gender').textContent = String(data.gender)
                        .toUpperCase() ?? '-';
                    document.getElementById('detail-address').textContent = data.address ?? '-';

                    document.getElementById('detail-plan').textContent = data
                        .pl_name ?? '-';
                    document.getElementById('detail-plan-type').innerHTML = data.pl_type ==
                        'credit' ?
                        '<span class="badge bg-success">Credit</span>' :
                        '<span class="badge bg-danger">Duration</span>';
                    document.getElementById('detail-plan-credit').textContent = data
                        .pl_credit_amount == null ? '-' : data.pl_credit_amount + ' Point' ??
                        '-';
                    document.getElementById('detail-plan-duration').textContent = data
                        .pl_duration_month == null ? '-' : data.pl_duration_month + ' Month' ??
                        '-';
                    document.getElementById('detail-plan-valid').textContent = data
                        .pl_valid_day == null ? '-' : data.pl_valid_day + ' Day' ?? '-';

                    // tampilkan modal
                    this.modalTitleDetail = 'Detail Membership Data';
                    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById(
                        'modalDetail'));
                    modal.show();
                } catch (err) {
                    toastr.error('Failed to load data.', 'Error');
                }
            },

            async editItem(id) {
                try {
                    const res = await fetch('{{ route('membership.edit', ['id' => ':id']) }}'
                        .replace(
                            ':id', id));
                    const data = await res.json();

                    this.modalTitle = 'Edit Membership Data';
                    this.form = {
                        id: data.data.id,
                        ...data.data
                    };
                    this.errors = {};

                    this.userSelect.addOption({
                        id: data.data.user_id,
                        text: data.data.name
                    });
                    this.userSelect.setValue(data.data.user_id);

                    this.planSelect.addOption({
                        id: data.data.plan_id,
                        text: data.data.pl_name
                    });
                    this.planSelect.setValue(data.data.plan_id);

                    this.paymentMethodSelect.addOption({
                        id: data.data.payment_method_id,
                        text: data.data.pm_name
                    });
                    this.paymentMethodSelect.setValue(data.data.plan_id);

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
                            '{{ route('membership.destroy', ['id' => ':id']) }}'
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
