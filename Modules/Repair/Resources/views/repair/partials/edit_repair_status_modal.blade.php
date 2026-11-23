<div class="modal-dialog" role="document">
    <div class="modal-content">
        
        
        <form action="{{ action('\Modules\Repair\Http\Controllers\RepairController@updateRepairStatus') }}" method="POST" id="update_repair_status_form">
            @csrf
            
            
            <input type="hidden" name="repair_id" id="repair_id" value="{{ $transaction->id }}">

            
            <div class="modal-header">
                <h4 class="modal-title fs-5">{{ __('repair::lang.edit_status') }}</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        
                        <strong>{{ __('sale.invoice_no') }}:</strong>
                        <span id="repair_no">{{ $transaction->invoice_no }}</span>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="mb-3">
                            
                            <label for="repair_status_id_modal" class="form-label">{{ __('sale.status') }}:*</label>
                            <select name="repair_status_id_modal" id="repair_status_id_modal" class="form-select form-select-sm select2 w-100" required style="width:100%">
                                <option value="" disabled selected>{{ __('messages.please_select') }}</option>
                                @foreach($repair_status_dropdown['statuses'] as $key => $value)
                                    <option value="{{ $key }}" {{ $transaction->repair_status_id == $key ? 'selected' : '' }}>
                                        {{ $value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            
                            <label for="update_note" class="form-label">{{ __('repair::lang.update_note') }}:</label>
                            <textarea name="update_note" id="update_note" class="form-control form-control-sm" placeholder="{{ __('repair::lang.update_note') }}" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="send_sms" value="1" id="send_sms">
                                <label class="form-check-label" for="send_sms">{{ __('repair::lang.send_sms') }}</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-12 sms_body" style="display: none !important;">
                        <div class="mb-3">
                            
                            <label for="sms_body" class="form-label">{{ __('lang_v1.sms_body') }}:</label>
                            <textarea name="sms_body" id="sms_body" class="form-control form-control-sm" placeholder="{{ __('lang_v1.sms_body') }}" rows="4"></textarea>
                            <p class="form-text">
                                <strong class="d-block">{{ $status_template_tags['help_text'] }}:</strong>
                                {{ implode(', ', $status_template_tags['tags']) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm ladda-button">{{ __('messages.update') }}</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">{{ __('messages.close') }}</button>
            </div>
        </form>
    </div> 
</div> 
