/**
 * نظام البيع السريع - الكازية
 * يدعم البيع من المدخلات (Input) والفوائض (Surplu)
 *
 * ملاحظة: الخزانات لا تتحدث تلقائيًا بعد البيع.
 * يتم تحديثها يدويًا عبر زر التحديث في رأس قسم الخزانات.
 */

$(document).ready(function () {

    'use strict';

    // =============================================
    // كائن QuickSale الرئيسي
    // =============================================
    window.quickSale = {

        mode: 'input',
        selectedInputId: null,
        selectedSurplusId: null,
        selectedProductName: null,
        sellingPrice: 0,
        availableQt: 0,
        currency: 'USD',
        currencyLabel: '$',
        isProcessing: false,

        // =============================================
        // اختيار منتج (مدخل)
        // =============================================
        selectProduct: function (button) {
            var card = $(button).closest('.product-card');

            $('.product-card, .surplus-card').removeClass('active');
            card.addClass('active');

            this.mode              = 'input';
            this.selectedInputId   = card.data('input-id');
            this.selectedSurplusId = null;
            this.selectedProductName= card.data('product-name');
            this.sellingPrice      = parseFloat(card.data('selling-price')) || 0;
            this.availableQt       = parseFloat(card.data('available-qt')) || 0;
            this.currency          = card.data('currency') || 'USD';
            this.currencyLabel     = card.data('currency-label') || '$';

            this.applySelectionToUI();
            this.showResult('تم اختيار المنتج: ' + this.selectedProductName, 'success');
        },

        // =============================================
        // اختيار فائض
        // =============================================
        selectSurplus: function (cardOrButton) {
            var card = $(cardOrButton).hasClass('surplus-card')
                ? $(cardOrButton)
                : $(cardOrButton).closest('.surplus-card');

            if (!card.length) return;

            $('.product-card, .surplus-card').removeClass('active');
            card.addClass('active');

            this.mode              = 'surplus';
            this.selectedInputId   = null;
            this.selectedSurplusId = card.data('surplus-id');
            this.selectedProductName= card.data('label') || card.data('product-name') || 'فائض';
            this.sellingPrice      = parseFloat(card.data('selling-price')) || 0;
            this.availableQt       = parseFloat(card.data('available-qt')) || 0;
            this.currency          = card.data('currency') || 'USD';
            this.currencyLabel     = card.data('currency-label') || '$';

            this.applySelectionToUI();
            this.showResult('تم اختيار الفائض: ' + this.selectedProductName, 'success');
        },

        // =============================================
        // تحديث الواجهة بعد الاختيار
        // =============================================
        applySelectionToUI: function () {
            $('#saleMode').val(this.mode);
            $('#selectedInputId').val(this.selectedInputId || '');
            $('#selectedSurplusId').val(this.selectedSurplusId || '');

            $('#selectedProductName').html(
                '<i class="icon icon-cube"></i> <span>' + (this.selectedProductName || 'لم يتم الاختيار') + '</span>'
            );

            $('#detailPrice').text(this.sellingPrice.toFixed(2));
            $('#detailCurrency').text(this.currencyLabel);
            $('#detailAvailable').text(this.availableQt);
            $('#productDetails').show();

            $('#processSaleBtn').prop('disabled', false);

            this.updateTotal();
        },

        // =============================================
        // تعديل الكمية
        // =============================================
        adjustQuantity: function (delta) {
            var input = $('#saleQuantity');
            var current = parseFloat(input.val()) || 0;
            var newValue = current + delta;

            if (newValue < 0.01) newValue = 0.01;

            if (this.availableQt > 0 && newValue > this.availableQt) {
                this.showResult(
                    'الكمية المطلوبة تتجاوز الكمية المتاحة (' + this.availableQt + ')',
                    'error'
                );
                return;
            }

            input.val(newValue.toFixed(2));
            this.updateTotal();
        },

        // =============================================
        // تحديث السعر الإجمالي
        // =============================================
        updateTotal: function () {
            var quantity = parseFloat($('#saleQuantity').val()) || 0;
            var total = quantity * this.sellingPrice;

            $('#totalPriceDisplay').text(total.toFixed(2));
            $('#totalCurrency').text(this.currencyLabel);

            var hasSelection = !!(this.selectedInputId || this.selectedSurplusId);
            var validQty = quantity > 0 && quantity <= this.availableQt;
            $('#processSaleBtn').prop('disabled', !(hasSelection && validQty));
        },

        // =============================================
        // تنفيذ عملية البيع
        // =============================================
        processSale: function () {
            var self = this;

            if (this.isProcessing) return;

            var quantity = parseFloat($('#saleQuantity').val()) || 0;

            if (!this.selectedInputId && !this.selectedSurplusId) {
                this.showResult('الرجاء اختيار منتج أو فائض أولاً', 'error');
                return;
            }

            if (quantity <= 0) {
                this.showResult('الرجاء إدخال كمية صحيحة', 'error');
                return;
            }

            if (quantity > this.availableQt) {
                this.showResult(
                    'الكمية المطلوبة (' + quantity + ') تتجاوز الكمية المتاحة (' + this.availableQt + ')',
                    'error'
                );
                return;
            }

            this.isProcessing = true;

            var btn = $('#processSaleBtn');
            var originalText = btn.html();
            btn.html('<i class="icon icon-spinner icon-pulse"></i> جاري التنفيذ...').prop('disabled', true);

            var isSurplus = this.mode === 'surplus';
            var handler = isSurplus ? 'onProcessSurplusSale' : 'onProcessSale';
            var payload = isSurplus
                ? { surplus_id: this.selectedSurplusId, qt: quantity }
                : { input_id: this.selectedInputId, qt: quantity };

            $.request(handler, {
                data: payload,
                success: function (data) {
                    if (data && data.success) {
                        var details = '';
                        if (data.data) {
                            details =
                                '<div class="result-details">' +
                                    '<span>العنصر: <strong>' + (data.data.product_name || data.data.label || '') + '</strong></span>' +
                                    '<span>الكمية: <strong>' + data.data.qt + '</strong></span>' +
                                    '<span>السعر: <strong>' + data.data.price + ' ' + data.data.currency_label + '</strong></span>' +
                                    '<span>المتبقي: <strong>' + data.data.remaining_qt + '</strong></span>' +
                                '</div>';
                        }
                        self.showResult('✅ ' + data.message + details, 'success');

                        // تحديث المنتجات + الفوائض + السجل فقط
                        // (الخزانات لا تتحدث تلقائيًا — زر التحديث اليدوي)
                        self.refreshProductsAndSurplus();
                        self.loadRecentSales();

                        setTimeout(function () {
                            self.resetForm();
                        }, 2000);
                    } else {
                        self.showResult('❌ ' + ((data && data.message) || 'حدث خطأ'), 'error');
                    }
                },
                error: function (xhr) {
                    var message = 'حدث خطأ أثناء معالجة الطلب';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    self.showResult('❌ ' + message, 'error');
                },
                complete: function () {
                    self.isProcessing = false;
                    btn.html(originalText);
                    self.updateTotal();
                }
            });
        },

        // =============================================
        // عرض النتيجة
        // =============================================
        showResult: function (message, type) {
            var result = $('#saleResult');
            result
                .removeClass('success error')
                .addClass(type)
                .html(message)
                .show();

            if (type === 'success') {
                setTimeout(function () {
                    result.fadeOut(400);
                }, 3500);
            }
        },

        // =============================================
        // إعادة تعيين النموذج
        // =============================================
        resetForm: function () {
            $('#saleMode').val('input');
            $('#selectedInputId').val('');
            $('#selectedSurplusId').val('');
            $('#selectedProductName').html('<i class="icon icon-cube"></i> <span>لم يتم الاختيار</span>');
            $('#productDetails').hide();
            $('#saleQuantity').val('1');
            $('#totalPriceDisplay').text('0.00');
            $('#processSaleBtn').prop('disabled', true);
            $('#saleResult').removeClass('success error').html('').hide();
            $('.product-card, .surplus-card').removeClass('active');

            this.mode = 'input';
            this.selectedInputId = null;
            this.selectedSurplusId = null;
            this.sellingPrice = 0;
            this.availableQt = 0;
        },

        // =============================================
        // طي / فتح قسم الخزانات
        // =============================================
        toggleTanks: function () {
            var section = $('#tanksSection');
            var grid    = $('#tanksGrid');
            var btn     = $('#toggleTanksBtn');
            var icon    = btn.find('i');
            var label   = btn.find('span');

            if (section.hasClass('collapsed')) {
                section.removeClass('collapsed');
                grid.slideDown(200);
                icon.removeClass('icon-chevron-down').addClass('icon-chevron-up');
                label.text('إخفاء');
            } else {
                section.addClass('collapsed');
                grid.slideUp(200);
                icon.removeClass('icon-chevron-up').addClass('icon-chevron-down');
                label.text('إظهار');
            }
        },

        // =============================================
        // تحديث الخزانات يدويًا فقط
        // =============================================
        refreshTanksOnly: function () {
            var self = this;
            var btn = $('#refreshTanksBtn');

            if (btn.hasClass('spinning')) return;
            btn.addClass('spinning');

            $.request('onRefreshTanksOnly', {
                success: function (data) {
                    if (data && data.tanks) {
                        self.renderTanks(data.tanks);
                    }
                },
                complete: function () {
                    btn.removeClass('spinning');
                }
            });
        },

        // =============================================
        // رسم بطاقات الخزانات
        // =============================================
        renderTanks: function (tanks) {
            var grid = $('#tanksGrid');
            if (!grid.length) return;

            if (!tanks || tanks.length === 0) {
                grid.html(
                    '<div class="empty-products">' +
                        '<i class="icon icon-inbox icon-3x"></i>' +
                        '<p>لا توجد خزانات</p>' +
                    '</div>'
                );
                return;
            }

            var html = '';
            $.each(tanks, function (i, t) {
                var emptyClass = t.residual <= 0 ? ' tank-empty' : '';
                var pct = Math.max(0, Math.min(100, t.percent));

                var surplusSoldHtml = (t.surplus_sold && parseFloat(t.surplus_sold) > 0)
                    ? '<span class="surplus-sold">' +
                        '<i class="icon icon-cash-register"></i> مبيع فوائض: ' +
                        parseFloat(t.surplus_sold).toFixed(2) +
                      '</span>'
                    : '';

                html +=
                    '<div class="tank-card' + emptyClass + '">' +
                        '<div class="tank-card-head">' +
                            '<span class="tank-name">' + t.tank_name + '</span>' +
                            '<span class="tank-capacity">السعة: ' + t.capacity + '</span>' +
                        '</div>' +
                        '<div class="tank-card-body">' +
                            '<div class="tank-residual">' + parseFloat(t.residual).toFixed(2) + '</div>' +
                            '<div class="tank-progress">' +
                                '<div class="tank-progress-bar" style="width:' + pct + '%"></div>' +
                            '</div>' +
                            '<div class="tank-details">' +
                                '<span><i class="icon icon-arrow-down"></i> مدخلات: ' + t.inputs_qt + '</span>' +
                                '<span><i class="icon icon-shopping-cart"></i> مستهلك: ' + t.consumed + '</span>' +
                                '<span class="surplus-in"><i class="icon icon-plus"></i> وارد: ' + t.surplus_in + '</span>' +
                                surplusSoldHtml +
                                '<span class="surplus-out" title="لا يؤثر على المتبقي">' +
                                    '<i class="icon icon-minus"></i> صادر: ' + t.surplus_out +
                                '</span>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
            });

            grid.html(html);
        },

        // =============================================
        // تحديث المنتجات والفوائض فقط (بعد البيع)
        // =============================================
        refreshProductsAndSurplus: function () {
            $.request('onRefreshProducts', {
                success: function (data) {

                    // ---- المنتجات ----
                    if (data && data.products) {
                        var grid = $('#productsGrid');
                        if (data.products.length > 0) {
                            var html = '';
                            $.each(data.products, function (i, p) {
                                html +=
                                    '<div class="product-card" ' +
                                        'data-input-id="' + p.input_id + '" ' +
                                        'data-product-name="' + p.product_name + '" ' +
                                        'data-selling-price="' + p.selling_price + '" ' +
                                        'data-available-qt="' + p.available_qt + '" ' +
                                        'data-currency="' + p.currency + '" ' +
                                        'data-currency-label="' + p.currency_label + '">' +
                                        '<div class="product-card-icon"><i class="icon icon-tint"></i></div>' +
                                        '<div class="product-card-name">' + p.product_name + '</div>' +
                                        '<div class="product-card-price">' +
                                            parseFloat(p.selling_price).toFixed(2) + ' ' + p.currency_label +
                                        '</div>' +
                                        '<div class="product-card-stock">' +
                                            '<i class="icon icon-archive"></i> ' +
                                            '<span>المتبقي: <strong>' + p.available_qt + '</strong></span>' +
                                        '</div>' +
                                        '<button class="btn btn-select" onclick="quickSale.selectProduct(this)">' +
                                            '<i class="icon icon-plus-circle"></i> اختر' +
                                        '</button>' +
                                    '</div>';
                            });
                            grid.html(html);
                        } else {
                            grid.html(
                                '<div class="empty-products">' +
                                    '<i class="icon icon-inbox icon-3x"></i>' +
                                    '<p>لا توجد منتجات متاحة حالياً</p>' +
                                '</div>'
                            );
                        }
                    }

                    // ---- الفوائض ----
                    if (data && data.surplus) {
                        var surplusGrid = $('.surplus-grid');
                        if (surplusGrid.length) {
                            if (data.surplus.length > 0) {
                                var sHtml = '';
                                $.each(data.surplus, function (i, s) {
                                    sHtml +=
                                        '<div class="surplus-card" ' +
                                            'data-surplus-id="' + s.surplus_id + '" ' +
                                            'data-available-qt="' + s.residual + '" ' +
                                            'data-selling-price="' + s.selling_price + '" ' +
                                            'data-currency="' + s.currency + '" ' +
                                            'data-currency-label="' + s.currency_label + '" ' +
                                            'data-product-name="' + s.product_name + '" ' +
                                            'data-label="' + s.from_tank + ' → ' + s.to_tank + '" ' +
                                            'onclick="quickSale.selectSurplus(this)">' +
                                            '<div class="surplus-head">' +
                                                '<span class="surplus-route">' + s.from_tank +
                                                    ' <i class="icon icon-arrow-right"></i> ' + s.to_tank +
                                                '</span>' +
                                            '</div>' +
                                            '<div class="surplus-body">' +
                                                '<div class="surplus-product">' + s.product_name + '</div>' +
                                                '<div class="surplus-price">' +
                                                    parseFloat(s.selling_price).toFixed(2) + ' ' + s.currency_label +
                                                '</div>' +
                                                '<div class="surplus-qt">' + parseFloat(s.residual).toFixed(2) + '</div>' +
                                                '<div class="surplus-meta">' +
                                                    '<i class="icon icon-clock"></i> ' + s.created_at +
                                                '</div>' +
                                            '</div>' +
                                            '<button class="btn btn-select" type="button" ' +
                                                'onclick="event.stopPropagation(); quickSale.selectSurplus(this.closest(\'.surplus-card\'))">' +
                                                '<i class="icon icon-plus-circle"></i> اختر' +
                                            '</button>' +
                                        '</div>';
                                });
                                surplusGrid.html(sHtml);
                            } else {
                                surplusGrid.html(
                                    '<div class="empty-products">' +
                                        '<i class="icon icon-inbox icon-3x"></i>' +
                                        '<p>لا توجد فوائض متاحة حالياً</p>' +
                                    '</div>'
                                );
                            }
                        }
                    }
                }
            });
        },

        // =============================================
        // توافق قديم: refreshProducts → refreshProductsAndSurplus
        // =============================================
        refreshProducts: function () {
            this.refreshProductsAndSurplus();
        },

        // =============================================
        // تحميل آخر العمليات
        // =============================================
        loadRecentSales: function () {
            $.request('onGetRecentSales', {
                data: { limit: 6 },
                success: function (data) {
                    if (data && data.html) {
                        $('#historyList').html(data.html);
                    }
                }
            });
        },

        // =============================================
        // تحميل المزيد من السجل
        // =============================================
        loadMoreHistory: function () {
            var currentCount = $('.history-item').length || 0;
            $.request('onGetRecentSales', {
                data: { limit: currentCount + 20 },
                success: function (data) {
                    if (data && data.html) {
                        $('#historyList').html(data.html);
                    }
                }
            });
        }
    };

    // =============================================
    // ربط الأحداث
    // =============================================

    $('#processSaleBtn').on('click', function () {
        quickSale.processSale();
    });

    $('#resetSaleBtn').on('click', function () {
        quickSale.resetForm();
    });

    $('#saleQuantity').on('input', function () {
        quickSale.updateTotal();
    });

    // زر تحديث المنتجات (داخل لوحة البيع)
    $('#refreshProducts2').on('click', function () {
        quickSale.refreshProductsAndSurplus();
    });

    // زر طي/فتح الخزانات
    $('#toggleTanksBtn').on('click', function () {
        quickSale.toggleTanks();
    });

    // زر تحديث الخزانات يدويًا
    $('#refreshTanksBtn').on('click', function () {
        quickSale.refreshTanksOnly();
    });

    $('#refreshHistory').on('click', function () {
        quickSale.loadRecentSales();
    });

    // =============================================
    // اختصارات لوحة المفاتيح
    // =============================================
    $(document).on('keydown', function (e) {
        var tag = (e.target && e.target.tagName) || '';

        if (e.key === 'Enter' && !e.ctrlKey && !e.metaKey) {
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
                return;
            }
            e.preventDefault();
            $('#processSaleBtn').click();
        }

        if (e.key === 'Escape') {
            quickSale.resetForm();
        }
    });

    // =============================================
    // تحميل البيانات الأولية
    // =============================================
    quickSale.loadRecentSales();

    console.log('✅ نظام البيع السريع - الكازية جاهز');
});