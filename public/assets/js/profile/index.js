document.addEventListener("alpine:init", () => {
    Alpine.data("profileData", () => ({
        activeTab: "edit",
        table: null,
        profile: { ...(window.profileInitial || {}) },
        profileForm: {
            name: window.profileInitial?.name || "",
            username: window.profileInitial?.username || "",
            email: window.profileInitial?.email || "",
            phone: window.profileInitial?.phone || "",
            address: window.profileInitial?.address || "",
        },
        photoFile: null,
        photoPreview: window.profileInitial?.photo_url || "",
        profileErrors: {},
        savingProfile: false,

        passwordForm: {
            current_password: "",
            new_password: "",
            new_password_confirmation: "",
        },
        passwordErrors: {},
        savingPassword: false,

        init() {
            this.initTable();
        },

        switchTab(tab) {
            this.activeTab = tab;
            if (tab === "history" && this.table) {
                setTimeout(() => {
                    this.table.columns.adjust().draw(false);
                }, 100);
            }
        },

        initTable() {
            if (!$.fn.dataTable.isDataTable("#datatable")) {
                this.table = $("#datatable").DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    scrollY: "400px",
                    scrollCollapse: true,
                    deferRender: true,
                    ajax: {
                        url: appRoutes.historyMembershipList,
                        error: function (xhr) {
                            console.error(
                                xhr.responseJSON?.message ||
                                    "Failed to fetch data from server."
                            );
                        },
                    },
                    order: [[0, "asc"]],
                    columns: [
                        { data: "DT_RowIndex", name: "DT_RowIndex" },
                        { data: "m_name" },
                        { data: "m_start_date" },
                        { data: "m_end_date" },
                        { data: "m_remaining_credit" },
                        { data: "m_remaining_duration" },
                        { data: "m_status" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 3, 4, 5, 6, 7],
                            className: "text-center",
                        },
                        { orderable: false, targets: [6, 7] },
                        { searchable: false, targets: [0, 7] },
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
        },

        handlePhotoChange(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.photoFile = file;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.photoPreview = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        async submitProfile() {
            this.savingProfile = true;
            this.profileErrors = {};

            try {
                const formData = new FormData();
                formData.append("name", this.profileForm.name || "");
                formData.append("username", this.profileForm.username || "");
                formData.append("email", this.profileForm.email || "");
                formData.append("phone", this.profileForm.phone || "");
                formData.append("address", this.profileForm.address || "");
                if (this.photoFile) {
                    formData.append("photo", this.photoFile);
                }

                const response = await fetch(appRoutes.profileUpdate, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": window.csrfToken,
                        Accept: "application/json",
                    },
                    body: formData,
                });

                const result = await response.json();

                if (response.ok && result.status) {
                    this.profile = { ...this.profile, ...result.data };
                    if (result.data?.photo_url) {
                        this.photoPreview = result.data.photo_url;
                    }
                    this.photoFile = null;
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: result.message || "Profil berhasil diperbarui.",
                        timer: 1500,
                        showConfirmButton: false,
                    });
                } else {
                    this.profileErrors = result.errors || {};
                    Swal.fire({
                        icon: "error",
                        title: "Gagal",
                        text: result.message || "Gagal memperbarui profil.",
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Terjadi kesalahan jaringan saat menyimpan profil.",
                });
            } finally {
                this.savingProfile = false;
            }
        },

        async submitPassword() {
            this.savingPassword = true;
            this.passwordErrors = {};

            try {
                const response = await fetch(appRoutes.profileChangePassword, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": window.csrfToken,
                        Accept: "application/json",
                    },
                    body: JSON.stringify(this.passwordForm),
                });

                const result = await response.json();

                if (response.ok && result.status) {
                    this.passwordForm = {
                        current_password: "",
                        new_password: "",
                        new_password_confirmation: "",
                    };
                    Swal.fire({
                        icon: "success",
                        title: "Berhasil",
                        text: result.message || "Password berhasil diperbarui.",
                        timer: 1500,
                        showConfirmButton: false,
                    });
                } else {
                    this.passwordErrors = result.errors || {};
                    Swal.fire({
                        icon: "error",
                        title: "Gagal",
                        text: result.message || "Gagal memperbarui password.",
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Terjadi kesalahan jaringan saat mengubah password.",
                });
            } finally {
                this.savingPassword = false;
            }
        },
    }));
});
