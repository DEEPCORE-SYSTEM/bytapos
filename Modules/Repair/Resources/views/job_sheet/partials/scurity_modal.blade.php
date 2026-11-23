<div class="modal fade" id="security_pattern" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title fs-5" id="myModalLabel">
          @lang('repair::lang.security_pattern')
        </h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <div class="mb-3">
          <label for="security_pattern" class="form-label">@lang('repair::lang.pattern'):</label>
          <div id="pattern_container"></div>
          <input type="hidden" name="security_pattern" 
                 value="{{ !empty($job_sheet->security_pattern) ? $job_sheet->security_pattern : '' }}">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
          @lang('messages.close')
        </button>
        <button type="button" class="btn btn-sm btn-primary" data-bs-dismiss="modal">
          @lang('messages.save')
        </button>
      </div>
    </div>
  </div>
</div>
