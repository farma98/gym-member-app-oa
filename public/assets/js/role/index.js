document.addEventListener("alpine:init", () => {
    Alpine.data("roleDataManagement", () => ({
        modalTitle: "Add Role Data",
        isSubmitting: false,
        isLoadingModal: false,
        isUpdateMode: false,
        errors: {},
        table: null,
        form: {
            id: "",
            r_name: "",
            r_level: window.defaultRoleLevel ?? 1,
            r_description: "",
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
                        url: window.appRoutes.roleList,
                        error: function (xhr) {
                            alert(
                                xhr.responseJSON?.message ||
                                    "Failed to fetch data from server."
                            );
                        },
                    },
                    order: [[0, "asc"]],
                    columns: [
                        { data: "DT_RowIndex", name: "DT_RowIndex" },
                        { data: "r_name" },
                        { data: "r_level" },
                        { data: "r_description" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        { targets: [0, 2, 4], className: "text-center" },
                        { orderable: false, targets: [3, 4] },
                        { searchable: false, targets: [0, 1, 2, 3] },
                    ],
                    language: {
                        emptyTable:
                            "<div style='height:300px; display:flex; align-items:center; justify-content:center;'>No data available</div>",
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
            this.modalTitle = "Add Role Data";
            this.resetForm();

            this.isLoadingModal = true;
            setTimeout(() => {
                this.isLoadingModal = false;
                new bootstrap.Modal(document.getElementById("modal")).show();
            }, 500);
        },

        resetForm() {
            this.form = {
                id: "",
                r_name: "",
                r_level: window.defaultRoleLevel ?? 1,
                r_description: "",
            };
            this.errors = {};
        },

        async submitForm() {
            this.isSubmitting = true;
            this.errors = {};

            try {
                const isUpdate = !!this.form.id;

                let url = isUpdate
                    ? window.appRoutes.roleUpdate.replace(
                          "ID_REPLACE",
                          this.form.id
                      )
                    : window.appRoutes.roleStore;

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
                    toastr.success(data.message, "Success");
                    this.closeModal();
                    this.resetForm();
                    this.table.ajax.reload(null, false);
                } else {
                    this.errors = data.errors ?? {};
                    if (!data.errors)
                        toastr.error(data.message || "Error occurred");
                }
            } catch (err) {
                this.isSubmitting = false;
                toastr.error("Server error occurred.");
            }
        },

        async editItem(id) {
            try {
                const url = window.appRoutes.roleEdit.replace("ID_REPLACE", id);

                const res = await fetch(url);
                const data = await res.json();

                this.modalTitle = "Edit Role Data";
                this.form = { id: data.data.id, ...data.data };
                this.errors = {};

                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modal")
                ).show();
            } catch (err) {
                toastr.error("Failed to load data.", "Error");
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
                if (!result.isConfirmed) return;

                const url = window.appRoutes.roleDestroy.replace(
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
            });
        },

        closeModal() {
            const modalEl = document.getElementById("modal");
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            if (modalInstance) modalInstance.hide();

            document
                .querySelectorAll(".modal-backdrop")
                .forEach((el) => el.remove());
            document.body.classList.remove("modal-open");
            document.body.style.removeProperty("padding-right");
        },
    }));
});
