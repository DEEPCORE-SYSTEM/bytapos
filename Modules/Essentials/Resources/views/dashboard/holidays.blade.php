<div class="col-md-4 col-sm-6 col-12">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-suitcase-rolling"></i>
            <h3 class="card-title fs-6 fw-semibold mb-0">@lang('essentials::lang.holidays')</h3>
        </div>
        <div class="card-body p-2">
            <table class="table align-middle m-0">
                <tbody>
                    <tr>
                        <th class="bg-body-tertiary" colspan="3">@lang('home.today')</th>
                    </tr>
                    @forelse($todays_holidays as $holiday)
                        @php
                            $start_date = \Carbon::parse($holiday->start_date);
                            $end_date = \Carbon::parse($holiday->end_date);

                            $diff = $start_date->diffInDays($end_date);
                            $diff += 1;
                        @endphp
                        <tr>
                            <td>{{$holiday->name}}</td>
                            <td>{{@format_date($holiday->start_date)}} ({{ $diff . ' ' . __($diff == 1 ? 'lang_v1.day' : 'lang_v1.days')}})</td>
                            <td>{{$holiday->location->name ?? __("lang_v1.all")}}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center">@lang('lang_v1.no_data')</td>
                        </tr>
                    @endforelse
                    <tr>
                        <td colspan="3">&nbsp;</td>
                    </tr>
                    <tr>
                        <th class="bg-body-tertiary" colspan="3">@lang('lang_v1.upcoming')</th>
                    </tr>
                    @forelse($upcoming_holidays as $holiday)
                        @php
                            $start_date = \Carbon::parse($holiday->start_date);
                            $end_date = \Carbon::parse($holiday->end_date);

                            $diff = $start_date->diffInDays($end_date);
                            $diff += 1;
                        @endphp
                        <tr>
                            <td>{{$holiday->name}}</td>
                            <td>{{@format_date($holiday->start_date)}} ({{ $diff . ' ' . __($diff == 1 ? 'lang_v1.day' : 'lang_v1.days')}})</td>
                            <td>{{$holiday->location->name ?? __("lang_v1.all")}}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center">@lang('lang_v1.no_data')</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
