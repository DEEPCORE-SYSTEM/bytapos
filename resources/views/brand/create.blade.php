<div class="modal-dialog" role="document">
    <div class="modal-content">
        <form action="{{ action('BrandController@store') }}" method="post"
            id="{{ $quick_add ? 'quick_add_brand_form' : 'brand_add_form' }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">{{ __('brand.add_brand') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="name" class="form-label">{{ __('brand.brand_name') }}:*</label>
                    <input type="text" name="name" id="name" class="form-control form-control-sm" required
                        placeholder="{{ __('brand.brand_name') }}">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">{{ __('brand.short_description') }}:</label>
                    <input type="text" name="description" id="description" class="form-control form-control-sm"
                        placeholder="{{ __('brand.short_description') }}">
                </div>
                @if ($is_repair_installed)
                    <div class="form-check mb-3">
                        <input type="checkbox" name="use_for_repair" id="use_for_repair" value="1"
                            class="form-check-input input-icheck">
                        <label class="form-check-label" for="use_for_repair">
                            {{ __('repair::lang.use_for_repair') }}
                        </label>
                        <div class="form-text">{{ __('repair::lang.use_for_repair_help_text') }}</div>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">{{ __('messages.save') }}</button>
                <button type="button" class="btn btn-sm btn-outline-secondary"
                    data-bs-dismiss="modal">{{ __('messages.close') }}</button>
            </div>
        </form>
    </div>
</div>
