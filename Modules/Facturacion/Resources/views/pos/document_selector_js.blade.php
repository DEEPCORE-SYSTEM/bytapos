@if(!empty($view_data['configured']) && in_array('01', $view_data['allowed_types'] ?? [], true))
<script>
jQuery(function ($) {
    var customer = $('#customer_id');
    var voucher = $('#sunat_voucher_type');
    var invoice = voucher.find('option[value="01"]');
    if (!customer.length || !invoice.length) return;

    var previous = voucher.find('option[value="03"]:enabled').length ? '03' : 'ticket';

    function rememberChoice() {
        var value = voucher.val();
        if (value === 'ticket' || value === '03') previous = value;
    }

    function updateInvoiceOption(event) {
        var id = String(customer.val() || '');
        var option = customer.find('option:selected');
        var data = event && event.params && event.params.data;
        if (!data && customer.data('select2')) data = customer.select2('data')[0];
        if (!data || String(data.id) !== id) data = {};

        // Usar solo datos de la opción actual, incluida el alta rápida y la edición.
        var isDefault = id && id === String($('#default_customer_id').val());
        var number = data.tax_number ?? option.attr('data-tax-number') ??
            (isDefault ? $('#default_customer_tax_number').val() : '');
        var type = data.sunat_document_type ?? option.attr('data-sunat-document-type') ??
            (isDefault ? $('#default_customer_sunat_document_type').val() : '');
        var documentType = String(type ?? '').trim();
        var hasRuc = !!id && (!documentType || documentType === '6') &&
            /^\d{11}$/.test(String(number ?? '').replace(/\s+/g, ''));

        var wasInvoice = invoice.prop('selected');
        invoice.prop('disabled', !hasRuc);
        if (!hasRuc && wasInvoice) voucher.val(previous).trigger('change');
    }

    rememberChoice();
    voucher.on('change.sunatInvoice', rememberChoice);
    customer.on('change.sunatInvoice select2:select.sunatInvoice', updateInvoiceOption);
    updateInvoiceOption();
});
</script>
@endif
