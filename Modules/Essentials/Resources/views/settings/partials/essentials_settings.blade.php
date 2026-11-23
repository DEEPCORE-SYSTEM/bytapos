<div class="pos-tab-content">
    <div class="row">
        <div class="col-4">
            <div class="mb-3">
                
                <label for="essentials_todos_prefix" class="form-label">@lang('essentials::lang.essentials_todos_prefix'):</label>
                
                
                <input type="text" name="essentials_todos_prefix" id="essentials_todos_prefix" 
                       class="form-control form-control-sm" placeholder="@lang('essentials::lang.essentials_todos_prefix')" 
                       value="{{ $settings['essentials_todos_prefix'] ?? '' }}">
            </div>
        </div>
    </div>
</div>
