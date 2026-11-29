@inject('request', 'Illuminate\Http\Request')
<div class="container-fluid">
<div class="row">
<div class="col-md-6">
<div class="float-start mt-2">
<select class="form-select form-select-sm form-control-sm" id="change_lang"
style="background: rgba(255, 255, 255, 0.9); color: #333; border: 1px solid #ddd; border-radius: 4px; padding: 6px 12px; font-size: 14px; height: auto; min-height: 34px;">
@foreach(config('constants.langs') as $key => $val)
<option value="{{$key}}" @if( (empty(request()->lang) && config('app.locale') == $key)
|| request()->lang == $key)
selected
@endif
>
{{$val['full_name']}}
</option>
@endforeach
</select>
</div>
</div>
<div class="col-md-6">
<div class="float-end text-white">
@if(!($request->segment(1) == 'business' && $request->segment(2) == 'register'))
@if(app(\App\Utils\BusinessUtil::class)->isBusinessRegistrationOpen())
<a href="{{ route('business.getRegister') }}@if(!empty(request()->lang)){{'?lang=' . request()->lang}} @endif"
class="btn btn-sm bg-danger text-white margin"><b>{{ __('business.not_yet_registered')}}</b>
{{ __('business.register_now') }}</a>
@if(Route::has('pricing') && config('app.env') != 'demo' && $request->segment(1) != 'pricing')
<a
href="{{ action('\Modules\Superadmin\Http\Controllers\PricingController@index') }}">@lang('superadmin::lang.pricing')</a>
@endif
@endif
@endif
@if(!($request->segment(1) == 'business' && $request->segment(2) == 'register') && $request->segment(1)
!= 'login')
{{ __('business.already_registered')}} <a
href="{{ action('Auth\LoginController@login') }}@if(!empty(request()->lang)){{'?lang=' . request()->lang}} @endif">{{ __('business.sign_in') }}</a>
@endif
</div>
</div>
</div>
</div>
