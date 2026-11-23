<div class="card">
    <div class="card-header d-flex align-items-center gap-2">
        @if (!empty($categories))
            <select class="form-select form-select-sm select2 flex-grow-1" id="product_category">
                <option value="all">@lang('lang_v1.all_category')</option>
                @foreach ($categories as $category)
                    <option value="{{ $category['id'] }}">{{ $category['name'] }}</option>
                @endforeach
                @foreach ($categories as $category)
                    @if (!empty($category['sub_categories']))
                        <optgroup label="{{ $category['name'] }}">
                            @foreach ($category['sub_categories'] as $sc)
                                <i class="fa fa-minus"></i>
                                <option value="{{ $sc['id'] }}">{{ $sc['name'] }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                @endforeach
            </select>
        @endif
        @if (!empty($brands))
            <select id="product_brand" name="product_brand" class="form-select form-select-sm select2 flex-grow-1">
                @foreach ($brands as $key => $value)
                    <option value="{{ $key }}">{{ $value }}</option>
                @endforeach
            </select>
        @endif
        <div class="card-tools ms-auto">
            <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="fa fa-minus"></i></button>
        </div>
    </div>
    <input type="hidden" id="suggestion_page" value="1">
    <div class="card-body">
        <div class="row">
            <div class="col-md-12">
                <div class="eq-height-row" id="product_list_body"></div>
            </div>
            <div class="col-md-12 text-center" id="suggestion_page_loader" style="display: none;">
                <i class="fa fa-spinner fa-spin fa-2x"></i>
            </div>
        </div>
    </div>
</div>
