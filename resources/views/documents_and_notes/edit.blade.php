<div class="modal-dialog modal-lg" role="document">
    <form action="{{ action('DocumentAndNoteController@update', $document_note->id) }}" method="POST"
        id="docus_notes_form">
        @csrf
        @method('PUT')
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title fs-5">@lang('lang_v1.edit_note')</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="heading" class="form-label">@lang('lang_v1.heading'):</label>
                            <input type="text" name="heading" id="heading" class="form-control form-control-sm"
                                value="{{ $document_note->heading }}" required>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="notable_id" value="{{ $document_note->notable_id }}">
                <input type="hidden" name="notable_type" value="{{ $notable_type }}">
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="docs_note_description" class="form-label">@lang('lang_v1.description'):</label>
                            <textarea name="description" id="docs_note_description" class="form-control form-control-sm">{{ $document_note->description }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            <label for="fileupload" class="form-label">@lang('lang_v1.documents'):</label>
                            <div class="dropzone" id="docusUpload"></div>
                        </div>
                        <input type="hidden" id="docus_notes_media" name="file_name[]" value="">
                    </div>
                </div>
                @if (Auth::user()->id == $document_note->created_by)
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_private" id="is_private" value="1"
                                        {{ $document_note->is_private ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_private">
                                        @lang('lang_v1.is_private')
                                        <i class="fa fa-info-circle" data-bs-toggle="tooltip"
                                            title="@lang('lang_v1.note_will_be_visible_to_u_only')"></i>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary btn-sm">
                    @lang('messages.update')
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                    @lang('messages.close')
                </button>
            </div>
        </div>
    </form>
</div>
