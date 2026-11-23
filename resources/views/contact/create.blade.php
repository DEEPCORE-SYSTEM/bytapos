<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        @php
            $form_id = 'contact_add_form';
            if (isset($quick_add)) {
                $form_id = 'quick_add_contact';
            }
            if (isset($store_action)) {
                $url = $store_action;
                $type = 'lead';
                $customer_groups = [];
            } else {
                $url = action('ContactController@store');
                $type = isset($selected_type) ? $selected_type : '';
                $sources = [];
                $life_stages = [];
                $users = [];
            }
        @endphp
        <form action="{{ $url }}" method="post" id="{{ $form_id }}">
            @csrf
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('contact.add_contact')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                {{-- Radios ocultos: se activan automáticamente según la identidad SUNAT --}}
                <div style="display:none;">
                    <input class="form-check-input" type="radio" name="contact_type_radio" id="inlineRadio1" value="individual">
                    <input class="form-check-input" type="radio" name="contact_type_radio" id="inlineRadio2" value="business">
                </div>

                {{-- FILA 1: Identificación --}}
                <div class="row">
                    <div class="col-md-3 contact_type_div">
                        <div class="mb-3">
                            <label for="contact_type" class="form-label">{{ __('contact.contact_type') . ':*' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <select name="type" id="contact_type" class="form-select form-select-sm" required>
                                    <option value="" disabled selected>{{ __('messages.please_select') }}</option>
                                    @foreach ($types as $key => $value)
                                        <option value="{{ $key }}" @if ($type == $key) selected @endif>{{ $value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="sunat_document_type" class="form-label">Tipo de documento:</label>
                            <select name="sunat_document_type" id="sunat_document_type"
                                class="form-select form-select-sm" aria-label="Tipo de documento SUNAT">
                                @foreach (\App\Models\Contact::SUNAT_DOCUMENT_TYPES as $code => $label)
                                    <option value="{{ $code }}" @selected((string) old('sunat_document_type', '0') === (string) $code)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="tax_number" class="form-label">Número de documento:</label>
                            <div class="input-group input-group-sm">
                                <input class="form-control form-control-sm" placeholder="Seleccione un tipo de documento"
                                    name="tax_number" type="text" id="tax_number"
                                    value="{{ old('tax_number') }}" maxlength="20" autocomplete="off">
                                <button type="button" class="btn btn-sm btn-info" id="consultar_sunat"
                                        style="display:none;" title="Consultar documento" aria-label="Consultar documento">
                                        <i class="fa fa-search" aria-hidden="true"></i>
                                    </button>
                            </div>
                            <div id="sunat_loading" class="text-center" style="display:none; margin-top:4px;">
                                <i class="fa fa-spinner fa-spin"></i> Consultando...
                            </div>
                            <div id="sunat_result" class="alert" style="display:none; margin-top:4px; padding:5px 10px; margin-bottom:0;"></div>
                        </div>
                    </div>
                    <div class="col-md-4 customer_fields">
                        <div class="mb-3">
                            <label for="customer_group_id" class="form-label">{{ __('lang_v1.customer_group') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-users"></i></span>
                                <select name="customer_group_id" id="customer_group_id" class="form-select form-select-sm">
                                    @foreach ($customer_groups as $key => $value)
                                        <option value="{{ $key }}">{{ $value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- FILA 2: Nombre (varía según tipo) --}}
                <div class="row">
                    {{-- Empresa --}}
                    <div class="col-md-8 business" style="display:none;">
                        <div class="mb-3">
                            <label for="supplier_business_name" class="form-label">{{ __('business.business_name') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-briefcase"></i></span>
                                <input type="text" name="supplier_business_name" id="supplier_business_name"
                                    class="form-control form-control-sm" placeholder="{{ __('business.business_name') }}">
                            </div>
                        </div>
                    </div>
                    {{-- Persona --}}
                    <div class="col-md-2 individual" style="display:none;">
                        <div class="mb-3">
                            <label for="prefix" class="form-label">{{ __('business.prefix') . ':' }}</label>
                            <input type="text" name="prefix" id="prefix" class="form-control form-control-sm"
                                placeholder="{{ __('business.prefix_placeholder') }}">
                        </div>
                    </div>
                    <div class="col-md-3 individual" style="display:none;">
                        <div class="mb-3">
                            <label for="first_name" class="form-label">{{ __('business.first_name') . ':*' }}</label>
                            <input type="text" name="first_name" id="first_name" class="form-control form-control-sm" required
                                placeholder="{{ __('business.first_name') }}" autocomplete="given-name">
                        </div>
                    </div>
                    <div class="col-md-3 individual" style="display:none;">
                        <div class="mb-3">
                            <label for="middle_name" class="form-label">{{ __('lang_v1.middle_name') . ':' }}</label>
                            <input type="text" name="middle_name" id="middle_name" class="form-control form-control-sm"
                                placeholder="{{ __('lang_v1.middle_name') }}" autocomplete="additional-name">
                        </div>
                    </div>
                    <div class="col-md-4 individual" style="display:none;">
                        <div class="mb-3">
                            <label for="last_name" class="form-label">{{ __('business.last_name') . ':' }}</label>
                            <input type="text" name="last_name" id="last_name" class="form-control form-control-sm"
                                placeholder="{{ __('business.last_name') }}" autocomplete="family-name">
                        </div>
                    </div>
                </div>

                {{-- FILA 3: Contacto --}}
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="mobile" class="form-label">{{ __('contact.mobile') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-mobile"></i></span>
                                <input type="text" name="mobile" id="mobile" class="form-control form-control-sm"
                                    placeholder="{{ __('contact.mobile') }}" autocomplete="tel">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="alternate_number" class="form-label">{{ __('contact.alternate_contact_number') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                <input type="text" name="alternate_number" id="alternate_number"
                                    class="form-control form-control-sm" placeholder="{{ __('contact.alternate_contact_number') }}" autocomplete="tel">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="landline" class="form-label">{{ __('contact.landline') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                <input type="text" name="landline" id="landline" class="form-control form-control-sm"
                                    placeholder="{{ __('contact.landline') }}" autocomplete="tel">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="email" class="form-label">{{ __('business.email') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-envelope"></i></span>
                                <input type="email" name="email" id="email" class="form-control form-control-sm"
                                    placeholder="{{ __('business.email') }}" autocomplete="email">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- FILA 4: Fecha nacimiento + CRM --}}
                <div class="row">
                    <div class="col-sm-4 individual" style="display:none;">
                        <div class="mb-3">
                            <label for="dob" class="form-label">{{ __('lang_v1.dob') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                <input type="text" name="dob" id="dob"
                                    class="form-control form-control-sm dob-date-picker" placeholder="{{ __('lang_v1.dob') }}"
                                    readonly>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 lead_additional_div">
                        <div class="mb-3">
                            <label for="crm_source" class="form-label">{{ __('lang_v1.source') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fas fa fa-search"></i></span>
                                <select name="crm_source" id="crm_source" class="form-select form-select-sm"
                                    placeholder="{{ __('messages.please_select') }}">
                                    @foreach ($sources as $key => $value)
                                        <option value="{{ $key }}">{{ $value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 lead_additional_div">
                        <div class="mb-3">
                            <label for="crm_life_stage" class="form-label">{{ __('lang_v1.life_stage') . ':' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fas fa fa-life-ring"></i></span>
                                <select name="crm_life_stage" id="crm_life_stage" class="form-select form-select-sm"
                                    placeholder="{{ __('messages.please_select') }}">
                                    @foreach ($life_stages as $key => $value)
                                        <option value="{{ $key }}">{{ $value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 lead_additional_div">
                        <div class="mb-3">
                            <label for="user_id" class="form-label">{{ __('lang_v1.assigned_to') . ':*' }}</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="fa fa-user"></i></span>
                                <select name="user_id[]" id="user_id" class="form-select form-select-sm select2 w-100" multiple
                                    required style="width: 100%;">
                                    @foreach ($users as $key => $value)
                                        <option value="{{ $key }}">{{ $value }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <button type="button" class="btn btn-sm btn-primary d-block mx-auto more_btn"
                            data-bs-toggle="collapse" data-bs-target="#more_div" aria-controls="more_div"
                            aria-expanded="false">@lang('lang_v1.more_info') <i class="fa fa-chevron-down"></i></button>
                    </div>
                    <div id="more_div" class="row collapse">
                        <input type="hidden" name="position" id="position">
                        <div class="col-md-12">
                            <hr />
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="contact_id" class="form-label">{{ __('lang_v1.contact_id') . ':' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-id-badge"></i>
                                    </span>
                                    <input type="text" name="contact_id" id="contact_id" class="form-control form-control-sm"
                                        value="{{ old('contact_id') }}"
                                        placeholder="{{ __('lang_v1.contact_id') }}">
                                </div>
                                <p class="form-text">@lang('lang_v1.leave_empty_to_autogenerate')</p>
                            </div>
                        </div>
                        <div class="col-md-4 opening_balance">
                            <div class="mb-3">
                                <label for="opening_balance" class="form-label">{{ __('lang_v1.opening_balance') . ':' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fas fa-money-bill-alt"></i>
                                    </span>
                                    <input type="text" name="opening_balance" id="opening_balance" value="0"
                                        class="form-control form-control-sm input_number">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 pay_term">
                            <div class="mb-3">
                                <div>
                                    <label for="pay_term_number" class="form-label">{{ __('contact.pay_term') . ':' }}</label>
                                    @show_tooltip(__('tooltip.pay_term'))
                                    <div class="input-group input-group-sm">
                                    <input type="number" name="pay_term_number" id="pay_term_number"
                                        class="form-control form-control-sm"
                                        placeholder="{{ __('contact.pay_term') }}">
                                    <select name="pay_term_type" class="form-select form-select-sm"
                                        placeholder="{{ __('messages.please_select') }}">
                                        <option value="months">{{ __('lang_v1.months') }}</option>
                                        <option value="days">{{ __('lang_v1.days') }}</option>
                                    </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        @php
                            $common_settings = session()->get('business.common_settings');
                            $default_credit_limit = !empty($common_settings['default_credit_limit'])
                                ? $common_settings['default_credit_limit']
                                : null;
                        @endphp
                        <div class="col-md-4 customer_fields">
                            <div class="mb-3">
                                <label for="credit_limit" class="form-label">{{ __('lang_v1.credit_limit') . ':' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fas fa-money-bill-alt"></i>
                                    </span>
                                    <input type="text" name="credit_limit" id="credit_limit"
                                        value="{{ $default_credit_limit ?? null }}"
                                        class="form-control form-control-sm input_number">
                                </div>
                                <p class="form-text">@lang('lang_v1.credit_limit_help')</p>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <hr />
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="address_line_1" class="form-label">{{ __('lang_v1.address_line_1') . ':' }}</label>
                                <input type="text" name="address_line_1" id="address_line_1" class="form-control form-control-sm"
                                    placeholder="{{ __('lang_v1.address_line_1') }}" rows="3">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="address_line_2" class="form-label">{{ __('lang_v1.address_line_2') . ':' }}</label>
                                <input type="text" name="address_line_2" id="address_line_2" class="form-control form-control-sm"
                                    placeholder="{{ __('lang_v1.address_line_2') }}" rows="3">
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="city" class="form-label">{{ __('business.city') . ':' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-map-marker"></i>
                                    </span>
                                    <input type="text" name="city" id="city" class="form-control form-control-sm"
                                        placeholder="{{ __('business.city') }}" autocomplete="address-level2">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="state" class="form-label">{{ __('business.state') . ':' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-map-marker"></i>
                                    </span>
                                    <input type="text" name="state" id="state" class="form-control form-control-sm"
                                        placeholder="{{ __('business.state') }}" autocomplete="address-level1">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="country" class="form-label">{{ __('business.country') . ':' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-globe"></i>
                                    </span>
                                    <input type="text" name="country" id="country" class="form-control form-control-sm"
                                        placeholder="{{ __('business.country') }}" autocomplete="country">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="zip_code" class="form-label">{{ __('business.zip_code') . ':' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-map-marker"></i>
                                    </span>
                                    <input type="text" name="zip_code" id="zip_code" class="form-control form-control-sm"
                                        placeholder="{{ __('business.zip_code_placeholder') }}">
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-md-12">
                            <hr />
                        </div>
                        @php
                            $custom_labels = json_decode(session('business.custom_labels'), true);
                            $contact_custom_field1 = !empty($custom_labels['contact']['custom_field_1'])
                                ? $custom_labels['contact']['custom_field_1']
                                : __('lang_v1.contact_custom_field1');
                            $contact_custom_field2 = !empty($custom_labels['contact']['custom_field_2'])
                                ? $custom_labels['contact']['custom_field_2']
                                : __('lang_v1.contact_custom_field2');
                            $contact_custom_field3 = !empty($custom_labels['contact']['custom_field_3'])
                                ? $custom_labels['contact']['custom_field_3']
                                : __('lang_v1.contact_custom_field3');
                            $contact_custom_field4 = !empty($custom_labels['contact']['custom_field_4'])
                                ? $custom_labels['contact']['custom_field_4']
                                : __('lang_v1.contact_custom_field4');
                            $contact_custom_field5 = !empty($custom_labels['contact']['custom_field_5'])
                                ? $custom_labels['contact']['custom_field_5']
                                : __('lang_v1.custom_field', ['number' => 5]);
                            $contact_custom_field6 = !empty($custom_labels['contact']['custom_field_6'])
                                ? $custom_labels['contact']['custom_field_6']
                                : __('lang_v1.custom_field', ['number' => 6]);
                            $contact_custom_field7 = !empty($custom_labels['contact']['custom_field_7'])
                                ? $custom_labels['contact']['custom_field_7']
                                : __('lang_v1.custom_field', ['number' => 7]);
                            $contact_custom_field8 = !empty($custom_labels['contact']['custom_field_8'])
                                ? $custom_labels['contact']['custom_field_8']
                                : __('lang_v1.custom_field', ['number' => 8]);
                            $contact_custom_field9 = !empty($custom_labels['contact']['custom_field_9'])
                                ? $custom_labels['contact']['custom_field_9']
                                : __('lang_v1.custom_field', ['number' => 9]);
                            $contact_custom_field10 = !empty($custom_labels['contact']['custom_field_10'])
                                ? $custom_labels['contact']['custom_field_10']
                                : __('lang_v1.custom_field', ['number' => 10]);
                        @endphp
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field1" class="form-label">{{ $contact_custom_field1 . ':' }}</label>
                                <input type="text" name="custom_field1" id="custom_field1" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field1 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field2" class="form-label">{{ $contact_custom_field2 . ':' }}</label>
                                <input type="text" name="custom_field2" id="custom_field2" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field2 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field3" class="form-label">{{ $contact_custom_field3 . ':' }}</label>
                                <input type="text" name="custom_field3" id="custom_field3" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field3 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field4" class="form-label">{{ $contact_custom_field4 . ':' }}</label>
                                <input type="text" name="custom_field4" id="custom_field4" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field4 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field5" class="form-label">{{ $contact_custom_field5 . ':' }}</label>
                                <input type="text" name="custom_field5" id="custom_field5" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field5 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field6" class="form-label">{{ $contact_custom_field6 . ':' }}</label>
                                <input type="text" name="custom_field6" id="custom_field6" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field6 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field7" class="form-label">{{ $contact_custom_field7 . ':' }}</label>
                                <input type="text" name="custom_field7" id="custom_field7" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field7 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field8" class="form-label">{{ $contact_custom_field8 . ':' }}</label>
                                <input type="text" name="custom_field8" id="custom_field8" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field8 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field9" class="form-label">{{ $contact_custom_field9 . ':' }}</label>
                                <input type="text" name="custom_field9" id="custom_field9" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field9 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field10" class="form-label">{{ $contact_custom_field10 . ':' }}</label>
                                <input type="text" name="custom_field10" id="custom_field10" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field10 }}">
                            </div>
                        </div>
                        <div class="col-md-12 shipping_addr_div">
                            <hr>
                        </div>
                        <div class="col-md-8 offset-md-2 shipping_addr_div mb-2">
                            <strong>{{ __('lang_v1.shipping_address') }}</strong><br>
                            <input type="text" name="shipping_address" id="shipping_address" class="form-control form-control-sm"
                                placeholder="{{ __('lang_v1.search_address') }}" autocomplete="street-address">
                            <div class="mb-2" id="map"></div>
                        </div>
                        @php
                            $shipping_custom_label_1 = !empty($custom_labels['shipping']['custom_field_1'])
                                ? $custom_labels['shipping']['custom_field_1']
                                : '';
                            $shipping_custom_label_2 = !empty($custom_labels['shipping']['custom_field_2'])
                                ? $custom_labels['shipping']['custom_field_2']
                                : '';
                            $shipping_custom_label_3 = !empty($custom_labels['shipping']['custom_field_3'])
                                ? $custom_labels['shipping']['custom_field_3']
                                : '';
                            $shipping_custom_label_4 = !empty($custom_labels['shipping']['custom_field_4'])
                                ? $custom_labels['shipping']['custom_field_4']
                                : '';
                            $shipping_custom_label_5 = !empty($custom_labels['shipping']['custom_field_5'])
                                ? $custom_labels['shipping']['custom_field_5']
                                : '';
                        @endphp
                        @if (!empty($custom_labels['shipping']['is_custom_field_1_contact_default']) && !empty($shipping_custom_label_1))
                            @php
                                $label_1 = $shipping_custom_label_1 . ':';
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_custom_field_1" class="form-label">{{ $label_1 }}</label>
                                    <input type="text"
                                        name="shipping_custom_field_details[shipping_custom_field_1]"
                                        id="shipping_custom_field_1" class="form-control form-control-sm"
                                        placeholder="{{ $shipping_custom_label_1 }}">
                                </div>
                            </div>
                        @endif
                        @if (!empty($custom_labels['shipping']['is_custom_field_2_contact_default']) && !empty($shipping_custom_label_2))
                            @php
                                $label_2 = $shipping_custom_label_2 . ':';
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_custom_field_2" class="form-label">{{ $label_2 }}</label>
                                    <input type="text"
                                        name="shipping_custom_field_details[shipping_custom_field_2]"
                                        id="shipping_custom_field_2" class="form-control form-control-sm"
                                        placeholder="{{ $shipping_custom_label_2 }}">
                                </div>
                            </div>
                        @endif
                        @if (!empty($custom_labels['shipping']['is_custom_field_3_contact_default']) && !empty($shipping_custom_label_3))
                            @php
                                $label_3 = $shipping_custom_label_3 . ':';
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_custom_field_3" class="form-label">{{ $label_3 }}</label>
                                    <input type="text"
                                        name="shipping_custom_field_details[shipping_custom_field_3]"
                                        id="shipping_custom_field_3" class="form-control form-control-sm"
                                        placeholder="{{ $shipping_custom_label_3 }}">
                                </div>
                            </div>
                        @endif
                        @if (!empty($custom_labels['shipping']['is_custom_field_4_contact_default']) && !empty($shipping_custom_label_4))
                            @php
                                $label_4 = $shipping_custom_label_4 . ':';
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_custom_field_4" class="form-label">{{ $label_4 }}</label>
                                    <input type="text"
                                        name="shipping_custom_field_details[shipping_custom_field_4]"
                                        id="shipping_custom_field_4" class="form-control form-control-sm"
                                        placeholder="{{ $shipping_custom_label_4 }}">
                                </div>
                            </div>
                        @endif
                        @if (!empty($custom_labels['shipping']['is_custom_field_5_contact_default']) && !empty($shipping_custom_label_5))
                            @php
                                $label_5 = $shipping_custom_label_5 . ':';
                            @endphp
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="shipping_custom_field_5" class="form-label">{{ $label_5 }}</label>
                                    <input type="text"
                                        name="shipping_custom_field_details[shipping_custom_field_5]"
                                        id="shipping_custom_field_5" class="form-control form-control-sm"
                                        placeholder="{{ $shipping_custom_label_5 }}">
                                </div>
                            </div>
                        @endif
                        @if (!empty($common_settings['is_enabled_export']))
                            <div class="col-md-12 mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_export" class="form-check-input"
                                        id="is_customer_export">
                                    <label class="form-check-label" for="is_customer_export">@lang('lang_v1.is_export')</label>
                                </div>
                            </div>
                            @php
                                $i = 1;
                            @endphp
                            @for ($i; $i <= 6; $i++)
                                <div class="col-md-4 export_div" style="display: none;">
                                    <div class="mb-3">
                                        <label
                                            for="export_custom_field_{{ $i }}">{{ __('lang_v1.export_custom_field' . $i) . ':' }}</label>
                                        <input type="text" name="export_custom_field_{{ $i }}"
                                            id="export_custom_field_{{ $i }}" class="form-control form-control-sm"
                                            placeholder="{{ __('lang_v1.export_custom_field' . $i) }}">
                                    </div>
                                </div>
                            @endfor
                        @endif
                    </div>
                </div>
                @include('layouts.partials.module_form_part')
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">@lang('messages.save')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
            </div>
        </form>
    </div>
</div>
<script>
    (function() {
        function initContactForm() {
            if (typeof window.jQuery === 'undefined' || typeof window.$ === 'undefined') {
                // Esperar a que jQuery esté disponible
                if (typeof window.waitForJQuery === 'function') {
                    window.waitForJQuery(initContactForm);
                } else {
                    setTimeout(initContactForm, 100);
                }
                return;
            }

            var $ = window.jQuery;

            $(document).ready(function() {
                var documentConfig = {
                    '0': {
                        placeholder: 'Cliente sin documento de identidad',
                        maxlength: 20,
                        lookup: null,
                        label: 'documento'
                    },
                    '1': {
                        placeholder: 'Ingrese DNI (8 dígitos)',
                        maxlength: 8,
                        lookup: 'dni',
                        label: 'DNI'
                    },
                    '4': {
                        placeholder: 'Ingrese carné de extranjería',
                        maxlength: 20,
                        lookup: null,
                        label: 'carné de extranjería'
                    },
                    '6': {
                        placeholder: 'Ingrese RUC (11 dígitos)',
                        maxlength: 11,
                        lookup: 'ruc',
                        label: 'RUC'
                    },
                    '7': {
                        placeholder: 'Ingrese pasaporte',
                        maxlength: 20,
                        lookup: null,
                        label: 'pasaporte'
                    }
                };

                function configureDocumentType(clearNumber) {
                    var documentType = $('#sunat_document_type').val();
                    var config = documentConfig[documentType] || documentConfig['0'];
                    var $taxNumber = $('#tax_number');

                    $taxNumber
                        .attr('placeholder', config.placeholder)
                        .attr('maxlength', config.maxlength)
                        .attr('inputmode', documentType === '1' || documentType === '6' ? 'numeric' : 'text')
                        .prop('readonly', documentType === '0');

                    if (clearNumber || documentType === '0') {
                        $taxNumber.val('');
                    }

                    $('#consultar_sunat').toggle(Boolean(config.lookup));

                    var partyType = documentType === '6' ? 'business' : 'individual';
                    $('input[name="contact_type_radio"][value="' + partyType + '"]')
                        .prop('checked', true)
                        .trigger('change');
                    $('#supplier_business_name').prop('required', partyType === 'business');
                    $('#first_name').prop('required', partyType === 'individual');
                    $('.business').toggle(partyType === 'business');
                    $('.individual').toggle(partyType === 'individual');
                    hideSunatResult();
                }

                $('#sunat_document_type')
                    .off('change.sunatIdentity')
                    .on('change.sunatIdentity', function() {
                        configureDocumentType(true);
                    });

                $('#tax_number')
                    .off('input.sunatIdentity')
                    .on('input.sunatIdentity', function() {
                        var documentType = $('#sunat_document_type').val();
                        if (documentType === '1' || documentType === '6') {
                            this.value = this.value.replace(/\D/g, '');
                        } else {
                            this.value = this.value.toUpperCase().replace(/[^A-Z0-9-]/g, '');
                        }
                    });

                configureDocumentType(false);

                $('#consultar_sunat').click(function() {
                    var documentType = $('#sunat_document_type').val();
                    var config = documentConfig[documentType] || documentConfig['0'];
                    var tipo = config.lookup;
                    var numero = $('#tax_number').val().trim();

                    if (!tipo) {
                        showSunatResult('La consulta automática solo está disponible para DNI y RUC.', 'warning');
                        return;
                    }

                    if (!numero || numero.length !== config.maxlength) {
                        showSunatResult(
                            'El ' + config.label + ' debe tener ' + config.maxlength + ' dígitos',
                            'danger'
                        );
                        return;
                    }

                    consultarSunat(tipo, numero);
                });

                function consultarSunat(tipo, numero) {
                    showSunatLoading(true);
                    hideSunatResult();
                    var sunatUrls = {
                        ruc: @json(route('sunat.web.ruc')),
                        dni: @json(route('sunat.web.dni'))
                    };
                    $.ajax({
                        url: sunatUrls[tipo],
                        method: 'POST',
                        data: {
                            [tipo]: numero,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            showSunatLoading(false);
                            if (response.success) {
                                llenarFormularioConDatos(response.data, tipo);
                                showSunatResult('Datos obtenidos mediante el servicio externo de consulta RUC/DNI.', 'success');
                            } else {
                                showSunatResult('Error: ' + response.message, 'danger');
                            }
                        },
                        error: function(xhr) {
                            showSunatLoading(false);
                            var errorMsg = 'Error de conexión';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            showSunatResult('Error: ' + errorMsg, 'danger');
                        }
                    });
                }

                function llenarFormularioConDatos(datos, tipo) {
                    if (tipo === 'ruc') {
                        $('#sunat_document_type').val(datos.sunat_document_type || '6');
                        $('#tax_number').val(datos.tax_number || datos.ruc || '');
                        $('#supplier_business_name').val(datos.supplier_business_name || datos.name || '');
                        if (datos.mobile) $('input[name="mobile"]').val(datos.mobile);
                        if (datos.email) $('input[name="email"]').val(datos.email);
                        if (datos.address_line_1) $('input[name="address_line_1"]').val(datos.address_line_1);
                        if (datos.city) $('input[name="city"]').val(datos.city);
                        if (datos.state) $('input[name="state"]').val(datos.state);
                        if (datos.country) $('input[name="country"]').val(datos.country);
                        if (datos.zip_code) $('input[name="zip_code"]').val(datos.zip_code);
                        $('input[name="contact_type_radio"][value="business"]').prop('checked', true);
                        $('.business').show();
                        $('.individual').hide();
                        $('input[name="contact_type_radio"][value="business"]').trigger('change');
                    } else if (tipo === 'dni') {
                        $('#sunat_document_type').val(datos.sunat_document_type || '1');
                        $('#tax_number').val(datos.tax_number || datos.dni || '');
                        $('#first_name').val(datos.first_name || '');
                        $('#middle_name').val(datos.middle_name || '');
                        $('#last_name').val(datos.last_name || '');
                        $('input[name="contact_type_radio"][value="individual"]').prop('checked', true);
                        $('.individual').show();
                        $('.business').hide();
                        $('input[name="contact_type_radio"][value="individual"]').trigger('change');
                    }
                }

                function showSunatLoading(show) {
                    if (show) {
                        $('#sunat_loading').show();
                        $('#consultar_sunat').prop('disabled', true);
                    } else {
                        $('#sunat_loading').hide();
                        $('#consultar_sunat').prop('disabled', false);
                    }
                }

                function showSunatResult(message, type) {
                    $('#sunat_result')
                        .removeClass('alert-success alert-danger alert-warning alert-info')
                        .addClass('alert-' + type)
                        .html(message)
                        .show();
                    setTimeout(function() {
                        hideSunatResult();
                    }, 5000);
                }

                function hideSunatResult() {
                    $('#sunat_result').hide();
                }
            });
        }

        // Iniciar cuando el DOM esté listo
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initContactForm);
        } else {
            initContactForm();
        }
    })();
</script>
