$(document).ready(function () {
    if ($("#dashboard_date_filter").length == 1) {
        dateRangeSettings.startDate = moment();
        dateRangeSettings.endDate = moment();
        $("#dashboard_date_filter").daterangepicker(
            dateRangeSettings,
            function (start, end) {
                $("#dashboard_date_filter span").html(
                    start.format(moment_date_format) +
                        " ~ " +
                        end.format(moment_date_format)
                );
                update_statistics(
                    start.format("YYYY-MM-DD"),
                    end.format("YYYY-MM-DD")
                );
                if (
                    window.quotation_datatable &&
                    $("#dashboard_location").length
                ) {
                    quotation_datatable.ajax.reload();
                }
            }
        );

        update_statistics(
            moment().format("YYYY-MM-DD"),
            moment().format("YYYY-MM-DD")
        );
    }

    // Configurar daterangepicker para el gráfico de análisis de ventas
    if ($("#chartPeriodFilter").length == 1) {
        // Configuración personalizada para el gráfico con opciones predefinidas
        var chartDateRangeSettings = {
            startDate: moment(),
            endDate: moment(),
            ranges: {
                Hoy: [moment(), moment()],
                Ayer: [
                    moment().subtract(1, "days"),
                    moment().subtract(1, "days"),
                ],
                "Los últimos 7 días": [moment().subtract(6, "days"), moment()],
                "Últimos 30 días": [moment().subtract(29, "days"), moment()],
                "Este mes": [
                    moment().startOf("month"),
                    moment().endOf("month"),
                ],
                "El mes pasado": [
                    moment().subtract(1, "month").startOf("month"),
                    moment().subtract(1, "month").endOf("month"),
                ],
                "Este mes el año pasado": [
                    moment().subtract(1, "year").startOf("month"),
                    moment().subtract(1, "year").endOf("month"),
                ],
                "Este año": [moment().startOf("year"), moment().endOf("year")],
                "El año pasado": [
                    moment().subtract(1, "year").startOf("year"),
                    moment().subtract(1, "year").endOf("year"),
                ],
            },
            locale: {
                format: moment_date_format,
                separator: " ~ ",
                applyLabel: "Aplicar",
                cancelLabel: "Cancelar",
                fromLabel: "Desde",
                toLabel: "Hasta",
                customRangeLabel: "Rango personalizado",
                weekLabel: "S",
                daysOfWeek: moment.weekdaysMin(),
                monthNames: moment.monthsShort(),
                firstDay: moment.localeData().firstDayOfWeek(),
            },
        };

        $("#chartPeriodFilter").daterangepicker(
            chartDateRangeSettings,
            function (start, end) {
                $("#chartPeriodFilter span").html(
                    start.format(moment_date_format) +
                        " ~ " +
                        end.format(moment_date_format)
                );

                // Determinar si es un rango predefinido o personalizado
                var isCustomRange = true;
                var period = "custom";

                // Verificar si coincide con algún rango predefinido
                for (var range in chartDateRangeSettings.ranges) {
                    var rangeStart = chartDateRangeSettings.ranges[range][0];
                    var rangeEnd = chartDateRangeSettings.ranges[range][1];
                    if (
                        start.isSame(rangeStart, "day") &&
                        end.isSame(rangeEnd, "day")
                    ) {
                        isCustomRange = false;
                        period = range
                            .toLowerCase()
                            .replace(/\s+/g, "_")
                            .replace(/[áéíóú]/g, function (match) {
                                return {
                                    á: "a",
                                    é: "e",
                                    í: "i",
                                    ó: "o",
                                    ú: "u",
                                }[match];
                            });
                        break;
                    }
                }

                if (isCustomRange) {
                    // Actualizar gráficos con el nuevo rango de fechas personalizado
                    loadRealChartData(
                        "custom",
                        start.format("YYYY-MM-DD"),
                        end.format("YYYY-MM-DD")
                    );
                } else {
                    // Actualizar gráficos con período predefinido
                    loadRealChartData(period);
                }
            }
        );
    }

    $("#dashboard_location").change(function (e) {
        var start = $("#dashboard_date_filter")
            .data("daterangepicker")
            .startDate.format("YYYY-MM-DD");

        var end = $("#dashboard_date_filter")
            .data("daterangepicker")
            .endDate.format("YYYY-MM-DD");

        update_statistics(start, end);
    });

    var home_dt_dom = '<"d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2"Bl>r<"dashboard-table-scroll"t><"d-flex flex-wrap align-items-center justify-content-between px-2 py-2 mt-1 border-top"<"small text-muted"i><"pt-1"p>>';

    // Keep the shared export controls, excluding payment action links from files.
    function paymentExportButtons() {
        return $.fn.dataTable.defaults.buttons.map(function (button) {
            return button.exportOptions
                ? $.extend(true, {}, button, { exportOptions: { columns: ":visible:not(.payment-action)" } })
                : button;
        });
    }

    // Stock alert datatables
    init_when_visible("#stock_alert_table", function () {
    $("#stock_alert_table").DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        autoWidth: false,
        fixedHeader: false,
        dom: home_dt_dom,
        ajax: "/home/product-stock-alert",
        fnDrawCallback: function (oSettings) {
            __currency_convert_recursively($("#stock_alert_table"));
        },
    });
    });
    //payment dues datatables
    init_when_visible("#purchase_payment_dues_table", function () {
    $("#purchase_payment_dues_table").DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        autoWidth: false,
        fixedHeader: false,
        dom: home_dt_dom,
        buttons: paymentExportButtons(),
        ajax: "/home/purchase-payment-dues",
        fnDrawCallback: function (oSettings) {
            __currency_convert_recursively($("#purchase_payment_dues_table"));
        },
    });
    });

    //Sales dues datatables
    init_when_visible("#sales_payment_dues_table", function () {
    $("#sales_payment_dues_table").DataTable({
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        autoWidth: false,
        fixedHeader: false,
        dom: home_dt_dom,
        buttons: paymentExportButtons(),
        ajax: "/home/sales-payment-dues",
        fnDrawCallback: function (oSettings) {
            __currency_convert_recursively($("#sales_payment_dues_table"));
        },
    });
    });

    //Stock expiry report table
    init_when_visible("#stock_expiry_alert_table", function () {
    stock_expiry_alert_table = $("#stock_expiry_alert_table").DataTable({
        processing: true,
        serverSide: true,
        searching: false,
        autoWidth: false,
        fixedHeader: false,
        dom: home_dt_dom,
        ajax: {
            url: "/reports/stock-expiry",
            data: function (d) {
                d.exp_date_filter = $("#stock_expiry_alert_days").val();
            },
        },
        order: [[3, "asc"]],
        columns: [
            { data: "product", name: "p.name" },
            { data: "location", name: "l.name" },
            { data: "stock_left", name: "stock_left" },
            { data: "exp_date", name: "exp_date" },
        ],
        fnDrawCallback: function (oSettings) {
            __show_date_diff_for_human($("#stock_expiry_alert_table"));
            __currency_convert_recursively($("#stock_expiry_alert_table"));
        },
    });
    });

    init_when_visible("#quotation_table", function () {
        window.quotation_datatable = $("#quotation_table").DataTable({
            processing: true,
            serverSide: true,
            aaSorting: [[0, "desc"]],
            ajax: {
                url: base_path + "/sells/draft-dt?is_quotation=1",
                data: function (d) {
                    if ($("#dashboard_location").length > 0) {
                        d.location_id = $("#dashboard_location").val();
                    }
                },
            },
            columnDefs: [
                {
                    targets: 4,
                    orderable: false,
                    searchable: false,
                },
            ],
            columns: [
                { data: "transaction_date", name: "transaction_date" },
                { data: "invoice_no", name: "invoice_no" },
                { data: "name", name: "contacts.name" },
                { data: "business_location", name: "bl.name" },
                { data: "action", name: "action" },
            ],
        });
    });
});

function update_statistics(start, end) {
    var location_id = "";
    if ($("#dashboard_location").length > 0) {
        location_id = $("#dashboard_location").val();
    }
    var data = { start: start, end: end, location_id: location_id };
    //get purchase details
    var loader = '<i class="fas fa-sync fa-spin fa-fw margin-bottom"></i>';
    $(".total_purchase").html(loader);
    $(".purchase_due").html(loader);
    $(".total_sell").html(loader);
    $(".invoice_due").html(loader);
    $(".total_expense").html(loader);

    $("#customersMetric, #productsMetric, #growthMetric, #marginMetric").html(loader);

    $.ajax({
        method: "get",
        url: "/home/get-totals",
        dataType: "json",
        data: data,
        success: function (data) {
            //purchase details
            $(".total_purchase").html(
                __currency_trans_from_en(data.total_purchase, true)
            );
            $(".purchase_due").html(
                __currency_trans_from_en(data.purchase_due, true)
            );

            //sell details
            $(".total_sell").html(
                __currency_trans_from_en(data.total_sell, true)
            );
            $(".invoice_due").html(
                __currency_trans_from_en(data.invoice_due, true)
            );
            //expense details
            $(".total_expense").html(
                __currency_trans_from_en(data.total_expense, true)
            );

            // Clientes activos y productos vendidos llegan en esta misma respuesta.
            if (typeof window.updateAnalyticsMetrics === "function") {
                window.updateAnalyticsMetrics(data);
            }
        },
        error: function () {
            updateAnalyticsMetricsDefault();
        },
    });
}

// Iniciar como máximo una tabla o un gráfico por fotograma.
const queueDashboardRender = (function () {
    const queue = [];
    function drawNext() {
        try {
            queue[0]();
        } finally {
            queue.shift();
            if (queue.length) requestAnimationFrame(drawNext);
        }
    }
    return function (draw) {
        queue.push(draw);
        if (queue.length === 1) requestAnimationFrame(drawNext);
    };
})();

// Durante la transición del menú lateral, medir solo al estabilizarse el ancho.
function observeDashboardChart(Highcharts, chart) {
    let timer;
    const observer = new ResizeObserver(function ([entry]) {
        clearTimeout(timer);
        const width = Math.round(entry.contentRect.width);
        if (!width || width === chart.chartWidth) return;
        timer = setTimeout(function () {
            chart.reflow();
        }, 120);
    });
    observer.observe(chart.renderTo);
    Highcharts.addEvent(chart, "destroy", function () {
        clearTimeout(timer);
        observer.disconnect();
    });
}

// Iniciar cada tabla o gráfico cuando esté cerca de la pantalla.
function init_when_visible(selector, init) {
    var element = document.querySelector(selector);
    if (!element) {
        return;
    }
    if (!("IntersectionObserver" in window)) {
        queueDashboardRender(init);
        return;
    }
    var observer = new IntersectionObserver(
        function (entries) {
            var visible = entries.some(function (entry) {
                return entry.isIntersecting;
            });
            if (visible) {
                observer.disconnect();
                queueDashboardRender(init);
            }
        },
        { rootMargin: "200px" }
    );
    observer.observe(element);
}

// Función para usar valores por defecto cuando fallan las APIs
function updateAnalyticsMetricsDefault() {
    $("#growthMetric").html("0%");
    $("#marginMetric").html("0%");
    $("#customersMetric").html("0");
    $("#productsMetric").html("0");
}
