document.addEventListener("alpine:init", () => {
    Alpine.data("notificationData", () => ({
        modalTitle: "Send Notification",
        modalTitleDetail: "Detail Notification",
        isSubmitting: false,
        isLoadingModal: false,
        errors: {},
        table: null,
        userSelect: null,
        form: {
            id: "",
            target_mode: "single",
            user_id: "",
            nt_type: "system",
            nt_title: "",
            nt_message: "",
        },

        init() {
            if (this.userSelect) {
                this.userSelect.destroy();
                this.userSelect = null;
            }

            this.userSelect = new TomSelect("#user_id", {
                valueField: "id",
                labelField: "text",
                searchField: "text",
                placeholder: "Choose User",
                load: function (query, callback) {
                    let url = appRoutes.userSelect;
                    if (query.length > 0)
                        url += `?term=${encodeURIComponent(query)}`;

                    fetch(url)
                        .then((res) => res.json())
                        .then((json) => callback(json.results || []))
                        .catch(() => callback());
                },
            });

            this.userSelect.on("change", (val) => {
                this.form.user_id = val;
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
                        url: appRoutes.notificationList,
                        error: function (xhr) {
                            toastr.error(
                                xhr.responseJSON?.message ||
                                    "Failed to fetch data from server."
                            );
                        },
                    },
                    order: [[0, "asc"]],
                    columns: [
                        { data: "DT_RowIndex", name: "DT_RowIndex" },
                        { data: "user_name", defaultContent: "-" },
                        { data: "nt_title" },
                        { data: "nt_type" },
                        { data: "nt_is_read" },
                        { data: "created_at" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 3, 4, 5, 6],
                            className: "text-center",
                        },
                        { orderable: false, targets: [3, 4, 6] },
                        { searchable: false, targets: [0, 6] },
                    ],
                });
            } else {
                this.table = $("#datatable").DataTable();
            }

            $("#datatable").on("click", ".btn-detail", (e) =>
                this.detailItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-read", (e) =>
                this.markReadItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-delete", (e) =>
                this.deleteItem($(e.currentTarget).data("id"))
            );

            const modalEl = document.getElementById("modal");
            modalEl.addEventListener("hidden.bs.modal", () => this.resetForm());
        },

        openAddModal() {
            this.modalTitle = "Send Notification";
            this.resetForm();
            this.userSelect.load("");
            bootstrap.Modal.getOrCreateInstance(
                document.getElementById("modal")
            ).show();
        },

        resetForm() {
            this.form = {
                id: "",
                target_mode: "single",
                user_id: "",
                nt_type: "system",
                nt_title: "",
                nt_message: "",
            };
            this.errors = {};
            if (this.userSelect) {
                this.userSelect.clear();
                this.userSelect.clearOptions();
            }
        },

        async submitForm() {
            this.isSubmitting = true;
            this.errors = {};

            try {
                const response = await fetch(appRoutes.notificationStore, {
                    method: "POST",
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
                } else if (data.errors) {
                    this.errors = data.errors;
                } else {
                    toastr.error(data.message || "Error occurred");
                }
            } catch (err) {
                this.isSubmitting = false;
                toastr.error("Server error occurred.");
            }
        },

        async detailItem(id) {
            try {
                const res = await fetch(
                    appRoutes.notificationShow.replace("ID_REPLACE", id)
                );
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.", "Error");
                    return;
                }

                const d = json.data;
                document.getElementById("detail-recipient").textContent =
                    (d.user_name || "-") +
                    (d.user_email ? ` (${d.user_email})` : "");
                document.getElementById("detail-type").textContent = (
                    d.nt_type || "system"
                ).toUpperCase();
                document.getElementById("detail-title").textContent =
                    d.nt_title || "-";
                document.getElementById("detail-message").textContent =
                    d.nt_message || "-";
                document.getElementById("detail-status").textContent =
                    d.nt_is_read ? "READ" : "UNREAD";
                document.getElementById("detail-sender").textContent =
                    d.sender_name || "-";

                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalDetail")
                ).show();
            } catch (err) {
                toastr.error("Failed to load detail.", "Error");
            }
        },

        async markReadItem(id) {
            try {
                const res = await fetch(
                    appRoutes.notificationRead.replace("ID_REPLACE", id),
                    {
                        method: "POST",
                        headers: {
                            "X-CSRF-TOKEN": document.querySelector(
                                'meta[name="csrf-token"]'
                            ).content,
                        },
                    }
                );
                const data = await res.json();
                if (data.status) {
                    toastr.success(data.message, "Success");
                    this.table.ajax.reload(null, false);
                } else {
                    toastr.error(data.message || "Failed to update.");
                }
            } catch (err) {
                toastr.error("Server error occurred.");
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
                    const res = await fetch(
                        appRoutes.notificationDestroy.replace("ID_REPLACE", id),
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
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
        },

        closeModalDetail() {
            const modalEl = document.getElementById("modalDetail");
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
        },
    }));
});
