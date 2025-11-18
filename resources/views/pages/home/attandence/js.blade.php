<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('attandenceData', () => ({
            modalTitle: 'Add Membership Data',
            modalTitleDetail: 'Detail Membership Data',
            isSubmitting: false,
            isLoadingModal: false,
            isUpdateMode: false,
            errors: {},
            table: null,
            form: {
                id: '',
                membership_id: '',
                gym_id: '',
                at_check_in: '',
            },
            membershipSelect: null,
            gymSelect: null,

            init() {
                // destroy instance lama jika ada
                if (this.membershipSelect) {
                    this.membershipSelect.destroy();
                    this.membershipSelect = null;
                }
                if (this.gymSelect) {
                    this.gymSelect.destroy();
                    this.gymSelect = null;
                }

                // INIT MEMBERSHIP
                this.membershipSelect = new TomSelect('#membership_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose Membership',
                    load: function(query, callback) {
                        let url = "{{ route('membership.select') }}";
                        if (query.length > 0) url +=
                            `?term=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

                // INIT GYM
                this.gymSelect = new TomSelect('#gym_id', {
                    valueField: 'id',
                    labelField: 'text',
                    searchField: 'text',
                    placeholder: 'Choose Gym',
                    load: (query, callback) => {
                        let membership_id = this.form.membership_id;
                        if (!membership_id) {
                            callback([]);
                            return;
                        }

                        let url =
                            `{{ route('gym.selectGymByMembershipById', '') }}/${membership_id}`;
                        if (query.length > 0) url +=
                            `?search=${encodeURIComponent(query)}`;

                        fetch(url)
                            .then(res => res.json())
                            .then(json => callback(json.results || []))
                            .catch(() => callback());
                    }
                });

                // Bind event
                this.membershipSelect.on('change', (val) => {
                    this.form.membership_id = val;
                    this.gymSelect.clear();
                    this.gymSelect.clearOptions();
                    this.gymSelect.load('');
                });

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
                            url: '{{ route('attandence') }}',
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
                                data: 'g_name'
                            },
                            {
                                data: 'pl_name'
                            },
                            {
                                data: 'at_check_in'
                            },
                            {
                                data: 'at_check_out'
                            },
                            {
                                data: 'at_credit_used'
                            },
                            {
                                data: 'action',
                                name: 'action'
                            }
                        ],
                        columnDefs: [{
                                targets: [0, 4, 5, 6, 7],
                                className: "text-center"
                            },
                            {
                                orderable: false,
                                targets: [7]
                            },
                            {
                                searchable: false,
                                targets: [0, 7]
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
                this.modalTitle = 'Add Attandence Data';
                this.resetForm();

                this.isLoadingModal = true; // tampilkan tombol loading
                setTimeout(() => {
                    this.isLoadingModal = false; // sembunyikan loading
                    new bootstrap.Modal(document.getElementById('modal')).show();

                    // 🔥 langsung load data membership
                    this.membershipSelect.load("");
                }, 500);
            },

            resetForm() {
                this.form = {
                    id: '',
                    membership_id: '',
                    gym_id: '',
                    at_check_in: '',
                };
                this.errors = {};

                if (this.membershipSelect) {
                    this.membershipSelect.clear();
                    this.membershipSelect.clearOptions();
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
                        '{{ route('attandence.update', ['id' => ':id']) }}'.replace(':id', this
                            .form
                            .id) :
                        '{{ route('attandence.store') }}';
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
                    const res = await fetch('{{ route('attandence.show', ['id' => ':id']) }}'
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
                    document.getElementById('detail-email').textContent = data.email ?? '-';
                    document.getElementById('detail-phone').textContent = data.phone ?? '-';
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
                    const res = await fetch('{{ route('attandence.edit', ['id' => ':id']) }}'
                        .replace(
                            ':id', id));
                    const data = await res.json();

                    this.modalTitle = 'Edit Membership Data';
                    this.form = {
                        id: data.data.id,
                        ...data.data
                    };
                    this.errors = {};
                    this.form.at_check_in = data.data.at_check_in ?
                        data.data.at_check_in.substring(11, 16) : '';

                    this.membershipSelect.addOption({
                        id: data.data.membership_id,
                        text: data.data.name
                    });
                    this.membershipSelect.setValue(data.data.membership_id);

                    this.gymSelect.addOption({
                        id: data.data.gym_id,
                        text: data.data.g_name
                    });
                    this.gymSelect.setValue(data.data.gym_id);

                    // 🔥 load semua data membership
                    this.membershipSelect.load("");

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
                            '{{ route('attandence.destroy', ['id' => ':id']) }}'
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
