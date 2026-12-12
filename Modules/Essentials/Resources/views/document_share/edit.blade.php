<div class="modal-dialog" role="document">
  <div class="modal-content">
    <form action="{{ action('\Modules\Essentials\Http\Controllers\DocumentShareController@update', [$id]) }}" 
          method="POST" id="share_document_form">
        @csrf
        @method('PUT')

        <div class="modal-header">
            <h4 class="modal-title text-center fs-5" id="exampleModalLabel">
                @if(!empty($type))
                    @lang('essentials::lang.share_memos')
                @else
                    @lang('essentials::lang.share_document')
                @endif
            </h4>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
            <input type="hidden" name="document_id" id="document_id" value="{{ $id }}">

            <div class="mb-3">
                <label for="user" class="form-label">@lang('essentials::lang.user'):</label> <br>
                <select name="user[]" id="user" class="form-select form-select-sm select2 w-100" multiple style="width: 50%; height:50%;">
                    @foreach($users as $key => $value)
                        <option value="{{ $key }}" {{ in_array($key, $shared_user) ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label for="role" class="form-label">@lang('essentials::lang.role'):</label> <br>
                <select name="role[]" id="role" class="form-select form-select-sm select2 w-100" multiple style="width: 50%; height:50%;">
                    @foreach($roles as $key => $value)
                        <option value="{{ $key }}" {{ in_array($key, $shared_role) ? 'selected' : '' }}>
                            {{ $value }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="modal-footer">
            <button type="submit" class="btn btn-sm btn-primary float-end ladda-button doc-share-btn" data-style="expand-right">
                <span class="ladda-label">@lang('messages.update')</span>
            </button>
        </div>
    </form>
  </div>
</div>


<script type="text/javascript">
  $(document).ready(function(){
    var $form = $('#share_document_form');
    $form.find('select.select2').select2({ dropdownParent: $form.closest('.modal') });
  })
</script>
