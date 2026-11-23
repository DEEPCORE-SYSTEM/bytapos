
<div class="card-body">
    <div class="table-responsive">
        <table class="table align-middle bg-body-secondary">
            <tr>
                <th>@lang('lang_v1.date')</th>
                <th>@lang('messages.action')</th>
            </tr>
            @forelse($activities as $activity)
                @if($activity->description != 'is_sent_notification')
                    <tr>
                        <td>{{$activity->created_at->toDayDateTimeString()}}</td>
                        <td>
                            @if($activity->description == 'status_changed')
                                @lang('repair::lang.status_changed_to', ['status' => $activity->getExtraProperty('updated_status')])
                            @else
                                {{__('lang_v1.' . $activity->description)}}
                            @endif
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                  <td colspan="2" class="text-center">
                    @lang('purchase.no_records_found')
                  </td>
                </tr>
            @endforelse
        </table>
    </div>
</div>
