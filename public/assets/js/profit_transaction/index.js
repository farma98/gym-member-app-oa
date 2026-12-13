document.addEventListener("alpine:init", () => {
    Alpine.data("profitTransactionData", () => ({
        modalTitleDetail: "Detail Profit Transaction",
        modalTitleStatus: "Update Settlement Status",
        isSubmittingStatus: false,
        errorsStatus: {},
        table: null,
        formStatus: {
            id: "",
            pt_status: "",
            pt_remarks: "",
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
                        url: appRoutes.profitTransactionList,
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
                        { data: "mp_transaction_reference", defaultContent: "-" },
                        { data: "member_name", defaultContent: "-" },
                        { data: "pl_name", defaultContent: "-" },
                        { data: "g_name", defaultContent: "-" },
                        { data: "pt_app_amount" },
                        { data: "pt_gym_amount" },
                        { data: "pt_total_amount" },
                        { data: "pt_transaction_date" },
                        { data: "pt_status" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 5, 6, 7, 8, 9, 10],
                            className: "text-center",
                        },
                        { orderable: false, targets: [9, 10] },
                        { searchable: false, targets: [0, 10] },
                    ],
                });
            } else {
                this.table = $("#datatable").DataTable();
            }

            $("#datatable").on("click", ".btn-detail", (e) =>
                this.detailItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-status", (e) =>
                this.statusItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-delete", (e) =>
                this.deleteItem($(e.currentTarget).data("id"))
            );
        },

        formatRupiah(angka) {
            if (angka == null || isNaN(angka)) return "Rp 0";
            return "Rp " + Number(angka).toLocaleString("id-ID");
        },

        async detailItem(id) {
            try {
                const res = await fetch(
                    appRoutes.profitTransactionShow.replace("ID_REPLACE", id)
                );
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.", "Error");
                    return;
                }

                const d = json.data;
                document.getElementById("detail-ref").textContent =
                    d.mp_transaction_reference || "-";
                document.getElementById("detail-member").textContent =
                    d.member_name || "-";
                document.getElementById("detail-plan").textContent =
                    (d.pl_name || "-") + (d.pl_type ? ` (${d.pl_type})` : "");
                document.getElementById("detail-gym").textContent =
                    d.g_name || "-";
                document.getElementById("detail-app-amount").textContent =
                    this.formatRupiah(d.pt_app_amount);
                document.getElementById("detail-gym-amount").textContent =
                    this.formatRupiah(d.pt_gym_amount);
                document.getElementById("detail-total-amount").textContent =
                    this.formatRupiah(d.pt_total_amount);
                document.getElementById("detail-status").textContent = (
                    d.pt_status || "-"
                ).toUpperCase();
                document.getElementById("detail-remarks").textContent =
                    d.pt_remarks || "-";

                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalDetail")
                ).show();
            } catch (err) {
                toastr.error("Failed to load detail.", "Error");
            }
        },

        async statusItem(id) {
            try {
                this.errorsStatus = {};
                const res = await fetch(
                    appRoutes.profitTransactionStatus.replace("ID_REPLACE", id)
                );
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.", "Error");
                    return;
                }

                this.formStatus = {
                    id: json.data.id,
                    pt_status: json.data.pt_status || "pending",
                    pt_remarks: json.data.pt_remarks || "",
                };

                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalStatus")
                ).show();
            } catch (err) {
                toastr.error("Failed to load status data.", "Error");
            }
        },

        async submitFormStatus() {
            this.isSubmittingStatus = true;
            this.errorsStatus = {};

            try {
                const url = appRoutes.profitTransactionConfirm.replace(
                    "ID_REPLACE",
                    this.formStatus.id
                );

                const response = await fetch(url, {
                    method: "PUT",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    body: new URLSearchParams(this.formStatus),
                });

                const data = await response.json();
                this.isSubmittingStatus = false;

                if (data.status) {
                    toastr.success(data.message, "Success");
                    this.closeModalStatus();
                    this.table.ajax.reload(null, false);
                } else if (data.errors) {
                    this.errorsStatus = data.errors;
                } else {
                    toastr.error(data.message || "Error occurred");
                }
            } catch (err) {
                this.isSubmittingStatus = false;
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
                        appRoutes.profitTransactionDestroy.replace(
                            "ID_REPLACE",
                            id
                        ),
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

        closeModalDetail() {
            const modalEl = document.getElementById("modalDetail");
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
        },

        closeModalStatus() {
            const modalEl = document.getElementById("modalStatus");
            const instance = bootstrap.Modal.getInstance(modalEl);
            if (instance) instance.hide();
        },
    }));
});
