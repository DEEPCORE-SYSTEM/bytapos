@extends('layouts.app')
@section('title', __('barcode.barcodes'))
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('barcode.barcodes')
            <small class="d-block fs-6 fw-normal text-body-secondary">@lang('barcode.manage_your_barcodes')</small>
        </h1>
    </section>
    <section class="app-content">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 px-3">
                <h3 class="card-title fs-6 fw-semibold mb-0">@lang('barcode.all_your_barcode')</h3>
                <div class="card-tools">
                    <a class="btn btn-sm btn-primary" href="{{ action('BarcodeController@create') }}">
                        <i class="fa fa-plus"></i> @lang('barcode.add_new_setting')</a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped table-hover align-middle" id="barcode_table">
                        <thead>
                            <tr>
                                <th>@lang('barcode.setting_name')</th>
                                <th>@lang('barcode.setting_description')</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </section>
@stop
@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            var barcode_table = $('#barcode_table').DataTable({
                processing: true,
                serverSide: true,
                buttons: [],
                ajax: '/barcodes',
                bPaginate: false,
                columnDefs: [{
                    "targets": 2,
                    "orderable": false,
                    "searchable": false
                }]
            });
            $(document).on('click', 'button.delete_barcode_button', function() {
                var is_confirmed = confirm("{{ __('barcode.delete_confirm') }}");
                if (!is_confirmed) {
                    return;
                }
                var href = $(this).data('href');
                var data = $(this).serialize();
                $.ajax({
                    method: "DELETE",
                    url: href,
                    dataType: "json",
                    data: data,
                    success: function(result) {
                        if (result.success === true) {
                            toastr.success(result.msg);
                            barcode_table.ajax.reload();
                        } else {
                            toastr.error(result.msg);
                        }
                    }
                });
            });
            $(document).on('click', 'button.set_default', function() {
                var href = $(this).data('href');
                var data = $(this).serialize();
                $.ajax({
                    method: "PATCH",
                    url: href,
                    dataType: "json",
                    data: data,
                    success: function(result) {
                        if (result.success === true) {
                            toastr.success(result.msg);
                            barcode_table.ajax.reload();
                        } else {
                            toastr.error(result.msg);
                        }
                    }
                });
            });
        });
    </script>
@endsection
