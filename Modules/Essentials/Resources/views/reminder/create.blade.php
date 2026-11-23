<div class="modal fade reminder" id="exampleModalCenter" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
  <form action="{{ action('\Modules\Essentials\Http\Controllers\ReminderController@store') }}" method="POST" id="reminder_form">
    @csrf
      <div class="modal-content">
        <div class="modal-header">
          <h4 class="modal-title fs-5" id="exampleModalCenterTitle">
            @lang('essentials::lang.add_reminder')
          </h4>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          @php
            $repeat = [
                      'one_time' => __('essentials::lang.one_time'),
                      'every_day' => __('essentials::lang.every_day'),
                      'every_week' => __('essentials::lang.every_week'),
                      'every_month' => __('essentials::lang.every_month'),
                        ];
            @endphp
          <div class="row">
            <div class="col-md-12">
              <label for="name" class="form-label">{{ __('essentials::lang.event_name') }}:*</label>

                      <input type="text" name="name" id="name" class="form-control form-control-sm" required>
            </div>
            <div class="clearfix"></div>
            <div class="col-md-6">
              <label for="repeat" class="form-label">{{ __('essentials::lang.repeat') }}:*</label>
              <select name="repeat" id="repeat" class="form-select form-select-sm" required>
                @foreach($repeat as $key => $value)
                  <option value="{{ $key }}">{{ $value }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label for="date" class="form-label">{{ __('essentials::lang.date') }}:*</label>
                <div class="input-group input-group-sm">
                  <span class="input-group-text">
                    <i class="fa fa-calendar"></i>
                  </span>
                  <input type="text" name="date" id="date" value="{{ @format_date('today') }}" class="form-control form-control-sm datepicker" required readonly>
                </div>
                </div>
            </div>
            <div class="clearfix"></div>
            <div class="col-md-6">
              <div class="mb-3">
                <label for="time" class="form-label">{{ __('restaurant.start_time') }}:*</label>
                      <div class='input-group'>
                        <span class="input-group-text">
                              <span class="fas fa-clock"></span>
                          </span>
                <input type="text" name="time" id="time" value="{{ @format_time('now') }}" class="form-control form-control-sm" required readonly>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label for="end_time" class="form-label">{{ __('restaurant.end_time') }}:</label>
                      <div class='input-group'>
                        <span class="input-group-text">
                              <span class="fas fa-clock"></span>
                          </span>
                <input type="text" name="end_time" id="end_time" value="{{ @format_time('now') }}" class="form-control form-control-sm" readonly>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
            @lang('essentials::lang.cancel')
          </button>
          <button type="submit" class="btn btn-sm btn-primary save_reminder">
            @lang('essentials::lang.submit')
          </button>
        </div>
      </div>
  </form>
  </div>
</div>
