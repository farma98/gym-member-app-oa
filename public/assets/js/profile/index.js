document.addEventListener("alpine:init", () => {
    Alpine.data("profileData", () => ({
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
                        url: appRoutes.historyMembershipList,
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
                            data: "m_name",
                        },
                        {
                            data: "m_start_date",
                        },
                        {
                            data: "m_end_date",
                        },
                        {
                            data: "m_remaining_credit",
                        },
                        {
                            data: "m_remaining_duration",
                        },
                        {
                            data: "m_status",
                        },
                        {
                            data: "action",
                            name: "action",
                        },
                    ],
                    columnDefs: [
                        {
                            targets: [0, 3, 4, 5, 6, 7],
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
        },
    }));
});
