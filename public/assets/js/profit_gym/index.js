document.addEventListener("alpine:init", () => {
    Alpine.data("profitDataPackage", () => ({
        modalTitle: "Add Profit Gym Data",
        isSubmitting: false,
        isLoadingModal: false,
        isUpdateMode: true,
        errors: {},
        table: null,
        showCreditLimit: false,
        form: {
            id: "",
            ps_app_percentage: "",
            ps_app_flat_fee: "",
            ps_gym_percentage: "",
            ps_gym_flat_fee: "",
            ps_daily_limit: "",
            ps_weekly_limit: "",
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
                        url: appRoutes.profitGymList,
                        error: function (xhr) {
                            alert(
                                xhr.responseJSON?.message ||
                                    "Failed to fetch data from server."
                            );
                        },
                    },
                    order: [[0, "asc"]],
                    columns: [
                        {
                            data: "DT_RowIndex",
                            name: "DT_RowIndex",
                        },
                        {
                            data: "pl_name",
                        },
                        {
                            data: "g_name",
                        },
                        {
                            data: "ps_app_flat_fee",
                        },
                        {
                            data: "ps_app_percentage",
                        },
                        {
                            data: "ps_gym_flat_fee",
                        },
                        {
                            data: "ps_gym_percentage",
                        },
                        {
                            data: "ps_daily_limit",
                        },
                        {
                            data: "ps_weekly_limit",
                        },
                        {
                            data: "ps_credit_limit",
                        },
                        {
                            data: "pg_is_active",
                        },
                        {
                            data: "action",
                            name: "action",
                        },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 3, 4, 5, 6, 7, 8, 9, 10, 11],
                            className: "text-center",
                        },
                        {
                            orderable: false,
                            targets: [9, 10, 11],
                        },
                        {
                            searchable: false,
                            targets: [0, 10, 11],
                        },
                    ],
                    language: {
                        emptyTable:
                            "<div style='height:300px; display:flex; align-items:center; justify-content:center;'>No data available</div>",
                    },
                    initComplete: function () {
                        $(".dataTables_scrollBody").css("min-height", "400px");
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

            const modalEl = document.getElementById("modal");
            modalEl.addEventListener("hidden.bs.modal", () => this.resetForm());
        },

        openAddModal() {
            this.modalTitle = "Add Profit Gym Data";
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
                ps_app_percentage: "",
                ps_app_flat_fee: "",
                ps_gym_percentage: "",
                ps_gym_flat_fee: "",
                ps_daily_limit: "",
                ps_weekly_limit: "",
            };
            this.errors = {};
        },

        async submitForm() {
            this.isSubmitting = true;
            this.errors = {};

            try {
                const isUpdate = !!this.form.id;
                const url = isUpdate
                    ? appRoutes.profitGymUpdate.replace(
                          "ID_REPLACE",
                          this.form.id
                      )
                    : appRoutes.profitGymStore;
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
                    if (data.errors) this.errors = data.errors;
                    else toastr.error(data.message || "Error occurred");
                }
            } catch (err) {
                this.isSubmitting = false;
                toastr.error("Server error occurred.");
            }
        },

        async editItem(id) {
            try {
                const res = await fetch(
                    appRoutes.profitGymEdit.replace("ID_REPLACE", id)
                );
                const data = await res.json();

                this.modalTitle = "Edit Profit Gym Data";
                this.form = {
                    id: data.data.id,
                    ...data.data,
                };
                this.errors = {};

                if (data.data.pl_type == "credit") {
                    this.showCreditLimit = true;
                }

                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modal")
                );
                modal.show();
            } catch (err) {
                toastr.error("Failed to load data.", "Error");
            }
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
