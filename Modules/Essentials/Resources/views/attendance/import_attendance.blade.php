<div class="row">
    <div class="col-sm-12">
        
    <form action="{{ action('\Modules\Essentials\Http\Controllers\AttendanceController@importAttendance') }}" 
        method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row">
            <div class="col-sm-6">
                <div class="col-sm-8">
                    <div class="mb-3">
                        <label for="attendance" class="form-label">@lang('product.file_to_import'):</label>
                        <input type="file" class="form-control form-control-sm" name="attendance" id="attendance" accept=".xls" required>
                    </div>
                </div>
                <div class="col-sm-4">
                    <br>
                    <button type="submit" class="btn btn-sm btn-primary">@lang('messages.submit')</button>
                </div>
            </div>
        </div>
    </form>

        <br><br>
        <div class="row">
            <div class="col-sm-4">
                <a href="{{ asset('modules/essentials/files/import_attendance_template.xls') }}" class="btn btn-sm btn-success" download><i class="fa fa-download"></i> @lang('lang_v1.download_template_file')</a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <table class="table align-middle" width="100%">
                    <tr>
                        <th>@lang('lang_v1.col_no')</th>
                        <th>@lang('lang_v1.col_name')</th>
                        <th>@lang('lang_v1.instruction')</th>
                    </tr>
                    <tr>
                        <td>1</td>
                        <td>@lang('business.email') <small class="text-muted">(@lang('lang_v1.required'))</small></td>
                        <td>{!! __('essentials::lang.email_ins') !!}</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>@lang('essentials::lang.clock_in_time') <small class="text-muted">(@lang('lang_v1.required'))</small></td>
                        <td>{!! __('essentials::lang.clock_in_time_ins') !!} ({{\Carbon::now()->toDateTimeString()}})</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>@lang('essentials::lang.clock_out_time') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>{!! __('essentials::lang.clock_out_time_ins') !!} ({{\Carbon::now()->toDateTimeString()}})</td>
                    </tr>
                    <tr>
                        <td>4</td>
                        <td>@lang('essentials::lang.clock_in_note') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>&nbsp;</td>
                    </tr>
                    <tr>
                        <td>5</td>
                        <td>@lang('essentials::lang.clock_out_note') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>&nbsp;</td>
                    </tr>
                    <tr>
                        <td>6</td>
                        <td>@lang('essentials::lang.ip_address') <small class="text-muted">(@lang('lang_v1.optional'))</small></td>
                        <td>&nbsp;</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
