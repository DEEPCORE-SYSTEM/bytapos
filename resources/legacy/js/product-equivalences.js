(function ($) {
    'use strict';
    $(function () {
        function searchOptions(parent) {
            var options = {
                width: '100%', minimumInputLength: 1,
                placeholder: 'Buscar nombre o código',
                templateResult: function (option) { return $('<span>').text(option.text || ''); },
                templateSelection: function (option) { return $('<span>').text(option.text || ''); },
                ajax: {
                    url: '/product-equivalences/search', dataType: 'json', delay: 250,
                    data: function (params) { return {term: params.term, page: params.page || 1}; },
                    processResults: function (data) { return data; }
                }
            };
            if (parent) options.dropdownParent = parent;
            return options;
        }
        function errorMessage(xhr) {
            return xhr.responseJSON && xhr.responseJSON.message || 'No se pudo consultar las equivalencias. Intenta nuevamente.';
        }
        var editor = $('#product-equivalence-editor');
        if (editor.length) {
            var targets = $('#equivalence-targets').select2(searchOptions());
            var revision = 0;
            targets.on('change', function () {
                var current = ++revision, ids = targets.val() || [], preview = $('#equivalence-preview').empty();
                if (!ids.length) return;
                preview.text('Consultando los grupos que se incorporarán…');
                Promise.all(ids.map(function (id) { return $.getJSON('/product-equivalences/' + id); }))
                    .then(function (groups) {
                        if (current !== revision) return;
                        var members = new Map();
                        groups.forEach(function (group) { group.members.forEach(function (member) { members.set(member.id, member); }); });
                        preview.empty().append($('<p>').text('Al guardar se incorporarán estos productos y sus equivalencias:'));
                        var list = $('<ul>').appendTo(preview);
                        members.forEach(function (member) { $('<li>').text(member.name + ' · ' + member.sku).appendTo(list); });
                    }).catch(function (xhr) { if (current === revision) preview.text(errorMessage(xhr)); });
            });
            targets.on('select2:selecting', function (event) {
                if (String(event.params.args.data.id) === String(editor.data('product-id'))) event.preventDefault();
            });
            $('#equivalence-detach').on('change', function () {
                if (this.checked) targets.val(null).trigger('change');
                targets.prop('disabled', this.checked);
            });
        }
        var modal = $('#equivalences-modal');
        if (!modal.length) return;
        var picker = $('#equivalence-pos-search').select2(searchOptions(modal));
        var request, version = 0;
        function context() {
            var group = $('#price_group').val();
            if (group === null || group === undefined || group === '') group = $('#default_price_group').val();
            if ($('#types_of_service_price_group').val()) group = $('#types_of_service_price_group').val();
            return {location_id: $('input#location_id').val(), price_group: group || '', customer_id: $('#customer_id').val() || ''};
        }
        function loadAlternatives() {
            var current = ++version, id = picker.val(), container = $('#equivalence-pos-results').empty();
            if (request) request.abort();
            if (!id) return;
            var saleContext = context();
            if (!saleContext.location_id) { container.text('Selecciona una sucursal en la venta.'); return; }
            container.text('Consultando existencias y precios…');
            request = $.getJSON('/product-equivalences/' + id + '/alternatives', saleContext)
                .done(function (data) {
                    if (current !== version) return;
                    container.empty();
                    $('<p>').addClass('fw-semibold').text(data.members.length > 1 ? 'Producto seleccionado y equivalentes registrados' : 'Este producto todavía no tiene equivalentes registrados.').appendTo(container);
                    if (!data.items.length) { container.append($('<p>').text('No hay productos activos de este grupo asignados a esta sucursal.')); return; }
                    var table = $('<table>').addClass('table table-sm align-middle');
                    table.append($('<thead>').append($('<tr>').append('<th>Producto / código</th><th>Stock</th><th>Precio</th><th></th>')));
                    var body = $('<tbody>').appendTo(table);
                    data.items.forEach(function (item) {
                        var row = $('<tr>').appendTo(body);
                        var name = item.name + (item.type === 'variable' ? ' · ' + item.variation : '');
                        $('<td>').append($('<div>').text(name)).append($('<small>').text(item.sub_sku + (Number(item.product_id) === Number(id) ? ' · Seleccionado' : ' · Equivalente'))).appendTo(row);
                        var stockCell = $('<td>').text(Number(item.enable_stock) === 1 ? item.qty_available + ' ' + item.unit : 'Sin control').appendTo(row);
                        if (Array.isArray(item.other_locations_stock) && item.other_locations_stock.length) {
                            $('<small>').addClass('d-block text-info').text('Otras: ' + item.other_locations_stock.map(function (s) { return s.name + ': ' + s.qty; }).join(' · ')).appendTo(stockCell);
                        }
                        $('<td>').text(__currency_trans_from_en(item.selling_price, true)).appendTo(row);
                        var allowed = Number(item.enable_stock) !== 1 || Number(item.qty_available) > 0 || $('input#is_overselling_allowed').length > 0;
                        var button = $('<button type="button">').addClass('btn btn-sm btn-primary').text(allowed ? 'Agregar' : 'Sin stock').prop('disabled', !allowed);
                        button.on('click', function () {
                            if (JSON.stringify(saleContext) !== JSON.stringify(context())) { loadAlternatives(); return; }
                            button.prop('disabled', true);
                            // Reuse normal POS validation, pricing and inventory logic.
                            pos_product_row(item.variation_id);
                            modal.modal('hide');
                        });
                        $('<td>').append(button).appendTo(row);
                    });
                    $('<div>').addClass('table-responsive').append(table).appendTo(container);
                }).fail(function (xhr, status) { if (status !== 'abort' && current === version) container.text(errorMessage(xhr)); });
        }
        $(document).on('product:equivalences', function (event, item) {
            picker.empty().append(new Option(item.name + ' · ' + item.sub_sku, item.product_id, true, true));
            picker.trigger('change.select2');
            modal.modal('show');
        });
        picker.on('change', loadAlternatives);
        modal.on('shown.bs.modal', loadAlternatives);
        $('#select_location_id, #price_group, #customer_id, #types_of_service_price_group').on('change', function () {
            if (modal.hasClass('show')) loadAlternatives();
        });
    });
})(jQuery);
