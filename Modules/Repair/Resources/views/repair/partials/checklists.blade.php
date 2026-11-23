@forelse($checklists as $key => $list)
    <div class="col-md-4">
        <fieldset class="mb-3">
            <legend class="form-label fs-6 mb-2">{{$list}}</legend>
            <div class="btn-group btn-group-sm" role="group" aria-label="{{$list}}">

                <input class="btn-check" id="{{$key}}_yes" name="repair_checklist[{{$list}}]" type="radio" value="yes"
                    @if(!empty($selected_checklist) && $selected_checklist[$list] == 'yes')
                        checked
                    @endif
                >
                <label class="btn btn-sm btn-outline-success" for="{{$key}}_yes" title="Sí">&#10004;</label>
                
                <input class="btn-check" id="{{$key}}_no" name="repair_checklist[{{$list}}]" type="radio" value="no"
                    @if((!empty($selected_checklist) && $selected_checklist[$list] == 'no'))
                        checked
                    @endif
                >
                <label class="btn btn-sm btn-outline-danger" for="{{$key}}_no" title="No">&#10007;</label>

                <input class="btn-check" id="{{$key}}_not_applicable" name="repair_checklist[{{$list}}]" type="radio" value="not_applicable"
                    @if((!empty($selected_checklist) && $selected_checklist[$list] == 'not_applicable') || empty($selected_checklist))
                        checked
                    @endif
                >
                <label class="btn btn-sm btn-outline-secondary" for="{{$key}}_not_applicable">@lang('repair::lang.not_applicable_key')</label>
            </div>
        </fieldset>
    </div>
@empty
    <div class="col-12 text-body-secondary">
        @lang('repair::lang.no_repair_check_list')
    </div>
@endforelse
