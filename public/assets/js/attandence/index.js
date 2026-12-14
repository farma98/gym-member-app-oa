document.addEventListener("alpine:init", () => {
    Alpine.data("attandenceData", () => ({
        modalTitle: "Add Membership Data",
        modalTitleDetail: "Detail Membership Data",
        isSubmitting: false,
        isLoadingModal: false,
        isUpdateMode: false,
        errors: {},
        table: null,
        form: {
            id: "",
            membership_id: "",
            gym_id: "",
            at_check_in: "",
        },
        membershipSelect: null,
        gymSelect: null,
        qrScanner: null,
        qrCameraActive: false,
        scanToken: "",
        scanError: "",
        scanResult: null,
        scanGymId: "",
        isVerifyingQr: false,
        isSubmittingScan: false,

        init() {
            if (this.membershipSelect) {
                this.membershipSelect.destroy();
                this.membershipSelect = null;
            }
            if (this.gymSelect) {
                this.gymSelect.destroy();
                this.gymSelect = null;
            }

            this.membershipSelect = new TomSelect("#membership_id", {
                valueField: "id",
                labelField: "text",
                searchField: "text",
                placeholder: "Choose Membership",
                load: function (query, callback) {
                    let url = appRoutes.membershipSelect;
                    if (query.length > 0)
                        url += `?term=${encodeURIComponent(query)}`;

                    fetch(url)
                        .then((res) => res.json())
                        .then((json) => callback(json.results || []))
                        .catch(() => callback());
                },
            });

            this.gymSelect = new TomSelect("#gym_id", {
                valueField: "id",
                labelField: "text",
                searchField: "text",
                placeholder: "Choose Gym",
                load: (query, callback) => {
                    let membership_id = this.form.membership_id;
                    if (!membership_id) {
                        callback([]);
                        return;
                    }

                    let url = appRoutes.gymSelect.replace(
                        "ID_REPLACE",
                        membership_id
                    );

                    if (query.length > 0) {
                        url += `?search=${encodeURIComponent(query)}`;
                    }

                    fetch(url)
                        .then((res) => res.json())
                        .then((json) => callback(json.results || []))
                        .catch(() => callback());
                },
            });

            this.membershipSelect.on("change", (val) => {
                this.form.membership_id = val;
                this.gymSelect.clear();
                this.gymSelect.clearOptions();
                this.gymSelect.load("");
            });

            this.gymSelect.on("change", (val) => {
                this.form.gym_id = val;
            });

            if (!$.fn.dataTable.isDataTable("#datatable")) {
                this.table = $("#datatable").DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    scrollY: "400px", // ✅ tetap gunakan px, bukan angka saja
                    scrollCollapse: true,
                    deferRender: true,
                    ajax: {
                        url: appRoutes.attandenceList,
                        error: function (xhr) {
                            alert(
                                xhr.responseJSON?.message ||
                                    "Failed to fetch data from server."
                            );
                        },
                    },
                    order: [],
                    columns: [
                        {
                            data: "DT_RowIndex",
                            name: "DT_RowIndex",
                            orderable: false,
                            searchable: false,
                        },
                        {
                            data: "name",
                        },
                        {
                            data: "g_name",
                        },
                        {
                            data: "pl_name",
                        },
                        {
                            data: "at_check_in",
                        },
                        {
                            data: "at_check_out",
                        },
                        {
                            data: "at_credit_used",
                        },
                        {
                            data: "action",
                            name: "action",
                        },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 4, 5, 6, 7],
                            className: "text-center",
                        },
                        {
                            orderable: false,
                            targets: [7],
                        },
                        {
                            searchable: false,
                            targets: [0, 7],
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
            $("#datatable").on("click", ".btn-edit", (e) =>
                this.editItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-checkout", (e) =>
                this.checkoutItem($(e.currentTarget).data("id"))
            );
            $("#datatable").on("click", ".btn-delete", (e) =>
                this.deleteItem($(e.currentTarget).data("id"))
            );

            const modalEl = document.getElementById("modal");
            modalEl.addEventListener("hidden.bs.modal", () => this.resetForm());
        },

        openAddModal() {
            this.modalTitle = "Add Attandence Data";
            this.resetForm();

            this.isLoadingModal = true;
            setTimeout(() => {
                this.isLoadingModal = false;
                new bootstrap.Modal(document.getElementById("modal")).show();

                this.membershipSelect.load("");
            }, 500);
        },

        resetForm() {
            this.form = {
                id: "",
                membership_id: "",
                gym_id: "",
                at_check_in: "",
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
                const url = isUpdate
                    ? appRoutes.attandenceUpdate.replace(
                          "ID_REPLACE",
                          this.form.id
                      )
                    : appRoutes.attandenceStore;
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

        async detailItem(id) {
            try {
                const res = await fetch(
                    appRoutes.attandenceShow.replace("ID_REPLACE", id)
                );
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.", "Error");
                    return;
                }

                const data = json.data;

                document.getElementById("detail-photo").innerHTML = data.photo
                    ? `<img src="${data.photo}" class="img-thumbnail" style="width:100px;height:100px;">`
                    : "-";
                document.getElementById("detail-name").textContent =
                    data.name ?? "-";
                document.getElementById("detail-email").textContent =
                    data.email ?? "-";
                document.getElementById("detail-phone").textContent =
                    data.phone ?? "-";
                document.getElementById("detail-birth").textContent =
                    data.birth_date
                        ? new Date(data.birth_date).toLocaleDateString(
                              "id-ID",
                              {
                                  day: "2-digit",
                                  month: "short",
                                  year: "numeric",
                              }
                          )
                        : "-";
                document.getElementById("detail-gender").textContent =
                    String(data.gender).toUpperCase() ?? "-";
                document.getElementById("detail-address").textContent =
                    data.address ?? "-";

                document.getElementById("detail-plan").textContent =
                    data.pl_name ?? "-";
                document.getElementById("detail-plan-type").innerHTML =
                    data.pl_type == "credit"
                        ? '<span class="badge bg-success">Credit</span>'
                        : '<span class="badge bg-danger">Duration</span>';
                document.getElementById("detail-plan-credit").textContent =
                    data.pl_credit_amount == null
                        ? "-"
                        : data.pl_credit_amount + " Point" ?? "-";
                document.getElementById("detail-plan-duration").textContent =
                    data.pl_duration_month == null
                        ? "-"
                        : data.pl_duration_month + " Month" ?? "-";
                document.getElementById("detail-plan-valid").textContent =
                    data.pl_valid_day == null
                        ? "-"
                        : data.pl_valid_day + " Day" ?? "-";

                this.modalTitleDetail = "Detail Membership Data";
                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalDetail")
                );
                modal.show();
            } catch (err) {
                toastr.error("Failed to load data.", "Error");
            }
        },

        async editItem(id) {
            try {
                const res = await fetch(
                    appRoutes.attandenceEdit.replace("ID_REPLACE", id)
                );
                const data = await res.json();

                this.modalTitle = "Edit Membership Data";
                this.form = {
                    id: data.data.id,
                    ...data.data,
                };
                this.errors = {};
                this.form.at_check_in = data.data.at_check_in
                    ? data.data.at_check_in.substring(11, 16)
                    : "";

                this.membershipSelect.addOption({
                    id: data.data.membership_id,
                    text: data.data.name,
                });
                this.membershipSelect.setValue(data.data.membership_id);

                this.gymSelect.addOption({
                    id: data.data.gym_id,
                    text: data.data.g_name,
                });
                this.gymSelect.setValue(data.data.gym_id);

                this.membershipSelect.load("");

                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modal")
                );
                modal.show();
            } catch (err) {
                toastr.error("Failed to load data.", "Error");
            }
        },

        checkoutItem(id) {
            Swal.fire({
                title: "Are you sure?",
                text: "Checkout Now!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Yes!",
                cancelButtonText: "Cancel",
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const res = await fetch(
                        appRoutes.attandenceCheckout.replace("ID_REPLACE", id),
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
                        Swal.fire("Checkout!", data.message, "success");
                        this.table.ajax.reload(null, false);
                    } else {
                        Swal.fire("Failed!", data.message, "error");
                    }
                }
            });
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
                        appRoutes.attandenceDestroy.replace("ID_REPLACE", id),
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

        openScanModal() {
            this.scanToken = "";
            this.scanError = "";
            this.scanResult = null;
            this.scanGymId = "";
            bootstrap.Modal.getOrCreateInstance(
                document.getElementById("modalScanQr")
            ).show();
        },

        async closeScanModal() {
            await this.stopQrCamera();
            const modalEl = document.getElementById("modalScanQr");
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            if (modalInstance) modalInstance.hide();
        },

        async startQrCamera() {
            this.scanError = "";
            if (typeof Html5Qrcode === "undefined") {
                this.scanError = "Library kamera QR gagal dimuat. Gunakan input token manual.";
                return;
            }
            try {
                this.qrScanner = new Html5Qrcode("qr-reader");
                await this.qrScanner.start(
                    { facingMode: "environment" },
                    { fps: 10, qrbox: { width: 200, height: 200 } },
                    (decodedText) => {
                        this.scanToken = decodedText;
                        this.stopQrCamera();
                        this.verifyQrToken();
                    }
                );
                this.qrCameraActive = true;
            } catch (e) {
                this.scanError = "Tidak dapat mengakses kamera. Pastikan izin kamera aktif atau ketik token manual.";
            }
        },

        async stopQrCamera() {
            if (this.qrScanner && this.qrCameraActive) {
                try {
                    await this.qrScanner.stop();
                    await this.qrScanner.clear();
                } catch (e) {}
            }
            this.qrCameraActive = false;
        },

        async verifyQrToken() {
            if (!this.scanToken.trim()) {
                this.scanError = "Masukkan atau scan token QR terlebih dahulu.";
                return;
            }
            this.isVerifyingQr = true;
            this.scanError = "";
            this.scanResult = null;
            this.scanGymId = "";

            try {
                const res = await fetch(appRoutes.attandenceScanVerify, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                        "Content-Type": "application/json",
                        Accept: "application/json",
                    },
                    body: JSON.stringify({ token: this.scanToken.trim() }),
                });
                const json = await res.json();
                this.isVerifyingQr = false;

                if (json.status) {
                    this.scanResult = json.data;
                    if (json.data.gyms && json.data.gyms.length === 1) {
                        this.scanGymId = json.data.gyms[0].id;
                    }
                    toastr.success(json.message, "QR Valid");
                } else {
                    this.scanError = json.message || "QR Code tidak valid.";
                }
            } catch (e) {
                this.isVerifyingQr = false;
                this.scanError = "Gagal memverifikasi QR Code.";
            }
        },

        async confirmScanCheckIn() {
            if (!this.scanResult || !this.scanGymId) return;
            this.isSubmittingScan = true;
            this.scanError = "";

            const now = new Date();
            const hh = String(now.getHours()).padStart(2, "0");
            const mm = String(now.getMinutes()).padStart(2, "0");

            try {
                const res = await fetch(appRoutes.attandenceStore, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                        "Content-Type": "application/x-www-form-urlencoded",
                        Accept: "application/json",
                    },
                    body: new URLSearchParams({
                        membership_id: this.scanResult.membership_id,
                        gym_id: this.scanGymId,
                        at_check_in: `${hh}:${mm}`,
                    }),
                });
                const json = await res.json();
                this.isSubmittingScan = false;

                if (json.status) {
                    toastr.success("Check-in berhasil dicatat!", "Success");
                    this.closeScanModal();
                    this.table.ajax.reload(null, false);
                } else {
                    this.scanError = json.message || "Check-in ditolak.";
                }
            } catch (e) {
                this.isSubmittingScan = false;
                this.scanError = "Terjadi kesalahan server saat check-in.";
            }
        },
    }));
});
