document.addEventListener("alpine:init", () => {
    Alpine.data("membershipPaymentData", () => ({
        modalTitle: "Add Membership Payment Data",
        modalTitleDetail: "Detail Membership Payment Data",
        modalTitleStatus: "Status Membership Payment Data",
        isSubmitting: false,
        isSubmittingStatus: false,
        isLoadingModal: false,
        isUpdateMode: true,
        previewPhoto: null,
        errors: {},
        errorsStatus: {},
        table: null,
        form: {
            id: "",
            mp_payment_date: "",
            mp_note: "",
        },
        formStatus: {
            id: "",
            mp_status: "",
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
                        url: appRoutes.membershipPaymentList,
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
                            data: "m_qrcode_path",
                        },
                        {
                            data: "name",
                        },
                        {
                            data: "mp_name",
                        },
                        {
                            data: "pm_name",
                        },
                        {
                            data: "mp_payment_date",
                        },
                        {
                            data: "mp_amount",
                        },
                        {
                            data: "mp_status",
                        },
                        {
                            data: "action",
                            name: "action",
                        },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 1, 4, 5, 6, 7, 8],
                            className: "text-center",
                        },
                        {
                            orderable: false,
                            targets: [1, 7, 8],
                        },
                        {
                            searchable: false,
                            targets: [0, 8],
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

            $("#datatable").on("click", ".btn-detail", (e) =>
                this.detailItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-payment", (e) =>
                this.paymentItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-status", (e) =>
                this.statusItem($(e.currentTarget).data("id"))
            );

            const modalEl = document.getElementById("modal");
            modalEl.addEventListener("hidden.bs.modal", () => this.resetForm());
        },

        openAddModal() {
            this.modalTitle = "Add Membership Payment Data";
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
                mp_payment_date: "",
                mp_note: "",
            };
            this.errors = {};
            this.previewPhoto = null;

            if (this.$refs.photoInput) this.$refs.photoInput.value = "";
        },

        async submitForm() {
            this.isSubmitting = true;
            this.errors = {};

            const formData = new FormData();
            for (const key in this.form) {
                formData.append(key, this.form[key]);
            }

            try {
                const isUpdate = !!this.form.id;
                const url = isUpdate
                    ? appRoutes.membershipPaymentUpdate.replace(
                          "ID_REPLACE",
                          this.form.id
                      )
                    : appRoutes.membershipPaymentStore;

                if (isUpdate) formData.append("_method", "PUT");

                const response = await fetch(url, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                    },
                    body: formData,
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

        resetFormStatus() {
            this.formStatus = {
                id: "",
                mp_status: "",
            };
            this.errorsStatus = {};
        },

        async submitFormStatus() {
            this.isSubmittingStatus = true;
            this.errorsStatus = {};

            try {
                if (!this.formStatus.id) {
                    toastr.error(
                        "Missing payment ID. Please reopen the status modal.",
                        "Error"
                    );
                    this.isSubmittingStatus = false;
                    return;
                }

                const urlStatus = appRoutes.membershipPaymentConfirm.replace(
                    "ID_REPLACE",
                    this.formStatus.id
                );

                const responseStatus = await fetch(urlStatus, {
                    method: "PUT",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    body: new URLSearchParams(this.formStatus),
                });

                const dataStatus = await responseStatus.json();
                this.isSubmittingStatus = false;

                if (dataStatus.status) {
                    toastr.success(dataStatus.message, "Success");
                    this.closeModalStatus();
                    this.table.ajax.reload(null, false);
                } else {
                    if (dataStatus.errors)
                        this.errorsStatus = dataStatus.errors;
                    else toastr.error(dataStatus.message || "Error occurred");
                }
            } catch (err) {
                this.isSubmittingStatus = false;
                toastr.error("Server error occurred.");
            }
        },

        async detailItem(id) {
            function formatRupiah(angka) {
                if (angka == null || isNaN(angka)) return "-";
                return (
                    "Rp " +
                    angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".")
                );
            }

            function formatDateID(dateStr) {
                if (!dateStr) return "-";

                const cleanDate = dateStr.split(" ")[0];

                const parts = cleanDate.split("-"); // [YYYY, MM, DD]
                if (parts.length !== 3) return "-";

                const dateObj = new Date(parts[0], parts[1] - 1, parts[2]);

                return dateObj.toLocaleDateString("id-ID", {
                    day: "2-digit",
                    month: "long",
                    year: "numeric",
                });
            }

            try {
                const res = await fetch(
                    appRoutes.membershipPaymentShow.replace("ID_REPLACE", id)
                );
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.", "Error");
                    return;
                }

                const data = json.data;

                document.getElementById("detail-name").textContent =
                    data.name ?? "-";
                document.getElementById("detail-plan").textContent =
                    data.mp_name == null
                        ? "-"
                        : data.mp_name + " (" + data.m_type + ")";
                document.getElementById("detail-payment-method").textContent =
                    data.pm_name ?? "-";
                document.getElementById("detail-payment-date").textContent =
                    formatDateID(data.mp_payment_date) ?? "-";
                document.getElementById("detail-payment-total").textContent =
                    formatRupiah(data.mp_amount) ?? "-";

                this.modalTitleDetail = "Detail Membership Payment Data";
                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalDetail")
                );
                modal.show();
            } catch (err) {
                toastr.error("Failed to load data.", "Error");
            }
        },

        async paymentItem(id) {
            try {
                const res = await fetch(
                    appRoutes.membershipPaymentEdit.replace("ID_REPLACE", id)
                );
                const data = await res.json();

                this.modalTitle = "Upload Membership Payment Data";
                this.form = {
                    id: data.data.id,
                    ...data.data,
                };
                this.errors = {};

                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modal")
                );
                modal.show();
            } catch (err) {
                toastr.error("Failed to load data.", "Error");
            }
        },

        async statusItem(id) {
            try {
                this.resetFormStatus();

                const res = await fetch(
                    appRoutes.membershipPaymentStatus.replace("ID_REPLACE", id)
                );
                const data = await res.json();

                this.modalTitleStatus = "Status Membership Payment Data";
                this.formStatus = {
                    id: data.data.id,
                    mp_status: data.data.mp_status ?? "",
                };
                this.errorsStatus = {};

                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalStatus")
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

        closeModalDetail() {
            const modalEl = document.getElementById("modalDetail");
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            if (modalInstance) modalInstance.hide();

            document
                .querySelectorAll(".modal-backdrop")
                .forEach((el) => el.remove());
            document.body.classList.remove("modal-open");
            document.body.style.removeProperty("padding-right");
        },

        closeModalStatus() {
            const modalEl = document.getElementById("modalStatus");
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            if (modalInstance) modalInstance.hide();

            document
                .querySelectorAll(".modal-backdrop")
                .forEach((el) => el.remove());
            document.body.classList.remove("modal-open");
            document.body.style.removeProperty("padding-right");
        },

        handlePhotoChange(event) {
            const file = event.target.files[0];
            if (file) {
                this.form.photo = file;
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.previewPhoto = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        },

        removePhoto() {
            this.form.photo = null;
            this.previewPhoto = null;
            if (this.$refs.photoInput) this.$refs.photoInput.value = "";
        },
    }));
});
