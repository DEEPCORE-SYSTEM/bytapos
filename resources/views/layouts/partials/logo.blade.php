<div class="row text-center">
@if(file_exists(public_path('uploads/logo.png')))
<div class="col-12">
<img src="/uploads/logo.png" class="rounded" alt="Logo" width="150" style="margin-bottom: 30px;">
</div>
@else
<h1 class="text-center page-header">{{ config('app.name', 'BytahexPOS') }}</h1>
@endif
</div>