@extends('layouts.auth2')

@section('title', __('repair::lang.repair_status'))

@section('content')
<div class="auth-modern-card auth-modern-card-compact repair-status-card">
    <div class="auth-card-header">
        <span class="auth-card-kicker">{{ config('app.name', 'POS') }}</span>
        <h1 class="auth-card-title">{{ __('repair::lang.repair_status') }}</h1>
        <p class="auth-card-subtitle">{{ __('repair::lang.job_sheet_or_invoice_no') }}</p>
    </div>

    <form method="POST" action="{{ route('post-repair-status') }}" id="check_repair_status" class="auth-form-stack">
        @csrf

        <div class="mb-3 auth-form-group">
            @php
                $search_options = [
                    'job_sheet_no' => __('repair::lang.job_sheet_no'), 
                    'invoice_no' => __('sale.invoice_no')
                ];

                $placeholder = __('repair::lang.job_sheet_or_invoice_no');

                if (config('repair.enable_repair_check_using_mobile_num')) {
                    $search_options['mobile_num'] = __('lang_v1.mobile_number');
                    $placeholder .= ' / ' . __('lang_v1.mobile_number');
                }
            @endphp

            <label for="repair_search_number" class="auth-label">{{ __('repair::lang.job_sheet_or_invoice_no') }}</label>
            <div class="repair-search-fields">
                <select name="search_type" class="form-select form-select-sm" aria-label="{{ __('repair::lang.repair_status') }}">
                    @foreach($search_options as $key => $option)
                        <option value="{{ $key }}">{{ $option }}</option>
                    @endforeach
                </select>

                <input type="text" name="search_number" id="repair_search_number" class="form-control form-control-sm" required placeholder="{{ $placeholder }}">
            </div>
        </div>

        <div class="mb-3 auth-form-group">
            <label for="repair_serial_no" class="auth-label">@lang('repair::lang.serial_no')</label>
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="fas fa-microchip"></i></span>
                <input type="text" name="serial_no" class="form-control form-control-sm" id="repair_serial_no" required minlength="4" maxlength="100" autocomplete="off" placeholder="@lang('repair::lang.serial_no')">
            </div>
        </div>

        <div class="mb-3 auth-form-group mb-0">
            <button type="submit" class="btn btn-sm auth-submit-btn auth-submit-btn-block ladda-button">
                @lang('lang_v1.search')
            </button>
        </div>
    </form>
</div>

<div class="repair-status-details repair_status_details" aria-live="polite"></div>
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function(){
        $(document).on('submit', 'form#check_repair_status', function(e) {
            e.preventDefault();
            var data = $(this).serialize();
            var url = $(this).attr('action');
            var ladda = Ladda.create(document.querySelector('.ladda-button'));
            ladda.start();

            $.ajax({
                method: 'POST',
                url: url,
                dataType: 'json',
                data: data,
                success: function(result) {
                    if (result.success) {
                        $(".repair_status_details").html(result.repair_html);
                        toastr.success(result.msg);
                    } else {
                        toastr.error(result.msg);
                    }
                },
                error: function() {
                    toastr.error('{{ __('messages.something_went_wrong') }}');
                },
                complete: function() {
                    ladda.stop();
                }
            });
        });
    });
</script>
@endsection
