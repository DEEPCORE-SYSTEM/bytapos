<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        @php
            if (isset($update_action)) {
                $url = $update_action;
                $customer_groups = [];
                $opening_balance = 0;
                $lead_users = $contact->leadUsers->pluck('id');
            } else {
                $url = action('ContactController@update', [$contact->id]);
                $sources = [];
                $life_stages = [];
                $users = [];
                $lead_users = [];
            }
            $selected_sunat_document_type = old(
                'sunat_document_type',
                $contact->sunat_document_type ?: \App\Models\Contact::inferSunatDocumentType($contact->tax_number)
            );
        @endphp
        <form action="{{ $url }}" method="POST" id="contact_edit_form">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('contact.edit_contact')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="contact_type" class="form-label">{{ __('contact.contact_type') }}:*</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-user"></i>
                                </span>
                                <select name="type" id="contact_type" class="form-select form-select-sm" required>
                                    <option value="">{{ __('messages.please_select') }}</option>
                                    @foreach ($types as $key => $value)
                                        <option value="{{ $key }}"
                                            {{ $contact->type == $key ? 'selected' : '' }}>
                                            {{ $value }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mt-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contact_type_radio" id="inlineRadio1" value="individual"
                                @checked(empty($contact->supplier_business_name))>
                            <label class="form-check-label" for="inlineRadio1">@lang('lang_v1.individual')</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="contact_type_radio" id="inlineRadio2" value="business"
                                @checked(!empty($contact->supplier_business_name))>
                            <label class="form-check-label" for="inlineRadio2">@lang('business.business')</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="contact_id" class="form-label">{{ __('lang_v1.contact_id') }}:</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-id-badge"></i>
                                </span>
                                <input type="hidden" id="hidden_id" value="{{ $contact->id }}">
                                <input type="text" name="contact_id" id="contact_id"
                                    value="{{ old('contact_id', $contact->contact_id) }}" class="form-control form-control-sm"
                                    placeholder="{{ __('lang_v1.contact_id') }}">
                            </div>
                            <p class="form-text">
                                @lang('lang_v1.leave_empty_to_autogenerate')
                            </p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="sunat_document_type" class="form-label">Tipo de documento (SUNAT Cat. 06):</label>
                            <select name="sunat_document_type" id="sunat_document_type" class="form-select form-select-sm">
                                @foreach (\App\Models\Contact::SUNAT_DOCUMENT_TYPES as $code => $label)
                                    <option value="{{ $code }}" @selected((string) $selected_sunat_document_type === (string) $code)>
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
                                <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                                <input type="text" name="tax_number" id="tax_number" class="form-control form-control-sm"
                                    maxlength="20" value="{{ old('tax_number', $contact->tax_number) }}"
                                    placeholder="Número de documento SUNAT" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 customer_fields">
                        <div class="mb-3">
                            <label for="customer_group_id" class="form-label">{{ __('lang_v1.customer_group') }}:</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-users"></i>
                                </span>
                                <select name="customer_group_id" id="customer_group_id" class="form-select form-select-sm">
                                    @foreach ($customer_groups as $id => $group)
                                        <option value="{{ $id }}"
                                            {{ $contact->customer_group_id == $id ? 'selected' : '' }}>
                                            {{ $group }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="clearfix customer_fields"></div>
                    <div class="col-md-4 business">
                        <div class="mb-3">
                            <label for="supplier_business_name" class="form-label">{{ __('business.business_name') }}:</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">
                                    <i class="fa fa-briefcase"></i>
                                </span>
                                <input type="text" name="supplier_business_name" id="supplier_business_name"
                                    value="{{ old('supplier_business_name', $contact->supplier_business_name) }}" class="form-control form-control-sm"
                                    placeholder="{{ __('business.business_name') }}">
                            </div>
                        </div>
                    </div>
                    <div class="clearfix"></div>
                    <div class="col-md-3 individual">
                        <div class="mb-3">
                            <label for="prefix" class="form-label">{{ __('business.prefix') }}:</label>
                            <input type="text" name="prefix" id="prefix" value="{{ $contact->prefix }}"
                                class="form-control form-control-sm" placeholder="{{ __('business.prefix_placeholder') }}">
                        </div>
                    </div>
                    <div class="col-md-3 individual">
                        <div class="mb-3">
                            <label for="first_name" class="form-label">{{ __('business.first_name') }}:*</label>
                            <input type="text" name="first_name" id="first_name" value="{{ $contact->first_name }}"
                                class="form-control form-control-sm" required placeholder="{{ __('business.first_name') }}"
                                autocomplete="given-name">
                        </div>
                    </div>
                        <div class="col-md-3 individual">
                            <div class="mb-3">
                                <label for="middle_name" class="form-label">{{ __('lang_v1.middle_name') }}:</label>
                                <input type="text" name="middle_name" id="middle_name"
                                    value="{{ $contact->middle_name }}" class="form-control form-control-sm"
                                    placeholder="{{ __('lang_v1.middle_name') }}" autocomplete="additional-name">
                            </div>
                        </div>
                        <div class="col-md-3 individual">
                            <div class="mb-3">
                                <label for="last_name" class="form-label">{{ __('business.last_name') }}:</label>
                                <input type="text" name="last_name" id="last_name"
                                    value="{{ $contact->last_name }}" class="form-control form-control-sm"
                                    placeholder="{{ __('business.last_name') }}" autocomplete="family-name">
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="mobile" class="form-label">{{ __('contact.mobile') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-mobile"></i>
                                    </span>
                                    <input type="text" name="mobile" id="mobile"
                                        value="{{ $contact->mobile }}" class="form-control form-control-sm"
                                        placeholder="{{ __('contact.mobile') }}" autocomplete="tel">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="alternate_number" class="form-label">{{ __('contact.alternate_contact_number') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-phone"></i>
                                    </span>
                                    <input type="text" name="alternate_number" id="alternate_number"
                                        value="{{ $contact->alternate_number }}" class="form-control form-control-sm"
                                        placeholder="{{ __('contact.alternate_contact_number') }}"
                                        autocomplete="tel">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="landline" class="form-label">{{ __('contact.landline') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-phone"></i>
                                    </span>
                                    <input type="text" name="landline" id="landline"
                                        value="{{ $contact->landline }}" class="form-control form-control-sm"
                                        placeholder="{{ __('contact.landline') }}" autocomplete="tel">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="email" class="form-label">{{ __('business.email') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-envelope"></i>
                                    </span>
                                    <input type="email" name="email" id="email"
                                        value="{{ $contact->email }}" class="form-control form-control-sm"
                                        placeholder="{{ __('business.email') }}" autocomplete="email">
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="mb-3 individual">
                                <label for="dob" class="form-label">{{ __('lang_v1.dob') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-calendar"></i>
                                    </span>
                                    <input type="text" name="dob" id="dob"
                                        value="{{ !empty($contact->dob) ? format_date($contact->dob) : '' }}"
                                        class="form-control form-control-sm dob-date-picker" placeholder="{{ __('lang_v1.dob') }}"
                                        readonly>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 lead_additional_div">
                            <div class="mb-3">
                                <label for="crm_source" class="form-label">{{ __('lang_v1.source') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <select name="crm_source" id="crm_source" class="form-select form-select-sm">
                                        <option value="">{{ __('messages.please_select') }}</option>
                                        @foreach ($sources as $key => $value)
                                            <option value="{{ $key }}"
                                                {{ $contact->crm_source == $key ? 'selected' : '' }}>
                                                {{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 lead_additional_div">
                            <div class="mb-3">
                                <label for="crm_life_stage" class="form-label">{{ __('lang_v1.life_stage') }}:</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fas fa-life-ring"></i>
                                    </span>
                                    <select name="crm_life_stage" id="crm_life_stage" class="form-select form-select-sm">
                                        <option value="">{{ __('messages.please_select') }}</option>
                                        @foreach ($life_stages as $key => $value)
                                            <option value="{{ $key }}"
                                                {{ $contact->crm_life_stage == $key ? 'selected' : '' }}>
                                                {{ $value }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 lead_additional_div">
                            <div class="mb-3">
                                <label for="user_id" class="form-label">{{ __('lang_v1.assigned_to') }}:*</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">
                                        <i class="fa fa-user"></i>
                                    </span>
                                    <select name="user_id[]" id="user_id" class="form-select form-select-sm select2 w-100" multiple
                                        required style="width: 100%;">
                                        @foreach ($users as $key => $value)
                                            <option value="{{ $key }}"
                                                {{ in_array($key, $lead_users) ? 'selected' : '' }}>
                                                {{ $value }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <button type="button" class="btn btn-sm btn-primary d-block mx-auto more_btn"
                                data-bs-toggle="collapse" data-bs-target="#more_div" aria-controls="more_div"
                                aria-expanded="false">@lang('lang_v1.more_info') <i class="fa fa-chevron-down"></i></button>
                        </div>
                        <div id="more_div" class="row collapse">
                            <div class="col-md-12">
                                <hr />
                            </div>
                            <div class="col-md-4 opening_balance">
                                <div class="mb-3">
                                    <label for="opening_balance" class="form-label">{{ __('lang_v1.opening_balance') }}:</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fas fa-money-bill-alt"></i>
                                        </span>
                                        <input type="text" name="opening_balance" id="opening_balance"
                                            class="form-control form-control-sm input_number" value="{{ $opening_balance }}">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 pay_term">
                                <div class="mb-3">
                                    <div>
                                        <label for="pay_term_number" class="form-label">{{ __('contact.pay_term') }}:</label>
                                        @show_tooltip(__('tooltip.pay_term'))
                                        <div class="input-group input-group-sm">
                                        <input type="number" id="pay_term_number" name="pay_term_number"
                                            value="{{ $contact->pay_term_number }}"
                                            class="form-control form-control-sm"
                                            placeholder="{{ __('contact.pay_term') }}">
                                        <select name="pay_term_type" class="form-select form-select-sm">
                                            <option value="" disabled selected>
                                                {{ __('messages.please_select') }}
                                            </option>
                                            <option value="months"
                                                {{ $contact->pay_term_type == 'months' ? 'selected' : '' }}>
                                                {{ __('lang_v1.months') }}</option>
                                            <option value="days"
                                                {{ $contact->pay_term_type == 'days' ? 'selected' : '' }}>
                                                {{ __('lang_v1.days') }}</option>
                                        </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="clearfix"></div>
                            <div class="col-md-4 customer_fields">
                                <div class="mb-3">
                                    <label for="credit_limit" class="form-label">{{ __('lang_v1.credit_limit') }}:</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fas fa-money-bill-alt"></i>
                                        </span>
                                        <input type="text" name="credit_limit" id="credit_limit"
                                            value="{{ $contact->credit_limit != null ? num_format($contact->credit_limit) : '' }}"
                                            class="form-control form-control-sm input_number">
                                    </div>
                                    <p class="form-text">@lang('lang_v1.credit_limit_help')</p>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <hr />
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="address_line_1" class="form-label">@lang('lang_v1.address_line_1'):</label>
                                    <input type="text" name="address_line_1" id="address_line_1"
                                        value="{{ $contact->address_line_1 }}" class="form-control form-control-sm"
                                        placeholder="@lang('lang_v1.address_line_1')">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="address_line_2" class="form-label">@lang('lang_v1.address_line_2'):</label>
                                    <input type="text" name="address_line_2" id="address_line_2"
                                        value="{{ $contact->address_line_2 }}" class="form-control form-control-sm"
                                        placeholder="@lang('lang_v1.address_line_2')">
                                </div>
                            </div>
                            <div class="clearfix"></div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="city" class="form-label">@lang('business.city'):</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fa fa-map-marker"></i>
                                        </span>
                                        <input type="text" name="city" id="city"
                                            value="{{ $contact->city }}" class="form-control form-control-sm"
                                            placeholder="@lang('business.city')" autocomplete="address-level2">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="state" class="form-label">@lang('business.state'):</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fa fa-map-marker"></i>
                                        </span>
                                        <input type="text" name="state" id="state"
                                            value="{{ $contact->state }}" class="form-control form-control-sm"
                                            placeholder="@lang('business.state')" autocomplete="address-level1">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="country" class="form-label">@lang('business.country'):</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fa fa-globe"></i>
                                        </span>
                                        <input type="text" name="country" id="country"
                                            value="{{ $contact->country }}" class="form-control form-control-sm"
                                            placeholder="@lang('business.country')" autocomplete="country">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="zip_code" class="form-label">@lang('business.zip_code'):</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            <i class="fa fa-map-marker"></i>
                                        </span>
                                        <input type="text" name="zip_code" id="zip_code"
                                            value="{{ $contact->zip_code }}" class="form-control form-control-sm"
                                            placeholder="@lang('business.zip_code_placeholder')">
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
                                    <label for="custom_field1" class="form-label">{{ $contact_custom_field1 }}:</label>
                                    <input type="text" name="custom_field1" id="custom_field1"
                                        value="{{ $contact->custom_field1 }}" class="form-control form-control-sm"
                                        placeholder="{{ $contact_custom_field1 }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field2" class="form-label">{{ $contact_custom_field2 }}:</label>
                                    <input type="text" name="custom_field2" id="custom_field2"
                                        value="{{ $contact->custom_field2 }}" class="form-control form-control-sm"
                                        placeholder="{{ $contact_custom_field2 }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field3" class="form-label">{{ $contact_custom_field3 }}:</label>
                                    <input type="text" name="custom_field3" id="custom_field3"
                                        value="{{ $contact->custom_field3 }}" class="form-control form-control-sm"
                                        placeholder="{{ $contact_custom_field3 }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field4" class="form-label">{{ $contact_custom_field4 }}:</label>
                                    <input type="text" name="custom_field4" id="custom_field4"
                                        value="{{ $contact->custom_field4 }}" class="form-control form-control-sm"
                                        placeholder="{{ $contact_custom_field4 }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field5" class="form-label">{{ $contact_custom_field5 }}:</label>
                                    <input type="text" name="custom_field5" id="custom_field5"
                                        class="form-control form-control-sm" placeholder="{{ $contact_custom_field5 }}"
                                        value="{{ old('custom_field5', $contact->custom_field5) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field6" class="form-label">{{ $contact_custom_field6 }}:</label>
                                    <input type="text" name="custom_field6" id="custom_field6"
                                        class="form-control form-control-sm" placeholder="{{ $contact_custom_field6 }}"
                                        value="{{ old('custom_field6', $contact->custom_field6) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field7" class="form-label">{{ $contact_custom_field7 }}:</label>
                                    <input type="text" name="custom_field7" id="custom_field7"
                                        class="form-control form-control-sm" placeholder="{{ $contact_custom_field7 }}"
                                        value="{{ old('custom_field7', $contact->custom_field7) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field8" class="form-label">{{ $contact_custom_field8 }}:</label>
                                    <input type="text" name="custom_field8" id="custom_field8"
                                        class="form-control form-control-sm" placeholder="{{ $contact_custom_field8 }}"
                                        value="{{ old('custom_field8', $contact->custom_field8) }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="custom_field9" class="form-label">{{ $contact_custom_field9 }}:</label>
                                    <input type="text" name="custom_field9" id="custom_field9"
                                        class="form-control form-control-sm" placeholder="{{ $contact_custom_field9 }}"
                                        value="{{ old('custom_field9', $contact->custom_field9) }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="custom_field10" class="form-label">{{ $contact_custom_field10 }}:</label>
                                <input type="text" name="custom_field10" id="custom_field10" class="form-control form-control-sm"
                                    placeholder="{{ $contact_custom_field10 }}"
                                    value="{{ old('custom_field10', $contact->custom_field10) }}">
                            </div>
                        </div>
                        <div class="clearfix"></div>
                        <div class="col-md-12 shipping_addr_div">
                            <hr>
                        </div>
                        <div class="col-md-8 offset-md-2 shipping_addr_div mb-2">
                            <strong>{{ __('lang_v1.shipping_address') }}</strong><br>
                            <input type="text" name="shipping_address" id="shipping_address" class="form-control form-control-sm"
                                placeholder="{{ __('lang_v1.search_address') }}"
                                value="{{ old('shipping_address', $contact->shipping_address) }}"
                                autocomplete="street-address">
                            <div class="mb-2" id="map"></div>
                        </div>
                        <input type="hidden" name="position" id="position"
                            value="{{ old('position', $contact->position) }}">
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
                                        placeholder="{{ $shipping_custom_label_1 }}"
                                        value="{{ old('shipping_custom_field_details.shipping_custom_field_1', $contact->shipping_custom_field_details['shipping_custom_field_1'] ?? '') }}">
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
                                        placeholder="{{ $shipping_custom_label_2 }}"
                                        value="{{ old('shipping_custom_field_details.shipping_custom_field_2', $contact->shipping_custom_field_details['shipping_custom_field_2'] ?? '') }}">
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
                                        placeholder="{{ $shipping_custom_label_3 }}"
                                        value="{{ old('shipping_custom_field_details.shipping_custom_field_3', $contact->shipping_custom_field_details['shipping_custom_field_3'] ?? '') }}">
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
                                        placeholder="{{ $shipping_custom_label_4 }}"
                                        value="{{ old('shipping_custom_field_details.shipping_custom_field_4', $contact->shipping_custom_field_details['shipping_custom_field_4'] ?? '') }}">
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
                                        placeholder="{{ $shipping_custom_label_5 }}"
                                        value="{{ old('shipping_custom_field_details.shipping_custom_field_5', $contact->shipping_custom_field_details['shipping_custom_field_5'] ?? '') }}">
                                </div>
                            </div>
                        @endif
                        @php
                            $common_settings = session()->get('business.common_settings');
                        @endphp
                        @if (!empty($common_settings['is_enabled_export']))
                            <div class="col-md-12 mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="is_export" class="form-check-input"
                                        id="is_customer_export" @if (!empty($contact->is_export)) checked @endif>
                                    <label class="form-check-label"
                                        for="is_customer_export">@lang('lang_v1.is_export')</label>
                                </div>
                            </div>
                            @php
                                $i = 1;
                            @endphp
                            @for ($i; $i <= 6; $i++)
                                <div class="col-md-4 export_div" style="display: none;">
                                    <div class="mb-3">
                                        <label
                                            for="export_custom_field_{{ $i }}">{{ __('lang_v1.export_custom_field' . $i) }}:</label>
                                        <input type="text" name="export_custom_field_{{ $i }}"
                                            id="export_custom_field_{{ $i }}" class="form-control form-control-sm"
                                            placeholder="{{ __('lang_v1.export_custom_field' . $i) }}"
                                            value="{{ old('export_custom_field_' . $i, $contact['export_custom_field_' . $i] ?? '') }}">
                                    </div>
                                </div>
                            @endfor
                        @endif
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
            </div>
        </form>
    </div>
</div>
