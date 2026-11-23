<div class="row">
    <div class="col-12 col-md-8 offset-md-2">
        <div class="input-group input-group-sm flex-nowrap search-settings-group">
            <span class="input-group-text bg-white border-end-0 text-muted shadow-sm" id="search_settings_icon">
                <i class="fa fa-search" aria-hidden="true"></i>
            </span>
            <select id="search_settings" class="form-select form-select-sm border-start-0 shadow-sm" aria-label="@lang('lang_v1.search')"></select>
        </div>
    </div>
</div>
<style>
    .search-settings-group {
        flex-wrap: nowrap !important;
    }
    .search-settings-group > .input-group-text {
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
        border-right: 0 !important;
        background-color: #fff !important;
        z-index: 2;
    }
    .search-settings-group > .select2-container {
        position: relative;
        flex: 1 1 auto !important;
        width: 1% !important;
        min-width: 0 !important;
    }
    .search-settings-group > .select2-container .select2-selection--single {
        height: 100% !important;
        min-height: 31px !important;
        display: flex !important;
        align-items: center !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border-left: 0 !important;
        background-color: #fff !important;
        border-color: #dee2e6 !important;
        box-shadow: var(--bs-box-shadow-sm) !important;
    }
    .search-settings-group > .select2-container .select2-selection--single .select2-selection__rendered {
        line-height: normal !important;
        padding-left: 0.25rem !important;
        padding-right: 1.5rem !important;
        color: #495057;
        width: 100%;
    }
    .search-settings-group > .select2-container .select2-selection--single .select2-selection__arrow {
        height: 100% !important;
        top: 0 !important;
        right: 0.5rem !important;
        display: flex !important;
        align-items: center !important;
    }
</style>
