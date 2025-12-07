document.addEventListener("alpine:init", () => {
    Alpine.data("gymReviewData", () => ({
        modalTitle: "Add Gym Review Data",
        modalTitleDetail: "Detail Gym Review Data",
        isSubmitting: false,
        isLoadingModal: false,
        isUpdateMode: false,
        errors: {},
        table: null,
        previewSlides: [],
        previewPhoto: null,
        form: {
            id: "",
            membership_id: "",
            gym_id: "",
            gr_review: "",
            gr_rating: "",
            gr_is_approved: 1,
            slide_photos: [],
        },
        membershipSelect: null,
        gymSelect: null,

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

                    const url =
                        appRoutes.gymSelect.replace(
                            "ID_REPLACE",
                            membership_id
                        ) +
                        (query.length
                            ? `?search=${encodeURIComponent(query)}`
                            : "");

                    if (query.length > 0)
                        url += `?search=${encodeURIComponent(query)}`;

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
                        url: appRoutes.gymReviewList,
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
                            data: "name",
                        },
                        {
                            data: "g_name",
                        },
                        {
                            data: "pl_name",
                        },
                        {
                            data: "rating",
                        },
                        {
                            data: "date_review",
                        },
                        {
                            data: "status",
                        },
                        {
                            data: "action",
                            name: "action",
                        },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 4, 6, 7],
                            className: "text-center",
                        },
                        {
                            orderable: false,
                            targets: [6, 7],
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
            $("#datatable").on("click", ".btn-delete", (e) =>
                this.deleteItem($(e.currentTarget).data("id"))
            );

            const modalEl = document.getElementById("modal");
            modalEl.addEventListener("hidden.bs.modal", () => this.resetForm());
        },

        openAddModal() {
            this.modalTitle = "Add Gym Review Data";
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
                gr_review: "",
                gr_rating: "",
                gr_is_approved: 1,
                slide_photos: [],
            };
            this.errors = {};
            this.previewSlides = [];

            if (this.$refs.slidePhotos) this.$refs.slidePhotos.value = "";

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

            const formData = new FormData();

            for (const key in this.form) {
                if (
                    key === "slide_photos" &&
                    Array.isArray(this.form.slide_photos)
                ) {
                    this.form.slide_photos.forEach((file) => {
                        formData.append("slide_photos[]", file);
                    });
                } else {
                    formData.append(key, this.form[key]);
                }
            }

            try {
                const isUpdate = !!this.form.id;
                const url = isUpdate
                    ? appRoutes.gymReviewUpdate.replace(
                          "ID_REPLACE",
                          this.form.id
                      )
                    : appRoutes.gymReviewStore;
                if (isUpdate) formData.append("_method", "PUT");

                if (isUpdate) {
                    formData.append("_method", "PUT");
                }

                const response = await fetch(url, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                        // ❌ jangan tulis Content-Type, biar browser otomatis atur boundary multipart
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
                    if (data.errors) {
                        this.errors = data.errors;
                    } else {
                        toastr.error(data.message || "Error occurred");
                    }
                }
            } catch (err) {
                this.isSubmitting = false;
                toastr.error("Server error occurred.");
            }
        },

        async detailItem(id) {
            try {
                const res = await fetch(
                    appRoutes.gymReviewShow.replace("ID_REPLACE", id)
                );
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.", "Error");
                    return;
                }

                const data = json.data;
                const detail = json.detail;

                const photoContainer =
                    document.getElementById("detail-slide-photo");

                if (Array.isArray(detail) && detail.length > 0) {
                    photoContainer.innerHTML = `
							<div class="d-flex flex-wrap align-items-start">
								${detail
                                    .map(
                                        (item) => `
									<img src="${item.grp_photo}" 
										class="img-thumbnail me-2 mb-2" 
										style="width:100px;height:100px;object-fit:cover;">
								`
                                    )
                                    .join("")}
							</div>
						`;
                } else {
                    photoContainer.innerHTML = "-";
                }

                document.getElementById("detail-name").textContent =
                    data.name ?? "-";
                document.getElementById("detail-email").textContent =
                    data.email ?? "-";
                document.getElementById("detail-phone").textContent =
                    data.phone ?? "-";
                document.getElementById("detail-address").textContent =
                    data.address ?? "-";
                document.getElementById("detail-review").textContent =
                    data.gr_review ?? "-";

                document.getElementById("detail-status").innerHTML =
                    data.gr_is_approved == 1
                        ? '<span class="badge bg-success">Published</span>'
                        : '<span class="badge bg-danger">Unpublished</span>';

                // tampilkan modal
                this.modalTitleDetail = "Detail Gym Review Data";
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
                    appRoutes.gymReviewEdit.replace("ID_REPLACE", id)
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

                this.form.gr_rating = Number(data.data.gr_rating) || 0;

                this.membershipSelect.load("");

                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modal")
                );
                modal.show();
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
                if (result.isConfirmed) {
                    const res = await fetch(
                        appRoutes.gymReviewDestroy.replace("ID_REPLACE", id),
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

        handleSlideFilesChange(event) {
            const files = Array.from(event.target.files || []);
            if (files.length === 0) return;

            if (!Array.isArray(this.form.slide_photos)) {
                this.form.slide_photos = [];
            }

            files.forEach((file) => {
                if (!file.type.startsWith("image/")) return;

                this.form.slide_photos.push(file);

                const reader = new FileReader();
                reader.onload = (e) => this.previewSlides.push(e.target.result);
                reader.readAsDataURL(file);
            });

            if (this.$refs.slidePhotos) this.$refs.slidePhotos.value = "";
        },

        removeSlidePhoto(index) {
            this.previewSlides.splice(index, 1);
            this.form.slide_photos.splice(index, 1);
        },
    }));
});
