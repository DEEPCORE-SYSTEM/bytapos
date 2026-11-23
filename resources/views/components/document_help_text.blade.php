<span class="d-block small text-body-secondary mt-1">
    @lang('lang_v1.allowed_file'):
    {{ implode(', ', array_values(config('constants.document_upload_mimes_types'))) }}
</span>
