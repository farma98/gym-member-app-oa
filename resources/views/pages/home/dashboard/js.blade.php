<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('countByPlanChart', () => ({
            chartByPlan: null,

            getRandomColor() {
                const letters = '0123456789ABCDEF';
                let color = '#';
                for (let i = 0; i < 6; i++) {
                    color += letters[Math.floor(Math.random() * 16)];
                }
                return color;
            },

            async loadData() {
                const response = await fetch(@json(route('dashboard.chartByPlan')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                    }
                });

                return await response.json();
            },

            async init() {
                if (this.initialized) return;
                this.initialized = true;

                const items = await this.loadData();

                const seriesData = items.map(item => item.total);
                const labelsData = items.map(item => item.pl_name);
                const brandPalette = ['#059669', '#10b981', '#84cc16', '#0ea5e9', '#f59e0b', '#14b8a6'];
                const chartColors = items.map((_, i) => brandPalette[i % brandPalette.length]);

                const options = {
                    chart: {
                        height: 270,
                        type: 'pie'
                    },
                    series: seriesData,
                    labels: labelsData,
                    colors: chartColors,
                    plotOptions: {
                        pie: {
                            expandOnClick: false,
                            dataLabels: {
                                offset: -5,
                                style: {
                                    fontSize: '14px',
                                    fontFamily: 'Inter, sans-serif',
                                    colors: ["#ffffff"]
                                }
                            }
                        }
                    },
                    grid: {
                        padding: {
                            top: -10,
                            bottom: -10
                        }
                    },
                    legend: {
                        show: true,
                        position: 'bottom',
                        horizontalAlign: 'center',
                        labels: {
                            colors: "#6c757d"
                        },
                        itemMargin: {
                            horizontal: 15
                        },
                        markers: {
                            width: 10,
                            height: 10,
                            offsetX: -3
                        }
                    }
                };

                this.chartByPlan = new ApexCharts(this.$refs.chartByPlan, options);
                this.chartByPlan.render();
            }
        }));

        Alpine.data('countByOrderChart', () => ({
            chartByOrder: null,

            getRandomColor() {
                const letters = '0123456789ABCDEF';
                let color = '#';
                for (let i = 0; i < 6; i++) {
                    color += letters[Math.floor(Math.random() * 16)];
                }
                return color;
            },

            async loadData() {
                const response = await fetch(@json(route('dashboard.chartByOrder')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document
                            .querySelector('meta[name="csrf-token"]')
                            .getAttribute('content')
                    }
                });

                return await response.json();
            },

            async init() {
                if (this.initialized) return;
                this.initialized = true;

                const items = await this.loadData();

                const seriesData = items.map(item => item.total);
                const labelsData = items.map(item => item.month);
                const maxVal = Math.max(5, ...seriesData);
                const yMax = Math.ceil((maxVal + 2) / 5) * 5;

                const options = {
                    chart: {
                        height: 250,
                        type: 'area',
                        toolbar: false,
                        dropShadow: {
                            enabled: true,
                            top: 14,
                            left: 2,
                            blur: 4,
                            color: "#059669",
                            opacity: 0.16
                        }
                    },
                    markers: {
                        size: 5,
                        colors: ['#ffffff'],
                        strokeColors: '#059669',
                        strokeWidth: 3,
                        hover: {
                            size: 7
                        }
                    },
                    series: [{
                        name: 'Subscribe',
                        data: seriesData
                    }],
                    dataLabels: {
                        enabled: false
                    },
                    stroke: {
                        curve: 'smooth',
                        width: 3,
                        lineCap: 'round'
                    },
                    colors: ["#10b981"],
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shade: "light",
                            type: "vertical",
                            shadeIntensity: 0.5,
                            gradientToColors: ["#a3e635"],
                            opacityFrom: 0.45,
                            opacityTo: 0.05,
                            stops: [0, 95, 100]
                        }
                    },
                    grid: {
                        show: true,
                        borderColor: "rgba(15, 23, 42, 0.08)",
                        strokeDashArray: 4,
                        padding: {
                            top: -15,
                            bottom: -10,
                            left: 15,
                            right: 10
                        }
                    },
                    xaxis: {
                        categories: labelsData,
                        labels: {
                            offsetX: 0,
                            style: {
                                colors: "#64748b",
                                fontSize: '12px',
                                fontFamily: 'Inter, sans-serif'
                            }
                        },
                        axisBorder: {
                            show: false
                        },
                        axisTicks: {
                            show: false
                        },
                        lines: {
                            show: false
                        }
                    },
                    yaxis: {
                        labels: {
                            offsetX: 7,
                            formatter: function(val) {
                                return Math.round(val);
                            },
                            style: {
                                fontSize: '12px',
                                fontFamily: 'Inter, sans-serif',
                                colors: "#64748b"
                            }
                        },
                        min: 0,
                        max: yMax,
                        tickAmount: 5
                    }
                };

                this.chartByOrder = new ApexCharts(this.$refs.chartByOrder, options);
                this.chartByOrder.render();
            }
        }));

        Alpine.data('paymentList', () => ({
            initialized: false,
            items: [],

            formatRupiah(value) {
                if (value === null || value === undefined) return 'Rp 0';

                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(value);
            },

            async loadData() {
                try {
                    const response = await fetch(@json(route('dashboard.listPayment')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document
                                .querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify({}) // wajib untuk POST
                    });

                    if (!response.ok) {
                        throw new Error('Gagal mengambil data');
                    }

                    return await response.json();
                } catch (error) {
                    console.error(error);
                    return [];
                }
            },

            async init() {
                if (this.initialized) return;
                this.initialized = true;

                this.items = await this.loadData();
            }
        }));

        Alpine.data('demographyList', () => ({
            initialized: false,
            items: [],

            async loadData() {
                try {
                    const response = await fetch(@json(route('dashboard.listDemography')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document
                                .querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        },
                        body: JSON.stringify({}) // wajib untuk POST
                    });

                    if (!response.ok) {
                        throw new Error('Gagal mengambil data');
                    }

                    return await response.json();
                } catch (error) {
                    console.error(error);
                    return [];
                }
            },

            async init() {
                if (this.initialized) return;
                this.initialized = true;

                this.items = await this.loadData();
            }
        }));

        Alpine.data("attandenceData", () => ({
            table: null,

            init() {
                if ($.fn.dataTable.isDataTable("#datatable")) {
                    this.table = $("#datatable").DataTable();
                    return;
                }

                this.table = $("#datatable").DataTable({
                    processing: true,
                    serverSide: true,
                    scrollX: true,
                    scrollY: "400px",
                    scrollCollapse: true,
                    deferRender: true,

                    ajax: {
                        url: @json(route('profile.listAttandence')),
                        type: "GET",
                        error: function(xhr) {
                            alert(
                                xhr.responseJSON?.message ||
                                "Failed to fetch data from server."
                            );
                        },
                    },

                    order: [],
                    columns: [{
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
                    ],
                    columnDefs: [{
                            targets: [0, 4, 5, 6],
                            className: "text-center",
                        },
                        {
                            orderable: false,
                            targets: [],
                        },
                        {
                            searchable: false,
                            targets: [0],
                        },
                    ],
                    language: {
                        emptyTable: "<div style='height:300px; display:flex; align-items:center; justify-content:center;'>No data available</div>",
                    },
                    initComplete: function() {
                        $(".dataTables_scrollBody").css("min-height", "400px");
                    },
                });
            },
        }));
    })
</script>
