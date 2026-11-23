<div class="modal fade" id="clock_in_clock_out_modal" tabindex="-1" role="dialog"
    aria-labelledby="gridSystemModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">


            <form action="{{ route('attendance.clockInClockOut') }}" method="POST" id="clock_in_clock_out_form">
                @csrf

                <div class="modal-header">
                    <h4 class="modal-title fs-5">
                        <span id="clock_in_text">@lang('essentials::lang.clock_in')</span>
                        <span id="clock_out_text">@lang('essentials::lang.clock_out')</span>
                    </h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <input type="hidden" name="type" id="type">

                        <div class="col-12">
                            <strong>@lang('essentials::lang.ip_address'): {{ $ip_address }}</strong>
                        </div>

                        
                        <div class="col-12 clock_in_note @if(!empty($clock_in)) d-none @endif">
                            <label for="clock_in_note" class="form-label">@lang('essentials::lang.clock_in_note'):</label>
                            <textarea id="clock_in_note" name="clock_in_note" class="form-control form-control-sm"
                                placeholder="@lang('essentials::lang.clock_in_note')" rows="3"></textarea>
                        </div>

                        
                        <div class="col-12 clock_out_note @if(empty($clock_in)) d-none @endif">
                            <label for="clock_out_note" class="form-label">@lang('essentials::lang.clock_out_note'):</label>
                            <textarea id="clock_out_note" name="clock_out_note" class="form-control form-control-sm"
                                placeholder="@lang('essentials::lang.clock_out_note')" rows="3"></textarea>
                        </div>


                        <input type="hidden" name="clock_in_out_location" id="clock_in_out_location" value="">
                    </div>

                    @if($is_location_required)
                    <div class="row g-2 mt-1">
                        <div class="col-md-12">
                            <b>@lang('messages.location'):</b> <span class="clock_in_out_location"></span>
                        </div>
                        <div class="col-md-12 ask_location" style="display: none;">
                            <span class="location_required error"></span>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-sm btn-primary">@lang('messages.submit')</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>
                </div>
            </form>



        </div>
    </div>

</div>
