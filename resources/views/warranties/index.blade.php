@extends('layouts.app')
@section('title', __('lang_v1.warranties'))
@section('content')
    <section class="app-content-header">
        <div class="container-fluid">
            <h1 class="mb-0 fs-3">@lang('lang_v1.warranties')</h1>
        </div>
    </section>
    <section class="app-content">
        <div class="container-fluid">
            @component('components.widget', ['class' => 'card-primary card-outline', 'title' => __('lang_v1.all_warranties')])
            @slot('tool')
                <div class="card-tools">
                    <button type="button" class="btn btn-sm btn-primary btn-modal"
                        data-href="{{ action('WarrantyController@create') }}" data-container=".view_modal">
                        <i class="fa fa-plus"></i> @lang('messages.add')</button>
                </div>
            @endslot
                <div class="table-responsive">
                    <table class="table table-sm table-striped table-hover align-middle" id="warranty_table">
                        <thead>
                            <tr>
                                <th>@lang('lang_v1.name')</th>
                                <th>@lang('lang_v1.description')</th>
                                <th>@lang('lang_v1.duration')</th>
                                <th>@lang('messages.action')</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            @endcomponent
        </div>
    </section>
@stop
@section('javascript')
    <script type="text/javascript">
        $(document).ready(function() {
            var warranty_table = $('#warranty_table').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ action('WarrantyController@index') }}",
                columnDefs: [{
                    "targets": 3,
                    "orderable": false,
                    "searchable": false
                }],
                columns: [{
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'description',
                        name: 'description'
                    },
                    {
                        data: 'duration',
                        name: 'duration'
                    },
                    {
                        data: 'action',
                        name: 'action'
                    },
                ]
            });
            $(document).on('submit', 'form#warranty_form', function(e) {
                e.preventDefault();
                $(this).find('button[type="submit"]').attr('disabled', true);
                var data = $(this).serialize();
                $.ajax({
                    method: $(this).attr('method'),
                    url: $(this).attr("action"),
                    dataType: "json",
                    data: data,
                    success: function(result) {
                        if (result.success == true) {
                            window.hideBootstrapModal($('div.view_modal'));
                            toastr.success(result.msg);
                            warranty_table.ajax.reload();
                        } else {
                            toastr.error(result.msg);
                        }
                    }
                });
            });
        });
    </script>
@endsection
