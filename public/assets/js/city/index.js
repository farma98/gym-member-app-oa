document.addEventListener("alpine:init", () => {
    Alpine.data("cityDataLocation", () => ({
        modalTitle: "Add City Data",
        isSubmitting: false,
        isLoadingModal: false,
        isUpdateMode: false,
        errors: {},
        table: null,
        form: {
            id: "",
            c_name: "",
            province_id: "",
        },
        provinceSelect: null,

        init() {
            if (this.provinceSelect) {
                this.provinceSelect.destroy();
                this.provinceSelect = null;
            }

            this.provinceSelect = new TomSelect("#province_id", {
                valueField: "id",
                labelField: "text",
                searchField: "text",
                placeholder: "Choose Province",
                load: (query, callback) => {
                    let url = appRoutes.provinceSelect;
                    if (query.length > 0)
                        url += `?term=${encodeURIComponent(query)}`;

                    fetch(url)
                        .then((res) => res.json())
                        .then((json) => callback(json.results || []))
                        .catch(() => callback());
                },
            });

            this.provinceSelect.on("change", (val) => {
                this.form.province_id = val;
            });

            if (!$.fn.dataTable.isDataTable("#datatable")) {
                this.table = $("#datatable").DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    scrollY: "400px",
                    scrollCollapse: true,
                    deferRender: true,
                    ajax: {
                        url: appRoutes.cityList,
                        error: (xhr) => {
                            alert(
                                xhr.responseJSON?.message ||
                                    "Failed to fetch data."
                            );
                        },
                    },
                    order: [[0, "asc"]],
                    columns: [
                        { data: "DT_RowIndex", name: "DT_RowIndex" },
                        { data: "c_name" },
                        { data: "p_name" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        { targets: [0, 3], className: "text-center" },
                        { orderable: false, targets: [3] },
                        { searchable: false, targets: [0, 2, 3] },
                    ],
                    language: {
                        emptyTable:
                            "<div style='height:300px; display:flex; align-items:center; justify-content:center;'>No data available</div>",
                    },
                });
            } else {
                this.table = $("#datatable").DataTable();
            }

            $("#datatable").on("click", ".btn-edit", (e) =>
                this.editItem($(e.currentTarget).data("id"))
            );

            $("#datatable").on("click", ".btn-delete", (e) =>
                this.deleteItem($(e.currentTarget).data("id"))
            );

            document
                .getElementById("modal")
                .addEventListener("hidden.bs.modal", () => this.resetForm());
        },

        openAddModal() {
            this.modalTitle = "Add City Data";
            this.resetForm();

            this.isLoadingModal = true;

            setTimeout(() => {
                this.isLoadingModal = false;

                new bootstrap.Modal(document.getElementById("modal")).show();
                this.provinceSelect.load("");
            }, 300);
        },

        resetForm() {
            this.form = {
                id: "",
                c_name: "",
                province_id: "",
            };
            this.errors = {};

            if (this.provinceSelect) {
                this.provinceSelect.clear();
                this.provinceSelect.clearOptions();
            }
        },

        async submitForm() {
            this.isSubmitting = true;
            this.errors = {};

            const isUpdate = !!this.form.id;
            const url = isUpdate
                ? appRoutes.cityUpdate.replace("ID_REPLACE", this.form.id)
                : appRoutes.cityStore;

            const method = isUpdate ? "PUT" : "POST";

            try {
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

                    if (isUpdate) {
                        this.closeModal();
                    } else {
                        this.resetForm();
                    }

                    this.table.ajax.reload(null, false);
                } else {
                    if (data.errors) this.errors = data.errors;
                    else toastr.error(data.message);
                }
            } catch (err) {
                this.isSubmitting = false;
                toastr.error("Server error occurred.");
            }
        },

        async editItem(id) {
            try {
                const res = await fetch(
                    appRoutes.cityEdit.replace("ID_REPLACE", id)
                );
                const data = await res.json();

                this.modalTitle = "Edit City Data";
                this.form = {
                    id: data.data.id,
                    c_name: data.data.c_name,
                    province_id: data.data.province_id,
                };

                this.provinceSelect.addOption({
                    id: data.data.province_id,
                    text: data.data.p_name,
                });

                this.provinceSelect.setValue(data.data.province_id);
                this.provinceSelect.load("");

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
                confirmButtonText: "Yes, delete!",
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const res = await fetch(
                        appRoutes.cityDestroy.replace("ID_REPLACE", id),
                        {
                            method: "DELETE",
                            headers: {
                                "X-CSRF-TOKEN": document.querySelector(
                                    'meta[name="csrf-token"]'
                                ).content,
                            },
                        }
                    );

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
