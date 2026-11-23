@extends('layouts.app')
@section('title', __('account.account_book'))
@section('content')
    <section class="app-content-header">
        <h1 class="mb-0 fs-3">@lang('account.account_book')
        </h1>
    </section>
    <section class="app-content">
        <div class="row">
            <div class="col-sm-4 col-6">
                <div class="card">
                    <div class="card-body">
                        <table class="table table-sm align-middle mb-0">
                            <tr>
                                <th>@lang('account.account_name'): </th>
                                <td>{{ $account->name }}</td>
                            </tr>
                            <tr>
                                <th>@lang('lang_v1.account_type'):</th>
                                <td>
                                    @if (!empty($account->account_type->parent_account))
                                        {{ $account->account_type->parent_account->name }} -
                                    @endif {{ $account->account_type->name ?? '' }}
                                </td>
                            </tr>
                            <tr>
                                <th>@lang('account.account_number'):</th>
                                <td>{{ $account->account_number }}</td>
                            </tr>
                            <tr>
                                <th>@lang('lang_v1.balance'):</th>
                                <td><span id="account_balance"></span></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-sm-8 col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title fs-6 fw-semibold mb-0"> <i class="fa fa-filter" aria-hidden="true"></i> @lang('report.filters'):</h3>
                    </div>
                    <div class="card-body">
                        <div class="row g-2">
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="transaction_date_range" class="form-label">@lang('report.date_range'):</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                                    <input type="text" name="transaction_date_range" id="transaction_date_range"
                                        class="form-control form-control-sm" readonly placeholder="@lang('report.date_range')">
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="transaction_type" class="form-label">@lang('account.transaction_type'):</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text"><i class="fas fa-exchange-alt"></i></span>
                                    <select name="transaction_type" id="transaction_type" class="form-select form-select-sm">
                                        <option value="">@lang('messages.all')</option>
                                        <option value="debit">@lang('account.debit')</option>
                                        <option value="credit">@lang('account.credit')</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-sm-12">
                <div class="card">
                    <div class="card-body">
                        @can('account.access')
                            <div class="table-responsive">
                                <table class="table table-sm align-middle table-striped table-hover" id="account_book">
                                    <thead>
                                        <tr>
                                            <th>@lang('messages.date')</th>
                                            <th>@lang('lang_v1.description')</th>
                                            <th>@lang('brand.note')</th>
                                            <th>@lang('lang_v1.added_by')</th>
                                            <th>@lang('account.credit')</th>
                                            <th>@lang('account.debit')</th>
                                            <th>@lang('lang_v1.balance')</th>
                                            <th>@lang('messages.action')</th>
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade account_model" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
        </div>
    </section>
@endsection
@section('javascript')
    <script>
        $(document).ready(function() {
            update_account_balance();
            dateRangeSettings.startDate = moment().subtract(6, 'days');
            dateRangeSettings.endDate = moment();
            $('#transaction_date_range').daterangepicker(
                dateRangeSettings,
                function(start, end) {
                    $('#transaction_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(
                        moment_date_format));
                    account_book.ajax.reload();
                }
            );
            account_book = $('#account_book').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ action('AccountController@show', [$account->id]) }}',
                    data: function(d) {
                        var start = '';
                        var end = '';
                        if ($('#transaction_date_range').val()) {
                            start = $('input#transaction_date_range').data('daterangepicker').startDate
                                .format('YYYY-MM-DD');
                            end = $('input#transaction_date_range').data('daterangepicker').endDate
                                .format('YYYY-MM-DD');
                        }
                        var transaction_type = $('select#transaction_type').val();
                        d.start_date = start;
                        d.end_date = end;
                        d.type = transaction_type;
                    }
                },
                "ordering": false,
                "searching": false,
                columns: [{
                        data: 'operation_date',
                        name: 'operation_date'
                    },
                    {
                        data: 'sub_type',
                        name: 'sub_type'
                    },
                    {
                        data: 'note',
                        name: 'note'
                    },
                    {
                        data: 'added_by',
                        name: 'added_by'
                    },
                    {
                        data: 'debit',
                        name: 'amount'
                    },
                    {
                        data: 'credit',
                        name: 'amount'
                    },
                    {
                        data: 'balance',
                        name: 'balance'
                    },
                    {
                        data: 'action',
                        name: 'action'
                    }
                ],
                "fnDrawCallback": function(oSettings) {
                    __currency_convert_recursively($('#account_book'));
                }
            });
            $('#transaction_type').change(function() {
                account_book.ajax.reload();
            });
            $('#transaction_date_range').on('cancel.daterangepicker', function(ev, picker) {
                $('#transaction_date_range').val('');
                account_book.ajax.reload();
            });
        });
        $(document).on('click', '.delete_account_transaction', function(e) {
            e.preventDefault();
            swal({
                title: LANG.sure,
                icon: "warning",
                buttons: true,
                dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    var href = $(this).data('href');
                    $.ajax({
                        url: href,
                        method: "DELETE",
                        dataType: "json",
                        success: function(result) {
                            if (result.success === true) {
                                toastr.success(result.msg);
                                account_book.ajax.reload();
                                update_account_balance();
                            } else {
                                toastr.error(result.msg);
                            }
                        },
                        error: function(xhr) {
                            __show_ajax_error(xhr, 'No se pudo eliminar el movimiento.');
                        }
                    });
                }
            });
        });

        function update_account_balance(argument) {
            $('span#account_balance').html('<i class="fas fa-sync fa-spin"></i>');
            $.ajax({
                url: '{{ action('AccountController@getAccountBalance', [$account->id]) }}',
                dataType: "json",
                success: function(data) {
                    $('span#account_balance').text(__currency_trans_from_en(data.balance, true));
                },
                error: function(xhr) {
                    $('span#account_balance').text('—');
                    __show_ajax_error(xhr, 'No se pudo actualizar el saldo de la cuenta.');
                }
            });
        }
    </script>
@endsection
