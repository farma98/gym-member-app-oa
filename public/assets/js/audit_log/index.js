document.addEventListener("alpine:init", () => {
    Alpine.data("auditLogData", () => ({
        modalTitleDetail: "Detail Audit Log Data",
        isLoadingModal: false,
        isUpdateMode: true,
        table: null,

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
                        url: window.appRoutes.auditLoglist,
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
                        { data: "user_name" },
                        { data: "al_action" },
                        { data: "al_description" },
                        { data: "al_date" },
                        { data: "action", name: "action" },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 2, 5],
                            className: "text-center",
                        },
                        {
                            orderable: false,
                            targets: [5],
                        },
                        {
                            searchable: false,
                            targets: [0],
                        },
                    ],
                    language: {
                        emptyTable:
                            "<div style='height:300px; display:flex; align-items:center; justify-content:center;'>No data available</div>",
                    },
                });
            } else {
                this.table = $("#datatable").DataTable();
            }

            $("#datatable").on("click", ".btn-detail", (e) => {
                const id = $(e.currentTarget).data("id");
                this.detailItem(id);
            });
        },

        async detailItem(id) {
            try {
                const url = window.appRoutes.auditLogShow.replace(
                    "ID_REPLACE",
                    id
                );

                const res = await fetch(url);
                const json = await res.json();

                if (!json.status) {
                    toastr.error(json.message || "Data not found.", "Error");
                    return;
                }

                const data = json.data;

                document.getElementById("detail-name").textContent =
                    data.name ?? "-";
                document.getElementById("detail-description").textContent =
                    data.al_description ?? "-";
                document.getElementById("detail-data").textContent =
                    data.al_data ?? "-";

                this.modalTitleDetail = "Detail Audit Log Data";
                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById("modalDetail")
                );
                modal.show();
            } catch (err) {
                toastr.error("Failed to load data.", "Error");
            }
        },

        closeModalDetail() {
            const modalEl = document.getElementById("modalDetail");
            const modalInstance = bootstrap.Modal.getInstance(modalEl);

            if (modalInstance) modalInstance.hide();

            // bersihkan backdrop
            document
                .querySelectorAll(".modal-backdrop")
                .forEach((el) => el.remove());
            document.body.classList.remove("modal-open");
            document.body.style.removeProperty("padding-right");
        },
    }));
});
