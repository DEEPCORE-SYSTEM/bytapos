@extends('layouts.app')
@section('title', __('whatsapp::lang.module_name').' — '.__('whatsapp::lang.settings'))

@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">@lang('whatsapp::lang.module_name') <small class="d-block fs-6 fw-normal text-body-secondary">@lang('whatsapp::lang.settings_subtitle')</small></h1>
</section>

<section class="app-content">
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @php
        $selectedLists = old('price_lists', $connection?->price_lists ?? []);
        $selectedRef = old('credentials_ref', $connection?->credentials_ref);
        $aiPerms = $connection?->aiPermissions() ?? \Modules\WhatsApp\Entities\WhatsAppConnection::AI_PERMISSION_DEFAULTS;
        $aiStock = old('ai_permissions.stock', $aiPerms['stock']);
    @endphp

    <form method="POST" action="{{ route('whatsapp.settings.save') }}" autocomplete="off">
        @csrf
        <div class="row">
            <div class="col-lg-7">
                <div class="card card-primary card-outline mb-3">
                    <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">@lang('whatsapp::lang.connection')</h2></div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $connection?->is_active))>
                            <label class="form-check-label fw-semibold" for="is_active">@lang('whatsapp::lang.is_active')</label>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="mode">@lang('whatsapp::lang.mode')</label>
                                <select class="form-select form-select-sm" id="mode" name="mode">
                                    <option value="manual" @selected(old('mode', $connection?->mode ?? 'manual') === 'manual')>@lang('whatsapp::lang.mode_manual')</option>
                                    <option value="automatic" @selected(old('mode', $connection?->mode) === 'automatic')>@lang('whatsapp::lang.mode_automatic')</option>
                                    <option value="ai_agent" @selected(old('mode', $connection?->mode) === 'ai_agent')>@lang('whatsapp::lang.mode_ai_agent')</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="location_id">@lang('whatsapp::lang.location')</label>
                                <select class="form-select form-select-sm" id="location_id" name="location_id">
                                    <option value="">—</option>
                                    @foreach ($locations as $id => $name)
                                        <option value="{{ $id }}" @selected((string) old('location_id', $connection?->location_id) === (string) $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">@lang('whatsapp::lang.location_help')</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="display_phone">@lang('whatsapp::lang.display_phone')</label>
                                <input class="form-control form-control-sm" id="display_phone" name="display_phone" value="{{ old('display_phone', $connection?->display_phone) }}" placeholder="+51 999 999 999">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="phone_number_id">@lang('whatsapp::lang.phone_number_id')</label>
                                <input class="form-control form-control-sm" id="phone_number_id" name="phone_number_id" inputmode="numeric" value="{{ old('phone_number_id', $connection?->phone_number_id) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="waba_id">@lang('whatsapp::lang.waba_id')</label>
                                <input class="form-control form-control-sm" id="waba_id" name="waba_id" inputmode="numeric" value="{{ old('waba_id', $connection?->waba_id) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="api_version">@lang('whatsapp::lang.api_version')</label>
                                <input class="form-control form-control-sm" id="api_version" name="api_version" value="{{ old('api_version', $connection?->api_version ?? config('whatsapp.default_api_version')) }}">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-primary card-outline mb-3">
                    <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">@lang('whatsapp::lang.price_lists')</h2></div>
                    <div class="card-body">
                        <p class="text-body-secondary small">@lang('whatsapp::lang.price_lists_help')</p>
                        <div class="form-check">
                            <input class="form-check-input" id="pl_default" type="checkbox" name="price_lists[]" value="default" @checked(in_array('default', $selectedLists, true))>
                            <label class="form-check-label" for="pl_default">@lang('whatsapp::lang.regular_price_option')</label>
                        </div>
                        @foreach ($priceGroups as $group)
                            <div class="form-check">
                                <input class="form-check-input" id="pl_{{ $group->id }}" type="checkbox" name="price_lists[]" value="{{ $group->id }}" @checked(in_array((string) $group->id, array_map('strval', $selectedLists), true))>
                                <label class="form-check-label" for="pl_{{ $group->id }}">{{ $group->name }}@if ($group->description) <span class="text-body-secondary">— {{ \Illuminate\Support\Str::limit(strip_tags($group->description), 80) }}</span>@endif</label>
                            </div>
                        @endforeach
                        <hr>
                        <div class="form-check form-switch">
                            <input class="form-check-input" id="ai_interpretation" type="checkbox" name="ai_interpretation" value="1" @checked(old('ai_interpretation', $connection?->ai_interpretation))>
                            <label class="form-check-label" for="ai_interpretation">@lang('whatsapp::lang.ai_interpretation')</label>
                            <div class="form-text">@lang('whatsapp::lang.ai_interpretation_help')</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card card-primary card-outline mb-3">
                    <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">@lang('whatsapp::lang.credentials')</h2></div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="credentials_ref">@lang('whatsapp::lang.credentials_ref')</label>
                            <select class="form-select form-select-sm" id="credentials_ref" name="credentials_ref">
                                <option value="">@lang('whatsapp::lang.credentials_db')</option>
                                @foreach ($credentialRefs as $ref)
                                    <option value="{{ $ref }}" @selected($selectedRef === $ref)>@lang('whatsapp::lang.credentials_config', ['ref' => $ref])</option>
                                @endforeach
                            </select>
                        </div>
                        @foreach (['access_token', 'app_secret', 'verify_token'] as $secret)
                            <div class="mb-3">
                                <label class="form-label" for="{{ $secret }}">@lang('whatsapp::lang.'.$secret)
                                    <span class="badge {{ $secrets[$secret] ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $secrets[$secret] ? __('whatsapp::lang.secret_saved') : __('whatsapp::lang.secret_missing') }}</span>
                                </label>
                                <input class="form-control form-control-sm" id="{{ $secret }}" type="password" name="{{ $secret }}" autocomplete="new-password">
                            </div>
                        @endforeach
                        <div class="form-text">@lang('whatsapp::lang.secret_keep')</div>
                    </div>
                </div>

                <div class="card card-primary card-outline mb-3">
                    <div class="card-header"><h2 class="card-title fs-6 fw-semibold mb-0">@lang('whatsapp::lang.webhook')</h2></div>
                    <div class="card-body">
                        @if ($webhookUrl)
                            <label class="form-label" for="webhook_url">@lang('whatsapp::lang.webhook_url')</label>
                            <input class="form-control form-control-sm font-monospace" id="webhook_url" value="{{ $webhookUrl }}" readonly onclick="this.select()">
                            <div class="form-text">@lang('whatsapp::lang.webhook_help')</div>
                            <div class="small mt-2">@lang('whatsapp::lang.last_webhook'): {{ $connection->last_webhook_at ? $connection->last_webhook_at->format('d/m/Y H:i') : '—' }}</div>
                        @else
                            <p class="text-body-secondary mb-0">@lang('whatsapp::lang.webhook_save_first')</p>
                        @endif
                    </div>
                </div>

                <div class="card card-primary card-outline mb-3">
                    <div class="card-header py-2"><h2 class="card-title fs-6 fw-semibold mb-0">@lang('whatsapp::lang.ai_permissions')</h2></div>
                    <div class="card-body py-2 small">
                        <div class="row g-0">
                            @foreach (['search_products', 'sell_price', 'knowledge', 'notify_staff', 'handoff', 'save_customers', 'create_orders', 'hide_out_of_stock'] as $perm)
                                <div class="col-6 form-check form-switch py-1 mb-0">
                                    <input class="form-check-input" id="ai_perm_{{ $perm }}" type="checkbox" name="ai_permissions[{{ $perm }}]" value="1" @checked(old('ai_permissions.'.$perm, $errors->any() ? false : $aiPerms[$perm]))>
                                    <label class="form-check-label" for="ai_perm_{{ $perm }}">@lang('whatsapp::lang.ai_perm_'.$perm)
                                        <i class="fas fa-info-circle text-body-secondary" title="@lang('whatsapp::lang.ai_perm_'.$perm.'_help')"></i></label>
                                </div>
                            @endforeach
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 py-1">
                            <div class="form-check form-switch mb-0">
                                <input type="hidden" name="ai_permissions[stock]" value="none">
                                <input class="form-check-input" id="ai_perm_stock_on" type="checkbox" @checked($aiStock !== 'none') onchange="document.getElementById('ai_perm_stock').disabled = !this.checked">
                                <label class="form-check-label" for="ai_perm_stock_on">@lang('whatsapp::lang.ai_perm_stock')
                                    <i class="fas fa-info-circle text-body-secondary" title="@lang('whatsapp::lang.ai_perm_stock_help')"></i></label>
                            </div>
                            <select class="form-select form-select-sm w-auto" id="ai_perm_stock" name="ai_permissions[stock]" @disabled($aiStock === 'none') aria-label="@lang('whatsapp::lang.ai_perm_stock')">
                                @foreach (['availability', 'exact'] as $level)
                                    <option value="{{ $level }}" @selected($aiStock === $level)>@lang('whatsapp::lang.ai_perm_stock_'.$level)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 py-1">
                            <label class="mb-0" for="ai_perm_order_user">@lang('whatsapp::lang.ai_perm_order_user')
                                <i class="fas fa-info-circle text-body-secondary" title="@lang('whatsapp::lang.ai_perm_order_user_help')"></i></label>
                            <select class="form-select form-select-sm w-auto" id="ai_perm_order_user" name="ai_permissions[order_user_id]">
                                <option value="">@lang('whatsapp::lang.ai_perm_order_user_owner')</option>
                                @foreach ($orderUsers as $userId => $userName)
                                    <option value="{{ $userId }}" @selected((string) old('ai_permissions.order_user_id', $aiPerms['order_user_id']) === (string) $userId)>{{ $userName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="mb-1 mt-1" for="ai_perm_instructions">@lang('whatsapp::lang.ai_perm_instructions')
                            <i class="fas fa-info-circle text-body-secondary" title="@lang('whatsapp::lang.ai_perm_instructions_help')"></i></label>
                        <textarea class="form-control form-control-sm" id="ai_perm_instructions" name="ai_permissions[instructions]" rows="3" maxlength="{{ \Modules\WhatsApp\Entities\WhatsAppConnection::AI_INSTRUCTIONS_MAX }}" placeholder="@lang('whatsapp::lang.ai_perm_instructions_placeholder')">{{ old('ai_permissions.instructions', $aiPerms['instructions']) }}</textarea>
                        <div class="form-text mt-1">@lang('whatsapp::lang.ai_permissions_help')</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="mb-3"><button type="submit" class="btn btn-primary btn-sm">@lang('whatsapp::lang.save')</button></div>
    </form>

    @if ($connection)
        <form method="POST" action="{{ route('whatsapp.settings.regenerate_webhook') }}" onsubmit="return confirm(@js(__('whatsapp::lang.regenerate_confirm')))">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">@lang('whatsapp::lang.regenerate_webhook')</button>
        </form>
    @endif
</section>
@endsection
