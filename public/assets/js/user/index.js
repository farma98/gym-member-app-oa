document.addEventListener("alpine:init", () => {
    Alpine.data("userDataManagement", () => ({
        modalTitle: "Add User Data",
        modalTitleDetail: "Detail User Data",
        isSubmitting: false,
        isLoadingModal: false,
        isUpdateMode: false,
        previewPhoto: null,
        errors: {},
        table: null,
        form: {
            id: "",
            name: "",
            username: "",
            email: "",
            phone: "",
            birth_date: "",
            gender: "",
            role_id: "",
            province_id: "",
            city_id: "",
            password: "",
            address: "",
            photo: null,
            status: 1,
        },

        roleSelect: null,
        provinceSelect: null,
        citySelect: null,

        showPasswordRules: false,
        passwordValidation: {
            hasLower: false,
            hasUpper: false,
            hasNumber: false,
            hasSymbol: false,
            minLength: false,
        },

        init() {
            if (this.roleSelect) {
                this.roleSelect.destroy();
                this.roleSelect = null;
            }
            if (this.provinceSelect) {
                this.provinceSelect.destroy();
                this.provinceSelect = null;
            }
            if (this.citySelect) {
                this.citySelect.destroy();
                this.citySelect = null;
            }

            this.roleSelect = new TomSelect("#role_id", {
                valueField: "id",
                labelField: "text",
                searchField: "text",
                placeholder: "Choose Role",
                load: function (query, callback) {
                    let url = window.appRoutes.roleSelect;
                    if (query.length > 0)
                        url += `?term=${encodeURIComponent(query)}`;

                    fetch(url)
                        .then((res) => res.json())
                        .then((json) => callback(json.results || []))
                        .catch(() => callback());
                },
            });

            this.provinceSelect = new TomSelect("#province_id", {
                valueField: "id",
                labelField: "text",
                searchField: "text",
                placeholder: "Choose Province",
                load: function (query, callback) {
                    let url = window.appRoutes.provinceSelect;
                    if (query.length > 0)
                        url += `?term=${encodeURIComponent(query)}`;

                    fetch(url)
                        .then((res) => res.json())
                        .then((json) => callback(json.results || []))
                        .catch(() => callback());
                },
            });

            this.citySelect = new TomSelect("#city_id", {
                valueField: "id",
                labelField: "text",
                searchField: "text",
                placeholder: "Choose City",
                load: (query, callback) => {
                    let province_id = this.form.province_id;
                    if (!province_id) return callback([]);

                    let url = `${window.appRoutes.citySelectById}/${province_id}`;
                    if (query.length > 0)
                        url += `?search=${encodeURIComponent(query)}`;

                    fetch(url)
                        .then((res) => res.json())
                        .then((json) => callback(json.results || []))
                        .catch(() => callback());
                },
            });

            this.roleSelect.on("change", (val) => (this.form.role_id = val));
            this.provinceSelect.on("change", (val) => {
                this.form.province_id = val;
                this.citySelect.clear();
                this.citySelect.clearOptions();
                this.citySelect.load("");
            });
            this.citySelect.on("change", (val) => (this.form.city_id = val));

            if (!$.fn.dataTable.isDataTable("#datatable")) {
                this.table = $("#datatable").DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    scrollY: "400px",
                    scrollCollapse: true,
                    deferRender: true,
                    ajax: {
                        url: window.appRoutes.userList,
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
                        { data: "photo" },
                        { data: "r_name" },
                        { data: "name" },
                        { data: "username" },
                        { data: "email" },
                        { data: "phone" },
                        { data: "status" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        { targets: [0, 1, 7, 8], className: "text-center" },
                        { orderable: false, targets: [7, 1, 8] },
                        { searchable: false, targets: [0, 1, 8] },
                    ],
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

            document
                .getElementById("modal")
                .addEventListener("hidden.bs.modal", () => this.resetForm());
        },

        openAddModal() {
            this.modalTitle = "Add User Data";
            this.resetForm();

            this.isLoadingModal = true;
            setTimeout(() => {
                this.isLoadingModal = false;
                new bootstrap.Modal(document.getElementById("modal")).show();

                this.roleSelect.load("");
                this.provinceSelect.load("");
            }, 500);
        },

        resetForm() {
            this.form = {
                id: "",
                name: "",
                username: "",
                email: "",
                phone: "",
                birth_date: "",
                gender: "",
                role_id: "",
                province_id: "",
                city_id: "",
                password: "",
                address: "",
                photo: "",
                status: 1,
            };

            this.errors = {};
            this.previewPhoto = null;

            if (this.$refs.photoInput) this.$refs.photoInput.value = "";

            if (this.roleSelect) {
                this.roleSelect.clear();
                this.roleSelect.clearOptions();
            }
            if (this.provinceSelect) {
                this.provinceSelect.clear();
                this.provinceSelect.clearOptions();
            }
            if (this.citySelect) {
                this.citySelect.clear();
                this.citySelect.clearOptions();
            }
        },

        validatePassword() {
            const pw = this.form.password || "";
            this.passwordValidation = {
                hasLower: /[a-z]/.test(pw),
                hasUpper: /[A-Z]/.test(pw),
                hasNumber: /[0-9]/.test(pw),
                hasSymbol: /[\W_]/.test(pw),
                minLength: pw.length >= 8,
            };
        },

        hidePasswordRules() {
            if (this.form.password.trim() === "") {
                this.showPasswordRules = false;
            }
        },

        async submitForm() {
            this.isSubmitting = true;
            this.errors = {};

            const formData = new FormData();
            Object.keys(this.form).forEach((key) => {
                formData.append(key, this.form[key]);
            });

            try {
                const isUpdate = !!this.form.id;

                let url = isUpdate
                    ? window.appRoutes.userUpdate.replace(
                          "ID_REPLACE",
                          this.form.id
                      )
                    : window.appRoutes.userStore;

                if (isUpdate) formData.append("_method", "PUT");

                const response = await fetch(url, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content,
                        Accept: "application/json",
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

        async detailItem(id) {
            try {
                const res = await fetch(
                    window.appRoutes.userShow.replace("ID_REPLACE", id)
                );
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.");
                    return;
                }

                const data = json.data;

                document.getElementById("detail-photo").innerHTML = data.photo
                    ? `<img src="${data.photo}" class="img-thumbnail" style="width:100px;height:100px;">`
                    : "-";
                document.getElementById("detail-name").textContent =
                    data.name ?? "-";
                document.getElementById("detail-username").textContent =
                    data.username ?? "-";
                document.getElementById("detail-email").textContent =
                    data.email ?? "-";
                document.getElementById("detail-phone").textContent =
                    data.phone ?? "-";

                document.getElementById("detail-role").textContent =
                    data.r_name ?? "-";
                document.getElementById("detail-province").textContent =
                    data.p_name ?? "-";
                document.getElementById("detail-city").textContent =
                    data.c_name ?? "-";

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

                document.getElementById("detail-status").innerHTML =
                    data.status == 1
                        ? '<span class="badge bg-success">Active</span>'
                        : '<span class="badge bg-danger">Inactive</span>';

                bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalDetail")
                ).show();
            } catch (err) {
                toastr.error("Failed to load data.");
            }
        },

        async editItem(id) {
            try {
                const res = await fetch(
                    window.appRoutes.userEdit.replace("ID_REPLACE", id)
                );
                const data = await res.json();

                this.modalTitle = "Edit User Data";
                this.form = { id: data.data.id, ...data.data };
                this.errors = {};

                this.roleSelect.addOption({
                    id: data.data.role_id,
                    text: data.data.r_name,
                });
                this.roleSelect.setValue(data.data.role_id);

                this.provinceSelect.addOption({
                    id: data.data.province_id,
                    text: data.data.p_name,
                });
                this.provinceSelect.setValue(data.data.province_id);

                this.citySelect.addOption({
                    id: data.data.city_id,
                    text: data.data.c_name,
                });
                this.citySelect.setValue(data.data.city_id);

                this.roleSelect.load("");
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
                confirmButtonText: "Yes, Delete!",
                cancelButtonText: "Cancel",
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const res = await fetch(
                        window.appRoutes.userDestroy.replace("ID_REPLACE", id),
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
