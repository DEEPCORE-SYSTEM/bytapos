<div class="modal-dialog" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title fs-5" id="myModalLabel">
                @lang('essentials::lang.view_shared_docs')
            </h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
            <div class="table-responsive">
                <table class="table align-middle table-striped">
                    <caption>
                        @lang('essentials::lang.spreadsheets')
                    </caption>
                    <thead>
                        <tr>
                            <th>
                                #
                            </th>
                            <th>
                                @lang('messages.name')
                            </th>
                            <th>
                                @lang('messages.action')
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(count($sheets) > 0)
                            @foreach($sheets as $spreadsheet)
                                <tr>
                                    <td>
                                        {{$loop->iteration}}
                                    </td>
                                    <td>
                                        {{$spreadsheet->sheet_name}}
                                    </td>
                                    <td>
                                        <a href="{{action('\Modules\Spreadsheet\Http\Controllers\SpreadsheetController@show', [$spreadsheet->sheet_id])}}" target="_blank" title="@lang('messages.view')" class="btn btn-success btn-sm">
                                            <i class="fas fa-eye"></i>
                                            @lang('messages.view')
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="3">
                                    <h4 class="text-center fs-6 fw-semibold">
                                        @lang('essentials::lang.no_docs_found')
                                    </h4>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-striped">
                    <caption>
                        @lang('lang_v1.documents')
                    </caption>
                    <thead>
                        <tr>
                            <th>
                                #
                            </th>
                            <th>@lang('lang_v1.file')</th>
                            <th>
                                @lang('messages.action')
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($todo->media->count())
                            @foreach($todo->media as $media)
                                <tr>
                                    <td>
                                        {{$loop->iteration}}
                                    </td>
                                    <td>{{$media->display_name}}</td>
                                    <td>
                                        <a href="{{ route('essentials.todo.document.download', $media->id) }}" class="btn btn-success btn-sm">
                                            @lang('lang_v1.download')
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="3">
                                    <h4 class="text-center fs-6 fw-semibold">
                                        @lang('essentials::lang.no_docs_found')
                                    </h4>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                @lang('messages.close')
            </button>
        </div>
    </div>
  </div>
