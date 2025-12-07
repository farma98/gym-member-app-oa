document.addEventListener("alpine:init", () => {
    Alpine.data("menuDataSetting", () => ({
        modalTitle: "Add Menu Data",
        isSubmitting: false,
        isLoadingModal: false,
        isUpdateMode: false,
        errors: {},
        table: null,

        form: {
            id: "",
            a_name: "",
            a_link: "",
            a_menu: true,
            a_read: true,
            a_create: false,
            a_update: false,
            a_delete: false,
            a_approve: false,
        },

        switches: {
            a_menu: "Access Menu",
            a_read: "Access Read",
            a_create: "Access Create",
            a_update: "Access Update",
            a_delete: "Access Delete",
            a_approve: "Access Approve",
        },

        init() {
            if (!$.fn.dataTable.isDataTable("#datatable")) {
                this.table = $("#datatable").DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    scrollY: "400px",
                    scrollCollapse: true,
                    deferRender: true,
                    ajax: {
                        url: window.appRoutes.menuList,
                        error: function (xhr) {
                            alert(
                                xhr.responseJSON?.message ||
                                    "Failed to fetch data"
                            );
                        },
                    },
                    order: [[0, "asc"]],
                    columns: [
                        { data: "DT_RowIndex", name: "DT_RowIndex" },
                        { data: "a_name" },
                        { data: "a_menu" },
                        { data: "a_read" },
                        { data: "a_create" },
                        { data: "a_update" },
                        { data: "a_delete" },
                        { data: "a_approve" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 2, 3, 4, 5, 6, 7, 8],
                            className: "text-center",
                        },
                        {
                            orderable: false,
                            targets: [2, 3, 4, 5, 6, 7, 8],
                        },
                        {
                            searchable: false,
                            targets: [0, 2, 3, 4, 5, 6, 7, 8],
                        },
                    ],
                    language: {
                        emptyTable:
                            "<div style='height:300px;display:flex;align-items:center;justify-content:center;'>No data available</div>",
                    },
                });
            } else {
                this.table = $("#datatable").DataTable();
            }

            $("#datatable").on("click", ".btn-edit", (e) => {
                this.editItem($(e.currentTarget).data("id"));
            });

            $("#datatable").on("click", ".btn-delete", (e) => {
                this.deleteItem($(e.currentTarget).data("id"));
            });
        },

        openAddModal() {
            this.modalTitle = "Add Menu Data";
            this.resetForm();
            this.isLoadingModal = true;

            setTimeout(() => {
                this.isLoadingModal = false;
                new bootstrap.Modal(document.getElementById("modal")).show();
            }, 300);
        },

        resetForm() {
            this.form = {
                id: "",
                a_name: "",
                a_link: "",
                a_menu: true,
                a_read: true,
                a_create: false,
                a_update: false,
                a_delete: false,
                a_approve: false,
            };
            this.errors = {};
        },

        async submitForm() {
            this.isSubmitting = true;
            this.errors = {};

            try {
                const id = this.form.id;
                const isUpdate = !!id;

                const url = isUpdate
                    ? window.appRoutes.menuUpdate.replace("ID_REPLACE", id)
                    : window.appRoutes.menuStore;

                const method = isUpdate ? "PUT" : "POST";

                const response = await fetch(url, {
                    method,
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    body: new URLSearchParams(this.form),
                });

                const data = await response.json();
                this.isSubmitting = false;

                if (data.status) {
                    toastr.success(data.message);

                    isUpdate ? this.closeModal() : this.resetForm();

                    this.table.ajax.reload(null, false);
                } else {
                    this.errors = data.errors || {};
                }
            } catch (err) {
                this.isSubmitting = false;
                toastr.error("Server Error");
            }
        },

        async editItem(id) {
            try {
                const url = window.appRoutes.menuEdit.replace("ID_REPLACE", id);

                const res = await fetch(url);
                const data = await res.json();

                this.modalTitle = "Edit Menu Data";

                this.form = {
                    id: data.data.id,
                    ...data.data,
                };

                this.errors = {};
                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modal")
                ).show();
            } catch (err) {
                toastr.error("Failed to load data.");
            }
        },

        deleteItem(id) {
            Swal.fire({
                title: "Are you sure?",
                text: "Data will be permanently deleted!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes, Delete!",
                cancelButtonText: "Cancel",
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const url = window.appRoutes.menuDestroy.replace(
                        "ID_REPLACE",
                        id
                    );

                    const res = await fetch(url, {
                        method: "DELETE",
                        headers: {
                            "X-CSRF-TOKEN": document.querySelector(
                                'meta[name="csrf-token"]'
                            ).content,
                        },
                    });

                    const data = await res.json();

                    if (data.status) {
                        Swal.fire("Deleted!", data.message, "success");
                        this.table.ajax.reload(null, false);
                    } else {
                        Swal.fire("Failed!", data.message, "error");
                    }
                }
            });
        },

        closeModal() {
            const modalEl = document.getElementById("modal");
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();

            document
                .querySelectorAll(".modal-backdrop")
                .forEach((el) => el.remove());
            document.body.classList.remove("modal-open");
            document.body.style.removeProperty("padding-right");
        },
    }));
});
