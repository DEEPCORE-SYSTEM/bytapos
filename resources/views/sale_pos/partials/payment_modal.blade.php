{{-- ============================================ --}}
{{-- MODAL DE PAGO PRINCIPAL --}}
{{-- ============================================ --}}
<div class="modal fade" tabindex="-1" role="dialog" id="modal_payment">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            {{-- Encabezado del Modal --}}
            <div class="modal-header">
                <h4 class="modal-title fs-5">{{ __('lang_v1.payment') }}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                
            </div>

            {{-- Cuerpo del Modal --}}
            <div class="modal-body">
                {{-- Sección Principal: Layout de dos columnas (Contenido izquierdo + Resumen derecho) --}}
                <div class="row">
                    {{-- Sección: Saldo Anticipado --}}
                    <div class="col-md-12 mb-3">
                        <strong>{{ __('lang_v1.advance_balance') }}:</strong> <span id="advance_balance_text"></span>
                        <input type="hidden" id="advance_balance" name="advance_balance"
                            data-error-msg="{{ __('lang_v1.required_advance_balance_not_available') }}">
                    </div>

                    {{-- Columna Izquierda: Contenido Principal del Pago --}}
                    <div class="col-md-9 order-2 order-md-1">
                        {{-- Sección: Filas de Pago --}}
                        {{-- Contenedor donde se renderizan las filas de pago (Amount, Payment Method, etc.) --}}
                        <div class="row">
                            <div id="payment_rows_div">
                                @foreach ($payment_lines as $index => $payment_line)
                                    @if ($payment_line['is_return'] == 1)
                                        @php
                                            $change_return = $payment_line;
                                        @endphp
                                        @continue
                                    @endif
                                    {{-- Incluye el partial payment_row que contiene los campos de pago --}}
                                    @include('sale_pos.partials.payment_row', [
                                        'removable' => $index > 0,
                                        'row_index' => $index,
                                        'payment_line' => $payment_line,
                                    ])
                                @endforeach
                            </div>
                            {{-- Índice oculto para controlar el número de filas de pago --}}
                            <input type="hidden" id="payment_row_index" value="{{ count($payment_lines) }}">
                        </div>

                        {{-- Sección: Botón Agregar Fila de Pago --}}
                        <div class="row">
                            <div class="col-md-12">
                                <button type="button" class="btn btn-sm btn-primary w-100" id="add-payment-row">
                                    {{ __('sale.add_payment_row') }}
                                </button>
                            </div>
                        </div>
                        <br>

                        {{-- Sección: Notas (Venta y Personal) --}}
                        <div class="row">
                            {{-- Nota de Venta --}}
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sale_note" class="form-label">{{ __('sale.sell_note') }}:</label>
                                    <textarea name="sale_note" id="sale_note" class="form-control form-control-sm" rows="3" placeholder="{{ __('sale.sell_note') }}">{{ $transaction->additional_notes ?? '' }}</textarea>
                                </div>
                            </div>
                            {{-- Nota del Personal --}}
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="staff_note" class="form-label">{{ __('sale.staff_note') }}:</label>
                                    <textarea name="staff_note" id="staff_note" class="form-control form-control-sm" rows="3"
                                        placeholder="{{ __('sale.staff_note') }}">{{ $transaction->staff_note ?? '' }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Columna Derecha: Cuadro de Resumen Anaranjado (En móvil aparece primero para visibilidad del total y vuelto) --}}
                    <div class="col-md-3 order-1 order-md-2 mb-3 mb-md-0">
                        <div class="card bg-warning text-dark">
                            <div class="card-body p-2 p-md-3">
                                <div class="row g-2 g-md-0">
                                    {{-- Total de Artículos --}}
                                    <div class="col-6 col-md-12">
                                        <small class="fw-bold d-block text-uppercase" style="font-size: 0.72rem;">{{ __('lang_v1.total_items') }}:</small>
                                        <span class="fs-5 fw-bold total_quantity">0</span>
                                    </div>
                                    {{-- Total a Pagar --}}
                                    <div class="col-6 col-md-12">
                                        <hr class="d-none d-md-block my-2">
                                        <small class="fw-bold d-block text-uppercase" style="font-size: 0.72rem;">{{ __('sale.total_payable') }}:</small>
                                        <span class="fs-5 fw-bold total_payable_span text-danger">0</span>
                                    </div>
                                    {{-- Total Pagando --}}
                                    <div class="col-6 col-md-12">
                                        <hr class="d-none d-md-block my-2">
                                        <small class="fw-bold d-block text-uppercase" style="font-size: 0.72rem;">{{ __('lang_v1.total_paying') }}:</small>
                                        <span class="fs-5 fw-bold total_paying text-primary">0</span>
                                        <input type="hidden" id="total_paying_input">
                                    </div>
                                    {{-- Cambio/Retorno --}}
                                    <div class="col-6 col-md-12">
                                        <hr class="d-none d-md-block my-2">
                                        <small class="fw-bold d-block text-uppercase" style="font-size: 0.72rem;">{{ __('lang_v1.change_return') }}:</small>
                                        <span class="fs-5 fw-bold change_return_span text-success">0</span>
                                        <input type="hidden" name="change_return"
                                            class="form-control form-control-sm change_return input_number" required id="change_return"
                                            value="{{ $change_return['amount'] ?? '' }}">
                                        @if (!empty($change_return['id']))
                                            <input type="hidden" name="change_return_id"
                                                value="{{ $change_return['id'] }}">
                                        @endif
                                    </div>
                                    {{-- Saldo Pendiente --}}
                                    <div class="col-12 col-md-12">
                                        <hr class="d-none d-md-block my-2">
                                        <small class="fw-bold d-block text-uppercase" style="font-size: 0.72rem;">{{ __('lang_v1.balance') }}:</small>
                                        <span class="fs-5 fw-bold balance_due">0</span>
                                        <input type="hidden" id="in_balance_due" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pie del Modal: Botones de Acción --}}
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
                <button type="submit" class="btn btn-sm btn-primary"
                    id="pos-save">{{ __('sale.finalize_payment') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- ============================================ --}}
{{-- MODAL DE DETALLES DE TARJETA --}}
{{-- ============================================ --}}
<div class="modal fade" tabindex="-1" role="dialog" id="card_details_modal">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            {{-- Encabezado del Modal --}}
            <div class="modal-header">
                <h4 class="modal-title fs-5">{{ __('lang_v1.card_transaction_details') }}</h4>
<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                
            </div>

            {{-- Cuerpo del Modal --}}
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        {{-- Primera Fila: Información Principal de la Tarjeta --}}
                        {{-- Número de Tarjeta --}}
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="card_number" class="form-label">{{ __('lang_v1.card_no') }}</label>
                                <input type="text" class="form-control form-control-sm" id="card_number"
                                    placeholder="{{ __('lang_v1.card_no') }}" autofocus>
                            </div>
                        </div>
                        {{-- Nombre del Titular --}}
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="card_holder_name" class="form-label">{{ __('lang_v1.card_holder_name') }}</label>
                                <input type="text" class="form-control form-control-sm" id="card_holder_name"
                                    placeholder="{{ __('lang_v1.card_holder_name') }}">
                            </div>
                        </div>
                        {{-- Número de Transacción --}}
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="card_transaction_number" class="form-label">{{ __('lang_v1.card_transaction_no') }}</label>
                                <input type="text" class="form-control form-control-sm" id="card_transaction_number"
                                    placeholder="{{ __('lang_v1.card_transaction_no') }}">
                            </div>
                        </div>
                        <div class="clearfix"></div>

                        {{-- Segunda Fila: Detalles Adicionales de la Tarjeta --}}
                        {{-- Tipo de Tarjeta --}}
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="card_type" class="form-label">{{ __('lang_v1.card_type') }}</label>
                                <select class="form-select form-select-sm select2 w-100" id="card_type">
                                    <option value="visa">Visa</option>
                                    <option value="master">MasterCard</option>
                                </select>
                            </div>
                        </div>
                        {{-- Mes de Expiración --}}
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="card_month" class="form-label">{{ __('lang_v1.month') }}</label>
                                <input type="text" class="form-control form-control-sm" id="card_month"
                                    placeholder="{{ __('lang_v1.month') }}">
                            </div>
                        </div>
                        {{-- Año de Expiración --}}
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="card_year" class="form-label">{{ __('lang_v1.year') }}</label>
                                <input type="text" class="form-control form-control-sm" id="card_year"
                                    placeholder="{{ __('lang_v1.year') }}">
                            </div>
                        </div>
                        {{-- Código de Seguridad (CVV) --}}
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="card_security" class="form-label">{{ __('lang_v1.security_code') }}</label>
                                <input type="text" class="form-control form-control-sm" id="card_security"
                                    placeholder="{{ __('lang_v1.security_code') }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pie del Modal: Botón de Finalizar Pago --}}
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-primary"
                    id="pos-save-card">{{ __('sale.finalize_payment') }}</button>
            </div>
        </div>
    </div>
</div>
