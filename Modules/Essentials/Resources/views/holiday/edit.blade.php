<div class="modal-dialog" role="document">
  <div class="modal-content">

    <form action="{{ action('\Modules\Essentials\Http\Controllers\EssentialsHolidayController@update', [$holiday->id]) }}" 
          method="POST" id="add_holiday_form">
        @csrf
        @method('PUT')

        <div class="modal-header">
            <h4 class="modal-title fs-5">@lang('essentials::lang.edit_holiday')</h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
            <div class="row g-3">
                <div class="col-12">
                    <label for="name" class="form-label">@lang('lang_v1.name')*</label>
                    <input type="text" name="name" id="name" class="form-control form-control-sm" required
                           placeholder="@lang('lang_v1.name')" value="{{ $holiday->name }}">
                </div>

                <div class="col-md-6">
                    <label for="start_date" class="form-label">@lang('essentials::lang.start_date')*</label>
                    <div class="input-group input-group-sm data">
                        <input type="text" name="start_date" id="start_date" class="form-control form-control-sm" readonly 
                               placeholder="@lang('essentials::lang.start_date')" 
                               value="{{ format_date($holiday->start_date) }}">
                        <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="end_date" class="form-label">@lang('essentials::lang.end_date')*</label>
                    <div class="input-group input-group-sm data">
                        <input type="text" name="end_date" id="end_date" class="form-control form-control-sm" required readonly 
                               placeholder="@lang('essentials::lang.end_date')" 
                               value="{{ format_date($holiday->end_date) }}">
                        <span class="input-group-text"><i class="fa fa-calendar"></i></span>
                    </div>
                </div>

                <div class="col-12">
                    <label for="location_id" class="form-label">@lang('business.business_location')</label>
                    <select name="location_id" id="location_id" class="form-select form-select-sm select2 w-100">
                        <option value="">@lang('lang_v1.all')</option>
                        @foreach($locations as $key => $value)
                            <option value="{{ $key }}" {{ $holiday->location_id == $key ? 'selected' : '' }}>
                                {{ $value }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <label for="note" class="form-label">@lang('brand.note')</label>
                    <textarea name="note" id="note" class="form-control form-control-sm" rows="3"
                              placeholder="@lang('brand.note')">{{ $holiday->note }}</textarea>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
        </div>
    </form>

  </div>
</div>
