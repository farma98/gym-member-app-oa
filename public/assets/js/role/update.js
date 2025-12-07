document.addEventListener("alpine:init", () => {
    Alpine.data("roleDataManagementUpdate", () => ({
        isLoadingModal: false,
        isUpdateMode: true,
        role_id: window.roleId ?? 0,
        csrfToken: "",
        table: null,

        init() {
            this.csrfToken = document
                .querySelector('meta[name="csrf-token"]')
                .getAttribute("content");
            this.initDataTable();
        },

        initDataTable() {
            if ($.fn.DataTable.isDataTable("#datatable")) {
                this.table.destroy();
            }

            this.table = $("#datatable").DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                ajax: {
                    headers: {
                        "X-CSRF-TOKEN": this.csrfToken,
                    },
                    url: window.appRoutes.getListAccess,
                    error: function (xhr) {
                        if (xhr.status === 403) {
                            let response = xhr.responseJSON;
                            alert(
                                response?.message ||
                                    "An error occurred while loading data."
                            );
                        } else {
                            alert("A server error has occurred.");
                        }
                    },
                },
                order: [[0, "asc"]],
                columns: [
                    { data: "DT_RowIndex", name: "DT_RowIndex" },
                    { data: "menu_name" },
                    { data: "a_menu" },
                    { data: "a_read" },
                    { data: "a_create" },
                    { data: "a_update" },
                    { data: "a_delete" },
                    { data: "a_approve" },
                    { data: "action" },
                ],
                columnDefs: [
                    {
                        targets: "_all",
                        className: "text-center",
                    },
                    {
                        orderable: false,
                        searchable: false,
                        targets: [2, 3, 4, 5, 6, 7, 8],
                    },
                ],
            });

            // Event checkbox
            this.table.on("draw.dt", () => {
                // Checkbox event
                $("#datatable .chk-access")
                    .off()
                    .on("change", (e) => {
                        this.toggleAccess(e.target);
                    });

                // Update all event
                $("#datatable .btn-update-access")
                    .off()
                    .on("click", (e) => {
                        this.updateAccessAll(e.target);
                    });
            });
        },

        async toggleAccess(el) {
            const data_id = el.dataset.id;
            const data_target = el.dataset.target;
            const access_value = el.checked ? 1 : 0;

            try {
                const res = await fetch(window.appRoutes.storeAccess, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": this.csrfToken,
                    },
                    body: JSON.stringify({
                        id: data_id,
                        data_target: data_target,
                        access_value: access_value,
                        role_id: this.role_id,
                    }),
                });

                const data = await res.json();

                if (data.status) {
                    setTimeout(() => {
                        this.table.ajax.reload(null, false);
                    }, 300);
                    toastr.success(data.message, "Success");
                } else {
                    toastr.error(data.message, "Error");
                }
            } catch (err) {
                toastr.error("A server error has occurred.", "Error");
            }
        },

        async updateAccessAll(el) {
            const button = el.closest(".btn-update-access");

            const data_id = button.dataset.id;
            const data_target = button.dataset.target;

            const originalText = el.innerHTML;
            el.innerHTML =
                '<span class="spinner-border spinner-border-sm"></span>';

            try {
                const res = await fetch(window.appRoutes.storeAccessAll, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": this.csrfToken,
                    },
                    body: JSON.stringify({
                        id: data_id,
                        data_target: data_target,
                    }),
                });

                const data = await res.json();

                if (data.status) {
                    setTimeout(() => {
                        this.table.ajax.reload(null, false);
                    }, 300);
                    toastr.success(data.message, "Success");
                } else {
                    toastr.error(data.message, "Error");
                }
            } catch (err) {
                toastr.error("A server error has occurred.", "Error");
            } finally {
                el.innerHTML = originalText;
            }
        },
    }));
});
