<script>
(function ($) {
    'use strict';

    window.__posCustomerCache = window.__posCustomerCache || {};

    // 1. Interceptar cualquier respuesta de /contacts/customers para guardar los clientes en caché global
    $(document).ajaxSuccess(function (event, xhr, settings) {
        if (settings && settings.url && settings.url.indexOf('/contacts/customers') !== -1) {
            try {
                var res = xhr.responseJSON || JSON.parse(xhr.responseText);
                if (typeof res === 'string') {
                    res = JSON.parse(res);
                }
                if (Array.isArray(res)) {
                    res.forEach(function (c) {
                        if (c && c.id) {
                            window.__posCustomerCache[String(c.id)] = c;
                        }
                    });
                }
            } catch (err) {}
        }
    });

    function resolveCustomerData(event) {
        var select = $('#customer_id');
        if (!select.length) {
            return {};
        }

        // A. Evento select2:select directo
        if (event && event.params && event.params.data) {
            var d = event.params.data;
            window.__posCustomerCache[String(d.id)] = d;
            select.data('customer-selected-data', d);
            return d;
        }

        var currentId = String(select.val() || '');

        // B. Caché global por ID
        if (currentId && window.__posCustomerCache[currentId]) {
            return window.__posCustomerCache[currentId];
        }

        // C. Caché jQuery en el elemento select
        var cached = select.data('customer-selected-data');
        if (cached && String(cached.id) === currentId) {
            return cached;
        }

        // D. select2('data')
        var s2Data = (typeof select.select2 === 'function') ? select.select2('data') : null;
        var s2Obj = (s2Data && s2Data.length) ? s2Data[0] : {};

        // E. Opción seleccionada en el DOM
        var opt = select.find('option:selected');
        var optData = opt.data('data') || {};

        return $.extend({}, s2Obj, optData, {
            id: currentId,
            tax_number: s2Obj.tax_number || optData.tax_number || opt.attr('data-tax-number') || select.attr('data-tax-number'),
            sunat_document_type: s2Obj.sunat_document_type || optData.sunat_document_type || opt.attr('data-sunat-document-type') || select.attr('data-sunat-document-type')
        });
    }

    function applyCustomerToDom(data) {
        if (!data) return;
        var select = $('#customer_id');
        var opt = select.find('option:selected');
        var docNum = String(data.tax_number || '').replace(/\s+/g, '');
        var docType = String(data.sunat_document_type || '');
        if ((!docType || docType === '0') && /^\d{11}$/.test(docNum)) {
            docType = '6';
        }

        select.attr('data-tax-number', docNum);
        select.attr('data-sunat-document-type', docType);
        if (opt.length) {
            opt.attr('data-tax-number', docNum);
            opt.attr('data-sunat-document-type', docType);
        }
    }

    function updateInvoiceAvailability(event) {
        var selector = $('#sunat_voucher_type');
        if (!selector.length) {
            return;
        }

        var isConfigured = String(selector.data('sunat-configured') !== undefined ? selector.data('sunat-configured') : (selector.attr('data-sunat-configured') || '')) === '1';
        if (!isConfigured) {
            return;
        }

        var select = $('#customer_id');
        var customer = resolveCustomerData(event);
        var currentCustId = String(select.val() || '');
        var defaultCustId = String($('#default_customer_id').val() || '');
        var opt = select.find('option:selected');

        var documentNumber = String(
            customer.tax_number ||
            opt.attr('data-tax-number') ||
            select.attr('data-tax-number') ||
            (currentCustId === defaultCustId ? $('#default_customer_tax_number').val() : '') ||
            ''
        ).replace(/\s+/g, '');

        var documentType = String(
            customer.sunat_document_type ||
            opt.attr('data-sunat-document-type') ||
            select.attr('data-sunat-document-type') ||
            (currentCustId === defaultCustId ? $('#default_customer_sunat_document_type').val() : '') ||
            ''
        );

        // Fallback activo: si hay un cliente seleccionado distinto al default y no tenemos su RUC/DNI, buscarlo por contact_id
        if (!documentNumber && currentCustId && currentCustId !== defaultCustId && !select.data('fetching-customer-' + currentCustId)) {
            select.data('fetching-customer-' + currentCustId, true);
            $.ajax({
                url: '/contacts/customers',
                type: 'GET',
                data: { contact_id: currentCustId, q: currentCustId },
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).done(function (res) {
                select.data('fetching-customer-' + currentCustId, false);
                if (typeof res === 'string') {
                    try { res = JSON.parse(res); } catch (e) {}
                }
                if (Array.isArray(res)) {
                    var match = res.find(function(c) { return String(c.id) === currentCustId; }) || res[0];
                    if (match) {
                        window.__posCustomerCache[currentCustId] = match;
                        select.data('customer-selected-data', match);
                        applyCustomerToDom(match);
                        updateInvoiceAvailability();
                    }
                }
            }).fail(function () {
                select.data('fetching-customer-' + currentCustId, false);
            });
        }

        // Inferencia Catálogo 06:
        // 11 dígitos => 6 (RUC)
        // 8 dígitos => 1 (DNI)
        if ((!documentType || documentType === '0') && /^\d{11}$/.test(documentNumber)) {
            documentType = '6';
        } else if ((!documentType || documentType === '0') && /^\d{8}$/.test(documentNumber)) {
            documentType = '1';
        }

        var isRuc = /^\d{11}$/.test(documentNumber) || documentType === '6';
        var canInvoice = isRuc && /^\d{11}$/.test(documentNumber);
        var invoiceOption = selector.find('option[value="01"]');
        // Sin permiso para emitir facturas la opción no se renderiza.
        if (!invoiceOption.length) {
            canInvoice = false;
        }
        var info = $('#sunat_voucher_info');

        invoiceOption.prop('disabled', !canInvoice);
        if (canInvoice) {
            invoiceOption.removeAttr('disabled');

            // Auto-seleccionar Factura la primera vez que se elija este cliente con RUC
            if (selector.data('auto-switched-ruc') !== currentCustId) {
                selector.data('auto-switched-ruc', currentCustId);
                if (selector.val() !== '01') {
                    selector.val('01').trigger('change');
                }
            }

            if (info.length) {
                info.text('').hide();
            }
        } else {
            invoiceOption.attr('disabled', 'disabled');
            if (selector.val() === '01') {
                selector.val(selector.find('option[value="03"]').length ? '03' : 'ticket').trigger('change');
            }

            if (info.length) {
                info.text('').hide();
            }
        }
    }

    function bindEvents() {
        var select = $('#customer_id');
        if (!select.length) return;

        // Hook directo en el elemento
        select.off('.sunatInvoice').on('select2:select.sunatInvoice', function (e) {
            if (e && e.params && e.params.data) {
                var d = e.params.data;
                window.__posCustomerCache[String(d.id)] = d;
                select.data('customer-selected-data', d);
                applyCustomerToDom(d);
            }
            updateInvoiceAvailability(e);
        }).on('change.sunatInvoice', function (e) {
            updateInvoiceAvailability(e);
        });

        // Hook en la instancia Select2 si existe
        var s2 = select.data('select2');
        if (s2 && !select.data('s2-sunat-hooked')) {
            select.data('s2-sunat-hooked', true);
            s2.on('select', function (params) {
                if (params && params.data) {
                    var d = params.data;
                    window.__posCustomerCache[String(d.id)] = d;
                    select.data('customer-selected-data', d);
                    applyCustomerToDom(d);
                    updateInvoiceAvailability();
                }
            });
        }
    }

    // Delegación en document como red de seguridad
    $(document).on('select2:select', '#customer_id', function (e) {
        if (e && e.params && e.params.data) {
            var d = e.params.data;
            window.__posCustomerCache[String(d.id)] = d;
            $('#customer_id').data('customer-selected-data', d);
            applyCustomerToDom(d);
        }
        updateInvoiceAvailability(e);
    });

    $(document).on('change', '#customer_id', function (e) {
        updateInvoiceAvailability(e);
    });

    $(function () {
        bindEvents();
        updateInvoiceAvailability();
        setTimeout(function () {
            bindEvents();
            updateInvoiceAvailability();
        }, 500);
    });
})(window.jQuery);
</script>
