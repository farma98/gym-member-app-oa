<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('roleDataManagementUpdate', () => ({
            isLoadingModal: false,
            isUpdateMode: true,
            role_id: '{{ $data['roleId'] ?? 0 }}',
            csrfToken: '',
            table: null,

            init() {
                // Get CSRF Token
                this.csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute(
                    'content');

                // Initialization Datatable
                this.initDataTable();
            },

            initDataTable() {
                if ($.fn.DataTable.isDataTable('#datatable')) {
                    this.table.destroy();
                }

                this.table = $('#datatable').DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    ajax: {
                        headers: {
                            'X-CSRF-TOKEN': this.csrfToken
                        },
                        url: '{{ route('role.getListAccess', $data['roleId']) }}',
                        error: function(xhr) {
                            if (xhr.status === 403) {
                                let response = xhr.responseJSON;
                                alert(response?.message ||
                                    'An error occurred while loading data.');
                            } else {
                                alert('A server error has occurred.');
                            }
                        }
                    },
                    order: [
                        [0, 'asc']
                    ],
                    columns: [{
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex'
                        },
                        {
                            data: 'menu_name'
                        },
                        {
                            data: 'a_menu'
                        },
                        {
                            data: 'a_read'
                        },
                        {
                            data: 'a_create'
                        },
                        {
                            data: 'a_update'
                        },
                        {
                            data: 'a_delete'
                        },
                        {
                            data: 'a_approve'
                        },
                        {
                            data: 'action'
                        },
                    ],
                    columnDefs: [{
                            targets: '_all',
                            className: 'text-center'
                        },
                        {
                            orderable: false,
                            searchable: false,
                            targets: [2, 3, 4, 5, 6, 7, 8]
                        }
                    ]
                });

                // Event delegation untuk checkbox
                $('#datatable').off('change', '.chk-access').on('change', '.chk-access', (e) => {
                    this.toggleAccess(e.target);
                });

                // Event delegation untuk tombol Update All
                $('#datatable').off('click', '.btn-update-access').on('click', '.btn-update-access',
                    (e) => {
                        this.updateAccessAll(e.target);
                    });
            },

            async toggleAccess(el) {
                const data_id = el.dataset.id;
                const data_target = el.dataset.target;
                const access_value = el.checked ? 1 : 0;

                try {
                    const res = await fetch('{{ route('role.storeAccess') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken
                        },
                        body: JSON.stringify({
                            id: data_id,
                            data_target: data_target,
                            access_value: access_value,
                            role_id: this.role_id
                        })
                    });
                    const data = await res.json();
                    if (data.status) {
                        this.table.ajax.reload(null, false);
                        toastr.success(data.message, 'Success');
                    } else {
                        toastr.error(data.message, 'Error');
                    }
                } catch (err) {
                    toastr.error('A server error has occurred.', 'Error');
                }
            },

            async updateAccessAll(el) {
                const data_id = el.dataset.id;
                const data_target = el.dataset.target;
                const originalText = el.innerHTML;
                el.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

                try {
                    const res = await fetch('{{ route('role.storeAccessAll') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken
                        },
                        body: JSON.stringify({
                            id: data_id,
                            data_target: data_target
                        })
                    });
                    const data = await res.json();
                    if (data.status) {
                        this.table.ajax.reload(null, false);
                        toastr.success(data.message, 'Success');
                    } else {
                        toastr.error(data.message, 'Error');
                    }
                } catch (err) {
                    toastr.error('A server error has occurred.', 'Error');
                } finally {
                    el.innerHTML = originalText;
                }
            }
        }));
    });
</script>
