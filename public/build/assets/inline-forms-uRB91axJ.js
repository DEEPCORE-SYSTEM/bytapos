(function ($) {
    var selector = '#user_add_form, #user_edit_form, #edit_password_form, #edit_user_profile_form, '
        + '#product_add_form, #selling_price_form, #bulk_edit_products_form, #add_purchase_form, '
        + '#stock_adjustment_form, #add_invoice_layout_form';
    var passwordMessage = 'Usa al menos 8 caracteres, una mayuscula, una minuscula, un numero y un simbolo.';
    var failureMessage = 'No se pudo confirmar el guardado. Conservamos tus datos; verifica el resultado antes de reintentar.';

    function generalError(form, message) {
        var error = $(form).find('.inline-form-error');
        if (!error.length) {
            error = $('<p class="inline-form-error text-danger" role="alert" tabindex="-1"></p>');
            var button = $(form).find('[type="submit"], #submit_purchase_form, .submit_product_form').last();
            if (button.length) error.insertBefore(button);
            else error.appendTo(form);
        }
        error.text(message).show().trigger('focus');
    }

    function showErrors(form, payload) {
        var validator = $(form).validate();
        var fields = {};
        var other = [];
        Object.keys(payload.errors || {}).forEach(function (key) {
            var name = key.replace(/\.([^\.]+)/g, '[$1]');
            var field = Array.from(form.elements).find(function (element) {
                return element.name === name || element.name === name + '[]';
            });
            var message = [].concat(payload.errors[key]).join(' ');
            if (field) fields[field.name] = $('<div>').text(message).html();
            else if ((key === 'products' || key === 'purchases') && $(form).find('#purchase_entry_table, #stock_adjustment_product_table').length) {
                var table = $(form).find('#purchase_entry_table, #stock_adjustment_product_table').first();
                var error = $(form).find('.inline-products-error');
                if (!error.length) error = $('<p class="inline-products-error text-danger" role="alert" tabindex="-1"></p>').insertBefore(table);
                error.text(message).show().trigger('focus');
            } else other.push(message);
        });
        $.extend(validator.submitted, fields);
        Object.keys(fields).forEach(function (name) { validator.invalid[name] = true; });
        validator.showErrors(fields);
        if (Object.keys(fields).length) validator.focusInvalid();
        if (other.length || (!Object.keys(fields).length && !payload.errors)) {
            generalError(form, other.join(' ') || payload.message || payload.msg || failureMessage);
        }
    }

    function submit(form, event) {
        if ($(form).data('inline-saving')) return false;
        var productTable = $(form).find('#purchase_entry_table, #stock_adjustment_product_table');
        if (productTable.length && !productTable.find('tbody tr').length) {
            showErrors(form, { errors: { products: ['Agrega al menos un producto antes de guardar.'] } });
            return false;
        }
        $(form).find('.inline-products-error').hide();
        if (window.tinymce) window.tinymce.triggerSave();
        var data = new FormData(form);
        var submitter = event && event.originalEvent && event.originalEvent.submitter;
        if (submitter && submitter.name) data.append(submitter.name, submitter.value);
        var buttons = $(form).find('[type="submit"], #submit_purchase_form, .submit_product_form');
        $(form).data('inline-saving', true).attr('aria-busy', 'true');
        $(form).find('.inline-form-error').hide();
        buttons.prop('disabled', true);

        $.ajax({
            url: form.action,
            method: form.method || 'POST',
            data: data,
            processData: false,
            contentType: false,
            dataType: 'json',
            headers: { 'X-Inline-Form': '1', Accept: 'application/json' },
        }).done(function (result) {
            if (result.success && result.redirect) {
                __clear_page_leave_confirmation(form);
                window.location.assign(result.redirect);
            } else if (!result.success) {
                showErrors(form, result);
            } else {
                generalError(form, 'Los datos se guardaron, pero no se recibio la pagina de destino.');
            }
        }).fail(function (xhr, textStatus) {
            // A successful Laravel redirect is followed by XHR and arrives here as
            // HTML, because this request normally expects JSON. Continue to the
            // controller's destination instead of reporting a false save error.
            var contentType = xhr.getResponseHeader('Content-Type') || '';
            if (xhr.status >= 200 && xhr.status < 300 && xhr.responseURL
                && textStatus === 'parsererror' && contentType.indexOf('text/html') !== -1) {
                __clear_page_leave_confirmation(form);
                window.location.assign(xhr.responseURL);
                return;
            }
            if (xhr.status === 422 && xhr.responseJSON) {
                showErrors(form, xhr.responseJSON);
            } else {
                var message = xhr.status === 419 || xhr.status === 401
                    ? 'La sesion vencio. Abre otra pestana e inicia sesion antes de volver a guardar.'
                    : xhr.status === 403 ? 'No tienes permiso para guardar estos cambios.' : failureMessage;
                generalError(form, message);
            }
        }).always(function () {
            $(form).data('inline-saving', false).removeAttr('aria-busy');
            buttons.prop('disabled', false);
        });
        return false;
    }

    $.validator.addMethod('strongPassword', function (value, element) {
        return this.optional(element) || (Array.from(value).length >= 8
            && /\p{Lu}/u.test(value) && /\p{Ll}/u.test(value)
            && /\p{N}/u.test(value) && /[\p{P}\p{S}\p{Z}]/u.test(value));
    }, passwordMessage);

    $.validator.setDefaults({
        ignore: function (_, element) {
            if (!$(element.form).is(selector + ', #project_task_form')) return $(element).is(':hidden');
            return $(element).is(':hidden') && !$(element).closest('.choices').is(':visible')
                && !$(element).next('.select2-container').is(':visible');
        },
        onfocusout: function (element) {
            if ($(element.form).is(selector) || element.name in this.submitted || !this.optional(element)) {
                this.element(element);
            }
        },
        submitHandler: function (form, event) {
            return $(form).is(selector) ? submit(form, event) : true;
        },
    });

    window.InlineForms = {
        manages: function (form) { return $(form).is(selector + ', #project_task_form'); },
        showErrors: showErrors,
        initialize: function () {
            $(selector).each(function () {
                var validator = $(this).validate();
                validator.settings.submitHandler = submit;
                $(this).find('[name="password"], [name="new_password"]').each(function () {
                    $(this).rules('add', { strongPassword: true, minlength: 8,
                        messages: { minlength: passwordMessage } });
                });
                $(this).find('[name="confirm_password"]').each(function () {
                    $(this).rules('add', { messages: { equalTo: 'Las contrasenas no coinciden.' } });
                });
                $(this).on('input.inline-validation', 'input, textarea', function () {
                    if (this.name in validator.invalid || this.name in validator.submitted) validator.element(this);
                });
            });
        },
    };
})(jQuery);
