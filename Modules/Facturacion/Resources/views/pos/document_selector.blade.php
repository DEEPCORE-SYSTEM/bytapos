    <div class="col-md-4">
        <div class="mb-3">
            <label for="sunat_voucher_type" class="form-label small fw-semibold mb-1">Comprobante</label>
            <div class="d-flex align-items-stretch gap-1">
                <span class="d-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-2 shadow-sm px-2"><i class="fas fa-receipt"></i></span>
                <select
                    name="sunat_voucher_type"
                    id="sunat_voucher_type"
                    class="form-select form-select-sm border-0 shadow-sm rounded-2"
                    data-dynamic-options="true"
                    data-sunat-configured="{{ !empty($view_data['configured']) ? '1' : '0' }}"
                >
                    <option value="ticket" @selected(($view_data['selected_type'] ?? 'ticket') === 'ticket')>Ticket </option>
                    @if(in_array('03', $view_data['allowed_types'] ?? [], true))
                    <option value="03" @selected(($view_data['selected_type'] ?? null) === '03') @disabled(empty($view_data['configured']))>Boleta </option>
                    @endif
                    @if(in_array('01', $view_data['allowed_types'] ?? [], true))
                    <option value="01" @selected(($view_data['selected_type'] ?? null) === '01') @disabled(empty($view_data['configured']))>Factura </option>
                    @endif
                </select>
                @if(empty($view_data['configured']))
                    @php
                        $configurationMessage = trim(implode(' ', $view_data['problems'] ?? []) . ' Configure Facturación antes de emitir.');
                    @endphp
                    <button type="button"
                        id="sunat_configuration_warning"
                        class="btn btn-sm btn-outline-warning rounded-2 flex-shrink-0"
                        aria-label="Ver configuración pendiente de Facturación"
                        title="Configuración pendiente"
                        data-bs-toggle="popover"
                        data-bs-trigger="click"
                        data-bs-placement="bottom"
                        data-bs-container="body"
                        data-bs-content="{{ $configurationMessage }}">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                    </button>
                    <script>
                        (function () {
                            var warning = document.getElementById('sunat_configuration_warning');
                            var desktopPointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
                            warning.setAttribute('data-bs-trigger', desktopPointer ? 'hover focus' : 'click');
                        }());
                    </script>
                @endif
            </div>
            @if(!empty($view_data['configured']))
                <small id="sunat_voucher_info" class="form-text" style="display:none; font-weight: 500; margin-top: 4px;"></small>
            @endif
        </div>
    </div>
<input type="hidden" name="has_module_data" value="1">
