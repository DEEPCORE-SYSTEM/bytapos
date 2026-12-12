<div class="modal-dialog" role="document">
    <div class="modal-content">
        <form action="{{ action('BrandController@update', [$brand->id]) }}" method="POST" id="brand_edit_form">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title">@lang('brand.edit_brand')</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="name" class="form-label">@lang('brand.brand_name') *</label>
                    <input type="text" name="name" id="name" value="{{ $brand->name }}"
                        class="form-control form-control-sm" required placeholder="@lang('brand.brand_name')">
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">@lang('brand.short_description')</label>
                    <input type="text" name="description" id="description" value="{{ $brand->description }}"
                        class="form-control form-control-sm" placeholder="@lang('brand.short_description')">
                </div>
                @if ($is_repair_installed)
                    <div class="form-check mb-3">
                        <input type="checkbox" name="use_for_repair" id="use_for_repair" value="1"
                            class="form-check-input input-icheck" {{ $brand->use_for_repair ? 'checked' : '' }}>
                        <label class="form-check-label" for="use_for_repair">
                            @lang('repair::lang.use_for_repair')
                        </label>
                        <i class="fa fa-info-circle" data-bs-toggle="tooltip" title="@lang('repair::lang.use_for_repair_help_text')"></i>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-primary">@lang('messages.update')</button>
                <button type="button" class="btn btn-sm btn-outline-secondary"
                    data-bs-dismiss="modal">@lang('messages.close')</button>
            </div>
        </form>
    </div>
</div>
