@extends('layouts.app')
@section('title', __('lang_v1.notification_templates'))
@section('content')
<section class="app-content-header">
<h1 class="mb-0 fs-3">{{ __('lang_v1.notification_templates')}}</h1>
</section>
<section class="app-content">
<form action="{{ action('NotificationTemplateController@store') }}" method="POST">
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.notifications') . ':'])
@include('notification_template.partials.tabs', ['templates' => $general_notifications])
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.customer_notifications') . ':'])
@include('notification_template.partials.tabs', ['templates' => $customer_notifications])
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
@component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.supplier_notifications') . ':'])
@include('notification_template.partials.tabs', ['templates' => $supplier_notifications])
<div class="callout callout-warning">
<p>@lang('lang_v1.logo_not_work_in_sms'):</p>
</div>
@endcomponent
</div>
</div>
<div class="row">
<div class="col-md-12">
<button type="submit" class="btn btn-sm btn-danger float-end">@lang('messages.save')</button>
</div>
</div>
</form>
</section>
@stop
@section('javascript')
<script type="text/javascript">
$('textarea.ckeditor').each( function(){
var editor_id = $(this).attr('id');
initRichTextEditor({
selector: 'textarea#'+editor_id,
});
});
</script>
@endsection
