<div class="modal-dialog" role="document">
    <div class="modal-content">


        <form action="{{ action('\Modules\Manufacturing\Http\Controllers\RecipeController@addIngredients') }}"
            method="GET" id="choose_product_form">
            @csrf

            <div class="modal-header">

                <h4 class="modal-title fs-5">@lang('manufacturing::lang.choose_product')</h4>

                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">

                <div class="mb-3">
                    <label for="variation_id" class="form-label">@lang('manufacturing::lang.choose_product'):</label>
                    <select name="variation_id" id="variation_id" class="form-select form-select-sm" required style="width: 100%;">
                        <option value="">@lang('messages.please_select')</option>

                    </select>
                </div>


                <div class="mb-3" id="recipe_selection">
                    <label for="copy_recipe_id" class="form-label">@lang('manufacturing::lang.copy_from_recipe'):</label>
                    <select name="copy_recipe_id" id="copy_recipe_id" class="form-select form-select-sm" style="width: 100%;">
                        <option value="">@lang('lang_v1.none')</option>
                        @foreach ($recipes as $id => $recipe)
                            <option value="{{ $id }}">{{ $recipe }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="modal-footer">

                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">@lang('messages.close')</button>

                <button type="submit" class="btn btn-sm btn-primary">@lang('manufacturing::lang.continue')</button>
            </div>
        </form>

    </div>
</div>
