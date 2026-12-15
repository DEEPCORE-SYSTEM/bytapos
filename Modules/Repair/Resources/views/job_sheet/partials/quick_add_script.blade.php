<script>
$(function () {
    var modal = $('#repair_quick_add'), form = $('#repair_quick_add_form');
    var kind, busy = false;
    var config = {
        brand: {url: @json(action('BrandController@store')), target: '#brand_id'},
        device: {url: @json(action('TaxonomyController@store')), target: '#device_id'},
        model: {url: @json(action('\Modules\Repair\Http\Controllers\DeviceModelController@store')), target: '#device_model_id'}
    };
    $('.repair-quick-add').on('click', function () {
        kind = $(this).data('kind');
        form[0].reset();
        form.find('[role=alert]').addClass('d-none').text('');
        $('#repair_quick_add_title').text($(this).attr('aria-label'));
        $('.repair-quick-model-fields').toggle(kind === 'model').find(':input').prop('disabled', kind !== 'model');
        [['#repair_quick_brand', '#brand_id'], ['#repair_quick_device', '#device_id']].forEach(function (pair) {
            $(pair[0]).empty().append($(pair[1]).find('option').clone()).val($(pair[1]).val()).trigger('change');
        });
        window.showBootstrapModal(modal);
    });
    modal.on('shown.bs.modal', function () {
        modal.find('select').each(function () {
            if (!$(this).data('select2')) $(this).select2({dropdownParent: modal, width: '100%'});
        });
        $('#repair_quick_name').trigger('focus');
    });
    modal.on('hide.bs.modal', function (event) { if (busy) event.preventDefault(); });
    form.on('submit', function (event) {
        event.preventDefault();
        if (busy || !form[0].reportValidity()) return;
        var data = form.serializeArray();
        if (kind === 'brand') data.push({name: 'use_for_repair', value: 1});
        if (kind === 'device') data.push({name: 'category_type', value: 'device'});
        busy = true;
        form.find('button').prop('disabled', true);
        form.find('[role=alert]').addClass('d-none');
        $.ajax({url: config[kind].url, method: 'POST', data: data, dataType: 'json'})
            .done(function (result) {
                if (!result.success || !result.data) {
                    form.find('[role=alert]').text(result.msg || @json(__('messages.something_went_wrong'))).removeClass('d-none');
                    return;
                }
                var item = result.data;
                if (kind === 'model') {
                    // Match the new model without firing an asynchronous list replacement.
                    $('#brand_id').val(item.brand_id || '').trigger('change.select2');
                    $('#device_id').val(item.device_id || '').trigger('change.select2');
                    $('#device_model_id').empty().append(new Option('', ''));
                    $.get(@json(url('repair/get-device-models')), {brand_id: item.brand_id, device_id: item.device_id})
                        .done(function (options) {
                            if (String($('#brand_id').val() || '') !== String(item.brand_id || '') ||
                                String($('#device_id').val() || '') !== String(item.device_id || '')) return;
                            var selected = $('#device_model_id').val();
                            $('#device_model_id').html(options).val(selected).trigger('change.select2');
                        });
                }
                $(config[kind].target).append(new Option(item.name, item.id, true, true)).trigger('change');
                busy = false;
                window.hideBootstrapModal(modal);
                toastr.success(result.msg);
            })
            .fail(function (xhr) {
                var response = xhr.responseJSON || {};
                var errors = response.errors ? Object.values(response.errors).flat().join('\n') : response.message;
                form.find('[role=alert]').text(errors || @json(__('messages.something_went_wrong'))).removeClass('d-none');
            })
            .always(function () { busy = false; form.find('button').prop('disabled', false); });
    });
});
</script>
