/**
 * لوحة الإدارة - Statsion
 */

$(document).ready(function () {

    'use strict';

    window.dashboard = {

        chart: null,

        init: function () {
            this.renderChart();
            this.bindEvents();
        },

        bindEvents: function () {
            $('#refreshDashboard').on('click', function () {
                dashboard.refresh();
            });
        },

        // ============================================================
        //  الرسم البياني
        // ============================================================
        renderChart: function () {
            var canvas = document.getElementById('mainChart');
            if (!canvas || typeof Chart === 'undefined') return;

            var data = window.dashChartData;
            var ctx = canvas.getContext('2d');

            if (this.chart) this.chart.destroy();

            this.chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'مبيعات',
                            data: data.sales,
                            backgroundColor: '#6366f1',
                            borderRadius: 6,
                            barPercentage: 0.55,
                            categoryPercentage: 0.7
                        },
                        {
                            label: 'أرباح',
                            data: data.profit,
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                            barPercentage: 0.55,
                            categoryPercentage: 0.7
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 500 },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#101828',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (ctx) {
                                    return ctx.dataset.label + ': ' + parseFloat(ctx.parsed.y).toFixed(2);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f3f5f8', drawBorder: false },
                            ticks: { color: '#667085', font: { size: 11 } }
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
        //  تحديث اللوحة
        // ============================================================
        refresh: function () {
            var btn = $('#refreshDashboard');
            btn.html('<i class="icon icon-spinner icon-pulse"></i><span>جاري التحديث...</span>').prop('disabled', true);

            $.request('onRefreshDashboard', {
                success: function (data) {
                    if (!data) return;

                    // KPIs
                    if (data.stats) {
                        $('#todaySales').text(dashboard.formatNum(data.stats.today_sales));
                        $('#todayProfit').text(dashboard.formatNum(data.stats.today_profit));
                        $('#monthSales').text(dashboard.formatNum(data.stats.month_sales));
                        $('#monthProfit').text(dashboard.formatNum(data.stats.month_profit));
                    }

                    // الخزانات
                    if (data.tanks) {
                        var tHtml = '';
                        $.each(data.tanks, function (i, t) {
                            var emptyClass = t.residual <= 0 ? 'empty' : '';
                            var pct = Math.max(0, Math.min(100, t.percent));
                            tHtml +=
                                '<div class="dash-tank ' + emptyClass + '">' +
                                    '<div class="dash-tank-head">' +
                                        '<span class="dash-tank-name">' + dashboard.esc(t.tank_name) + '</span>' +
                                        '<span class="dash-tank-cap">' + dashboard.formatNum(t.capacity) + '</span>' +
                                    '</div>' +
                                    '<div class="dash-tank-value">' + parseFloat(t.residual).toFixed(1) + '</div>' +
                                    '<div class="dash-tank-bar">' +
                                        '<div class="dash-tank-fill" style="width:' + pct + '%"></div>' +
                                    '</div>' +
                                '</div>';
                        });
                        $('#dashTanks').html(tHtml || '<div class="dash-empty">لا توجد خزانات</div>');
                    }

                    // الفوائض
                    if (data.surplus) {
                        var sHtml = '';
                        $.each(data.surplus, function (i, s) {
                            sHtml +=
                                '<div class="dash-surplus-item">' +
                                    '<div class="dash-surplus-info">' +
                                        '<div class="dash-surplus-route">' +
                                            dashboard.esc(s.from_tank) +
                                            ' <i class="icon icon-arrow-left"></i> ' +
                                            dashboard.esc(s.to_tank) +
                                        '</div>' +
                                        '<div class="dash-surplus-product">' + dashboard.esc(s.product_name) + '</div>' +
                                    '</div>' +
                                    '<div class="dash-surplus-qty">' +
                                        '<div class="dash-surplus-value">' + parseFloat(s.residual).toFixed(1) + '</div>' +
                                        '<div class="dash-surplus-price">' + dashboard.formatNum(s.selling_price) + '</div>' +
                                    '</div>' +
                                '</div>';
                        });
                        $('#dashSurplus').html(sHtml || '<div class="dash-empty">لا توجد فوائض متاحة</div>');
                    }
                },
                complete: function () {
                    btn.html('<i class="icon icon-sync-alt"></i><span>تحديث</span>').prop('disabled', iconlse);
                }
            });
        },

        formatNum: function (n) {
            return parseFloat(n || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        esc: function (s) {
            if (s === null || s === undefined) return '';
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    };

    dashboard.init();
});