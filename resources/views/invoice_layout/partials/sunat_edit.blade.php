<form action="{{ action('InvoiceLayoutController@update', [$invoice_layout->id]) }}" data-skip-choices data-settings-form
    method="POST" id="add_invoice_layout_form" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <input type="hidden" name="sunat_simplified_layout" value="1">

    <div class="card card-primary card-outline">
        <div class="card-header">
            <h3 class="card-title fs-6 fw-semibold mb-0">Presentación del comprobante</h3>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="thermal_width" class="form-label">Papel de la ticketera</label>
                <select name="thermal_width" id="thermal_width" class="form-select form-select-sm">
                    @foreach([80, 58] as $width)
                        <option value="{{ $width }}" @selected((int) old('thermal_width', $invoice_layout->common_settings['thermal_width'] ?? 80) === $width)>{{ $width }} mm</option>
                    @endforeach
                </select>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nombre del diseño <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control form-control-sm"
                            value="{{ old('name', $invoice_layout->name) }}" required maxlength="255">
                        <p class="form-text">Nombre interno para identificar esta configuración.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="design" class="form-label">Formato del ticket interno <span class="text-danger">*</span></label>
                        <select name="design" id="design" class="form-select form-select-sm" required>
                            @foreach($designs as $key => $label)
                                <option value="{{ $key }}" @selected(old('design', $invoice_layout->design) === $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <p class="form-text">La boleta y factura electrónicas siempre usan la plantilla fiscal SUNAT.</p>
                    </div>
                </div>
            </div>

            <hr>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="logo" class="form-label">Logotipo</label>
                        <input type="file" name="logo" id="logo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/gif">
                        <p class="form-text">Opcional. JPG, PNG o GIF; máximo 1 MB.</p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-check mt-4 pt-1">
                        <input type="checkbox" name="show_logo" id="show_logo" value="1" class="form-check-input input-icheck"
                            @checked(old('show_logo', $invoice_layout->show_logo))>
                        <label class="form-check-label" for="show_logo">Mostrar logotipo</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="show_business_name" id="show_business_name" value="1" class="form-check-input input-icheck"
                            @checked(old('show_business_name', $invoice_layout->show_business_name))>
                        <label class="form-check-label" for="show_business_name">Mostrar nombre de empresa</label>                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="mb-3">
                        <label for="footer_text" class="form-label">Mensaje final</label>
                        <textarea name="footer_text" id="footer_text" class="form-control form-control-sm" rows="2"
                            maxlength="1000" placeholder="Ejemplo: Gracias por su preferencia">{{ old('footer_text', $invoice_layout->footer_text) }}</textarea>
                        <p class="form-text">Opcional. Aparece después de la información fiscal.</p>
                    </div>
                </div>
            </div>

            @if(empty($invoice_layout->is_default))
                <div class="form-check">
                    <input type="checkbox" name="is_default" id="is_default" value="1" class="form-check-input input-icheck">
                    <label class="form-check-label" for="is_default">Establecer como diseño predeterminado</label>
                </div>
            @endif
        </div>
        <div class="card-footer text-center">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fa fa-save"></i> Guardar diseño
            </button>
            <a href="{{ url('invoice-schemes') }}" class="btn btn-outline-secondary btn-lg">Cancelar</a>
        </div>
    </div>
</form>
