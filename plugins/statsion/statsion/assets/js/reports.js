/**
 * نظام التقارير - Statsion
 * يشمل: المبيعات + التكلفة + الربح + الفوائض + الرواتب + المشتريات + المخزون
 */

$(document).ready(function () {

    'use strict';

    window.reports = {

        chartInstance: null,
        currentData: null,
        notificationTimeout: null,

        // ============================================================
        //  التهيئة
        // ============================================================
        init: function () {
            this.bindEvents();
            this.toggleControls($('#reportType').val() || 'monthly');
            this.generateReport();
        },

        // ============================================================
        //  ربط الأحداث
        // ============================================================
        bindEvents: function () {

            $('#reportType').on('change', function () {
                reports.toggleControls($(this).val());
            });

            $('#generateReportBtn').on('click', function () {
                reports.generateReport();
            });

            $('#reportType, #reportDate, #reportMonth, #reportYear, #startDate, #endDate, #productFilter')
                .on('keypress', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        $('#generateReportBtn').click();
                    }
                });

            $('#printModal').on('click', function (e) {
                if (e.target === this) reports.closePrint();
            });

            $(document).on('keydown', function (e) {
                if (e.key === 'Escape' && $('#printModal').hasClass('active')) {
                    reports.closePrint();
                }
            });
        },

        // ============================================================
        //  تبديل عناصر التحكم
        // ============================================================
        toggleControls: function (type) {
            $('#dateControl, #monthControl, #yearControl, #customDateControl').hide();

            switch (type) {
                case 'daily':   $('#dateControl').show();       break;
                case 'monthly': $('#monthControl').show();      break;
                case 'yearly':  $('#yearControl').show();       break;
                case 'custom':  $('#customDateControl').show(); break;
            }

            if (type === 'monthly' || type === 'yearly') {
                $('#expensesSection').show();
            } else {
                $('#expensesSection').hide();
            }
        },

        // ============================================================
        //  إنشاء التقرير
        // ============================================================
        generateReport: function () {
            var type = $('#reportType').val();
            var data = {
                type: type,
                product_id: $('#productFilter').val()
            };

            switch (type) {
                case 'daily':   data.date       = $('#reportDate').val();  break;
                case 'monthly': data.month      = $('#reportMonth').val(); break;
                case 'yearly':  data.year       = $('#reportYear').val();  break;
                case 'custom':  data.start_date = $('#startDate').val();
                                data.end_date   = $('#endDate').val();    break;
            }

            var btn = $('#generateReportBtn');
            btn.html('<i class="icon icon-spinner icon-pulse"></i> جاري التحميل...').prop('disabled', true);

            $.request('onGetSalesReport', {
                data: data,
                success: function (response) {
                    if (response && response.success) {
                        reports.renderReport(response.data);
                        reports.currentData = response.data;
                    } else {
                        reports.showError((response && response.message) || 'حدث خطأ في تحميل التقرير');
                    }
                },
                error: function (xhr) {
                    var msg = 'حدث خطأ في الاتصال بالخادم';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    reports.showError(msg);
                },
                complete: function () {
                    btn.html('<i class="icon icon-bolt"></i> تحديث').prop('disabled', false);
                }
            });
        },

        // ============================================================
        //  عرض التقرير
        // ============================================================
        renderReport: function (data) {

            // ---------- KPIs المبيعات ----------
            $('#totalSales').text(data.summary.total_sales);
            $('#totalQuantity').text(data.summary.total_quantity);
            $('#totalTransactions').text(data.summary.total_transactions);
            $('#averageSale').text(data.summary.average_sale);

            // ---------- KPIs الربح ----------
            $('#totalCost').text(data.summary.total_cost);
            $('#totalProfit').text(data.summary.total_profit);
            $('#profitMargin').text(data.summary.profit_margin + '%');

            // ---------- KPI المصروفات ----------
            if (data.summary) {
                $('#totalSalaries').text(data.summary.total_salaries || '0.00');
                $('#totalPurchases').text(data.summary.total_purchases || '0.00');
                $('#totalExpenses').text(data.summary.total_expenses || '0.00');
                $('#netProfitAfterExpenses').text(data.summary.net_profit_after_expenses || '0.00');

                var showExpenses = data.expenses && data.expenses.show;
                $('#expensesSection').toggle(!!showExpenses);
            }

            // ---------- حسب النوع ----------
            if (data.by_type) {
                $('#inputCount').text(data.by_type.input.count);
                $('#inputQt').text(data.by_type.input.qt);
                $('#inputTotal').text(parseFloat(data.by_type.input.total || 0).toFixed(2));
                $('#inputProfit').text(parseFloat(data.by_type.input.profit || 0).toFixed(2));

                $('#surplusCount').text(data.by_type.surplus.count);
                $('#surplusQt').text(data.by_type.surplus.qt);
                $('#surplusTotal').text(parseFloat(data.by_type.surplus.total || 0).toFixed(2));
                $('#surplusProfit').text(parseFloat(data.by_type.surplus.profit || 0).toFixed(2));
            }

            // ---------- عدد السجلات ----------
            $('#recordCount').text(data.points.length + ' سجل');

            // ---------- الجدول ----------
            this.renderTable(data.points);

            // ---------- الرسم البياني ----------
            this.renderChart(data.chart);

            // ---------- تحليل المنتجات ----------
            this.renderProductAnalysis(data.product_data);
            $('#productAnalysis').toggle(data.product_data && data.product_data.length > 0);

            // ---------- المخزون ----------
            this.renderInventory(data.inventory);
        },

        // ============================================================
        //  الجدول
        // ============================================================
        renderTable: function (points) {
            var tbody = $('#tableBody');

            if (!points || points.length === 0) {
                tbody.html('<tr><td colspan="9" class="rpt-empty">لا توجد بيانات</td></tr>');
                return;
            }

            var html = '';
            $.each(points, function (index, point) {
                var badge = point.type === 'surplus' ? 'rpt-badge-surplus' : 'rpt-badge-input';
                var profitClass = parseFloat(point.profit_raw) >= 0 ? 'rpt-profit-pos' : 'rpt-profit-neg';

                html +=
                    '<tr>' +
                        '<td>' + (index + 1) + '</td>' +
                        '<td><span class="rpt-badge ' + badge + '">' + reports.escapeHtml(point.type_label) + '</span></td>' +
                        '<td>' + reports.escapeHtml(point.item_name) + '</td>' +
                        '<td>' + reports.escapeHtml(point.product_name) + '</td>' +
                        '<td>' + point.qt + '</td>' +
                        '<td>' + point.price + ' <small style="color:#667085;">' + reports.escapeHtml(point.currency_label) + '</small></td>' +
                        '<td>' + point.cost + '</td>' +
                        '<td class="' + profitClass + '"><strong>' + point.profit + '</strong></td>' +
                        '<td>' + reports.escapeHtml(point.created_at) + '</td>' +
                    '</tr>';
            });

            tbody.html(html);
        },

        // ============================================================
        //  المخزون المتبقي (مدخلات + فوائض)
        // ============================================================
        renderInventory: function (inventory) {
            if (!inventory) {
                $('#inventorySection').hide();
                return;
            }

            $('#inventorySection').show();
            $('#inventoryCount').text((inventory.items_count || 0) + ' عنصر');

            $('#invTotalRemaining').text(inventory.total_remaining || '0.00');
            $('#invValueSell').text(inventory.total_value_sell || '0.00');
            $('#invValueCost').text(inventory.total_value_cost || '0.00');
            $('#invPotentialProfit').text(inventory.potential_profit || '0.00');

            // ملخص حسب المصدر
            if (inventory.by_source) {
                var src = inventory.by_source;

                $('#invInputCount').text(src.input.count || 0);
                $('#invInputRemaining').text(src.input.remaining || '0.00');
                $('#invInputValueSell').text(src.input.value_sell || '0.00');

                $('#invSurplusCount').text(src.surplus.count || 0);
                $('#invSurplusRemaining').text(src.surplus.remaining || '0.00');
                $('#invSurplusValueSell').text(src.surplus.value_sell || '0.00');
            }

            var tbody = $('#inventoryBody');

            if (!inventory.rows || inventory.rows.length === 0) {
                tbody.html('<tr><td colspan="10" class="rpt-empty">لا توجد كميات متبقية</td></tr>');
                return;
            }

            var html = '';
            $.each(inventory.rows, function (index, row) {
                var badge = row.source === 'surplus'
                    ? '<span class="rpt-badge rpt-badge-surplus">فائض</span>'
                    : '<span class="rpt-badge rpt-badge-input">مدخل</span>';

                html +=
                    '<tr>' +
                        '<td>' + (index + 1) + '</td>' +
                        '<td>' + badge + '</td>' +
                        '<td>' + reports.escapeHtml(row.product_name) + '</td>' +
                        '<td>' + reports.escapeHtml(row.tank_name) + '</td>' +
                        '<td>' + (row.tank_capacity || 0) + '</td>' +
                        '<td><strong>' + row.remaining + '</strong></td>' +
                        '<td>' + row.selling_price + '</td>' +
                        '<td>' + row.buying_price + '</td>' +
                        '<td style="color:#059669;"><strong>' + row.value_sell + '</strong></td>' +
                        '<td style="color:#b45309;">' + row.value_cost + '</td>' +
                    '</tr>';
            });

            tbody.html(html);
        },

        // ============================================================
        //  الرسم البياني
        // ============================================================
        renderChart: function (chartData) {
            var canvas = document.getElementById('salesChart');
            if (!canvas) return;

            if (typeof Chart === 'undefined') {
                $(canvas).replaceWith(
                    '<div style="text-align:center;padding:40px;color:#667085;">' +
                        '<i class="icon icon-chart-line icon-3x" style="opacity:.3;"></i>' +
                        '<p style="margin-top:8px;">تعذر تحميل مكتبة الرسم البياني</p>' +
                    '</div>'
                );
                return;
            }

            var ctx = canvas.getContext('2d');

            if (this.chartInstance) {
                this.chartInstance.destroy();
                this.chartInstance = null;
            }

            if (!chartData || !chartData.labels || chartData.labels.length === 0) {
                this.chartInstance = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: ['لا توجد بيانات'],
                        datasets: [{
                            data: [0],
                            backgroundColor: '#e8ecf1',
                            borderColor: '#d0d5dd',
                            borderWidth: 1,
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, grid: { color: '#f3f5f8' } },
                            x: { grid: { display: false } }
                        }
                    }
                });
                return;
            }

            var colors = ['#6366f1', '#8b5cf6', '#ec4899', '#f59e0b',
                          '#10b981', '#3b82f6', '#ef4444', '#14b8a6'];

            var bgColors = chartData.labels.map(function (_, i) {
                return colors[i % colors.length];
            });

            this.chartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [{
                        label: 'المبيعات',
                        data: chartData.values,
                        backgroundColor: bgColors,
                        borderRadius: 8,
                        borderSkipped: false,
                        barPercentage: 0.7,
                        categoryPercentage: 0.8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 600, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#101828',
                            padding: 12,
                            cornerRadius: 8,
                            titleFont: { size: 13, weight: '600' },
                            bodyFont: { size: 13 },
                            callbacks: {
                                label: function (context) {
                                    return 'المبيعات: ' + parseFloat(context.parsed.y).toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f3f5f8', drawBorder: false },
                            ticks: {
                                color: '#667085',
                                font: { size: 11 },
                                callback: function (value) { return parseFloat(value).toFixed(0); }
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#667085', font: { size: 11 } }
                        }
                    }
                }
            });
        },

        // ============================================================
        //  تحليل المنتجات
        // ============================================================
        renderProductAnalysis: function (productData) {
            var body = $('#analysisBody');

            if (!productData || productData.length === 0) {
                body.html('<p style="text-align:center;color:#667085;padding:20px;">لا توجد بيانات كافية لتحليل المنتجات</p>');
                return;
            }

            productData.sort(function (a, b) { return b.total - a.total; });

            var html = '';
            $.each(productData, function (index, product) {
                html +=
                    '<div class="rpt-analysis-item">' +
                        '<div class="name">' + reports.escapeHtml(product.name) + '</div>' +
                        '<div class="row"><span>الكمية</span><strong>' + product.quantity + '</strong></div>' +
                        '<div class="row"><span>المبيعات</span><strong>' + parseFloat(product.total).toFixed(2) + '</strong></div>' +
                        '<div class="row"><span>الربح</span><strong style="color:#059669;">' + parseFloat(product.profit || 0).toFixed(2) + '</strong></div>' +
                        '<div class="row"><span>العمليات</span><strong>' + product.transactions + '</strong></div>' +
                    '</div>';
            });

            body.html(html);
        },

        // ============================================================
        //  الطباعة
        // ============================================================
        printReport: function () {
            var data = this.currentData;

            if (!data || !data.points || data.points.length === 0) {
                this.showError('لا توجد بيانات للطباعة');
                return;
            }

            var now = new Date().toLocaleString('ar-EG');
            var typeLabel = this.getTypeLabel();

            var html =
                '<div class="rpt-doc">' +

                    // ----- رأس -----
                    '<div class="rpt-doc-head">' +
                        '<div class="rpt-doc-brand">' +
                            '<div class="rpt-doc-logo"><i class="icon icon-gas-pump"></i></div>' +
                            '<div>' +
                                '<h2>الكازية</h2>' +
                                '<p>نظام إدارة المبيعات</p>' +
                            '</div>' +
                        '</div>' +
                        '<div class="rpt-doc-head-right">' +
                            '<h3>تقرير المبيعات والأرباح</h3>' +
                            '<p>' + reports.escapeHtml(typeLabel) + '</p>' +
                            '<p>' + reports.escapeHtml(now) + '</p>' +
                        '</div>' +
                    '</div>' +

                    // ----- ملخص المبيعات -----
                    '<div class="rpt-doc-summary">' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">إجمالي المبيعات</div><div class="val">' + data.summary.total_sales + '</div></div>' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">إجمالي الكمية</div><div class="val">' + data.summary.total_quantity + '</div></div>' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">عدد العمليات</div><div class="val">' + data.summary.total_transactions + '</div></div>' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">متوسط البيع</div><div class="val">' + data.summary.average_sale + '</div></div>' +
                    '</div>' +

                    // ----- ملخص الربح -----
                    '<div class="rpt-doc-summary rpt-doc-summary-profit">' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">التكلفة الإجمالية</div><div class="val val-rose">' + data.summary.total_cost + '</div></div>' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">صافي الربح</div><div class="val val-emerald">' + data.summary.total_profit + '</div></div>' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">هامش الربح</div><div class="val val-violet">' + data.summary.profit_margin + '%</div></div>' +
                    '</div>';

            // ----- المصروفات (شهري/سنوي فقط) -----
            if (data.expenses && data.expenses.show) {
                html +=
                    '<div class="rpt-doc-summary rpt-doc-summary-expenses">' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">الرواتب المصروفة</div><div class="val">' + data.summary.total_salaries + '</div></div>' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">المشتريات</div><div class="val">' + data.summary.total_purchases + '</div></div>' +
                        '<div class="rpt-doc-summary-item"><div class="lbl">إجمالي المصروفات</div><div class="val">' + data.summary.total_expenses + '</div></div>' +
                        '<div class="rpt-doc-summary-item rpt-doc-net"><div class="lbl">صافي الربح النهائي</div><div class="val val-emerald">' + data.summary.net_profit_after_expenses + '</div></div>' +
                    '</div>';
            }

            // ----- تفصيل حسب النوع -----
            html +=
                    '<div class="rpt-doc-types">' +
                        '<div class="rpt-doc-type rpt-doc-type-input">' +
                            '<div class="type-title"><i class="icon icon-database"></i> مبيعات من المدخلات</div>' +
                            '<div class="type-values">' +
                                '<span>عمليات: <strong>' + data.by_type.input.count + '</strong></span>' +
                                '<span>كمية: <strong>' + data.by_type.input.qt + '</strong></span>' +
                                '<span>مبيعات: <strong>' + data.by_type.input.total + '</strong></span>' +
                                '<span>تكلفة: <strong>' + data.by_type.input.cost + '</strong></span>' +
                                '<span>ربح: <strong style="color:#059669;">' + data.by_type.input.profit + '</strong></span>' +
                            '</div>' +
                        '</div>' +
                        '<div class="rpt-doc-type rpt-doc-type-surplus">' +
                            '<div class="type-title"><i class="icon icon-exchange-alt"></i> مبيعات من الفوائض</div>' +
                            '<div class="type-values">' +
                                '<span>عمليات: <strong>' + data.by_type.surplus.count + '</strong></span>' +
                                '<span>كمية: <strong>' + data.by_type.surplus.qt + '</strong></span>' +
                                '<span>مبيعات: <strong>' + data.by_type.surplus.total + '</strong></span>' +
                                '<span>تكلفة: <strong>' + data.by_type.surplus.cost + '</strong></span>' +
                                '<span>ربح: <strong style="color:#059669;">' + data.by_type.surplus.profit + '</strong></span>' +
                            '</div>' +
                        '</div>' +
                    '</div>';

            // ----- المخزون المتبقي -----
            if (data.inventory && data.inventory.rows && data.inventory.rows.length > 0) {
                html +=
                    '<div class="rpt-doc-section">' +
                        '<h4>المخزون المتبقي وقيمته</h4>' +
                        '<div class="rpt-doc-summary">' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">إجمالي الكمية</div><div class="val">' + data.inventory.total_remaining + '</div></div>' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">قيمة البيع</div><div class="val val-emerald">' + data.inventory.total_value_sell + '</div></div>' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">قيمة التكلفة</div><div class="val">' + data.inventory.total_value_cost + '</div></div>' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">الربح المحتمل</div><div class="val val-violet">' + data.inventory.potential_profit + '</div></div>' +
                        '</div>';

                // ملخص حسب المصدر
                if (data.inventory.by_source) {
                    var src = data.inventory.by_source;
                    html +=
                        '<div class="rpt-doc-summary rpt-doc-summary-sources">' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">المدخلات (عدد)</div><div class="val">' + src.input.count + '</div></div>' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">المدخلات (كمية)</div><div class="val">' + src.input.remaining + '</div></div>' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">الفوائض (عدد)</div><div class="val">' + src.surplus.count + '</div></div>' +
                            '<div class="rpt-doc-summary-item"><div class="lbl">الفوائض (كمية)</div><div class="val">' + src.surplus.remaining + '</div></div>' +
                        '</div>';
                }

                html +=
                        '<table class="rpt-doc-table">' +
                            '<thead><tr>' +
                                '<th>#</th><th>المصدر</th><th>المنتج</th><th>الخزان</th><th>السعة</th><th>الكمية</th>' +
                                '<th>سعر البيع</th><th>سعر التكلفة</th><th>قيمة البيع</th><th>قيمة التكلفة</th>' +
                            '</tr></thead><tbody>';

                $.each(data.inventory.rows, function (i, row) {
                    html +=
                        '<tr>' +
                            '<td>' + (i + 1) + '</td>' +
                            '<td>' + reports.escapeHtml(row.source_label) + '</td>' +
                            '<td>' + reports.escapeHtml(row.product_name) + '</td>' +
                            '<td>' + reports.escapeHtml(row.tank_name) + '</td>' +
                            '<td>' + (row.tank_capacity || 0) + '</td>' +
                            '<td>' + row.remaining + '</td>' +
                            '<td>' + row.selling_price + '</td>' +
                            '<td>' + row.buying_price + '</td>' +
                            '<td>' + row.value_sell + '</td>' +
                            '<td>' + row.value_cost + '</td>' +
                        '</tr>';
                });

                html += '</tbody></table></div>';
            }

            // ----- الجدول -----
            html +=
                    '<table class="rpt-doc-table">' +
                        '<thead>' +
                            '<tr>' +
                                '<th>#</th>' +
                                '<th>النوع</th>' +
                                '<th>العنصر</th>' +
                                '<th>المنتج</th>' +
                                '<th>الكمية</th>' +
                                '<th>السعر</th>' +
                                '<th>التكلفة</th>' +
                                '<th>الربح</th>' +
                                '<th>التاريخ</th>' +
                            '</tr>' +
                        '</thead>' +
                        '<tbody>';

            $.each(data.points, function (i, p) {
                html +=
                    '<tr>' +
                        '<td>' + (i + 1) + '</td>' +
                        '<td>' + reports.escapeHtml(p.type_label) + '</td>' +
                        '<td>' + reports.escapeHtml(p.item_name) + '</td>' +
                        '<td>' + reports.escapeHtml(p.product_name) + '</td>' +
                        '<td>' + p.qt + '</td>' +
                        '<td>' + p.price + ' ' + reports.escapeHtml(p.currency_label) + '</td>' +
                        '<td>' + p.cost + '</td>' +
                        '<td>' + p.profit + '</td>' +
                        '<td>' + reports.escapeHtml(p.created_at) + '</td>' +
                    '</tr>';
            });

            html +=
                        '</tbody>' +
                    '</table>' +

                    '<div class="rpt-doc-foot">' +
                        '<span>تم إنشاء التقرير بواسطة نظام Statsion</span>' +
                        '<span>' + data.points.length + ' عملية</span>' +
                    '</div>' +

                '</div>';

            $('#printBody').html(html);
            $('#printModal').addClass('active');
            $('body').css('overflow', 'hidden');
        },

        // ============================================================
        //  نص نوع التقرير
        // ============================================================
        getTypeLabel: function () {
            var type = $('#reportType').val();
            var labels = {
                'daily':   'تقرير يومي - ' + ($('#reportDate').val() || ''),
                'monthly': 'تقرير شهري - ' + ($('#reportMonth').val() || ''),
                'yearly':  'تقرير سنوي - ' + ($('#reportYear').val() || ''),
                'custom':  'من ' + ($('#startDate').val() || '') + ' إلى ' + ($('#endDate').val() || '')
            };
            return labels[type] || 'تقرير';
        },

        // ============================================================
        //  إغلاق الطباعة
        // ============================================================
        closePrint: function () {
            $('#printModal').removeClass('active');
            $('body').css('overflow', '');
        },

        // ============================================================
        //  تصدير CSV
        // ============================================================
        exportExcel: function () {
            var data = this.currentData;

            if (!data || !data.points || data.points.length === 0) {
                this.showError('لا توجد بيانات للتصدير');
                return;
            }

            var btn = $('.rpt-btn-accent');
            var originalText = btn.html();
            btn.html('<i class="icon icon-spinner icon-pulse"></i> جاري التصدير...').prop('disabled', true);

            $.request('onExportExcel', {
                data: { points: data.points },
                success: function (response) {
                    if (response && response.success) {
                        try {
                            var BOM = '\uFEFF';
                            var content = BOM + atob(response.content);
                            var blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
                            var url = URL.createObjectURL(blob);

                            var link = document.createElement('a');
                            link.href = url;
                            link.download = response.filename;
                            document.body.appendChild(link);
                            link.click();
                            document.body.removeChild(link);

                            setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
                            reports.showSuccess('✅ تم تصدير التقرير بنجاح');
                        } catch (e) {
                            reports.showError('حدث خطأ أثناء إنشاء الملف');
                        }
                    } else {
                        reports.showError((response && response.message) || 'حدث خطأ في التصدير');
                    }
                },
                error: function () {
                    reports.showError('حدث خطأ في الاتصال بالخادم');
                },
                complete: function () {
                    btn.html(originalText).prop('disabled', false);
                }
            });
        },

        // ============================================================
        //  مساعدات
        // ============================================================
        escapeHtml: function (str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        },

        showSuccess: function (message) { this.showNotification(message, 'success'); },
        showError:   function (message) { this.showNotification(message, 'error'); },

        showNotification: function (message, type) {
            var id = 'rpt-notification';
            var el = $('#' + id);

            if (el.length === 0) {
                $('body').append('<div id="' + id + '"></div>');
                el = $('#' + id);
            }

            var themes = {
                success: { bg: '#ecfdf5', color: '#065f46', border: '#a7f3d0', icon: 'icon-check-circle' },
                error:   { bg: '#fef2f2', color: '#991b1b', border: '#fecaca', icon: 'icon-exclamation-circle' }
            };
            var t = themes[type] || themes.success;

            el.css({
                'position': 'fixed',
                'top': '20px',
                'right': '20px',
                'max-width': 'calc(100% - 40px)',
                'min-width': '260px',
                'padding': '14px 18px',
                'background': t.bg,
                'color': t.color,
                'border': '1px solid ' + t.border,
                'border-radius': '12px',
                'box-shadow': '0 12px 32px rgba(16,24,40,.15)',
                'z-index': '999999',
                'font-weight': '600',
                'font-size': '14px',
                'display': 'flex',
                'align-items': 'center',
                'gap': '10px',
                'opacity': 0
            })
            .html('<i class="icon ' + t.icon + '" style="font-size:18px;"></i><span>' + this.escapeHtml(message) + '</span>')
            .animate({ opacity: 1, top: '24px' }, 250);

            clearTimeout(this.notificationTimeout);
            this.notificationTimeout = setTimeout(function () {
                el.animate({ opacity: 0, top: '16px' }, 250, function () { el.hide(); });
            }, 3500);
        }
    };

    reports.init();
});